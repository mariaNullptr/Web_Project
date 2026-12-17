<?php
require_once "../includes/functions.php";
require_role("faculty");

$me = (int)$_SESSION["user_id"];
$app_id = isset($_GET["app"]) ? (int)$_GET["app"] : 0;
$error = "";


$app = get_row("
    SELECT a.id, a.position_id, u.Name, sp.cgpa, sp.Credits, p.course_code, p.course_name, p.slots
    FROM applications a
    JOIN user u ON u.ID = a.student_user_id
    JOIN student_profile sp ON sp.User_Id = u.ID
    JOIN positions p ON p.ID = a.position_id
    WHERE a.id = $app_id AND p.faculty_id = $me AND a.status = 'Shortlisted'
");

if (!$app) {
    set_flash("This candidate cannot be assigned (not shortlisted or not your course).", "error");
    go("faculty-shortlist.php");
}

$position_id = $app["position_id"];

$sections = get_rows("SELECT id, sec_name, schedule FROM lab_sections WHERE position_id = $position_id ORDER BY sec_name");


$preferred = [];
foreach (get_rows("SELECT lab_section_id FROM application_sections WHERE application_id = $app_id") as $row) {
    $preferred[] = $row["lab_section_id"];
}

$days = ["Saturday", "Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $section_id = (int)$_POST["section"];
    $filled = get_count("SELECT COUNT(*) FROM applications WHERE position_id = $position_id AND status = 'Assigned'");
    $section_ok = get_count("SELECT COUNT(*) FROM lab_sections WHERE id = $section_id AND position_id = $position_id");

    $duties = [];
    for ($i = 0; $i < count($_POST["day"]); $i++) {
        if ($_POST["day"][$i] != "" && $_POST["start"][$i] != "" && $_POST["end"][$i] != "" && trim($_POST["type"][$i]) != "") {
            $duties[] = [
                "day" => clean($_POST["day"][$i]),
                "start" => clean($_POST["start"][$i]),
                "end" => clean($_POST["end"][$i]),
                "type" => clean($_POST["type"][$i]),
                "location" => clean($_POST["location"][$i]),
            ];
        }
    }

    if ($section_ok == 0) {
        $error = "Please choose a lab section.";
    } elseif ($filled >= $app["slots"]) {
        $error = "All TA slots for this course are already filled.";
    } elseif (count($duties) == 0) {
        $error = "Add at least one weekly duty (day, start, end and duty type).";
    } else {
      
        mysqli_query($conn, "INSERT INTO assignments (app_id, lab_sec_id, faculty_id, status) VALUES ($app_id, $section_id, $me, 'Active')");
        $assignment_id = mysqli_insert_id($conn);

        
        foreach ($duties as $d) {
            mysqli_query($conn, "INSERT INTO duty_schedule (assignment_id, day, start_time, end_time, duty_type, location)
                VALUES ($assignment_id, '{$d["day"]}', '{$d["start"]}', '{$d["end"]}', '{$d["type"]}', '{$d["location"]}')");
        }

        mysqli_query($conn, "UPDATE applications SET status = 'Assigned' WHERE id = $app_id");

        set_flash($app["Name"] . " is now a TA for " . $app["course_code"] . "!");
        go("faculty-shortlist.php");
    }
}

$pageTitle = "TA Placement Confirmation";
$activePage = "faculty-shortlist.php";
include "../includes/header.php";
?>

<div class="card narrow" style="max-width:860px;">
    <div style="text-align:center;margin-bottom:20px;">
        <div style="font-size:42px;">✅</div>
        <h2>Assign Teaching Assistant</h2>
        <p class="hint">Double-check the details, choose a lab section and set the weekly duties.</p>
    </div>

    <form method="POST" class="form">
        <?php if ($error != "") { ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php } ?>

        <div>
            <div class="info-row"><span class="label">STUDENT NAME</span><span class="value"><?php echo e(strtoupper($app["Name"])); ?></span></div>
            <div class="info-row"><span class="label">COURSE</span><span class="value"><?php echo e($app["course_code"] . " — " . $app["course_name"]); ?></span></div>
            <div class="info-row"><span class="label">CGPA / CREDITS</span><span class="value"><?php echo number_format($app["cgpa"], 2); ?> / <?php echo $app["Credits"]; ?></span></div>
            <div class="info-row"><span class="label">SUPERVISING FACULTY</span><span class="value"><?php echo e($_SESSION["name"]); ?></span></div>
        </div>

        <div class="form-group">
            <label>LAB SECTION</label>
            <select name="section" required>
                <?php foreach ($sections as $s) { ?>
                    <option value="<?php echo $s["id"]; ?>" <?php if (isset($_POST["section"]) && $_POST["section"] == $s["id"]) echo "selected"; ?>>
                        Section <?php echo e($s["sec_name"]); ?> — <?php echo e($s["schedule"]); ?>
                        <?php if (in_array($s["id"], $preferred)) echo " ★ preferred by student"; ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="form-group">
            <label>WEEKLY RESPONSIBILITIES SCHEDULE</label>
            <span class="hint">Day, start time, end time, duty type and location.</span>
            <div id="dutyRows">
                <?php for ($r = 0; $r < 2; $r++) { ?>
                    <div class="duty-row">
                        <select name="day[]">
                            <option value="">Day</option>
                            <?php foreach ($days as $day) { ?>
                                <option><?php echo $day; ?></option>
                            <?php } ?>
                        </select>
                        <input type="time" name="start[]">
                        <input type="time" name="end[]">
                        <input type="text" name="type[]" placeholder="e.g. Lab Assistance">
                        <input type="text" name="location[]" placeholder="e.g. Lab 3, CS Building">
                    </div>
                <?php } ?>
            </div>
            <div>
                <button type="button" class="btn btn-light btn-sm" data-add-row="dutyTemplate" data-target="dutyRows">+ Add duty</button>
            </div>
        </div>

        <div class="btn-row" style="justify-content:center;">
            <button type="submit" class="btn btn-green">Confirm Assignment</button>
            <a href="faculty-shortlist.php" class="btn btn-light">Go Back</a>
        </div>
    </form>
</div>

<div id="dutyTemplate" style="display:none;">
    <div class="duty-row">
        <select name="day[]">
            <option value="">Day</option>
            <?php foreach ($days as $day) { ?>
                <option><?php echo $day; ?></option>
            <?php } ?>
        </select>
        <input type="time" name="start[]">
        <input type="time" name="end[]">
        <input type="text" name="type[]" placeholder="e.g. Office Hours">
        <input type="text" name="location[]" placeholder="e.g. Room 312">
    </div>
</div>

<?php include "../includes/footer.php"; ?>
