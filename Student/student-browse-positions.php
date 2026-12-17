<?php
require_once "../includes/functions.php";
require_role("student");

$me = (int)$_SESSION["user_id"];
$profile = get_row("SELECT * FROM student_profile WHERE User_Id = $me");


$search = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$dept = isset($_GET["dept"]) ? $_GET["dept"] : "";
$only_eligible = isset($_GET["eligible"]) && $_GET["eligible"] == "1";

$where = "WHERE p.status = 'Published' AND p.deadline >= CURDATE()";
if ($search != "") {
    $safe = clean($search);
    $where .= " AND (p.course_code LIKE '%$safe%' OR p.course_name LIKE '%$safe%')";
}
if ($dept != "") {
    $safe_dept = clean($dept);
    $where .= " AND p.dept = '$safe_dept'";
}
if ($only_eligible) {
    $where .= " AND p.min_cgpa <= {$profile["cgpa"]} AND p.min_credits <= {$profile["Credits"]}";
}

$positions = get_rows("
    SELECT p.*, u.Name AS faculty_name,
           (SELECT COUNT(*) FROM applications a WHERE a.position_id = p.ID AND a.status = 'Assigned') AS filled,
           (SELECT COUNT(*) FROM applications a WHERE a.position_id = p.ID AND a.student_user_id = $me) AS applied
    FROM positions p
    JOIN user u ON u.ID = p.faculty_id
    $where
    ORDER BY p.deadline ASC
");

$departments = get_rows("SELECT DISTINCT dept FROM positions WHERE status = 'Published' ORDER BY dept");

$pageTitle = "Browse Open TA Positions";
$activePage = "student-browse-positions.php";
include "../includes/header.php";
?>

<form method="GET" class="filter-bar">
    <div class="search-box">
        <input type="text" name="q" placeholder="Search course code or name..." value="<?php echo e($search); ?>">
    </div>
    <select name="dept" class="auto-submit">
        <option value="">Department: All</option>
        <?php foreach ($departments as $d) { ?>
            <option <?php if ($dept == $d["dept"]) echo "selected"; ?>><?php echo e($d["dept"]); ?></option>
        <?php } ?>
    </select>
    <select name="eligible" class="auto-submit">
        <option value="0">Show: All positions</option>
        <option value="1" <?php if ($only_eligible) echo "selected"; ?>>Show: Only ones I qualify for</option>
    </select>
    <button type="submit" class="btn btn-dark">Search</button>
</form>

<div class="alert alert-info">
    Your CGPA is <strong><?php echo number_format($profile["cgpa"], 2); ?></strong> and you have
    <strong><?php echo $profile["Credits"]; ?></strong> credits.
</div>

<div class="position-grid">
    <?php foreach ($positions as $p) { ?>
        <?php
        $open = $p["slots"] - $p["filled"];
        $qualifies = $profile["cgpa"] >= $p["min_cgpa"] && $profile["Credits"] >= $p["min_credits"];
        ?>
        <div class="position-card">
            <div>
                <span class="position-dept"><?php echo e($p["dept"]); ?> &bull; <?php echo $open; ?> open</span>
                <p class="position-title"><?php echo e($p["course_code"] . " — " . $p["course_name"]); ?></p>
                <span class="hint">👤 <?php echo e($p["faculty_name"]); ?></span>
            </div>
            <p class="position-desc"><?php echo e($p["description"]); ?></p>
            <div class="position-stats">
                <div><span>Min CGPA</span><strong><?php echo number_format($p["min_cgpa"], 2); ?> <?php echo $profile["cgpa"] >= $p["min_cgpa"] ? "✅" : "❌"; ?></strong></div>
                <div><span>Min Credits</span><strong><?php echo $p["min_credits"]; ?> <?php echo $profile["Credits"] >= $p["min_credits"] ? "✅" : "❌"; ?></strong></div>
            </div>
            <div class="position-footer">
                <div>
                    <p class="label">DEADLINE</p>
                    <p class="date"><?php echo nice_date($p["deadline"]); ?></p>
                </div>
                <?php if ($p["applied"] > 0) { ?>
                    <span class="btn disabled">Applied ✔</span>
                <?php } elseif ($open <= 0) { ?>
                    <span class="btn disabled">Slots full</span>
                <?php } elseif (!$qualifies) { ?>
                    <span class="btn disabled">Not eligible</span>
                <?php } else { ?>
                    <a href="student-application-form.php?position=<?php echo $p["ID"]; ?>" class="btn btn-primary">Apply</a>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</div>

<?php if (count($positions) == 0) { ?>
    <div class="card empty">No open positions match your search.</div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
