<?php
session_start();
require_once "../db_connect.php";

/* ================= RESULTS STATUS ================= */

$statusQuery = mysqli_query($conn,"SELECT * FROM election_settings LIMIT 1");
$statusRow = mysqli_fetch_assoc($statusQuery);

$resultsPublished = $statusRow['results_published'] ?? 0;


/* ================= PUBLISH RESULTS ================= */

if(isset($_POST['publish_results'])){
    mysqli_query($conn,"UPDATE election_settings SET results_published = 1");

    $message = "Election results have been published. Check your dashboard for the latest outcome.";
    mysqli_query($conn,"INSERT INTO notifications (UserID, Message)
        SELECT UserID, '$message' FROM users WHERE Role='user'");

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}


/* ================= HIDE RESULTS ================= */

if(isset($_POST['hide_results'])){
    mysqli_query($conn,"UPDATE election_settings SET results_published = 0");
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}
/* ================= GET RESULTS ================= */

$resultQuery = mysqli_query($conn,"
SELECT 
c.Position,
u.FullName,
COUNT(v.VoteID) as votes

FROM candidate_applications c
JOIN users u ON c.UserID = u.UserID
LEFT JOIN votes v 
ON c.ApplicationID = v.CandidateID 
AND v.CandidateID IS NOT NULL

WHERE c.Status = 'approved'

GROUP BY c.ApplicationID

UNION

SELECT 
v.Position,
'Abstain' as FullName,
COUNT(v.VoteID) as votes

FROM votes v
WHERE v.CandidateID IS NULL
GROUP BY v.Position

ORDER BY Position, votes DESC
");

$chart_data = [];

while($row = mysqli_fetch_assoc($resultQuery)){
    $chart_data[] = $row;
}

$chart_json = json_encode($chart_data);

/* ================= LIVE CHART ================= */

if(isset($_GET['live_chart'])){
$resultQuery = mysqli_query($conn,"
SELECT 
c.Position,
u.FullName,
COUNT(v.VoteID) as votes

FROM candidate_applications c
JOIN users u ON c.UserID = u.UserID
LEFT JOIN votes v 
ON c.ApplicationID = v.CandidateID 
AND v.CandidateID IS NOT NULL

WHERE c.Status = 'approved'

GROUP BY c.ApplicationID

UNION

SELECT 
v.Position,
'Abstain' as FullName,
COUNT(v.VoteID) as votes

FROM votes v
WHERE v.CandidateID IS NULL
GROUP BY v.Position

ORDER BY Position
");

$data = [];

while($row = mysqli_fetch_assoc($resultQuery)){
    $data[] = $row;
}

echo json_encode($data);
exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
<link rel="stylesheet" href="../css/result.css?v=<?php echo time(); ?>">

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

<li>
<a href="user_list.php">
<i class="fa fa-users"></i>
User
</a>
</li>

<li class="active">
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

<!-- RESULTS CONTROL -->
<div class="results-status-card">
    <div class="results-status-header">
        <h3>Results Status</h3>

        <span class="results-badge <?= $resultsPublished ? 'published' : 'hidden' ?>">
            <?= $resultsPublished ? 'PUBLISHED' : 'HIDDEN' ?>
        </span>
    </div>

    <form method="POST" class="results-actions">
    <?php if (!$resultsPublished): ?>
        <button type="submit" name="publish_results" class="btn btn-publish"
            onclick="return confirm('Are you sure you want to publish the results? This will send a live announcement to all users.')">
            <i class="fa-solid fa-bullhorn"></i> Publish Results
        </button>
    <?php else: ?>
        <button type="submit" name="hide_results" class="btn btn-hide"
            onclick="return confirm('Are you sure you want to hide the results? This will update the user dashboard accordingly.')">
            <i class="fa-solid fa-lock"></i> Hide Results
        </button>
    <?php endif; ?>
</form>
</div>


<!-- LIVE VOTE GRAPH -->
<div class="card">
    <h2>Live Vote Count</h2>

    <div style="margin-bottom:10px;">
    <button class="btn" onclick="setView('graph')" id="btnGraph">
        <i class="fa-solid fa-chart-column"></i> Graph
    </button>
    <button class="btn" onclick="setView('count')" id="btnCount">
        <i class="fa-solid fa-hashtag"></i> Count
    </button>
</div>

    <canvas id="voteChart"></canvas>
    <div id="voteCountView" style="display:none;"></div>

</div>

</div> <!-- main-content -->

</div> <!-- dashboard-container -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>

let currentView = 'graph';
let chartData = <?php echo $chart_json; ?>;

// ==============================
// TOGGLE VIEW
// ==============================
function setView(view) {
    currentView = view;

    if (view === 'graph') {
        document.getElementById('voteChart').style.display = 'block';
        document.getElementById('voteCountView').style.display = 'none';
    } else {
        document.getElementById('voteChart').style.display = 'none';
        document.getElementById('voteCountView').style.display = 'block';
        renderCountView(chartData);
    }
}

// ==============================
// RENDER COUNT VIEW
// ==============================
function renderCountView(data) {

    let grouped = {};

    // Group by Position
    data.forEach(d => {
        if (!grouped[d.Position]) {
            grouped[d.Position] = [];
        }
        grouped[d.Position].push(d);
    });

    let html = "";

    // Loop positions
    Object.keys(grouped).forEach(position => {

        html += `
            <h3 style="margin-top:20px;">${position}</h3>

            <table style="width:100%; margin-top:10px;">
                <tr>
                    <th>Candidate</th>
                    <th>Votes</th>
                </tr>
        `;

        let total = 0;

        grouped[position].forEach((d, index) => {

            total += parseInt(d.votes);

            html += `
                <tr class="${index === 0 ? 'winner-row' : ''}">
                    <td>${index === 0 ? '🏆 ' : ''}${d.FullName}</td>
                    <td><strong>${d.votes}</strong></td>
                </tr>
            `;
        });

        // Total row
        html += `
                <tr>
                    <td><strong>Total Voters</strong></td>
                    <td><strong>${total}</strong></td>
                </tr>
            </table>
        `;
    });

    document.getElementById('voteCountView').innerHTML = html;
}

// ==============================
// CHART SETUP
// ==============================
const labels = chartData.map(d => d.Position + " - " + d.FullName);
const votes = chartData.map(d => d.votes);
const colors = chartData.map((d, i) => `hsl(${(i * 60) % 360}, 70%, 60%)`);

const ctx = document.getElementById('voteChart').getContext('2d');

const voteChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Votes',
            data: votes,
            backgroundColor: colors,
            borderColor: colors.map(c => c.replace('60%', '40%')),
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                precision: 0
            }
        }
    }
});

// ==============================
// LIVE UPDATE (every 3 seconds)
// ==============================
setInterval(() => {
    fetch('<?php echo $_SERVER['PHP_SELF']; ?>?live_chart=1')
        .then(res => res.json())
        .then(data => {

            chartData = data;

            if (currentView === 'graph') {
                voteChart.data.labels = data.map(d => d.Position + ' - ' + d.FullName);
                voteChart.data.datasets[0].data = data.map(d => d.votes);
                voteChart.update();
            } else {
                renderCountView(data);
            }
        });
}, 3000);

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