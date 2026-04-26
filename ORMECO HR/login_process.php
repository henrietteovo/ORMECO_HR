<?php
session_start();

// DB CONNECTION
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "ormecore";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// GET INPUT
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Save username for sticky input
$_SESSION['old_username'] = $username;

// Validate empty fields
if (empty($username) || empty($password)) {
    $_SESSION['error_message'] = "Please fill in all fields.";
    header("Location: login.php");
    exit();
}

// QUERY USER
$sql = "SELECT user_id, username, password_hash, role 
        FROM users 
        WHERE username = ? 
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {

    $user = $result->fetch_assoc();

    // VERIFY PASSWORD
    if (password_verify($password, $user['password_hash'])) {

        // SUCCESS LOGIN
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // CLEAR OLD INPUT
        unset($_SESSION['old_username']);

        // ✅ ROLE-BASED REDIRECT
        if ($user['role'] === 'HR') {
            header("Location: hr_dash.php");
        } else {
            header("Location: emp_dash.php"); // 👈 create this page
        }
        exit();

    } else {
        $_SESSION['error_message'] = "Incorrect password.";
        header("Location: login.php");
        exit();
    }

} else {
    $_SESSION['error_message'] = "User not found.";
    header("Location: login.php");
    exit();
}

$stmt->close();
$conn->close();
?>