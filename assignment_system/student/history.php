<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../index.php"); exit;
}
include '../config/db.php';
$uid = $_SESSION['user_id'];

$subs = mysqli_query($conn, "SELECT s.*, a.title, a.deadline, g.grade, g.feedback, u.name AS teacher
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.assignment_id
    JOIN users u ON a.teacher_id = u.user_id
    LEFT JOIN grades g ON g.submission_id = s.submission_id
    WHERE s.student_id = $uid
    ORDER BY s.submitted_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Submissions</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="navbar">
  <div class="brand">🎓 <span>Assignment</span> System</div>
  <nav>
    <a href="dashboard.php">📋 Dashboard</a>
    <a href="history.php" class="active">📁 My Submissions</a>
    <a href="../logout.php">🚪 Logout</a>
  </nav>
</div>
<div class="container">
  <div class="page-title">📁 My Submission History</div>
  <div class="card">
    <table>
      <tr><th>Assignment</th><th>Teacher</th><th>Submitted At</th><th>Status</th><th>Grade</th><th>Feedback</th><th>File</th></tr>
      <?php while ($s = mysqli_fetch_assoc($subs)): ?>
      <tr>
        <td><strong><?= htmlspecialchars($s['title']) ?></strong></td>
        <td><?= htmlspecialchars($s['teacher']) ?></td>
        <td><?= date('d M Y, h:i A', strtotime($s['submitted_at'])) ?></td>
        <td>
          <?php
          $st = $s['status'];
          if ($st=='graded') echo '<span class="badge badge-blue">✅ Graded</span>';
          elseif ($st=='late') echo '<span class="badge badge-orange">⚠ Late</span>';
          else echo '<span class="badge badge-green">✅ Submitted</span>';
          ?>
        </td>
        <td><?= $s['grade'] ? '<span class="badge badge-blue">'.$s['grade'].'</span>' : '<span style="color:#aaa">—</span>' ?></td>
        <td style="max-width:200px;font-size:13px"><?= $s['feedback'] ? htmlspecialchars($s['feedback']) : '<span style="color:#aaa">—</span>' ?></td>
        <td><a href="../uploads/<?= $s['file_path'] ?>" class="btn btn-outline btn-sm" download="<?= htmlspecialchars($s['original_name']) ?>">⬇ Download</a></td>
      </tr>
      <?php endwhile; ?>
    </table>
  </div>
</div>
</body>
</html>
