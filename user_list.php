<?php
session_start();
require_once "../db_connect.php";



/* ==================== USERS ==================== */
$filter_role = $_GET['Role'] ?? '';
$sort_by = $_GET['sort'] ?? 'UserID_desc';

$order_sql = match($sort_by) {
    'UserID_asc' => "ORDER BY UserID ASC",
    'UserID_desc' => "ORDER BY UserID DESC",
    'Username_asc' => "ORDER BY Username ASC",
    'Username_desc' => "ORDER BY Username DESC",
    default => "ORDER BY UserID DESC"
};

$where_sql = ($filter_role === 'admin' || $filter_role === 'user')
    ? "WHERE Role='$filter_role'"
    : "";

$users = mysqli_query($conn, "SELECT * FROM users $where_sql $order_sql");

/* ==================== DELETE USER ==================== */
if (isset($_GET['delete_user'])) {
    $id = intval($_GET['delete_user']);

    $apps = mysqli_query($conn, "SELECT ApplicationID FROM candidate_applications WHERE UserID=$id");

    while ($app = mysqli_fetch_assoc($apps)) {
        $appId = $app['ApplicationID'];

        mysqli_query($conn, "DELETE FROM academic_info WHERE ApplicationID=$appId");
        mysqli_query($conn, "DELETE FROM experience WHERE ApplicationID=$appId");
        mysqli_query($conn, "DELETE FROM skills WHERE ApplicationID=$appId");
        mysqli_query($conn, "DELETE FROM documents WHERE ApplicationID=$appId");
        mysqli_query($conn, "DELETE FROM votes WHERE CandidateID=$appId");
    }

    mysqli_query($conn, "DELETE FROM candidate_applications WHERE UserID=$id");
    mysqli_query($conn, "DELETE FROM notifications WHERE UserID=$id");

    $q = mysqli_query($conn, "SELECT Photo FROM users WHERE UserID=$id");
    $user = mysqli_fetch_assoc($q);

    if ($user && !empty($user['Photo'])) {
        $file = "../uploads/" . $user['Photo'];
        if (file_exists($file)) unlink($file);
    }

    mysqli_query($conn, "DELETE FROM users WHERE UserID=$id");

    header("Location: dashboard.php#user-management");header("Location: user_list.php");
    exit();
}

/* ==================== BULK DELETE USERS ==================== */
if (isset($_POST['delete_all_users'])) {
    $q = mysqli_query($conn, "SELECT Photo FROM users");

    while ($row = mysqli_fetch_assoc($q)) {
        $filePath = "../uploads/" . $row['Photo'];
        if (!empty($row['Photo']) && file_exists($filePath)) {
            unlink($filePath);
        }
    }

    mysqli_query($conn, "DELETE FROM users");
    header("Location: dashboard.php#user-management");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User List</title>
<link rel="stylesheet" href="../css/user_list.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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

<li class="active">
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


<!-- MAIN CONTENT -->
<div class="main-content">

<div class="card">

<h2>Student List</h2>

<form method="GET" class="filter-sort-form">

<label>Filter by Role:</label>
<select name="Role">
<option value="">All</option>
<option value="admin" <?= $filter_role == 'admin' ? 'selected' : '' ?>>Admin</option>
<option value="user" <?= $filter_role == 'user' ? 'selected' : '' ?>>User</option>
</select>

<label>Sort by:</label>
<select name="sort">
<option value="UserID_desc" <?= $sort_by == 'UserID_desc' ? 'selected' : '' ?>>ID Desc</option>
<option value="UserID_asc" <?= $sort_by == 'UserID_asc' ? 'selected' : '' ?>>ID Asc</option>
<option value="Username_asc" <?= $sort_by == 'Username_asc' ? 'selected' : '' ?>>A → Z</option>
<option value="Username_desc" <?= $sort_by == 'Username_desc' ? 'selected' : '' ?>>Z → A</option>
</select>

<button type="submit" class="btn">Apply</button>

</form>


<table>

<tr>
<th>ID</th>
<th>Photo</th>
<th>Full Name</th>
<th>Section</th>
<th>Role</th>
<th>Action</th>
</tr>

<?php if (mysqli_num_rows($users) > 0): ?>
<?php while ($row = mysqli_fetch_assoc($users)): ?>

<tr>

<td><?= $row['UserID'] ?></td>

<td>
<?php
$photoPath = "../uploads/" . $row['Photo'];
$photo = (!empty($row['Photo']) && file_exists($photoPath))
    ? htmlspecialchars($row['Photo'])
    : 'default-avatar.svg';
?>
<img src="../uploads/<?= $photo ?>" 
alt="Profile Picture"
width="45" height="45"
style="border-radius:50%; object-fit:cover; background:#f0f0f0;"
onerror="this.src='../uploads/default-avatar.svg'">
</td>

<td><?= htmlspecialchars($row['FullName']) ?></td>
<td><?= htmlspecialchars($row['Section']) ?></td>
<td><?= ucfirst($row['Role']) ?></td>

<td>
<a href="?delete_user=<?= $row['UserID'] ?>" 
onclick="return confirm('Delete this user permanently?')"
class="btn btn-reject">
Delete
</a>
</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="6">No users registered yet.</td>
</tr>

<?php endif; ?>

</table>

</div>

</div>

</div>
<script>
document.querySelectorAll('.viewProfileBtn').forEach(btn => {
    btn.addEventListener('click', function(){
        let id = this.getAttribute('data-id');

        fetch('get_profile.php?id=' + id)
        .then(res => res.text())
        .then(data => {
            document.getElementById('profileContent').innerHTML = data;
            document.getElementById('profileModal').style.display = 'block';
        });
    });
});

function closeModal(){
    document.getElementById('profileModal').style.display = 'none';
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


<div id="profileModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:999;">
  <div style="background:#fff; width:80%; max-width:700px; margin:50px auto; padding:20px; border-radius:10px; position:relative;">
    
    <span onclick="closeModal()" style="position:absolute; top:10px; right:15px; cursor:pointer; font-size:20px;">&times;</span>
    
    <div id="profileContent">
        Loading...
    </div>

  </div>
</div>
</body>
</html>