<?php
session_start();
require_once "../config/db.php";

// Ensure admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../public/login.php");
    exit();
}

$message = "";
$admin_id = null;

// Try to get admin_id from session or fallback using username
if (isset($_SESSION['admin_id'])) {
    $admin_id = $_SESSION['admin_id'];
} elseif (isset($_SESSION['username'])) {
    $stmt = $pdo->prepare("SELECT admin_id FROM admins WHERE username = ?");
    $stmt->execute([$_SESSION['username']]);
    $admin = $stmt->fetch();
    if ($admin) {
        $admin_id = $admin['admin_id'];
        $_SESSION['admin_id'] = $admin_id; // cache it
    } else {
        die("Admin user not found in the system.");
    }
} else {
    die("Session error. Please login again.");
}

// Handle new post
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['title'], $_POST['content'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);

    if (!empty($title) && !empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO news (title, content, posted_by, date_posted) VALUES (?, ?, ?, NOW())");
        if ($stmt->execute([$title, $content, $admin_id])) {
            $message = "<span style='color:green;'>News posted successfully.</span>";
        } else {
            $message = "<span style='color:red;'>Failed to post news.</span>";
        }
    } else {
        $message = "<span style='color:red;'>Both fields are required.</span>";
    }
}

// Handle deletion
if (isset($_GET['delete'])) {
    $news_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM news WHERE news_id = ?");
    $stmt->execute([$news_id]);
    header("Location: admin_news.php");
    exit();
}

// Fetch all news with admin username
$stmt = $pdo->query("
    SELECT n.*, a.username 
    FROM news n 
    LEFT JOIN admins a ON n.posted_by = a.admin_id 
    ORDER BY n.date_posted DESC
");
$newsList = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Post News</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 20px;
        }

        h2 {
            color: #2c3e50;
            text-align: center;
        }

        form {
            max-width: 600px;
            margin: 20px auto;
            background: #fff;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border-radius: 8px;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        input[type="submit"] {
            background-color: #2980b9;
            color: white;
            border: none;
            padding: 10px 20px;
            cursor: pointer;
            border-radius: 4px;
        }

        input[type="submit"]:hover {
            background-color: #1f6aa5;
        }

        .message {
            text-align: center;
            margin-bottom: 15px;
        }

        .news-list {
            max-width: 800px;
            margin: 30px auto;
        }

        .news-item {
            background: #fff;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 5px solid #2980b9;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .news-item h3 {
            margin: 0 0 10px;
        }

        .news-meta {
            font-size: 0.85rem;
            color: #777;
            margin-bottom: 8px;
        }

        .delete-link {
            float: right;
            color: red;
            text-decoration: none;
        }

        .delete-link:hover {
            text-decoration: underline;
        }

        .back-link {
            text-align: center;
            margin-top: 30px;
        }

        .back-link a {
            color: #2980b9;
            text-decoration: none;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<h2>Post News / Announcement</h2>

<div class="message"><?= $message ?></div>

<form method="post">
    <input type="text" name="title" placeholder="Enter news title" required>
    <textarea name="content" placeholder="Write the news content..." rows="5" required></textarea>
    <input type="submit" value="Post News">
</form>

<div class="news-list">
    <h3 style="text-align:center;">Posted News</h3>
    <?php if (count($newsList) > 0): ?>
        <?php foreach ($newsList as $news): ?>
            <div class="news-item">
                <a class="delete-link" href="?delete=<?= $news['news_id'] ?>" onclick="return confirm('Are you sure you want to delete this news?');">Delete</a>
                <h3><?= htmlspecialchars($news['title']) ?></h3>
                <div class="news-meta">
                    Posted by <?= htmlspecialchars($news['username'] ?? 'Admin') ?> on <?= date("F j, Y", strtotime($news['date_posted'])) ?>
                </div>
                <p><?= nl2br(htmlspecialchars($news['content'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align:center;">No news has been posted yet.</p>
    <?php endif; ?>
</div>

<div class="back-link">
    <a href="admin.php">Back to Admin Dashboard</a>
</div>

</body>
</html>
