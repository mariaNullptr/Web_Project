<?php
require_once "../includes/functions.php";
require_role("admin");

$open_positions = get_count("SELECT COUNT(*) FROM positions WHERE status = 'Published'");
$pending = get_count("SELECT COUNT(*) FROM applications WHERE status = 'Pending'");
$total_apps = get_count("SELECT COUNT(*) FROM applications");
$reports = get_count("SELECT COUNT(*) FROM report");


$recent = get_rows("
    SELECT a.id, a.status, u.Name, p.course_code, p.course_name
    FROM applications a
    JOIN user u ON u.ID = a.student_user_id
    JOIN positions p ON p.ID = a.position_id
    ORDER BY a.applied_at DESC
    LIMIT 5
");

$deadlines = get_rows("
    SELECT course_code, course_name, deadline, DATEDIFF(deadline, CURDATE()) AS days_left
    FROM positions
    WHERE status = 'Published' AND deadline >= CURDATE()
    ORDER BY deadline ASC
    LIMIT 3
");

$pageTitle = "Administrator Overview";
$activePage = "dashboard.php";
include "../includes/header.php";
?>

<div class="page-intro">
    <h2>Welcome back, <?php echo e($_SESSION["name"]); ?> 👋</h2>
    <p>Here is what is happening in the TA portal today.</p>
</div>

<div class="stats">
    <div class="stat-card">
        <span class="stat-label">OPEN POSITIONS</span>
        <span class="stat-value"><?php echo $open_positions; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">PENDING VERIFICATIONS</span>
        <span class="stat-value"><?php echo $pending; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">TOTAL APPLICATIONS</span>
        <span class="stat-value"><?php echo $total_apps; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">REPORTS FILED</span>
        <span class="stat-value"><?php echo $reports; ?></span>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head">
            <h4 class="card-title">Recent Applications</h4>
            <a href="applications-queue.php" class="btn btn-light btn-sm">View all</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>STUDENT</th>
                        <th>COURSE</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $app) { ?>
                        <tr class="clickable-row" data-href="applicant-detail.php?id=<?php echo $app["id"]; ?>">
                            <td class="strong"><?php echo e($app["Name"]); ?></td>
                            <td><?php echo e($app["course_code"] . " — " . $app["course_name"]); ?></td>
                            <td><span class="badge <?php echo badge_class($app["status"]); ?>"><?php echo e($app["status"]); ?></span></td>
                        </tr>
                    <?php } ?>
                    <?php if (count($recent) == 0) { ?>
                        <tr><td colspan="3" class="empty">No applications yet.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h4 class="card-title">Upcoming Application Deadlines</h4>
        <?php foreach ($deadlines as $d) { ?>
            <div class="deadline-card">
                <div class="deadline-top">
                    <span><?php echo e($d["course_code"] . " — " . $d["course_name"]); ?></span>
                    <span class="days-left <?php if ($d["days_left"] <= 3) echo 'urgent'; ?>">
                        <?php echo $d["days_left"] == 0 ? "TODAY" : $d["days_left"] . " DAYS LEFT"; ?>
                    </span>
                </div>
                <span class="hint">Deadline: <?php echo nice_date($d["deadline"]); ?></span>
            </div>
        <?php } ?>
        <?php if (count($deadlines) == 0) { ?>
            <p class="empty">No upcoming deadlines.</p>
        <?php } ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
