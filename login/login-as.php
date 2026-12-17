<?php
require_once "../includes/functions.php";

// already logged in? go straight to the dashboard
if (isset($_SESSION["user_id"])) {
    go(dashboard_url($_SESSION["role"]));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In As - TA Portal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-brand">
        <img src="../assets/img/logo.png" alt="United International University logo">
        <p>Teaching Assistant Portal</p>
    </div>

    <div class="role-title">
        <p class="eyebrow">Welcome back</p>
        <h2>Log in as</h2>
    </div>

    <?php show_flash(); ?>

    <div class="role-cards">
        <a class="role-card" href="login.php?role=admin">
            <span class="role-icon">🧑‍💼</span>
            <span class="role-label">Admin</span>
        </a>
        <a class="role-card" href="login.php?role=student">
            <span class="role-icon">🎓</span>
            <span class="role-label">Student</span>
        </a>
        <a class="role-card" href="login.php?role=faculty">
            <span class="role-icon">👨‍🏫</span>
            <span class="role-label">Faculty</span>
        </a>
    </div>

    <a href="signup.php" class="auth-link">Don't have an account? Sign up</a>
</div>
</body>
</html>
