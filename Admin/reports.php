<?php
require_once "../includes/functions.php";
require_role("admin");


$reports = get_rows("
    SELECT r.*, f.Name AS faculty_name, s.Name AS ta_name, p.course_code, p.course_name
    FROM report r
    JOIN user f ON f.ID = r.faculty_id
    JOIN assignments asg ON asg.id = r.assignment_id
    JOIN applications a ON a.id = asg.app_id
    JOIN user s ON s.ID = a.student_user_id
    JOIN positions p ON p.ID = a.position_id
    ORDER BY r.reported_at DESC
");

$pageTitle = "TA Issue Reports";
$activePage = "reports.php";
include "../includes/header.php";
?>

<div class="page-intro">
    <h2>Issue Reports</h2>
    <p>Problems reported by faculty about their teaching assistants.</p>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>DATE</th>
                    <th>TA NAME</th>
                    <th>COURSE</th>
                    <th>REPORTED BY</th>
                    <th>ISSUE</th>
                    <th>SEVERITY</th>
                    <th>DESCRIPTION</th>
                    <th>EVIDENCE</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $r) { ?>
                    <tr>
                        <td><?php echo nice_date($r["reported_at"]); ?></td>
                        <td class="strong"><?php echo e($r["ta_name"]); ?></td>
                        <td><?php echo e($r["course_code"]); ?></td>
                        <td><?php echo e($r["faculty_name"]); ?></td>
                        <td><?php echo e($r["issue_type"]); ?></td>
                        <td><span class="badge <?php echo badge_class($r["severity"]); ?>"><?php echo e($r["severity"]); ?></span></td>
                        <td style="max-width:300px;"><?php echo e($r["description"]); ?></td>
                        <td>
                            <?php if ($r["evidence_path"] != "") { ?>
                                <a href="../<?php echo e($r["evidence_path"]); ?>" target="_blank" class="btn btn-light btn-sm">View file</a>
                            <?php } else { ?>
                                <span class="hint">None</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (count($reports) == 0) { ?>
                    <tr><td colspan="8" class="empty">No reports filed. 🎉</td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
