<?php
$conn = new PDO("mysql:host=localhost;dbname=ormeco_system", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$status = null;
$displayStatus = null;
$color = null;
$data = null;

if (isset($_POST['tracking_code'])) {
    $code = trim($_POST['tracking_code']);

    $stmt = $conn->prepare("SELECT * FROM applicants WHERE tracking_code = ?");
    $stmt->execute([$code]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        $status = strtolower(trim($data['status'] ?? ''));

        if ($status === "approved") {
            $displayStatus = "APPROVED";
            $color = "green";
        } elseif ($status === "rejected") {
            $displayStatus = "REJECTED";
            $color = "red";
        } elseif ($status === "pending") {
            $displayStatus = "PENDING";
            $color = "orange";
        } else {
            $displayStatus = "NOT SET";
            $color = "gray";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Track Application</title>

<style>
body {
    font-family: Arial;
    background:#e6f2e6;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}

.box {
    background:white;
    padding:30px;
    border-radius:12px;
    width:400px;
    box-shadow:0 10px 25px rgba(0,0,0,0.2);
}

input {
    width:100%;
    padding:12px;
    margin-top:10px;
    border-radius:8px;
    border:1px solid #ccc;
}

button {
    width:100%;
    margin-top:10px;
    padding:12px;
    background:#1b5e20;
    color:white;
    border:none;
    border-radius:8px;
    cursor:pointer;
}

a.btn.secondary {
    display:block;
    text-align:center;
    margin-top:10px;
    padding:12px;
    background:#ccc;
    color:#000;
    border-radius:8px;
    text-decoration:none;
}

.status {
    margin-top:20px;
    padding:15px;
    background:#f0f7f0;
    border-left:6px solid #1b5e20;
    border-radius:8px;
}
</style>

</head>
<body>

<div class="box">
    <h2>Track Your Application</h2>

    <form method="POST">
        <input type="text" name="tracking_code" placeholder="Enter Tracking Code" required>
        <button type="submit">Check Status</button>
        <a href="index.php" class="btn secondary">Back to Home Page</a>
    </form>

    <?php if ($data): ?>
        <div class="status" style="border-left-color:<?= $color ?>;">
            <p><b>Name:</b> <?= htmlspecialchars($data['first_name'] . " " . $data['last_name']) ?></p>
            <p><b>Status:</b> <span style="color:<?= $color ?>; font-weight:bold;">
                <?= $displayStatus ?>
            </span></p>
        </div>

    <?php elseif (isset($_POST['tracking_code'])): ?>
        <div class="status" style="border-left-color:red;">
            <b>No application found for this tracking code.</b>
        </div>
    <?php endif; ?>

</div>

</body>
</html>