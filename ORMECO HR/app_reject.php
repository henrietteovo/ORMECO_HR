<?php
session_start();

$conn = new mysqli("localhost", "root", "", "ormeco_system");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Get applicant ID
if (!isset($_GET['id'])) {
    header("Location: recruitment.php");
    exit();
}

$id = intval($_GET['id']);

// Update status to rejected
$stmt = $conn->prepare("UPDATE applicants SET status = 'rejected' WHERE applicant_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$stmt->close();
$conn->close();

// Redirect back
header("Location: recruitment.php");
exit();
?>