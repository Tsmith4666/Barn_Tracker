<?php
/** horses.php - list of barn horses with career totals (earnings, starts, wins, speed figures). Also handles horse deletion. */
$title = 'Horses'; require 'header.php';
// Delete form was submitted (entries are removed automatically by ON DELETE CASCADE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $pdo->prepare("DELETE FROM horses WHERE id=?")->execute([(int)$_POST['delete_id']]);
    echo '<div class="ok">Horse deleted.</div>';
}
// Aggregate query: one row per horse with earnings/starts/wins/figures calculated from completed entries. COALESCE uses a manual override when one is set.
$rows = $pdo->query("SELECT h.*, h.earnings_adjustment + COALESCE(SUM(e.earnings),0) total, COALESCE(h.fig_high_override, MAX(e.speed_figure)) best,
  COALESCE(h.fig_low_override, MIN(e.speed_figure)) low,
  COALESCE(h.fig_avg_override, ROUND(AVG(e.speed_figure),1)) avg_fig, h.starts_adjustment + COUNT(e.id) starts,
  h.wins_adjustment + COALESCE(SUM(e.finish_position=1),0) wins
  FROM horses h LEFT JOIN entries e ON e.horse_id=h.id AND e.status='Completed'
  WHERE h.in_barn=1 GROUP BY h.id ORDER BY h.name")->fetchAll();
// Horses that appear only in race results (not in the barn)
$others = $pdo->query("SELECT id,name FROM horses WHERE in_barn=0 ORDER BY name")->fetchAll();
?>
<h1>Horses in the Barn</h1>
<a class="btn" href="horse_form.php">+ Add Horse</a><br><br>
<table><tr><th>Name</th><th>Sex</th><th>Stall</th><th>Status</th><th>Starts</th><th>Wins</th><th>Lifetime Earnings</th><th>Best Fig</th><th>Low Fig</th><th>Avg Fig</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><a href="horse.php?id=<?= (int)$r['id'] ?>"><?= h($r['name']) ?></a></td><td><?= h($r['sex']) ?></td><td><?= h($r['stall']) ?></td>
<td><?= h($r['status']) ?></td><td><?= (int)$r['starts'] ?></td><td><?= (int)$r['wins'] ?></td><td><?= money($r['total']) ?></td>
<td><?= h($r['best']) ?></td><td><?= h($r['low']) ?></td><td><?= h($r['avg_fig']) ?></td>
<td><a class="btn small" href="horse_form.php?id=<?= (int)$r['id'] ?>">Edit</a>
<form method="post" style="display:inline" onsubmit="return confirm('Delete this horse and all its entries?')">
<input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>"><button class="small" style="width:auto">Delete</button></form></td></tr>
<?php endforeach; ?></table>
<?php if ($others): ?>
<h2>Other Horses (from race results)</h2>
<p><?php foreach ($others as $o) echo '<a href="horse.php?id='.(int)$o['id'].'">'.h($o['name']).'</a> &nbsp; '; ?></p>
<?php endif; ?>
<?php require 'footer.php'; ?>
