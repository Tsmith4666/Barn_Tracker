<?php
/** race_view.php - race details: all entries, editable post positions, and removing a horse from the race. */
$title = 'Race Details'; require 'header.php';
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM races WHERE id=?"); $s->execute([$id]);
$race = $s->fetch(); if (!$race) die('Race not found');
// Loads the entries for this race (reused after each change)
$load = function () use ($pdo, $id) {
    $s = $pdo->prepare("SELECT e.*, h.name horse, h.in_barn FROM entries e JOIN horses h ON h.id=e.horse_id
        WHERE e.race_id=? ORDER BY (e.finish_position IS NULL), e.finish_position, e.post_position, h.name");
    $s->execute([$id]); return $s->fetchAll();
};
$errors = []; $ok = '';
// Remove one horse from this race
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_entry_id'])) {
    $pdo->prepare("DELETE FROM entries WHERE id=? AND race_id=?")->execute([(int)$_POST['remove_entry_id'], $id]);
    $pdo->exec("DELETE FROM horses WHERE in_barn=0 AND id NOT IN (SELECT horse_id FROM entries)");   // outside horses with no races left
    $ok = 'Horse removed from the race.';
}
$entries = $load();
// Save edited post positions (1-20, no duplicates)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_posts'])) {
    $in = $_POST['post'] ?? []; $vals = []; $used = [];
    foreach ($entries as $i => $e) {
        $p = trim($in[$e['id']] ?? '');
        $entries[$i]['post_position'] = $p;
        if ($p === '') { $vals[$e['id']] = null; continue; }
        if (!ctype_digit($p) || $p < 1 || $p > 20) { $errors[] = $e['horse'] . ': post position must be a whole number from 1 to 20.'; continue; }
        if (isset($used[$p])) $errors[] = "Post position $p is assigned to more than one horse.";
        $used[$p] = 1;
        $vals[$e['id']] = (int)$p;
    }
    if (!$errors) {
        $u = $pdo->prepare("UPDATE entries SET post_position=? WHERE id=? AND race_id=?");
        foreach ($vals as $eid => $p) $u->execute([$p, $eid, $id]);
        $entries = $load(); $ok = 'Post positions saved.';
    }
}
?>
<h1><?= h($race['race_name']) ?></h1>
<div class="stats">
<div class="stat">Date<b><?= h($race['race_date']) ?></b></div>
<div class="stat">Track<b><?= h($race['track']) ?></b></div>
<div class="stat">Distance / Surface<b><?= h($race['distance']) ?> / <?= h($race['surface']) ?></b></div>
<div class="stat">Purse<b><?= money($race['purse']) ?></b></div></div>
<a class="btn small" href="enter.php?race_id=<?= (int)$id ?>">Add Horse</a>
<a class="btn small" href="race_results.php?id=<?= (int)$id ?>">Enter Results</a>
<h2>Entries (<?= count($entries) ?>)</h2>
<?php if ($ok) echo '<div class="ok">'.h($ok).'</div>'; ?>
<?php foreach (array_unique($errors) as $er) echo '<div class="error">'.h($er).'</div>'; ?>
<form method="post">
<table><tr><th>Post</th><th>Horse</th><th>Jockey</th><th>Status</th><th>Finish</th><th>Earnings</th><th>Speed Fig</th><th></th></tr>
<?php foreach ($entries as $e): ?>
<tr><td><input name="post[<?= (int)$e['id'] ?>]" value="<?= h($e['post_position']) ?>" size="3" style="width:60px"></td>
<td><a href="horse.php?id=<?= (int)$e['horse_id'] ?>"><?= h($e['horse']) ?></a><?= $e['in_barn'] ? '' : ' <em>(outside)</em>' ?></td>
<td><?= h($e['jockey']) ?></td><td><?= h($e['status']) ?></td><td><?= h($e['finish_position']) ?></td>
<td><?= $e['earnings'] !== null ? money($e['earnings']) : '' ?></td><td><?= h($e['speed_figure']) ?></td>
<td><button class="small" style="width:auto;margin:0" name="remove_entry_id" value="<?= (int)$e['id'] ?>"
 onclick="return confirm('Remove <?= h(addslashes($e['horse'])) ?> from this race?')">Remove</button></td></tr>
<?php endforeach; if (!$entries) echo '<tr><td colspan="8">No horses entered yet.</td></tr>'; ?>
</table>
<?php if ($entries): ?><button name="save_posts" value="1">Save Post Positions</button><?php endif; ?>
</form>
<br><a href="races.php">&larr; Back to races</a>
<?php require 'footer.php'; ?>
