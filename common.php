<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/db.php';
// Prepare and execute SQL with bound parameters.
function query($sql, $args = []) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function redirect($page) {
    header('Location: '.$page);
    exit;
}
function token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf() {
    echo '<input type="hidden" name="csrf" value="'.e(token()).'">';
}
function check_post() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(token(), $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid request.');
    }
}
// Validate uploaded images before saving them..
function upload_image($field) {
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5*1024*1024) throw new RuntimeException('Choose an image under 5 MB.');
    $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime]) || !getimagesize($file['tmp_name'])) throw new RuntimeException('Invalid image.');
    $dir = __DIR__.'/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Upload folder unavailable.');
    if (file_put_contents($dir.'/.htaccess', "Require all denied\n") === false) throw new RuntimeException('Upload protection unavailable.');
    $path = 'uploads/'.bin2hex(random_bytes(16)).'.'.$types[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__.'/'.$path)) throw new RuntimeException('Upload failed.');
    return $path;
}
function page_start($title) {?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($title)?> | ConnectSphere</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header><a class="brand" href="index.php">ConnectSphere</a>
<nav>
<?php if (current_user_id()): ?>
<a href="feed.php">Feed</a><a href="friends.php">Friends</a><a href="groups.php">Groups</a><a href="profile.php">Profile</a>
<form class="inline" method="post" action="logout.php"><?php csrf();?><button>Log out</button>
</form>
<?php else: ?><a href="login.php">Login</a><a href="register.php">Register</a><?php endif;?></nav>
</header>
<main>
<h1><?=e($title)?></h1>
<?php if (isset($_SESSION['message'])): ?><p class="notice"><?=e($_SESSION['message'])?></p><?php unset($_SESSION['message']);
    endif;
}
function page_end() {
    echo '</main></body></html>';
}
function message($text, $page) {
    $_SESSION['message']=$text;
    redirect($page);
}
