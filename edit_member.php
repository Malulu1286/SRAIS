<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin/admin_login.php");
    exit();
}

$member_id = $_GET['member_id'] ?? null;
if (!$member_id) {
    die("No member ID provided.");
}

$stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

if (!$member) {
    die("Member not found.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $nationality = $_POST['nationality'];
    $program = $_POST['program'];
    $year = $_POST['year_of_study'];

    $stmt = $pdo->prepare("UPDATE members SET full_name=?, email=?, phone=?, nationality=?, program=?, year_of_study=? WHERE member_id=?");
    if ($stmt->execute([$full_name, $email, $phone, $nationality, $program, $year, $member_id])) {
        $message = "<div class='success-msg'> Member updated successfully.</div>";
        $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
        $stmt->execute([$member_id]);
        $member = $stmt->fetch();
    } else {
        $message = "<div class='error-msg'> Update failed.</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Member</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 600px;
            margin: 60px auto;
            background: #fff;
            padding: 30px 40px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }

        input[type="text"],
        input[type="email"],
        input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            transition: border 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="number"]:focus {
            border-color: #2980b9;
            outline: none;
        }

        input[type="submit"] {
            background: #2980b9;
            color: #fff;
            padding: 12px;
            border: none;
            width: 100%;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        input[type="submit"]:hover {
            background: #1f6391;
        }

        .back-link {
            text-align: center;
            margin-top: 25px;
        }

        .back-link a {
            color: #2980b9;
            text-decoration: none;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        .success-msg,
        .error-msg {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            border-radius: 6px;
            font-weight: bold;
        }

        .success-msg {
            background-color: #d4edda;
            color: #155724;
        }

        .error-msg {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Edit Member Profile</h2>

    <?= $message ?>

    <form method="post">
        <input type="text" name="full_name" placeholder="Full Name" value="<?= htmlspecialchars($member['full_name']) ?>" required>
        <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($member['email']) ?>" required>
        <input type="text" name="phone" placeholder="Phone" value="<?= htmlspecialchars($member['phone']) ?>">
        <input type="text" name="nationality" placeholder="Nationality" value="<?= htmlspecialchars($member['nationality']) ?>">
        <input type="text" name="program" placeholder="Program" value="<?= htmlspecialchars($member['program']) ?>">
        <input type="number" name="year_of_study" placeholder="Year of Study" value="<?= htmlspecialchars($member['year_of_study']) ?>">

        <input type="submit" value="Update Member">
    </form>

    <div class="back-link">
        <a href="admin_members.php">Back to Members List</a>
    </div>
</div>

</body>
</html>
