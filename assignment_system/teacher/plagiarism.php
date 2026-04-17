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

// Jaccard similarity between two texts
function jaccard($t1, $t2) {
    $words1 = array_unique(preg_split('/\s+/', strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $t1))));
    $words2 = array_unique(preg_split('/\s+/', strtolower(preg_replace('/[^a-zA-Z0-9\s]/', '', $t2))));
    $intersect = count(array_intersect($words1, $words2));
    $union     = count(array_unique(array_merge($words1, $words2)));
    return $union > 0 ? round(($intersect / $union) * 100, 1) : 0;
}

function readText($path) {
    if (!file_exists($path)) return '';
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($ext == 'txt') return file_get_contents($path);
    if ($ext == 'pdf') {
        // Basic PDF text extraction
        $content = file_get_contents($path);
        preg_match_all('/\(([^\)]+)\)/', $content, $m);
        return implode(' ', $m[1]);
    }
    return file_get_contents($path); // fallback
}

$results = [];
$run = isset($_GET['run']) && $_GET['run'] == '1';

if ($run) {
    // Delete old results
    mysqli_query($conn, "DELETE FROM plagiarism_results WHERE assignment_id=$aid");

    $subs = mysqli_query($conn, "SELECT s.*, u.name AS student_name FROM submissions s JOIN users u ON s.student_id=u.user_id WHERE s.assignment_id=$aid");
    $submissions = [];
    while ($s = mysqli_fetch_assoc($subs)) $submissions[] = $s;

    for ($i = 0; $i < count($submissions); $i++) {
        for ($j = $i + 1; $j < count($submissions); $j++) {
            $a = $submissions[$i];
            $b = $submissions[$j];
            $t1 = readText(dirname(__DIR__) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . $a['file_path']);
            $t2 = readText(dirname(__DIR__) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . $b['file_path']);
            $score = jaccard($t1, $t2);
            $sid1 = $a['submission_id'];
            $sid2 = $b['submission_id'];
            mysqli_query($conn, "INSERT INTO plagiarism_results (assignment_id, submission_id_1, submission_id_2, similarity_score) VALUES ($aid, $sid1, $sid2, $score)");
            $results[] = ['a' => $a['student_name'], 'b' => $b['student_name'], 'score' => $score];
        }
    }
}

// Load existing results
$existing = mysqli_query($conn, "SELECT pr.*, u1.name AS n1, u2.name AS n2
    FROM plagiarism_results pr
    JOIN submissions s1 ON pr.submission_id_1 = s1.submission_id
    JOIN submissions s2 ON pr.submission_id_2 = s2.submission_id
    JOIN users u1 ON s1.student_id = u1.user_id
    JOIN users u2 ON s2.student_id = u2.user_id
    WHERE pr.assignment_id = $aid
    ORDER BY pr.similarity_score DESC");
$has_results = mysqli_num_rows($existing) > 0;
mysqli_data_seek($existing, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Plagiarism Check</title>
<link rel="stylesheet" href="../assets/css/style.css">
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
  <div class="page-title">🔍 Plagiarism Check — <?= htmlspecialchars($asgn['title']) ?></div>

  <div class="card" style="max-width:500px">
    <p style="font-size:14px;color:#555;margin-bottom:16px">
      This tool compares all submitted files using the <strong>Jaccard Similarity</strong> algorithm.
      A score above <strong style="color:#dc2626">70%</strong> indicates possible plagiarism.
    </p>
    <a href="plagiarism.php?id=<?= $aid ?>&run=1" class="btn btn-warning" style="margin-right:10px">
      🔍 Run Plagiarism Check
    </a>
    <a href="view_submissions.php?id=<?= $aid ?>" class="btn btn-outline">← Back to Submissions</a>
  </div>

  <?php if ($has_results): ?>
  <div class="card">
    <div class="card-title">📊 Similarity Results</div>
    <table>
      <tr><th>Student A</th><th>Student B</th><th>Similarity</th><th>Risk Level</th><th>Checked At</th></tr>
      <?php while ($r = mysqli_fetch_assoc($existing)):
        $sc = $r['similarity_score'];
        if ($sc >= 70)       { $color = '#dc2626'; $bar = '#dc2626'; $risk = '🔴 High Risk'; }
        elseif ($sc >= 40)   { $color = '#d97706'; $bar = '#d97706'; $risk = '🟡 Medium';   }
        else                 { $color = '#16a34a'; $bar = '#16a34a'; $risk = '🟢 Low';       }
      ?>
      <tr>
        <td><?= htmlspecialchars($r['n1']) ?></td>
        <td><?= htmlspecialchars($r['n2']) ?></td>
        <td>
          <strong style="color:<?= $color ?>"><?= $sc ?>%</strong>
          <div class="sim-bar"><div class="sim-fill" style="width:<?= $sc ?>%;background:<?= $bar ?>"></div></div>
        </td>
        <td><?= $risk ?></td>
        <td style="font-size:12px;color:#888"><?= date('d M Y, h:i A', strtotime($r['checked_at'])) ?></td>
      </tr>
      <?php endwhile; ?>
    </table>
  </div>
  <?php elseif ($run): ?>
    <div class="alert alert-info">Not enough submissions to compare (need at least 2).</div>
  <?php endif; ?>
</div>
</body>
</html>
