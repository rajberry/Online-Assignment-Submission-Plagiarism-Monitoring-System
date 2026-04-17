<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: ../index.php"); exit;
}
include '../config/db.php';
$uid  = $_SESSION['user_id'];
$name = $_SESSION['name'];

// Stats
$total_asgn = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM assignments"))['c'];
$my_sub     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM submissions WHERE student_id=$uid"))['c'];
$graded     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM grades g JOIN submissions s ON g.submission_id=s.submission_id WHERE s.student_id=$uid"))['c'];
$pending    = $total_asgn - $my_sub;

// All assignments with submission status
$query = "SELECT a.*, 
          (SELECT submission_id FROM submissions WHERE assignment_id=a.assignment_id AND student_id=$uid LIMIT 1) AS sub_id,
          (SELECT status FROM submissions WHERE assignment_id=a.assignment_id AND student_id=$uid LIMIT 1) AS sub_status,
          (SELECT grade FROM grades g JOIN submissions s ON g.submission_id=s.submission_id WHERE s.assignment_id=a.assignment_id AND s.student_id=$uid LIMIT 1) AS my_grade,
          u.name AS teacher_name
          FROM assignments a JOIN users u ON a.teacher_id=u.user_id
          ORDER BY a.deadline ASC";
$assignments = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Student Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="navbar">
  <div class="brand">🎓 <span>Assignment</span> System</div>
  <nav>
    <a href="dashboard.php" class="active">📋 Dashboard</a>
    <a href="history.php">📁 My Submissions</a>
    <span style="color:#cce4ff;margin-left:22px;font-size:13px;">👤 <?= htmlspecialchars($name) ?></span>
    <a href="../logout.php">🚪 Logout</a>
  </nav>
</div>
<div class="container">
  <div class="page-title">📋 Student Dashboard</div>

  <div class="stats">
    <div class="stat-box"><div class="num"><?= $total_asgn ?></div><div class="lbl">Total Assignments</div></div>
    <div class="stat-box green"><div class="num"><?= $my_sub ?></div><div class="lbl">Submitted</div></div>
    <div class="stat-box orange"><div class="num"><?= $pending > 0 ? $pending : 0 ?></div><div class="lbl">Pending</div></div>
    <div class="stat-box"><div class="num"><?= $graded ?></div><div class="lbl">Graded</div></div>
  </div>

  <div class="card">
    <div class="card-title">📚 All Assignments</div>
    <table>
      <tr>
        <th>Title</th><th>Teacher</th><th>Deadline</th><th>Status</th><th>Grade</th><th>Action</th>
      </tr>
      <?php while ($a = mysqli_fetch_assoc($assignments)): 
        $past = strtotime($a['deadline']) < time();
      ?>
      <tr>
        <td><strong><?= htmlspecialchars($a['title']) ?></strong><br><small style="color:#888"><?= htmlspecialchars(substr($a['description'],0,60)) ?>...</small></td>
        <td><?= htmlspecialchars($a['teacher_name']) ?></td>
        <td>
          <?= date('d M Y, h:i A', strtotime($a['deadline'])) ?>
          <?php if ($past): ?><br><span class="badge badge-red">Closed</span><?php else: ?><br><span class="badge badge-green">Open</span><?php endif; ?>
        </td>
        <td>
          <?php if ($a['sub_id']): ?>
            <span class="badge badge-green">✅ Submitted</span>
          <?php elseif ($past): ?>
            <span class="badge badge-red">❌ Missed</span>
          <?php else: ?>
            <span class="badge badge-orange">⏳ Pending</span>
          <?php endif; ?>
        </td>
        <td>
          <?= $a['my_grade'] ? '<span class="badge badge-blue">'.htmlspecialchars($a['my_grade']).'</span>' : '<span style="color:#aaa">—</span>' ?>
        </td>
        <td>
          <?php if (!$a['sub_id'] && !$past): ?>
            <a href="submit.php?id=<?= $a['assignment_id'] ?>" class="btn btn-primary btn-sm">📤 Submit</a>
          <?php elseif ($a['sub_id']): ?>
            <a href="history.php" class="btn btn-outline btn-sm">👁 View</a>
          <?php else: ?>
            <span style="color:#ccc;font-size:12px">—</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    </table>
  </div>
</div>
</body>
</html>
