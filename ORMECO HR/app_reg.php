<?php
session_start();

// ================= DATABASE CONNECTION =================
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

// ================= HANDLE FORM =================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // INPUTS
    $first_name = $_POST['first_name'] ?? '';
    $middle_name = $_POST['middle_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $suffix = $_POST['suffix'] ?? '';
    $age = $_POST['age'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $position = $_POST['selected_position'] ?? '';
    $address = $_POST['address'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';

    // TRACKING CODE
    $tracking_code = "APP-" . date("Y") . "-" . rand(10000, 99999);

    // STATUS
    $status = "Pending";

    // ================= UPLOAD FOLDER =================
    $uploadDir = "uploads/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // ================= RESUME =================
    $resumePath = null;
    if (!empty($_FILES['resume']['name'])) {
        $resumePath = $uploadDir . time() . "_resume_" . basename($_FILES["resume"]["name"]);
        move_uploaded_file($_FILES["resume"]["tmp_name"], $resumePath);
    }

    // ================= APPLICATION LETTER =================
    $letterPath = null;
    if (!empty($_FILES['application_letter']['name'])) {
        $letterPath = $uploadDir . time() . "_letter_" . basename($_FILES["application_letter"]["name"]);
        move_uploaded_file($_FILES["application_letter"]["tmp_name"], $letterPath);
    }

    // ================= INSERT INTO applicants TABLE =================
    $sql = "INSERT INTO applicants
        (tracking_code, first_name, middle_name, last_name, suffix, age, gender, position, address, email, phone, status, resume, application_letter, created_at)
        VALUES
        (:tracking_code, :first_name, :middle_name, :last_name, :suffix, :age, :gender, :position, :address, :email, :phone, :status, :resume, :application_letter, NOW())";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":tracking_code" => $tracking_code,
        ":first_name" => $first_name,
        ":middle_name" => $middle_name,
        ":last_name" => $last_name,
        ":suffix" => $suffix,
        ":age" => $age,
        ":gender" => $gender,
        ":position" => $position,
        ":address" => $address,
        ":email" => $email,
        ":phone" => $phone,
        ":status" => $status,
        ":resume" => $resumePath,
        ":application_letter" => $letterPath
    ]);

    // ================= SUCCESS =================
    echo "<script>
        alert('Application submitted successfully! Tracking Code: $tracking_code');
        window.location.href = 'index.php';
    </script>";
    exit();
}
?>