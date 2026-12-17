<?php
session_start();
session_destroy();
header("Location: login-as.php");
exit;
?>
