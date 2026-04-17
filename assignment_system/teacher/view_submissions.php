<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'teacher') {
    header("Location: ../index.php"); exit;
}
include '../config/db.php';
$tid = $_SESSION['user_id'];
$aid = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$asgn = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM assignments WHERE assignment_id=$aid AND teacher_id=$tid"));
if (!$asgn) { echo "Not found."; exit; }

// Handle grading
$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['grade_sub'])) {
    $sid      = (int)$_POST['submission_id'];
    $grade    = mysqli_real_escape_string($conn, $_POST['grade']);
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    mysqli_query($conn, "INSERT INTO grades (submission_id, teacher_id, grade, feedback)
        VALUES ($sid, $tid, '$grade', '$feedback')
        ON DUPLICATE KEY UPDATE grade='$grade', feedback='$feedback', graded_at=NOW()");
    mysqli_query($conn, "UPDATE submissions SET status='graded' WHERE submission_id=$sid");
    $msg = "Grade saved!";
}

$subs = mysqli_query($conn, "SELECT s.*, u.name AS student_name, u.email,
    g.grade, g.feedback
    FROM submissions s
    JOIN users u ON s.student_id = u.user_id
    LEFT JOIN grades g ON g.submission_id = s.submission_id
    WHERE s.assignment_id = $aid
    ORDER BY s.submitted_at ASC");
$count = mysqli_num_rows($subs);
mysqli_data_seek($subs, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>View Submissions</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.grade-form { display:none; background:#f5f8ff; border-radius:8px; padding:14px; margin-top:10px; }
.grade-form.open { display:block; }
</style>
</head>
<body>
<div class="navbar">
  <div class="brand">🎓 <span>Assignment</span> System</div>
  <nav>
    <a href="dashboard.php">📋 Dashboard</a>
    <a href="../logout.php">🚪 Logout</a>
  </nav>
</div>
<div class="container">
  <div class="page-title">📋 <?= htmlspecialchars($asgn['title']) ?></div>
  <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
  <div style="margin-bottom:16px;display:flex;gap:12px">
    <span class="badge badge-blue"><?= $count ?> submission(s)</span>
    <span class="badge badge-gray">Deadline: <?= date('d M Y, h:i A', strtotime($asgn['deadline'])) ?></span>
    <a href="plagiarism.php?id=<?= $aid ?>" class="btn btn-warning btn-sm">🔍 Run Plagiarism Check</a>
  </div>

  <div class="card">
    <?php if ($count == 0): ?>
      <p style="color:#aaa;text-align:center;padding:30px">No submissions yet.</p>
    <?php else: ?>
    <?php $i = 1; while ($s = mysqli_fetch_assoc($subs)): ?>
    <div style="border:1px solid #e5e7eb;border-radius:10px;padding:16px;margin-bottom:14px">
      <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:8px">
        <div>
          <strong style="font-size:15px"><?= $i ?>. <?= htmlspecialchars($s['student_name']) ?></strong>
          <span style="color:#888;font-size:13px;margin-left:8px"><?= htmlspecialchars($s['email']) ?></span><br>
          <small style="color:#888">📅 <?= date('d M Y, h:i A', strtotime($s['submitted_at'])) ?></small>
        </div>
        <div style="display:flex;gap:8px;align-items:center">
          <?= $s['grade'] ? '<span class="badge badge-blue">Grade: '.$s['grade'].'</span>' : '<span class="badge badge-orange">Not Graded</span>' ?>
          <a href="../uploads/<?= $s['file_path'] ?>" class="btn btn-outline btn-sm" download="<?= htmlspecialchars($s['original_name']) ?>">⬇ File</a>
          <button class="btn btn-success btn-sm" onclick="toggleGrade(<?= $s['submission_id'] ?>)">✏️ Grade</button>
        </div>
      </div>
      <?php if ($s['feedback']): ?>
        <div style="margin-top:8px;font-size:13px;color:#555;background:#f9fafb;padding:8px;border-radius:6px">
          💬 <em><?= htmlspecialchars($s['feedback']) ?></em>
        </div>
      <?php endif; ?>
      <div class="grade-form" id="gf-<?= $s['submission_id'] ?>">
        <form method="POST" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
          <input type="hidden" name="grade_sub" value="1">
          <input type="hidden" name="submission_id" value="<?= $s['submission_id'] ?>">
          <div class="form-group" style="margin:0;flex:0 0 120px">
            <label>Grade</label>
            <input type="text" name="grade" placeholder="A+, 85, etc" value="<?= htmlspecialchars($s['grade'] ?? '') ?>">
          </div>
          <div class="form-group" style="margin:0;flex:1;min-width:200px">
            <label>Feedback</label>
            <input type="text" name="feedback" placeholder="Optional feedback..." value="<?= htmlspecialchars($s['feedback'] ?? '') ?>">
          </div>
          <button type="submit" class="btn btn-primary btn-sm">💾 Save</button>
        </form>
      </div>
    </div>
    <?php $i++; endwhile; ?>
    <?php endif; ?>
  </div>
  <a href="dashboard.php" class="btn btn-outline btn-sm">← Back</a>
</div>
<script>
function toggleGrade(id) {
    const el = document.getElementById('gf-' + id);
    el.classList.toggle('open');
}
</script>
</body>
</html>
