<?php 
session_start();

$role = $_SESSION['role'] ?? 'Employee';
$username = $_SESSION['username'] ?? 'Employee User';
$user_id = $_SESSION['user_id'] ?? null;

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// ================= DB CONNECTION =================
$pdo = new PDO("mysql:host=localhost;dbname=ormecore;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ================= REQUEST COUNTS =================
$stmt = $pdo->prepare("SELECT COUNT(*) FROM employee_requests WHERE user_id = ?");
$stmt->execute([$user_id]);
$totalRequests = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM employee_requests WHERE user_id = ? AND status = 'Pending'");
$stmt->execute([$user_id]);
$pendingApprovals = $stmt->fetchColumn();

// ================= EVALUATION DATA (FOR CHART) =================
$stmt = $pdo->prepare("
    SELECT eval_date, score 
    FROM employee_evaluations 
    WHERE user_id = ? 
    ORDER BY eval_date ASC
");
$stmt->execute([$user_id]);
$evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ================= ACTIVITY LOG =================
$stmt = $pdo->prepare("
    SELECT created_at, action, status 
    FROM employee_activity 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ================= DEFAULTS =================
$totalTickets = 2; // keep static unless you have ticket table
$attendance = 96;  // replace later if you have attendance module
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Employee Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* (KEEP YOUR ORIGINAL CSS — NO CHANGES) */
*{margin:0;padding:0;box-sizing:border-box;}

body{
font-family:'Segoe UI',sans-serif;
background:#f4f6f9;
display:flex;
height:100vh;
color:#2c3e50;
}

.sidebar{width:260px;background:#145a32;color:#fff;display:flex;flex-direction:column;}
.sidebar-header{padding:20px;font-size:20px;font-weight:bold;}

.sidebar a{display:flex;gap:14px;padding:14px 20px;color:white;text-decoration:none;}

.main{flex:1;display:flex;flex-direction:column;}

.header{height:70px;background:white;display:flex;justify-content:space-between;align-items:center;padding:0 30px;}

.content{padding:30px;display:flex;flex-direction:column;gap:25px;overflow:auto;}

.card{background:white;border-radius:16px;padding:20px;box-shadow:0 5px 15px rgba(0,0,0,0.05);}

.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;}

.stat{padding:20px;border-radius:16px;background:white;box-shadow:0 5px 15px rgba(0,0,0,0.05);}

.btn{background:#27ae60;border:none;color:white;padding:10px 16px;border-radius:8px;}

.logout-btn{background:#e74c3c;border:none;color:white;padding:6px 12px;border-radius:8px;}
</style>
</head>

<body>

<div class="sidebar">
<div class="sidebar-header">HRIS</div>

<a href="emp_dash.php">🏠 Dashboard</a>
<a href="emp_info.php">👤 Profile</a>
<a href="emp_eval.php">📊 Performance</a>
<a href="emp_req.php">📩 Requests</a>
<a href="logout.php">🔒 Logout</a>

<?php if($role === 'HR' || $role === 'GM'): ?>
<a href="employees.php">👥 Employees</a>
<?php endif; ?>

</div>

<div class="main">

<div class="header">
<div><strong>Employee Dashboard</strong></div>
<div><?= htmlspecialchars($username) ?></div>
</div>

<div class="content">

<!-- STATS -->
<div class="stats">

<div class="stat">
<p>My Requests</p>
<h2><?= $totalRequests ?></h2>
</div>

<div class="stat">
<p>Pending Approvals</p>
<h2><?= $pendingApprovals ?></h2>
</div>

<div class="stat">
<p>Tickets</p>
<h2><?= $totalTickets ?></h2>
</div>

<div class="stat">
<p>Attendance</p>
<h2><?= $attendance ?>%</h2>
</div>

</div>

<!-- CHART (NOW REAL PERFORMANCE) -->
<div class="card">
<h3>My Performance Activity</h3>
<canvas id="chart1"></canvas>
</div>

<!-- QUICK ACTIONS -->
<div class="card">
<h3>Quick Actions</h3>
<a href="emp_req.php"><button class="btn">Submit Request</button></a>
</div>

<!-- RECENT ACTIVITY -->
<div class="card">
<h3>Recent Activity</h3>

<table width="100%" cellpadding="10">
<tr style="background:#145a32;color:white;">
<th>Date</th>
<th>Action</th>
<th>Status</th>
</tr>

<?php if(count($activities) > 0): ?>
    <?php foreach($activities as $act): ?>
    <tr>
        <td><?= htmlspecialchars($act['created_at']) ?></td>
        <td><?= htmlspecialchars($act['action']) ?></td>
        <td><?= htmlspecialchars($act['status']) ?></td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
<tr><td colspan="3">No recent activity found.</td></tr>
<?php endif; ?>

</table>

</div>

</div>
</div>

<script>

// ================= PERFORMANCE CHART =================
const labels = <?= json_encode(array_column($evaluations, 'eval_date')) ?>;
const scores = <?= json_encode(array_column($evaluations, 'score')) ?>;

new Chart(document.getElementById('chart1'), {
type:'line',
data:{
labels: labels,
datasets:[{
label:'Performance Score',
data: scores,
borderColor:'#27ae60',
fill:false,
tension:0.3
}]
}
});

</script>

</body>
</html>