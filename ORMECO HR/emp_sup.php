<?php 
session_start();

// ================= SECURITY =================
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// ================= DB CONNECTION =================
$host = "localhost";
$dbname = "ormeco_system";
$dbuser = "root";
$dbpass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ================= HANDLE TICKET SUBMISSION =================
$message = "";

if (isset($_POST['submit_ticket'])) {

    $user_id = $_SESSION['user_id'];
    $type = $_POST['type'] ?? '';
    $priority = $_POST['priority'] ?? 'Low';
    $subject = $_POST['subject'] ?? '';
    $description = $_POST['description'] ?? '';

    if ($type && $subject && $description) {

        try {
            $sql = "INSERT INTO user_requests 
                    (user_id, type, category, subject, description, priority, status)
                    VALUES
                    (:user_id, :type, :category, :subject, :description, :priority, 'Pending')";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $user_id,
                ':type' => 'Concern',
                ':category' => $type,
                ':subject' => $subject,
                ':description' => $description,
                ':priority' => $priority
            ]);

            $message = "✅ Ticket submitted successfully!";

        } catch (PDOException $e) {
            $message = "❌ Error: " . $e->getMessage();
        }

    } else {
        $message = "❌ Please fill in all required fields.";
    }
}

// ================= FETCH USER TICKETS =================
$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM user_requests 
        WHERE user_id = :user_id 
        AND type = 'Concern'
        ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $user_id]);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Support Center</title>

<style>
*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Segoe UI',sans-serif;
}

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
display:flex;
flex-direction:column;
gap:25px;
overflow:auto;
}

/* CARD */
.card{
background:white;
padding:20px;
border-radius:16px;
box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

/* FORM */
.form-group{
margin-bottom:15px;
}

label{
display:block;
margin-bottom:5px;
font-weight:500;
}

input,select,textarea{
width:100%;
padding:10px;
border:1px solid #ccc;
border-radius:8px;
}

textarea{
resize:none;
}

.btn{
background:#27ae60;
color:white;
padding:10px 16px;
border:none;
border-radius:8px;
cursor:pointer;
}

.btn:hover{
transform:scale(1.05);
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

/* MESSAGE */
.msg{
padding:10px;
border-radius:8px;
background:#d4edda;
color:#155724;
margin-bottom:10px;
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
<div class="sidebar-header">HRIS</div>

<a href="emp_dash.php">🏠 <span>Dashboard</span></a>
<a href="emp_info.php">👤 <span>My Profile</span></a>
<a href="emp_eval.php">📊 <span>Performance</span></a>
<a href="emp_req.php">📩 <span>My Requests</span></a>
<a href="emp_sup.php" class="active">🛠 <span>Support</span></a>

</div>

<!-- MAIN -->
<div class="main">

<!-- HEADER -->
<div class="header">
<div class="page-title">Support Center</div>
<div class="user-badge">👤 <?= htmlspecialchars($username) ?></div>
</div>

<!-- CONTENT -->
<div class="content">

<!-- FORM -->
<div class="card">
<h3>Create Support Ticket</h3>

<?php if ($message): ?>
<div class="msg"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="POST">

<div class="form-group">
<label>Issue Type</label>
<select name="type" required>
<option value="">Select Issue</option>
<option>IT Support</option>
<option>System Bug</option>
<option>Account Issue</option>
<option>Access Request</option>
<option>Other</option>
</select>
</div>

<div class="form-group">
<label>Priority</label>
<select name="priority" required>
<option>Low</option>
<option>Medium</option>
<option>High</option>
</select>
</div>

<div class="form-group">
<label>Subject</label>
<input type="text" name="subject" required>
</div>

<div class="form-group">
<label>Description</label>
<textarea name="description" rows="4" required></textarea>
</div>

<button type="submit" name="submit_ticket" class="btn">Submit Ticket</button>

</form>
</div>

<!-- TICKETS -->
<div class="card">
<h3>My Support Tickets</h3>

<table>
<tr>
<th>Date</th>
<th>Issue</th>
<th>Priority</th>
<th>Status</th>
</tr>

<?php foreach ($tickets as $row): ?>
<tr>
<td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
<td><?= htmlspecialchars($row['category']) ?></td>
<td><?= htmlspecialchars($row['priority']) ?></td>
<td><?= htmlspecialchars($row['status']) ?></td>
</tr>
<?php endforeach; ?>

</table>

</div>

</div>
</div>

</body>
</html>