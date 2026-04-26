<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = "localhost";
$dbname = "ormecohr";
$dbuser = "root";
$dbpass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB connection failed: " . $e->getMessage());
}

/* ----------------- FETCH POLICIES FROM BOTH TABLES ----------------- */
$sql = "
    SELECT 
        id, 
        policy_num, 
        title, 
        description, 
        NULL AS remarks, 
        links AS final_link, 
        display_id, 
        created_at, 
        'Type 1' AS type
    FROM policy
    UNION ALL
    SELECT 
        id, 
        policy_num, 
        title, 
        NULL AS description, 
        remarks, 
        link AS final_link, 
        NULL AS display_id, 
        created_at, 
        'Type 2' AS type
    FROM policy2
    ORDER BY created_at ASC
";
$stmt = $pdo->query($sql);
$policies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Policy Dashboard</title>
  <style>
    body { margin:0; font-family:'Segoe UI', Arial, sans-serif; background:linear-gradient(to right,#145a32,#ffffff); color:#333; display:flex; }
    .sidebar { width:240px; background:linear-gradient(to bottom,#0b3d1a,#145a32); min-height:100vh; padding:20px; box-sizing:border-box; color:white; position:fixed; top:0; left:0; display:flex; flex-direction:column; align-items:center; box-shadow:2px 0 8px rgba(0,0,0,0.2); }
    .sidebar img { width:90px; height:90px; margin-bottom:15px; border-radius:50%; border:3px solid #fff; box-shadow:0 0 12px rgba(255,255,255,0.6); }
    .sidebar h2 { margin:10px 0 20px; font-size:20px; text-transform:uppercase; letter-spacing:1px; }
    .sidebar a { display:block; width:100%; padding:12px; margin:8px 0; background:rgba(255,255,255,0.1); color:white; text-decoration:none; border-radius:6px; text-align:center; transition:all 0.3s ease; font-weight:bold; cursor:pointer; }
    .sidebar a:hover { background:#27ae60; }
    .main { margin-left:240px; flex:1; padding:30px; background:linear-gradient(to bottom right,#ffffff,#eafaf1); min-height:100vh; }
    h1 { font-size:32px; margin-bottom:20px; color:#145a32; }
    table { width:100%; border-collapse:collapse; margin-top:15px; background:white; border-radius:8px; overflow:hidden; box-shadow:0 4px 12px rgba(0,0,0,0.2); }
    table th, table td { border:1px solid #ddd; padding:12px; text-align:left; vertical-align:top; }
    table th { background:linear-gradient(to right,#145a32,#27ae60); color:white; font-size:15px; }
    table tr:nth-child(even){ background:#f9f9f9; }
    table tr:hover { background:#eafaf1; }
    /* ==== FOOTER ==== */
footer {
    margin-top: auto;
    background: #145a32;
    color: #fff;
    text-align: center;
    padding: 18px;
    font-size: 14px;
    letter-spacing: 0.3px;
}
  </style>
</head>
<body>

  <!-- Sidebar -->
  <div class="sidebar">
    <img src="ORMECO.png" alt="Logo">
    <h2>Menu</h2>
    <a href="add_poly.php">Add Policy</a>
    <a href="logout.php">Logout</a>
  </div>

  <!-- Main Content -->
  <div class="main">
    <h1>Policy Dashboard</h1>

    <?php if ($policies): ?>
      <table>
        <tr>
          <th>ID</th>
          <th>Policy Number</th>
          <th>Title</th>
          <th>Description</th>
          <th>Remarks</th>
          <th>Type</th>
          <th>Links</th>
          <th>Created At</th>
        </tr>
        <?php foreach ($policies as $policy): ?>
          <tr>
            <td><?= htmlspecialchars($policy['id']) ?></td>
            <td><?= htmlspecialchars($policy['policy_num']) ?></td>
            <td><?= htmlspecialchars($policy['title']) ?></td>
            <td><?= htmlspecialchars($policy['description'] ?? '—') ?></td>
            <td><?= htmlspecialchars($policy['remarks'] ?? '—') ?></td>
            <td><?= htmlspecialchars($policy['type']) ?></td>
            <td>
              <?php
                if (!empty($policy['final_link'])) {
                    $links = preg_split("/[\r\n,]+/", $policy['final_link']);
                    $cleanLinks = array_filter(array_map('trim', $links));
                    if (!empty($cleanLinks)) {
                        if (preg_match('/drive\.google\.com\/drive\/folders\/([a-zA-Z0-9_-]+)/', $cleanLinks[0], $matches)) {
                            $folderId = $matches[1];
                            echo '<a href="view.php?folder=' . urlencode($folderId) . '">Open Folder</a>';
                        } else {
                            $jsonLinks = urlencode(json_encode($cleanLinks));
                            echo '<a href="view.php?links=' . $jsonLinks . '">View</a>';
                        }
                    } else {
                        echo '—';
                    }
                } else {
                    echo '—';
                }
              ?>
            </td>
            <td><?= htmlspecialchars($policy['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>     
    <?php else: ?>
      <p style="background:#c0392b; color:#fff; padding:10px; border-radius:6px;">No policies found.</p>
    <?php endif; ?>
  </div>

</body>
</html>
