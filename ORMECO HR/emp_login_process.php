<?php
session_start();

// DB CONNECTION
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "ormeco_system";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ONLY process POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // save username for sticky input
    $_SESSION['old_username'] = $username;

    // GET USER (ONLY EMPLOYEE ACCOUNTS)
    $sql = "SELECT user_id, username, password_hash, role, first_name 
            FROM users 
            WHERE username = ? AND role = 'Employee'
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $user = $result->fetch_assoc();

        // VERIFY PASSWORD (hashed)
        if (password_verify($password, $user['password_hash'])) {

            // SUCCESS LOGIN
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['first_name'] = $user['first_name'];

            // CLEAR OLD INPUT
            unset($_SESSION['old_username']);

            // REDIRECT TO EMPLOYEE DASHBOARD
            header("Location: emp_dash.php");
            exit();

        } else {
            $_SESSION['error_message'] = "Incorrect password.";
            header("Location: login.php");
            exit();
        }

    } else {
        $_SESSION['error_message'] = "Invalid employee account or user not found.";
        header("Location: login.php");
        exit();
    }
}

$conn->close();
?>