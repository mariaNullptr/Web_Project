<?php
require_once "../includes/functions.php";
require_role("admin");


$filter = isset($_GET["status"]) ? $_GET["status"] : "All";
$position_id = isset($_GET["position"]) ? (int)$_GET["position"] : 0;

$tabs = ["All", "Pending", "Eligible", "Not Eligible", "Shortlisted", "Assigned"];

$where = "WHERE 1 = 1";
if ($filter != "All" && in_array($filter, $tabs)) {
    $where .= " AND a.status = '$filter'";
}
if ($position_id > 0) {
    $where .= " AND a.position_id = $position_id";
}

$applications = get_rows("
    SELECT a.id, a.status, a.applied_at, u.Name, sp.cgpa, sp.Credits,
           p.course_code, p.course_name, p.min_cgpa, p.min_credits
    FROM applications a
    JOIN user u ON u.ID = a.student_user_id
    JOIN student_profile sp ON sp.User_Id = u.ID
    JOIN positions p ON p.ID = a.position_id
    $where
    ORDER BY a.applied_at DESC
");

$position_name = "";
if ($position_id > 0) {
    $pos = get_row("SELECT course_code, course_name FROM positions WHERE ID = $position_id");
    if ($pos) {
        $position_name = $pos["course_code"] . " — " . $pos["course_name"];
    }
}

$pageTitle = "Applications Processing Queue";
$activePage = "applications-queue.php";
include "../includes/header.php";
?>

<?php if ($position_name != "") { ?>
    <div class="alert alert-info">
        Showing applications for <strong><?php echo e($position_name); ?></strong> only.
        <a href="applications-queue.php">Show all</a>
    </div>
<?php } ?>

<div class="filter-bar">
    <div class="tabs">
        <?php foreach ($tabs as $tab) { ?>
            <a href="?status=<?php echo urlencode($tab); ?>&position=<?php echo $position_id; ?>" class="tab <?php if ($filter == $tab) echo 'active'; ?>"><?php echo $tab; ?></a>
        <?php } ?>
    </div>
    <div class="search-box">
        <input type="text" id="tableSearch" placeholder="Search applicant name or course...">
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table" id="dataTable">
            <thead>
                <tr>
                    <th>APPLICANT NAME</th>
                    <th>COURSE APPLIED</th>
                    <th>CGPA</th>
                    <th>CREDITS</th>
                    <th>APPLICATION DATE</th>
                    <th>STATUS</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app) { ?>
                    <tr>
                        <td class="strong"><?php echo e($app["Name"]); ?></td>
                        <td><?php echo e($app["course_code"] . " — " . $app["course_name"]); ?></td>
                        <td><?php echo number_format($app["cgpa"], 2); ?></td>
                        <td><?php echo $app["Credits"]; ?></td>
                        <td><?php echo nice_date($app["applied_at"]); ?></td>
                        <td><span class="badge <?php echo badge_class($app["status"]); ?>"><?php echo e($app["status"]); ?></span></td>
                        <td><a href="applicant-detail.php?id=<?php echo $app["id"]; ?>" class="btn btn-dark btn-sm">View Details</a></td>
                    </tr>
                <?php } ?>
                <?php if (count($applications) == 0) { ?>
                    <tr><td colspan="7" class="empty">No applications found.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
