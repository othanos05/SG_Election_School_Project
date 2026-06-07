<?php
require_once "../db_connect.php";

if(!isset($_GET['id'])){
    echo "No user selected";
    exit();
}

$id = $_GET['id'];

$query = mysqli_query($conn,"
SELECT 
u.*,
c.ApplicationID,
c.Position,
c.Party,
c.Status,
c.Remarks,
a.gpa,
e.organization,
s.skill_name

FROM candidate_applications c
JOIN users u ON c.UserID = u.UserID
LEFT JOIN academic_info a ON c.ApplicationID = a.ApplicationID
LEFT JOIN experience e ON c.ApplicationID = e.ApplicationID
LEFT JOIN skills s ON c.ApplicationID = s.ApplicationID

WHERE c.ApplicationID = '$id'
");

$user = mysqli_fetch_assoc($query);

$docsQuery = mysqli_query($conn, "
    SELECT file_path 
    FROM documents 
    WHERE ApplicationID = '$id'
");

if(!$user){
echo "No data found";
exit();
}
?>

<h2><?= htmlspecialchars($user['FullName']) ?></h2>

<?php
$photoPath = "../uploads/" . $user['Photo'];
$photo = (!empty($user['Photo']) && file_exists($photoPath))
    ? htmlspecialchars($user['Photo'])
    : 'default-avatar.svg';
?>

<img src="../uploads/<?= $photo ?>" 
alt="Profile Picture"
style="width:120px;height:120px;border-radius:50%;object-fit:cover;background:#f0f0f0;"
onerror="this.src='../uploads/default-avatar.svg'">

<p><strong>Email:</strong> <?= $user['Email'] ?? 'N/A' ?></p>
<p><strong>Section:</strong> <?= $user['Section'] ?? 'N/A' ?></p>

<hr>

<h3>Candidate Information</h3>

<p><strong>Position:</strong> <?= $user['Position'] ?? 'Not Applied' ?></p>
<p><strong>Party:</strong> <?= $user['Party'] ?? 'N/A' ?></p>
<p><strong>GPA:</strong> <?= $user['gpa'] ?? 'N/A' ?></p>
<p><strong>Experience:</strong> <?= $user['organization'] ?? 'N/A' ?></p>
<p><strong>Skills:</strong> <?= $user['skill_name'] ?? 'N/A' ?></p>

<?php if($user['Status'] === 'rejected' && !empty($user['Remarks'])): ?>
<hr>
<h3 style="color:#e74c3c;">Rejection Reason</h3>
<p style="background:#fee; padding:10px; border-left:4px solid #e74c3c; border-radius:4px;">
<?= htmlspecialchars($user['Remarks']) ?>
</p>
<?php endif; ?>

<hr>

<h3>Documents</h3>

<div style="max-height:200px; overflow-y:auto;">

<?php if(mysqli_num_rows($docsQuery) > 0): ?>

    <?php while($doc = mysqli_fetch_assoc($docsQuery)): ?>
        
        <div style="margin-bottom:8px;">
            <button onclick="viewDocument('<?= $doc['file_path'] ?>')" 
                    class="btn"
                    style="background:#3498db;color:white;padding:6px 12px;border-radius:6px;">
                📄 <?= htmlspecialchars($doc['file_path']) ?>
            </button>
        </div>

    <?php endwhile; ?>

<?php else: ?>
    <p>No documents uploaded</p>
<?php endif; ?>

</div>