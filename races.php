<?php
/** races.php - list of races with entry counts, add-race form, and race deletion. */
$title = 'Races'; require 'header.php';
// Add-race form values and errors
$errors = []; $f = ['race_name'=>'','track'=>'','race_date'=>'','distance'=>'','surface'=>'Dirt','purse'=>''];
// Delete a race, then remove outside horses that have no races left
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $pdo->prepare("DELETE FROM races WHERE id=?")->execute([(int)$_POST['delete_id']]);   // entries are removed by ON DELETE CASCADE
    $pdo->exec("DELETE FROM horses WHERE in_barn=0 AND id NOT IN (SELECT horse_id FROM entries)");   // clean up outside horses left with no races
    echo '<div class="ok">Race deleted.</div>';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    if ($f['race_name'] === '' || $f['track'] === '') $errors[] = 'Race name and track are required.';
    if (!strtotime($f['race_date'])) $errors[] = 'A valid race date is required.';
    if ($f['purse'] !== '' && !is_numeric($f['purse'])) $errors[] = 'Purse must be a number.';
    if (!in_array($f['surface'], ['Dirt','Turf','Synthetic'])) $errors[] = 'Invalid surface.';
    if (!$errors) {
        $pdo->prepare("INSERT INTO races (race_name,track,race_date,distance,surface,purse) VALUES (?,?,?,?,?,?)")
            ->execute([$f['race_name'],$f['track'],$f['race_date'],$f['distance'],$f['surface'],$f['purse'] === '' ? 0 : $f['purse']]);
        echo '<div class="ok">Race added.</div>'; $f = array_map(fn($x) => '', $f); $f['surface'] = 'Dirt';
    }
}
// LEFT JOIN + COUNT shows how many horses are entered in each race
$races = $pdo->query("SELECT r.*, COUNT(e.id) entry_count FROM races r LEFT JOIN entries e ON e.race_id=r.id GROUP BY r.id ORDER BY r.race_date")->fetchAll();
?>
<h1>Races</h1>
<table><tr><th>Date</th><th>Race</th><th>Track</th><th>Distance</th><th>Surface</th><th>Purse</th><th>Entries</th><th></th></tr>
<?php foreach ($races as $r): ?>
<tr><td><?= h($r['race_date']) ?></td><td><a href="race_view.php?id=<?= (int)$r['id'] ?>"><?= h($r['race_name']) ?></a></td><td><?= h($r['track']) ?></td>
<td><?= h($r['distance']) ?></td><td><?= h($r['surface']) ?></td><td><?= money($r['purse']) ?></td><td><?= (int)$r['entry_count'] ?></td>
<td><a class="btn small" href="enter.php?race_id=<?= (int)$r['id'] ?>">Add Horse</a>
<a class="btn small" href="race_results.php?id=<?= (int)$r['id'] ?>">Enter Results</a>
<form method="post" style="display:inline" onsubmit="return confirm('Delete this race and its <?= (int)$r['entry_count'] ?> entries/results? This cannot be undone.')">
<input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>"><button class="small" style="width:auto">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<h2>Add a Race</h2>
<?php foreach ($errors as $e) echo '<div class="error">'.h($e).'</div>'; ?>
<form method="post" class="box">
<label>Race Name *<input name="race_name" value="<?= h($f['race_name']) ?>"></label>
<label>Track *<input name="track" value="<?= h($f['track']) ?>"></label>
<label>Date *<input type="date" name="race_date" value="<?= h($f['race_date']) ?>"></label>
<label>Distance<input name="distance" placeholder="6 furlongs" value="<?= h($f['distance']) ?>"></label>
<label>Surface<select name="surface"><?php foreach (['Dirt','Turf','Synthetic'] as $o) echo '<option'.($f['surface']===$o?' selected':'').'>'.$o.'</option>'; ?></select></label>
<label>Purse ($)<input name="purse" value="<?= h($f['purse']) ?>"></label>
<button>Add Race</button></form>
<?php require 'footer.php'; ?>
