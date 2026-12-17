<?php
require_once "../includes/functions.php";

$error = "";
$name = "";
$email = "";
$role = "";
$dept = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["fullname"]);
    $email = trim($_POST["email"]);
    $role = $_POST["role"];
    $dept = trim($_POST["dept"]);
    $password = $_POST["password"];

    // ---- check the form ----
    $safe_email = clean($email);
    $already = get_count("SELECT COUNT(*) FROM user WHERE Email = '$safe_email'");

    if ($name == "" || $email == "" || $password == "") {
        $error = "Please fill in all the fields.";
    } elseif ($role != "student" && $role != "faculty" && $role != "admin") {
        $error = "Please select what you are signing up as.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($already > 0) {
        $error = "An account with this email already exists.";
    } elseif ($role == "faculty" && $dept == "") {
        $error = "Please enter your department.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        if ($role == "student") {
            // students need one more step (credits & CGPA) -> signup2.php
            $_SESSION["signup"] = ["name" => $name, "email" => $email, "hash" => $hash];
            go("signup2.php");
        }

        // admin or faculty: create the account now
        $safe_name = clean($name);
        mysqli_query($conn, "INSERT INTO user (Name, Email, Password, role) VALUES ('$safe_name', '$safe_email', '$hash', '$role')");
        $new_id = mysqli_insert_id($conn);

        if ($role == "faculty") {
            $safe_dept = clean($dept);
            mysqli_query($conn, "INSERT INTO faculty_profile (user_id, dept) VALUES ($new_id, '$safe_dept')");
        }

        set_flash("Account created! You can log in now.");
        go("login.php?role=" . $role);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - TA Portal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-brand">
        <img src="../assets/img/logo.png" alt="United International University logo">
        <p>Teaching Assistant Portal</p>
    </div>

    <div class="auth-card">
        <p class="eyebrow">Get started</p>
        <h2>Create your account</h2>

        <form method="POST" class="form" id="signupForm">
            <?php if ($error != "") { ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php } ?>

            <div class="form-group">
                <label for="fullname">FULL NAME</label>
                <input type="text" id="fullname" name="fullname" value="<?php echo e($name); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">UNIVERSITY EMAIL</label>
                <input type="email" id="email" name="email" placeholder="you@uiu.ac.bd" value="<?php echo e($email); ?>" required>
            </div>

            <div class="form-group">
                <label for="role">I AM A</label>
                <select id="role" name="role" required>
                    <option value="">Select role</option>
                    <option value="student" <?php if ($role == "student") echo "selected"; ?>>Student</option>
                    <option value="faculty" <?php if ($role == "faculty") echo "selected"; ?>>Faculty</option>
                    <option value="admin" <?php if ($role == "admin") echo "selected"; ?>>Admin</option>
                </select>
            </div>

            <div class="form-group" id="deptGroup" style="display:none;">
                <label for="dept">DEPARTMENT</label>
                <input type="text" id="dept" name="dept" placeholder="e.g. Computer Science" value="<?php echo e($dept); ?>">
            </div>

            <div class="form-group">
                <label for="password">PASSWORD</label>
                <div class="password-box">
                    <input type="password" id="password" name="password" minlength="6" required>
                    <button type="button" class="toggle-pass">👁</button>
                </div>
                <span class="hint">At least 6 characters.</span>
            </div>

            <button type="submit" class="btn btn-primary btn-block" id="createBtn">Create account</button>
        </form>

        <a href="login-as.php" class="auth-link">Already have an account? Log in</a>
    </div>
</div>

<script src="../assets/js/script.js"></script>
<script>
    // show the Department box only for faculty,
    // and change the button text for students (they have a step 2)
    var roleSelect = document.getElementById("role");
    var deptGroup = document.getElementById("deptGroup");
    var createBtn = document.getElementById("createBtn");

    function updateRoleFields() {
        if (roleSelect.value === "faculty") {
            deptGroup.style.display = "flex";
        } else {
            deptGroup.style.display = "none";
        }

        if (roleSelect.value === "student") {
            createBtn.textContent = "Next: Academic info →";
        } else {
            createBtn.textContent = "Create account";
        }
    }

    roleSelect.addEventListener("change", updateRoleFields);
    updateRoleFields();
</script>
</body>
</html>
