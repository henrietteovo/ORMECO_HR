<?php
session_start();

// ------------------------
// DB CONNECTION
// ------------------------
$conn = new mysqli("localhost", "root", "", "ormecore");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ------------------------
// CHECK LOGIN
// ------------------------
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// ------------------------
// GET USER + PROFILE
// ------------------------
$sql = "
SELECT 
    u.*,
    e.birthday,
    e.address,
    e.district,
    e.position,
    e.status,
    e.photo,
    e.date_employed
FROM users u
LEFT JOIN employee_profiles e 
    ON u.user_id = e.user_id
WHERE u.username = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User not found.");
}

$user = $result->fetch_assoc();
$user_id = $user['user_id'];

// ------------------------
// UPDATE PROFILE (SAVE)
// ------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // UPDATE NAME
    $first_name = $_POST['first_name'] ?? '';
    $middle_name = $_POST['middle_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';

    $stmt = $conn->prepare("
        UPDATE users 
        SET first_name=?, middle_name=?, last_name=? 
        WHERE user_id=?
    ");
    $stmt->bind_param("sssi", $first_name, $middle_name, $last_name, $user_id);
    $stmt->execute();

    // PHOTO UPLOAD
    $photoPath = $user['photo'];

    if (!empty($_FILES['photo']['name'])) {

        $targetDir = "uploads/";

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileName = time() . "_" . basename($_FILES["photo"]["name"]);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFile)) {
            $photoPath = $targetFile;
        }
    }

    // ------------------------
    // DOCUMENT UPLOAD
    // ------------------------
    if (!empty($_FILES['documents']['name'][0])) {

        $docDir = "uploads/documents/";

        if (!is_dir($docDir)) {
            mkdir($docDir, 0777, true);
        }

        foreach ($_FILES['documents']['tmp_name'] as $key => $tmp_name) {

            $originalName = $_FILES['documents']['name'][$key];
            $fileName = time() . "_" . basename($originalName);
            $targetFile = $docDir . $fileName;

            $allowedTypes = ['pdf','doc','docx','jpg','png'];
            $ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

            if (in_array($ext, $allowedTypes)) {
                if (move_uploaded_file($tmp_name, $targetFile)) {

                    $stmt = $conn->prepare("
                        INSERT INTO employee_documents (user_id, file_name, file_path)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->bind_param("iss", $user_id, $originalName, $targetFile);
                    $stmt->execute();
                }
            }
        }
    }

    // PROFILE DATA
    $birthday = $_POST['birthday'] ?? null;
    $address = $_POST['address'] ?? '';
    $district = $_POST['district'] ?? '';
    $position = $_POST['position'] ?? '';
    $status = $_POST['status'] ?? 'active';
    $date_employed = $_POST['date_employed'] ?? null;

    $check = $conn->prepare("SELECT profile_id FROM employee_profiles WHERE user_id=?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->num_rows > 0;

    if ($exists) {
        $stmt = $conn->prepare("
            UPDATE employee_profiles 
            SET birthday=?, address=?, district=?, position=?, status=?, date_employed=?, photo=?
            WHERE user_id=?
        ");
        $stmt->bind_param("sssssssi", $birthday, $address, $district, $position, $status, $date_employed, $photoPath, $user_id);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("
            INSERT INTO employee_profiles 
            (user_id, birthday, address, district, position, status, date_employed, photo)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isssssss", $user_id, $birthday, $address, $district, $position, $status, $date_employed, $photoPath);
        $stmt->execute();
    }

    header("Location: emp_info.php");
    exit();
}

// ------------------------
// FETCH DOCUMENTS
// ------------------------
$docs = $conn->prepare("SELECT * FROM employee_documents WHERE user_id=?");
$docs->bind_param("i", $user_id);
$docs->execute();
$docsResult = $docs->get_result();

// ------------------------
// PREP DATA
// ------------------------
$fullName = trim(
    ($user['first_name'] ?? '') . ' ' .
    ($user['middle_name'] ?? '') . ' ' .
    ($user['last_name'] ?? '')
);

$employee = [
    'name' => $fullName ?: $username,
    'position' => $user['position'] ?? 'Not Assigned',
    'district' => $user['district'] ?? 'Not Set',
    'birthday' => $user['birthday'] ?? '',
    'address' => $user['address'] ?? 'Not Set',
    'status' => $user['status'] ?? 'active',
    'photo' => $user['photo'] ?? 'default.png',
    'date_employed' => $user['date_employed'] ?? $user['created_at']
];

$age = 'N/A';
if (!empty($employee['birthday'])) {
    $birthDate = new DateTime($employee['birthday']);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;
}

$employment_duration = '';
if (!empty($employee['date_employed'])) {
    $diff = (new DateTime())->diff(new DateTime($employee['date_employed']));
    $employment_duration = $diff->y . ' year(s) ' . $diff->m . ' month(s)';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Talent Portfolio</title>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<style>
body{
    margin:0;
    font-family:'Segoe UI',sans-serif;
    background: #ccc;
    color:#333;
}

.sidebar{
    width:260px;
    background:#145a32;
    color:#fff;
    display:flex;
    flex-direction:column;
    transition:0.3s;
}
.sidebar.collapsed{width:85px;}
.sidebar-header{padding:20px;font-size:20px;font-weight:bold;border-bottom:1px solid rgba(255,255,255,0.15);}
.sidebar a{display:flex;align-items:center;gap:14px;padding:14px 20px;color:white;text-decoration:none;position:relative;}
.sidebar a:hover{background:rgba(255,255,255,0.1);}
.sidebar a.active::before{content:"";position:absolute;left:0;top:0;height:100%;width:4px;background:#27ae60;}
.sidebar.collapsed span{display:none;}
.sidebar.collapsed a{justify-content:center;}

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
.menu-btn{font-size:20px;cursor:pointer;}
.page-title{font-weight:800;color:#145a32;}
.user-badge{background:#ecf0f1;padding:5px 5px;border-radius:10px;}
.btn{
    background:#27ae60;
    border:none;
    color:white;
    padding:10px 16px;
    border-radius:8px;
    cursor:pointer;
}
.layout{
    display:flex;
    min-height:100vh;
}

/* Content */
.content{padding:30px;display:flex;flex-direction:column;gap:25px;}
.card{
    background:white;
    border-radius:16px;
    padding:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

/* Employee */
.employee-header{display:flex;gap:30px;align-items:center;flex-wrap:wrap;}
.employee-photo{
    width:180px;height:180px;border-radius:50%;
    object-fit:cover;border:4px solid #27ae60;
}
.details-table{width:100%;}
.details-table th, .details-table td{padding:10px;text-align:left;}
.details-table th{color:#145a32;width:180px;}

.status-active{color:green;font-weight:bold;}
.status-inactive{color:red;font-weight:bold;}

.view{display:inline;}
.edit{
    display:none;
    padding:6px 8px;
    border:1px solid #ccc;
    border-radius:6px;
}

.container{
    max-width:1200px;
    margin:auto;
    padding:20px;
}

/* HEADER */
.header-card{
    background:white;
    border-radius:20px;
    padding:30px;
    text-align:center;
    box-shadow:0 20px 40px rgba(0,0,0,0.15);
}

.profile-img{
    width:140px;
    height:140px;
    border-radius:50%;
    object-fit:cover;
    border:5px solid #145a32;
}

.profile-img2{
    width:50px;
    height:50px;
    border-radius:50%;
    object-fit:cover;
    border:1px solid #145a32;
}

.name{
    font-size:28px;
    font-weight:bold;
    margin-top:10px;
}

.role{
    color:#666;
}

/* GRID */
.grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
    margin-top:20px;
}

.card{
    background:white;
    border-radius:20px;
    padding:20px;
    box-shadow:0 15px 30px rgba(0,0,0,0.1);
}

/* SKILLS */
.skill{
    display:inline-block;
    padding:8px 15px;
    margin:5px;
    border-radius:50px;
    background: #145a32;
    color:white;
    font-size:12px;
}

/* TIMELINE */
.timeline{
    border-left:3px solid #667eea;
    padding-left:15px;
}

.timeline-item{
    margin-bottom:15px;
}

/* ACCORDION */
.accordion{
    max-width:1200px;
    margin:20px auto;
    margin-top:20px;
    display:flex;
    flex-direction:column;
    gap:10px;
}

.accordion-item{
    background:white;
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 8px 20px rgba(0,0,0,0.1);
}

.accordion-header{
    padding:15px 20px;
    cursor:pointer;
    font-weight:600;
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:#145a32;
    color:white;
}

.accordion-header:hover{
    background:#1e8449;
}

.accordion-content{
    max-height:0;
    overflow:hidden;
    padding:0 20px;
    background:#f9f9f9;
    transition:max-height 0.3s ease, padding 0.3s ease;
}

.accordion-content.open{
    padding:15px 20px;
    max-height:500px;
}


</style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">HRIS</div>
        <a href="emp_dash.php">🏠 <span>Dashboard</span></a>
        <a href="emp_info.php" class="active">👥 <span>My Profile</span></a>
        <a href="emp_eval.php">📊 <span>Performance</span></a>
        <a href="emp_req.php">📩 <span>Requests</span></a>
        <a href="logout.php">🔒 Logout</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main">

        <!-- HEADER -->
        <div class="header">
            <div class="page-title">Employee Information</div>

            <div style="display:flex; align-items:center; gap:10px;">
                <div class="user-badge">
                    <img src="<?= htmlspecialchars($employee['photo']) ?>" class="profile-img2">
                    <?= htmlspecialchars($username) ?> - <?= htmlspecialchars($employee['position']) ?>
                </div>

                <a href="emp_logout.php" class="btn" style="background:#c0392b;">Logout</a>
            </div>
        </div>

        <!-- CONTENT -->
        <div class="container">

            <!-- HEADER CARD -->
            <div class="header-card">
                <img src="<?= htmlspecialchars($employee['photo']) ?>" class="profile-img">

                <h1 class="name"><?= htmlspecialchars($employee['name']) ?></h1>
                <p class="role"><?= htmlspecialchars($employee['position']) ?></p>

                <p><?= htmlspecialchars($employee['address']) ?></p>
            </div>

<div class="grid">

    <!-- BASIC INFO -->
    <div class="card">
        <h3>Personal Information</h3>

        <p><b>Full Name:</b> <?= htmlspecialchars($employee['name']) ?></p>
        <p><b>Email:</b> </p>
        <p><b>Phone:</b> </p>
        <p><b>Date of Birth:</b> <?= $employee['birthday'] ?></p>
        <p><b>Address:</b> </p>
        <p><b>Gender:</b> </p>
        <p><b>Civil Status:</b> </p>
        <p><b>Emergency Contact:</b> </p>

    </div>

    <!-- DETAILS -->
    <div class="card">
        <h3>Work Details</h3>

        
        <p><b>Position:</b> <?= htmlspecialchars($employee['position']) ?></p>
        <p><b>District:</b> <?= htmlspecialchars($employee['district']) ?></p>
        <p><b>Date Employed:</b> <?= $employee['date_employed'] ?></p>
        <p><b>Duration:</b> <?= $employment_duration ?></p>
        
    </div>

  
    <div class="accordion">

    <!-- FAMILY BACKGROUND -->
    <div class="accordion-item">
        <div class="accordion-header" onclick="toggleAccordion(this)">
            👨‍👩‍👧 Family Background
            <span>+</span>
        </div>
        <div class="accordion-content">
            <p><b>Contact Person: </b> N/A</p>
            <p><b>Relationship:</b> N/A</p>
            <p><b>Contact No.:</b> N/A</p>
            <p><b>Address:</b> N/A</p>
            <p><b>Siblings:</b> N/A</p>
            <p><b>Contact No.:</b> N/A</p>
           
           
        </div>
    </div>

    <!-- EDUCATIONAL BACKGROUND -->
    <div class="accordion-item">
        <div class="accordion-header" onclick="toggleAccordion(this)">
            🏫 Educational Background
            <span>+</span>
        </div>
        <div class="accordion-content">
            <p><b>Contact Person: </b> N/A</p>
            <p><b>Relationship:</b> N/A</p>
            <p><b>Contact No.:</b> N/A</p>
            <p><b>Address:</b> N/A</p>
            <p><b>Siblings:</b> N/A</p>
            <p><b>Contact No.:</b> N/A</p>
           
           
        </div>
    </div>

    <!-- SKILLS -->
    <div class="accordion-item">
        <div class="accordion-header" onclick="toggleAccordion(this)">
            🧠 Skills
            <span>+</span>
        </div>
        <div class="accordion-content">
            <span class="skill">Communication</span>
            <span class="skill">Teamwork</span>
            <span class="skill">Technical Support</span>
        </div>
    </div>

    <!-- EXPERIENCE -->
    <div class="accordion-item">
        <div class="accordion-header" onclick="toggleAccordion(this)">
            💼 Experience
            <span>+</span>
        </div>
        <div class="accordion-content">
            <div class="timeline">
                <div class="timeline-item">
                    <b>Current Position</b><br>
                    <?= htmlspecialchars($employee['position']) ?>
                </div>
            </div>
        </div>
    </div>


    <!-- DOCUMENTS -->
    <div class="accordion-item">
        <div class="accordion-header" onclick="toggleAccordion(this)">
            📄 Documents
            <span>+</span>
        </div>
        <div class="accordion-content">

            <?php if ($docsResult->num_rows > 0): ?>
                <ul>
                <?php while ($doc = $docsResult->fetch_assoc()): ?>
                    <li>
                        <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank">
                            <?= htmlspecialchars($doc['file_name']) ?>
                        </a>
                    </li>
                <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p>No documents uploaded.</p>
            <?php endif; ?>

        </div>
    </div>

</div>

</div>

<script>
function toggleAccordion(header){
    const content = header.nextElementSibling;

    content.classList.toggle("open");

    // change + to -
    const icon = header.querySelector("span");
    icon.textContent = content.classList.contains("open") ? "-" : "+";
}
</script>

</body>
</html>