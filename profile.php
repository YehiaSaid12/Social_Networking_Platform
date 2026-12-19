<?php
require 'common.php';
$id=require_login();
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_post();
    try {
        $bio=trim($_POST['bio'] ?? '');
        if (strlen($bio)>2000) throw new RuntimeException('Bio is too long.');
        $photo=upload_image('photo');
        query('UPDATE users SET bio=?, profile_photo_path=COALESCE(?,profile_photo_path) WHERE user_id=?',[$bio,$photo,$id]);
        message('Profile updated.','profile.php');
    }
    catch(RuntimeException $ex) {
        message($ex->getMessage(),'profile.php');
    }
}
$user=query('SELECT * FROM users WHERE user_id=?',[$id])->fetch();
page_start('Your profile');?>
<section class="card"><?php if ($user['profile_photo_path']): ?><img class="avatar" src="photo.php?id=<?=$id?>" alt="Profile photo"><?php endif;?>
<h2><?=e($user['username'])?></h2>
<p><?=e($user['email'])?> · Joined <?=e($user['joined_at'])?></p>
<form method="post" enctype="multipart/form-data"><?php csrf();?><label>Bio</label>
<textarea name="bio" maxlength="2000"><?=e($user['bio'])?></textarea>
<label>Profile photo</label>
<input type="file" name="photo" accept="image/*">
<button>Save profile</button>
</form>
</section><?php page_end();?>
