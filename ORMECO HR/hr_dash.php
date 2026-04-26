<?php 
session_start();

$conn = new mysqli("localhost", "root", "", "ormecore");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$role = $_SESSION['role'] ?? 'HR';
$username = $_SESSION['username'] ?? 'Guest';

/* ===================== COUNTS ===================== */

// Employees (from users table)
$empResult = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='Employee'");
$employees = $empResult->fetch_assoc()['total'] ?? 0;

// Applicants
$appResult = $conn->query("SELECT COUNT(*) AS total FROM applicants");
$applicants = $appResult->fetch_assoc()['total'] ?? 0;

// Pending Requests (UPDATED TABLE NAME)
$reqResult = $conn->query("SELECT COUNT(*) AS total FROM user_requests WHERE status='pending'");
$requests = $reqResult->fetch_assoc()['total'] ?? 0;

// Available Jobs
$jobResult = $conn->query("SELECT COUNT(*) AS total FROM jobs WHERE status='open'");
$jobs = $jobResult->fetch_assoc()['total'] ?? 0;

/* ===================== RECENT ACTIVITY ===================== */
$activity = $conn->query("
    SELECT date, user, action, module 
    FROM activity_logs 
    ORDER BY date DESC 
    LIMIT 5
");

/* ===================== EMPLOYEE GROWTH ===================== */
$empGrowth = $conn->query("
    SELECT MONTH(created_at) as m, COUNT(*) as total
    FROM users
    WHERE role='Employee'
    GROUP BY MONTH(created_at)
    ORDER BY m
");

$labels = [];
$data = [];

if ($empGrowth && $empGrowth->num_rows > 0) {
    while ($row = $empGrowth->fetch_assoc()) {
        $labels[] = $row['m'];
        $data[] = $row['total'];
    }
} else {
    $labels = ["Jan","Feb","Mar","Apr","May"];
    $data = [10,20,30,40,50];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>HRIS Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Segoe UI',sans-serif;background:#f4f6f9;display:flex;height:100vh;color:#2c3e50;}

/* SIDEBAR */
.sidebar{width:260px;background:#145a32;color:#fff;display:flex;flex-direction:column;}
.sidebar-header{padding:20px;font-size:20px;font-weight:bold;border-bottom:1px solid rgba(255,255,255,0.15);}
.sidebar a{padding:14px 20px;color:white;text-decoration:none;display:block;}
.sidebar a:hover{background:rgba(255,255,255,0.1);}

/* MAIN */
.main{flex:1;display:flex;flex-direction:column;}

/* HEADER */
.header{height:70px;background:white;display:flex;justify-content:space-between;align-items:center;padding:0 30px;}
.page-title{font-weight:600;color:#145a32;}
.user-badge{background:#ecf0f1;padding:6px 12px;border-radius:20px;}

/* CONTENT */
.content{padding:30px;display:flex;flex-direction:column;gap:25px;overflow:auto;}

/* STATS */
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;}
.stat{background:white;padding:20px;border-radius:16px;display:flex;justify-content:space-between;align-items:center;}
.stat h2{color:#145a32;}

/* GRID */
.grid{display:grid;grid-template-columns:2fr 1fr;gap:20px;}
.card{background:white;padding:20px;border-radius:16px;}

/* BUTTON */
.btn{background:#27ae60;color:white;padding:10px 16px;border:none;border-radius:8px;cursor:pointer;margin-right:10px;}

table{width:100%;border-collapse:collapse;}
thead{background:#145a32;color:white;}
th,td{padding:10px;text-align:left;}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
<div class="sidebar-header">HRIS</div>

<a href="hr_dash.php">🏠 Dashboard</a>
<a href="hr_info.php">👤 My Profile</a>
<a href="hr_emplist.php">👥 Users</a>
<a href="hr_eval.php">📊 Performance</a>
<a href="hr_applicants.php">📄 Recruitment</a>
<a href="hr_req.php">📩 Requests</a>
<a href="quickdash.php">📖 Archiving</a>
<a href="logout.php">🔒 Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<div class="header">
<div class="page-title">Dashboard</div>
<div class="user-badge">👤 <?= htmlspecialchars($username) ?></div>
</div>

<div class="content">

<!-- STATS -->
<div class="stats">
<div class="stat"><div><p>Employees</p><h2><?= $employees ?></h2></div>👥</div>
<div class="stat"><div><p>Applicants</p><h2><?= $applicants ?></h2></div>📄</div>
<div class="stat"><div><p>Pending Requests</p><h2><?= $requests ?></h2></div>📩</div>
<div class="stat"><div><p>Available Jobs</p><h2><?= $jobs ?></h2></div>💼</div>
</div>

<!-- CHARTS -->
<div class="grid">

<div class="card">
<h3>Employee Growth</h3>
<canvas id="chart1"></canvas>
</div>

<div class="card">
<h3>Requests Overview</h3>
<canvas id="chart2"></canvas>
</div>

</div>

<!-- QUICK ACTIONS -->
<div class="card">
<h3>Quick Actions</h3>
<button class="btn">Add User</button>
<button class="btn">Create Request</button>
<button class="btn">Post Job</button>
<button class="btn">Reports</button>
</div>

<!-- RECENT ACTIVITY -->
<div class="card">
<h3>Recent Activity</h3>

<table>
<thead>
<tr>
<th>Date</th>
<th>User</th>
<th>Action</th>
<th>Module</th>
</tr>
</thead>

<tbody>
<?php if ($activity && $activity->num_rows > 0): ?>
    <?php while($row = $activity->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['date']) ?></td>
        <td><?= htmlspecialchars($row['user']) ?></td>
        <td><?= htmlspecialchars($row['action']) ?></td>
        <td><?= htmlspecialchars($row['module']) ?></td>
    </tr>
    <?php endwhile; ?>
<?php else: ?>
<tr>
<td colspan="4">No recent activity found</td>
</tr>
<?php endif; ?>
</tbody>
</table>

</div>

</div>
</div>

<script>
new Chart(document.getElementById('chart1'), {
type:'line',
data:{
labels: <?= json_encode($labels) ?>,
datasets:[{
data: <?= json_encode($data) ?>,
borderColor:'#27ae60'
}]
}
});

new Chart(document.getElementById('chart2'), {
type:'bar',
data:{
labels:['Pending','Approved','Rejected'],
datasets:[{
data:[<?= $requests ?>, 0, 0]
}]
}
});
</script>

</body>
</html>