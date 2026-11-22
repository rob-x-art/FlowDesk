<?php $items = many('SELECT w.*,u.name owner_name,u.email owner_email,(SELECT COUNT(*) FROM workspace_members wm WHERE wm.workspace_id=w.id) member_count,(SELECT COUNT(*) FROM projects p WHERE p.workspace_id=w.id) project_count FROM workspaces w JOIN users u ON u.id=w.owner_id ORDER BY w.created_at DESC LIMIT 150'); ?>
<div class="page-title">
    <div>
        <div class="eyebrow">SYSTEM / WORKSPACES</div>
        <h1>Platform workspaces</h1>
        <p class="description">Global workspace overview for system administration.</p>
    </div><a class="btn outline" href="<?= h(path(['page' => 'admin'])) ?>">Admin overview</a>
</div>
<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Workspace</th>
                    <th>Owner</th>
                    <th>Members</th>
                    <th>Projects</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody><?php foreach ($items as $w): ?><tr>
                        <td><strong><?= h($w['name']) ?></strong>
                            <div class="footnote"><?= h($w['slug']) ?></div>
                        </td>
                        <td><?= h($w['owner_name']) ?><div class="footnote"><?= h($w['owner_email']) ?></div>
                        </td>
                        <td><?= (int)$w['member_count'] ?></td>
                        <td><?= (int)$w['project_count'] ?></td>
                        <td><?= h(date('M j, Y', strtotime($w['created_at']))) ?></td>
                    </tr><?php endforeach; ?></tbody>
        </table>
    </div><?php if (!$items): ?><div class="empty">No workspaces yet.</div><?php endif; ?>
</div>