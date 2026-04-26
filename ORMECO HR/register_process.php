<?php
session_start();

// DB CONNECTION
$conn = new mysqli("localhost", "root", "", "ormecore");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// INPUT
$username = trim($_POST['username']);
$password = $_POST['password'];
$role = $_POST['role'];

// VALIDATION
if (empty($username) || empty($password) || empty($role)) {
    $_SESSION['error'] = "All fields are required.";
    header("Location: register.php");
    exit();
}

// CHECK IF USER EXISTS
$check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $_SESSION['error'] = "Username already taken.";
    header("Location: register.php");
    exit();
}

// HASH PASSWORD
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// INSERT USER
$stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $username, $hashed_password, $role);

if ($stmt->execute()) {
    header("Location: login.php");
    exit();
} else {
    $_SESSION['error'] = "Registration failed.";
    header("Location: register.php");
    exit();
}

$stmt->close();
$conn->close();
?>