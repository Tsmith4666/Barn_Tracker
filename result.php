<?php
/** result.php - enter or edit the result (finish, earnings, speed figure) for a single entry. */
$title = 'Enter Result'; require 'header.php';
// Cast to int so the id is always a whole number
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT e.*, h.name horse, r.race_name, r.race_date FROM entries e JOIN horses h ON h.id=e.horse_id JOIN races r ON r.id=e.race_id WHERE e.id=?");
$s->execute([$id]); $e = $s->fetch(); if (!$e) die('Entry not found');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fin = trim($_POST['finish_position'] ?? ''); $earn = trim($_POST['earnings'] ?? ''); $fig = trim($_POST['speed_figure'] ?? '');
    $e['finish_position'] = $fin; $e['earnings'] = $earn; $e['speed_figure'] = $fig;
    if (!ctype_digit($fin) || $fin < 1) $errors[] = 'Finish position must be a whole number of 1 or more.';
    if ($earn === '' || !is_numeric($earn) || $earn < 0) $errors[] = 'Earnings must be a number (0 or more).';
    if ($fig !== '' && (!ctype_digit($fig) || $fig > 200)) $errors[] = 'Speed figure must be a whole number up to 200.';
    if (!$errors) {
        // Save the result and mark the entry Completed
        $pdo->prepare("UPDATE entries SET finish_position=?, earnings=?, speed_figure=?, status='Completed' WHERE id=?")
            ->execute([$fin, $earn, $fig === '' ? null : $fig, $id]);
        header('Location: horse.php?id=' . (int)$e['horse_id']); exit;
    }
}
?>
<h1><?= $e['status'] === 'Completed' ? 'Edit Result' : 'Enter Result' ?>: <?= h($e['horse']) ?></h1>
<p><?= h($e['race_name']) ?> &mdash; <?= h($e['race_date']) ?></p>
<?php foreach ($errors as $er) echo '<div class="error">'.h($er).'</div>'; ?>
<form method="post" class="box">
<label>Finish Position<input name="finish_position" value="<?= h($e['finish_position']) ?>"></label>
<label>Earnings ($)<input name="earnings" value="<?= h($e['earnings']) ?>"></label>
<label>Speed Figure<input name="speed_figure" value="<?= h($e['speed_figure']) ?>"></label>
<button>Save Result</button> <a href="index.php">Cancel</a></form>
<?php require 'footer.php'; ?>
