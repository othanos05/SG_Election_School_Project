<?php
session_start();
require_once "../db_connect.php";

// Ensure Remarks column exists
$checkField = mysqli_query($conn, "SHOW COLUMNS FROM candidate_applications LIKE 'Remarks'");
if(!$checkField || mysqli_num_rows($checkField) == 0){
    mysqli_query($conn, "ALTER TABLE candidate_applications ADD COLUMN Remarks TEXT DEFAULT NULL");
}

require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/* ================= APPROVE ================= */

if(isset($_GET['approve_id'])){
$id = $_GET['approve_id'];

mysqli_query($conn,"UPDATE candidate_applications 
SET Status='approved' 
WHERE ApplicationID='$id'");

/* GET USER INFO */
$query = mysqli_query($conn,"
SELECT u.UserID, u.Email, u.FullName, c.Position 
FROM candidate_applications c
JOIN users u ON u.UserID = c.UserID
WHERE c.ApplicationID='$id'
");

$user = mysqli_fetch_assoc($query);

$message = "Congratulations! Your application for ".$user['Position']." has been approved.";

/* INSERT NOTIFICATION */
mysqli_query($conn,"
INSERT INTO notifications (UserID, Message)
VALUES ('".$user['UserID']."','$message')
");

/* SEND EMAIL */
$mail = new PHPMailer(true);

try{

$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'jonathan23rapiza@gmail.com';
$mail->Password = 'vipsyielphwlymnf';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;

$mail->setFrom('Jonathan23rapiza@gmail.com','Election System');
$mail->addAddress($user['Email'],$user['FullName']);

$mail->isHTML(true);
$mail->Subject = 'Application Approved';
$mail->Body = $message;

$mail->send();

}catch(Exception $e){
}

header("Location: ".$_SERVER['PHP_SELF']);
exit();
}


/* ================= REJECT ================= */

if(isset($_POST['reject_id']) && isset($_POST['remarks'])){
$id = mysqli_real_escape_string($conn, $_POST['reject_id']);
$remarks = mysqli_real_escape_string($conn, $_POST['remarks']);

mysqli_query($conn,"UPDATE candidate_applications 
SET Status='rejected', Remarks='$remarks' 
WHERE ApplicationID='$id'");

/* GET USER INFO */
$query = mysqli_query($conn,"
SELECT u.UserID, u.Email, u.FullName, c.Position 
FROM candidate_applications c
JOIN users u ON u.UserID = c.UserID
WHERE c.ApplicationID='$id'
");

$user = mysqli_fetch_assoc($query);

$message = "Your application for ".$user['Position']." has been rejected.\n\nReason: ".$remarks;

/* INSERT NOTIFICATION */
mysqli_query($conn,"
INSERT INTO notifications (UserID, Message)
VALUES ('".$user['UserID']."','$message')
");

/* SEND EMAIL */
$mail = new PHPMailer(true);

try{

$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'jonathan23rapiza@gmail.com';
$mail->Password = 'vipsyielphwlymnf';
$mail->SMTPSecure = 'tls';
$mail->Port = 587;

$mail->setFrom('jonathan23rapiza@gmail.com','Election System');
$mail->addAddress($user['Email'],$user['FullName']);

$mail->isHTML(true);
$mail->Subject = 'Application Status';
$mail->Body = "<p>Your application for <strong>".$user['Position']."</strong> has been rejected.</p>
<p><strong>Reason:</strong> ".$remarks."</p>";

$mail->send();

}catch(Exception $e){
}

header("Location: ".$_SERVER['PHP_SELF']);
exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="../css/applicant.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
</head>
<body>

<header>
    <button class="menu-toggle">☰ Menu</button>
</header>

<div class="dashboard-container">

<!-- Sidebar -->
<div class="sidebar">
<h2>BPC SG E-election</h2>

<ul>

<li>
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

<li class="active">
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

<!-- ADMIN TASKS -->
        <div class="card" id="admin-tasks">
            <h2>Administrative Tasks</h2>
            <p>Review candidate applications and approve/reject them.</p>

            <table>
                <tr>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Position</th>
                    <th>Party</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php
                $candidates = mysqli_query($conn, "
                    SELECT 
                        c.ApplicationID,
                        c.Position,
                        c.Party,
                        c.Status,
                        u.FullName,
                        u.Photo,
                        c.UserID
                    FROM candidate_applications c
                    JOIN users u ON u.UserID = c.UserID
                    ORDER BY c.Position ASC
");
            

                if (mysqli_num_rows($candidates) > 0):
                    while ($row = mysqli_fetch_assoc($candidates)):
                        $status = $row['Status'] ?: 'pending';
                ?>

                <tr>
                    <td class="photo-cell">
                        <?php
                        $photoPath = "../uploads/" . $row['Photo'];

                        $photo = (!empty($row['Photo']) && file_exists($photoPath))
                            ? $row['Photo']
                            : 'default-avatar.svg';
                        ?>

                        <img src="../uploads/<?= htmlspecialchars($photo) ?>" 
                             alt="Profile Picture"
                             class="candidate-photo"
                             onerror="this.src='../uploads/default-avatar.svg'">

                    <td><?= htmlspecialchars($row['FullName']) ?></td>
                    <td><?= htmlspecialchars($row['Position']) ?></td>
                    <td><?= htmlspecialchars($row['Party']) ?></td>

                    <td class="status-cell">
<span class="status <?= strtolower($status) ?>">
<?= ucfirst($status) ?>
</span>
</td>

                    <td class="action-cell">
                        <button class="btn viewProfileBtn"
                                data-id="<?= $row['ApplicationID'] ?>"
                                style="background:#3498db;">
                            View Profile
                        </button><br><br>

                        <?php if ($status === 'pending'): ?>
                            <a class="btn btn-approve" 
href="?approve_id=<?= $row['ApplicationID'] ?>" 
onclick="return confirm('Approve this candidate?')">
✔
</a>

                            <button class="btn btn-reject"
   onclick="openRejectModal(<?= $row['ApplicationID'] ?>)">
   ✖
</button>
                        <?php elseif ($status === 'approved'): ?>
                            <span class="status-approved">Approved</span>
                        <?php else: ?>
                            <span class="status-rejected">Rejected</span>
                        <?php endif; ?>
                    </td>
                </tr>

                <?php
                    endwhile;
                else:
                    echo "<tr><td colspan='6'>No candidate applications.</td></tr>";
                endif;
                ?>
            </table>
        </div>
</div>

<script>

function openRejectModal(appID) {
  document.getElementById("rejectAppID").value = appID;
  document.getElementById("remarks").value = "";
  document.getElementById("rejectModal").style.display = "block";
}

function closeRejectModal() {
  document.getElementById("rejectModal").style.display = "none";
  document.getElementById("remarks").value = "";
}

document.getElementById("rejectForm").addEventListener("submit", function(e) {
  e.preventDefault();
  
  const remarks = document.getElementById("remarks").value.trim();
  if (remarks === "") {
    alert("Please provide a reason for rejection");
    return;
  }
  
  if (confirm("Are you sure you want to reject this application?")) {
    this.submit();
  }
});

document.addEventListener("click", function(e){

let btn = e.target.closest(".viewProfileBtn");

if(btn){

let id = btn.getAttribute("data-id");

fetch("get_profile.php?id=" + id)
.then(res => res.text())
.then(data => {

document.getElementById("profileContent").innerHTML = data;
document.getElementById("profileModal").style.display = "block";

});

}

});

function closeModal(){
document.getElementById("profileModal").style.display = "none";
}

// Close modals when clicking outside
window.onclick = function(event) {
  const rejectModal = document.getElementById("rejectModal");
  const profileModal = document.getElementById("profileModal");
  
  if (event.target == rejectModal) {
    rejectModal.style.display = "none";
  }
  if (event.target == profileModal) {
    profileModal.style.display = "none";
  }
}

</script>
<!-- Rejection Modal -->
<div id="rejectModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:1000;">
  <div style="background:#fff; width:80%; max-width:500px; margin:100px auto; padding:30px; border-radius:10px; position:relative;">
    
    <span onclick="closeRejectModal()" style="position:absolute; top:10px; right:15px; cursor:pointer; font-size:24px; font-weight:bold;">&times;</span>
    
    <h3 style="margin-top:0;">Reject Application</h3>
    <p>Are you sure you want to reject this application?</p>
    
    <form id="rejectForm" method="POST">
      <input type="hidden" id="rejectAppID" name="reject_id" value="">
      
      <label for="remarks" style="display:block; margin:15px 0 8px; font-weight:bold;">Reason for Rejection:</label>
      <textarea id="remarks" name="remarks" style="width:100%; height:120px; padding:10px; border:1px solid #ddd; border-radius:5px; font-family:Arial; resize:vertical;" placeholder="Please provide details on why this application is being rejected (e.g., documents not meeting requirements, missing qualifications, etc.)" required></textarea>
      
      <div style="margin-top:20px; text-align:right;">
        <button type="button" onclick="closeRejectModal()" style="background:#95a5a6; color:white; padding:10px 20px; border:none; border-radius:5px; cursor:pointer; margin-right:10px;">No, Cancel</button>
        <button type="submit" style="background:#e74c3c; color:white; padding:10px 20px; border:none; border-radius:5px; cursor:pointer;">Yes, Reject</button>
      </div>
    </form>
  </div>
</div>

<div id="profileModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:999;">
  <div style="background:#fff; width:80%; max-width:700px; margin:50px auto; padding:20px; border-radius:10px; position:relative;">
    
    <span onclick="closeModal()" style="position:absolute; top:10px; right:15px; cursor:pointer; font-size:20px;">&times;</span>
    
    <div id="profileContent">
        Loading...
    </div>

  </div>
</div>


<!-- ADD STEP 2 HERE -->
<div id="docModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:1000;">

<div style="background:white; width:90%; height:90%; margin:20px auto; padding:10px; border-radius:10px; position:relative;">

<button onclick="closeDocument()" 
style="position:absolute; right:15px; top:10px; background:red; color:white; border:none; padding:5px 10px; cursor:pointer;">
Exit
</button>

<iframe id="docFrame" style="width:100%; height:95%; border:none;"></iframe>

</div>

</div>
</div>
<script>

function viewDocument(file){
document.getElementById("docFrame").src = "../uploads/documents/" + file;
document.getElementById("docModal").style.display = "block";
}

function closeDocument(){
document.getElementById("docModal").style.display = "none";
document.getElementById("docFrame").src = "";
}

const btn = document.querySelector('.menu-toggle');
const sidebar = document.querySelector('.sidebar');

btn.onclick = () => {
    sidebar.classList.toggle('active');
};

// Listen for logout event across tabs
window.addEventListener('storage', function(e) {
    if (e.key === 'logout') {
        window.location.href = '../index.php';
    }
});
</script>
</body>
</html>