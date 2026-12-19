<?php
require 'common.php';
check_post();
$_SESSION=[];
session_destroy();
redirect('login.php');