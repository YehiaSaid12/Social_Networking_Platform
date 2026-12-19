<?php
require 'common.php';
$id=require_login();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_post();
    $target=(int)($_POST['target'] ?? 0);
    $action=$_POST['action'] ?? '';
    if ($action==='send' && $target!==$id && query('SELECT user_id FROM users WHERE user_id=?',[$target])->fetch()) {
        try {
            query('INSERT INTO friendships(requester_id,addressee_id) VALUES(?,?)',[$id,$target]);
        }
        catch(PDOException $ex) {
            if ($ex->getCode()!=='23000') throw $ex;
        }
    }
    elseif (in_array($action,['Accepted','Declined'],true)) {
        query("UPDATE friendships SET status=?,responded_at=NOW() WHERE friendship_id=? AND addressee_id=? AND status='Pending'",[$action,$target,$id]);
    }
    redirect('friends.php');
}
// Retrieve matching users and incoming friend requests.
$search=trim($_GET['q'] ?? '');
$people=query('SELECT u.user_id,u.username,u.bio,f.status FROM users u LEFT JOIN friendships f ON (f.requester_id=? AND f.addressee_id=u.user_id) OR (f.addressee_id=? AND f.requester_id=u.user_id) WHERE u.user_id<>? AND u.username LIKE ? ORDER BY u.username',[$id,$id,$id,'%'.$search.'%'])->fetchAll();
$requests=query("SELECT f.friendship_id,u.username FROM friendships f JOIN users u ON u.user_id=f.requester_id WHERE f.addressee_id=? AND f.status='Pending'",[$id])->fetchAll();
page_start('Friends');?>
<section class="card">
<h2>Incoming requests</h2><?php if (!$requests) echo '<p>No pending requests.</p>';
foreach($requests as $r): ?>
<form method="post"><?php csrf();?><input type="hidden" name="target" value="<?=$r['friendship_id']?>"><?=e($r['username'])?> <button name="action" value="Accepted">Accept</button> <button name="action" value="Declined">Decline</button>
</form><?php endforeach;?></section>
<section class="card">
<h2>Find people</h2>
<form method="get">
<input name="q" placeholder="Search username" value="<?=e($search)?>">
<button>Search</button>
</form>
<?php foreach($people as $p): ?><div class="person"><strong><?=e($p['username'])?></strong>
<p><?=e($p['bio'])?></p><?php if ($p['status']): ?><?=e($p['status'])?><?php else: ?><form method="post"><?php csrf();?><input type="hidden" name="target" value="<?=$p['user_id']?>">
<button name="action" value="send">Send request</button>
</form><?php endif;?></div><?php endforeach;?></section><?php page_end();?>
