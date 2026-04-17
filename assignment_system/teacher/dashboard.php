<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../index.php"); exit;
}
include '../config/db.php';
$tid  = $_SESSION['user_id'];
$name = $_SESSION['name'];

$my_asgn   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM assignments WHERE teacher_id=$tid"))['c'];
$total_sub = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM submissions s JOIN assignments a ON s.assignment_id=a.assignment_id WHERE a.teacher_id=$tid"))['c'];
$graded    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM grades g JOIN submissions s ON g.submission_id=s.submission_id JOIN assignments a ON s.assignment_id=a.assignment_id WHERE a.teacher_id=$tid"))['c'];

$assignments = mysqli_query($conn, "SELECT a.*, 
    (SELECT COUNT(*) FROM submissions WHERE assignment_id=a.assignment_id) AS sub_count
    FROM assignments a WHERE a.teacher_id=$tid ORDER BY a.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Teacher Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="navbar">
  <div class="brand">🎓 <span>Assignment</span> System</div>
  <nav>
    <a href="dashboard.php" class="active">📋 Dashboard</a>
    <a href="create_assignment.php">➕ New Assignment</a>
    <span style="color:#cce4ff;margin-left:22px;font-size:13px;">👤 <?= htmlspecialchars($name) ?></span>
    <a href="../logout.php">🚪 Logout</a>
  </nav>
</div>
<div class="container">
  <div class="page-title">👨‍🏫 Teacher Dashboard</div>

  <div class="stats">
    <div class="stat-box"><div class="num"><?= $my_asgn ?></div><div class="lbl">My Assignments</div></div>
    <div class="stat-box green"><div class="num"><?= $total_sub ?></div><div class="lbl">Total Submissions</div></div>
    <div class="stat-box orange"><div class="num"><?= $graded ?></div><div class="lbl">Graded</div></div>
    <div class="stat-box red"><div class="num"><?= $total_sub - $graded ?></div><div class="lbl">Pending Grading</div></div>
  </div>

  <div style="margin-bottom:16px">
    <a href="create_assignment.php" class="btn btn-primary">➕ Create New Assignment</a>
  </div>

  <div class="card">
    <div class="card-title">📚 My Assignments</div>
    <table>
      <tr><th>Title</th><th>Deadline</th><th>Submissions</th><th>Status</th><th>Actions</th></tr>
      <?php while ($a = mysqli_fetch_assoc($assignments)):
        $past = strtotime($a['deadline']) < time();
      ?>
      <tr>
        <td><strong><?= htmlspecialchars($a['title']) ?></strong><br><small style="color:#888"><?= htmlspecialchars(substr($a['description'],0,60)) ?>...</small></td>
        <td><?= date('d M Y', strtotime($a['deadline'])) ?><br><small><?= date('h:i A', strtotime($a['deadline'])) ?></small></td>
        <td><span class="badge badge-blue"><?= $a['sub_count'] ?> submissions</span></td>
        <td><?= $past ? '<span class="badge badge-red">Closed</span>' : '<span class="badge badge-green">Open</span>' ?></td>
        <td style="white-space:nowrap">
          <a href="view_submissions.php?id=<?= $a['assignment_id'] ?>" class="btn btn-outline btn-sm">👁 View</a>
          <a href="plagiarism.php?id=<?= $a['assignment_id'] ?>" class="btn btn-warning btn-sm">🔍 Plagiarism</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </table>
  </div>
</div>
</body>
</html>
