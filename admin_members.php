<?php
session_start();
require_once "../config/db.php";

// Ensure admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin/admin_login.php");
    exit();
}

// Handle deletion
if (isset($_GET['delete'])) {
    $memberId = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
    if ($stmt->execute([$memberId])) {
        echo "<script>alert('Member deleted successfully.'); window.location='admin_members.php';</script>";
        exit();
    } else {
        echo "<script>alert('Failed to delete member.');</script>";
    }
}

// Fetch members with user info
$stmt = $pdo->prepare("
    SELECT m.member_id, m.full_name, m.email, m.phone, m.program, 
           m.year_of_study, m.nationality, u.username 
    FROM members m
    JOIN users u ON m.user_id = u.user_id
    ORDER BY m.member_id DESC
");
$stmt->execute();
$members = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Registered Members</title>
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
            background: #fff;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        th, td {
            border: 1px solid #ccc;
            padding: 12px 10px;
            text-align: left;
        }

        th {
            background-color: #2980b9;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .action-links a {
            margin-right: 10px;
            text-decoration: none;
            padding: 5px 8px;
            border-radius: 4px;
            font-size: 14px;
        }

        .edit-btn {
            background-color: #27ae60;
            color: white;
        }

        .delete-btn {
            background-color: #c0392b;
            color: white;
        }

        .action-links a:hover {
            opacity: 0.85;
        }

        .back-link {
            margin-top: 20px;
            display: block;
            text-align: center;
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

<h2>All Registered Members</h2>

<?php if (count($members) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Program</th>
                <th>Year</th>
                <th>Nationality</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($members as $member): ?>
                <tr>
                    <td><?= htmlspecialchars($member['username']) ?></td>
                    <td><?= htmlspecialchars($member['full_name']) ?></td>
                    <td><?= htmlspecialchars($member['email']) ?></td>
                    <td><?= htmlspecialchars($member['phone']) ?></td>
                    <td><?= htmlspecialchars($member['program']) ?></td>
                    <td><?= htmlspecialchars($member['year_of_study']) ?></td>
                    <td><?= htmlspecialchars($member['nationality']) ?></td>
                    <td class="action-links">
                        <a class="edit-btn" href="edit_member.php?member_id=<?= $member['member_id'] ?>">✏️ Edit</a>
                        <a class="delete-btn" href="?delete=<?= $member['member_id'] ?>" onclick="return confirm('Are you sure you want to delete this member?');">🗑 Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="text-align: center; color: red;">No members found.</p>
<?php endif; ?>

<div class="back-link">
    <a href="../admin/admin.php">Back to Admin Dashboard</a>
</div>

</body>
</html>
