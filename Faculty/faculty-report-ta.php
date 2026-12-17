<?php
require_once "../includes/functions.php";
require_role("faculty");

$me = (int)$_SESSION["user_id"];
$error = "";

$issue_types = ["Attendance", "Grading", "Lab Preparation", "Behaviour", "Other"];

$my_tas = get_rows("
    SELECT asg.id, u.Name, p.course_code, p.course_name
    FROM assignments asg
    JOIN applications a ON a.id = asg.app_id
    JOIN user u ON u.ID = a.student_user_id
    JOIN positions p ON p.ID = a.position_id
    WHERE asg.faculty_id = $me
    ORDER BY u.Name
");


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $assignment_id = (int)$_POST["assignment"];
    $issue = $_POST["issue_type"];
    $severity = isset($_POST["severity"]) ? $_POST["severity"] : "";
    $description = trim($_POST["description"]);

    $is_mine = get_count("SELECT COUNT(*) FROM assignments WHERE id = $assignment_id AND faculty_id = $me");

    if ($is_mine == 0) {
        $error = "Please choose one of your TAs.";
    } elseif (!in_array($issue, $issue_types)) {
        $error = "Please choose an issue type.";
    } elseif ($severity != "Low" && $severity != "Medium" && $severity != "High") {
        $error = "Please choose a severity level.";
    } elseif ($description == "") {
        $error = "Please describe the problem.";
    } else {
        
        $evidence = "";
        if (isset($_FILES["evidence"]) && $_FILES["evidence"]["name"] != "") {
            $evidence = upload_file("evidence", "evidence", ["pdf", "jpg", "jpeg", "png"], 10);
            if ($evidence == "") {
                $error = "Evidence must be a PDF, JPG or PNG file up to 10MB.";
            }
        }

        if ($error == "") {
            $safe_issue = clean($issue);
            $safe_desc = clean($description);
            mysqli_query($conn, "INSERT INTO report (assignment_id, faculty_id, issue_type, severity, description, evidence_path)
                VALUES ($assignment_id, $me, '$safe_issue', '$severity', '$safe_desc', '$evidence')");
            set_flash("Report submitted to the administration.");
            go("faculty-report-ta.php");
        }
    }
}


$my_reports = get_rows("
    SELECT r.*, u.Name, p.course_code
    FROM report r
    JOIN assignments asg ON asg.id = r.assignment_id
    JOIN applications a ON a.id = asg.app_id
    JOIN user u ON u.ID = a.student_user_id
    JOIN positions p ON p.ID = a.position_id
    WHERE r.faculty_id = $me
    ORDER BY r.reported_at DESC
");

$pageTitle = "File Issue Report";
$activePage = "faculty-report-ta.php";
include "../includes/header.php";
?>

<div class="page-intro">
    <h2>Report an Issue / TA Infraction</h2>
    <p>Use this workspace to file serious breaches such as absences or grading failure to academic administration.</p>
</div>

<?php if (count($my_tas) == 0) { ?>
    <div class="alert alert-info">You have no assigned TAs, so there is nobody to report.</div>
<?php } else { ?>
<form method="POST" enctype="multipart/form-data" class="two-col">
    <div class="card form">
        <?php if ($error != "") { ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php } ?>

        <div class="form-row">
            <div class="form-group">
                <label>SELECT TA &amp; COURSE</label>
                <select name="assignment" required>
                    <option value="">Choose TA</option>
                    <?php foreach ($my_tas as $ta) { ?>
                        <option value="<?php echo $ta["id"]; ?>" <?php if (isset($_POST["assignment"]) && $_POST["assignment"] == $ta["id"]) echo "selected"; ?>>
                            <?php echo e($ta["Name"] . " — " . $ta["course_code"] . " " . $ta["course_name"]); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-group">
                <label>ISSUE TYPE</label>
                <select name="issue_type" required>
                    <?php foreach ($issue_types as $type) { ?>
                        <option <?php if (isset($_POST["issue_type"]) && $_POST["issue_type"] == $type) echo "selected"; ?>><?php echo $type; ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>SEVERITY LEVEL</label>
            <div class="severity-options">
                <?php foreach (["Low", "Medium", "High"] as $level) { ?>
                    <label>
                        <input type="radio" name="severity" value="<?php echo $level; ?>" <?php if ((isset($_POST["severity"]) ? $_POST["severity"] : "Medium") == $level) echo "checked"; ?>>
                        <?php echo $level; ?>
                    </label>
                <?php } ?>
            </div>
        </div>

        <div class="form-group">
            <label>DESCRIPTION OF BREACH</label>
            <textarea name="description" placeholder="e.g. TA has missed 3 consecutive lab sessions without prior notice." required><?php echo isset($_POST["description"]) ? e($_POST["description"]) : ""; ?></textarea>
        </div>

        <div class="btn-row">
            <button type="submit" class="btn btn-red">Submit Report</button>
            <a href="faculty-dashboard.php" class="btn btn-light">Cancel</a>
        </div>
    </div>

    <div class="card">
        <h4 class="card-title">Supporting Evidence</h4>
        <p class="hint">Upload student emails, absent logs, or class transcripts showing the performance breach.</p>
        <label class="upload-box">
            <input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png">
            <span class="upload-icon">📎</span>
            <span class="upload-title">Upload file</span>
            <span class="hint">PDF, JPG or PNG up to 10MB (optional)</span>
        </label>
    </div>
</form>
<?php } ?>

<div class="card">
    <h4 class="card-title">My Filed Reports</h4>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>DATE</th>
                    <th>TA</th>
                    <th>COURSE</th>
                    <th>ISSUE</th>
                    <th>SEVERITY</th>
                    <th>DESCRIPTION</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($my_reports as $r) { ?>
                    <tr>
                        <td><?php echo nice_date($r["reported_at"]); ?></td>
                        <td class="strong"><?php echo e($r["Name"]); ?></td>
                        <td><?php echo e($r["course_code"]); ?></td>
                        <td><?php echo e($r["issue_type"]); ?></td>
                        <td><span class="badge <?php echo badge_class($r["severity"]); ?>"><?php echo e($r["severity"]); ?></span></td>
                        <td><?php echo e($r["description"]); ?></td>
                    </tr>
                <?php } ?>
                <?php if (count($my_reports) == 0) { ?>
                    <tr><td colspan="6" class="empty">No reports filed.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
