<?php
require 'common.php';
require_login();
$path=query('SELECT profile_photo_path FROM users WHERE user_id=?',[(int)($_GET['id'] ?? 0)])->fetchColumn();
if (!$path || !preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|gif|webp)$~',$path) || !is_file(__DIR__.'/'.$path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file(__DIR__.'/'.$path));
header('X-Content-Type-Options: nosniff');
readfile(__DIR__.'/'.$path);