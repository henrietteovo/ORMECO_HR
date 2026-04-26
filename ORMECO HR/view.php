<?php include 'auth_check.php'; ?>


<?php

$GOOGLE_API_KEY = "YOUR_API_KEY_HERE";

// Extract Google Drive file ID from URL
function getDriveFileId($url) {
    $patterns = [
        '/\/d\/([a-zA-Z0-9_-]+)/',
        '/id=([a-zA-Z0-9_-]+)/',
        '/\/file\/d\/([a-zA-Z0-9_-]+)/'
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
    }
    return null;
}

// Get preview URL
function getPreviewUrl($fileId) {
    return "https://drive.google.com/file/d/$fileId/preview";
}

// Fetch filename from Google Drive API
function getDriveFileName($fileId, $apiKey) {
    $url = "https://www.googleapis.com/drive/v3/files/$fileId?fields=name&key=$apiKey";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    return $data['name'] ?? "Unknown File";
}

// Handle GET params
$links = [];
$currentIndex = isset($_GET['index']) ? intval($_GET['index']) : 0;

if (isset($_GET['links'])) {
    if (is_array($_GET['links'])) {
        // Case: links[]=url1&links[]=url2
        $links = array_values(array_filter($_GET['links'], fn($l) => !empty(trim($l))));
    } else {
        $rawLinks = $_GET['links'];

        // Try JSON
        $decoded = json_decode(rawurldecode($rawLinks), true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $links = array_values(array_filter($decoded, fn($l) => !empty(trim($l))));
        } elseif (strpos($rawLinks, ',') !== false) {
            // Case: comma-separated
            $links = array_values(array_filter(array_map('trim', explode(',', $rawLinks))));
        } else {
            // Single link
            $links = [$rawLinks];
        }
    }
}

$currentIndex = max(0, min($currentIndex, count($links) - 1));
$file = $links[$currentIndex] ?? null;
$fileId = $file ? getDriveFileId($file) : null;
$previewUrl = $fileId ? getPreviewUrl($fileId) : $file;
$fileName = $fileId ? getDriveFileName($fileId, $GOOGLE_API_KEY) : basename(parse_url($file, PHP_URL_PATH));

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Policy Viewer</title>
<style>
body { margin:0; font-family:'Segoe UI',Arial,sans-serif; background:#000; color:#fff; display:flex; flex-direction:column; height:100vh; }
.header { background:#145a32; padding:10px 20px; display:flex; justify-content:space-between; align-items:center; }
.header a { color:#fff; text-decoration:none; font-weight:bold; }
.viewer { flex:1; display:flex; align-items:center; justify-content:center; position:relative; }
.viewer iframe, .viewer embed { width:90%; height:90%; border:none; }
.viewer img { max-width:90%; max-height:90%; }
.nav-btn { position:absolute; top:50%; transform:translateY(-50%); font-size:40px; color:#fff; cursor:pointer; user-select:none; background:rgba(0,0,0,0.3); padding:10px; border-radius:50%; text-decoration:none; }
.nav-btn:hover { background:rgba(0,0,0,0.6); }
.prev { left:20px; }
.next { right:20px; }
.file-name { text-align:center; margin:10px 0; font-weight:bold; }
</style>
</head>
<body>

<div class="header">
    <div><a href="quickdash.php">&larr; Back to Dashboard</a></div>
    <div>Policy Viewer</div>
</div>

<?php if ($file): ?>
    <div class="file-name"><?= htmlspecialchars($fileName) ?></div>
    <div class="viewer">
        <?php if ($currentIndex > 0): ?>
            <a class="nav-btn prev" href="?links=<?= rawurlencode(json_encode($links)) ?>&index=<?= $currentIndex-1 ?>">&larr;</a>
        <?php endif; ?>

        <?php if ($fileId): ?>
            <!-- Google Drive file -->
            <iframe src="<?= htmlspecialchars($previewUrl) ?>" allow="autoplay"></iframe>
        <?php else: ?>
            <?php 
            $ext = strtolower(pathinfo(parse_url($file, PHP_URL_PATH), PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])): ?>
                <img src="<?= htmlspecialchars($file) ?>" alt="Image" />
            <?php elseif ($ext === 'pdf'): ?>
                <embed src="<?= htmlspecialchars($file) ?>" type="application/pdf" />
            <?php else: ?>
                <iframe src="<?= htmlspecialchars($file) ?>"></iframe>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($currentIndex < count($links) - 1): ?>
            <a class="nav-btn next" href="?links=<?= rawurlencode(json_encode($links)) ?>&index=<?= $currentIndex+1 ?>">&rarr;</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p style="text-align:center;color:white;">No files to display.</p>
<?php endif; ?>

</body>
</html>
