<?php 
session_start();

/* ================= DATABASE ================= */
$conn = new mysqli("localhost", "root", "", "ormecore");

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

/* ================= AUTH ================= */
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

/* ================= POSITION HIERARCHY ================= */
$positionOrder = [
    "General Manager" => 1,
    "Manager" => 2,
    "Supervisor" => 3,
    "Team Leader" => 4,
    "Staff" => 5
];

/* ================= QUERY ================= */
$sql = "
SELECT 
    u.user_id,
    u.username,
    e.first_name,
    e.middle_name,
    e.last_name,
    COALESCE(e.district, 'Unassigned') AS district,
    COALESCE(e.position, 'Unassigned') AS position,
    e.photo
FROM users u
LEFT JOIN employee_profiles e 
    ON u.user_id = e.user_id
ORDER BY district, position, e.last_name
";

$result = $conn->query($sql);

if (!$result) {
    die("Query Failed: " . $conn->error);
}

$employees = [];
$incomplete = [];

/* ================= PROCESS DATA ================= */
while ($row = $result->fetch_assoc()) {

    $fullName = trim(
        ($row['first_name'] ?? '') . ' ' .
        ($row['middle_name'] ?? '') . ' ' .
        ($row['last_name'] ?? '')
    );

    $name = $fullName !== '' ? $fullName : $row['username'];

    $employeeData = [
        'id' => $row['user_id'],
        'name' => $name,
        'photo' => $row['photo']
    ];

    $isIncomplete =
        empty($row['first_name']) ||
        empty($row['last_name']) ||
        empty($row['district']) ||
        empty($row['position']);

    if ($isIncomplete) {
        $incomplete[] = $employeeData;
        continue;
    }

    $district = $row['district'];
    $position = $row['position'];

    $employees[$district][$position][] = $employeeData;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>HR Employee List</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{
    font-family:'Segoe UI',sans-serif;
    background:#f4f6f9;
    display:flex;
    height:100vh;
}

.sidebar{
    width:260px;
    background:#145a32;
    color:#fff;
    display:flex;
    flex-direction:column;
}
.sidebar-header{padding:20px;font-size:20px;font-weight:bold;}
.sidebar a{padding:14px 20px;color:white;text-decoration:none;}
.sidebar a:hover{background:rgba(255,255,255,0.1);}

.main{flex:1;display:flex;flex-direction:column;overflow:auto;}
.header{
    height:70px;
    background:white;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 30px;
}
.page-title{font-weight:600;color:#145a32;}
.user-badge{background:#ecf0f1;padding:6px 12px;border-radius:20px;}

.content{padding:30px;display:flex;flex-direction:column;gap:25px;}

.card{
    background:white;
    border-radius:16px;
    padding:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.05);
}

.employee-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(220px,1fr));
    gap:15px;
}

.employee-card{
    display:flex;
    align-items:center;
    gap:12px;
    padding:12px;
    border-radius:10px;
    background:#f8f9fa;
}

.employee-photo{
    width:50px;
    height:50px;
    border-radius:50%;
    object-fit:cover;
    border:2px solid #27ae60;
}

.employee-name{
    font-weight:600;
    color:#145a32;
    text-decoration:none;
}
</style>
</head>

<body>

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

<div class="main">

<div class="header">
    <div class="page-title">Employee Directory</div>
    <div class="user-badge">👤 <?= htmlspecialchars($username) ?></div>
</div>

<div class="content">

<div class="card">
<h2>Employees by District & Position</h2>

<?php foreach ($employees as $district => $positions): ?>

    <h2><?= htmlspecialchars($district) ?></h2>

    <?php
    uksort($positions, function($a, $b) use ($positionOrder) {
        return ($positionOrder[$a] ?? 999) <=> ($positionOrder[$b] ?? 999);
    });
    ?>

    <?php foreach ($positions as $position => $list): ?>
        <h3><?= htmlspecialchars($position) ?></h3>

        <div class="employee-grid">

        <?php foreach ($list as $emp): ?>

            <?php
                $photoPath = !empty($emp['photo'])
                    ? "uploads/" . $emp['photo']
                    : '';

                $showPhoto = !empty($emp['photo']) && file_exists(__DIR__ . "/uploads/" . $emp['photo']);
            ?>

            <div class="employee-card">

                <?php if ($showPhoto): ?>
                    <img src="<?= htmlspecialchars($photoPath) ?>" class="employee-photo">
                <?php endif; ?>

                <div>
                    <a class="employee-name" href="hr_edit_employee.php?id=<?= $emp['id'] ?>">
                        <?= htmlspecialchars($emp['name']) ?>
                    </a>
                </div>

            </div>

        <?php endforeach; ?>

        </div>

    <?php endforeach; ?>

<?php endforeach; ?>

</div>

<!-- INCOMPLETE -->
<div class="card">
<h2 style="color:red;">Incomplete Profiles</h2>

<div class="employee-grid">

<?php foreach ($incomplete as $emp): ?>

    <?php
        $photoPath = !empty($emp['photo'])
            ? "uploads/" . $emp['photo']
            : '';

        $showPhoto = !empty($emp['photo']) && file_exists(__DIR__ . "/uploads/" . $emp['photo']);
    ?>

    <div class="employee-card">

        <?php if ($showPhoto): ?>
            <img src="<?= htmlspecialchars($photoPath) ?>" class="employee-photo">
        <?php endif; ?>

        <div>
            <a class="employee-name" href="hr_edit_employee.php?id=<?= $emp['id'] ?>">
                <?= htmlspecialchars($emp['name']) ?>
            </a>
            <div style="color:red;">Missing required information</div>
        </div>

    </div>

<?php endforeach; ?>

</div>

</div>

</div>
</div>

</body>
</html>