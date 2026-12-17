<?php
require_once "../includes/functions.php";
require_role("faculty");

$me = (int)$_SESSION["user_id"];


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ids = [];
    if (isset($_POST["one"])) {
        $ids[] = (int)$_POST["one"];            
    } elseif (isset($_POST["ids"])) {
        foreach ($_POST["ids"] as $value) {     
            $ids[] = (int)$value;
        }
    }

    $count = 0;
    foreach ($ids as $app_id) {
        
        mysqli_query($conn, "
            UPDATE applications a JOIN positions p ON p.ID = a.position_id
            SET a.status = 'Shortlisted'
            WHERE a.id = $app_id AND p.faculty_id = $me AND a.status = 'Eligible'
        ");
        $count = $count + mysqli_affected_rows($conn);
    }

    if ($count > 0) {
        set_flash($count . " candidate(s) added to your shortlist.");
    } else {
        set_flash("Please select at least one eligible candidate.", "error");
    }
    go("faculty-eligible-applicants.php?" . $_SERVER["QUERY_STRING"]);
}


$course = isset($_GET["course"]) ? (int)$_GET["course"] : 0;
$min_cgpa = isset($_GET["min_cgpa"]) ? (float)$_GET["min_cgpa"] : 0;
$sort = isset($_GET["sort"]) ? $_GET["sort"] : "cgpa";

$where = "WHERE p.faculty_id = $me AND a.status IN ('Eligible', 'Shortlisted')";
if ($course > 0) {
    $where .= " AND p.ID = $course";
}
if ($min_cgpa > 0) {
    $where .= " AND sp.cgpa >= $min_cgpa";
}

if ($sort == "credits") {
    $order = "sp.Credits DESC";
} elseif ($sort == "date") {
    $order = "a.applied_at DESC";
} else {
    $order = "sp.cgpa DESC";
}

$applicants = get_rows("
    SELECT a.id, a.status, a.applied_at, u.Name, sp.cgpa, sp.Credits,
           p.course_code, p.course_name, p.min_credits
    FROM applications a
    JOIN user u ON u.ID = a.student_user_id
    JOIN student_profile sp ON sp.User_Id = u.ID
    JOIN positions p ON p.ID = a.position_id
    $where
    ORDER BY $order
");

$my_positions = get_rows("SELECT ID, course_code, course_name FROM positions WHERE faculty_id = $me ORDER BY course_code");

$pageTitle = "Eligible Candidates Queue";
$activePage = "faculty-eligible-applicants.php";
include "../includes/header.php";
?>

<div class="page-intro">
    <h2>Eligible Candidates</h2>
    <p>Students verified by the admin as eligible for your courses. Add the best ones to your shortlist.</p>
</div>

<form method="GET" class="filter-bar">
    <select name="course" class="auto-submit">
        <option value="0">Course: All my courses</option>
        <?php foreach ($my_positions as $p) { ?>
            <option value="<?php echo $p["ID"]; ?>" <?php if ($course == $p["ID"]) echo "selected"; ?>>
                Course: <?php echo e($p["course_code"]); ?>
            </option>
        <?php } ?>
    </select>
    <select name="min_cgpa" class="auto-submit">
        <option value="0">Min CGPA: Any</option>
        <?php foreach (["3.50", "3.75", "3.90"] as $c) { ?>
            <option value="<?php echo $c; ?>" <?php if ($min_cgpa == $c) echo "selected"; ?>>Min CGPA: <?php echo $c; ?></option>
        <?php } ?>
    </select>
    <select name="sort" class="auto-submit">
        <option value="cgpa" <?php if ($sort == "cgpa") echo "selected"; ?>>Sort: Highest CGPA</option>
        <option value="credits" <?php if ($sort == "credits") echo "selected"; ?>>Sort: Most Credits</option>
        <option value="date" <?php if ($sort == "date") echo "selected"; ?>>Sort: Newest</option>
    </select>
</form>

<form method="POST" class="card">
    <div class="card-head">
        <h4 class="card-title">Candidates (<?php echo count($applicants); ?>)</h4>
        <button type="submit" class="btn btn-primary btn-sm">⭐ Shortlist selected</button>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>STUDENT NAME</th>
                    <th>CGPA</th>
                    <th>CREDITS COMPLETED</th>
                    <th>STATUS</th>
                    <th>APPLIED FOR</th>
                    <th>DATE APPLIED</th>
                    <th>ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($applicants as $a) { ?>
                    <tr>
                        <td>
                            <?php if ($a["status"] == "Eligible") { ?>
                                <input type="checkbox" class="row-check" name="ids[]" value="<?php echo $a["id"]; ?>">
                            <?php } ?>
                        </td>
                        <td class="strong"><?php echo e($a["Name"]); ?></td>
                        <td><?php echo number_format($a["cgpa"], 2); ?></td>
                        <td><?php echo $a["Credits"]; ?> / <?php echo $a["min_credits"]; ?> required</td>
                        <td><span class="badge <?php echo badge_class($a["status"]); ?>"><?php echo e($a["status"]); ?></span></td>
                        <td><?php echo e($a["course_code"] . " — " . $a["course_name"]); ?></td>
                        <td><?php echo nice_date($a["applied_at"]); ?></td>
                        <td>
                            <?php if ($a["status"] == "Eligible") { ?>
                                <button type="submit" name="one" value="<?php echo $a["id"]; ?>" class="btn btn-dark btn-sm">Add to shortlist</button>
                            <?php } else { ?>
                                <a href="faculty-shortlist.php" class="btn btn-light btn-sm">In shortlist ✔</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (count($applicants) == 0) { ?>
                    <tr><td colspan="8" class="empty">No eligible candidates yet. The admin must review applications first.</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</form>

<?php include "../includes/footer.php"; ?>
