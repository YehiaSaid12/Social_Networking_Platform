<?php
require 'common.php';
require 'posts.php';
$id=require_login();
$discover=isset($_GET['public']);
post_actions($id,null,$discover?'feed.php?public=1':'feed.php');
page_start($discover?'Public posts':'Your newsfeed');?>
<p><a href="feed.php">Friends feed</a> · <a href="feed.php?public=1">Discover public posts</a>
</p>
<?php post_form();
show_posts($id,null,$discover);
page_end();?>
