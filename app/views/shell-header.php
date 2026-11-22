<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
    <title><?= h($pageTitle ?? 'Dashboard') ?> · FlowDesk</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Material+Symbols+Outlined" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(asset('css/app.css')) ?>">
</head>

<body>
    <div class="app-shell">
        <div class="overlay" id="overlay"></div>
        <aside class="sidebar" id="sidebar">
            <div>
                <div class="brand"><span class="brandmark">F</span> FlowDesk <span class="badge green" style="margin-left:auto;font-size:10px">Free Forever</span></div>
                <div class="workspace-picker">
                    <form method="get" action="<?= h(path()) ?>"><input type="hidden" name="page" value="dashboard"><select name="w" aria-label="Select workspace" onchange="this.form.submit()">
                            <?php foreach ($workspaceList as $switchW): ?><option value="<?= (int)$switchW['id'] ?>" <?= $ws && (int)$switchW['id'] === (int)$ws['id'] ? 'selected' : '' ?>><?= h($switchW['name']) ?></option><?php endforeach; ?></select></form>
                </div>
                <nav class="nav" aria-label="Main navigation">
                    <?php $menu = [['dashboard', 'home', 'Dashboard'], ['projects', 'folder', 'Projects'], ['tasks', 'view_kanban', 'Tasks & Boards'], ['team', 'group', 'Team'], ['calendar', 'calendar_today', 'Calendar'], ['analytics', 'bar_chart', 'Analytics'], ['settings', 'settings', 'Settings']];
                    foreach ($menu as [$p, $icon, $name]): ?><a class="<?= $page === $p || ($page === 'project' || $page === 'board') && $p === 'projects' ? 'active' : '' ?>" href="<?= h(path(['page' => $p, 'w' => (int)($ws['id'] ?? 0)])) ?>"><span class="material-symbols-outlined"><?= $icon ?></span><?= h($name) ?></a><?php endforeach; ?>
                    <?php if ((int)$user['is_system_admin']): ?><a class="<?= str_starts_with($page, 'admin') ? 'active' : '' ?>" href="<?= h(path(['page' => 'admin'])) ?>"><span class="material-symbols-outlined">admin_panel_settings</span>System Admin</a><?php endif; ?>
                </nav>
            </div>
            <div class="sidebar-foot"><a class="btn soft full" href="<?= h(path(['page' => 'team', 'w' => (int)($ws['id'] ?? 0)])) ?>"><span class="material-symbols-outlined">person_add</span> Manage team</a>
                <div class="userbox">
                    <div class="avatar"><?= h(initials($user['name'])) ?></div>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:750;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($user['name']) ?></div>
                        <div class="small-link" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($user['email']) ?></div>
                    </div>
                    <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn outline sm" type="submit" title="Sign out" aria-label="Sign out"><span class="material-symbols-outlined">logout</span></button></form>
                </div>
            </div>
        </aside>
        <div class="content-shell">
            <header class="topbar"><button class="sidebar-toggle" id="sidebar-toggle" aria-label="Open navigation"><span class="material-symbols-outlined">menu</span></button>
                <form class="topbar-search" method="get" action="<?= h(path()) ?>"><span class="material-symbols-outlined" style="color:var(--muted)">search</span><input type="hidden" name="page" value="search"><input type="hidden" name="w" value="<?= (int)($ws['id'] ?? 0) ?>"><input aria-label="Search projects and tasks" name="q" placeholder="Search projects, tasks, or teammates..." value="<?= h($_GET['q'] ?? '') ?>"></form>
                <div class="topbar-actions"><a class="btn" href="<?= h(path(['page' => 'tasks', 'w' => (int)($ws['id'] ?? 0), 'new' => 1])) ?>"><span class="material-symbols-outlined">add</span> New Task</a>
                    <div class="avatar" title="<?= h($user['name']) ?>"><span class="material-symbols-outlined">person</span></div>
                </div>
            </header>
            <main class="page-content">
                <?php if ($message = get_flash()): ?><div class="notice <?= $message['type'] === 'error' ? 'error' : '' ?>" role="alert"><?= h($message['text']) ?></div><?php endif; ?>