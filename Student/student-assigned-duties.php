<?php
require_once "../includes/functions.php";
require_role("student");

$me = (int)$_SESSION["user_id"];

// all my TA assignments (usually one)
$assignments = get_rows("
    SELECT asg.id, asg.status, asg.assigned_at, p.course_code, p.course_name,
           ls.sec_name, ls.schedule, f.Name AS faculty_name, f.Email AS faculty_email
    FROM assignments asg
    JOIN applications a ON a.id = asg.app_id
    JOIN positions p ON p.ID = a.position_id
    JOIN lab_sections ls ON ls.id = asg.lab_sec_id
    JOIN user f ON f.ID = asg.faculty_id
    WHERE a.student_user_id = $me
    ORDER BY asg.assigned_at DESC
");

$pageTitle = "Assigned Teaching Assistant Duties";
$activePage = "student-assigned-duties.php";
include "../includes/header.php";
?>

<?php if (count($assignments) == 0) { ?>
    <div class="card empty">
        <div style="font-size:40px;">🗓️</div>
        <h3>No duties yet</h3>
        <p>When a faculty member assigns you as a TA, your lab section and weekly schedule will appear here.</p>
        <a href="student-browse-positions.php" class="btn btn-primary">Browse open positions</a>
    </div>
<?php } ?>

<?php foreach ($assignments as $asg) { ?>
    <?php
    $aid = $asg["id"];
    $duties = get_rows("SELECT * FROM duty_schedule WHERE assignment_id = $aid ORDER BY FIELD(day, 'Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'), start_time");
    ?>
    <div class="card">
        <div class="card-head">
            <div>
                <span class="label">CURRENT ASSIGNMENT</span>
                <h2 style="margin-top:4px;"><?php echo e($asg["course_code"] . " — " . $asg["course_name"]); ?></h2>
            </div>
            <span class="badge <?php echo badge_class($asg["status"]); ?>"><?php echo e($asg["status"]); ?></span>
        </div>
        <div class="info-row"><span class="label">Lab Section</span><span class="value">Section <?php echo e($asg["sec_name"]); ?> — <?php echo e($asg["schedule"]); ?></span></div>
        <div class="info-row"><span class="label">Supervising Faculty</span><span class="value"><?php echo e($asg["faculty_name"]); ?> (<?php echo e($asg["faculty_email"]); ?>)</span></div>
        <div class="info-row"><span class="label">Assigned On</span><span class="value"><?php echo nice_date($asg["assigned_at"]); ?></span></div>
    </div>

    <div class="card">
        <h4 class="card-title">Weekly Duty Schedule — <?php echo e($asg["course_code"]); ?></h4>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>DAY &amp; TIME</th>
                        <th>DUTY TYPE</th>
                        <th>LOCATION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($duties as $d) { ?>
                        <tr>
                            <td class="strong"><?php echo e($d["day"]); ?> <?php echo nice_time($d["start_time"]); ?> — <?php echo nice_time($d["end_time"]); ?></td>
                            <td><?php echo e($d["duty_type"]); ?></td>
                            <td><?php echo e($d["location"]); ?></td>
                        </tr>
                    <?php } ?>
                    <?php if (count($duties) == 0) { ?>
                        <tr><td colspan="3" class="empty">No duties added yet.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } ?>

<?php if (count($assignments) > 0) { ?>
    <div class="card">
        <h4 class="card-title">Key Responsibilities &amp; Guidelines</h4>
        <ul class="bullet-list">
            <li>Grade weekly lab assignments and log performance accurately.</li>
            <li>Assist students during live lab sessions with concept questions and troubleshooting.</li>
            <li>Hold dedicated office hours twice weekly for direct student help.</li>
            <li>Prepare necessary lab materials and test code before each session.</li>
        </ul>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
