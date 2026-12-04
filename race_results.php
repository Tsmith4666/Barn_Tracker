<?php
/** race_results.php - enter results for every horse in a race at once, including horses outside the barn. */
$title = 'Race Results'; require 'header.php';
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM races WHERE id=?"); $s->execute([$id]);
$race = $s->fetch(); if (!$race) die('Race not found');
// Loads the entries for this race (reused after saving)
$load = function () use ($pdo, $id) {
    $s = $pdo->prepare("SELECT e.*, h.name horse, h.in_barn FROM entries e JOIN horses h ON h.id=e.horse_id
        WHERE e.race_id=? ORDER BY (e.finish_position IS NULL), e.finish_position, e.post_position, h.name");
    $s->execute([$id]); return $s->fetchAll();
};
$entries = $load();
$errors = []; $saved = 0; $removed = 0;
$newRows = $_POST['n'] ?? [];
// Form submitted: validate existing rows, then the 'not in my barn' rows
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rows = $_POST['r'] ?? []; $del = $_POST['del'] ?? [];
    $updates = []; $deletes = []; $adds = []; $seen = [];
    foreach ($entries as $i => $e) {
        if (!$e['in_barn'] && isset($del[$e['id']])) { $deletes[] = $e['id']; continue; }
        $in = $rows[$e['id']] ?? [];
        $fin = trim($in['finish'] ?? ''); $earn = trim($in['earnings'] ?? ''); $fig = trim($in['fig'] ?? '');
        $entries[$i]['finish_position'] = $fin; $entries[$i]['earnings'] = $earn; $entries[$i]['speed_figure'] = $fig;
        if ($fin === '' && $earn === '' && $fig === '') continue;
        $name = $e['horse'];
        if (!ctype_digit($fin) || $fin < 1) $errors[] = "$name: finish position must be a whole number of 1 or more.";
        if ($earn !== '' && (!is_numeric($earn) || $earn < 0)) $errors[] = "$name: earnings must be a number (0 or more).";
        if ($fig !== '' && (!ctype_digit($fig) || $fig > 200)) $errors[] = "$name: speed figure must be a whole number up to 200.";
        $updates[] = [$fin, $earn === '' ? 0 : $earn, $fig === '' ? null : $fig, $e['id']];
    }
    // Look up an outside horse by name so existing horses are reused
    $find = $pdo->prepare("SELECT id FROM horses WHERE LOWER(name)=LOWER(?) LIMIT 1");
    $dup = $pdo->prepare("SELECT COUNT(*) FROM entries WHERE horse_id=? AND race_id=?");
    foreach ($newRows as $i => $in) {
        $name = trim($in['name'] ?? ''); $jockey = trim($in['jockey'] ?? ''); $post = trim($in['post'] ?? '');
        $fin = trim($in['finish'] ?? ''); $earn = trim($in['earnings'] ?? ''); $fig = trim($in['fig'] ?? '');
        if ($name === '' && $jockey === '' && $post === '' && $fin === '' && $earn === '' && $fig === '') continue;
        $label = $name !== '' ? $name : 'Extra row ' . ($i + 1);
        if ($name === '') $errors[] = "$label: horse name is required.";
        if (!ctype_digit($fin) || $fin < 1) $errors[] = "$label: finish position must be a whole number of 1 or more.";
        if ($earn !== '' && (!is_numeric($earn) || $earn < 0)) $errors[] = "$label: earnings must be a number (0 or more).";
        if ($fig !== '' && (!ctype_digit($fig) || $fig > 200)) $errors[] = "$label: speed figure must be a whole number up to 200.";
        if ($post !== '' && (!ctype_digit($post) || $post < 1 || $post > 20)) $errors[] = "$label: post must be 1-20.";
        $hid = 0;
        if ($name !== '') {
            if (isset($seen[strtolower($name)])) $errors[] = "$name is listed twice."; $seen[strtolower($name)] = 1;
            $find->execute([$name]); $hid = (int)$find->fetchColumn();
            if ($hid) { $dup->execute([$hid, $id]); if ($dup->fetchColumn()) $errors[] = "$name is already in this race."; }
        }
        $adds[] = [$name, $hid, $jockey, $post === '' ? null : $post, $fin, $earn === '' ? 0 : $earn, $fig === '' ? null : $fig];
    }
    if (!$updates && !$deletes && !$adds && !$errors) $errors[] = 'Nothing to save. Enter a result for at least one horse.';
    if (!$errors) {
        // Transaction: all changes save together or not at all
        $pdo->beginTransaction();
        $d = $pdo->prepare("DELETE FROM entries WHERE id=? AND race_id=?");
        foreach ($deletes as $x) $d->execute([$x, $id]);
        $u = $pdo->prepare("UPDATE entries SET finish_position=?, earnings=?, speed_figure=?, status='Completed' WHERE id=?");
        foreach ($updates as $row) $u->execute($row);
        $ih = $pdo->prepare("INSERT INTO horses (name,sex,status,in_barn) VALUES (?,NULL,'Active',0)");
        $ie = $pdo->prepare("INSERT INTO entries (horse_id,race_id,post_position,jockey,status,finish_position,earnings,speed_figure) VALUES (?,?,?,?,'Completed',?,?,?)");
        foreach ($adds as $a) {
            $hid = $a[1];
            if (!$hid) { $ih->execute([$a[0]]); $hid = $pdo->lastInsertId(); }
            $ie->execute([$hid, $id, $a[3], $a[2], $a[4], $a[5], $a[6]]);
        }
        $pdo->commit();
        $saved = count($updates) + count($adds); $removed = count($deletes);
        $entries = $load(); $newRows = [];
    }
}
while (count($newRows) < 4) $newRows[] = [];
$names = $pdo->query("SELECT name FROM horses ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
?>
<h1>Results: <?= h($race['race_name']) ?></h1>
<p><?= h($race['track']) ?> &mdash; <?= h($race['race_date']) ?> &mdash; <?= h($race['distance']) ?> &mdash; Purse <?= money($race['purse']) ?></p>
<?php if ($saved || $removed) echo '<div class="ok">Saved '.$saved.' result(s)'.($removed ? ', removed '.$removed.' entr'.($removed == 1 ? 'y' : 'ies') : '').'.</div>'; ?>
<?php foreach ($errors as $er) echo '<div class="error">'.h($er).'</div>'; ?>
<form method="post">
<table><tr><th>Post</th><th>Horse</th><th>Jockey</th><th>Finish</th><th>Earnings ($)</th><th>Speed Fig</th><th>Remove</th></tr>
<?php foreach ($entries as $e): $k = (int)$e['id']; ?>
<tr><td><?= h($e['post_position']) ?></td>
<td><?= h($e['horse']) ?><?= $e['in_barn'] ? '' : ' <em>(outside)</em>' ?></td><td><?= h($e['jockey']) ?></td>
<td><input name="r[<?= $k ?>][finish]" value="<?= h($e['finish_position']) ?>" size="3"></td>
<td><input name="r[<?= $k ?>][earnings]" value="<?= h($e['earnings']) ?>" size="8"></td>
<td><input name="r[<?= $k ?>][fig]" value="<?= h($e['speed_figure']) ?>" size="4"></td>
<td><?php if (!$e['in_barn']): ?><input type="checkbox" name="del[<?= $k ?>]" value="1" style="width:auto"><?php endif; ?></td></tr>
<?php endforeach; ?></table>

<h2>Add Horses Not in Your Barn</h2>
<p>Type any horse's name. Existing names are matched automatically; new names are created as outside horses.</p>
<datalist id="names"><?php foreach ($names as $n) echo '<option value="'.h($n).'">'; ?></datalist>
<table><tr><th>Horse Name</th><th>Jockey</th><th>Post</th><th>Finish</th><th>Earnings ($)</th><th>Speed Fig</th></tr>
<?php foreach ($newRows as $i => $in): ?>
<tr><td><input name="n[<?= $i ?>][name]" list="names" value="<?= h($in['name'] ?? '') ?>"></td>
<td><input name="n[<?= $i ?>][jockey]" value="<?= h($in['jockey'] ?? '') ?>"></td>
<td><input name="n[<?= $i ?>][post]" value="<?= h($in['post'] ?? '') ?>" size="3"></td>
<td><input name="n[<?= $i ?>][finish]" value="<?= h($in['finish'] ?? '') ?>" size="3"></td>
<td><input name="n[<?= $i ?>][earnings]" value="<?= h($in['earnings'] ?? '') ?>" size="8"></td>
<td><input name="n[<?= $i ?>][fig]" value="<?= h($in['fig'] ?? '') ?>" size="4"></td></tr>
<?php endforeach; ?></table>
<button>Save Results</button> <a href="races.php">Back to races</a>
</form>
<?php require 'footer.php'; ?>
