<?php
require_once "../includes/functions.php";
require_role("faculty");

$me = (int)$_SESSION["user_id"];


if (isset($_POST["remove"])) {
    $app_id = (int)$_POST["remove"];
    mysqli_query($conn, "
        UPDATE applications a JOIN positions p ON p.ID = a.position_id
        SET a.status = 'Eligible'
        WHERE a.id = $app_id AND p.faculty_id = $me AND a.status = 'Shortlisted'
    ");
    set_flash("Candidate removed from shortlist.");
    go("faculty-shortlist.php");
}


$course = isset($_GET["course"]) ? (int)$_GET["course"] : 0;
$where = "WHERE p.faculty_id = $me AND a.status IN ('Shortlisted', 'Assigned')";
if ($course > 0) {
    $where .= " AND p.ID = $course";
}

$candidates = get_rows("
    SELECT a.id, a.status, u.Name, sp.cgpa, sp.Credits, sp.student_id,
           p.course_code, p.course_name, p.slots,
           (SELECT COUNT(*) FROM applications x WHERE x.position_id = p.ID AND x.status = 'Assigned') AS filled
    FROM applications a
    JOIN user u ON u.ID = a.student_user_id
    JOIN student_profile sp ON sp.User_Id = u.ID
    JOIN positions p ON p.ID = a.position_id
    $where
    ORDER BY a.status DESC, sp.cgpa DESC
");

$my_positions = get_rows("SELECT ID, course_code, course_name FROM positions WHERE faculty_id = $me ORDER BY course_code");

$pageTitle = "Faculty Shortlist Manager";
$activePage = "faculty-shortlist.php";
include "../includes/header.php";
?>

<div class="card-head" style="margin-bottom:0;">
    <div class="page-intro">
        <h2>Interview Shortlist</h2>
        <p>Review your shortlisted candidates and assign the best ones as TAs.</p>
    </div>
    <form method="GET">
        <select name="course" class="auto-submit">
            <option value="0">All my courses</option>
            <?php foreach ($my_positions as $p) { ?>
                <option value="<?php echo $p["ID"]; ?>" <?php if ($course == $p["ID"]) echo "selected"; ?>>
                    <?php echo e($p["course_code"] . " — " . $p["course_name"]); ?>
                </option>
            <?php } ?>
        </select>
    </form>
</div>

<div class="card">
    <h4 class="card-title">Shortlisted Candidates Pool</h4>
    <form method="POST" class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>CANDIDATE</th>
                    <th>STUDENT ID</th>
                    <th>CGPA</th>
                    <th>CREDITS</th>
                    <th>COURSE</th>
                    <th>SLOTS FILLED</th>
                    <th>STATUS</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($candidates as $c) { ?>
                    <tr>
                        <td class="strong"><?php echo e($c["Name"]); ?></td>
                        <td><?php echo e($c["student_id"]); ?></td>
                        <td><?php echo number_format($c["cgpa"], 2); ?></td>
                        <td><?php echo $c["Credits"]; ?></td>
                        <td><?php echo e($c["course_code"] . " — " . $c["course_name"]); ?></td>
                        <td><?php echo $c["filled"]; ?> / <?php echo $c["slots"]; ?></td>
                        <td><span class="badge <?php echo badge_class($c["status"]); ?>"><?php echo e($c["status"]); ?></span></td>
                        <td>
                            <div class="actions">
                                <?php if ($c["status"] == "Shortlisted") { ?>
                                    <?php if ($c["filled"] < $c["slots"]) { ?>
                                        <a href="faculty-assign-ta.php?app=<?php echo $c["id"]; ?>" class="btn btn-green btn-sm">Assign as TA</a>
                                    <?php } else { ?>
                                        <span class="btn btn-sm disabled">Slots full</span>
                                    <?php } ?>
                                    <button type="submit" name="remove" value="<?php echo $c["id"]; ?>" class="btn btn-light btn-sm" data-confirm="Remove this candidate from the shortlist?">Remove</button>
                                <?php } else { ?>
                                    <span class="hint">TA assigned ✔</span>
                                <?php } ?>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (count($candidates) == 0) { ?>
                    <tr><td colspan="8" class="empty">Your shortlist is empty. Go to <a href="faculty-eligible-applicants.php">Eligible Applicants</a> to add candidates.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </form>
</div>

<?php include "../includes/footer.php"; ?>
