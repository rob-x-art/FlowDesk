<?php

declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require dirname(__DIR__) . '/app/actions.php';
    try {
        handle_action();
    } catch (DomainException $e) {
        flash($e->getMessage(), 'error');
        redirect_after_post();
    } catch (PDOException $e) {
        error_log('FlowDesk database: ' . $e->getMessage());
        flash('Database operation failed. Please check your connection and try again.', 'error');
        redirect_after_post();
    } catch (Throwable $e) {
        error_log('FlowDesk error: ' . $e->getMessage());
        flash('Something went wrong. Check the server logs.', 'error');
        redirect_after_post();
    }
    exit;
}

$page = (string)($_GET['page'] ?? 'dashboard');
if (!in_array($page, ['login', 'register', 'dashboard', 'projects', 'project', 'board', 'tasks', 'team', 'settings', 'calendar', 'analytics', 'search', 'admin', 'admin-users', 'admin-workspaces'], true)) {
    http_response_code(404);
    exit('404 — Page not found.');
}
if ($page === 'login' || $page === 'register') {
    if (current_user()) go();
    require dirname(__DIR__) . '/app/views/auth.php';
    exit;
}
$user = must_login();
if (str_starts_with($page, 'admin')) must_admin();
$workspaceList = workspace_list((int)$user['id']);
$ws = selected_workspace((int)$user['id']);
$pageTitle = match ($page) {
    'dashboard' => 'Dashboard',
    'projects' => 'Projects',
    'project' => 'Project Details',
    'board' => 'Task Board',
    'tasks' => 'Tasks & Boards',
    'team' => 'Team',
    'settings' => 'Settings',
    'calendar' => 'Calendar',
    'analytics' => 'Analytics',
    'search' => 'Search',
    'admin' => 'Admin Overview',
    'admin-users' => 'Users · Admin',
    'admin-workspaces' => 'Workspaces · Admin',
    default => 'FlowDesk'
};
require dirname(__DIR__) . '/app/views/shell-header.php';
try {
    require dirname(__DIR__) . '/app/views/' . $page . '.php';
} catch (DomainException $e) {
    http_response_code(403);
    echo '<div class="panel"><h2>Access denied</h2><p>' . h($e->getMessage()) . '</p><a class="btn outline" href="' . h(path()) . '">Back to dashboard</a></div>';
} catch (PDOException $e) {
    error_log('FlowDesk db view: ' . $e->getMessage());
    http_response_code(500);
    echo '<div class="panel"><h2>Database connection issue</h2><p>Check your MySQL settings in config/local.php and import database/schema.sql.</p></div>';
}
require dirname(__DIR__) . '/app/views/shell-footer.php';
