<?php
require_once "../includes/functions.php";
require_role("admin");

// ?id=5 means we are EDITING position 5, no id means a NEW position
$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$error = "";

// default (empty) values for a new position
$position = [
    "course_code" => "", "course_name" => "", "dept" => "", "faculty_id" => 0,
    "slots" => 1, "min_cgpa" => "3.0", "min_credits" => 45,
    "deadline" => "", "description" => "", "status" => "Draft",
];
$skills = "";
$sections = [
    ["id" => "", "sec_name" => "A", "schedule" => ""],
];

// load the position from the database when editing
if ($id > 0) {
    $position = get_row("SELECT * FROM positions WHERE ID = $id");
    if (!$position) {
        set_flash("Position not found.", "error");
        go("position-listing.php");
    }
    $skill_rows = get_rows("SELECT skill_name FROM position_skills WHERE position_id = $id");
    $names = [];
    foreach ($skill_rows as $s) {
        $names[] = $s["skill_name"];
    }
    $skills = implode(", ", $names);
    $sections = get_rows("SELECT id, sec_name, schedule FROM lab_sections WHERE position_id = $id ORDER BY sec_name");
}

// ---------- the form was submitted ----------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // keep what the user typed (so the form is not empty if there is an error)
    $position = [
        "course_code" => trim($_POST["course_code"]),
        "course_name" => trim($_POST["course_name"]),
        "dept" => trim($_POST["dept"]),
        "faculty_id" => (int)$_POST["faculty_id"],
        "slots" => (int)$_POST["slots"],
        "min_cgpa" => (float)$_POST["min_cgpa"],
        "min_credits" => (int)$_POST["min_credits"],
        "deadline" => $_POST["deadline"],
        "description" => trim($_POST["description"]),
    ];
    $skills = trim($_POST["skills"]);

    $sections = [];
    for ($i = 0; $i < count($_POST["sec_name"]); $i++) {
        if (trim($_POST["sec_name"][$i]) != "") {
            $sections[] = [
                "id" => $_POST["sec_id"][$i],
                "sec_name" => strtoupper(trim($_POST["sec_name"][$i])),
                "schedule" => trim($_POST["sec_schedule"][$i]),
            ];
        }
    }

    // which button was clicked?
    $status = ($_POST["action"] == "Published") ? "Published" : "Draft";

    // ---- check the form ----
    if ($position["course_code"] == "" || $position["course_name"] == "" || $position["dept"] == "") {
        $error = "Course code, course name and department are required.";
    } elseif ($position["faculty_id"] == 0) {
        $error = "Please choose a supervising faculty.";
    } elseif ($position["slots"] < 1) {
        $error = "There must be at least 1 TA slot.";
    } elseif ($position["min_cgpa"] < 0 || $position["min_cgpa"] > 4) {
        $error = "Minimum CGPA must be between 0 and 4.";
    } elseif ($position["deadline"] == "") {
        $error = "Please choose an application deadline.";
    } elseif (count($sections) == 0) {
        $error = "Add at least one lab section.";
    } else {
        // ---- save to database ----
        $code = clean($position["course_code"]);
        $cname = clean($position["course_name"]);
        $dept = clean($position["dept"]);
        $fid = $position["faculty_id"];
        $slots = $position["slots"];
        $cgpa = $position["min_cgpa"];
        $credits = $position["min_credits"];
        $deadline = clean($position["deadline"]);
        $desc = clean($position["description"]);

        if ($id > 0) {
            mysqli_query($conn, "UPDATE positions SET course_code = '$code', course_name = '$cname', dept = '$dept',
                faculty_id = $fid, slots = $slots, min_cgpa = $cgpa, min_credits = $credits,
                deadline = '$deadline', description = '$desc', status = '$status' WHERE ID = $id");
        } else {
            mysqli_query($conn, "INSERT INTO positions (course_code, course_name, dept, faculty_id, slots, min_cgpa, min_credits, deadline, description, status)
                VALUES ('$code', '$cname', '$dept', $fid, $slots, $cgpa, $credits, '$deadline', '$desc', '$status')");
            $id = mysqli_insert_id($conn);
        }

        // skills: delete old ones, then add the new list
        mysqli_query($conn, "DELETE FROM position_skills WHERE position_id = $id");
        $skill_list = explode(",", $skills);
        foreach ($skill_list as $skill) {
            $skill = clean($skill);
            if ($skill != "") {
                mysqli_query($conn, "INSERT INTO position_skills (position_id, skill_name) VALUES ($id, '$skill')");
            }
        }

        // lab sections: update old ones, insert new ones
        foreach ($sections as $sec) {
            $sname = clean($sec["sec_name"]);
            $sched = clean($sec["schedule"]);
            $sid = (int)$sec["id"];
            if ($sid > 0) {
                mysqli_query($conn, "UPDATE lab_sections SET sec_name = '$sname', schedule = '$sched' WHERE id = $sid AND position_id = $id");
            } else {
                mysqli_query($conn, "INSERT INTO lab_sections (position_id, sec_name, schedule) VALUES ($id, '$sname', '$sched')");
            }
        }

        set_flash("Position " . $position["course_code"] . " saved as " . $status . ".");
        go("position-listing.php");
    }
}

// list of faculty members for the dropdown
$faculty = get_rows("SELECT ID, Name FROM user WHERE role = 'faculty' ORDER BY Name");

$pageTitle = ($id > 0) ? "Edit TA Position" : "Publish New TA Position";
$activePage = "position-listing.php";
include "../includes/header.php";
?>

<div class="card narrow">
    <div class="page-intro" style="margin-bottom:20px;">
        <h2>Position Specifications</h2>
        <p>Fill out requirements and criteria for student applicants.</p>
    </div>

    <form method="POST" class="form">
        <?php if ($error != "") { ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php } ?>

        <div class="form-row">
            <div class="form-group">
                <label>COURSE CODE</label>
                <input type="text" name="course_code" placeholder="e.g. CS301" value="<?php echo e($position["course_code"]); ?>" required>
            </div>
            <div class="form-group">
                <label>COURSE NAME</label>
                <input type="text" name="course_name" placeholder="e.g. Data Structures" value="<?php echo e($position["course_name"]); ?>" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>DEPARTMENT</label>
                <select name="dept" required>
                    <option value="">Select department</option>
                    <?php foreach (["Computer Science", "Electrical Eng.", "Mathematics", "Physics", "Business"] as $d) { ?>
                        <option <?php if ($position["dept"] == $d) echo "selected"; ?>><?php echo $d; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-group">
                <label>SUPERVISING FACULTY</label>
                <select name="faculty_id" required>
                    <option value="">Select faculty</option>
                    <?php foreach ($faculty as $f) { ?>
                        <option value="<?php echo $f["ID"]; ?>" <?php if ($position["faculty_id"] == $f["ID"]) echo "selected"; ?>>
                            <?php echo e($f["Name"]); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>NUMBER OF TA SLOTS</label>
                <input type="number" name="slots" min="1" value="<?php echo e($position["slots"]); ?>" required>
            </div>
            <div class="form-group">
                <label>MINIMUM CGPA</label>
                <input type="number" name="min_cgpa" min="0" max="4" step="0.01" value="<?php echo e($position["min_cgpa"]); ?>" required>
            </div>
            <div class="form-group">
                <label>MINIMUM CREDITS</label>
                <input type="number" name="min_credits" min="0" value="<?php echo e($position["min_credits"]); ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label>APPLICATION DEADLINE</label>
            <input type="date" name="deadline" value="<?php echo e($position["deadline"]); ?>" required>
        </div>

        <div class="form-group">
            <label>POSITION DESCRIPTION</label>
            <textarea name="description" placeholder="What will the TA do?"><?php echo e($position["description"]); ?></textarea>
        </div>

        <div class="form-group">
            <label>REQUIRED SKILLS</label>
            <input type="text" id="skills" name="skills" placeholder="Separate skills with commas, e.g. Linux, C Programming" value="<?php echo e($skills); ?>">
            <div id="skillsPreview"></div>
        </div>

        <div class="form-group">
            <label>LAB SECTIONS</label>
            <span class="hint">Section name (A, B, C...) and its class time.</span>
            <div id="sectionRows">
                <?php foreach ($sections as $sec) { ?>
                    <div class="section-row">
                        <input type="hidden" name="sec_id[]" value="<?php echo e($sec["id"]); ?>">
                        <input type="text" name="sec_name[]" maxlength="3" placeholder="A" value="<?php echo e($sec["sec_name"]); ?>">
                        <input type="text" name="sec_schedule[]" placeholder="e.g. Mon/Wed 9:00 AM" value="<?php echo e($sec["schedule"]); ?>">
                    </div>
                <?php } ?>
            </div>
            <div>
                <button type="button" class="btn btn-light btn-sm" data-add-row="sectionTemplate" data-target="sectionRows">+ Add section</button>
            </div>
        </div>

        <div class="btn-row" style="justify-content:flex-end;">
            <a href="position-listing.php" class="btn btn-light">Cancel</a>
            <button type="submit" name="action" value="Draft" class="btn btn-light">Save as Draft</button>
            <button type="submit" name="action" value="Published" class="btn btn-primary">Publish Position</button>
        </div>
    </form>
</div>

<div id="sectionTemplate" style="display:none;">
    <div class="section-row">
        <input type="hidden" name="sec_id[]" value="">
        <input type="text" name="sec_name[]" maxlength="3" placeholder="B">
        <input type="text" name="sec_schedule[]" placeholder="e.g. Tue/Thu 11:00 AM">
    </div>
</div>

<?php include "../includes/footer.php"; ?>
