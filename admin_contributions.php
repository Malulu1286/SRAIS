<?php
session_start();
require_once "../config/db.php";

// Ensure admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../public/login.php");
    exit();
}

// Fetch contributions with member info
$stmt = $pdo->prepare("
    SELECT c.contribution_id, c.amount, c.purpose, c.date_paid, m.full_name, m.email, u.username
    FROM contributions c
    JOIN members m ON c.member_id = m.member_id
    JOIN users u ON m.user_id = u.user_id
    ORDER BY c.date_paid DESC
");
$stmt->execute();
$contributions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Contributions</title>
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
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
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
        .back-link {
            margin-top: 20px;
            display: block;
            text-align: center;
        }
        .back-link a {
            text-decoration: none;
            color: #2980b9;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<h2>All Member Contributions</h2>

<?php if (count($contributions) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Amount</th>
                <th>Purpose</th>
                <th>Date Paid</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contributions as $index => $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['username']) ?></td>
                    <td><?= htmlspecialchars($c['full_name']) ?></td>
                    <td><?= htmlspecialchars($c['email']) ?></td>
                    <td><strong><?= number_format($c['amount'], 2) ?></strong></td>
                    <td><?= htmlspecialchars($c['purpose']) ?></td>
                    <td><?= htmlspecialchars($c['date_paid']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="text-align: center; color: red;">No contribution records found.</p>
<?php endif; ?>

<div class="back-link">
    <a href="admin.php">← Back to Admin Dashboard</a>
</div>

</body>
</html>
