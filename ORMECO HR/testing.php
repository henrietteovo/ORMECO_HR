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

/* =======================
   FETCH USER PROFILE
======================= */
$sql = "
SELECT 
    u.user_id,
    u.username,
    e.*
FROM users u
LEFT JOIN employee_profiles e 
ON u.user_id = e.user_id
WHERE u.username = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found.");
}

$user_id = $user['user_id'];

/* =======================
   FETCH OTHER TABLES
======================= */
$skills = $conn->query("SELECT * FROM employee_skills WHERE user_id=$user_id")->fetch_all(MYSQLI_ASSOC);
$family = $conn->query("SELECT * FROM employee_family_contacts WHERE user_id=$user_id")->fetch_all(MYSQLI_ASSOC);
$education = $conn->query("SELECT * FROM employee_education WHERE user_id=$user_id")->fetch_assoc();

/* =======================
   SAVE
======================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* FILE UPLOAD */
    $photoName = $user['photo'];

    if (!empty($_FILES['photo']['name'])) {
        $photoName = time() . "_" . $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/" . $photoName);
    }

    /* =======================
       UPDATE PROFILE
    ======================= */
    $stmt = $conn->prepare("
        UPDATE employee_profiles 
        SET 
            first_name=?, middle_name=?, last_name=?, suffix=?,
            phone=?, address=?, birthday=?, civil_status=?, nationality=?,
            date_employed=?, photo=?
        WHERE user_id=?
    ");

    $stmt->bind_param(
        "sssssssssssi",
        $_POST['first_name'],
        $_POST['middle_name'],
        $_POST['last_name'],
        $_POST['suffix'],
        $_POST['phone'],
        $_POST['address'],
        $_POST['birthday'],
        $_POST['civil_status'],
        $_POST['nationality'],
        $_POST['date_employed'],
        $photoName,
        $user_id
    );

    $stmt->execute();

    /* =======================
       SAVE SKILLS
    ======================= */
    $conn->query("DELETE FROM employee_skills WHERE user_id=$user_id");

    if (!empty($_POST['skills'])) {
        $stmtSkill = $conn->prepare("
            INSERT INTO employee_skills (user_id, skill_name, skill_level)
            VALUES (?, ?, ?)
        ");

        foreach ($_POST['skills'] as $i => $skill) {
            if (trim($skill) == '') continue;

            $level = $_POST['skill_level'][$i] ?? 'Beginner';

            $stmtSkill->bind_param("iss", $user_id, $skill, $level);
            $stmtSkill->execute();
        }
    }

    /* =======================
       SAVE FAMILY CONTACTS
    ======================= */
    $conn->query("DELETE FROM employee_family_contacts WHERE user_id=$user_id");

    if (!empty($_POST['family_contact_person'])) {
        $stmtFam = $conn->prepare("
            INSERT INTO employee_family_contacts 
            (user_id, name, relationship, phone, address, is_emergency)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($_POST['family_contact_person'] as $i => $name) {
            if (trim($name) == '') continue;

            $stmtFam->bind_param(
                "issssi",
                $user_id,
                $name,
                $_POST['family_relationship'][$i],
                $_POST['family_contact_number'][$i],
                $_POST['family_address'][$i],
                $_POST['family_emergency'][$i]
            );

            $stmtFam->execute();
        }
    }

    /* =======================
       SAVE EDUCATION
    ======================= */
    $conn->query("DELETE FROM employee_education WHERE user_id=$user_id");

    $stmtEdu = $conn->prepare("
        INSERT INTO employee_education 
        (user_id, primary_school, secondary_school, tertiary_school, course)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmtEdu->bind_param(
        "issss",
        $user_id,
        $_POST['primary_school'],
        $_POST['secondary_school'],
        $_POST['tertiary_school'],
        $_POST['tertiary_course']
    );

    $stmtEdu->execute();

    $_SESSION['success'] = "Profile updated successfully!";
    header("Location: hr_info.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>HR Profile</title>

<style>
body{font-family:Segoe UI;background:#f4f6f9;display:flex;}
.sidebar{width:260px;background:#145a32;color:#fff;}
.sidebar a{display:block;padding:12px;color:white;text-decoration:none;}
.main{flex:1;padding:20px;}
.card{background:#fff;padding:20px;border-radius:10px;}
input,select{padding:8px;width:100%;margin:5px 0;}
.btn{background:#27ae60;color:white;padding:10px;border:none;cursor:pointer;}
.file-hide{display:none;}
</style>

<script>
function toggleEdit(){
    let inputs = document.querySelectorAll(".editable");
    let saveBtn = document.getElementById("saveBtn");

    let isDisabled = inputs[0].disabled;

    inputs.forEach(i => i.disabled = !isDisabled);

    document.querySelectorAll(".file-hide").forEach(e=>{
        e.style.display = isDisabled ? "block" : "none";
    });

    saveBtn.style.display = isDisabled ? "block" : "none";
}

function addSkill(){
    let container = document.getElementById("skillsContainer");
    let div = document.createElement("div");

    div.innerHTML = `
        <input name="skills[]" class="editable" disabled>
        <select name="skill_level[]" class="editable" disabled>
            <option>Beginner</option>
            <option>Intermediate</option>
            <option>Advanced</option>
            <option>Expert</option>
        </select>
        <hr>
    `;
    container.appendChild(div);
}
</script>

</head>

<body>

<div class="sidebar">
<a href="hr_dash.php">Dashboard</a>
<a href="hr_info.php">Profile</a>
</div>

<div class="main">

<h2>Profile</h2>
<button class="btn" onclick="toggleEdit()">Edit</button>

<div class="card">

<?php if(isset($_SESSION['success'])): ?>
<p style="color:green"><?= e($_SESSION['success']); unset($_SESSION['success']); ?></p>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<input class="editable" name="first_name" value="<?= e($user['first_name']) ?>" disabled>
<input class="editable" name="middle_name" value="<?= e($user['middle_name']) ?>" disabled>
<input class="editable" name="last_name" value="<?= e($user['last_name']) ?>" disabled>
<input class="editable" name="phone" value="<?= e($user['phone']) ?>" disabled>
<input class="editable" name="address" value="<?= e($user['address']) ?>" disabled>

<input type="file" name="photo" class="file-hide">

<h3>Skills</h3>
<div id="skillsContainer"></div>
<button type="button" class="btn" onclick="addSkill()">Add Skill</button>

<button id="saveBtn" type="submit" class="btn" style="display:none;margin-top:10px;">
Save Changes
</button>

</form>

</div>
</div>

</body>
</html>