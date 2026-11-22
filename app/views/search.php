<?php
$q = trim((string)($_GET['q'] ?? ''));
if (strlen($q) > 100) $q = substr($q, 0, 100);
$projects = $ws ? visible_projects((int)$ws['id'], (int)$user['id']) : [];
$matchingProjects = array_values(array_filter($projects, fn($p) => $q !== '' && (stripos($p['name'], $q) !== false || stripos($p['description'] ?? '', $q) !== false)));
$matchingTasks = [];
$ids = array_map(fn($p) => (int)$p['id'], $projects);
if ($q !== '' && $ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $matchingTasks = many("SELECT t.*,p.name project_name FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.project_id IN ($in) AND (t.title LIKE ? OR t.description LIKE ?) ORDER BY t.updated_at DESC LIMIT 100", [...$ids, '%' . $q . '%', '%' . $q . '%']);
}
?>
<div class="page-title">
    <div>
        <div class="eyebrow">WORKSPACE / SEARCH</div>
        <h1>Search</h1>
        <p class="description"><?= $q !== '' ? 'Results for “' . h($q) . '”' : 'Search projects and tasks using the search bar.' ?></p>
    </div>
</div>
<div class="grid">
    <div class="col-6">
        <div class="panel">
            <h2>Projects (<?= count($matchingProjects) ?>)</h2><?php foreach ($matchingProjects as $p): ?><div class="list-row"><a style="font-weight:750" href="<?= h(path(['page' => 'project', 'id' => $p['id']])) ?>"><?= h($p['name']) ?></a><span class="badge gray"><?= h($p['status']) ?></span></div><?php endforeach; ?><?php if (!$matchingProjects): ?><p class="muted">No matching projects.</p><?php endif; ?>
        </div>
    </div>
    <div class="col-6">
        <div class="panel">
            <h2>Tasks (<?= count($matchingTasks) ?>)</h2><?php foreach ($matchingTasks as $t): ?><div class="list-row">
                    <div><a style="font-weight:750" href="<?= h(path(['page' => 'board', 'id' => $t['project_id'], 'task' => $t['id']])) ?>#task-<?= (int)$t['id'] ?>"><?= h($t['title']) ?></a>
                        <div class="footnote"><?= h($t['project_name']) ?></div>
                    </div><span class="badge gray"><?= h(label_status($t['status'])) ?></span>
                </div><?php endforeach; ?><?php if (!$matchingTasks): ?><p class="muted">No matching tasks.</p><?php endif; ?>
        </div>
    </div>
</div>