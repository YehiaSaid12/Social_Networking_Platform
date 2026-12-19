<?php
require 'common.php';
if (current_user_id()) redirect('feed.php');
page_start('Welcome to ConnectSphere');?>
<section class="card">
<p>Connect with friends, share updates and join study groups.</p><a href="register.php">Create an account</a> or <a href="login.php">log in</a>.</section><?php page_end();?>
