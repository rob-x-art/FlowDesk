<?php
$projects = $ws ? visible_projects((int)$ws['id'], (int)$user['id']) : [];
$ids = array_map(fn($p) => (int)$p['id'], $projects);
$month = (string)($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^(20[0-9]{2})-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
$first = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
$start = $first->modify('-' . ($first->format('N') - 1) . ' days');
$prev = $first->modify('-1 month')->format('Y-m');
$next = $first->modify('+1 month')->format('Y-m');
$events = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $items = many("SELECT t.*,p.name project_name FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.project_id IN ($in) AND t.due_date BETWEEN ? AND ? ORDER BY t.due_date", [...$ids, $start->format('Y-m-d'), $start->modify('+41 days')->format('Y-m-d')]);
    foreach ($items as $t) $events[$t['due_date']][] = $t;
}
?>
<div class="page-title">
    <div>
        <div class="eyebrow">WORKSPACE / SCHEDULE</div>
        <h1>Calendar</h1>
        <p class="description">Task deadlines from projects you can access.</p>
    </div>
    <div class="inline-actions"><a class="btn outline sm" href="<?= h(path(['page' => 'calendar', 'month' => $prev])) ?>"><span class="material-symbols-outlined">chevron_left</span>Previous</a><span style="font-weight:800"><?= h($first->format('F Y')) ?></span><a class="btn outline sm" href="<?= h(path(['page' => 'calendar', 'month' => $next])) ?>">Next<span class="material-symbols-outlined">chevron_right</span></a></div>
</div>
<div class="panel">
    <div class="calendar"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $day): ?><div class="day-label"><?= $day ?></div><?php endforeach; ?><?php for ($i = 0; $i < 42; $i++): $date = $start->modify('+' . $i . ' days');
                                                                                                                                                                $ymd = $date->format('Y-m-d'); ?><div class="<?= $date->format('m') !== $first->format('m') ? 'day-inactive' : '' ?>"><span class="day-num"><?= (int)$date->format('j') ?></span><?php foreach (array_slice($events[$ymd] ?? [], 0, 3) as $t): ?><a class="event" href="<?= h(path(['page' => 'board', 'id' => $t['project_id'], 'task' => $t['id']])) ?>#task-<?= (int)$t['id'] ?>" title="<?= h($t['project_name'] . ' · ' . $t['title']) ?>"><?= h($t['title']) ?></a><?php endforeach; ?><?php if (count($events[$ymd] ?? []) > 3): ?><small>+<?= count($events[$ymd]) - 3 ?> more</small><?php endif; ?></div><?php endfor; ?></div>
</div>