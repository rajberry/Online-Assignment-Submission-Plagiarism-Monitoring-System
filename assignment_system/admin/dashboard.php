<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php"); exit;
}
include '../config/db.php';
$name = $_SESSION['name'];

$msg = $err = '';

// Add user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $uname = mysqli_real_escape_string($conn, trim($_POST['uname']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $pass  = md5($_POST['upass']);
    $role  = $_POST['role'];
    $chk   = mysqli_query($conn, "SELECT user_id FROM users WHERE email='$email'");
    if (mysqli_num_rows($chk) > 0) {
        $err = "Email already exists.";
    } else {
        mysqli_query($conn, "INSERT INTO users (name, email, password, role) VALUES ('$uname','$email','$pass','$role')");
        $msg = "User added successfully!";
    }
}

// Delete user
if (isset($_GET['del']) && $_GET['del'] != $_SESSION['user_id']) {
    $did = (int)$_GET['del'];
    mysqli_query($conn, "DELETE FROM users WHERE user_id=$did AND role != 'admin'");
    header("Location: dashboard.php"); exit;
}

// Stats
$students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM users WHERE role='student'"))['c'];
$teachers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM users WHERE role='teacher'"))['c'];
$asgns    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM assignments"))['c'];
$subs     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM submissions"))['c'];

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY role, created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="navbar">
  <div class="brand">🎓 <span>Assignment</span> System</div>
  <nav>
    <a href="dashboard.php" class="active">🛡 Admin Panel</a>
    <span style="color:#cce4ff;margin-left:22px;font-size:13px;">👤 <?= htmlspecialchars($name) ?></span>
    <a href="../logout.php">🚪 Logout</a>
  </nav>
</div>
<div class="container">
  <div class="page-title">🛡 Admin Dashboard</div>

  <div class="stats">
    <div class="stat-box"><div class="num"><?= $students ?></div><div class="lbl">Students</div></div>
    <div class="stat-box green"><div class="num"><?= $teachers ?></div><div class="lbl">Teachers</div></div>
    <div class="stat-box orange"><div class="num"><?= $asgns ?></div><div class="lbl">Assignments</div></div>
    <div class="stat-box"><div class="num"><?= $subs ?></div><div class="lbl">Submissions</div></div>
  </div>

  <!-- Add User Form -->
  <div class="card" style="max-width:620px">
    <div class="card-title">➕ Add New User</div>
    <?php if ($msg): ?><div class="alert alert-success"><?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= $err ?></div><?php endif; ?>
    <form method="POST" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div class="form-group" style="flex:1;min-width:140px;margin:0">
        <label>Full Name</label>
        <input type="text" name="uname" placeholder="Name" required>
      </div>
      <div class="form-group" style="flex:2;min-width:180px;margin:0">
        <label>Email</label>
        <input type="email" name="email" placeholder="email@school.com" required>
      </div>
      <div class="form-group" style="flex:1;min-width:130px;margin:0">
        <label>Password</label>
        <input type="password" name="upass" placeholder="Password" required>
      </div>
      <div class="form-group" style="flex:0 0 120px;margin:0">
        <label>Role</label>
        <select name="role">
          <option value="student">Student</option>
          <option value="teacher">Teacher</option>
        </select>
      </div>
      <button type="submit" name="add_user" class="btn btn-primary" style="height:42px">➕ Add</button>
    </form>
  </div>

  <!-- User Table -->
  <div class="card">
    <div class="card-title">👥 All Users</div>
    <table>
      <tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Action</th></tr>
      <?php $i=1; while ($u = mysqli_fetch_assoc($users)): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><?= htmlspecialchars($u['name']) ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td>
          <?php
          $rc = ['student'=>'badge-green','teacher'=>'badge-blue','admin'=>'badge-red'];
          echo '<span class="badge '.$rc[$u['role']].'">'.ucfirst($u['role']).'</span>';
          ?>
        </td>
        <td style="font-size:13px"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        <td>
          <?php if ($u['role'] != 'admin'): ?>
            <a href="?del=<?= $u['user_id'] ?>" class="btn btn-danger btn-sm"
               onclick="return confirm('Delete <?= htmlspecialchars($u['name']) ?>?')">🗑 Delete</a>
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
