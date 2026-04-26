<?php include 'auth_check.php'; ?>

<?php
$pdo = new PDO("mysql:host=localhost;dbname=ormeco_system;charset=utf8", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM policies WHERE id = ?");
$stmt->execute([$id]);
$policy = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$policy) {
    die("Policy not found.");
}

$links = json_decode($policy['links'], true);

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $policy_num  = $_POST['policy_num'];
    $title       = $_POST['title'];
    $description = $_POST['description'];
    $links       = $_POST['links'] ?? [];

    $links_json = json_encode(array_filter($links));

    $stmt = $pdo->prepare("
        UPDATE policies 
        SET policy_num=?, title=?, description=?, links=? 
        WHERE id=?
    ");

    $stmt->execute([
        $policy_num,
        $title,
        $description,
        $links_json,
        $id
    ]);

    $message = "Updated successfully!";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Edit Policy</title>
</head>
<body style="font-family:Arial; background:#f4f6f9; padding:30px;">

<h2>Edit Policy</h2>

<?php if ($message): ?>
<p style="color:green;"><?= $message ?></p>
<?php endif; ?>

<form method="POST">

    <input name="policy_num" value="<?= htmlspecialchars($policy['policy_num']) ?>" required><br><br>

    <input name="title" value="<?= htmlspecialchars($policy['title']) ?>" required><br><br>

    <textarea name="description"><?= htmlspecialchars($policy['description']) ?></textarea><br><br>

    <label>Links</label><br>

    <?php if (!empty($links)): ?>
        <?php foreach ($links as $l): ?>
            <input type="text" name="links[]" value="<?= htmlspecialchars($l) ?>"><br>
        <?php endforeach; ?>
    <?php else: ?>
        <input type="text" name="links[]"><br>
    <?php endif; ?>

    <button type="submit">Update</button>

</form>

</body>
</html>