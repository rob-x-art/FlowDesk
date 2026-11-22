<?php
$p = project_data((int)($_GET['id'] ?? 0), (int)$user['id']);
$members = many('SELECT u.id,u.name,u.email,pm.role FROM project_members pm JOIN users u ON u.id=pm.user_id WHERE pm.project_id=? ORDER BY pm.role,u.name', [$p['id']]);
$eligible = many('SELECT u.id,u.name,u.email FROM workspace_members wm JOIN users u ON u.id=wm.user_id WHERE wm.workspace_id=? AND u.id<>? AND u.is_suspended=0 ORDER BY u.name', [$p['workspace_id'], $p['owner_id']]);
$summary = one("SELECT COUNT(*) total,COALESCE(SUM(status='done'),0) done FROM tasks WHERE project_id=?", [$p['id']]);
?>
<div class="page-title">
    <div>
        <div class="eyebrow">PROJECTS / DETAILS</div>
        <h1><?= h($p['name']) ?></h1>
        <p class="description"><?= h($p['description'] ?: 'Organize tasks and people in this project.') ?></p>
    </div><a class="btn" href="<?= h(path(['page' => 'board', 'id' => $p['id']])) ?>"><span class="material-symbols-outlined">view_kanban</span>Open task board</a>
</div>
<div class="grid" style="margin-bottom:22px">
    <div class="col-4">
        <div class="stat-card">
            <div class="stat-label">Project owner</div>
            <div style="font-size:17px;font-weight:800"><?= h($p['owner_name']) ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card">
            <div class="stat-label">My project role</div>
            <div class="stat-value" style="font-size:22px"><?= h(ucfirst($p['my_role'])) ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card">
            <div class="stat-label">Tasks completed</div>
            <div class="stat-value" style="font-size:22px"><?= (int)$summary['done'] ?> / <?= (int)$summary['total'] ?></div>
        </div>
    </div>
</div>
<div class="grid">
    <div class="col-6">
        <div class="panel">
            <div class="section-head">
                <h2>Project members</h2><span class="badge green">1 Owner</span>
            </div>
            <div class="list-row">
                <div class="profile-head"><span class="avatar"><?= h(initials($p['owner_name'])) ?></span>
                    <div><strong><?= h($p['owner_name']) ?></strong>
                        <div class="footnote">Project owner · full control</div>
                    </div>
                </div><span class="badge green">Owner</span>
            </div>
            <?php foreach ($members as $m): ?><div class="list-row">
                    <div class="profile-head"><span class="avatar"><?= h(initials($m['name'])) ?></span>
                        <div><strong><?= h($m['name']) ?></strong>
                            <div class="footnote"><?= h($m['email']) ?></div>
                        </div>
                    </div>
                    <div class="inline-actions"><span class="badge gray"><?= h(ucfirst($m['role'])) ?></span><?php if (project_permission($p, 'manage')): ?><form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove_project_member"><input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>"><button class="btn danger sm" data-confirm="Remove this member from the project?" type="submit">Remove</button></form><?php endif; ?></div>
                </div><?php endforeach; ?>
            <?php if (project_permission($p, 'manage')): ?><h3 style="margin-top:25px">Assign or change a project role</h3>
                <p class="footnote">Only existing workspace members can join a project. Updating an existing person's role is supported.</p>
                <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add_project_member"><input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>">
                    <div class="field-grid">
                        <div class="field"><label>User</label><select class="select" name="user_id" required><?php foreach ($eligible as $m): ?><option value="<?= (int)$m['id'] ?>"><?= h($m['name'] . ' (' . $m['email'] . ')') ?></option><?php endforeach; ?></select></div>
                        <div class="field"><label>Role</label><select class="select" name="role">
                                <option value="member">Member</option>
                                <option value="admin">Admin</option>
                                <option value="viewer">Viewer</option>
                            </select></div>
                    </div>
                    <div class="form-actions"><button class="btn" <?= !$eligible ? 'disabled' : '' ?> type="submit">Save project role</button><a class="small-link" href="<?= h(path(['page' => 'team', 'w' => $p['workspace_id']])) ?>">Manage workspace team</a></div>
                </form><?php endif; ?>
        </div>
    </div>
    <div class="col-6">
        <div class="panel">
            <h2>Project preferences</h2><?php if (project_permission($p, 'manage')): ?><p class="description" style="font-size:12px;margin-bottom:20px">Only the project owner can edit this information.</p>
                <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="update_project"><input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>">
                    <div class="stack" style="gap:14px">
                        <div class="field"><label>Project name</label><input class="input" name="name" required maxlength="160" value="<?= h($p['name']) ?>"></div>
                        <div class="field"><label>Description</label><textarea class="textarea" name="description"><?= h($p['description']) ?></textarea></div>
                        <div class="field-grid">
                            <div class="field"><label>Status</label><select class="select" name="status"><?php foreach (['active', 'completed', 'archived'] as $x): ?><option value="<?= $x ?>" <?= $p['status'] === $x ? 'selected' : '' ?>><?= h(ucfirst($x)) ?></option><?php endforeach; ?></select></div>
                            <div class="field"><label>Deadline</label><input class="input" type="date" name="due_date" value="<?= h($p['due_date']) ?>"></div>
                        </div><button class="btn" type="submit">Save project</button>
                    </div>
                </form><?php else: ?><p class="description">You can view this project, but only its owner can change its settings and manage project roles.</p><?php endif; ?>
        </div>
    </div>
</div>