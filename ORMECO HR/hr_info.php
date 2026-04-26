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

$username = $_SESSION['username'];

function e($value) {
    return htmlspecialchars($value ?? '');
}

/* ================= FETCH USER ================= */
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
    e.photo

FROM users u
LEFT JOIN employee_profiles e ON u.user_id = e.user_id
WHERE u.username = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* IMPORTANT FIX */
if (!$user || !isset($user['user_id'])) {
    die("User not found.");
}

$user_id = (int)$user['user_id'];

/* ================= SAVE ================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* ================= PROFILE (FIXED UPSERT) ================= */

    $check = $conn->prepare("SELECT user_id FROM employee_profiles WHERE user_id=?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc();

    if ($exists) {

        // UPDATE
        $stmt = $conn->prepare("
            UPDATE employee_profiles 
            SET first_name=?, middle_name=?, last_name=?, suffix=?,
                email=?, phone=?, address=?,
                birthday=?, civil_status=?, nationality=?, date_employed=?
            WHERE user_id=?
        ");

        $stmt->bind_param(
            "sssssssssssi",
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
            $user_id
        );

        $stmt->execute();

    } else {

        // INSERT (THIS FIXES YOUR MAIN ISSUE)
        $stmt = $conn->prepare("
            INSERT INTO employee_profiles
            (user_id, first_name, middle_name, last_name, suffix,
             email, phone, address, birthday, civil_status,
             nationality, date_employed)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "isssssssssss",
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
            $_POST['date_employed']
        );

        $stmt->execute();
    }

    /* ================= PHOTO ================= */
    if (!empty($_FILES['photo']['name'])) {

        $fileName = time() . "_" . basename($_FILES['photo']['name']);
        move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/" . $fileName);

        $stmt = $conn->prepare("UPDATE employee_profiles SET photo=? WHERE user_id=?");
        $stmt->bind_param("si", $fileName, $user_id);
        $stmt->execute();
    }

    /* ================= SKILLS ================= */
    $conn->query("DELETE FROM employee_skills WHERE user_id=" . $user_id);

    if (!empty($_POST['skills'])) {
        foreach ($_POST['skills'] as $i => $skill) {

            $skill = trim($skill);
            if ($skill === "") continue;

            $level = $_POST['skill_level'][$i] ?? '';

            $stmt = $conn->prepare("
                INSERT INTO employee_skills (user_id, skill_name, skill_level)
                VALUES (?, ?, ?)
            ");

            $stmt->bind_param("iss", $user_id, $skill, $level);
            $stmt->execute();
        }
    }

    /* ================= FAMILY CONTACT ================= */
    $conn->query("DELETE FROM employee_family_contacts WHERE user_id=" . $user_id);

    if (!empty($_POST['family_contact_person'])) {
        foreach ($_POST['family_contact_person'] as $i => $name) {

            $name = trim($name);
            if ($name === "") continue;

            $stmt = $conn->prepare("
                INSERT INTO employee_family_contacts
                (user_id, name, relationship, contact_number, address, emergency)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "isssss",
                $user_id,
                $name,
                $_POST['family_relationship'][$i] ?? '',
                $_POST['family_contact_number'][$i] ?? '',
                $_POST['family_address'][$i] ?? '',
                $_POST['family_emergency'][$i] ?? ''
            );

            $stmt->execute();
        }
    }

    /* ================= EDUCATION ================= */
    $conn->query("DELETE FROM employee_education WHERE user_id=" . $user_id);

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

    /* ================= TRAININGS ================= */
    $conn->query("DELETE FROM employee_trainings WHERE user_id=" . $user_id);

    if (!empty($_POST['training_title'])) {
        foreach ($_POST['training_title'] as $i => $title) {

            $title = trim($title);
            if ($title === "") continue;

            $file = "";

            if (!empty($_FILES['training_file']['name'][$i])) {
                $file = time() . "_" . $_FILES['training_file']['name'][$i];
                move_uploaded_file($_FILES['training_file']['tmp_name'][$i], "uploads/" . $file);
            }

            $stmt = $conn->prepare("
                INSERT INTO employee_trainings (user_id, title, file)
                VALUES (?, ?, ?)
            ");

            $stmt->bind_param("iss", $user_id, $title, $file);
            $stmt->execute();
        }
    }

    /* ================= DOCUMENTS ================= */
    $conn->query("DELETE FROM employee_documents WHERE user_id=" . $user_id);

    if (!empty($_POST['doc_title'])) {
        foreach ($_POST['doc_title'] as $i => $title) {

            $title = trim($title);
            if ($title === "") continue;

            $file = "";

            if (!empty($_FILES['doc_file']['name'][$i])) {
                $file = time() . "_" . $_FILES['doc_file']['name'][$i];
                move_uploaded_file($_FILES['doc_file']['tmp_name'][$i], "uploads/" . $file);
            }

            $stmt = $conn->prepare("
                INSERT INTO employee_documents (user_id, title, file)
                VALUES (?, ?, ?)
            ");

            $stmt->bind_param("iss", $user_id, $title, $file);
            $stmt->execute();
        }
    }

    $_SESSION['success'] = "Profile updated successfully!";
    header("Location: hr_info.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>HR Profile</title>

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

.success{
background:#2ecc71;color:white;
padding:10px;border-radius:8px;margin-bottom:15px;
}

.compact-grid{
display:grid;
grid-template-columns:repeat(2,1fr);
gap:15px;
margin-bottom:10px;
}

.form-group{display:flex;flex-direction:column;}

label{
font-size:12px;
font-weight:600;
color:#145a32;
margin-bottom:4px;
}

input,select{
padding:8px;
border:1px solid #ccc;
border-radius:6px;
font-size:13px;
width:100%;
}

.full-width{grid-column:1 / -1;}

.dropdown-section{
margin-top:15px;
border:1px solid #e0e0e0;
border-radius:10px;
overflow:hidden;
}

.dropdown-header{
background:#145a32;
color:white;
padding:12px;
cursor:pointer;
}

.dropdown-content{
display:none;
padding:15px;
background:#fafafa;
}

.dropdown-section.active .dropdown-content{
display:block;
}

.file-hide,.file-label-hide{display:none;}

.profile-pic {
width:120px;
height:120px;
border-radius:50%;
object-fit:cover;
border:3px solid #145a32;
margin-bottom:10px;
}

.profile-container {
text-align:center;
margin-bottom:20px;
}
</style>

<script>
function toggleEdit(){
    let inputs = document.querySelectorAll(".editable");
    let saveBtn = document.getElementById("saveBtn");

    let fileBoxes = document.querySelectorAll(".file-hide");
    let fileLabels = document.querySelectorAll(".file-label-hide");

    let isDisabled = inputs[0].disabled;

    inputs.forEach(i => i.disabled = !isDisabled);

    fileBoxes.forEach(f => f.style.display = isDisabled ? "block" : "none");
    fileLabels.forEach(l => l.style.display = isDisabled ? "block" : "none");

    saveBtn.style.display = isDisabled ? "block" : "none";
}

/* ================= FIX: DROPDOWN TOGGLE ================= */
function toggleDropdown(id) {
    let section = document.getElementById(id);

    if (!section) return;

    section.classList.toggle("active");
}
</script>
<script>

    
function toggleEdit(){
    let inputs = document.querySelectorAll(".editable");
    let saveBtn = document.getElementById("saveBtn");

    let fileBoxes = document.querySelectorAll(".file-hide");
    let fileLabels = document.querySelectorAll(".file-label-hide");

    let isDisabled = inputs[0].disabled;

    inputs.forEach(i => i.disabled = !isDisabled);

    fileBoxes.forEach(f => f.style.display = isDisabled ? "block" : "none");
    fileLabels.forEach(l => l.style.display = isDisabled ? "block" : "none");

    saveBtn.style.display = isDisabled ? "block" : "none";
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
<div class="page-title">Profile</div>

<div style="display:flex;gap:10px;align-items:center;">
<div class="user-badge">👤 <?= e($username) ?></div>
<button class="btn" onclick="toggleEdit()">Edit Profile</button>
<a href="logout.php" class="btn" style="background:#c0392b;">Logout</a>
</div>
</div>

<div class="content">
<div class="card">

<?php if(isset($_SESSION['success'])): ?>
<div class="success"><?= e($_SESSION['success']); unset($_SESSION['success']); ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<div class="profile-container">
<img src="<?= !empty($user['photo']) ? 'uploads/'.e($user['photo']) : 'https://via.placeholder.com/120' ?>" class="profile-pic">

<label class="file-label-hide">Choose Profile Picture</label>
<div class="file-hide">
<input type="file" name="photo">
</div>
</div>

<div class="compact-grid">

<div class="form-group">
<label>First Name</label>
<input class="editable" name="first_name" value="<?= e($user['first_name']) ?>" disabled>
</div>

<div class="form-group">
<label>Middle Name</label>
<input class="editable" name="middle_name" value="<?= e($user['middle_name']) ?>" disabled>
</div>

<div class="form-group">
<label>Last Name</label>
<input class="editable" name="last_name" value="<?= e($user['last_name']) ?>" disabled>
</div>

<div class="form-group">
<label>Suffix</label>
<input class="editable" name="suffix" value="<?= e($user['suffix']) ?>" disabled>
</div>

<div class="form-group">
<label>Email</label>
<input class="editable" name="email" value="<?= e($user['email']) ?>" disabled>
</div>

<div class="form-group">
<label>Phone</label>
<input class="editable" name="phone" value="<?= e($user['phone']) ?>" disabled>
</div>

<div class="form-group">
<label>Birthday</label>
<input type="date" class="editable" name="birthday" value="<?= e($user['birthday']) ?>" disabled>
</div>

<div class="form-group">
<label>Civil Status</label>
<select class="editable" name="civil_status" disabled>
    <option value="Single" <?= ($user['civil_status']=='Single')?'selected':'' ?>>Single</option>
    <option value="Married" <?= ($user['civil_status']=='Married')?'selected':'' ?>>Married</option>
    <option value="Widowed" <?= ($user['civil_status']=='Widowed')?'selected':'' ?>>Widowed</option>
    <option value="Divorced" <?= ($user['civil_status']=='Divorced')?'selected':'' ?>>Divorced</option>
</select>
</div>

<div class="form-group">
<label>Nationality</label>
<input class="editable" name="nationality" value="<?= e($user['nationality']) ?>" disabled>
</div>

<div class="form-group">
<label>Date Employed</label>
<input type="date" class="editable" name="date_employed" value="<?= e($user['date_employed']) ?>" disabled>
</div>

<div class="full-width">
<label>Address</label>
<input class="editable" name="address" value="<?= e($user['address']) ?>" disabled>
</div>

</div>

 <!-- ================= SKILLS SECTION ================= -->
<div class="dropdown-section" id="skills">
    <div class="dropdown-header" onclick="toggleDropdown('skills')">Skills</div>

    <div class="dropdown-content" id="skillsContainer">

        <!-- DEFAULT SKILL BLOCK -->
        <div class="skill-block">

            <label>Skill Name</label>
            <input class="editable" name="skills[]" disabled>

            <label>Skill Level</label>
            <select class="editable" name="skill_level[]" disabled>
                <option value="">Select Level</option>
                <option>Beginner</option>
                <option>Intermediate</option>
                <option>Advanced</option>
                <option>Expert</option>
            </select>

            <hr style="margin:15px 0;">
        </div>

    </div>

    <!-- ADD SKILL BUTTON (HIDDEN BY DEFAULT) -->
    <button type="button"
            class="btn"
            id="addSkillBtn"
            style="margin-top:10px; display:none;"
            onclick="addSkill()">
        + Add Another Skill
    </button>
</div>
<!-- EDUCATION --> <div class="dropdown-section" id="edu"> <div class="dropdown-header" onclick="toggleDropdown('edu')">Educational Background</div> <div class="dropdown-content"> <label>Primary School</label> <input class="editable" name="primary_school" disabled> <label>Date Graduated</label> <input type="date" class="editable" name="primary_grad" disabled> <label>Secondary School</label> <input class="editable" name="secondary_school" disabled> <label>Date Graduated</label> <input type="date" class="editable" name="secondary_grad" disabled> <label>Tertiary School</label> <input class="editable" name="tertiary_school" disabled> <label>Course</label> <input class="editable" name="tertiary_course" disabled> <label>Date Graduated</label> <input type="date" class="editable" name="tertiary_grad" disabled> </div> </div> <!-- ================= FAMILY CONTACT (FIXED ONLY) ================= -->
<div class="dropdown-section" id="fam">
    <div class="dropdown-header" onclick="toggleDropdown('fam')">Family Contact</div>

    <div class="dropdown-content" id="familyContainer">

        <!-- DEFAULT FAMILY CONTACT BLOCK -->
        <div class="family-block">

            <label>Contact Person Name</label>
            <input class="editable" name="family_contact_person[]" disabled>

            <label>Relationship</label>
            <select class="editable" name="family_relationship[]" disabled>
                <option value="">Select Relationship</option>
                <option>Father</option>
                <option>Mother</option>
                <option>Brother</option>
                <option>Sister</option>
                <option>Spouse</option>
                <option>Child</option>
                <option>Guardian</option>
                <option>Relative</option>
            </select>

            <label>Contact Number</label>
            <input class="editable" name="family_contact_number[]" disabled>

            <label>Address</label>
            <input class="editable" name="family_address[]" disabled>

            <label>Emergency Contact</label>
            <select class="editable" name="family_emergency[]" disabled>
                <option value="">Select</option>
                <option value="Yes">Yes</option>
                <option value="No">No</option>
            </select>

            <hr style="margin:15px 0;">
        </div>

    </div>

    <!-- ADD ANOTHER FAMILY CONTACT -->
<button type="button"
        class="btn"
        id="addFamilyBtn"
        style="margin-top:10px; display:none;"
        onclick="addFamilyContact()">
    + Add Another Family Contact
</button>
</div> <!-- TRAININGS --> <div class="dropdown-section" id="train"> <div class="dropdown-header" onclick="toggleDropdown('train')">Trainings & Seminars</div> <div class="dropdown-content"> <label>Title</label> <input class="editable" name="training_title[]" disabled> <label class="file-label-hide">Choose File</label> <div class="file-hide"> <input type="file" name="training_file[]"> </div> </div> </div> <!-- ✅ ADDED THIS (closes TRAININGS properly) --> <!-- DOCUMENTS --> <div class="dropdown-section" id="doc"> <div class="dropdown-header" onclick="toggleDropdown('doc')">Personal Documents</div> <div class="dropdown-content"> <label>Title</label> <input class="editable" name="doc_title[]" disabled> <label class="file-label-hide">Choose File</label> <div class="file-hide"> <input type="file" name="doc_file[]"> </div> </div> </div> <!-- ✅ ADDED THIS (closes DOCUMENTS properly) --> 
<button id="saveBtn" type="submit" class="btn" style="display:none;margin-top:15px;">
Save Changes
</button> </form> </div> </div> </div>
</div>

</div>
</div>
<!-- ✅ ADDRESS NOW ALIGNED -->


</div>

</form>




</body>
</html>