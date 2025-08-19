<?php
session_start();
require_once "../config/db.php";

$error = "";

// Pre-fill username if "remember me" cookie exists
$remembered_username = $_COOKIE['remember_admin_username'] ?? '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    // Query from the admins table now
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['role'] = 'admin';

        if ($remember) {
            setcookie('remember_admin_username', $username, time() + (86400 * 30), "/");
        } else {
            setcookie('remember_admin_username', '', time() - 3600, "/");
        }

        header("Location: ../admin/admin.php");
        exit();
    } else {
        $error = "Invalid admin credentials.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Admin Login - SRAIS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #ecf0f1;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }
    .form-box {
      background: #fff;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 4px 16px rgba(0,0,0,0.1);
      width: 360px;
    }
    h2 {
      text-align: center;
      margin-bottom: 20px;
      color: #2c3e50;
    }
    input[type="text"],
    input[type="password"] {
      width: 100%;
      padding: 10px;
      margin: 10px 0;
      border: 1px solid #ccc;
      border-radius: 5px;
    }
    .checkbox {
      display: flex;
      align-items: center;
      font-size: 0.9rem;
    }
    .checkbox input {
      margin-right: 5px;
    }
    .toggle-password {
      position: absolute;
      right: 15px;
      top: 51%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #666;
    }
    .password-wrapper {
      position: relative;
    }
    input[type="submit"] {
      width: 100%;
      padding: 10px;
      margin-top: 10px;
      background-color: #2980b9;
      border: none;
      color: white;
      border-radius: 5px;
      cursor: pointer;
    }
    input[type="submit"]:hover {
      background: #1f6aa5;
    }
    .error {
      color: red;
      text-align: center;
      margin-bottom: 10px;
    }
    .form-links {
      text-align: center;
      margin-top: 15px;
    }
    .form-links a {
      color: #2980b9;
      text-decoration: none;
      font-size: 0.9rem;
    }
  </style>
</head>
<body>
  <div class="form-box">
    <h2>Admin Login</h2>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
    <form method="POST">
      <input type="text" name="username" placeholder="Admin username" value="<?= htmlspecialchars($remembered_username) ?>" required />

      <div class="password-wrapper">
        <input type="password" name="password" id="password" placeholder="Password" required />
        <span class="toggle-password" onclick="togglePassword()">👁️</span>
      </div>

      <div class="checkbox">
        <input type="checkbox" name="remember" id="remember" <?= $remembered_username ? 'checked' : '' ?> />
        <label for="remember">Remember me</label>
      </div>

      <input type="submit" value="Login" />
    </form>

    <div class="form-links">
      <a href="../public/index.php">Back to Home</a>
    </div>
  </div>

  <script>
    function togglePassword() {
      const pwd = document.getElementById("password");
      pwd.type = pwd.type === "password" ? "text" : "password";
    }
  </script>
</body>
</html>
