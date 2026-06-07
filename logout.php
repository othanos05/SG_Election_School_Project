<?php
session_start();

// destroy all session data
session_unset();
session_destroy();
header("Location: ../index.php");
exit();
?>