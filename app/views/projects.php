<?php $projects = $ws ? visible_projects((int)$ws['id'], (int)$user['id'], true) : []; ?>
<div class="page-title">
    <div>
        <div class="eyebrow">WORKSPACE / PROJECTS</div>
        <h1>Projects</h1>
        <p class="description">Every project has one owner. Owners control project access and roles.</p>
    </div>
</div>
<div class="grid">
    <div class="col-8">
        <div class="panel">
            <div class="section-head">
                <h2>All accessible projects</h2><span class="badge green"><?= count($projects) ?> projects</span>
            </div>
            <?php if (!$projects): ?><div class="empty">There are no projects in this workspace that you can access. Start by creating one.</div><?php else: ?><div class="grid"><?php foreach ($projects as $p): $pct = (int)$p['task_count'] ? round($p['done_count'] * 100 / $p['task_count']) : 0; ?><div class="col-6"><a class="project-card" href="<?= h(path(['page' => 'project', 'id' => $p['id']])) ?>">
                                <div class="row">
                                    <h3><?= h($p['name']) ?></h3><span class="badge <?= $p['status'] === 'archived' ? 'gray' : ($p['status'] === 'completed' ? 'green' : 'blue') ?>"><?= h(ucfirst($p['status'])) ?></span>
                                </div>
                                <p class="muted" style="font-size:12px;min-height:25px"><?= h(scut($p['description'] ?? '', 110)) ?></p><small>Owned by <?= h($p['owner_name']) ?></small>
                                <div class="row"><small><?= (int)$p['task_count'] ?> tasks</small><strong><?= $pct ?>%</strong></div>
                                <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
                            </a></div><?php endforeach; ?></div><?php endif; ?>
        </div>
    </div>
    <div class="col-4">
        <div class="panel">
            <h2>Create a project</h2>
            <p class="description" style="font-size:12px;margin-bottom:17px">You'll automatically become the only owner of this project.</p>
            <form method="post" action="<?= h(path()) ?>"><?= csrf_field() ?><?= return_fields('projects', $ws['id'] ?? null) ?><input type="hidden" name="action" value="create_project"><input type="hidden" name="workspace_id" value="<?= (int)($ws['id'] ?? 0) ?>">
                <div class="stack" style="gap:14px">
                    <div class="field"><label for="project_name">Project name</label><input class="input" name="name" id="project_name" placeholder="Website redesign" required maxlength="160"></div>
                    <div class="field"><label for="project_description">Description</label><textarea class="textarea" name="description" id="project_description" placeholder="What will your team achieve?"></textarea></div>
                    <div class="field"><label for="project_due">Target deadline (optional)</label><input class="input" id="project_due" type="date" name="due_date"></div><button class="btn full" type="submit"><span class="material-symbols-outlined">add</span>Create project</button>
                </div>
            </form>
        </div>
    </div>
</div>