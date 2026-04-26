<?php 
session_start();

$role = $_SESSION['role'] ?? 'HR';
$username = $_SESSION['username'] ?? 'HR User';
$user_id = $_SESSION['user_id'] ?? null;

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// ================= DATABASE =================
$pdo = new PDO("mysql:host=localhost;dbname=ormecore;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ================= FETCH EVALUATIONS =================
$stmt = $pdo->prepare("
    SELECT 
        e.eval_date,
        e.score,
        e.remarks,
        e.status,
        e.user_id,
        p.first_name,
        p.last_name
    FROM employee_evaluations e
    LEFT JOIN employee_profiles p ON e.user_id = p.user_id
    ORDER BY e.eval_date DESC
");

$stmt->execute();
$evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ================= CALCULATIONS =================
$totalEvaluations = count($evaluations);

$averageScore = $totalEvaluations > 0 
    ? round(array_sum(array_column($evaluations, 'score')) / $totalEvaluations)
    : 0;

$latestScore = $totalEvaluations > 0 ? $evaluations[0]['score'] : 0;

// ================= RATING =================
function getRating($score){
    if ($score >= 90) return "Excellent";
    if ($score >= 80) return "Very Good";
    if ($score >= 70) return "Good";
    if ($score >= 60) return "Needs Improvement";
    return "Poor";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>HR Performance Evaluation</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
*{margin:0;padding:0;box-sizing:border-box;}

body{
font-family:'Segoe UI',sans-serif;
background:#f4f6f9;
display:flex;
height:100vh;
color:#2c3e50;
}

/* SIDEBAR */
.sidebar{
width:260px;
background:#145a32;
color:#fff;
display:flex;
flex-direction:column;
}

.sidebar-header{
padding:20px;
font-size:20px;
font-weight:bold;
border-bottom:1px solid rgba(255,255,255,0.15);
}

.sidebar a{
display:flex;
align-items:center;
gap:14px;
padding:14px 20px;
color:white;
text-decoration:none;
}

.sidebar a:hover{background:rgba(255,255,255,0.1);}
.sidebar a.active{background:rgba(255,255,255,0.15);}

/* MAIN */
.main{
flex:1;
display:flex;
flex-direction:column;
}

.header{
height:70px;
background:white;
display:flex;
justify-content:space-between;
align-items:center;
padding:0 30px;
box-shadow:0 4px 12px rgba(0,0,0,0.05);
}

.content{
padding:30px;
display:flex;
flex-direction:column;
gap:25px;
overflow:auto;
}

/* CARDS */
.card{
background:white;
border-radius:16px;
padding:20px;
box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.stats{
display:grid;
grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
gap:20px;
}

.stat{
padding:20px;
border-radius:16px;
background:white;
box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.stat h2{
color:#145a32;
font-size:28px;
}

table{
border-collapse:collapse;
width:100%;
}

th, td{
padding:10px;
text-align:left;
}

th{
background:#145a32;
color:white;
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
<div class="sidebar-header">HRIS</div>
<a href="hr_dash.php">🏠 Dashboard</a>
<a href="hr_info.php">👤 My Profile</a>
<a href="hr_emplist.php">👥 Employees</a>
<a href="hr_eval.php">📊 Performance</a>
<a href="hr_applicants.php">📄 Recruitment</a>
<a href="hr_req.php">📩 Requests</a>
<a href="quickdash.php">📖 Archiving</a>
<a href="logout.php">🔒 Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<div class="header">
<strong>HR Performance Evaluation</strong>
<div><?= htmlspecialchars($username) ?></div>
</div>

<div class="content">

<!-- STATS -->
<div class="stats">

<div class="stat">
<p>Average Score</p>
<h2><?= $averageScore ?>%</h2>
<p><?= getRating($averageScore) ?></p>
</div>

<div class="stat">
<p>Latest Score</p>
<h2><?= $latestScore ?>%</h2>
<p><?= getRating($latestScore) ?></p>
</div>

<div class="stat">
<p>Total Evaluations</p>
<h2><?= $totalEvaluations ?></h2>
</div>

</div>

<!-- CHART -->
<div class="card">
<h3>Performance Trend (All Employees)</h3>
<canvas id="chart"></canvas>
</div>

<!-- TABLE -->
<div class="card">
<h3>All Evaluation Records</h3>

<?php if($totalEvaluations > 0): ?>
<table>
<tr>
<th>Date</th>
<th>Employee</th>
<th>Score</th>
<th>Remarks</th>
<th>Status</th>
</tr>

<?php foreach($evaluations as $eval): ?>
<tr>
<td><?= htmlspecialchars($eval['eval_date']) ?></td>

<td>
<?= htmlspecialchars($eval['first_name'] . ' ' . $eval['last_name']) ?>
<br>
<small>ID: <?= htmlspecialchars($eval['user_id']) ?></small>
</td>

<td><?= htmlspecialchars($eval['score']) ?>%</td>
<td><?= htmlspecialchars($eval['remarks']) ?></td>
<td><?= htmlspecialchars($eval['status']) ?></td>
</tr>
<?php endforeach; ?>

</table>
<?php else: ?>
<p>No evaluation records found.</p>
<?php endif; ?>

</div>

</div>
</div>

<script>
const labels = <?= json_encode(array_column($evaluations, 'eval_date')) ?>;
const scores = <?= json_encode(array_column($evaluations, 'score')) ?>;

if(labels.length > 0){
new Chart(document.getElementById('chart'), {
type:'line',
data:{
labels: labels,
datasets:[{
label:'Performance Score',
data: scores,
borderColor:'#27ae60',
tension:0.3,
fill:false
}]
}
});
}
</script>

</body>
</html>