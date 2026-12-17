<?php
require_once "../includes/functions.php";

// this page only works after step 1 (signup.php)
if (!isset($_SESSION["signup"])) {
    go("signup.php");
}

$signup = $_SESSION["signup"];
$error = "";
$student_id = "";
$credits = "";
$cgpa = "";

// rules to create a student account
$MIN_CREDITS = 60;
$MIN_CGPA = 3.5;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = trim($_POST["student_id"]);
    $credits = $_POST["credits"];
    $cgpa = $_POST["cgpa"];

    if ($student_id == "" || $credits == "" || $cgpa == "") {
        $error = "Please fill in all the fields.";
    } elseif ($cgpa > 4) {
        $error = "CGPA cannot be more than 4.00.";
    } elseif ($credits < $MIN_CREDITS || $cgpa < $MIN_CGPA) {
        $error = "Account cannot be created. Students need at least $MIN_CREDITS completed credits and a $MIN_CGPA CGPA to sign up.";
    } else {
        $safe_name = clean($signup["name"]);
        $safe_email = clean($signup["email"]);
        $hash = $signup["hash"];
        $safe_sid = clean($student_id);
        $credits = (int)$credits;
        $cgpa = (float)$cgpa;

        mysqli_query($conn, "INSERT INTO user (Name, Email, Password, role) VALUES ('$safe_name', '$safe_email', '$hash', 'student')");
        $new_id = mysqli_insert_id($conn);

        mysqli_query($conn, "INSERT INTO student_profile (User_Id, student_id, Credits, cgpa) VALUES ($new_id, '$safe_sid', $credits, $cgpa)");

        unset($_SESSION["signup"]);
        set_flash("Student account created! You can log in now.");
        go("login.php?role=student");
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
        <p class="eyebrow">Step 2 of 2</p>
        <h2>Academic information</h2>

        <form method="POST" class="form" id="signup2Form">
            <?php if ($error != "") { ?>
                <div class="alert alert-error"><?php echo e($error); ?></div>
            <?php } ?>
            <div class="alert alert-error" id="jsError" style="display:none;"></div>

            <div class="form-group">
                <label>FULL NAME</label>
                <input type="text" value="<?php echo e($signup["name"]); ?>" disabled>
            </div>

            <div class="form-group">
                <label>UNIVERSITY EMAIL</label>
                <input type="email" value="<?php echo e($signup["email"]); ?>" disabled>
            </div>

            <div class="form-group">
                <label for="student_id">STUDENT ID</label>
                <input type="text" id="student_id" name="student_id" placeholder="e.g. 0112330954" value="<?php echo e($student_id); ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="credits">COMPLETED CREDITS</label>
                    <input type="number" id="credits" name="credits" min="0" value="<?php echo e($credits); ?>" required>
                </div>
                <div class="form-group">
                    <label for="cgpa">CGPA</label>
                    <input type="number" id="cgpa" name="cgpa" min="0" max="4" step="0.01" value="<?php echo e($cgpa); ?>" required>
                </div>
            </div>
            <span class="hint">You need at least <?php echo $MIN_CREDITS; ?> credits and <?php echo $MIN_CGPA; ?> CGPA to join.</span>

            <button type="submit" class="btn btn-primary btn-block">Create account</button>
        </form>

        <a href="signup.php" class="auth-link">← Back to step 1</a>
    </div>
</div>

<script>
    // quick check in the browser before sending the form
    // (PHP checks again on the server, so this is only for a faster message)
    var form = document.getElementById("signup2Form");
    var jsError = document.getElementById("jsError");

    form.addEventListener("submit", function (event) {
        var credits = parseFloat(document.getElementById("credits").value);
        var cgpa = parseFloat(document.getElementById("cgpa").value);

        if (credits < <?php echo $MIN_CREDITS; ?> || cgpa < <?php echo $MIN_CGPA; ?>) {
            event.preventDefault();
            jsError.textContent = "Account cannot be created. Students need at least <?php echo $MIN_CREDITS; ?> completed credits and a <?php echo $MIN_CGPA; ?> CGPA to sign up.";
            jsError.style.display = "block";
        }
    });
</script>
</body>
</html>
