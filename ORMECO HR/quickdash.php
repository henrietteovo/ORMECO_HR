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

/* ================= UPDATE POLICY (MODAL SAVE) ================= */
if (isset($_POST['update_id'])) {

    $id = $_POST['update_id'];
    $policy_num = $_POST['policy_num'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $links = $_POST['links'] ?? [];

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

    header("Location: quickdash.php");
    exit();
}

/* ================= FETCH POLICIES ================= */
$stmt = $pdo->query("SELECT * FROM policies ORDER BY created_at DESC");
$policies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Policy Dashboard</title>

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
    height: 100vh;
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
}

.sidebar a {
    padding: 14px 20px;
    color: white;
    text-decoration: none;
    display: block;
}

/* MAIN */
.main {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: auto;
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
}

.btn {
    background: #27ae60;
    border: none;
    color: white;
    padding: 10px 14px;
    border-radius: 8px;
    text-decoration: none;
}

.btn-danger {
    background: #c0392b;
}

/* CONTENT */
.content {
    padding: 30px;
}

/* GRID */
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

/* CARD */
.card {
    background: white;
    border-radius: 16px;
    padding: 18px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.card-title {
    font-weight: bold;
    color: #145a32;
    margin-bottom: 8px;
}

.meta {
    font-size: 14px;
    color: #555;
    margin-bottom: 10px;
}

.tag {
    display: inline-block;
    background: #27ae60;
    color: white;
    font-size: 12px;
    padding: 4px 10px;
    border-radius: 20px;
}

.actions {
    margin-top: 12px;
    display: flex;
    gap: 8px;
}

.small-btn {
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 13px;
    color: white;
    text-decoration: none;
}

.view { background: #2980b9; }
.edit { background: #27ae60; }
.delete { background: #c0392b; }

/* MODAL */
.modal {
    display: none;
    position: fixed;
    z-index: 999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
}

.modal-content {
    background: white;
    margin: 5% auto;
    padding: 20px;
    width: 520px;
    border-radius: 12px;
    position: relative;
}

.close {
    position: absolute;
    right: 15px;
    top: 10px;
    font-size: 22px;
    cursor: pointer;
}

input, textarea {
    width: 100%;
    padding: 10px;
    margin: 8px 0;
    border: 1px solid #ddd;
    border-radius: 8px;
}

button {
    width: 100%;
    padding: 10px;
    background: #145a32;
    color: white;
    border: none;
    border-radius: 8px;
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
<a href="hr_eval.php">📊 Performance</a>
<a href="hr_applicants.php">📄 Recruitment</a>
<a href="hr_req.php">📩 Requests</a>
<a href="quickdash.php">📖 Archiving</a>
<a href="logout.php">🔒 Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<!-- HEADER -->
<div class="header">
    <div class="page-title">Policy Dashboard</div>

    <div style="display:flex; align-items:center;">
        <div class="user-badge">👤 <?= htmlspecialchars($_SESSION['username']) ?></div>
        <a href="add_poly.php" class="btn">+ Add Policy</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>
</div>

<!-- CONTENT -->
<div class="content">

<div class="grid">

<?php foreach ($policies as $p): ?>
    <div class="card">

        <div class="card-title">
            <?= htmlspecialchars($p['policy_num']) ?> - <?= htmlspecialchars($p['title']) ?>
        </div>

        <div class="meta">
            Type: <b><?= htmlspecialchars($p['type']) ?></b><br>
            Created: <?= date("M d, Y", strtotime($p['created_at'])) ?>
        </div>

        <span class="tag">Policy</span>

        <div class="actions">

            <a class="small-btn view" href="#"
               onclick='viewPolicy(<?= json_encode($p) ?>)'>View</a>

            <a class="small-btn edit" href="#"
               onclick='editPolicy(<?= json_encode($p) ?>)'>Edit</a>

            <a class="small-btn delete" href="#"
               onclick="deletePolicy(<?= $p['id'] ?>)">Delete</a>

        </div>

    </div>
<?php endforeach; ?>

</div>

</div>
</div>

<!-- ================= VIEW MODAL ================= -->
<div id="viewModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal('viewModal')">&times;</span>
    <div id="viewContent"></div>
  </div>
</div>

<!-- ================= EDIT MODAL ================= -->
<div id="editModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeModal('editModal')">&times;</span>

    <form method="POST">
        <input type="hidden" name="update_id" id="edit_id">

        <label>Policy Number</label>
        <input type="text" name="policy_num" id="edit_policy_num" required>

        <label>Title</label>
        <input type="text" name="title" id="edit_title" required>

        <label>Description</label>
        <textarea name="description" id="edit_description"></textarea>

        <label>Links</label>
        <div id="edit_links"></div>

        <button type="submit">Update Policy</button>
    </form>

  </div>
</div>

<!-- ================= SCRIPT ================= -->
<script>

function openModal(id) {
    document.getElementById(id).style.display = "block";
}

function closeModal(id) {
    document.getElementById(id).style.display = "none";
}

/* VIEW */
function viewPolicy(p) {

    let links = "";

    try {
        let arr = JSON.parse(p.links);
        if (arr && arr.length > 0) {
            links = "<ul>" + arr.map(l => `<li><a href='${l}' target='_blank'>${l}</a></li>`).join("") + "</ul>";
        } else {
            links = "<p>No links</p>";
        }
    } catch (e) {
        links = "<p>No links</p>";
    }

    document.getElementById("viewContent").innerHTML = `
        <h2>${p.policy_num} - ${p.title}</h2>
        <p><b>Description:</b><br>${p.description ?? ''}</p>
        <p><b>Created:</b> ${p.created_at}</p>
        <h3>Links</h3>
        ${links}
    `;

    openModal("viewModal");
}

/* EDIT */
function editPolicy(p) {

    document.getElementById("edit_id").value = p.id;
    document.getElementById("edit_policy_num").value = p.policy_num;
    document.getElementById("edit_title").value = p.title;
    document.getElementById("edit_description").value = p.description ?? "";

    let html = "";

    try {
        let arr = JSON.parse(p.links);
        if (arr && arr.length > 0) {
            arr.forEach(l => {
                html += `<input type="text" name="links[]" value="${l}">`;
            });
        } else {
            html += `<input type="text" name="links[]">`;
        }
    } catch (e) {
        html += `<input type="text" name="links[]">`;
    }

    document.getElementById("edit_links").innerHTML = html;

    openModal("editModal");
}

/* DELETE */
function deletePolicy(id) {
    if (confirm("Delete this policy?")) {
        window.location.href = "delete_policy.php?id=" + id;
    }
}

</script>

</body>
</html>