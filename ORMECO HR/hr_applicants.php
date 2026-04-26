<?php 
session_start();

$conn = new mysqli("localhost", "root", "", "ormecore");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

/* =========================
   POST APPROVE / REJECT
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {

    $id = intval($_POST['id']);
    $action = $_POST['action'];

    if ($action === 'approve') {
        $status = 'hired';
    } elseif ($action === 'reject') {
        $status = 'rejected';
    } else {
        $status = 'pending';
    }

    $stmt = $conn->prepare("UPDATE applicants SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();

    header("Location: hr_applicants.php");
    exit();
}

/* =========================
   FETCH APPLICANTS
========================= */
$sql = "SELECT * FROM applicants ORDER BY created_at DESC";
$result = $conn->query($sql);

$pending = [];
$approved = [];
$rejected = [];
$incomplete = [];

$requiredFields = ['full_name', 'email', 'phone'];

while ($row = $result->fetch_assoc()) {

    $data = [
        'id' => $row['id'],
        'name' => $row['full_name'] ?? 'No Name',
        'email' => $row['email'] ?? '',
        'phone' => $row['phone'] ?? '',
        'address' => $row['address'] ?? '',
        'position' => $row['position_applying'] ?? '',
        'status' => strtolower($row['status'] ?? 'pending'),
        'skills' => $row['skills'] ?? '',
        'application_date' => $row['application_date'] ?? ''
    ];

    /* =========================
       CHECK INCOMPLETE
    ========================= */
    $isIncomplete = false;
    foreach ($requiredFields as $field) {
        if (!isset($row[$field]) || trim($row[$field]) === '') {
            $isIncomplete = true;
            break;
        }
    }

    if ($isIncomplete) {
        $incomplete[] = $data;
        continue;
    }

    /* =========================
       SORT BY STATUS
    ========================= */
    if ($data['status'] === 'pending') {
        $pending[] = $data;
    } elseif ($data['status'] === 'hired' || $data['status'] === 'approved') {
        $approved[] = $data;
    } elseif ($data['status'] === 'rejected') {
        $rejected[] = $data;
    } else {
        $pending[] = $data;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>HR Applicants</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{
    font-family:'Segoe UI',sans-serif;
    background:#f4f6f9;
    display:flex;
    height:100vh;
}

/* Sidebar */
.sidebar{
    width:260px;
    background:#145a32;
    color:#fff;
    display:flex;
    flex-direction:column;
}
.sidebar-header{padding:20px;font-size:20px;font-weight:bold;}
.sidebar a{padding:14px 20px;color:white;text-decoration:none;}
.sidebar a:hover{background:rgba(255,255,255,0.1);}

/* Main */
.main{flex:1;display:flex;flex-direction:column;overflow:auto;}
.header{
    height:70px;
    background:white;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 30px;
}
.page-title{font-weight:600;color:#145a32;}
.user-badge{background:#ecf0f1;padding:6px 12px;border-radius:20px;}

/* Content */
.content{padding:30px;display:flex;flex-direction:column;gap:25px;}

.card{
    background:white;
    border-radius:16px;
    padding:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.employee-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
    gap:15px;
}

.employee-card{
    display:flex;
    flex-direction:column;
    gap:8px;
    padding:14px;
    border-radius:10px;
    background:#f8f9fa;
}

.employee-name{
    font-weight:600;
    color:#145a32;
    text-decoration:none;
}

/* Buttons */
.btn-group{
    display:flex;
    gap:8px;
    margin-top:10px;
    flex-wrap:wrap;
}

.btn{
    padding:6px 10px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-size:12px;
    color:white;
}

.btn-approve{background:#2ecc71;}
.btn-reject{background:#e74c3c;}

/* Status */
.status-hired{color:green;font-weight:bold;margin-top:10px;}
.status-rejected{color:red;font-weight:bold;margin-top:10px;}
.status-pending{color:#f39c12;font-weight:bold;margin-top:10px;}
</style>
</head>

<body>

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

<div class="main">

<div class="header">
<div class="page-title">Applicants</div>
<div class="user-badge">👤 <?= htmlspecialchars($username) ?></div>
</div>

<div class="content">

<!-- PENDING -->
<div class="card">
<h2>🟡 Pending Applicants</h2>

<div class="employee-grid">

<?php foreach ($pending as $app): ?>
<div class="employee-card">

    <a class="employee-name" href="view_applicant.php?id=<?= $app['id'] ?>">
        <?= htmlspecialchars($app['name']) ?>
    </a>

    <div>📧 <?= htmlspecialchars($app['email']) ?></div>
    <div>📞 <?= htmlspecialchars($app['phone']) ?></div>
    <div>💼 <?= htmlspecialchars($app['position']) ?></div>

    <div class="status-pending">Pending ⏳</div>

    <form method="POST" class="btn-group">
        <input type="hidden" name="id" value="<?= $app['id'] ?>">

        <button class="btn btn-approve" name="action" value="approve">Approve</button>
        <button class="btn btn-reject" name="action" value="reject">Reject</button>
    </form>

</div>
<?php endforeach; ?>

</div>
</div>

<!-- APPROVED -->
<div class="card">
<h2>🟢 Approved Applicants</h2>

<div class="employee-grid">

<?php foreach ($approved as $app): ?>
<div class="employee-card">

    <a class="employee-name" href="view_applicant.php?id=<?= $app['id'] ?>">
        <?= htmlspecialchars($app['name']) ?>
    </a>

    <div>📧 <?= htmlspecialchars($app['email']) ?></div>
    <div>📞 <?= htmlspecialchars($app['phone']) ?></div>
    <div>💼 <?= htmlspecialchars($app['position']) ?></div>

    <div class="status-hired">Approved ✔</div>

</div>
<?php endforeach; ?>

</div>
</div>

<!-- REJECTED -->
<div class="card">
<h2>🔴 Rejected Applicants</h2>

<div class="employee-grid">

<?php foreach ($rejected as $app): ?>
<div class="employee-card">

    <a class="employee-name" href="view_applicant.php?id=<?= $app['id'] ?>">
        <?= htmlspecialchars($app['name']) ?>
    </a>

    <div>📧 <?= htmlspecialchars($app['email']) ?></div>
    <div>📞 <?= htmlspecialchars($app['phone']) ?></div>
    <div>💼 <?= htmlspecialchars($app['position']) ?></div>

    <div class="status-rejected">Rejected ✖</div>

</div>
<?php endforeach; ?>

</div>
</div>

<!-- INCOMPLETE -->
<div class="card">
<h2 style="color:red;">Incomplete Applications</h2>

<div class="employee-grid">

<?php foreach ($incomplete as $app): ?>
<div class="employee-card">

    <a class="employee-name" href="view_applicant.php?id=<?= $app['id'] ?>">
        <?= htmlspecialchars($app['name']) ?>
    </a>

    <div style="color:red;">Missing required information</div>

</div>
<?php endforeach; ?>

</div>
</div>

</div>
</div>

</body>
</html>