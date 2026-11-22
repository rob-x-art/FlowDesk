<?php
$projects = $ws ? visible_projects((int)$ws['id'], (int)$user['id']) : [];
$ids = array_map(fn($p) => (int)$p['id'], $projects);
$counts = ['backlog' => 0, 'todo' => 0, 'in_progress' => 0, 'in_review' => 0, 'done' => 0];
$daily = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    foreach (many("SELECT status,COUNT(*) qty FROM tasks WHERE project_id IN ($in) GROUP BY status", $ids) as $row) $counts[$row['status']] = (int)$row['qty'];
    $daily = many("SELECT DATE(completed_at) day,COUNT(*) qty FROM tasks WHERE project_id IN ($in) AND completed_at>=CURDATE()-INTERVAL 13 DAY GROUP BY DATE(completed_at)", $ids);
}
$byDay = [];
foreach ($daily as $r) $byDay[$r['day']] = (int)$r['qty'];
$max = max(1, ...array_values($byDay));
?>
<div class="page-title">
    <div>
        <div class="eyebrow">WORKSPACE / INSIGHTS</div>
        <h1>Analytics</h1>
        <p class="description">Real progress based on project tasks and completion timestamps.</p>
    </div>
</div>
<div class="grid" style="margin-bottom:24px"><?php foreach ([['Accessible projects', count($projects)], ['Total tasks', array_sum($counts)], ['Completed', $counts['done']], ['In progress', $counts['in_progress']]] as [$k, $v]): ?><div class="col-3">
            <div class="stat-card">
                <div class="stat-label"><?= h($k) ?></div>
                <div class="stat-value"><?= (int)$v ?></div>
            </div>
        </div><?php endforeach; ?></div>
<div class="grid">
    <div class="col-8">
        <div class="panel">
            <div class="section-head">
                <div>
                    <h2>Completed in the last 14 days</h2><small>Tasks with completed_at timestamps</small>
                </div>
            </div>
            <div class="bar-chart"><?php for ($i = 13; $i >= 0; $i--): $date = date('Y-m-d', strtotime('-' . $i . ' days'));
                                        $num = $byDay[$date] ?? 0;
                                        $pct = round($num * 155 / $max); ?><div class="chart-item">
                        <div style="height:160px;display:flex;align-items:end">
                            <div class="chart-bar" title="<?= $num ?> tasks on <?= h($date) ?>" style="width:100%;height:<?= max(4, $pct) ?>px;background:<?= $num ? '#00855d' : '#d9e7e2' ?>"></div>
                        </div>
                        <div><?= h(date('M j', strtotime($date))) ?></div>
                    </div><?php endfor; ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="panel">
            <h2>Task breakdown</h2>
            <p class="description" style="font-size:12px;margin-bottom:17px">All visible projects in this workspace.</p><?php foreach ($counts as $s => $num): $pct = array_sum($counts) ? round($num * 100 / array_sum($counts)) : 0; ?><div style="margin-bottom:18px">
                    <div class="row" style="margin-bottom:6px"><strong style="font-size:12px"><?= h(label_status($s)) ?></strong><small><?= $num ?> · <?= $pct ?>%</small></div>
                    <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
                </div><?php endforeach; ?>
        </div>
    </div>
</div>