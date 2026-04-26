<?php 
session_start();

// ================= SECURITY CHECK =================
if (!isset($_SESSION['username']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// ================= DB CONNECTION =================
$pdo = new PDO("mysql:host=localhost;dbname=ormecore;charset=utf8", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ================= HANDLE FORM =================
$success = "";

if (isset($_POST['submit_request'])) {

    $user_id = $_SESSION['user_id'];

    $subject = $_POST['subject'] ?? '';
    $leave_type = $_POST['leave_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $date_needed = $_POST['date_needed'] ?? '';

    if ($subject && $description) {

        $sql = "INSERT INTO user_requests 
                (user_id, type, category, description, status)
                VALUES 
                (:user_id, :type, :category, :description, 'Pending')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $user_id,
            ':type' => $subject,
            ':category' => ($subject === 'Leaves') ? $leave_type : $subject,
            ':description' => $description
        ]);

        $success = "Request submitted successfully!";
    } else {
        $success = "❌ Please fill in all required fields.";
    }
}

// ================= FETCH REQUESTS =================
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM user_requests 
                       WHERE user_id = :user_id 
                       ORDER BY created_at DESC");

$stmt->execute([':user_id' => $user_id]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Requests</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}

body{
font-family:'Segoe UI',sans-serif;
background:#f4f6f9;
display:flex;
height:100vh;
color:#2c3e50;
}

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

.page-title{font-weight:600;color:#145a32;}

.user-badge{
background:#ecf0f1;
padding:6px 12px;
border-radius:20px;
}

.content{
padding:30px;
display:flex;
flex-direction:column;
gap:25px;
overflow:auto;
}

.card{
background:white;
padding:20px;
border-radius:16px;
box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.form-group{margin-bottom:15px;}
label{font-weight:500;display:block;margin-bottom:5px;}

input,select,textarea{
width:100%;
padding:10px;
border:1px solid #ccc;
border-radius:8px;
}

textarea{resize:none;}

.btn{
background:#27ae60;
color:white;
padding:10px 16px;
border:none;
border-radius:8px;
cursor:pointer;
}

.btn:hover{transform:scale(1.03);}

table{
width:100%;
border-collapse:collapse;
}

th{
background:#145a32;
color:white;
padding:12px 15px;
text-align:left;
font-weight:600;
}

td{
padding:12px 15px;
border-bottom:1px solid #eee;
text-align:left;
}

tr:hover{
background:#f8f9fa;
}

.description-box{
background:#f8f9fa;
border-left:5px solid #145a32;
padding:12px 15px;
border-radius:10px;
font-size:14px;
min-height:50px;
}
</style>
</head>

<body>

<div class="sidebar">
<div class="sidebar-header">HRIS</div>

<a href="emp_dash.php">🏠 Dashboard</a>
<a href="emp_info.php">👤 My Profile</a>
<a href="emp_eval.php">📊 Performance</a>
<a href="emp_req.php">📩 Requests</a>
<a href="logout.php">🔒 Logout</a>
</div>

<div class="main">

<div class="header">
<div class="page-title">My Requests</div>
<div class="user-badge">👤 <?= htmlspecialchars($username) ?></div>
</div>

<div class="content">

<!-- FORM -->
<div class="card">
<h3>Submit Request</h3>

<?php if ($success): ?>
<p style="margin:10px 0;color:green;"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<form method="POST">

<div class="form-group">
<label>Subject</label>
<select name="subject" id="subjectSelect" onchange="toggleLeaveDropdown()" required>
<option value="">Select Subject</option>
<option value="Leaves">Leaves</option>
<option value="Schedule Changes">Schedule Changes</option>
<option value="Office Transfer">Office Transfer</option>
<option value="Job Order">Job Order</option>
</select>
</div>

<div class="form-group" id="leaveTypeGroup" style="display:none;">
<label>Leave Type</label>
<select name="leave_type" id="leaveType" onchange="showDescription(this.value)">
<option value="">Select Leave Type</option>
<option value="Sick Leave">Sick Leave</option>
<option value="Vacation Leave">Vacation Leave</option>
<option value="Paid Time Off Leave">Paid Time Off Leave</option>
<option value="Privilege Leave">Privilege Leave</option>
<option value="Birthday Leave">Birthday Leave</option>
<option value="Solo Parent Leave">Solo Parent Leave</option>
<option value="Maternity Leave">Maternity Leave</option>
<option value="Paternity Leave">Paternity Leave</option>
<option value="Bereavement Leave">Bereavement Leave</option>
</select>
</div>

<div class="form-group">
<label>Description</label>
<div id="leaveDescription" class="description-box">
Select a leave type to see details.
</div>
</div>

<div class="form-group">
<label>Additional Details</label>
<textarea name="description" rows="4" required></textarea>
</div>

<div class="form-group">
<label>Date Needed</label>
<input type="date" name="date_needed">
</div>

<button type="submit" name="submit_request" class="btn">Submit Request</button>

</form>
</div>

<!-- HISTORY (FIXED - ONLY ONE TABLE NOW) -->
<div class="card">
<h3>My Request History</h3>

<table>
<thead>
<tr>
<th>Date</th>
<th>Subject</th>
<th>Description</th>
<th>Status</th>
</tr>
</thead>

<tbody>
<?php if (!empty($requests)): ?>
    <?php foreach ($requests as $row): ?>
        <tr>
            <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>

            <td>
                <strong><?= htmlspecialchars($row['type']) ?></strong>
                <?php if (!empty($row['category'])): ?>
                    <br>
                    <small style="color:#666;">
                        <?= htmlspecialchars($row['category']) ?>
                    </small>
                <?php endif; ?>
            </td>

            <td><?= htmlspecialchars($row['description']) ?></td>

            <td>
                <?php if ($row['status'] == "Pending"): ?>
                    <span style="color:orange;font-weight:600;">Pending</span>
                <?php elseif ($row['status'] == "Approved"): ?>
                    <span style="color:green;font-weight:600;">Approved</span>
                <?php elseif ($row['status'] == "Rejected"): ?>
                    <span style="color:red;font-weight:600;">Rejected</span>
                <?php else: ?>
                    <?= htmlspecialchars($row['status']) ?>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="4" style="text-align:center;padding:20px;color:#777;">
            No requests found.
        </td>
    </tr>
<?php endif; ?>
</tbody>

</table>
</div>

</div>
</div>

<script>
function toggleLeaveDropdown(){
    const subject = document.getElementById("subjectSelect").value;
    const leaveGroup = document.getElementById("leaveTypeGroup");

    if(subject === "Leaves"){
        leaveGroup.style.display = "block";
    } else {
        leaveGroup.style.display = "none";
        document.getElementById("leaveType").value = "";
        document.getElementById("leaveDescription").innerText =
        "Select a leave type to see details.";
    }
}

const leaveInfo = {
"Sick Leave":"Must file within the day or upon return.",
"Vacation Leave":"Must file 3 days before use.",
"Paid Time Off Leave":"Must file 7 days before leave date.",
"Privilege Leave":"Subject to HR approval.",
"Birthday Leave":"Must be filed 7 days before via portal.",
"Solo Parent Leave":"Requires Solo Parent ID.",
"Maternity Leave":"Per government maternity rules.",
"Paternity Leave":"Per paternity leave policy.",
"Bereavement Leave":"For immediate family loss."
};

function showDescription(value){
document.getElementById("leaveDescription").innerText =
leaveInfo[value] || "Select a leave type to see details.";
}
</script>

</body>
</html>