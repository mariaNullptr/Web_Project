<?php
require_once "../includes/functions.php";
require_role("admin");

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

$app = get_row("
    SELECT a.*, u.Name, u.Email, sp.student_id, sp.cgpa, sp.Credits,
           p.course_code, p.course_name, p.min_cgpa, p.min_credits
    FROM applications a
    JOIN user u ON u.ID = a.student_user_id
    JOIN student_profile sp ON sp.User_Id = u.ID
    JOIN positions p ON p.ID = a.position_id
    WHERE a.id = $id
");

if (!$app) {
    set_flash("Application not found.", "error");
    go("applications-queue.php");
}

$cgpa_ok = $app["cgpa"] >= $app["min_cgpa"];
$credits_ok = $app["Credits"] >= $app["min_credits"];
$is_eligible = $cgpa_ok && $credits_ok;


if (isset($_POST["review"])) {
    $new_status = $is_eligible ? "Eligible" : "Not Eligible";
    mysqli_query($conn, "UPDATE applications SET status = '$new_status' WHERE id = $id");
    set_flash("Application reviewed: " . $new_status . ".");
    go("applicant-detail.php?id=" . $id);
}


if (isset($_POST["reject"])) {
    mysqli_query($conn, "UPDATE applications SET status = 'Rejected' WHERE id = $id");
    set_flash("Application rejected.");
    go("applicant-detail.php?id=" . $id);
}


$sections = get_rows("
    SELECT ls.sec_name, ls.schedule
    FROM application_sections aps
    JOIN lab_sections ls ON ls.id = aps.lab_section_id
    WHERE aps.application_id = $id
");


$achievements = explode("\n", $app["achievement"]);

$pageTitle = "Applicant Detail Profile";
$activePage = "applications-queue.php";
include "../includes/header.php";
?>

<div class="card-head" style="margin-bottom:0;">
    <a href="applications-queue.php" class="btn btn-light">← Back to Applications Queue</a>
    <form method="POST" class="btn-row">
        <?php if ($app["status"] == "Pending") { ?>
            <button type="submit" name="review" class="btn btn-primary">✔ Mark as Reviewed</button>
        <?php } ?>
        <?php if ($app["status"] != "Assigned" && $app["status"] != "Rejected") { ?>
            <button type="submit" name="reject" class="btn btn-light" data-confirm="Reject this application?">Reject</button>
        <?php } ?>
    </form>
</div>

<div class="card">
    <div class="profile-header">
        <div class="avatar avatar-lg"><?php echo e(initials($app["Name"])); ?></div>
        <div style="flex:1;">
            <h2><?php echo e(strtoupper($app["Name"])); ?></h2>
            <p><?php echo e($app["student_id"]); ?> &bull; <?php echo e($app["Email"]); ?></p>
        </div>
        <span class="badge <?php echo badge_class($app["status"]); ?>"><?php echo e($app["status"]); ?></span>
    </div>

    <div class="two-col-equal">
        <div>
            <div class="detail-block">
                <span class="label">CGPA REQUIREMENT</span>
                <div class="stat-box">
                    <span class="icon"><?php echo $cgpa_ok ? "✅" : "❌"; ?></span>
                    <div>
                        <div class="big"><?php echo number_format($app["cgpa"], 2); ?> / 4.00</div>
                        <div class="hint">Minimum required: <?php echo number_format($app["min_cgpa"], 2); ?></div>
                    </div>
                </div>
            </div>

            <div class="detail-block">
                <span class="label">COMPLETED CREDITS</span>
                <div class="stat-box">
                    <span class="icon"><?php echo $credits_ok ? "✅" : "❌"; ?></span>
                    <div>
                        <div class="big"><?php echo $app["Credits"]; ?> Credits Completed</div>
                        <div class="hint">Minimum required: <?php echo $app["min_credits"]; ?> Credits</div>
                    </div>
                </div>
            </div>

            <div class="detail-block">
                <span class="label">ELIGIBILITY STATUS</span>
                <?php if ($is_eligible) { ?>
                    <div class="eligible-box yes">ELIGIBLE FOR ROLE</div>
                <?php } else { ?>
                    <div class="eligible-box no">NOT ELIGIBLE</div>
                <?php } ?>
            </div>

            <div class="detail-block">
                <span class="label">APPLIED FOR COURSE</span>
                <p class="strong" style="margin:4px 0 0 0;font-weight:700;"><?php echo e($app["course_code"] . " — " . $app["course_name"]); ?></p>
                <span class="hint">Applied on <?php echo nice_date($app["applied_at"]); ?></span>
            </div>
        </div>

        
        <div>
            <div class="detail-block">
                <span class="label">UPLOADED CURRICULUM VITAE (CV)</span>
                <div class="file-card">
                    <div>
                        <div class="big" style="font-weight:600;">📄 <?php echo $app["cv_path"] != "" ? e(basename($app["cv_path"])) : "No CV uploaded"; ?></div>
                    </div>
                    <?php if ($app["cv_path"] != "") { ?>
                        <a href="../<?php echo e($app["cv_path"]); ?>" class="btn btn-dark btn-sm" target="_blank">Download ⬇</a>
                    <?php } ?>
                </div>
            </div>

            <div class="detail-block">
                <span class="label">PAST ACHIEVEMENTS</span>
                <ul class="bullet-list">
                    <?php foreach ($achievements as $item) { ?>
                        <?php if (trim($item) != "") { ?>
                            <li><?php echo e($item); ?></li>
                        <?php } ?>
                    <?php } ?>
                </ul>
            </div>

            <div class="detail-block">
                <span class="label">PREFERRED LAB SECTIONS</span>
                <div style="margin-top:6px;">
                    <?php foreach ($sections as $sec) { ?>
                        <span class="tag">Section <?php echo e($sec["sec_name"]); ?> — <?php echo e($sec["schedule"]); ?></span>
                    <?php } ?>
                    <?php if (count($sections) == 0) { ?>
                        <span class="hint">No preference given.</span>
                    <?php } ?>
                </div>
            </div>

            <?php if (trim($app["notes"]) != "") { ?>
                <div class="detail-block">
                    <span class="label">ADDITIONAL NOTES</span>
                    <p style="margin:4px 0 0 0;"><?php echo nl2br(e($app["notes"])); ?></p>
                </div>
            <?php } ?>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
