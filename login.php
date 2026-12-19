<?php
require 'common.php';
if (current_user_id()) redirect('feed.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_post();
    $user=query('SELECT * FROM users WHERE email=?',[trim($_POST['email'] ?? '')])->fetch();
    if ($user && password_verify($_POST['password'] ?? '',$user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']=$user['user_id'];
        unset($_SESSION['csrf']);
        redirect('feed.php');
    }
    $error='Invalid email or password.';
}
page_start('Login');?>
<section class="card">
<p class="error"><?=e($error)?></p>
<form method="post"><?php csrf();?><label>Email</label>
<input type="email" name="email" required>
<label>Password</label>
<input type="password" name="password" required>
<button>Login</button>
</form>
</section><?php page_end();?>
