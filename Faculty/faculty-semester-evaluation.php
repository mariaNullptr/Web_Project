<?php
require_once "../includes/functions.php";
require_role("faculty");

$me = (int)$_SESSION["user_id"];
$error = "";


$indicators = [
    "punctuality_score"      => "Punctuality & Attendance",
    "lab_prep_score"         => "Lab Preparation Quality",
    "interaction_score"      => "Student Interaction",
    "grading_accuracy_score" => "Grading Accuracy",
    "initiative_score"       => "Initiative & Proactivity",
];


$my_tas = get_rows("
    SELECT asg.id, u.Name, p.course_code, p.course_name, ls.sec_name
    FROM assignments asg
    JOIN applications a ON a.id = asg.app_id
    JOIN user u ON u.ID = a.student_user_id
    JOIN positions p ON p.ID = a.position_id
    JOIN lab_sections ls ON ls.id = asg.lab_sec_id
    WHERE asg.faculty_id = $me
    ORDER BY u.Name
");


$assignment_id = isset($_GET["assignment"]) ? (int)$_GET["assignment"] : 0;
$selected = null;
foreach ($my_tas as $ta) {
    if ($ta["id"] == $assignment_id) {
        $selected = $ta;
    }
}


if ($_SERVER["REQUEST_METHOD"] == "POST" && $selected) {
    $semester = clean($_POST["semester"]);
    $comments = clean($_POST["comments"]);

   
    $scores = [];
    $total = 0;
    $all_scored = true;
    foreach ($indicators as $column => $label) {
        $value = (int)$_POST[$column];
        if ($value < 1 || $value > 5) {
            $all_scored = false;
        }
        $scores[$column] = $value;
        $total = $total + $value;
    }

    $already = get_count("SELECT COUNT(*) FROM evaluation WHERE assignment_id = $assignment_id AND semester = '$semester'");

    if ($semester == "") {
        $error = "Please enter the semester.";
    } elseif (!$all_scored) {
        $error = "Please give a score from 1 to 5 for every indicator.";
    } elseif ($already > 0) {
        $error = "You already evaluated this TA for " . $_POST["semester"] . ".";
    } else {
        mysqli_query($conn, "INSERT INTO evaluation
            (assignment_id, faculty_id, semester, punctuality_score, lab_prep_score, interaction_score, grading_accuracy_score, initiative_score, overall_score, comments)
            VALUES ($assignment_id, $me, '$semester', {$scores["punctuality_score"]}, {$scores["lab_prep_score"]}, {$scores["interaction_score"]},
                    {$scores["grading_accuracy_score"]}, {$scores["initiative_score"]}, $total, '$comments')");
        set_flash("Evaluation submitted for " . $selected["Name"] . " (" . $total . " / 25).");
        go("faculty-semester-evaluation.php");
    }
}


$past = get_rows("
    SELECT ev.*, u.Name, p.course_code
    FROM evaluation ev
    JOIN assignments asg ON asg.id = ev.assignment_id
    JOIN applications a ON a.id = asg.app_id
    JOIN user u ON u.ID = a.student_user_id
    JOIN positions p ON p.ID = a.position_id
    WHERE ev.faculty_id = $me
    ORDER BY ev.submitted_at DESC
");

$pageTitle = "End of Semester TA Evaluation";
$activePage = "faculty-semester-evaluation.php";
include "../includes/header.php";
?>

<form method="GET" class="filter-bar">
    <select name="assignment" class="auto-submit" style="min-width:320px;">
        <option value="0">-- Choose a TA to evaluate --</option>
        <?php foreach ($my_tas as $ta) { ?>
            <option value="<?php echo $ta["id"]; ?>" <?php if ($assignment_id == $ta["id"]) echo "selected"; ?>>
                <?php echo e($ta["Name"] . " — " . $ta["course_code"] . " (Section " . $ta["sec_name"] . ")"); ?>
            </option>
        <?php } ?>
    </select>
</form>

<?php if (count($my_tas) == 0) { ?>
    <div class="alert alert-info">You have no assigned TAs yet. Assign a TA from your shortlist first.</div>
<?php } ?>

<?php if ($selected) { ?>
    <form method="POST">
        <?php if ($error != "") { ?>
            <div class="alert alert-error" style="margin-bottom:20px;"><?php echo e($error); ?></div>
        <?php } ?>

        <div class="card card-head">
            <div class="page-intro">
                <h2>Evaluation: <?php echo e(strtoupper($selected["Name"])); ?></h2>
                <p>Course: <?php echo e($selected["course_code"] . " — " . $selected["course_name"]); ?> &bull; Section <?php echo e($selected["sec_name"]); ?></p>
            </div>
            <div style="text-align:right;">
                <span class="label">OVERALL SCORE</span><br>
                <span class="score-big" id="totalScore">0 / 25</span>
            </div>
        </div>

        <div class="two-col" style="margin-top:24px;">
            <div class="card">
                <h4 class="card-title">Performance Indicators</h4>
                <?php foreach ($indicators as $column => $label) { ?>
                    <?php $old = isset($_POST[$column]) ? (int)$_POST[$column] : 0; ?>
                    <div class="indicator-row">
                        <span class="strong"><?php echo e($label); ?></span>
                        <div class="scale">
                            <input type="hidden" class="scale-value" name="<?php echo $column; ?>" value="<?php echo $old; ?>">
                            <?php for ($n = 1; $n <= 5; $n++) { ?>
                                <button type="button" class="scale-btn <?php if ($n <= $old) echo 'selected'; ?>" data-value="<?php echo $n; ?>"><?php echo $n; ?></button>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <div class="card form">
                <h4 class="card-title" style="margin:0;">Feedback Narrative</h4>
                <div class="form-group">
                    <label>SEMESTER</label>
                    <input type="text" name="semester" value="<?php echo isset($_POST["semester"]) ? e($_POST["semester"]) : "Fall 2026"; ?>" required>
                </div>
                <div class="form-group">
                    <label>ADDITIONAL COMMENTS</label>
                    <textarea name="comments" placeholder="Provide detailed feedback concerning grading quality and responsiveness..."><?php echo isset($_POST["comments"]) ? e($_POST["comments"]) : ""; ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Submit Evaluation</button>
            </div>
        </div>
    </form>
<?php } ?>

<div class="card">
    <h4 class="card-title">Submitted Evaluations</h4>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>TA NAME</th>
                    <th>COURSE</th>
                    <th>SEMESTER</th>
                    <th>SCORE</th>
                    <th>COMMENTS</th>
                    <th>DATE</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($past as $ev) { ?>
                    <tr>
                        <td class="strong"><?php echo e($ev["Name"]); ?></td>
                        <td><?php echo e($ev["course_code"]); ?></td>
                        <td><?php echo e($ev["semester"]); ?></td>
                        <td><span class="badge <?php echo $ev["overall_score"] >= 15 ? "badge-green" : "badge-red"; ?>"><?php echo $ev["overall_score"]; ?> / 25</span></td>
                        <td><?php echo e($ev["comments"]); ?></td>
                        <td><?php echo nice_date($ev["submitted_at"]); ?></td>
                    </tr>
                <?php } ?>
                <?php if (count($past) == 0) { ?>
                    <tr><td colspan="6" class="empty">No evaluations submitted yet.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
