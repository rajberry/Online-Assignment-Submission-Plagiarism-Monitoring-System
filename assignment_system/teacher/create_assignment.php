<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../index.php"); exit;
}
include '../config/db.php';
$tid = $_SESSION['user_id'];

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title    = mysqli_real_escape_string($conn, trim($_POST['title']));
    $desc     = mysqli_real_escape_string($conn, trim($_POST['description']));
    $deadline = $_POST['deadline'];
    if (!$title || !$deadline) {
        $err = "Title and deadline are required.";
    } else {
        mysqli_query($conn, "INSERT INTO assignments (title, description, deadline, teacher_id) VALUES ('$title','$desc','$deadline',$tid)");
        $msg = "Assignment created successfully!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Assignment</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="navbar">
  <div class="brand">🎓 <span>Assignment</span> System</div>
  <nav>
    <a href="dashboard.php">📋 Dashboard</a>
    <a href="create_assignment.php" class="active">➕ New Assignment</a>
    <a href="../logout.php">🚪 Logout</a>
  </nav>
</div>
<div class="container" style="max-width:600px">
  <div class="page-title">➕ Create New Assignment</div>
  <div class="card">
    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Assignment Title *</label>
        <input type="text" name="title" placeholder="e.g. Database Design Report" required>
      </div>
      <div class="form-group">
        <label>Description / Instructions</label>
        <textarea name="description" placeholder="Write assignment instructions here..."></textarea>
      </div>
      <div class="form-group">
        <label>Submission Deadline *</label>
        <input type="datetime-local" name="deadline" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
        ✅ Create Assignment
      </button>
    </form>
    <div style="margin-top:14px">
      <a href="dashboard.php" class="btn btn-outline btn-sm">← Back</a>
    </div>
  </div>
</div>
</body>
</html>
