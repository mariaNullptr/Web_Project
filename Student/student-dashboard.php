<?php
require_once "../includes/functions.php";
require_role("student");

$me = (int)$_SESSION["user_id"];

$profile = get_row("SELECT * FROM student_profile WHERE User_Id = $me");


$active = get_count("SELECT COUNT(*) FROM applications WHERE student_user_id = $me AND status IN ('Pending', 'Eligible', 'Shortlisted')");
$shortlisted = get_count("SELECT COUNT(*) FROM applications WHERE student_user_id = $me AND status = 'Shortlisted'");
$assigned = get_count("SELECT COUNT(*) FROM applications WHERE student_user_id = $me AND status = 'Assigned'");
$open_positions = get_count("SELECT COUNT(*) FROM positions WHERE status = 'Published' AND deadline >= CURDATE()");


$updates = get_rows("
    SELECT a.status, a.updated_at, p.course_code, p.course_name
    FROM applications a
    JOIN positions p ON p.ID = a.position_id
    WHERE a.student_user_id = $me
    ORDER BY a.updated_at DESC
    LIMIT 5
");

$messages = [
    "Pending"      => ["📄", "is waiting for admin review"],
    "Eligible"     => ["🔎", "was verified — you are eligible"],
    "Not Eligible" => ["⛔", "did not meet the requirements"],
    "Shortlisted"  => ["⭐", "was shortlisted by the faculty"],
    "Assigned"     => ["🎉", "is approved — you are now a TA"],
    "Rejected"     => ["❌", "was not accepted"],
];

$pageTitle = "Student Dashboard";
$activePage = "student-dashboard.php";
include "../includes/header.php";
?>

<div class="page-intro">
    <h2>Welcome back, <?php echo e($_SESSION["name"]); ?> 👋</h2>
    <p>Here is your TA application status and recent updates.</p>
</div>

<div class="stats">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">ACTIVE APPLICATIONS</span>
            <span class="badge badge-yellow">Active</span>
        </div>
        <span class="stat-value"><?php echo $active; ?></span>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">SHORTLISTED</span>
            <span class="badge badge-blue">Review</span>
        </div>
        <span class="stat-value"><?php echo $shortlisted; ?></span>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">ASSIGNED POSITIONS</span>
            <span class="badge badge-green">TA</span>
        </div>
        <span class="stat-value"><?php echo $assigned; ?></span>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <h4 class="card-title">Recent Activity</h4>
        <?php foreach ($updates as $u) { ?>
            <?php $msg = isset($messages[$u["status"]]) ? $messages[$u["status"]] : ["📄", "was updated"]; ?>
            <div class="feed-item">
                <div class="feed-icon"><?php echo $msg[0]; ?></div>
                <div>
                    <p class="feed-text">Application for <strong><?php echo e($u["course_code"] . " — " . $u["course_name"]); ?></strong> <?php echo $msg[1]; ?></p>
                    <p class="feed-time"><?php echo nice_date($u["updated_at"]); ?></p>
                </div>
            </div>
        <?php } ?>
        <?php if (count($updates) == 0) { ?>
            <p class="empty">You have not applied yet. <a href="student-browse-positions.php">Browse open positions →</a></p>
        <?php } ?>
    </div>

    <div class="card">
        <h4 class="card-title">My Academic Profile</h4>
        <div class="info-row"><span class="label">Student ID</span><span class="value"><?php echo e($profile["student_id"]); ?></span></div>
        <div class="info-row"><span class="label">CGPA</span><span class="value"><?php echo number_format($profile["cgpa"], 2); ?></span></div>
        <div class="info-row"><span class="label">Completed Credits</span><span class="value"><?php echo $profile["Credits"]; ?></span></div>
        <div class="info-row"><span class="label">Open Positions</span><span class="value"><?php echo $open_positions; ?></span></div>
        <a href="student-browse-positions.php" class="btn btn-primary btn-block" style="margin-top:14px;">Browse Positions</a>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
