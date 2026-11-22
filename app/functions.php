<?php
declare(strict_types=1);

function slen(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s); }
function scut(string $s,int $max): string { return function_exists('mb_substr') ? mb_substr($s,0,$max) : substr($s,0,$max); }
function h(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function path(array $query = []): string {
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    return $script . ($query ? '?' . http_build_query($query) : '');
}
function asset(string $file): string {
    $base = rtrim(str_replace('index.php', '', $_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/');
    return $base . '/assets/' . ltrim($file, '/');
}
function go(array $params = ['page'=>'dashboard']): never {
    header('Location: ' . path($params), true, 303);
    exit;
}
function flash(string $message, string $type='success'): void { $_SESSION['flash'] = ['text'=>$message,'type'=>$type]; }
function get_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function check_csrf(?string $token): void {
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) throw new DomainException('Security token expired. Refresh the page and try again.');
}
function query(string $sql, array $params=[]): PDOStatement {
    $s = db()->prepare($sql); $s->execute($params); return $s;
}
function one(string $sql, array $params=[]): ?array { $row=query($sql,$params)->fetch(); return $row ?: null; }
function many(string $sql, array $params=[]): array { return query($sql,$params)->fetchAll(); }
function value(string $sql, array $params=[]): mixed { return query($sql,$params)->fetchColumn(); }
function current_user(): ?array {
    $id = (int)($_SESSION['user_id'] ?? 0);
    if ($id < 1) return null;
    $user = one('SELECT id,name,email,is_system_admin,is_suspended,created_at FROM users WHERE id=?',[$id]);
    if (!$user || (int)$user['is_suspended'] === 1) {
        unset($_SESSION['user_id'], $_SESSION['workspace_id']);
        return null;
    }
    return $user;
}
function must_login(): array { $user=current_user(); if (!$user) go(['page'=>'login']); return $user; }
function must_admin(): array {
    $u=must_login(); if (!(int)$u['is_system_admin']) { http_response_code(403); exit('403 — Not authorized.'); }
    return $u;
}
function workspace_list(int $userId): array {
    return many('SELECT w.*, wm.role AS member_role FROM workspaces w JOIN workspace_members wm ON wm.workspace_id=w.id AND wm.user_id=? ORDER BY w.created_at DESC,w.id DESC',[$userId]);
}
function selected_workspace(int $userId): ?array {
    $rows=workspace_list($userId);
    if (!$rows) return null;
    $wanted=(int)($_GET['w'] ?? $_SESSION['workspace_id'] ?? 0);
    foreach ($rows as $row) if ((int)$row['id']===$wanted) { $_SESSION['workspace_id']=$wanted; return $row; }
    $_SESSION['workspace_id']=(int)$rows[0]['id']; return $rows[0];
}
function require_workspace(int $id, int $userId): array {
    $w=one('SELECT w.*,wm.role AS member_role FROM workspaces w JOIN workspace_members wm ON wm.workspace_id=w.id WHERE w.id=? AND wm.user_id=?',[$id,$userId]);
    if (!$w) throw new DomainException('Workspace not found or access denied.');
    return $w;
}
function can_manage_workspace(array $w): bool { return in_array($w['member_role'], ['owner','admin'],true); }
function visible_projects(int $workspaceId, int $userId, bool $includeArchived=false): array {
    $sql="SELECT p.*, u.name AS owner_name, (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS task_count,
      (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='done') AS done_count
      FROM projects p JOIN users u ON u.id=p.owner_id
      WHERE p.workspace_id=? AND (p.owner_id=? OR EXISTS(SELECT 1 FROM project_members pm WHERE pm.project_id=p.id AND pm.user_id=?))";
    if (!$includeArchived) $sql .= " AND p.status!='archived'";
    return many($sql.' ORDER BY p.created_at DESC,p.id DESC',[$workspaceId,$userId,$userId]);
}
function project_data(int $projectId, int $userId): array {
    $p=one('SELECT p.*,u.name AS owner_name FROM projects p JOIN users u ON u.id=p.owner_id WHERE p.id=?',[$projectId]);
    if (!$p) throw new DomainException('Project not found.');
    require_workspace((int)$p['workspace_id'],$userId);
    if ((int)$p['owner_id'] === $userId) { $p['my_role']='owner'; return $p; }
    $m=one('SELECT role FROM project_members WHERE project_id=? AND user_id=?',[$projectId,$userId]);
    if (!$m) throw new DomainException('You do not have access to this project.');
    $p['my_role']=$m['role']; return $p;
}
function project_permission(array $p, string $permission): bool {
    $r=$p['my_role'];
    return match($permission) {
        'view' => true,
        'edit' => in_array($r,['owner','admin','member'],true),
        'delete_task' => in_array($r,['owner','admin'],true),
        'manage' => $r==='owner',
        default => false,
    };
}
function ensure_project_permission(array $p,string $perm): void {
    if (!project_permission($p,$perm)) throw new DomainException('Your project role does not allow this action.');
}
function task_data(int $taskId, int $userId): array {
    $t=one('SELECT * FROM tasks WHERE id=?',[$taskId]);
    if (!$t) throw new DomainException('Task not found.');
    $t['_project']=project_data((int)$t['project_id'],$userId);
    return $t;
}
function field(string $key,int $max=255): string {
    $v=trim((string)($_POST[$key] ?? ''));
    if (slen($v)>$max) throw new DomainException(ucfirst(str_replace('_',' ',$key)).' is too long.');
    return $v;
}
function required_field(string $key,int $max=255): string {
    $v=field($key,$max); if ($v==='') throw new DomainException(ucfirst(str_replace('_',' ',$key)).' is required.'); return $v;
}
function valid_date(?string $date): ?string {
    if (!$date) return null;
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    if (!$d || $d->format('Y-m-d')!==$date) throw new DomainException('Invalid date.');
    return $date;
}
function valid_choice(string $v,array $allowed,string $label): string {
    if (!in_array($v,$allowed,true)) throw new DomainException('Invalid '.$label.'.'); return $v;
}
function audit(?int $actor,string $action,?string $type=null,?int $target=null,string $message=''): void {
    query('INSERT INTO audit_logs (actor_id,action,target_type,target_id,message) VALUES(?,?,?,?,?)',[$actor,$action,$type,$target,scut($message,255)]);
}
function slugify(string $value): string {
    $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-', $value),'-'));
    return $slug ?: 'workspace';
}
function unique_slug(string $name): string {
    $root=substr(slugify($name),0,48);
    for($n=0;$n<10;$n++) { $slug=$root.'-'.bin2hex(random_bytes(3)); if(!one('SELECT id FROM workspaces WHERE slug=?',[$slug])) return $slug; }
    throw new RuntimeException('Unable to generate a workspace slug.');
}
function redirect_after_post(): never {
    $allowed=['dashboard','projects','project','tasks','board','team','settings','calendar','analytics','admin','admin-users','admin-workspaces','search','login','register'];
    $p=(string)($_POST['return_page'] ?? 'dashboard');
    if (!in_array($p,$allowed,true)) $p='dashboard';
    $params=['page'=>$p];
    foreach (['w','id','month'] as $key) {
        if (isset($_POST['return_'.$key])) {
            $v=(string)$_POST['return_'.$key];
            if ($key==='month' && preg_match('/^\d{4}-\d{2}$/',$v)) $params['month']=$v;
            if ($key!=='month' && ctype_digit($v) && (int)$v>0) $params[$key]=(int)$v;
        }
    }
    go($params);
}
function return_fields(string $page,?int $workspaceId=null,?int $id=null): string {
    $s='<input type="hidden" name="return_page" value="'.h($page).'">';
    if ($workspaceId) $s.='<input type="hidden" name="return_w" value="'.$workspaceId.'">';
    if ($id) $s.='<input type="hidden" name="return_id" value="'.$id.'">';
    return $s;
}
function duration_label(?string $date): string { return $date ? date('M j, Y',strtotime($date)) : 'No deadline'; }
function initials(string $name): string { return strtoupper(scut(trim($name),1)); }
function label_status(string $s): string { return ucwords(str_replace('_',' ',$s)); }
