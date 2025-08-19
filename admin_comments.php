<?php
session_start();
require_once "../config/db.php";

// Ensure admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../public/login.php");
    exit();
}

$message = "";

// Handle delete action
if (isset($_GET['delete'])) {
    $comment_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM comments WHERE comment_id = ?");
    $stmt->execute([$comment_id]);
    $message = "<span style='color: green;'>Comment deleted successfully.</span>";
}

// Fetch comments with member info
$stmt = $pdo->prepare("
    SELECT c.comment_id, c.content, c.created_at, m.full_name, u.username
    FROM comments c
    JOIN members m ON c.member_id = m.member_id
    JOIN users u ON m.user_id = u.user_id
    ORDER BY c.created_at DESC
");
$stmt->execute();
$comments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - View Comments</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f2f5;
            padding: 20px;
            margin: 0;
        }

        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
        }

        .message {
            text-align: center;
            margin-bottom: 15px;
            font-weight: bold;
        }

        .comment-box {
            max-width: 850px;
            margin: 0 auto 20px;
            background: #fff;
            border-left: 5px solid #2980b9;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: relative;
        }

        .comment-box h4 {
            margin: 0 0 10px;
            font-size: 1rem;
            color: #2980b9;
        }

        .comment-box p {
            margin: 0 0 10px;
            font-size: 0.95rem;
            color: #333;
        }

        .comment-box small {
            color: #777;
            font-size: 0.85rem;
        }

        .delete-link {
            position: absolute;
            top: 15px;
            right: 15px;
            color: red;
            text-decoration: none;
            font-size: 0.85rem;
        }

        .delete-link:hover {
            text-decoration: underline;
        }

        .back-link {
            text-align: center;
            margin-top: 30px;
        }

        .back-link a {
            text-decoration: none;
            color: #2980b9;
            font-weight: bold;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<h2>🗨️ Member Comments</h2>

<div class="message"><?= $message ?></div>

<?php if (count($comments) > 0): ?>
    <?php foreach ($comments as $comment): ?>
        <div class="comment-box">
            <a class="delete-link" href="?delete=<?= $comment['comment_id'] ?>" onclick="return confirm('Are you sure you want to delete this comment?');">Delete</a>
            <h4><?= htmlspecialchars($comment['full_name']) ?> (@<?= htmlspecialchars($comment['username']) ?>)</h4>
            <p><?= nl2br(htmlspecialchars($comment['content'])) ?></p>
            <small>Posted on <?= date("F j, Y - g:i A", strtotime($comment['created_at'])) ?></small>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="text-align: center; color: red;">No comments have been posted yet.</p>
<?php endif; ?>

<div class="back-link">
    <a href="admin.php">Back to Admin Dashboard</a>
</div>

</body>
</html>
