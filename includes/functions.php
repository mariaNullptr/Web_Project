<?php
// ---------------------------------------------------------
// Common functions used by every page.
// Every page includes this file first.
// ---------------------------------------------------------
session_start();
require_once __DIR__ . "/../config/db.php";

// Escape text before printing it in HTML (stops XSS attacks)
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

// Make text safe to put inside an SQL query
function clean($text)
{
    global $conn;
    return mysqli_real_escape_string($conn, trim((string)$text));
}

// Only allow logged in users with the correct role
function require_role($role)
{
    if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != $role) {
        header("Location: ../login/login-as.php");
        exit;
    }
}

// Dashboard page of each role
function dashboard_url($role)
{
    if ($role == "admin") {
        return "../Admin/dashboard.php";
    }
    if ($role == "faculty") {
        return "../Faculty/faculty-dashboard.php";
    }
    return "../Student/student-dashboard.php";
}

// Run a SELECT query and return all rows as an array
function get_rows($sql)
{
    global $conn;
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

// Run a SELECT query and return only the first row (or null)
function get_row($sql)
{
    $rows = get_rows($sql);
    if (count($rows) > 0) {
        return $rows[0];
    }
    return null;
}

// Run a COUNT(*) query and return the number
function get_count($sql)
{
    $row = get_row($sql);
    if ($row) {
        return (int)array_values($row)[0];
    }
    return 0;
}

// Pick a badge colour for a status
function badge_class($status)
{
    if ($status == "Published" || $status == "Eligible" || $status == "Assigned" || $status == "Active") {
        return "badge-green";
    }
    if ($status == "Shortlisted") {
        return "badge-blue";
    }
    if ($status == "Pending" || $status == "Medium") {
        return "badge-yellow";
    }
    if ($status == "Closed" || $status == "Not Eligible" || $status == "Rejected" || $status == "High") {
        return "badge-red";
    }
    return "badge-gray";
}

// 2026-08-12 -> Aug 12, 2026
function nice_date($date)
{
    return date("M d, Y", strtotime($date));
}

// 13:00:00 -> 1:00 PM
function nice_time($time)
{
    return date("g:i A", strtotime($time));
}

// "Saika Satter" -> "SS"
function initials($name)
{
    $name = str_replace(["Dr.", "Prof."], "", $name);
    $parts = explode(" ", trim($name));
    $letters = "";
    foreach ($parts as $part) {
        if ($part != "" && strlen($letters) < 2) {
            $letters .= strtoupper($part[0]);
        }
    }
    return $letters;
}

// Save a message to show on the next page
function set_flash($message, $type = "success")
{
    $_SESSION["flash"] = ["message" => $message, "type" => $type];
}

// Show (and then delete) the saved message
function show_flash()
{
    if (isset($_SESSION["flash"])) {
        $flash = $_SESSION["flash"];
        echo '<div class="alert alert-' . e($flash["type"]) . '">' . e($flash["message"]) . '</div>';
        unset($_SESSION["flash"]);
    }
}

// Go to another page and stop this one
function go($url)
{
    header("Location: " . $url);
    exit;
}

// Upload a file into uploads/<folder>/ and return its path (or "" on failure)
function upload_file($input_name, $folder, $allowed_ext, $max_mb)
{
    if (!isset($_FILES[$input_name]) || $_FILES[$input_name]["error"] != 0) {
        return "";
    }
    $file = $_FILES[$input_name];
    $ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_ext)) {
        return "";
    }
    if ($file["size"] > $max_mb * 1024 * 1024) {
        return "";
    }

    // new unique file name, e.g. 1727960000_4.pdf
    $new_name = time() . "_" . $_SESSION["user_id"] . "." . $ext;
    $target = __DIR__ . "/../uploads/" . $folder . "/" . $new_name;

    if (move_uploaded_file($file["tmp_name"], $target)) {
        return "uploads/" . $folder . "/" . $new_name;
    }
    return "";
}
?>
