<?php
// The same visibility rule is used for reading and interacting with posts.
function visible_posts_sql() {
    return "(p.author_id=? OR p.visibility='Public' OR EXISTS (
        SELECT 1 FROM friendships f WHERE f.status='Accepted' AND
        ((f.requester_id=? AND f.addressee_id=p.author_id) OR
         (f.addressee_id=? AND f.requester_id=p.author_id))))
        AND (p.group_id IS NULL OR EXISTS (SELECT 1 FROM group_members gm WHERE gm.group_id=p.group_id AND gm.user_id=?))";
}
// Handle publishing, commenting and reaction changes.
function post_actions($id,$group,$back) {
    if ($_SERVER['REQUEST_METHOD']!=='POST') return;
    check_post();
    $action=$_POST['action'] ?? '';
    try {
        if ($group && !query('SELECT 1 FROM group_members WHERE group_id=? AND user_id=?',[$group,$id])->fetch()) throw new RuntimeException('Join the group first.');
        if ($action==='post') {
            $content=trim($_POST['content'] ?? '');
            $visibility=$_POST['visibility'] ?? 'Public';
            if (!$content || strlen($content)>5000 || !in_array($visibility,['Public','Friends Only'],true)) throw new RuntimeException('Enter a valid post.');
            query('INSERT INTO posts(author_id,group_id,content,image_path,visibility) VALUES(?,?,?,?,?)',[$id,$group,$content,upload_image('image'),$visibility]);
        }
        elseif (in_array($action,['comment','react'],true)) {
            $post=(int)($_POST['post_id'] ?? 0);
            if (!query('SELECT p.post_id FROM posts p WHERE p.post_id=? AND '.visible_posts_sql(),[$post,$id,$id,$id,$id])->fetch()) throw new RuntimeException('Post unavailable.');
            if ($action==='comment') {
                $content=trim($_POST['content'] ?? '');
                if (!$content || strlen($content)>2000) throw new RuntimeException('Enter a valid comment.');
                query('INSERT INTO comments(post_id,author_id,content) VALUES(?,?,?)',[$post,$id,$content]);
            }
            else {
                $type=$_POST['reaction'] ?? '';
                if (!in_array($type,['Like','Love','Insightful'],true)) throw new RuntimeException('Invalid reaction.');
                $old=query('SELECT reaction_type FROM reactions WHERE user_id=? AND post_id=?',[$id,$post])->fetchColumn();
                if ($old===$type) query('DELETE FROM reactions WHERE user_id=? AND post_id=?',[$id,$post]);
                else query('INSERT INTO reactions(user_id,post_id,reaction_type) VALUES(?,?,?) ON DUPLICATE KEY UPDATE reaction_type=VALUES(reaction_type)',[$id,$post,$type]);
            }
        }
    }
    catch(PDOException $ex) {
        throw $ex;
    }
    catch(RuntimeException $ex) {
        message($ex->getMessage(),$back);
    }
    redirect($back);
}
function post_form() {?>
<section class="card">
<form method="post" enctype="multipart/form-data"><?php csrf();?><label>Create a post</label>
<textarea name="content" required maxlength="5000">
</textarea>
<label>Image (optional)</label>
<input type="file" name="image" accept="image/*">
<label>Visibility</label>
<select name="visibility"><option>Public</option><option>Friends Only</option>
</select>
<button name="action" value="post">Publish</button>
</form>
</section>
<?php }
// Retrieve and display the feed for the selected audience.
function show_posts($id,$group=null,$discover=false) {
    // Aggregate separately to avoid multiplying comments by reactions.
    $sql="SELECT p.*,u.username,u.profile_photo_path,COALESCE(c.total,0) AS comments_count,COALESCE(r.total,0) AS reactions_count,m.reaction_type AS my_reaction
    FROM posts p JOIN users u ON u.user_id=p.author_id
    LEFT JOIN (SELECT post_id,COUNT(*) AS total FROM comments GROUP BY post_id) c ON c.post_id=p.post_id
    LEFT JOIN (SELECT post_id,COUNT(*) AS total FROM reactions GROUP BY post_id) r ON r.post_id=p.post_id
    LEFT JOIN reactions m ON m.post_id=p.post_id AND m.user_id=? WHERE ".visible_posts_sql();
    $args=[$id,$id,$id,$id,$id];
    if ($group) {
        $sql.=' AND p.group_id=?';
        $args[]=$group;
    }
    else {
        $sql.=' AND p.group_id IS NULL';
        if ($discover) $sql.=" AND p.visibility='Public'";
        else {
            $sql.=" AND (p.author_id=? OR EXISTS (SELECT 1 FROM friendships f WHERE f.status='Accepted' AND ((f.requester_id=? AND f.addressee_id=p.author_id) OR (f.addressee_id=? AND f.requester_id=p.author_id))))";
            array_push($args,$id,$id,$id);
        }
    }
    $posts=query($sql.' ORDER BY p.created_at DESC,p.post_id DESC',$args)->fetchAll();
    if (!$posts) echo '<p>No posts yet.</p>';
    foreach($posts as $p): ?>
    <article class="card">
<h3><?php if ($p['profile_photo_path']): ?><img class="avatar small" src="photo.php?id=<?=$p['author_id']?>" alt=""><?php endif;?><?=e($p['username'])?></h3>
<p class="muted"><?=e($p['created_at'])?> · <?=e($p['visibility'])?></p>
<p class="content"><?=nl2br(e($p['content']))?></p>
    <?php if ($p['image_path']): ?><img class="post-image" src="media.php?id=<?=$p['post_id']?>" alt="Post image"><?php endif;?>
    <p><?=$p['reactions_count']?> reactions · <?=$p['comments_count']?> comments</p>
    <form method="post" class="reactions"><?php csrf();?><input type="hidden" name="action" value="react">
<input type="hidden" name="post_id" value="<?=$p['post_id']?>"><?php foreach(['Like','Love','Insightful'] as $type): ?><button class="<?=$p['my_reaction']===$type?'selected':''?>" name="reaction" value="<?=$type?>"><?=$type?></button><?php endforeach;?></form>
    <?php $comments=query('SELECT c.content,c.created_at,u.username FROM comments c JOIN users u ON u.user_id=c.author_id WHERE c.post_id=? ORDER BY c.created_at,c.comment_id',[$p['post_id']])->fetchAll();
    foreach($comments as $c): ?><p class="comment"><strong><?=e($c['username'])?></strong> <?=e($c['content'])?> <small><?=e($c['created_at'])?></small>
</p><?php endforeach;?>
    <form method="post"><?php csrf();?><input type="hidden" name="post_id" value="<?=$p['post_id']?>">
<input name="content" placeholder="Write a comment" required maxlength="2000">
<button name="action" value="comment">Comment</button>
</form>
</article>
    <?php endforeach;
}