<?php
/** index.php - home page: upcoming scheduled entries and the most recent results for barn horses. */
$title = 'Race Schedule'; require 'header.php';
// Upcoming entries: join entries -> horses -> races, soonest race first
$upcoming = $pdo->query("SELECT e.id, h.name horse, r.race_name, r.track, r.race_date, r.distance, e.post_position, e.jockey
  FROM entries e JOIN horses h ON h.id=e.horse_id JOIN races r ON r.id=e.race_id
  WHERE e.status='Scheduled' ORDER BY r.race_date")->fetchAll();
// Five most recent completed results for barn horses only
$recent = $pdo->query("SELECT h.id hid, h.name horse, r.race_name, r.race_date, e.finish_position, e.earnings, e.speed_figure
  FROM entries e JOIN horses h ON h.id=e.horse_id JOIN races r ON r.id=e.race_id
  WHERE e.status='Completed' AND h.in_barn=1 ORDER BY r.race_date DESC LIMIT 5")->fetchAll();
?>
<h1>Upcoming Race Schedule</h1>
<table><tr><th>Date</th><th>Horse</th><th>Race</th><th>Track</th><th>Distance</th><th>Post</th><th>Jockey</th><th></th></tr>
<?php foreach ($upcoming as $u): ?>
<tr><td><?= h($u['race_date']) ?></td><td><?= h($u['horse']) ?></td><td><?= h($u['race_name']) ?></td>
<td><?= h($u['track']) ?></td><td><?= h($u['distance']) ?></td><td><?= h($u['post_position']) ?></td><td><?= h($u['jockey']) ?></td>
<td><a class="btn small" href="result.php?id=<?= (int)$u['id'] ?>">Enter Result</a></td></tr>
<?php endforeach; if (!$upcoming) echo '<tr><td colspan="8">No upcoming entries.</td></tr>'; ?>
</table>
<h2>Recent Results</h2>
<table><tr><th>Date</th><th>Horse</th><th>Race</th><th>Finish</th><th>Earnings</th><th>Speed Fig</th></tr>
<?php foreach ($recent as $r): ?>
<tr><td><?= h($r['race_date']) ?></td><td><a href="horse.php?id=<?= (int)$r['hid'] ?>"><?= h($r['horse']) ?></a></td>
<td><?= h($r['race_name']) ?></td><td><?= h($r['finish_position']) ?></td><td><?= money($r['earnings']) ?></td><td><?= h($r['speed_figure']) ?></td></tr>
<?php endforeach; ?></table>
<?php require 'footer.php'; ?>
