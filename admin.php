<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../admin/admin_login.php");
    exit();
}

$adminName = $_SESSION['username'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    :root {
      --primary: #2C3E50;
      --accent: #2980B9;
      --light-bg: #f4f4f4;
      --light-card: #ffffff;
      --light-text: #333;
      --dark-bg: #1e1e2f;
      --dark-card: #2e2e3d;
      --dark-text: #f4f4f4;
      --transition: all 0.3s ease;
    }

    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background-color: var(--light-bg);
      color: var(--light-text);
      transition: var(--transition);
    }

    body.dark-mode {
      background-color: var(--dark-bg);
      color: var(--dark-text);
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 20px;
      background: var(--primary);
      color: white;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .logo {
      font-size: 1.4rem;
      font-weight: bold;
    }

    .right-header {
      display: flex;
      align-items: center;
      gap: 20px;
    }

    .home-link {
      color: white;
      text-decoration: none;
      font-weight: bold;
    }

    .dark-toggle {
      background: none;
      border: 1px solid white;
      padding: 5px 10px;
      color: white;
      border-radius: 4px;
      cursor: pointer;
    }

    .container {
      display: flex;
    }

    .sidebar {
      min-width: 220px;
      background: var(--light-card);
      padding: 20px;
      height: 100vh;
      box-shadow: 2px 0 5px rgba(0,0,0,0.1);
      transition: var(--transition);
    }

    body.dark-mode .sidebar {
      background: var(--dark-card);
    }

    .sidebar a {
      display: block;
      margin-bottom: 15px;
      text-decoration: none;
      color: inherit;
      font-weight: 500;
      transition: 0.2s;
    }

    .sidebar a:hover {
      color: var(--accent);
    }

    .main {
      flex: 1;
      padding: 40px 20px;
    }

    .card-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
    }

    .card {
      background: var(--light-card);
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
      border-radius: 10px;
      padding: 25px;
      flex: 1 1 260px;
      text-align: center;
      transition: transform 0.3s ease, var(--transition);
    }

    .card i {
      font-size: 2.5rem;
      margin-bottom: 15px;
      color: var(--accent);
    }

    .card a {
      color: var(--accent);
      font-weight: bold;
      text-decoration: none;
      display: block;
      font-size: 1.1rem;
    }

    .card:hover {
      transform: translateY(-5px);
    }

    body.dark-mode .card {
      background: var(--dark-card);
    }

    @media (max-width: 768px) {
      .sidebar {
        display: none;
      }

      .main {
        padding: 20px;
      }

      .card {
        width: 100%;
      }
    }
  </style>
</head>
<body>

<!-- Header -->
<div class="header">
  <div class="logo">🌐 SRAIS Admin Dashboard</div>
  <div class="right-header">
    <a href="../public/index.php" class="home-link">🏠 Home</a>
    <button class="dark-toggle" onclick="toggleDarkMode()">🌙</button>
  </div>
</div>

<!-- Layout -->
<div class="container">

  <!-- Sidebar -->
  <div class="sidebar">
    <a href="../public/index.php"><i class="fas fa-home"></i> Back to Home</a>
    <a href="../admin/admin_certificates.php"><i class="fas fa-certificate"></i> Certificate Requests</a>
    <a href="../admin/admin_members.php"><i class="fas fa-users"></i> Manage Members</a>
    <a href="../admin/admin_contributions.php"><i class="fas fa-donate"></i> Contributions</a>
    <a href="../admin/admin_news.php"><i class="fas fa-newspaper"></i> News</a>
    <a href="../admin/admin_comments.php"><i class="fas fa-comments"></i> Comments</a>
    <a href="../admin/admin_leaders.php"><i class="fas fa-user-cog"></i> Leadership Roles</a>
    <a href="../admin/admin_profile.php"><i class="fas fa-user-edit"></i> Edit Profile</a> <!-- 👈 NEW LINK -->
    <a href="../public/logout.php" style="color: red;"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>

  <!-- Main -->
  <div class="main">
    <h2>Welcome, <?= htmlspecialchars($adminName) ?></h2>
    <div class="card-grid">
      <div class="card">
        <i class="fas fa-certificate"></i>
        <a href="../admin/admin_certificates.php">Manage Certificate Requests</a>
      </div>
      <div class="card">
        <i class="fas fa-users"></i>
        <a href="../admin/admin_members.php">View and Manage All Members</a>
      </div>
      <div class="card">
        <i class="fas fa-hand-holding-usd"></i>
        <a href="../admin/admin_contributions.php">View Contributions</a>
      </div>
      <div class="card">
        <i class="fas fa-newspaper"></i>
        <a href="../admin/admin_news.php">Manage News</a>
      </div>
      <div class="card">
        <i class="fas fa-comments"></i>
        <a href="../admin/admin_comments.php">View Comments</a>
      </div>
      <div class="card">
        <i class="fas fa-user-cog"></i>
        <a href="../admin/admin_leaders.php">Manage Leadership Roles</a>
      </div>
    </div>
  </div>
</div>

<!-- Scripts -->
<script>
  function toggleDarkMode() {
    document.body.classList.toggle("dark-mode");
    localStorage.setItem("theme", document.body.classList.contains("dark-mode") ? "dark" : "light");
  }

  window.onload = function () {
    if (localStorage.getItem("theme") === "dark") {
      document.body.classList.add("dark-mode");
    }
  };
</script>

</body>
</html>
