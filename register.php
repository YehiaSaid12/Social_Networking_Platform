<?php
require 'common.php';
if (current_user_id()) redirect('feed.php');
$error = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_post();
    $name=trim($_POST['username'] ?? '');
    $email=trim($_POST['email'] ?? '');
    $password=$_POST['password'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $name) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>255 || strlen($password)<8 || strlen($password)>72) $error='Use a valid email, username (3–50 letters, digits or underscores), and password (8–72 bytes).';
    else {
        try {
            query('INSERT INTO users(username,email,password_hash) VALUES(?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            message('Account created. Please log in.','login.php');
        }
        catch(PDOException $ex) {
            if ($ex->getCode()!=='23000') throw $ex;
            $error='Username or email already exists.';
        }
    }
}
page_start('Register');?>
<section class="card">
<p class="error"><?=e($error)?></p>
<form method="post"><?php csrf();?>
<label>Username</label>
<input name="username" required maxlength="50">
<label>Email</label>
<input type="email" name="email" required>
<label>Password</label>
<input type="password" name="password" minlength="8" required>
<button>Create account</button>
</form>
</section><?php page_end();?>
