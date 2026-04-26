<?php 
session_start();

// ================= SECURITY =================
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$role = $_SESSION['role'] ?? 'Employee';

// ================= DB CONNECTION =================
$host = "localhost";
$dbname = "ormecore";
$dbuser = "root";
$dbpass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/* ================= APPROVE / DECLINE ACTION ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['action'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action'];

    if ($action === 'approve') {
        $status = 'Approved';
    } elseif ($action === 'decline') {
        $status = 'Rejected';
    } else {
        $status = 'Pending';
    }

    $update = $pdo->prepare("UPDATE user_requests SET status = :status WHERE request_id = :id");
    $update->execute([
        ':status' => $status,
        ':id' => $request_id
    ]);

    header("Location: hr_req.php");
    exit();
}

// ================= FETCH REQUESTS =================
$sql = "SELECT user_requests.*, users.username
        FROM user_requests
        JOIN users ON user_requests.user_id = users.user_id
        ORDER BY user_requests.request_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Employee Requests</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}

body{
display:flex;
height:100vh;
background:#f4f6f9;
color:#2c3e50;
}

/* SIDEBAR */
.sidebar{
width:260px;
background:#145a32;
color:white;
display:flex;
flex-direction:column;
}

.sidebar-header{
padding:20px;
font-size:20px;
font-weight:bold;
}

.sidebar a{
padding:14px 20px;
color:white;
text-decoration:none;
display:block;
}

.sidebar a:hover{
background:rgba(255,255,255,0.1);
}

/* MAIN */
.main{
flex:1;
display:flex;
flex-direction:column;
}

/* HEADER */
.header{
height:70px;
background:white;
display:flex;
justify-content:space-between;
align-items:center;
padding:0 30px;
box-shadow:0 4px 12px rgba(0,0,0,0.05);
}

.page-title{
font-weight:600;
color:#145a32;
}

.user-badge{
background:#ecf0f1;
padding:6px 12px;
border-radius:20px;
}

/* CONTENT */
.content{
padding:30px;
overflow:auto;
}

/* CARD */
.card{
background:white;
padding:20px;
border-radius:16px;
box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

/* TABLE */
table{
width:100%;
border-collapse:collapse;
}

th{
background:#145a32;
color:white;
padding:10px;
}

td{
padding:10px;
border-bottom:1px solid #eee;
}

/* STATUS */
.status-pending{color:orange;font-weight:bold;}
.status-approved{color:green;font-weight:bold;}
.status-rejected{color:red;font-weight:bold;}

/* BUTTONS */
.btn{
padding:6px 10px;
border:none;
border-radius:6px;
cursor:pointer;
font-size:13px;
}

.btn-approve{
background:#27ae60;
color:white;
}

.btn-decline{
background:#e74c3c;
color:white;
}

.btn:disabled{
opacity:0.5;
cursor:not-allowed;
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

<!-- HEADER -->
<div class="header">
<div class="page-title">Employee Requests</div>
<div class="user-badge">👤 <?= htmlspecialchars($username) ?></div>
</div>

<!-- CONTENT -->
<div class="content">

<div class="card">
<h3>All Employee Requests</h3>

<table>
<tr>
<th>ID</th>
<th>User</th>
<th>Subject</th>
<th>Description</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php foreach ($requests as $row): ?>
<tr>

<td><?= htmlspecialchars($row['request_id']) ?></td>

<td><?= htmlspecialchars($row['username']) ?></td>

<td><?= htmlspecialchars($row['subject'] ?? 'N/A') ?></td>

<td><?= htmlspecialchars($row['description'] ?? 'N/A') ?></td>

<td>
<?php if (($row['status'] ?? '') === 'Approved'): ?>
<span class="status-approved">Approved</span>
<?php elseif (($row['status'] ?? '') === 'Rejected'): ?>
<span class="status-rejected">Rejected</span>
<?php else: ?>
<span class="status-pending">Pending</span>
<?php endif; ?>
</td>

<td>
<?php if (($row['status'] ?? '') === 'Pending'): ?>
<form method="POST" style="display:inline;">
<input type="hidden" name="request_id" value="<?= $row['request_id'] ?>">

<button class="btn btn-approve" name="action" value="approve">Approve</button>
<button class="btn btn-decline" name="action" value="decline">Decline</button>
</form>
<?php else: ?>
<button class="btn" disabled>Done</button>
<?php endif; ?>
</td>

</tr>
<?php endforeach; ?>

</table>

</div>

</div>
</div>

</body>
</html>