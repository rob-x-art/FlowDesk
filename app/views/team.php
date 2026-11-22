<?php
$members = $ws ? many('SELECT u.id,u.name,u.email,wm.role,wm.joined_at FROM workspace_members wm JOIN users u ON u.id=wm.user_id WHERE wm.workspace_id=? ORDER BY FIELD(wm.role,"owner","admin","member"),u.name', [$ws['id']]) : [];
$canManage = $ws && can_manage_workspace($ws);
?>
<div class="page-title">
    <div>
        <div class="eyebrow">WORKSPACE / PEOPLE</div>
        <h1>Team</h1>
        <p class="description">Workspace membership and project ownership are separate. Project owners decide project roles.</p>
    </div>
</div>
<div class="grid">
    <div class="col-8">
        <div class="panel">
            <div class="section-head">
                <h2><?= h($ws['name'] ?? 'Workspace') ?> members</h2><span class="badge green"><?= count($members) ?> people</span>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Workspace role</th>
                            <th>Joined</th><?php if ($canManage): ?><th>Action</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody><?php foreach ($members as $m): ?><tr>
                                <td>
                                    <div class="profile-head"><span class="avatar"><?= h(initials($m['name'])) ?></span>
                                        <div><strong><?= h($m['name']) ?></strong>
                                            <div class="footnote"><?= h($m['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge <?= $m['role'] === 'owner' ? 'green' : 'gray' ?>"><?= h(ucfirst($m['role'])) ?></span></td>
                                <td><?= h(date('M j, Y', strtotime($m['joined_at']))) ?></td><?php if ($canManage): ?><td><?php if ($m['role'] === 'owner'): ?><span class="footnote">Owner is protected</span><?php elseif ((int)$m['id'] === (int)$user['id']): ?><span class="footnote">Current user</span><?php else: ?><form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove_workspace_member"><input type="hidden" name="workspace_id" value="<?= (int)$ws['id'] ?>"><input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>"><button class="btn danger sm" data-confirm="Remove this person from the workspace and project memberships?" type="submit">Remove</button></form><?php endif; ?></td><?php endif; ?>
                            </tr><?php endforeach; ?></tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="panel">
            <h2>Add a team member</h2><?php if ($canManage): ?><p class="description" style="font-size:12px;margin-bottom:18px">The person must already have a FlowDesk account. Adding an existing member updates their workspace role.</p>
                <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add_workspace_member"><input type="hidden" name="workspace_id" value="<?= (int)$ws['id'] ?>">
                    <div class="stack" style="gap:14px">
                        <div class="field"><label>Email</label><input class="input" name="email" type="email" required placeholder="teammate@example.com"></div>
                        <div class="field"><label>Workspace role</label><select class="select" name="role">
                                <option value="member">Member</option>
                                <option value="admin">Admin</option>
                            </select></div><button class="btn" type="submit">Add or update member</button>
                    </div>
                </form><?php else: ?><p class="description">Only Workspace Owners and Admins can add or remove workspace members.</p><?php endif; ?>
        </div>
    </div>
</div>