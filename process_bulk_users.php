<?php
include '../db_connect.php';
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}
if (isset($_POST['save_bulk'])) {

    $usernames = $_POST['username'];
    $emails    = $_POST['email'];
    $passwords = $_POST['password'];
    $fullnames = $_POST['fullname'];
    $sections  = $_POST['section'];
    $roles     = $_POST['role'];

    for ($i = 0; $i < count($usernames); $i++) {

        $username = $conn->real_escape_string($usernames[$i]);
        $email    = $conn->real_escape_string($emails[$i]);
        $password = $conn->real_escape_string($passwords[$i]);
        $fullname = $conn->real_escape_string($fullnames[$i]);
        $section  = $conn->real_escape_string($sections[$i]);
        $role     = $conn->real_escape_string($roles[$i]);

        // Default values
        $isVoted = 0;
        $photoName = "";

if (isset($_FILES['photo']['name'][$i]) && $_FILES['photo']['name'][$i] != "") {

    if ($_FILES['photo']['error'][$i] === 0) {

        $originalName = $_FILES['photo']['name'][$i];
        $tmpName      = $_FILES['photo']['tmp_name'][$i];

        // get extension safely
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // allowed types (optional but safe)
        $allowed = ['jpg','jpeg','png','gif'];

        if (in_array($ext, $allowed)) {

            $photoName = time() . "_" . rand(1000,9999) . "." . $ext;

            $uploadPath = __DIR__ . '/../uploads/' . $photoName;

            if (!move_uploaded_file($tmpName, $uploadPath)) {
                $photoName = ""; // FAILED upload
            }

        } else {
            $photoName = ""; // invalid file type
        }
    }
}

        // CHECK DUPLICATE USERNAME
        $check = $conn->query("SELECT * FROM users WHERE Username='$username'");
        if ($check->num_rows > 0) {
            continue; // skip duplicate
        }

        $conn->query("INSERT INTO users 
            (Username, Email, Password, FullName, Section, Role, IsVoted, Photo)
            VALUES 
            ('$username', '$email', '$password', '$fullname', '$section', '$role', '$isVoted', '$photoName')
        ");
    }

    echo "<script>alert('Bulk users added successfully!'); window.location='admin_dashboard.php';</script>";
}
?>