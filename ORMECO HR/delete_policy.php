<?php include 'auth_check.php'; ?>

<?php
$pdo = new PDO("mysql:host=localhost;dbname=ormeco_system;charset=utf8", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$id = $_GET['id'] ?? 0;

if ($id) {
    $stmt = $pdo->prepare("DELETE FROM policies WHERE id = ?");
    $stmt->execute([$id]);
}

header("Location: quickdash.php");
exit();
?>