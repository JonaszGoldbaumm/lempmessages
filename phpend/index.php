<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'components/navbar.php';
require_once 'controller.php';

$result = $mysqli->query("SELECT posts.id, posts.content, users.username, posts.created_at
    FROM posts
    JOIN users ON posts.user_id = users.id
    ORDER BY posts.created_at DESC");
?>

<html>
    <head>
        <title>Main page</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
        <h1>Message Feed</h1>
        
        <?php if (is_logged_in()): ?>
        <form method="POST" action="controller.php">
            <input type="hidden" name="action" value="add_post">
            <textarea name="content" placeholder="Write something..." required></textarea><br>
            <button type="submit">Post</button>
        </form>
        <?php endif; ?>

        <?php while($post = $result->fetch_assoc()): ?>
            <?php include 'components/post.php'; ?>
        <?php endwhile; ?>

        <script src="assets/script.js"></script>
    </body>
</html>