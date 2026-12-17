<?php
require_once "../includes/functions.php";
require_role("faculty");

$me = (int)$_SESSION["user_id"];


$open_positions = get_count("SELECT COUNT(*) FROM positions WHERE faculty_id = $me AND status = 'Published'");
$shortlisted = get_count("
    SELECT COUNT(*) FROM applications a
    JOIN positions p ON p.ID = a.position_id
    WHERE p.faculty_id = $me AND a.status = 'Shortlisted'
");
$assigned = get_count("SELECT COUNT(*) FROM assignments WHERE faculty_id = $me");


$positions = get_rows("
    SELECT p.*,
           (SELECT COUNT(*) FROM applications a WHERE a.position_id = p.ID AND a.status = 'Assigned') AS filled
    FROM positions p
    WHERE p.faculty_id = $me AND p.status != 'Draft'
    ORDER BY p.deadline ASC
");


$activity = get_rows("
    SELECT a.status, a.applied_at, u.Name, p.course_code, p.course_name
    FROM applications a
    JOIN user u ON u.ID = a.student_user_id
    JOIN positions p ON p.ID = a.position_id
    WHERE p.faculty_id = $me
    ORDER BY a.applied_at DESC
    LIMIT 5
");

$pageTitle = "Faculty Portal — Dashboard";
$activePage = "faculty-dashboard.php";
include "../includes/header.php";
?>

<div class="page-intro">
    <h2>Welcome back, <?php echo e($_SESSION["name"]); ?> 👋</h2>
    <p>Manage your open course TA slots, shortlists, and evaluations.</p>
</div>

<div class="stats">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">MY OPEN POSITIONS</span>
            <span class="badge badge-blue">Active</span>
        </div>
        <span class="stat-value"><?php echo $open_positions; ?></span>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">SHORTLISTED CANDIDATES</span>
            <span class="badge badge-yellow">Review</span>
        </div>
        <span class="stat-value"><?php echo $shortlisted; ?></span>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">ASSIGNED TAs</span>
            <span class="badge badge-green">Done</span>
        </div>
        <span class="stat-value"><?php echo $assigned; ?></span>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <h4 class="card-title">My Course TA Positions</h4>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>COURSE</th>
                        <th>SLOTS FILLED</th>
                        <th>DEADLINE</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($positions as $p) { ?>
                        <?php
                        // work out a friendly status text
                        if ($p["status"] == "Closed") {
                            $text = "Closed";
                        } elseif ($p["filled"] >= $p["slots"]) {
                            $text = "Filled";
                        } elseif ($p["filled"] > 0) {
                            $text = "Active Recruitment";
                        } else {
                            $text = "Applications Open";
                        }
                        ?>
                        <tr>
                            <td class="strong"><?php echo e($p["course_code"] . " — " . $p["course_name"]); ?></td>
                            <td><?php echo $p["filled"]; ?> / <?php echo $p["slots"]; ?></td>
                            <td><?php echo nice_date($p["deadline"]); ?></td>
                            <td><span class="badge <?php echo $text == "Closed" ? "badge-red" : ($text == "Filled" ? "badge-green" : "badge-blue"); ?>"><?php echo $text; ?></span></td>
                        </tr>
                    <?php } ?>
                    <?php if (count($positions) == 0) { ?>
                        <tr><td colspan="4" class="empty">No positions assigned to you yet.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h4 class="card-title">Recent Portal Activity</h4>
        <?php foreach ($activity as $act) { ?>
            <div class="feed-item">
                <div class="feed-icon">📨</div>
                <div>
                    <p class="feed-text"><?php echo e($act["Name"]); ?> applied for <strong><?php echo e($act["course_code"] . " — " . $act["course_name"]); ?></strong></p>
                    <p class="feed-time"><?php echo nice_date($act["applied_at"]); ?> &bull; <?php echo e($act["status"]); ?></p>
                </div>
            </div>
        <?php } ?>
        <?php if (count($activity) == 0) { ?>
            <p class="empty">No activity yet.</p>
        <?php } ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
