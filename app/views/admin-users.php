<?php $s = trim((string)($_GET['q'] ?? ''));
if (strlen($s) > 100) $s = substr($s, 0, 100);
$users = $s !== '' ? many('SELECT u.*, (SELECT COUNT(*) FROM workspaces w WHERE w.owner_id=u.id) workspaces_owned FROM users u WHERE u.name LIKE ? OR u.email LIKE ? ORDER BY u.created_at DESC LIMIT 100', ['%' . $s . '%', '%' . $s . '%']) : many('SELECT u.*, (SELECT COUNT(*) FROM workspaces w WHERE w.owner_id=u.id) workspaces_owned FROM users u ORDER BY u.created_at DESC LIMIT 100'); ?>
<div class="page-title">
    <div>
        <div class="eyebrow">SYSTEM / USERS</div>
        <h1>User management</h1>
        <p class="description">Find accounts and suspend or reactivate non-admin users.</p>
    </div><a class="btn outline" href="<?= h(path(['page' => 'admin'])) ?>">Admin overview</a>
</div>
<div class="panel">
    <form class="inline-actions" method="get" action="<?= h(path()) ?>" style="margin-bottom:17px"><input type="hidden" name="page" value="admin-users"><input class="input" style="max-width:380px" name="q" placeholder="Name or email" value="<?= h($s) ?>"><button class="btn" type="submit">Search users</button></form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Account</th>
                    <th>Type</th>
                    <th>Owned workspaces</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody><?php foreach ($users as $u): ?><tr>
                        <td><strong><?= h($u['name']) ?></strong>
                            <div class="footnote"><?= h($u['email']) ?></div>
                        </td>
                        <td><?= (int)$u['is_system_admin'] ? '<span class="badge green">System Admin</span>' : 'User' ?></td>
                        <td><?= (int)$u['workspaces_owned'] ?></td>
                        <td><?= h(date('M j, Y', strtotime($u['created_at']))) ?></td>
                        <td><span class="badge <?= $u['is_suspended'] ? 'red' : 'green' ?>"><?= $u['is_suspended'] ? 'Suspended' : 'Active' ?></span></td>
                        <td><?php if ((int)$u['is_system_admin'] || (int)$u['id'] === (int)$user['id']): ?><small>Protected</small><?php else: ?><form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="admin_suspend_user"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button type="submit" class="btn <?= $u['is_suspended'] ? 'soft' : 'danger' ?> sm" data-confirm="Change this account's access status?"><?= $u['is_suspended'] ? 'Reactivate' : 'Suspend' ?></button></form><?php endif; ?></td>
                    </tr><?php endforeach; ?></tbody>
        </table>
    </div>
    <p class="footnote" style="margin-top:15px">Showing up to 100 accounts. System administrator role is assigned only through local CLI, never by public registration.</p>
</div>