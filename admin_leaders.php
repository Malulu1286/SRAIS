<?php
session_start();
require_once "../config/db.php";

// Restrict access to admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../public/login.php");
    exit();
}

$message = "";

// Handle leader assignment
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $member_id = $_POST['member_id'];
    $position = trim($_POST['position']);
    $term_start = $_POST['term_start'];
    $term_end = $_POST['term_end'];

    if ($member_id && $position && $term_start && $term_end) {
        $stmt = $pdo->prepare("INSERT INTO leaders (member_id, position, term_start, term_end) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$member_id, $position, $term_start, $term_end])) {
            $message = "<span style='color:green;'>Leader assigned successfully.</span>";
        } else {
            $message = "<span style='color:red;'>Failed to assign leader.</span>";
        }
    } else {
        $message = "<span style='color:red;'>All fields are required.</span>";
    }
}

// Handle deletion
if (isset($_GET['delete'])) {
    $leader_id = intval($_GET['delete']);
    $pdo->prepare("DELETE FROM leaders WHERE leader_id = ?")->execute([$leader_id]);
    header("Location: admin_leaders.php");
    exit();
}

// Fetch leaders
$stmt = $pdo->prepare("
    SELECT l.*, m.full_name, u.username 
    FROM leaders l
    JOIN members m ON l.member_id = m.member_id
    JOIN users u ON m.user_id = u.user_id
    ORDER BY l.term_start DESC
");
$stmt->execute();
$leaders = $stmt->fetchAll();

// Fetch members for dropdown
$members = $pdo->query("
    SELECT m.member_id, m.full_name, u.username 
    FROM members m
    JOIN users u ON m.user_id = u.user_id
    ORDER BY m.full_name ASC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Manage Leaders</title>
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
            max-width: 700px;
            margin: 20px auto;
            background: #fff;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border-radius: 8px;
        }

        input, select {
            padding: 10px;
            margin: 10px 0;
            width: 100%;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        input[type="submit"] {
            background-color: #2980b9;
            color: white;
            cursor: pointer;
        }

        input[type="submit"]:hover {
            background-color: #1f6aa5;
        }

        .message {
            text-align: center;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px auto;
            background: #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }

        th, td {
            padding: 12px;
            border: 1px solid #ccc;
            text-align: left;
        }

        th {
            background: #2980b9;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .delete-link {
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

<h2>Manage Leadership Roles</h2>

<div class="message"><?= $message ?></div>

<form method="post">
    <label>Member:</label>
    <select name="member_id" required>
        <option value="">-- Select Member --</option>
        <?php foreach ($members as $m): ?>
            <option value="<?= $m['member_id'] ?>">
                <?= htmlspecialchars($m['full_name']) ?> (@<?= htmlspecialchars($m['username']) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label>Position:</label>
    <input type="text" name="position" placeholder="e.g. Chairperson" required>

    <label>Term Start:</label>
    <input type="date" name="term_start" required>

    <label>Term End:</label>
    <input type="date" name="term_end" required>

    <input type="submit" value="Assign Leader">
</form>

<?php if (count($leaders) > 0): ?>
    <h3 style="text-align:center;">Current Leaders</h3>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Member</th>
                <th>Username</th>
                <th>Position</th>
                <th>Start</th>
                <th>End</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($leaders as $i => $l): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($l['full_name']) ?></td>
                    <td><?= htmlspecialchars($l['username']) ?></td>
                    <td><?= htmlspecialchars($l['position']) ?></td>
                    <td><?= $l['term_start'] ?></td>
                    <td><?= $l['term_end'] ?></td>
                    <td>
                        <a class="delete-link" href="?delete=<?= $l['leader_id'] ?>" onclick="return confirm('Remove this leader?');">Remove</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="text-align:center; color:red;">No leaders assigned yet.</p>
<?php endif; ?>

<div class="back-link">
    <a href="admin.php">← Back to Admin Dashboard</a>
</div>

</body>
</html>
