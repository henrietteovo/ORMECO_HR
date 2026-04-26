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
?>

<!DOCTYPE html>
<html>
<head>
<title>View Policy</title>
<style>
body { font-family: Arial; background:#f4f6f9; padding:30px; }
.card { background:white; padding:20px; border-radius:12px; max-width:700px; }
h2 { color:#145a32; }
a.btn { display:inline-block; margin-top:10px; padding:10px; background:#145a32; color:white; text-decoration:none; border-radius:8px; }
</style>
</head>
<body>

<div class="card">
    <h2><?= htmlspecialchars($policy['policy_num']) ?> - <?= htmlspecialchars($policy['title']) ?></h2>

    <p><b>Type:</b> <?= htmlspecialchars($policy['type']) ?></p>
    <p><b>Description:</b><br><?= nl2br(htmlspecialchars($policy['description'])) ?></p>
    <p><b>Created:</b> <?= date("M d, Y", strtotime($policy['created_at'])) ?></p>

    <h3>Links</h3>
    <?php if (!empty($links)): ?>
        <ul>
            <?php foreach ($links as $l): ?>
                <li><a href="<?= htmlspecialchars($l) ?>" target="_blank"><?= htmlspecialchars($l) ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No links.</p>
    <?php endif; ?>

    <a class="btn" href="quickdash.php">Back</a>
</div>

</body>
</html>