<?php
/** horse_form.php - add / edit a horse. Career stats are stored as "adjustments" so recorded race results keep adding on top. */
require_once 'db.php';
$id = (int)($_GET['id'] ?? 0);
// Plain text fields on the form
$fields = ['name','sex','color','birth_date','sire','dam','stall','status'];
// Career stat fields stored as adjustments
$keys = ['earnings','starts','wins','seconds','thirds'];
$horse = array_fill_keys($fields, ''); $horse['status'] = 'Active';
$autoAvg = !empty($_POST['fig_avg_auto']);
$fig = ['high'=>'','low'=>'','avg'=>'']; $calcFig = ['high'=>null,'low'=>null,'avg'=>null];
$adj = array_fill_keys($keys, 0); $calc = array_fill_keys($keys, 0); $show = array_fill_keys($keys, '');
// Editing: load the existing horse and work out its current career totals
if ($id) {
    $s = $pdo->prepare("SELECT * FROM horses WHERE id=?"); $s->execute([$id]);
    $row = $s->fetch() ?: die('Horse not found');
    foreach ($fields as $f) $horse[$f] = $row[$f];
    $adj = ['earnings'=>(float)$row['earnings_adjustment'], 'starts'=>(int)$row['starts_adjustment'], 'wins'=>(int)$row['wins_adjustment'],
            'seconds'=>(int)$row['seconds_adjustment'], 'thirds'=>(int)$row['thirds_adjustment']];
    $s = $pdo->prepare("SELECT COALESCE(SUM(earnings),0) earnings, COUNT(*) starts, COALESCE(SUM(finish_position=1),0) wins,
        COALESCE(SUM(finish_position=2),0) seconds, COALESCE(SUM(finish_position=3),0) thirds,
        MAX(speed_figure) fhi, MIN(speed_figure) flo, ROUND(AVG(speed_figure),1) fav
        FROM entries WHERE horse_id=? AND status='Completed'");
    $s->execute([$id]); $r = $s->fetch();
    foreach ($keys as $k) $calc[$k] = $k === 'earnings' ? (float)$r[$k] : (int)$r[$k];
    foreach ($keys as $k) $show[$k] = $adj[$k] + $calc[$k];
    $show['earnings'] = number_format($show['earnings'], 2, '.', '');
    $calcFig = ['high'=>$r['fhi'], 'low'=>$r['flo'], 'avg'=>$r['fav']];
    $fig = ['high'=>$row['fig_high_override'] ?? $r['fhi'], 'low'=>$row['fig_low_override'] ?? $r['flo'], 'avg'=>$row['fig_avg_override'] ?? $r['fav']];
}
// Validation errors are collected here and shown together
$errors = [];
// Form submitted: read, validate, then save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $f) $horse[$f] = trim($_POST[$f] ?? '');
    foreach ($keys as $k) $show[$k] = trim($_POST[$k] ?? '');
    foreach (['high','low','avg'] as $k) $fig[$k] = trim($_POST['fig_' . $k] ?? '');
    if ($horse['name'] === '') $errors[] = 'Name is required.';
    if (!in_array($horse['sex'], ['Colt','Filly','Gelding','Mare','Stallion'])) $errors[] = 'Please choose a sex.';
    if (!in_array($horse['status'], ['Active','Injured','Retired'])) $errors[] = 'Invalid status.';
    if ($horse['birth_date'] !== '' && !strtotime($horse['birth_date'])) $errors[] = 'Birth date is not valid.';
    if ($show['earnings'] !== '' && (!is_numeric($show['earnings']) || $show['earnings'] < 0)) $errors[] = 'Lifetime earnings must be a number (0 or more).';
    foreach (['starts','wins','seconds','thirds'] as $k)
        if ($show[$k] !== '' && !ctype_digit((string)$show[$k])) $errors[] = ucfirst($k) . ' must be a whole number (0 or more).';
    foreach (['high'=>'Highest','low'=>'Lowest','avg'=>'Average'] as $k => $lbl)
        if ($fig[$k] !== '' && (!is_numeric($fig[$k]) || $fig[$k] < 0 || $fig[$k] > 200)) $errors[] = "$lbl speed figure must be a number from 0 to 200.";
    if ($autoAvg) {
        if (!is_numeric($fig['high']) || !is_numeric($fig['low'])) $errors[] = 'Enter both a highest and lowest figure to calculate the average.';
        else $fig['avg'] = round(($fig['high'] + $fig['low']) / 2, 1);   // midpoint of high and low
    }
    if (!$errors && $fig['high'] !== '' && $fig['low'] !== '' && $fig['low'] > $fig['high']) $errors[] = 'Lowest speed figure cannot be higher than the highest.';
    if (!$errors && $fig['avg'] !== '' && $fig['low'] !== '' && $fig['avg'] < $fig['low']) $errors[] = 'Average speed figure cannot be lower than the lowest.';
    if (!$errors && $fig['avg'] !== '' && $fig['high'] !== '' && $fig['avg'] > $fig['high']) $errors[] = 'Average speed figure cannot be higher than the highest.';
    // Final totals = typed value, or the current total if the box was left blank
    $final = [];
    foreach ($keys as $k) $final[$k] = $show[$k] !== '' && !$errors ? $show[$k] + 0 : $adj[$k] + $calc[$k];
    if (!$errors && $final['wins'] + $final['seconds'] + $final['thirds'] > $final['starts'])
        $errors[] = 'Wins + seconds + thirds cannot be more than starts.';
    // No errors: store only the difference between the typed totals and the recorded races
    if (!$errors) {
        $a = [];
        foreach ($keys as $k) $a[$k] = $final[$k] - $calc[$k];   // store only the difference from recorded races
        // store a figure override only when it differs from what the recorded races calculate
        $ov = [];
        foreach (['high','low','avg'] as $k)
            $ov[$k] = ($fig[$k] === '' || ($calcFig[$k] !== null && (float)$fig[$k] == (float)$calcFig[$k])) ? null : $fig[$k];
        $v = [$horse['name'],$horse['sex'],$horse['color'],$horse['birth_date'] === '' ? null : $horse['birth_date'],
              $horse['sire'],$horse['dam'],$horse['stall'],$horse['status'],
              $a['earnings'],$a['starts'],$a['wins'],$a['seconds'],$a['thirds'],$ov['high'],$ov['low'],$ov['avg']];
        if ($id) { $v[] = $id;
            $pdo->prepare("UPDATE horses SET name=?,sex=?,color=?,birth_date=?,sire=?,dam=?,stall=?,status=?,earnings_adjustment=?,starts_adjustment=?,wins_adjustment=?,seconds_adjustment=?,thirds_adjustment=?,fig_high_override=?,fig_low_override=?,fig_avg_override=? WHERE id=?")->execute($v);
        } else
            $pdo->prepare("INSERT INTO horses (name,sex,color,birth_date,sire,dam,stall,status,earnings_adjustment,starts_adjustment,wins_adjustment,seconds_adjustment,thirds_adjustment,fig_high_override,fig_low_override,fig_avg_override) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute($v);
        header('Location: horses.php'); exit;
    }
}
$title = $id ? 'Edit Horse' : 'Add Horse'; require 'header.php'; ?>
<h1><?= h($title) ?></h1>
<?php foreach ($errors as $e) echo '<div class="error">'.h($e).'</div>'; ?>
<form method="post" class="box">
<label>Name *<input name="name" value="<?= h($horse['name']) ?>"></label>
<label>Sex *<select name="sex"><option value="">-- choose --</option>
<?php foreach (['Colt','Filly','Gelding','Mare','Stallion'] as $o) echo '<option'.($horse['sex']===$o?' selected':'').'>'.$o.'</option>'; ?></select></label>
<label>Color<input name="color" value="<?= h($horse['color']) ?>"></label>
<label>Birth Date<input type="date" name="birth_date" value="<?= h($horse['birth_date']) ?>"></label>
<label>Sire<input name="sire" value="<?= h($horse['sire']) ?>"></label>
<label>Dam<input name="dam" value="<?= h($horse['dam']) ?>"></label>
<label>Stall<input name="stall" value="<?= h($horse['stall']) ?>"></label>
<label>Status<select name="status"><?php foreach (['Active','Injured','Retired'] as $o) echo '<option'.($horse['status']===$o?' selected':'').'>'.$o.'</option>'; ?></select></label>
<h2>Career Stats</h2>
<small>These are lifetime totals, including races before this horse was in the system. Results recorded here are added automatically.</small>
<label>Lifetime Earnings ($)<input name="earnings" value="<?= h($show['earnings']) ?>" placeholder="0.00"></label>
<label>Starts<input name="starts" value="<?= h($show['starts']) ?>" placeholder="0"></label>
<label>Wins (1st)<input name="wins" value="<?= h($show['wins']) ?>" placeholder="0"></label>
<label>Seconds (2nd)<input name="seconds" value="<?= h($show['seconds']) ?>" placeholder="0"></label>
<label>Thirds (3rd)<input name="thirds" value="<?= h($show['thirds']) ?>" placeholder="0"></label>
<h2>Career Speed Figures</h2>
<small>Shown values are calculated from recorded races. Type a career value to override it, or leave it as shown to keep calculating automatically.</small>
<label>Highest<input name="fig_high" value="<?= h($fig['high']) ?>"></label>
<label>Lowest<input name="fig_low" value="<?= h($fig['low']) ?>"></label>
<label>Average<input name="fig_avg" value="<?= h($fig['avg']) ?>"></label>
<label style="font-weight:normal"><input type="checkbox" name="fig_avg_auto" value="1" style="width:auto"<?= $autoAvg ? ' checked' : '' ?>> Calculate average from highest and lowest (midpoint)</label>
<button>Save</button> <a href="horses.php">Cancel</a></form>
<?php require 'footer.php'; ?>
