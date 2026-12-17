<?php
require_once "../includes/functions.php";
require_role("student");

$me = (int)$_SESSION["user_id"];
$position_id = isset($_GET["position"]) ? (int)$_GET["position"] : 0;
$error = "";

$profile = get_row("SELECT * FROM student_profile WHERE User_Id = $me");
$position = get_row("SELECT * FROM positions WHERE ID = $position_id AND status = 'Published' AND deadline >= CURDATE()");

// ---- is the student allowed to apply? ----
if (!$position) {
    set_flash("This position is not open for applications.", "error");
    go("student-browse-positions.php");
}
if (get_count("SELECT COUNT(*) FROM applications WHERE position_id = $position_id AND student_user_id = $me") > 0) {
    set_flash("You already applied for this position.", "error");
    go("student-status-tracker.php");
}
if ($profile["cgpa"] < $position["min_cgpa"] || $profile["Credits"] < $position["min_credits"]) {
    set_flash("You do not meet the CGPA / credit requirements for this position.", "error");
    go("student-browse-positions.php");
}

$sections = get_rows("SELECT * FROM lab_sections WHERE position_id = $position_id ORDER BY sec_name");
$skills = get_rows("SELECT skill_name FROM position_skills WHERE position_id = $position_id");

// ---------- Submit Application clicked ----------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $achievement = trim($_POST["achievement"]);
    $notes = trim($_POST["notes"]);
    $chosen = isset($_POST["sections"]) ? $_POST["sections"] : [];

    if (!isset($_FILES["cv"]) || $_FILES["cv"]["name"] == "") {
        $error = "Please upload your CV (PDF).";
    } elseif ($achievement == "") {
        $error = "Please write at least one achievement or project.";
    } elseif (count($chosen) == 0) {
        $error = "Please choose at least one preferred lab section.";
    } else {
        $cv_path = upload_file("cv", "cv", ["pdf"], 5);

        if ($cv_path == "") {
            $error = "CV must be a PDF file up to 5MB.";
        } else {
            $safe_ach = clean($achievement);
            $safe_notes = clean($notes);

            mysqli_query($conn, "INSERT INTO applications (position_id, student_user_id, cv_path, achievement, notes, status)
                VALUES ($position_id, $me, '$cv_path', '$safe_ach', '$safe_notes', 'Pending')");
            $app_id = mysqli_insert_id($conn);

            // save each chosen lab section (only sections of THIS position)
            foreach ($chosen as $sec_id) {
                $sec_id = (int)$sec_id;
                if (get_count("SELECT COUNT(*) FROM lab_sections WHERE id = $sec_id AND position_id = $position_id") > 0) {
                    mysqli_query($conn, "INSERT INTO application_sections (application_id, lab_section_id) VALUES ($app_id, $sec_id)");
                }
            }

            set_flash("Application submitted for " . $position["course_code"] . "! The admin will review it soon.");
            go("student-status-tracker.php?app=" . $app_id);
        }
    }
}

$pageTitle = "Submit TA Application";
$activePage = "student-browse-positions.php";
include "../includes/header.php";
?>

<div class="card narrow">
    <div class="page-intro" style="margin-bottom:20px;">
        <h2>Application Form</h2>
        <p>Please make sure all the information is correct before you submit.</p>
    </div>

    <form method="POST" enctype="multipart/form-data" class="form">
        <?php if ($error != "") { ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php } ?>

        <div class="form-group">
            <label>POSITION APPLIED FOR</label>
            <input type="text" value="<?php echo e($position["course_code"] . " — " . $position["course_name"]); ?>" disabled>
            <div>
                <?php foreach ($skills as $s) { ?>
                    <span class="tag"><?php echo e($s["skill_name"]); ?></span>
                <?php } ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>YOUR CGPA</label>
                <input type="text" value="<?php echo number_format($profile["cgpa"], 2); ?>" disabled>
            </div>
            <div class="form-group">
                <label>COMPLETED CREDITS</label>
                <input type="text" value="<?php echo $profile["Credits"]; ?>" disabled>
            </div>
        </div>

        <div class="form-group">
            <label>CV / RESUME</label>
            <label class="upload-box">
                <input type="file" name="cv" accept=".pdf">
                <span class="upload-icon">📄</span>
                <span class="upload-title">Click to choose your CV</span>
                <span class="hint">PDF only, max 5MB</span>
            </label>
        </div>

        <div class="form-group">
            <label>PAST ACHIEVEMENTS / PROJECTS</label>
            <textarea name="achievement" placeholder="Write one achievement per line, e.g.&#10;Dean's List Fall 2025&#10;Research Assistant - ML Lab" required><?php echo isset($_POST["achievement"]) ? e($_POST["achievement"]) : ""; ?></textarea>
        </div>

        <div class="form-group">
            <label>PREFERRED LAB SECTIONS</label>
            <div class="check-list">
                <?php foreach ($sections as $sec) { ?>
                    <label class="check-item">
                        <input type="checkbox" name="sections[]" value="<?php echo $sec["id"]; ?>"
                            <?php if (isset($_POST["sections"]) && in_array($sec["id"], $_POST["sections"])) echo "checked"; ?>>
                        Section <?php echo e($sec["sec_name"]); ?> — <?php echo e($sec["schedule"]); ?>
                    </label>
                <?php } ?>
            </div>
        </div>

        <div class="form-group">
            <label>ADDITIONAL NOTES</label>
            <textarea name="notes" placeholder="Provide any other scheduling constraints or preferences..."><?php echo isset($_POST["notes"]) ? e($_POST["notes"]) : ""; ?></textarea>
        </div>

        <div class="btn-row" style="justify-content:flex-end;">
            <a href="student-browse-positions.php" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary">Submit Application</button>
        </div>
    </form>
</div>

<?php include "../includes/footer.php"; ?>
