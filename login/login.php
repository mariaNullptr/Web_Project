<?php
require_once "../includes/functions.php";

// which role is logging in? (comes from login-as.php)
$role = isset($_GET["role"]) ? $_GET["role"] : "student";
if ($role != "admin" && $role != "faculty" && $role != "student") {
    $role = "student";
}

$error = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if ($email == "" || $password == "") {
        $error = "Please enter your email and password.";
    } else {
        $safe_email = clean($email);
        $user = get_row("SELECT * FROM user WHERE Email = '$safe_email' AND role = '$role'");

        // password_verify() checks the typed password against the saved hash
        if ($user && password_verify($password, $user["Password"])) {
            $_SESSION["user_id"] = $user["ID"];
            $_SESSION["name"] = $user["Name"];
            $_SESSION["email"] = $user["Email"];
            $_SESSION["role"] = $user["role"];
            go(dashboard_url($user["role"]));
        } else {
            $error = "Wrong email or password for a " . $role . " account.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - TA Portal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-brand">
        <img src="../assets/img/logo.png" alt="United International University logo">
        <p>Teaching Assistant Portal</p>
    </div>

    <div class="auth-card">
        <p class="eyebrow"><?php echo ucfirst($role); ?> login</p>
        <h2>Sign in to your account</h2>

        <form method="POST" class="form" action="login.php?role=<?php echo $role; ?>">
            <?php if ($error != "") { ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php } ?>
            <?php show_flash(); ?>

            <div class="form-group">
                <label for="email">EMAIL ADDRESS</label>
                <input type="email" id="email" name="email" placeholder="email@uiu.ac.bd" value="<?php echo e($email); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">PASSWORD</label>
                <div class="password-box">
                    <input type="password" id="password" name="password" placeholder="Your password" required>
                    <button type="button" class="toggle-pass">👁</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>

        <a href="login-as.php" class="auth-link">← Choose another role</a>
        <a href="signup.php" class="auth-link" style="margin-top:8px;">Don't have an account? Sign up</a>
    </div>
</div>
<script src="../assets/js/script.js"></script>
</body>
</html>
