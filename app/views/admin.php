<?php $totalUsers = (int)value('SELECT COUNT(*) FROM users');
$totalWorkspaces = (int)value('SELECT COUNT(*) FROM workspaces');
$totalProjects = (int)value('SELECT COUNT(*) FROM projects');
$totalTasks = (int)value('SELECT COUNT(*) FROM tasks');
$audits = many('SELECT a.*,u.name actor_name FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.id DESC LIMIT 30'); ?>
<div class="page-title">
    <div>
        <div class="eyebrow">SYSTEM / ADMINISTRATION</div>
        <h1>FlowDesk Admin</h1>
        <p class="description">Global administration. This area is visible only to approved system administrators.</p>
    </div>
    <div class="inline-actions"><a class="btn outline" href="<?= h(path(['page' => 'admin-users'])) ?>">Manage users</a><a class="btn" href="<?= h(path(['page' => 'admin-workspaces'])) ?>">Workspaces</a></div>
</div>
<div class="grid" style="margin-bottom:23px"><?php foreach ([['Registered users', $totalUsers, 'group'], ['Workspaces', $totalWorkspaces, 'domain'], ['Projects', $totalProjects, 'folder'], ['Tasks', $totalTasks, 'task_alt']] as [$k, $v, $ico]): ?><div class="col-3">
            <div class="stat-card">
                <div class="stat-label"><?= h($k) ?><span class="stat-icon"><span class="material-symbols-outlined"><?= h($ico) ?></span></span></div>
                <div class="stat-value"><?= $v ?></div>
            </div>
        </div><?php endforeach; ?></div>
<div class="panel">
    <div class="section-head">
        <div>
            <h2>Audit log</h2><small>Most recent 30 recorded events across the platform</small>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody><?php foreach ($audits as $a): ?><tr>
                        <td><?= h(date('M j H:i', strtotime($a['created_at']))) ?></td>
                        <td><?= h($a['actor_name'] ?: 'System') ?></td>
                        <td><span class="badge gray"><?= h($a['action']) ?></span></td>
                        <td><?= h(($a['target_type'] ?? '') . ' #' . ($a['target_id'] ?? '')) ?></td>
                        <td><?= h($a['message']) ?></td>
                    </tr><?php endforeach; ?></tbody>
        </table>
    </div><?php if (!$audits): ?><div class="empty">No events have been recorded yet.</div><?php endif; ?>
</div>