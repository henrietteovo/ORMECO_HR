<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli("localhost", "root", "", "ormecore");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

function e($v) {
    return htmlspecialchars($v ?? '');
}

/* ================= GET USER ID ================= */
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ================= FETCH EMPLOYEE ================= */
$sql = "
SELECT 
    u.user_id,
    u.username,
    e.first_name,
    e.middle_name,
    e.last_name,
    e.suffix,
    e.email,
    e.phone,
    e.address,
    e.birthday,
    e.civil_status,
    e.nationality,
    e.date_employed,
    e.position,
    e.district,
    e.photo
FROM users u
LEFT JOIN employee_profiles e ON u.user_id = e.user_id
WHERE u.user_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Employee not found.");
}

/* ================= SAVE ================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $check = $conn->prepare("SELECT user_id FROM employee_profiles WHERE user_id=?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();

    if ($exists) {

        $stmt = $conn->prepare("
            UPDATE employee_profiles SET
            first_name=?, middle_name=?, last_name=?, suffix=?,
            email=?, phone=?, address=?,
            birthday=?, civil_status=?, nationality=?,
            date_employed=?, position=?, district=?
            WHERE user_id=?
        ");

        $stmt->bind_param(
            "sssssssssssssi",
            $_POST['first_name'],
            $_POST['middle_name'],
            $_POST['last_name'],
            $_POST['suffix'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['address'],
            $_POST['birthday'],
            $_POST['civil_status'],
            $_POST['nationality'],
            $_POST['date_employed'],
            $_POST['position'],
            $_POST['district'],
            $user_id
        );

        $stmt->execute();

    } else {

        $stmt = $conn->prepare("
            INSERT INTO employee_profiles
            (user_id, first_name, middle_name, last_name, suffix,
             email, phone, address, birthday, civil_status,
             nationality, date_employed, position, district)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "isssssssssssss",
            $user_id,
            $_POST['first_name'],
            $_POST['middle_name'],
            $_POST['last_name'],
            $_POST['suffix'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['address'],
            $_POST['birthday'],
            $_POST['civil_status'],
            $_POST['nationality'],
            $_POST['date_employed'],
            $_POST['position'],
            $_POST['district']
        );

        $stmt->execute();
    }

    if (!empty($_FILES['photo']['name'])) {
        $fileName = time() . "_" . basename($_FILES['photo']['name']);
        move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/" . $fileName);

        $stmt = $conn->prepare("UPDATE employee_profiles SET photo=? WHERE user_id=?");
        $stmt->bind_param("si", $fileName, $user_id);
        $stmt->execute();
    }

    $conn->query("DELETE FROM employee_skills WHERE user_id=$user_id");

    if (!empty($_POST['skills'])) {
        foreach ($_POST['skills'] as $i => $skill) {
            $skill = trim($skill);
            if ($skill == "") continue;

            $stmt = $conn->prepare("
                INSERT INTO employee_skills (user_id, skill_name, skill_level)
                VALUES (?, ?, ?)
            ");
            $stmt->bind_param("iss", $user_id, $skill, $_POST['skill_level'][$i]);
            $stmt->execute();
        }
    }

    $conn->query("DELETE FROM employee_family_contacts WHERE user_id=$user_id");

    if (!empty($_POST['family_contact_person'])) {
        foreach ($_POST['family_contact_person'] as $i => $name) {

            $stmt = $conn->prepare("
                INSERT INTO employee_family_contacts
                (user_id, name, relationship, contact_number, address, emergency)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "isssss",
                $user_id,
                $name,
                $_POST['family_relationship'][$i],
                $_POST['family_contact_number'][$i],
                $_POST['family_address'][$i],
                $_POST['family_emergency'][$i]
            );

            $stmt->execute();
        }
    }

    $conn->query("DELETE FROM employee_education WHERE user_id=$user_id");

    $stmt = $conn->prepare("
        INSERT INTO employee_education
        (user_id, primary_school, primary_grad,
         secondary_school, secondary_grad,
         tertiary_school, tertiary_course, tertiary_grad)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "isssssss",
        $user_id,
        $_POST['primary_school'],
        $_POST['primary_grad'],
        $_POST['secondary_school'],
        $_POST['secondary_grad'],
        $_POST['tertiary_school'],
        $_POST['tertiary_course'],
        $_POST['tertiary_grad']
    );

    $stmt->execute();

    $_SESSION['success'] = "Employee updated successfully!";
    header("Location: hr_emplist.php");
    exit();
}

$fullName = trim($user['first_name'].' '.$user['middle_name'].' '.$user['last_name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Employee Edit</title>

<style>
/* (UNCHANGED CSS — YOUR ORIGINAL) */
</style>

<!-- ===================== ADDED SCRIPT (ONLY ADDITION) ===================== -->
<script>

/* AUTO DISABLE ON LOAD */
window.onload = function () {
    let inputs = document.querySelectorAll("input, select, textarea");
    inputs.forEach(i => {
        if (i.type !== "hidden" && i.type !== "submit" && i.type !== "button") {
            i.disabled = true;
        }
    });
};

/* TOGGLE EDIT MODE */
function toggleEdit() {

    let inputs = document.querySelectorAll("input, select, textarea");
    let saveBtn = document.getElementById("saveBtn");

    let fileBoxes = document.querySelectorAll(".file-hide");
    let fileLabels = document.querySelectorAll(".file-label-hide");

    let isDisabled = inputs[0].disabled;

    inputs.forEach(i => {
        if (i.type !== "hidden" && i.type !== "submit" && i.type !== "button") {
            i.disabled = !isDisabled;
        }
    });

    fileBoxes.forEach(f => f.style.display = isDisabled ? "block" : "none");
    fileLabels.forEach(l => l.style.display = isDisabled ? "block" : "none");

    if (saveBtn) saveBtn.style.display = isDisabled ? "block" : "none";
}

/* DROPDOWN */
function toggleDropdown(id) {
    let section = document.getElementById(id);
    if (section) section.classList.toggle("active");
}

/* ADD SKILL */
function addSkill() {
    let c = document.getElementById("skillsContainer");

    let d = document.createElement("div");
    d.innerHTML = `
        <label>Skill Name</label>
        <input class="editable" name="skills[]" disabled>

        <label>Skill Level</label>
        <select class="editable" name="skill_level[]" disabled>
            <option>Beginner</option>
            <option>Intermediate</option>
            <option>Advanced</option>
            <option>Expert</option>
        </select>
        <hr>
    `;

    c.appendChild(d);
}

/* ADD FAMILY CONTACT */
function addFamilyContact() {
    let c = document.getElementById("familyContainer");

    let d = document.createElement("div");
    d.innerHTML = `
        <label>Name</label>
        <input class="editable" name="family_contact_person[]" disabled>

        <label>Relationship</label>
        <input class="editable" name="family_relationship[]" disabled>

        <label>Contact</label>
        <input class="editable" name="family_contact_number[]" disabled>

        <label>Address</label>
        <input class="editable" name="family_address[]" disabled>

        <label>Emergency</label>
        <select class="editable" name="family_emergency[]" disabled>
            <option value="">Select</option>
            <option value="Yes">Yes</option>
            <option value="No">No</option>
        </select>
        <hr>
    `;

    c.appendChild(d);
}

</script>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Employee Edit (UI Only)</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:Segoe UI;background:#f4f6f9;display:flex;height:100vh;}

.sidebar{width:260px;background:#145a32;color:#fff;display:flex;flex-direction:column;}
.sidebar-header{padding:20px;font-size:20px;font-weight:bold;}
.sidebar a{padding:14px 20px;color:white;text-decoration:none;display:block;}
.sidebar a:hover{background:rgba(255,255,255,0.1);}

.main{flex:1;display:flex;flex-direction:column;overflow:auto;}

.header{
height:70px;background:white;
display:flex;justify-content:space-between;
align-items:center;padding:0 30px;
box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.page-title{font-weight:600;color:#145a32;}
.user-badge{background:#ecf0f1;padding:6px 12px;border-radius:20px;}

.btn{
background:#27ae60;border:none;color:white;
padding:10px 16px;border-radius:8px;cursor:pointer;
}

.content{padding:30px;}

.card{
background:white;padding:25px;
border-radius:16px;
box-shadow:0 5px 15px rgba(0,0,0,0.05);
max-width:900px;
margin:auto;
}

.compact-grid{
display:grid;
grid-template-columns:repeat(2,1fr);
gap:15px;
}

.form-group{display:flex;flex-direction:column;}

label{
font-size:12px;font-weight:600;color:#145a32;margin-bottom:4px;
}

input,select{
padding:8px;border:1px solid #ccc;border-radius:6px;font-size:13px;
width:100%;
}

.full-width{grid-column:1 / -1;}

.dropdown-section{
margin-top:15px;border:1px solid #e0e0e0;border-radius:10px;overflow:hidden;
}

.dropdown-header{
background:#145a32;color:white;padding:12px;cursor:pointer;
}

.dropdown-content{display:none;padding:15px;background:#fafafa;}
.dropdown-section.active .dropdown-content{display:block;}

.profile-pic{
width:120px;height:120px;border-radius:50%;
object-fit:cover;border:3px solid #145a32;
margin-bottom:10px;
}

.profile-container{text-align:center;margin-bottom:20px;}
</style>

<script>
function toggleDropdown(id){
    document.getElementById(id).classList.toggle("active");
}

function addSkill(){
    let c = document.getElementById("skillsContainer");
    let d = document.createElement("div");
    d.innerHTML = `
        <label>Skill Name</label>
        <input name="skills[]">
        <label>Skill Level</label>
        <select name="skill_level[]">
            <option>Beginner</option>
            <option>Intermediate</option>
            <option>Advanced</option>
            <option>Expert</option>
        </select>
        <hr>
    `;
    c.appendChild(d);
}

function addFamilyContact(){
    let c = document.getElementById("familyContainer");
    let d = document.createElement("div");
    d.innerHTML = `
        <label>Name</label>
        <input name="family_name[]">
        <label>Relationship</label>
        <input name="family_relation[]">
        <label>Contact</label>
        <input name="family_contact[]">
        <hr>
    `;
    c.appendChild(d);
}
</script>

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
<div class="page-title">Admin Employee UI (No DB)</div>
<div class="user-badge"><?= e($user['username']) ?></div>
</div>

<div class="content">

<div class="card">

<!-- PROFILE -->
<div class="profile-container">
<img src="https://via.placeholder.com/120" class="profile-pic">
<h3><?= e($fullName) ?></h3>
</div>

<!-- MAIN GRID -->
<div class="compact-grid">

<div class="form-group"><label>First Name</label><input value="<?= e($user['first_name']) ?>"></div>
<div class="form-group"><label>Middle Name</label><input value="<?= e($user['middle_name']) ?>"></div>
<div class="form-group"><label>Last Name</label><input value="<?= e($user['last_name']) ?>"></div>
<div class="form-group"><label>Suffix</label><input value="<?= e($user['suffix']) ?>"></div>

<div class="form-group"><label>Email</label><input value="<?= e($user['email']) ?>"></div>
<div class="form-group"><label>Phone</label><input value="<?= e($user['phone']) ?>"></div>

<div class="form-group"><label>Civil Status</label><input value="<?= e($user['civil_status']) ?>"></div>
<div class="form-group"><label>Nationality</label><input value="<?= e($user['nationality']) ?>"></div>

<div class="form-group"><label>Position</label><input value="<?= e($user['position']) ?>"></div>
<div class="form-group"><label>District</label><input value="<?= e($user['district']) ?>"></div>

<div class="form-group"><label>Birthday</label><input type="date" value="<?= e($user['birthday']) ?>"></div>
<div class="form-group"><label>Date Employed</label><input type="date" value="<?= e($user['date_employed']) ?>"></div>

</div>

<!-- ADDRESS -->
<div class="form-group full-width">
<label>Address</label>
<input value="<?= e($user['address']) ?>">
</div>

<!-- SKILLS -->
<div class="dropdown-section" id="skills">
<div class="dropdown-header" onclick="toggleDropdown('skills')">Skills</div>
<div class="dropdown-content" id="skillsContainer"></div>
<button type="button" class="btn" onclick="addSkill()">Add Skill</button>
</div>

<!-- EDUCATION -->
<div class="dropdown-section" id="edu">
<div class="dropdown-header" onclick="toggleDropdown('edu')">Education</div>
<div class="dropdown-content">
<input placeholder="Primary School">
<input type="date">
<input placeholder="Secondary School">
<input type="date">
<input placeholder="Tertiary School">
<input placeholder="Course">
<input type="date">
</div>
</div>

<!-- FAMILY -->
<div class="dropdown-section" id="fam">
<div class="dropdown-header" onclick="toggleDropdown('fam')">Family Contact</div>
<div class="dropdown-content" id="familyContainer"></div>
<button type="button" class="btn" onclick="addFamilyContact()">Add Family</button>
</div>

<!-- TRAININGS -->
<div class="dropdown-section" id="train">
<div class="dropdown-header" onclick="toggleDropdown('train')">Trainings & Seminars</div>
<div class="dropdown-content">
<input placeholder="Training Title">
<input type="file">
</div>
</div>

<!-- DOCUMENTS -->
<div class="dropdown-section" id="doc">
<div class="dropdown-header" onclick="toggleDropdown('doc')">Personal Documents</div>
<div class="dropdown-content">
<input placeholder="Document Title">
<input type="file">
</div>
</div>

</div>
</div>

</div>

</body>
</html>