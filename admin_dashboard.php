

<?php
session_start();
require_once "../db_connect.php"; // make sure path is correct

if (!isset($_SESSION['UserID']) || $_SESSION['Role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

/* ==================== ADD USER ==================== */
if (isset($_POST['add_user'])) {

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $section  = mysqli_real_escape_string($conn, $_POST['section']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); // secure password
    $role     = $_POST['role'];

    $check = mysqli_query($conn, "SELECT * FROM users WHERE Username='$username'");

    if (mysqli_num_rows($check) == 0) {

        $photoName = $_FILES['photo']['name'];
        $photoTmp  = $_FILES['photo']['tmp_name'];

        $uploadDir = "../uploads/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $newPhotoName = time() . "_" . basename($photoName);
        move_uploaded_file($photoTmp, $uploadDir . $newPhotoName);

        mysqli_query($conn, "
            INSERT INTO users (Username, Email, Password, FullName, Section, Role, Photo)
            VALUES ('$username','$email','$password','$fullname','$section','$role','$newPhotoName')
        ");

        $success = "User added successfully!";
    } else {
        $error = "Username already exists!";
    }
}
/* ==================== ELECTION STATUS ==================== */

$electionStatus = "not_started"; // default

$statusQuery = mysqli_query($conn, "SELECT status FROM election_settings LIMIT 1");

if($statusQuery && mysqli_num_rows($statusQuery) > 0){
    $row = mysqli_fetch_assoc($statusQuery);
    $electionStatus = $row['status'];
}


/* ==================== START ELECTION ==================== */

if(isset($_POST['start_election'])){
    mysqli_query($conn,"UPDATE election_settings SET status='started'");

    $message = "Election day has started! Please vote now on your dashboard.";
    mysqli_query($conn, "INSERT INTO notifications (UserID, Message)
        SELECT UserID, '$message' FROM users WHERE Role='user'");

    header("Location: admin_dashboard.php");
    exit();
}


/* ==================== END ELECTION ==================== */

if(isset($_POST['end_election'])){
    mysqli_query($conn,"UPDATE election_settings SET status='ended'");

    $message = "Election day has ended. Thank you for participating!";
    mysqli_query($conn, "INSERT INTO notifications (UserID, Message)
        SELECT UserID, '$message' FROM users WHERE Role='user'");

    header("Location: admin_dashboard.php");
    exit();
}

/* ==================== ANNOUNCEMENT ==================== */
if(isset($_POST['send_announcement'])){
    $announcement = trim(mysqli_real_escape_string($conn, $_POST['announcement']));

    if(empty($announcement)){
        $error = "Announcement cannot be empty.";
    } else {
        mysqli_query($conn, "INSERT INTO notifications (UserID, Message)
            SELECT UserID, '$announcement' FROM users WHERE Role='user'");

        $success = "Announcement sent to all users.";
        header("Location: admin_dashboard.php");
        exit();
    }
}

// ==================== APPROVED CANDIDATES ====================
$approvedCandidates = $conn->query("
    SELECT 
        ca.Position,
        ca.Department,
        ca.YearLevel,
        u.FullName,
        u.Photo
    FROM candidate_applications ca
    JOIN users u ON ca.UserID = u.UserID
    WHERE ca.Status = 'Approved'
    ORDER BY ca.Position ASC
");
$grouped = [];

while($row = $approvedCandidates->fetch_assoc()){

    $pos = $row['Position'];

    if($pos == "Senator"){
        $label = "Senator (" . $row['Department'] . ")";
    }
    elseif($pos == "Board Member"){
        $label = "Board Member (" . $row['Department'] . " - " . $row['YearLevel'] . ")";
    }
    else{
        $label = $pos;
    }

$grouped[$label][] = [
    'name' => $row['FullName'],
    'photo' => (!empty($row['Photo']) && file_exists("../uploads/" . $row['Photo']))
        ? $row['Photo']
        : 'default-avatar.svg'
];}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BPC SG E-election</title>
<link rel="stylesheet" href="../css/admin_dashboard.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <header>
        <button class="menu-toggle">
    ☰ Menu
</button>
</header>

<div class="dashboard-container">
<!-- Sidebar -->
<div class="sidebar">
<h2>BPC SG E-election</h2>

<ul>

<li class="active">
<a href="admin_dashboard.php">
<i class="fa fa-home"></i>
Dashboard
</a>
</li>

<li>
<a href="user_list.php">
<i class="fa fa-users"></i>
User
</a>
</li>

<li>
<a href="result.php">
<i class="fa fa-chart-bar"></i>
Result
</a>
</li>

<li>
<a href="applicant.php">
<i class="fa fa-file-alt"></i>
Application
</a>
</li>

<li>
<a href="logout.php" onclick="if(confirm('Logout?')) { localStorage.setItem('logout', Date.now()); return true; } else { return false; }">
<i class="fa fa-sign-out-alt"></i>
Logout
</a>
</li>

</ul>
</div>

<!-- Main Content -->
<div class="main">

<div class="card" id="user-management">
<h2>User Management</h2>

<!-- Messages -->
<?php if(isset($success)) { ?>
<div class="success"><?php echo $success; ?></div>
<?php } ?>

<?php if(isset($error)) { ?>
<div class="error"><?php echo $error; ?></div>
<?php } ?>

<!-- Add User Card -->
<div class="card add-user-card">
<h2>Add User</h2>


<form method="POST" action="process_bulk_users.php" enctype="multipart/form-data">
    <div class="table-wrapper">
    <table id="userTable">
        <tr>
            <th>Username</th>
            <th>Email</th>
            <th>Password</th>
            <th>Full Name</th>
            <th>Section</th>
            <th>Role</th>
            <th>Photo</th>
            <th>Action</th>
        </tr>

        <tr>
            <td data-label="Username"><input type="text" name="username[]" required></td>
<td data-label="Email"><input type="email" name="email[]" required></td>
<td data-label="Password"><input type="text" name="password[]" required></td>
<td data-label="Full Name"><input type="text" name="fullname[]" required></td>
<td data-label="Section"><input type="text" name="section[]" required></td>
<td data-label="Role">
    <select name="role[]" required>
        <option value="admin">Admin</option>
        <option value="user">User</option>
    </select>
</td>
<td data-label="Photo"><input type="file" name="photo[]"></td>
<td data-label="Action">
    <button type="button" onclick="removeRow(this)">Remove</button>
</td>
        </tr>
    </table>
</div>
    

    <br>
   <div class="bulk-actions">
    <button type="button" onclick="addRow()" class="bulk-add">
        <i class="fa fa-plus"></i>
        <span>Add Row</span>
    </button>

    <button type="submit" name="save_bulk" class="bulk-save">
        <i class="fa fa-save"></i>
        <span>Save All Users</span>
    </button>

    </div>
    
</div>
<h3 style="margin-bottom:10px;">Import Users via CSV</h3>
</form>

<form action="process_csv_users.php" method="POST" enctype="multipart/form-data" class="csv-upload-form">

    <input type="file" name="csv_file" id="csvInput" accept=".csv" required hidden>

    <div class="bulk-actions">

        <button type="button" class="bulk-add" onclick="document.getElementById('csvInput').click()">
            <i class="fa fa-file-csv"></i> Select CSV
        </button>

        <button type="submit" name="upload_csv" class="bulk-save">
            <i class="fa fa-upload"></i> Upload CSV
        </button>

    </div>

    <p id="fileName">No file selected</p>

</form>


        <!-- ELECTION CONTROL -->
<div class="card">
    <h2>Election Control</h2>

    <p>
        Status: 
        <strong style="
            color: 
            <?php 
                echo $electionStatus == 'started' ? 'green' : 
                     ($electionStatus == 'ended' ? 'red' : 'orange'); 
            ?>">
            <?php echo strtoupper(str_replace('_',' ', $electionStatus)); ?>
        </strong>
    </p>

    <form method="POST">
        <?php if ($electionStatus !== 'started'): ?>
            <button type="submit" name="start_election" class="btn" style="background:green;"
                onclick="return confirm('Are you sure you want to start the election? This will send a live announcement to all users.')">
                ▶ Start Election
            </button>
        <?php endif; ?>

        <?php if ($electionStatus === 'started'): ?>
            <button type="submit" name="end_election" class="btn" style="background:red;"
                onclick="return confirm('Are you sure you want to end the election? This will send a live announcement to all users.')">
                ■ End Election
            </button>
        <?php endif; ?>
    </form>



</div>
 
    <div class="card">
    <h2>Approved Candidates</h2>

    <?php if(!empty($grouped)): ?>

        <?php foreach($grouped as $group => $members): ?>

            <div class="position-block">
                <h3><?php echo htmlspecialchars($group); ?></h3>

                <div class="candidate-list">

                    <?php foreach($members as $member): ?>

                        <div class="candidate-item">
                            <img src="../uploads/<?php echo htmlspecialchars($member['photo']); ?>" 
                                 alt="Candidate Photo"
                                 class="candidate-img"
                                 onerror="this.src='../uploads/default-avatar.svg'">

                            <p><?php echo htmlspecialchars($member['name']); ?></p>
                        </div>

                    <?php endforeach; ?>

                </div>
            </div>

        <?php endforeach; ?>

    <?php else: ?>
        <p>No approved candidates yet.</p>
    <?php endif; ?>
</div>
<script>

document.getElementById("csvInput").addEventListener("change", function(){
    const fileName = this.files[0]?.name || "No file selected";
    document.getElementById("fileName").textContent = "Selected: " + fileName;
});

document.querySelector(".csv-upload-form").addEventListener("submit", function(e){
    const fileInput = document.getElementById("csvInput");

    if(!fileInput.files.length){
        alert("Please select a CSV file first!");
        e.preventDefault();
    }
});

function uploadExcel(input) {
    if (input.files.length > 0) {
        let formData = new FormData();
        formData.append("excel_file", input.files[0]);

        fetch("process_excel_users.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.text())
        .then(data => {
            alert("Excel uploaded successfully!");
            location.reload();
        })
        .catch(err => {
            alert("Upload failed!");
        });
    }
}



function addRow() {
    let table = document.getElementById("userTable");

    let row = table.insertRow();
    row.innerHTML = `
        <td><input type="text" name="username[]" required></td>
        <td><input type="email" name="email[]" required></td>
        <td><input type="text" name="password[]" required></td>
        <td><input type="text" name="fullname[]" required></td>
        <td><input type="text" name="section[]" required></td>
        <td>
            <select name="role[]" required>
                <option value="admin">Admin</option>
                <option value="user">User</option>
            </select>
        </td>
        <td><input type="file" name="photo[]"></td>
        <td><button type="button" onclick="removeRow(this)">Remove</button></td>
    `;
}

function removeRow(btn) {
    btn.closest("tr").remove();
}





window.addEventListener("pageshow", function () {
    setTimeout(() => {
        document.querySelector("input[name='username']").value = "";
        document.querySelector("input[name='email']").value = "";
        document.querySelector("input[name='fullname']").value = "";
        document.querySelector("input[name='section']").value = "";
        document.querySelector("input[name='password']").value = "";
    }, 100);
});

function togglePassword(){
let pass = document.getElementById("password");

if(pass.type === "password"){
pass.type = "text";
}else{
pass.type = "password";
}
}

const announcementForm = document.getElementById('announcementForm');
if (announcementForm) {
    announcementForm.addEventListener('submit', function(e) {
        if (!confirm('Are you sure you want to publish this announcement?')) {
            e.preventDefault();
        }
    });
}

const btn = document.querySelector('.menu-toggle');
const sidebar = document.querySelector('.sidebar');

btn.onclick = () => {
    sidebar.classList.toggle('active');
}

// Listen for logout event across tabs
window.addEventListener('storage', function(e) {
    if (e.key === 'logout') {
        window.location.href = '../index.php';
    }
});
</script>
</body>
</html>