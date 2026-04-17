<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] == 'student' ? 'student/dashboard.php' : ($_SESSION['role'] == 'teacher' ? 'teacher/dashboard.php' : 'admin/dashboard.php')));
    exit;
}
include 'config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $pass  = md5($_POST['password']);
    $res   = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND password='$pass'");
    if (mysqli_num_rows($res) == 1) {
        $user = mysqli_fetch_assoc($res);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name']    = $user['name'];
        $_SESSION['role']    = $user['role'];
        if ($user['role'] == 'student')  header("Location: student/dashboard.php");
        elseif ($user['role'] == 'teacher') header("Location: teacher/dashboard.php");
        else header("Location: admin/dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Assignment System</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <div class="login-logo">
      <div class="icon">🎓</div>
      <h1>Assignment Submission &amp;<br>Plagiarism Monitor</h1>
      <p>Group 5 — SAD Project</p>
    </div>
    <?php if ($error): ?>
      <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="your@email.com" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
        🔐 Login
      </button>
    </form>
    <p style="text-align:center;margin-top:18px;font-size:12px;color:#aaa;">
      Demo: admin@school.com / admin123
    </p>
  </div>
</div>
</body>
</html>
