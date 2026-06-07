<?php
include __DIR__ . '/../db_connect.php';

if (isset($_POST['upload_csv'])) {

    if ($_FILES['csv_file']['error'] == 0) {

        $file = fopen($_FILES['csv_file']['tmp_name'], "r");

        // skip header
        fgetcsv($file);

        while (($row = fgetcsv($file, 1000, ",")) !== FALSE) {

            $username = $conn->real_escape_string($row[0]);
            $email    = $conn->real_escape_string($row[1]);
            $password = $conn->real_escape_string($row[2]);
            $fullname = $conn->real_escape_string($row[3]);
            $section  = $conn->real_escape_string($row[4]);
            $role     = $conn->real_escape_string($row[5]);

            $isVoted = 0;
            $photo = ""; // CSV has no image

            // check duplicate
            $check = $conn->query("SELECT * FROM users WHERE Username='$username'");
            if ($check->num_rows > 0) {
                continue;
            }

            $conn->query("INSERT INTO users 
                (Username, Email, Password, FullName, Section, Role, IsVoted, Photo)
                VALUES 
                ('$username','$email','$password','$fullname','$section','$role','$isVoted','$photo')
            ");
        }

        fclose($file);

        echo "<script>alert('CSV Users Imported Successfully'); window.location='admin_dashboard.php';</script>";
    }
}
?>