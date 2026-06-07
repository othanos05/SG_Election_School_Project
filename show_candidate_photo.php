<?php
// show_candidate_photo.php
include '../db_connect.php';

if(!isset($_GET['User_ID'])){
    http_response_code(400);
    exit("No user ID specified.");
}

$user_id = intval($_GET['User_ID']);

// Fetch photo from users table
$stmt = $conn->prepare("SELECT Photo FROM users WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($photo);
$stmt->fetch();

if($photo){
    header("Content-Type: image/jpeg"); // adjust if your images are PNG
    echo $photo;
} else {
    // default image if no photo
    header("Content-Type: image/svg+xml");
    readfile("../uploads/default-avatar.svg");
}

$stmt->close();
$conn->close();