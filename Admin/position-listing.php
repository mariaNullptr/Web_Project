<?php
require_once "../includes/functions.php";
require_role("admin");


if (isset($_GET["close"])) {
    $id = (int)$_GET["close"];
    mysqli_query($conn, "UPDATE positions SET status = 'Closed' WHERE ID = $id");
    set_flash("Position closed.");
    go("position-listing.php");
}

if (isset($_GET["publish"])) {
    $id = (int)$_GET["publish"];
    mysqli_query($conn, "UPDATE positions SET status = 'Published' WHERE ID = $id");
    set_flash("Position published.");
    go("position-listing.php");
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    
    mysqli_query($conn, "DELETE FROM positions WHERE ID = $id");
    set_flash("Position deleted.");
    go("position-listing.php");
}


$filter = isset($_GET["status"]) ? $_GET["status"] : "All";
$where = "";
if ($filter == "Published" || $filter == "Draft" || $filter == "Closed") {
    $where = "WHERE p.status = '$filter'";
}

$positions = get_rows("
    SELECT p.*, u.Name AS faculty_name,
           (SELECT COUNT(*) FROM applications a WHERE a.position_id = p.ID) AS total_apps
    FROM positions p
    JOIN user u ON u.ID = p.faculty_id
    $where
    ORDER BY p.ID DESC
");

$pageTitle = "TA Position Inventories";
$activePage = "position-listing.php";
include "../includes/header.php";
?>

<div class="filter-bar">
    <div class="tabs">
        <?php foreach (["All", "Published", "Draft", "Closed"] as $tab) { ?>
            <a href="?status=<?php echo $tab; ?>" class="tab <?php if ($filter == $tab) echo 'active'; ?>"><?php echo $tab; ?></a>
        <?php } ?>
    </div>
    <div class="search-box">
        <input type="text" id="tableSearch" placeholder="Search course code or name...">
    </div>
    <a href="publish-position.php" class="btn btn-primary">+ Add Position</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table" id="dataTable">
            <thead>
                <tr>
                    <th>COURSE CODE</th>
                    <th>COURSE NAME</th>
                    <th>DEPARTMENT</th>
                    <th>FACULTY</th>
                    <th>SLOTS</th>
                    <th>APPLICATIONS</th>
                    <th>DEADLINE</th>
                    <th>STATUS</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($positions as $p) { ?>
                    <tr>
                        <td class="strong"><?php echo e($p["course_code"]); ?></td>
                        <td><?php echo e($p["course_name"]); ?></td>
                        <td><?php echo e($p["dept"]); ?></td>
                        <td><?php echo e($p["faculty_name"]); ?></td>
                        <td><?php echo $p["slots"]; ?></td>
                        <td><?php echo $p["total_apps"]; ?></td>
                        <td><?php echo nice_date($p["deadline"]); ?></td>
                        <td><span class="badge <?php echo badge_class($p["status"]); ?>"><?php echo e($p["status"]); ?></span></td>
                        <td>
                            <div class="actions">
                                <a href="publish-position.php?id=<?php echo $p["ID"]; ?>" class="btn btn-light btn-sm" title="Edit">✏️ Edit</a>
                                <a href="applications-queue.php?position=<?php echo $p["ID"]; ?>" class="btn btn-light btn-sm" title="Applications">📥 Apps</a>
                                <?php if ($p["status"] == "Published") { ?>
                                    <a href="?close=<?php echo $p["ID"]; ?>" class="btn btn-light btn-sm" data-confirm="Close this position? Students will not be able to apply.">🔒 Close</a>
                                <?php } else { ?>
                                    <a href="?publish=<?php echo $p["ID"]; ?>" class="btn btn-light btn-sm">🚀 Publish</a>
                                <?php } ?>
                                <a href="?delete=<?php echo $p["ID"]; ?>" class="btn btn-light btn-sm" data-confirm="Delete this position and ALL its applications? This cannot be undone.">🗑️</a>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (count($positions) == 0) { ?>
                    <tr><td colspan="9" class="empty">No positions found.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
