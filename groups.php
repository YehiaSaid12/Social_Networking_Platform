<?php
require 'common.php';
require 'posts.php';
$id=require_login();
$group=(int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_post();
    $action=$_POST['action'] ?? '';
    if ($action==='create') {
        $name=trim($_POST['name'] ?? '');
        $description=trim($_POST['description'] ?? '');
        if (!$name || strlen($name)>100 || strlen($description)>2000) message('Enter a valid group name and description.','groups.php');
        try {
            $pdo->beginTransaction();
            query('INSERT INTO interest_groups(creator_id,name,description) VALUES(?,?,?)',[$id,$name,$description]);
            $new=$pdo->lastInsertId();
            query("INSERT INTO group_members(group_id,user_id,role) VALUES(?,?,'Admin')",[$new,$id]);
            $pdo->commit();
            redirect('groups.php?id='.$new);
        }
        catch(PDOException $ex) {
            $pdo->rollBack();
            if ($ex->getCode()!=='23000') throw $ex;
            message('Group name already exists.','groups.php');
        }
    }
    if ($action==='join' || $action==='leave') {
        if (!query('SELECT 1 FROM interest_groups WHERE group_id=?',[$group])->fetch()) redirect('groups.php');
        if ($action==='join') query("INSERT INTO group_members(group_id,user_id,role) VALUES(?,?,'Member') ON DUPLICATE KEY UPDATE role=role",[$group,$id]);
        else query("DELETE FROM group_members WHERE group_id=? AND user_id=? AND role='Member'",[$group,$id]);
        redirect('groups.php?id='.$group);
    }
    if ($group) post_actions($id,$group,'groups.php?id='.$group);
}
if ($group) {
    $g=query('SELECT g.*,m.role FROM interest_groups g LEFT JOIN group_members m ON m.group_id=g.group_id AND m.user_id=? WHERE g.group_id=?',[$id,$group])->fetch();
    if (!$g) redirect('groups.php');
    page_start($g['name']);?>
    <section class="card">
<p><?=e($g['description'])?></p>
<p>Role: <?=e($g['role'] ?? 'Not a member')?></p><a href="groups.php">All groups</a>
    <?php if ($g['role']!=='Admin'): ?><form method="post"><?php csrf();?><button name="action" value="<?=$g['role']?'leave':'join'?>"><?=$g['role']?'Leave':'Join'?> group</button>
</form><?php else: ?><p class="muted">Group creators remain administrators.</p><?php endif;?></section>
    <?php if ($g['role']) {
        post_form();
        show_posts($id,$group);
    }
    else echo '<p>Join to view group posts.</p>';
    page_end();
    exit;
}
$groups=query('SELECT g.*,m.role FROM interest_groups g LEFT JOIN group_members m ON m.group_id=g.group_id AND m.user_id=? ORDER BY g.name',[$id])->fetchAll();
page_start('Interest groups');?>
<section class="card">
<h2>Create a group</h2>
<form method="post"><?php csrf();?><label>Name</label>
<input name="name" required maxlength="100">
<label>Description</label>
<textarea name="description" maxlength="2000">
</textarea>
<button name="action" value="create">Create</button>
</form>
</section>
<?php foreach($groups as $g): ?><section class="card">
<h2><a href="groups.php?id=<?=$g['group_id']?>"><?=e($g['name'])?></a>
</h2>
<p><?=e($g['description'])?></p>
<p><?=e($g['role'] ?? 'Not a member')?></p>
</section><?php endforeach;
page_end();?>
