<?php
$projects = $ws ? visible_projects((int)$ws['id'], (int)$user['id']) : [];
$ids = array_map(fn($p) => (int)$p['id'], $projects);
$stats = ['total' => 0, 'done' => 0, 'open' => 0, 'overdue' => 0, 'week' => 0];
$myTasks = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stats = one("SELECT COUNT(*) total,COALESCE(SUM(status='done'),0) done,COALESCE(SUM(status!='done'),0) open,COALESCE(SUM(status!='done' AND due_date<CURDATE()),0) overdue,COALESCE(SUM(status!='done' AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY)),0) week FROM tasks WHERE project_id IN ($in)", $ids);
    $myTasks = many("SELECT t.*,p.name project_name FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.project_id IN ($in) AND t.assigned_to=? AND t.status!='done' ORDER BY t.due_date IS NULL,t.due_date ASC,t.id DESC LIMIT 7", [...$ids, $user['id']]);
}
?>
<div class="page-title">
    <div>
        <div class="eyebrow">YOUR WORKSPACE / OVERVIEW</div>
        <h1>Good to see you, <?= h(explode(' ', $user['name'])[0]) ?></h1>
        <p class="description">A clear view of your work, upcoming tasks, and project progress.</p>
    </div><a class="btn" href="<?= h(path(['page' => 'projects', 'w' => $ws['id'] ?? 0])) ?>"><span class="material-symbols-outlined">add</span>Create project</a>
</div>
<div class="grid" style="margin-bottom:23px">
    <?php foreach ([['Active projects', count(array_filter($projects, fn($p) => $p['status'] === 'active')), 'folder'], ['Open tasks', (int)$stats['open'], 'checklist'], ['Due soon', (int)$stats['week'], 'calendar_month'], ['Completed', (int)$stats['done'], 'task_alt']] as [$label, $num, $icon]): ?>
        <div class="col-3">
            <div class="stat-card">
                <div class="stat-label"><?= h($label) ?><span class="stat-icon"><span class="material-symbols-outlined"><?= h($icon) ?></span></span></div>
                <div class="stat-value"><?= $num ?></div>
            </div>
        </div><?php endforeach; ?>
</div>
<div class="grid">
    <div class="col-8">
        <div class="panel">
            <div class="section-head">
                <div>
                    <h2>My assigned tasks</h2><small>Prioritized by due date</small>
                </div><a class="btn outline sm" href="<?= h(path(['page' => 'tasks', 'w' => $ws['id'] ?? 0])) ?>">View all</a>
            </div>
            <?php if (!$myTasks): ?><div class="empty"><span class="material-symbols-outlined">done_all</span>
                    <p>No open tasks are assigned to you.</p>
                </div><?php else: ?><?php foreach ($myTasks as $t): ?><div class="list-row">
                    <div><a style="font-weight:750" href="<?= h(path(['page' => 'board', 'id' => $t['project_id']])) ?>"><?= h($t['title']) ?></a>
                        <div class="footnote"><?= h($t['project_name']) ?> · <?= h(label_status($t['status'])) ?></div>
                    </div><span class="badge <?= $t['due_date'] && $t['due_date'] < date('Y-m-d') ? 'red' : 'gray' ?>"><?= h(duration_label($t['due_date'])) ?></span>
                </div><?php endforeach; ?><?php endif; ?>
        </div>
    </div>
    <div class="col-4">
        <div class="panel">
            <div class="section-head">
                <h2>Quick actions</h2>
            </div>
            <div class="stack" style="gap:10px"><a class="btn soft full" href="<?= h(path(['page' => 'projects', 'w' => $ws['id'] ?? 0])) ?>"><span class="material-symbols-outlined">folder_open</span>Browse projects</a><a class="btn outline full" href="<?= h(path(['page' => 'team', 'w' => $ws['id'] ?? 0])) ?>"><span class="material-symbols-outlined">groups</span>Manage team</a><a class="btn outline full" href="<?= h(path(['page' => 'settings', 'w' => $ws['id'] ?? 0])) ?>"><span class="material-symbols-outlined">tune</span>Workspace settings</a></div>
            <p class="footnote" style="margin-top:15px">Your dashboard is updated from MySQL, not hardcoded demo data.</p>
        </div>
    </div>
    <div class="col-12">
        <div class="panel">
            <div class="section-head">
                <div>
                    <h2>Active projects</h2><small>Track work across this workspace</small>
                </div><a class="btn outline sm" href="<?= h(path(['page' => 'projects', 'w' => $ws['id'] ?? 0])) ?>">All projects</a>
            </div>
            <?php if (!$projects): ?><div class="empty"><span class="material-symbols-outlined">folder_open</span>
                    <p>No projects yet. Create your first one to get started.</p>
                </div><?php else: ?><div class="grid"><?php foreach (array_slice($projects, 0, 6) as $p): $pct = (int)$p['task_count'] ? round((int)$p['done_count'] * 100 / (int)$p['task_count']) : 0; ?><div class="col-4"><a class="project-card" href="<?= h(path(['page' => 'project', 'id' => $p['id']])) ?>">
                                <div class="row">
                                    <h3 style="margin:0"><?= h($p['name']) ?></h3><span class="badge <?= $p['status'] === 'completed' ? 'green' : 'gray' ?>"><?= h(ucfirst($p['status'])) ?></span>
                                </div><small>Owner: <?= h($p['owner_name']) ?></small>
                                <div class="row"><small><?= (int)$p['done_count'] ?> of <?= (int)$p['task_count'] ?> completed</small><strong style="font-size:12px"><?= $pct ?>%</strong></div>
                                <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
                            </a></div><?php endforeach; ?></div><?php endif; ?>
        </div>
    </div>
</div>