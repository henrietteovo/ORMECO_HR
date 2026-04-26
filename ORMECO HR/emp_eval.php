<?php 
session_start();

$role = $_SESSION['role'] ?? 'Employee';
$username = $_SESSION['username'] ?? 'Employee User';
$user_id = $_SESSION['user_id'] ?? null;

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// ================= DATABASE CONNECTION =================
$pdo = new PDO("mysql:host=localhost;dbname=ormecore;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ================= FETCH EVALUATIONS FROM DB =================
$stmt = $pdo->prepare("
    SELECT eval_date, score, remarks, status 
    FROM employee_evaluations 
    WHERE user_id = ? 
    ORDER BY eval_date DESC
");

$stmt->execute([$user_id]);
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
<title>Performance Evaluation</title>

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
transition:0.3s;
}

.sidebar.collapsed{width:85px;}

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
transition:0.2s;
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

/* CLEAN PROGRESS BAR */
.progress-row{
margin-bottom:14px;
}

.progress-header{
display:flex;
justify-content:space-between;
font-size:13px;
margin-bottom:5px;
color:#555;
}

.progress-bar{
width:100%;
height:6px;
background:#ecf0f1;
border-radius:10px;
overflow:hidden;
}

.progress-fill{
height:100%;
background:#27ae60;
border-radius:10px;
}

</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
<div class="sidebar-header">HRIS</div>

<a href="emp_dash.php">🏠 Dashboard</a>
<a href="emp_info.php">👤 My Profile</a>
<a href="emp_eval.php" class="active">📊 Performance</a>
<a href="emp_req.php">📩 Requests</a>
<a href="logout.php">🔒 Logout</a>
<?php if($role === 'HR' || $role === 'GM'): ?>
<a href="employees.php">👥 Employees</a>
<?php endif; ?>

</div>

<!-- MAIN -->
<div class="main">

<div class="header">
<div><strong>Performance Evaluation</strong></div>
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

<!-- CLEAN PERFORMANCE TREND -->
<div class="card">
<h3>Performance Trend</h3>

<div style="margin-top:15px;">
<?php foreach($evaluations as $eval): ?>
    
<div class="progress-row">
    <div class="progress-header">
        <span><?= $eval['date'] ?></span>
        <span><?= $eval['score'] ?>%</span>
    </div>

    <div class="progress-bar">
        <div class="progress-fill" style="width:<?= $eval['score'] ?>%"></div>
    </div>
</div>

<?php endforeach; ?>
</div>

</div>

<!-- TABLE -->
<div class="card">
<h3>Evaluation Records</h3>

<table width="100%" cellpadding="10">
<tr style="background:#145a32;color:white;">
<th>Date</th>
<th>Score</th>
<th>Remarks</th>
<th>Status</th>
</tr>

<?php foreach($evaluations as $eval): ?>
<tr>
<td><?= htmlspecialchars($eval['date']) ?></td>
<td><?= htmlspecialchars($eval['score']) ?>%</td>
<td><?= htmlspecialchars($eval['remarks']) ?></td>
<td><?= htmlspecialchars($eval['status']) ?></td>
</tr>
<?php endforeach; ?>

</table>

</div>

</div>
</div>

</body>
</html>