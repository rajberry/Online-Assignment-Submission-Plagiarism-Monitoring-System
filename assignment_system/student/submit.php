<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../index.php"); exit;
}
include '../config/db.php';
$uid = $_SESSION['user_id'];
$aid = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$asgn = mysqli_fetch_assoc(mysqli_query($conn, "SELECT a.*, u.name AS teacher FROM assignments a JOIN users u ON a.teacher_id=u.user_id WHERE a.assignment_id=$aid"));
if (!$asgn) { echo "Assignment not found."; exit; }

$past = strtotime($asgn['deadline']) < time();
$already = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM submissions WHERE assignment_id=$aid AND student_id=$uid"));

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$past && !$already) {
    $file    = $_FILES['file'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf','docx','txt','doc'];
    if (!in_array($ext, $allowed)) {
        $err = "Only PDF, DOCX, DOC, TXT files allowed.";
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $err = "File too large. Max 10MB.";
    } else {
        $fname      = uniqid('sub_') . '.' . $ext;
        $upload_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR;
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $dest = $upload_dir . $fname;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $orig = mysqli_real_escape_string($conn, $file['name']);
            mysqli_query($conn, "INSERT INTO submissions (assignment_id, student_id, file_path, original_name) VALUES ($aid, $uid, '$fname', '$orig')");
            $msg = "Assignment submitted successfully! ✅";
            $already = true;
        } else {
            $err = "Upload failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Submit Assignment</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="navbar">
  <div class="brand">🎓 <span>Assignment</span> System</div>
  <nav>
    <a href="dashboard.php">📋 Dashboard</a>
    <a href="history.php">📁 My Submissions</a>
    <a href="../logout.php">🚪 Logout</a>
  </nav>
</div>
<div class="container" style="max-width:600px">
  <div class="page-title">📤 Submit Assignment</div>

  <div class="card">
    <div class="card-title">📄 <?= htmlspecialchars($asgn['title']) ?></div>
    <p style="color:#555;font-size:14px;margin-bottom:12px"><?= nl2br(htmlspecialchars($asgn['description'])) ?></p>
    <div style="display:flex;gap:20px;font-size:13px;color:#666;margin-bottom:20px">
      <span>👨‍🏫 <?= htmlspecialchars($asgn['teacher']) ?></span>
      <span>⏰ Deadline: <?= date('d M Y, h:i A', strtotime($asgn['deadline'])) ?></span>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>

    <?php if ($already && !$msg): ?>
      <div class="alert alert-info">You have already submitted this assignment.</div>
    <?php elseif ($past): ?>
      <div class="alert alert-error">❌ Deadline has passed. Submission is closed.</div>
    <?php elseif (!$already || $msg): ?>
      <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label>Upload Your File</label>
          <div class="file-area" onclick="document.getElementById('fileinput').click()">
            <input type="file" id="fileinput" name="file" accept=".pdf,.docx,.doc,.txt" required onchange="showFile(this)">
            <div class="icon">📎</div>
            <p id="fname">Click to select file (PDF, DOCX, TXT — max 10MB)</p>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
          📤 Submit Assignment
        </button>
      </form>
    <?php endif; ?>
    <div style="margin-top:16px">
      <a href="dashboard.php" class="btn btn-outline btn-sm">← Back to Dashboard</a>
    </div>
  </div>
</div>
<script>
function showFile(input) {
    if (input.files[0]) document.getElementById('fname').textContent = '📄 ' + input.files[0].name;
}
</script>
</body>
</html>
