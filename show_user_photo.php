<?php
include '../db_connect.php';

if (!isset($_GET['id'])) {
    exit;
}

$id = intval($_GET['id']);

$result = mysqli_query($conn, "SELECT Photo FROM users WHERE UserID=$id");
$row = mysqli_fetch_assoc($result);

if (!$row || !$row['Photo']) {
    // Send default avatar SVG
    header("Content-type: image/svg+xml");
    readfile('../uploads/default-avatar.svg');
    exit;
}

// detect image type (optional but safer)
header("Content-type: image/jpeg");

// output raw binary image from DB
echo $row['Photo'];
?>