<?php
// ---------------------------------------------------------
// Page header + sidebar for logged in pages.
// Before including this file a page must set:
//   $pageTitle  - text shown in the top bar
//   $activePage - file name of the current page (to highlight the menu)
// ---------------------------------------------------------

// Menu items for each role: file name => [icon, label]
$menus = [
    "admin" => [
        "dashboard.php"          => ["📊", "Dashboard"],
        "position-listing.php"   => ["📋", "Positions"],
        "applications-queue.php" => ["📥", "Applications"],
        "reports.php"            => ["⚠️", "Reports"],
    ],
    "faculty" => [
        "faculty-dashboard.php"           => ["📊", "Dashboard"],
        "faculty-eligible-applicants.php" => ["✅", "Eligible Applicants"],
        "faculty-shortlist.php"           => ["⭐", "Shortlist"],
        "faculty-semester-evaluation.php" => ["📝", "Evaluations"],
        "faculty-report-ta.php"           => ["⚠️", "Reports"],
    ],
    "student" => [
        "student-dashboard.php"        => ["📊", "Dashboard"],
        "student-browse-positions.php" => ["🔍", "Browse Positions"],
        "student-status-tracker.php"   => ["📄", "My Applications"],
        "student-assigned-duties.php"  => ["🗓️", "Duties"],
    ],
];

$role = $_SESSION["role"];
$menu = $menus[$role];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> - TA Portal</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="layout">

    <!-- ===== SIDEBAR ===== -->
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-logo">TA</div>
            <div>
                <div class="brand-name">TA Portal</div>
                <div class="brand-sub">UNITED INTERNATIONAL UNIVERSITY</div>
            </div>
        </div>

        <nav class="nav-links">
            <?php foreach ($menu as $file => $item) { ?>
                <a href="<?php echo $file; ?>" class="nav-item <?php if ($file == $activePage) echo 'active'; ?>">
                    <span class="nav-icon"><?php echo $item[0]; ?></span>
                    <?php echo $item[1]; ?>
                </a>
            <?php } ?>
        </nav>

        <div class="profile">
            <div class="avatar"><?php echo e(initials($_SESSION["name"])); ?></div>
            <div class="profile-text">
                <span class="profile-name"><?php echo e($_SESSION["name"]); ?></span>
                <span class="profile-email"><?php echo e($_SESSION["email"]); ?></span>
            </div>
        </div>
    </aside>

    <!-- ===== MAIN AREA ===== -->
    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button">☰</button>
            <h3><?php echo e($pageTitle); ?></h3>
            <div class="topbar-right">
                <span class="role-chip"><?php echo ucfirst($role); ?></span>
                <a href="../login/logout.php" class="btn btn-light btn-sm">Logout</a>
            </div>
        </header>

        <main class="content">
            <?php show_flash(); ?>
