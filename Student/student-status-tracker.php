<?php
require_once "../includes/functions.php";
require_role("student");

$me = (int)$_SESSION["user_id"];

$apps = get_rows("
    SELECT a.id, a.status, a.applied_at, p.course_code, p.course_name
    FROM applications a
    JOIN positions p ON p.ID = a.position_id
    WHERE a.student_user_id = $me
    ORDER BY a.applied_at DESC
");


$selected = null;
$app_id = isset($_GET["app"]) ? (int)$_GET["app"] : 0;
foreach ($apps as $a) {
    if ($a["id"] == $app_id) {
        $selected = $a;
    }
}
if (!$selected && count($apps) > 0) {
    $selected = $apps[0];
}


$steps = ["Applied", "Verified", "Shortlisted", "Assigned"];

$step_of_status = [
    "Pending"      => 1,
    "Eligible"     => 2,
    "Shortlisted"  => 3,
    "Assigned"     => 4,
    "Not Eligible" => 1,
    "Rejected"     => 1,
];

$stage_text = [
    "Pending"      => "Your application was received. The admin will check your CGPA and credits against the course requirements.",
    "Eligible"     => "Good news! The admin verified that you meet the requirements. The course faculty will now review eligible candidates for the shortlist.",
    "Shortlisted"  => "Congratulations! The faculty added you to the interview shortlist. You may be contacted for a short conversation before the final decision.",
    "Assigned"     => "You have been assigned as a Teaching Assistant! Open the Duties page to see your lab section and weekly schedule.",
    "Not Eligible" => "Sorry, your CGPA or completed credits do not meet the minimum requirements for this course.",
    "Rejected"     => "Sorry, your application was not accepted this time. You can still apply for other open positions.",
];

$pageTitle = "Application Status Tracker";
$activePage = "student-status-tracker.php";
include "../includes/header.php";
?>

<div class="card">
    <h4 class="card-title">My Applications</h4>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>COURSE</th>
                    <th>DATE APPLIED</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($apps as $a) { ?>
                    <tr class="clickable-row <?php if ($selected && $selected["id"] == $a["id"]) echo 'selected-row'; ?>" data-href="?app=<?php echo $a["id"]; ?>">
                        <td class="strong"><?php echo e($a["course_code"] . " — " . $a["course_name"]); ?></td>
                        <td><?php echo nice_date($a["applied_at"]); ?></td>
                        <td><span class="badge <?php echo badge_class($a["status"]); ?>"><?php echo e($a["status"]); ?></span></td>
                    </tr>
                <?php } ?>
                <?php if (count($apps) == 0) { ?>
                    <tr><td colspan="3" class="empty">You have not applied for any position yet. <a href="student-browse-positions.php">Browse positions →</a></td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php if (count($apps) > 1) { ?>
        <p class="hint" style="margin-bottom:0;">Click a row to see its progress.</p>
    <?php } ?>
</div>

<?php if ($selected) { ?>
    <?php
    $status = $selected["status"];
    $current = $step_of_status[$status];
    $is_bad = ($status == "Not Eligible" || $status == "Rejected");
    ?>
    <div class="card">
        <h4 class="card-title" style="margin-bottom:4px;"><?php echo e($selected["course_code"]); ?> — Progress Details</h4>
        <p class="hint" style="margin:0;">Current status: <?php echo e($status); ?></p>

        <div class="steps">
            <?php for ($i = 1; $i <= 4; $i++) { ?>
                <?php
                
                $class = "";
                if ($i <= $current) {
                    $class = "done";
                } elseif ($i == $current + 1 && !$is_bad) {
                    $class = "current";
                }
                ?>
                <div class="step <?php echo $class; ?>">
                    <div class="step-circle"><?php echo $class == "done" ? "✓" : $i; ?></div>
                    <span class="step-label"><?php echo $steps[$i - 1]; ?></span>
                </div>
            <?php } ?>
        </div>

        <div class="stage-box <?php if ($is_bad) echo 'bad'; ?>">
            <h4>Current Stage: <?php echo e($status); ?></h4>
            <p><?php echo e($stage_text[$status]); ?></p>
        </div>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
