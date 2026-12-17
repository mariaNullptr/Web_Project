<?php

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "ta_portal_db";

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error() .
        "<br>Did you start MySQL in XAMPP and import database/ta_portal_db.sql ?");
}

mysqli_set_charset($conn, "utf8mb4");
?>
