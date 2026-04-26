<?php
session_start();

// DATABASE CONNECTION
$host = 'localhost';
$dbname = 'ormecore';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$warning_message = "";

// HANDLE FORM SUBMISSION
if ($_POST && isset($_POST['submit_application']))
   { $form_data = $_POST;
  $required_docs = ['resume_cv', 'cover_letter', 'transcript_tor', 'diploma'];

  $missing_docs = [];

  foreach ($required_docs as $doc) {
      if (!isset($_FILES[$doc]) || $_FILES[$doc]['error'] !== UPLOAD_ERR_OK) {
          $missing_docs[] = $doc;
      }
  }

  // ✅ ONLY CHANGE HERE (NO THROW ERROR ANYMORE)
  if (!empty($missing_docs)) {
      $warning_message = "⚠️ Missing required documents: " . implode(", ", $missing_docs) . ". Submission cannot continue.";
  } else {

    try {
        $pdo->beginTransaction();

        // INSERT APPLICANT
        $stmt = $pdo->prepare("
        INSERT INTO applicants (
            full_name, email, phone, date_of_birth, gender,
            civil_status, nationality, position_applying, address, skills,
            emergency_contact_name, emergency_contact_phone
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $_POST['full_name'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['date_of_birth'],
            $_POST['gender'],
            $_POST['civil_status'],
            $_POST['nationality'],
            $_POST['position_applying'],
            $_POST['address'],
            $_POST['skills'],
            $_POST['emergency_contact_name'],
            $_POST['emergency_contact_phone']
        ]);

        $applicant_id = $pdo->lastInsertId();

        // SAVE EXPERIENCES (optional table: experiences)
        if (!empty($_POST['job_title'])) {
            $expStmt = $pdo->prepare("
                INSERT INTO experiences 
                (applicant_id, job_title, company_name, start_date, end_date, description)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($_POST['job_title'] as $i => $job) {
                $expStmt->execute([
                    $applicant_id,
                    $job,
                    $_POST['company_name'][$i],
                    $_POST['start_date'][$i],
                    $_POST['end_date'][$i],
                    $_POST['description'][$i]
                ]);
            }
        }

        // CREATE UPLOAD FOLDER
        $upload_dir = "uploads/applicants/{$applicant_id}/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // FILE UPLOADS
        $document_types = ['resume_cv', 'cover_letter', 'transcript_tor', 'diploma', 'certificates'];

        foreach ($document_types as $type) {
            if (isset($_FILES[$type]) && $_FILES[$type]['error'] === UPLOAD_ERR_OK) {

                $file_name = $_FILES[$type]['name'];
                $file_tmp = $_FILES[$type]['tmp_name'];
                $file_path = $upload_dir . time() . '_' . $file_name;

                if (move_uploaded_file($file_tmp, $file_path)) {

                    $stmt = $pdo->prepare("
                        INSERT INTO documents 
                        (applicant_id, document_type, file_name, file_path, file_size, mime_type)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $applicant_id,
                        $type,
                        $file_name,
                        $file_path,
                        $_FILES[$type]['size'] / 1024,
                        $_FILES[$type]['type']
                    ]);
                }
            }
        }

        $pdo->commit();

        echo "<script>alert('✅ Application Submitted! ID: {$applicant_id}');</script>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<script>alert('❌ Error: ".$e->getMessage()."');</script>";
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ORMECO Online Application</title>

<style>
:root {
  --green: #1b5e20;
  --dark-green: #145a32;
  --bg: #e6f2e6;
}

* {
  margin:0;
  padding:0;
  box-sizing:border-box;
  font-family:'Segoe UI', sans-serif;
}

body {
  background: var(--bg);
  display:flex;
  justify-content:center;
  padding:20px;
}

.wrapper {
  display:flex;
  max-width:1200px;
  width:100%;
  background:#fff;
  border-radius:15px;
  overflow:hidden;
  box-shadow:0 10px 30px rgba(0,0,0,0.2);
}

/* LEFT PANEL */
.left {
  flex:1;
  background: var(--green);
  color:white;
  display:flex;
  justify-content:center;
  align-items:center;
  flex-direction:column;
  padding:20px;
}

/* OVAL LOGO */
.left img {
  width:140px;
  height:140px;
  object-fit:cover;
  border-radius:50%;
  border:3px solid white;
  margin-bottom:15px;
}

.right {
  flex:2;
  padding:40px;
}

.section-title {
  font-size:18px;
  font-weight:bold;
  margin:20px 0 10px;
  color:var(--green);
}

.grid {
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
  gap:15px;
}

label {
  margin-bottom:5px;
  font-weight:600;
  color:#145a32;
}

.input {
  width:100%;
  padding:12px;
  border-radius:8px;
  border:1px solid #ccc;
}

textarea.input {
  min-height:80px;
}

.btn {
  margin-top:20px;
  padding:15px;
  width:100%;
  border:none;
  border-radius:10px;
  background:var(--green);
  color:white;
  font-size:16px;
  cursor:pointer;
  text-align:center;
}

.btn.secondary {
  background:#ccc;
  color:#000;
}

a.btn {
  text-decoration:none;
  display:block;
}

.position-btn {
  padding:12px;
  border:none;
  border-radius:8px;
  background:var(--green);
  color:white;
  cursor:pointer;
}

.office-panel {
  display:none;
  margin-top:15px;
  border:1px solid #ccc;
  padding:10px;
}

.office-panel.active {
  display:block;
}

.select-pos-btn {
  display:block;
  margin-top:8px;
  padding:10px;
  width:100%;
}

#skillsBox {
  display:flex;
  flex-wrap:wrap;
  gap:5px;
  margin-top:5px;
}

.skill-tag {
  background:#1b5e20;
  color:white;
  padding:5px 10px;
  border-radius:20px;
  font-size:12px;
}
</style>
</head>

<body>

<div class="wrapper">

<div class="left">
    <img src="ORMECO.png">
    <h2>Apply to ORMECO</h2>
    <p>Online Application System</p>
</div>

<div class="right">

<!-- ✅ WARNING MESSAGE (ADDED ONLY DISPLAY, NO STRUCTURE CHANGE) -->
<?php if (!empty($warning_message)): ?>
    <div style="background:#ffe0e0;color:#a10000;padding:12px;border-radius:8px;margin-bottom:15px;">
        <?= $warning_message ?>
    </div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="submit_application" value="1">

<!-- (REST OF YOUR ORIGINAL HTML REMAINS EXACTLY THE SAME) -->

<div class="section-title">Personal Information</div>

<div class="grid">
  <div>
    <label>Full Name *</label>
    <input type="text" name="full_name" placeholder="Last Name, First Name MI." class="input" required>
  </div>

  <div>
    <label>Email *</label>
    <input type="email" name="email" placeholder="Email" class="input" required>
  </div>

  <div>
    <label>Phone *</label>
    <input type="text" name="phone" placeholder="Phone number" class="input" required>
  </div>

  <div>
    <label>Date of Birth *</label>
    <input type="date" name="date_of_birth" class="input" required>
  </div>

  <div>
    <label>Gender *</label>
    <select name="gender" class="input" required>
      <option value="">Select</option>
      <option>Male</option>
      <option>Female</option>
    </select>
  </div>

  <div>
    <label>Civil Status *</label>
    <select name="civil_status" class="input">
      <option value="">Select</option>
      <option>Single</option>
      <option>Married</option>
      <option>Divorced</option>
      <option>Widowed</option>
    </select>
  </div>

  <div>
    <label>Nationality</label>
    <input type="text" name="nationality" placeholder="e.g. Filipino, American, etc." class="input">
  </div>

  <div>
  <label>Position Applying *</label>

  <select name="position_applying" class="input" required>
    <option value="">-- Select Available Position --</option>
    <option value="Office of the General Manager">Office of the General Manager</option>
    <option value="Coorporate Planning Department">Coorporate Planning Department</option>
    <option value="Finance Services Department">Finance Services Department</option>
    <option value="Internal Audit Department">Internal Audit Department</option>
    <option value="Technical Services Department">Technical Services Department</option>
    <option value="Institutional Services Department">Institutional Services Department</option>
    <option value="Power Generation Department">Power Generation Department</option>
    <option value="Area Services Department">Area Services Department</option>
  </select>
</div>
</div>

<div class="section-title">Address *</div>
<input type="text" name="address" placeholder="Enter your complete address" class="input">

<div class="section-title">Skills</div>
<div>
<label>Skills (Press Enter)</label>
<div id="skillsBox"></div>
<input id="skillInput" class="input" placeholder="Type skill and press Enter">
<input type="hidden" name="skills" id="skillsInput">
</div>

<div class="section-title">Emergency Contact</div>

<div class="grid">

  <div>
    <label>Contact Name *</label>
    <input type="text" name="emergency_contact_name" class="input" placeholder="Full name" required>
  </div>

  <div>
    <label>Contact Number *</label>
    <input type="text" name="emergency_contact_phone" class="input" placeholder="Phone number" required>
  </div>

</div>

<div class="section-title">Work Experience (Optional)</div>

<div id="experienceContainer"></div>

<button type="button" onclick="addExperience()" class="btn secondary">
➕ Add Experience
</button>

<div class="section-title">Documents</div>

<div class="grid">
<div>
  <label>Resume *</label>
  <input type="file" name="resume_cv">
</div>

<div>
  <label>Application Letter *</label>
  <input type="file" name="cover_letter">
</div>

<div>
  <label>Transcript of Request *</label>
  <input type="file" name="transcript_tor">
</div>

<div>
  <label>Diploma *</label>
  <input type="file" name="diploma">
</div>

<div>
  <label>Certificates (Optional)</label>
  <input type="file" name="certificates">
</div>
</div>

<button class="btn">Submit Application</button>

<a href="index.php" class="btn secondary">← Back to Home</a>

</form>

</div>
</div>

<script>
let experienceCount = 0;

function addExperience(){
  const container = document.getElementById("experienceContainer");

  const div = document.createElement("div");

  div.innerHTML = `
    <div class="grid" style="margin-top:10px;">
      <input type="text" name="job_title[]" placeholder="Job Title" class="input">
      <input type="text" name="company_name[]" placeholder="Company" class="input">
      <input type="month" name="start_date[]" class="input">
      <input type="month" name="end_date[]" class="input">
      <textarea name="description[]" placeholder="Describe your role..." class="input"></textarea>
    </div>
  `;

  container.appendChild(div);
}
</script>

</body>
</html>