<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = "localhost";
$dbname = "ormeco_system";
$dbuser = "root";
$dbpass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// Check if id is provided
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Delete the record
    $stmt = $pdo->prepare("DELETE FROM policy WHERE id = ?");
    $stmt->execute([$id]);

    // 🔄 Renumber IDs after delete
    $pdo->exec("SET @count = 0");
    $pdo->exec("UPDATE policy SET id = (@count := @count + 1) ORDER BY id");
    $pdo->exec("ALTER TABLE policy AUTO_INCREMENT = 1");
}

// Redirect back
header("Location: index.php");
exit();
?>

