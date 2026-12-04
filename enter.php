<?php
/** enter.php - schedule a barn horse in a race (creates an entry). */
$title = 'Enter a Horse'; require 'header.php';
// Validation errors and preselected race
$errors = [];
$sel = (int)($_POST['race_id'] ?? $_GET['race_id'] ?? 0);
// Dropdown data: active barn horses
$horses = $pdo->query("SELECT id,name FROM horses WHERE status='Active' AND in_barn=1 ORDER BY name")->fetchAll();
// Dropdown data: all races, newest first
$races = $pdo->query("SELECT id,race_name,race_date,track FROM races ORDER BY race_date DESC")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hid = (int)($_POST['horse_id'] ?? 0); $rid = (int)($_POST['race_id'] ?? 0);
    $post = trim($_POST['post_position'] ?? ''); $jockey = trim($_POST['jockey'] ?? '');
    if (!$hid || !$rid) $errors[] = 'Please choose a horse and a race.';
    if ($post !== '' && (!ctype_digit($post) || $post < 1 || $post > 20)) $errors[] = 'Post position must be 1-20.';
    if (!$errors) {
        // Block duplicate entries (same horse in the same race)
        $c = $pdo->prepare("SELECT COUNT(*) FROM entries WHERE horse_id=? AND race_id=?"); $c->execute([$hid, $rid]);
        if ($c->fetchColumn()) $errors[] = 'That horse is already entered in that race.';
        else {
            $pdo->prepare("INSERT INTO entries (horse_id,race_id,post_position,jockey) VALUES (?,?,?,?)")
                ->execute([$hid, $rid, $post === '' ? null : $post, $jockey]);
            echo '<div class="ok">Horse entered. <a href="index.php">View schedule</a></div>';
        }
    }
}
?>
<h1>Enter a Horse in a Race</h1>
<?php foreach ($errors as $e) echo '<div class="error">'.h($e).'</div>'; ?>
<form method="post" class="box">
<label>Horse<select name="horse_id"><option value="">-- choose --</option>
<?php foreach ($horses as $x) echo '<option value="'.(int)$x['id'].'">'.h($x['name']).'</option>'; ?></select></label>
<label>Race<select name="race_id"><option value="">-- choose --</option>
<?php foreach ($races as $x) echo '<option value="'.(int)$x['id'].'"'.($sel===(int)$x['id']?' selected':'').'>'.h($x['race_date'].' - '.$x['race_name'].' ('.$x['track'].')').'</option>'; ?></select></label>
<label>Post Position<input name="post_position"></label>
<label>Jockey<input name="jockey"></label>
<button>Schedule Entry</button></form>
<?php require 'footer.php'; ?>
