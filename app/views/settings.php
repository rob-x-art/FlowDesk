<?php $tab = in_array($_GET['tab'] ?? '', ['profile', 'workspace'], true) ? $_GET['tab'] : 'workspace';
$isManager = $ws && can_manage_workspace($ws);
$days = str_split($ws['working_days'] ?? '1111100'); ?>
<div class="page-title">
    <div>
        <div class="eyebrow"><span class="material-symbols-outlined" style="vertical-align:middle;font-size:16px">tune</span> CONFIGURATION HUB</div>
        <h1>Settings</h1>
        <p class="description">Manage your personal profile, shared workspace parameters, and team preferences.</p>
    </div>
    <div class="badge green" style="padding:13px 16px">Workspace · <?= h($ws['name'] ?? 'None') ?></div>
</div>
<div class="tabs"><a class="<?= $tab === 'profile' ? 'active' : '' ?>" href="<?= h(path(['page' => 'settings', 'w' => $ws['id'] ?? 0, 'tab' => 'profile'])) ?>">◉ Profile</a><a class="<?= $tab === 'workspace' ? 'active' : '' ?>" href="<?= h(path(['page' => 'settings', 'w' => $ws['id'] ?? 0, 'tab' => 'workspace'])) ?>">▦ Workspace & Team</a></div>
<?php if ($tab === 'profile'): ?>
    <div class="stack">
        <div class="panel settings-block">
            <div class="section-head">
                <div>
                    <h2>Profile details</h2>
                    <p class="description" style="font-size:12px">Choose how teammates see your name.</p>
                </div>
            </div>
            <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="update_profile">
                <div class="field-grid">
                    <div class="field"><label>Full name</label><input class="input" name="name" value="<?= h($user['name']) ?>" maxlength="100" required></div>
                    <div class="field"><label>Email address</label><input class="input" value="<?= h($user['email']) ?>" disabled><span class="hint">Email changes are not included in this starter release.</span></div>
                </div>
                <div class="form-actions"><button class="btn">Save profile</button></div>
            </form>
        </div>
        <div class="panel settings-block">
            <h2>Change password</h2>
            <p class="description" style="font-size:12px;margin-bottom:20px">You'll need your current password to make this change.</p>
            <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="change_password">
                <div class="field-grid">
                    <div class="field"><label>Current password</label><input class="input" type="password" name="current_password" autocomplete="current-password" required></div>
                    <div class="field"><label>New password</label><input class="input" type="password" name="new_password" minlength="10" autocomplete="new-password" required></div>
                    <div class="field"><label>Confirm new password</label><input class="input" type="password" name="new_password_confirm" minlength="10" autocomplete="new-password" required></div>
                </div>
                <div class="form-actions"><button class="btn">Update password</button></div>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="stack">
        <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="update_workspace"><input type="hidden" name="workspace_id" value="<?= (int)$ws['id'] ?>">
            <div class="panel settings-block">
                <div class="section-head">
                    <div class="profile-head"><span class="stat-icon"><span class="material-symbols-outlined">badge</span></span>
                        <div>
                            <h2>Workspace Details</h2>
                            <p class="description" style="font-size:12px">The foundational identity visible to every collaborator on FlowDesk.</p>
                        </div>
                    </div>
                </div>
                <div class="grid">
                    <div class="col-4">
                        <div class="field"><label>Workspace Icon</label>
                            <div class="profile-head">
                                <div class="brandmark" style="height:64px;width:64px;font-size:23px"><?= h(initials($ws['name'])) ?></div><small>Generated from the workspace name.<br>File upload is not enabled yet.</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="field"><label>Workspace Name</label><input class="input" name="name" value="<?= h($ws['name']) ?>" required maxlength="150" <?= !$isManager ? 'disabled' : '' ?>><span class="hint">Displayed on dashboards and team reports.</span></div>
                    </div>
                    <div class="col-4">
                        <div class="field"><label>Team URL Slug</label><input class="input" name="slug" value="<?= h($ws['slug']) ?>" required pattern="[a-z0-9][a-z0-9-]{2,59}" <?= !$isManager ? 'disabled' : '' ?>><span class="hint">Unique workspace identifier.</span></div>
                    </div>
                </div>
            </div>
            <div class="panel settings-block" style="margin-top:24px">
                <div class="section-head">
                    <div class="profile-head"><span class="stat-icon"><span class="material-symbols-outlined">display_settings</span></span>
                        <div>
                            <h2>Default Project Preferences</h2>
                            <p class="description" style="font-size:12px">Set the default view, working days, and workspace timezone.</p>
                        </div>
                    </div>
                </div>
                <div class="grid">
                    <div class="col-4">
                        <div class="field"><label>Initial Board Perspective</label><select class="select" name="default_view" <?= !$isManager ? 'disabled' : '' ?>><?php foreach (['kanban' => 'Kanban', 'list' => 'List View', 'calendar' => 'Calendar'] as $k => $v): ?><option value="<?= $k ?>" <?= $ws['default_view'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select><span class="hint">Preference saved for future interface modes.</span></div>
                    </div>
                    <div class="col-4">
                        <div class="field"><label>Official Working Days</label>
                            <div class="check-days" style="padding-top:9px"><?php foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $i => $d): ?><label class="badge gray"><input type="checkbox" name="days[]" value="<?= $i ?>" <?= $days[$i] === '1' ? 'checked' : '' ?> <?= !$isManager ? 'disabled' : '' ?>><?= $d ?></label><?php endforeach; ?></div><span class="hint">Saved as a weekly preference.</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="field"><label>Primary Timezone</label><select class="select" name="timezone" <?= !$isManager ? 'disabled' : '' ?>><?php foreach (['Asia/Yerevan' => '(GMT+04:00) Yerevan', 'UTC' => '(GMT+00:00) UTC', 'Europe/London' => 'London', 'Europe/Berlin' => 'Berlin', 'America/New_York' => 'Eastern Time', 'America/Los_Angeles' => 'Pacific Time'] as $k => $v): ?><option value="<?= h($k) ?>" <?= $ws['timezone'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
                    </div>
                </div>
            </div>
            <?php if ($isManager): ?><div class="panel" style="display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap;margin-top:24px"><span class="muted" style="font-size:13px">Changes apply immediately across your workspace.</span><button class="btn" type="submit"><span class="material-symbols-outlined">done_all</span> Save Preferences</button></div><?php else: ?><div class="tip" style="margin-top:22px">You can view these settings. Only a Workspace Owner or Admin can modify them.</div><?php endif; ?>
        </form>
        <div class="panel settings-block">
            <div class="section-head">
                <div>
                    <h2>Your workspaces</h2>
                    <p class="description" style="font-size:12px">Every registered user can create unlimited independent workspaces.</p>
                </div>
            </div>
            <div class="grid">
                <div class="col-6">
                    <div class="stack" style="gap:10px"><?php foreach ($workspaceList as $other): ?><a class="project-card" style="padding:13px" href="<?= h(path(['page' => 'dashboard', 'w' => $other['id']])) ?>">
                                <div class="row"><strong><?= h($other['name']) ?></strong><span class="badge gray"><?= h(ucfirst($other['member_role'])) ?></span></div>
                            </a><?php endforeach; ?></div>
                </div>
                <div class="col-6">
                    <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="create_workspace">
                        <div class="field"><label>Create another workspace</label><input class="input" name="name" required maxlength="150" placeholder="My new studio"></div>
                        <div class="form-actions"><button class="btn" type="submit"><span class="material-symbols-outlined">add</span>Create workspace</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>