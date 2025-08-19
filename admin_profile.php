<?php
session_start();
require_once "../config/db.php";

// Ensure admin is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin' || !isset($_SESSION['username'])) {
    header("Location: ../admin/admin_login.php");
    exit();
}

$username = $_SESSION['username'];
$message = "";

// Fetch current admin data
$stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
$stmt->execute([$username]);
$admin = $stmt->fetch();

if (!$admin) {
    die("Admin not found in the system.");
}

// Handle update
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST['full_name']);
    $email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!$full_name || !$email) {
        $message = "<span style='color:red;'>Full name and a valid email are required.</span>";
    } elseif (!empty($new_password) && strlen($new_password) < 6) {
        $message = "<span style='color:red;'>New password must be at least 6 characters.</span>";
    } elseif (!empty($new_password) && $new_password !== $confirm_password) {
        $message = "<span style='color:red;'>Passwords do not match.</span>";
    } else {
        // Update profile info
        $stmt = $pdo->prepare("UPDATE admins SET full_name=?, email=? WHERE username=?");
        $stmt->execute([$full_name, $email, $username]);

        // Update password if provided
        if (!empty($new_password)) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET password=? WHERE username=?");
            $stmt->execute([$hashed, $username]);
            $message = "<span style='color:green;'>Profile and password updated.</span>";
        } else {
            $message = "<span style='color:green;'>Profile updated.</span>";
        }

        // Refresh info
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Admin Profile</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            padding: 20px;
        }
        .container {
            max-width: 700px;
            margin: auto;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        h2 {
            text-align: center;
            color: #2c3e50;
        }
        form label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        input[type="submit"] {
            margin-top: 20px;
            padding: 12px;
            background-color: #2980b9;
            color: #fff;
            border: none;
            width: 100%;
            border-radius: 5px;
            cursor: pointer;
        }
        input[type="submit"]:hover {
            background-color: #1f6aa5;
        }
        .message {
            text-align: center;
            margin-top: 15px;
        }
        .back-link {
            text-align: center;
            margin-top: 25px;
        }
        .back-link a {
            text-decoration: none;
            color: #2980b9;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Edit Admin Profile</h2>
    <div class="message"><?= $message ?></div>
    <form method="post">
        <label>Full Name:</label>
        <input type="text" name="full_name" value="<?= htmlspecialchars($admin['full_name'] ?? '') ?>" required>

        <label>Email:</label>
        <input type="email" name="email" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" required>

        <label>New Password (optional):</label>
        <input type="password" name="new_password" placeholder="Enter new password">

        <label>Confirm Password:</label>
        <input type="password" name="confirm_password" placeholder="Confirm new password">

        <input type="submit" value="Update Profile">
    </form>

    <div class="back-link">
        <a href="admin.php">Back to Admin Dashboard</a>
    </div>
</div>

</body>
</html>
