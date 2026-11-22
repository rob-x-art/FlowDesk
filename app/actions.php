<?php
declare(strict_types=1);

function handle_action(): void {
    check_csrf($_POST['csrf'] ?? null);
    $action=(string)($_POST['action'] ?? '');
    if ($action === 'register') {
        if (current_user()) go();
        $name=required_field('name',100);
        $email=strtolower(required_field('email',254));
        $password=(string)($_POST['password'] ?? '');
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
        if (strlen($password)<10 || strlen($password)>72) throw new DomainException('Password must be 10–72 bytes long.');
        if (!hash_equals($password, (string)($_POST['password_confirm'] ?? ''))) throw new DomainException('Passwords do not match.');
        if (one('SELECT id FROM users WHERE email=?',[$email])) throw new DomainException('This email address is already registered.');
        $pdo=db(); $pdo->beginTransaction();
        try {
            query('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            $id=(int)$pdo->lastInsertId();
            $slug=unique_slug($name.'-workspace');
            query('INSERT INTO workspaces(owner_id,name,slug) VALUES(?,?,?)',[$id,$name."'s Workspace",$slug]);
            $workspaceId=(int)$pdo->lastInsertId();
            query("INSERT INTO workspace_members(workspace_id,user_id,role) VALUES(?,?,'owner')",[$workspaceId,$id]);
            audit($id,'user.registered','user',$id,'Personal workspace created');
            $pdo->commit();
        } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
        session_regenerate_id(true);
        $_SESSION['user_id']=$id; $_SESSION['workspace_id']=$workspaceId;
        flash('Your account and personal workspace are ready.'); go();
    }
    if ($action === 'login') {
        $email=strtolower(required_field('email',254));
        $password=(string)($_POST['password'] ?? '');
        if (value('SELECT COUNT(*) FROM login_attempts WHERE email=? AND attempted_at > NOW()-INTERVAL 15 MINUTE',[$email]) >= 5) {
            throw new DomainException('Too many attempts. Try again in about 15 minutes.');
        }
        $u=one('SELECT id,password_hash,is_suspended FROM users WHERE email=?',[$email]);
        if (!$u || !password_verify($password,$u['password_hash']) || (int)$u['is_suspended']===1) {
            query('INSERT INTO login_attempts(email) VALUES(?)',[$email]);
            throw new DomainException('Invalid credentials or account unavailable.');
        }
        query('DELETE FROM login_attempts WHERE email=? OR attempted_at<NOW()-INTERVAL 1 DAY',[$email]);
        if (password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT)) query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$u['id']]);
        session_regenerate_id(true);
        $_SESSION['user_id']=(int)$u['id']; unset($_SESSION['workspace_id']);
        flash('Welcome back!'); go();
    }
    if ($action === 'logout') {
        $_SESSION=[]; session_regenerate_id(true);
        flash('You have signed out.'); go(['page'=>'login']);
    }

    $user=must_login(); $uid=(int)$user['id'];
    switch($action) {
        case 'create_workspace':
            $name=required_field('name',150);
            $pdo=db();$pdo->beginTransaction();
            try {
                query('INSERT INTO workspaces(owner_id,name,slug) VALUES(?,?,?)',[$uid,$name,unique_slug($name)]);
                $wid=(int)$pdo->lastInsertId();
                query("INSERT INTO workspace_members(workspace_id,user_id,role) VALUES(?,?,'owner')",[$wid,$uid]);
                audit($uid,'workspace.created','workspace',$wid,$name); $pdo->commit();
            } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
            $_SESSION['workspace_id']=$wid; flash('Workspace created.');go(['page'=>'dashboard','w'=>$wid]);
        case 'update_workspace':
            $wid=(int)($_POST['workspace_id'] ?? 0);$w=require_workspace($wid,$uid);
            if(!can_manage_workspace($w))throw new DomainException('Only workspace owners and admins can change workspace settings.');
            $name=required_field('name',150);
            $slug=required_field('slug',90);
            if(!preg_match('/^[a-z0-9][a-z0-9-]{2,59}$/',$slug))throw new DomainException('Slug must use 3–60 lowercase letters, numbers or hyphens.');
            $taken=one('SELECT id FROM workspaces WHERE slug=? AND id<>?',[$slug,$wid]);
            if($taken)throw new DomainException('That workspace slug is already in use.');
            $view=valid_choice(field('default_view',20),['kanban','list','calendar'],'default view');
            $timezone=valid_choice(field('timezone',64),['Asia/Yerevan','UTC','Europe/London','Europe/Berlin','America/New_York','America/Los_Angeles'],'timezone');
            $days=$_POST['days'] ?? [];
            if(!is_array($days))throw new DomainException('Invalid working days.');
            $bits='';for($i=0;$i<7;$i++)$bits.=in_array((string)$i,$days,true)?'1':'0';
            query('UPDATE workspaces SET name=?,slug=?,default_view=?,timezone=?,working_days=? WHERE id=?',[$name,$slug,$view,$timezone,$bits,$wid]);
            audit($uid,'workspace.updated','workspace',$wid,$name);flash('Workspace settings saved.');go(['page'=>'settings','w'=>$wid,'tab'=>'workspace']);
        case 'add_workspace_member':
            $wid=(int)($_POST['workspace_id'] ?? 0);$w=require_workspace($wid,$uid);
            if(!can_manage_workspace($w))throw new DomainException('You cannot manage workspace members.');
            $email=strtolower(required_field('email',254));
            $role=valid_choice(field('role',20),['admin','member'],'workspace role');
            $invitee=one('SELECT id FROM users WHERE email=? AND is_suspended=0',[$email]);
            if(!$invitee)throw new DomainException('The user must register on FlowDesk before you can add them.');
            if((int)$invitee['id']===(int)$w['owner_id'])throw new DomainException('Workspace owner already belongs here.');
            query('INSERT INTO workspace_members(workspace_id,user_id,role) VALUES(?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role)',[$wid,$invitee['id'],$role]);
            audit($uid,'workspace.member_added','workspace',$wid,$email.' → '.$role);
            flash('Team member added or updated.');go(['page'=>'team','w'=>$wid]);
        case 'remove_workspace_member':
            $wid=(int)($_POST['workspace_id'] ?? 0);$w=require_workspace($wid,$uid);
            if(!can_manage_workspace($w))throw new DomainException('Not allowed.');
            $target=(int)($_POST['user_id'] ?? 0);
            if($target===(int)$w['owner_id'] || $target===$uid)throw new DomainException('You cannot remove yourself or the workspace owner.');
            if((int)value('SELECT COUNT(*) FROM projects WHERE workspace_id=? AND owner_id=?',[$wid,$target])>0)
                throw new DomainException('This person owns projects. Ownership must be transferred before removal.');
            $pdo=db();$pdo->beginTransaction();
            try {
                query('DELETE pm FROM project_members pm JOIN projects p ON p.id=pm.project_id WHERE p.workspace_id=? AND pm.user_id=?',[$wid,$target]);
                query('DELETE FROM workspace_members WHERE workspace_id=? AND user_id=?',[$wid,$target]);
                audit($uid,'workspace.member_removed','workspace',$wid,'User #'.$target);$pdo->commit();
            } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
            flash('Member removed.');go(['page'=>'team','w'=>$wid]);
        case 'create_project':
            $wid=(int)($_POST['workspace_id'] ?? 0);require_workspace($wid,$uid);
            $name=required_field('name',160);
            $description=field('description',3000);$due=valid_date(field('due_date',10));
            query('INSERT INTO projects(workspace_id,owner_id,name,description,due_date) VALUES(?,?,?,?,?)',[$wid,$uid,$name,$description,$due]);
            $pid=(int)db()->lastInsertId();
            audit($uid,'project.created','project',$pid,$name);
            flash('Project created. You are its owner.');go(['page'=>'project','id'=>$pid,'w'=>$wid]);
        case 'update_project':
            $pid=(int)($_POST['project_id'] ?? 0);$p=project_data($pid,$uid);ensure_project_permission($p,'manage');
            $name=required_field('name',160);
            $description=field('description',3000);
            $status=valid_choice(field('status',20),['active','completed','archived'],'project status');
            $due=valid_date(field('due_date',10));
            query('UPDATE projects SET name=?,description=?,status=?,due_date=? WHERE id=?',[$name,$description,$status,$due,$pid]);
            audit($uid,'project.updated','project',$pid,$name.' → '.$status);
            flash('Project updated.');go(['page'=>'project','id'=>$pid,'w'=>$p['workspace_id']]);
        case 'add_project_member':
            $pid=(int)($_POST['project_id'] ?? 0);$p=project_data($pid,$uid);ensure_project_permission($p,'manage');
            $target=(int)($_POST['user_id'] ?? 0);
            if($target===(int)$p['owner_id'])throw new DomainException('The owner already has full access.');
            if(!one('SELECT 1 FROM workspace_members WHERE workspace_id=? AND user_id=?',[$p['workspace_id'],$target]))throw new DomainException('Add that user to the workspace first.');
            $role=valid_choice(field('role',20),['admin','member','viewer'],'project role');
            query('INSERT INTO project_members(project_id,user_id,role) VALUES(?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role)',[$pid,$target,$role]);
            audit($uid,'project.role_assigned','project',$pid,'User #'.$target.' → '.$role);
            flash('Project access updated.');go(['page'=>'project','id'=>$pid,'w'=>$p['workspace_id']]);
        case 'remove_project_member':
            $pid=(int)($_POST['project_id'] ?? 0);$p=project_data($pid,$uid);ensure_project_permission($p,'manage');
            query('DELETE FROM project_members WHERE project_id=? AND user_id=?',[$pid,(int)($_POST['user_id'] ?? 0)]);
            flash('Project member removed.');go(['page'=>'project','id'=>$pid,'w'=>$p['workspace_id']]);
        case 'create_task':
            $pid=(int)($_POST['project_id'] ?? 0);$p=project_data($pid,$uid);ensure_project_permission($p,'edit');
            $title=required_field('title',180);
            $desc=field('description',4000);
            $status=valid_choice(field('status',30),['backlog','todo','in_progress','in_review','done'],'task status');
            $priority=valid_choice(field('priority',10),['low','medium','high','urgent'],'priority');
            $assigned=(int)($_POST['assigned_to'] ?? 0) ?: null;
            if($assigned!==null && $assigned!==(int)$p['owner_id'] && !one('SELECT 1 FROM project_members WHERE project_id=? AND user_id=?',[$pid,$assigned])) throw new DomainException('Assignee must be a project member.');
            $due=valid_date(field('due_date',10));
            query('INSERT INTO tasks(project_id,created_by,assigned_to,title,description,status,priority,due_date,completed_at,position) VALUES(?,?,?,?,?,?,?,?,?,?)',[
                $pid,$uid,$assigned,$title,$desc,$status,$priority,$due,$status==='done'?date('Y-m-d H:i:s'):null,(int)value('SELECT COALESCE(MAX(position),0)+1 FROM tasks t WHERE project_id=? AND status=?',[$pid,$status])]);
            audit($uid,'task.created','task',(int)db()->lastInsertId(),$title);
            flash('Task created.');go(['page'=>'board','id'=>$pid,'w'=>$p['workspace_id']]);
        case 'update_task':
            $tid=(int)($_POST['task_id'] ?? 0);$t=task_data($tid,$uid);$p=$t['_project'];ensure_project_permission($p,'edit');
            $title=required_field('title',180);$desc=field('description',4000);
            $status=valid_choice(field('status',30),['backlog','todo','in_progress','in_review','done'],'task status');
            $priority=valid_choice(field('priority',10),['low','medium','high','urgent'],'priority');
            $assigned=(int)($_POST['assigned_to'] ?? 0) ?: null;
            if($assigned!==null && $assigned!==(int)$p['owner_id'] && !one('SELECT 1 FROM project_members WHERE project_id=? AND user_id=?',[$p['id'],$assigned])) throw new DomainException('Assignee must be a project member.');
            $due=valid_date(field('due_date',10));
            query('UPDATE tasks SET title=?,description=?,status=?,priority=?,assigned_to=?,due_date=?,completed_at=CASE WHEN ?=? THEN COALESCE(completed_at,NOW()) ELSE NULL END WHERE id=?',[$title,$desc,$status,$priority,$assigned,$due,$status,'done',$tid]);
            audit($uid,'task.updated','task',$tid,$title);flash('Task updated.');go(['page'=>'board','id'=>$p['id'],'w'=>$p['workspace_id']]);
        case 'move_task':
            $tid=(int)($_POST['task_id'] ?? 0);$t=task_data($tid,$uid);$p=$t['_project'];ensure_project_permission($p,'edit');
            $status=valid_choice(field('status',30),['backlog','todo','in_progress','in_review','done'],'task status');
            $position=(int)value('SELECT COALESCE(MAX(position),0)+1 FROM tasks WHERE project_id=? AND status=?',[$p['id'],$status]);
            query('UPDATE tasks SET status=?,position=?,completed_at=CASE WHEN ?=? THEN COALESCE(completed_at,NOW()) ELSE NULL END WHERE id=?',[$status,$position,$status,'done',$tid]);
            flash('Task moved.');go(['page'=>'board','id'=>$p['id'],'w'=>$p['workspace_id']]);
        case 'delete_task':
            $tid=(int)($_POST['task_id'] ?? 0);$t=task_data($tid,$uid);$p=$t['_project'];ensure_project_permission($p,'delete_task');
            query('DELETE FROM tasks WHERE id=?',[$tid]);audit($uid,'task.deleted','task',$tid,$t['title']);
            flash('Task deleted.');go(['page'=>'board','id'=>$p['id'],'w'=>$p['workspace_id']]);
        case 'comment_task':
            $tid=(int)($_POST['task_id'] ?? 0);$t=task_data($tid,$uid);$p=$t['_project'];
            $body=required_field('body',2000);
            query('INSERT INTO task_comments(task_id,author_id,body) VALUES(?,?,?)',[$tid,$uid,$body]);
            flash('Comment added.');go(['page'=>'board','id'=>$p['id'],'w'=>$p['workspace_id'],'task'=>$tid]);
        case 'update_profile':
            $name=required_field('name',100);
            query('UPDATE users SET name=? WHERE id=?',[$name,$uid]);
            flash('Profile updated.');go(['page'=>'settings','tab'=>'profile']);
        case 'change_password':
            $old=(string)($_POST['current_password'] ?? '');$password=(string)($_POST['new_password'] ?? '');
            $row=one('SELECT password_hash FROM users WHERE id=?',[$uid]);
            if(!$row || !password_verify($old,$row['password_hash']))throw new DomainException('Current password is incorrect.');
            if(strlen($password)<10 || strlen($password)>72)throw new DomainException('New password must be 10–72 bytes long.');
            if(!hash_equals($password,(string)($_POST['new_password_confirm'] ?? '')))throw new DomainException('New passwords do not match.');
            query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$uid]);
            session_regenerate_id(true);flash('Password changed.');go(['page'=>'settings','tab'=>'profile']);
        case 'admin_suspend_user':
            must_admin();$target=(int)($_POST['user_id'] ?? 0);
            if($target===$uid)throw new DomainException('You cannot suspend your own account.');
            $other=one('SELECT id,is_system_admin,is_suspended FROM users WHERE id=?',[$target]);
            if(!$other)throw new DomainException('User not found.');
            if((int)$other['is_system_admin']===1)throw new DomainException('System administrators cannot be suspended from the web panel.');
            $suspended=(int)$other['is_suspended']===1?0:1;
            query('UPDATE users SET is_suspended=? WHERE id=?',[$suspended,$target]);
            audit($uid,$suspended?'admin.user_suspended':'admin.user_reactivated','user',$target);
            flash('Account status updated.');go(['page'=>'admin-users']);
        default: throw new DomainException('Unknown action.');
    }
}
