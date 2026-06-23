<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';

$error = '';

// Already logged in → redirect
if (!empty($_SESSION['user_id'])) {
    header('Location: /hrms/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['email']   = $user['email'];

            switch ($user['role']) {
                case 'hr':       header('Location: /hrms/dashboard/hr_dashboard.php'); break;
                case 'manager':  header('Location: /hrms/dashboard/manager_dashboard.php'); break;
                default:         header('Location: /hrms/dashboard/employee_dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login — HRMS</title>
  <meta name="description" content="Login to the HR Management System">
  <link rel="stylesheet" href="/hrms/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card fade-in">
    <div class="login-logo">
      <div class="logo-icon">HR</div>
      <h1>HRMS Portal</h1>
      <p>Sign in to your workspace</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><span></span> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" for="email">Email Address</label>
        <input class="form-control" type="email" id="email" name="email"
               placeholder="you@hrms.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <div class="form-group" style="margin-bottom:22px">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password"
               placeholder="••••••••" required>
      </div>
      <button class="btn btn-primary w-full" type="submit" style="justify-content:center;padding:12px">
        Sign In →
      </button>
    </form>

    <div class="login-hint">
      <p style="font-weight:600;color:var(--text-secondary);margin-bottom:8px">🔑 Demo Credentials (Password: <strong>Password@123</strong>)</p>
      <code>HR Manager: hr@hrms.com</code>
      <code>Manager: manager@hrms.com</code>
      <code>Employee: alice@hrms.com</code>
    </div>
  </div>
</div>
</body>
</html>
