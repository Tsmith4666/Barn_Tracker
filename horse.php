<?php
/** horse.php - horse detail page: stats, speed figure trend chart (inline SVG), and past performances. */
$title = 'Horse Detail'; require 'header.php';
$id = (int)($_GET['id'] ?? 0);
// Load the horse (prepared statement protects against SQL injection)
$s = $pdo->prepare("SELECT * FROM horses WHERE id=?"); $s->execute([$id]);
$h = $s->fetch(); if (!$h) die('Horse not found');
$s = $pdo->prepare("SELECT e.*, r.race_name, r.track, r.race_date, r.distance FROM entries e JOIN races r ON r.id=e.race_id
  WHERE e.horse_id=? ORDER BY r.race_date DESC"); $s->execute([$id]);
$entries = $s->fetchAll();
// Only completed races count toward the stats
$done = array_filter($entries, fn($e) => $e['status'] === 'Completed');
// Lifetime earnings = recorded race earnings + manual adjustment
$earn = array_sum(array_column($done, 'earnings')) + (float)$h['earnings_adjustment'];
$figs = array_filter(array_column($done, 'speed_figure'), fn($x) => $x !== null);
$figHigh = $h['fig_high_override'] ?? ($figs ? max($figs) : null);
$figLow  = $h['fig_low_override']  ?? ($figs ? min($figs) : null);
$figAvg  = $h['fig_avg_override']  ?? ($figs ? round(array_sum($figs)/count($figs), 1) : null);
$cnt = fn($p) => count(array_filter($done, fn($e) => $e['finish_position'] == $p));
$starts = count($done) + (int)$h['starts_adjustment'];
$wins = $cnt(1) + (int)$h['wins_adjustment'];
$secs = $cnt(2) + (int)$h['seconds_adjustment'];
$thirds = $cnt(3) + (int)$h['thirds_adjustment'];
?>
<h1><?= h($h['name']) ?></h1>
<p><?= h($h['sex']) ?>, <?= h($h['color']) ?> | Sire: <?= h($h['sire']) ?> | Dam: <?= h($h['dam']) ?> | Stall <?= h($h['stall']) ?> | <?= h($h['status']) ?></p>
<?php if ($h['in_barn']): ?><a class="btn small" href="horse_form.php?id=<?= (int)$id ?>">Edit Horse &amp; Stats</a><?php else: ?><em>Outside horse (not in your barn)</em><?php endif; ?>
<div class="stats">
<div class="stat">Lifetime Earnings<b><?= money($earn) ?></b></div>
<div class="stat">Starts - 1st - 2nd - 3rd<b><?= $starts ?> - <?= $wins ?> - <?= $secs ?> - <?= $thirds ?></b></div>
<div class="stat">Highest Fig<b><?= $figHigh ?? '-' ?></b></div>
<div class="stat">Lowest Fig<b><?= $figLow ?? '-' ?></b></div>
<div class="stat">Average Fig<b><?= $figAvg ?? '-' ?></b></div></div>
<h2>Speed Figure Trend</h2>
<?php
// Chart data: completed races that have a speed figure, oldest first
$series = array_reverse(array_values(array_filter($done, fn($e) => $e['speed_figure'] !== null)));
$n = count($series);
if ($n === 0): ?>
<p>No speed figures recorded yet. Use the Edit / Enter Result buttons below to add them.</p>
<?php else:
$W = 700; $H = 280; $L = 45; $R = 25; $T = 20; $B = 60;
$vals = array_column($series, 'speed_figure');
$lo = floor((min($vals) - 5) / 5) * 5; $hi = ceil((max($vals) + 5) / 5) * 5;
$step = ($hi - $lo) > 30 ? 10 : 5;
$px = fn($i) => $n > 1 ? $L + $i * ($W - $L - $R) / ($n - 1) : $L + ($W - $L - $R) / 2;
$py = fn($v) => $T + ($hi - $v) * ($H - $T - $B) / ($hi - $lo);
$pts = [];
foreach ($series as $i => $p) $pts[] = round($px($i), 1) . ',' . round($py($p['speed_figure']), 1);
?>
<div style="background:#fff;padding:10px;margin-bottom:24px;overflow-x:auto">
<svg viewBox="0 0 <?= $W ?> <?= $H ?>" width="100%" style="max-width:<?= $W ?>px" role="img" aria-label="Speed figure trend">
<?php for ($g = $lo; $g <= $hi; $g += $step): ?>
<line x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= $py($g) ?>" y2="<?= $py($g) ?>" stroke="#ddd"/>
<text x="<?= $L - 8 ?>" y="<?= $py($g) + 4 ?>" font-size="12" text-anchor="end" fill="#555"><?= $g ?></text>
<?php endfor; ?>
<?php if ($n > 1): ?><polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="#3b2a1a" stroke-width="2.5"/><?php endif; ?>
<?php foreach ($series as $i => $p): ?>
<circle cx="<?= $px($i) ?>" cy="<?= $py($p['speed_figure']) ?>" r="5" fill="#b8860b"><title><?= h($p['race_name'] . ': ' . $p['speed_figure']) ?></title></circle>
<text x="<?= $px($i) ?>" y="<?= $py($p['speed_figure']) - 10 ?>" font-size="12" text-anchor="middle" fill="#222"><?= (int)$p['speed_figure'] ?></text>
<text x="<?= $px($i) ?>" y="<?= $H - $B + 20 ?>" font-size="11" text-anchor="middle" fill="#555"><?= h($p['race_date']) ?></text>
<?php endforeach; ?>
</svg></div>
<?php endif; ?>
<h2>Past Performances &amp; Schedule</h2>
<table><tr><th>Date</th><th>Race</th><th>Track</th><th>Distance</th><th>Status</th><th>Finish</th><th>Earnings</th><th>Speed Fig</th><th></th></tr>
<?php foreach ($entries as $e): ?>
<tr><td><?= h($e['race_date']) ?></td><td><?= h($e['race_name']) ?></td><td><?= h($e['track']) ?></td><td><?= h($e['distance']) ?></td>
<td><?= h($e['status']) ?></td><td><?= h($e['finish_position']) ?></td><td><?= $e['earnings'] !== null ? money($e['earnings']) : '' ?></td><td><?= h($e['speed_figure']) ?></td>
<td><a class="btn small" href="result.php?id=<?= (int)$e['id'] ?>"><?= $e['status'] === 'Completed' ? 'Edit' : 'Enter Result' ?></a></td></tr>
<?php endforeach; ?></table>
<a href="horses.php">&larr; Back to horses</a>
<?php require 'footer.php'; ?>
