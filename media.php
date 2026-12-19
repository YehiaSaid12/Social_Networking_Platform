<?php
require 'common.php';
require 'posts.php';
$id=require_login();
$path=query('SELECT p.image_path FROM posts p WHERE p.post_id=? AND '.visible_posts_sql(),[(int)($_GET['id'] ?? 0),$id,$id,$id,$id])->fetchColumn();
if (!$path || !preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|gif|webp)$~',$path) || !is_file(__DIR__.'/'.$path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file(__DIR__.'/'.$path));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile(__DIR__.'/'.$path);