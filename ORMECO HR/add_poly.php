<?php include 'auth_check.php'; ?>

<?php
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

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $policy_num  = $_POST['policy_num'] ?? '';
    $title       = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $links       = $_POST['links'] ?? [];

    $links = array_filter($links);
    $links_json = json_encode($links);

    if ($policy_num && $title) {

        $sql = "INSERT INTO policies 
                (policy_num, title, description, links, type, created_at)
                VALUES 
                (:policy_num, :title, :description, :links, 'General', NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':policy_num'  => $policy_num,
            ':title'       => $title,
            ':description' => $description,
            ':links'       => $links_json
        ]);

        $message = "✅ Policy added successfully!";
    } else {
        $message = "❌ Policy Number and Title are required.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Policy</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', sans-serif;
    background: #f4f6f9;
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */
.sidebar {
    width: 260px;
    background: #145a32;
    color: #fff;
    display: flex;
    flex-direction: column;
}

.sidebar-header {
    padding: 20px;
    font-size: 20px;
    font-weight: bold;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.sidebar a {
    padding: 14px 20px;
    color: white;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: 0.2s;
}

.sidebar a:hover {
    background: rgba(255,255,255,0.1);
}

/* MAIN */
.main {
    flex: 1;
    display: flex;
    flex-direction: column;
}

/* HEADER */
.header {
    height: 70px;
    background: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.page-title {
    font-weight: 600;
    color: #145a32;
}

.user-badge {
    background: #ecf0f1;
    padding: 6px 12px;
    border-radius: 20px;
    margin-right: 10px;
    font-size: 14px;
}

.btn {
    background: #27ae60;
    border: none;
    color: white;
    padding: 10px 14px;
    border-radius: 8px;
    text-decoration: none;
    cursor: pointer;
    margin-left: 8px;
}

.btn-danger {
    background: #c0392b;
}

/* CONTENT CENTERING FIX */
.content {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 40px;
}

/* FORM CARD */
.form-card {
    width: 100%;
    max-width: 650px;
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}

h2 {
    color: #145a32;
    margin-bottom: 20px;
}

label {
    font-size: 14px;
    font-weight: 600;
    color: #333;
}

input, textarea {
    width: 100%;
    padding: 12px;
    margin: 8px 0 16px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

.msg {
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 8px;
    background: #d4edda;
    color: #155724;
    font-size: 14px;
}

/* LINKS GROUP FIX */
.links-group input {
    margin-bottom: 10px;
}

button {
    width: 100%;
    padding: 12px;
    background: #145a32;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.2s;
}

button:hover {
    background: #0f3f23;
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-header">HRIS</div>
    <a href="hr_dash.php">🏠 Dashboard</a>
    <a href="hr_info.php">👤 My Profile</a>
    <a href="hr_emplist.php">👥 Employees</a>
    <a href="recruitment.php">📄 Recruitment</a>
    <a href="hr_req.php">📩 Requests</a>
    <a href="quickdash.php">📚 History</a>
</div>

<!-- MAIN -->
<div class="main">

<!-- HEADER -->
<div class="header">
    <div class="page-title">Add Policy</div>

    <div style="display:flex; align-items:center;">
        <div class="user-badge">👤 <?= htmlspecialchars($_SESSION['username']) ?></div>
        <a href="quickdash.php" class="btn">Back</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</div>

<!-- CONTENT -->
<div class="content">

<div class="form-card">

<h2>Create New Policy</h2>

<?php if ($message): ?>
    <div class="msg"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<form method="POST">

    <label>Policy Number</label>
    <input type="text" name="policy_num" required>

    <label>Title</label>
    <input type="text" name="title" required>

    <label>Description</label>
    <textarea name="description"></textarea>

    <label>Links</label>
    <div class="links-group">
        <input type="text" name="links[]" placeholder="Link 1">
        <input type="text" name="links[]" placeholder="Link 2">
    </div>

    <button type="submit">Save Policy</button>

</form>

</div>

</div>
</div>

</body>
</html>