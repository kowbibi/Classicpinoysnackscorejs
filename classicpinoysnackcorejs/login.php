<?php
require_once __DIR__ . '/auth.php';

$usersFile = __DIR__ . '/users.json';
if (!file_exists($usersFile)) {
  $seed = [ [ 'username' => 'super', 'password' => password_hash('super123', PASSWORD_DEFAULT), 'role' => 'superadmin', 'active' => true ] ];
  file_put_contents($usersFile, json_encode($seed, JSON_PRETTY_PRINT));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  $users = json_decode(file_get_contents($usersFile), true) ?: [];
  foreach ($users as $u) {
    if ($u['username'] === $username && ($u['active'] ?? true)) {
      if (password_verify($password, $u['password'])) {
        $_SESSION['user'] = [ 'username' => $u['username'], 'role' => $u['role'] ];
        header('Location: dashboard.php');
        exit;
      }
    }
  }
  $error = 'Invalid credentials or inactive account';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login</title>
  <style>
    body { font-family: Arial, sans-serif; background:#fafafa; display:flex; align-items:center; justify-content:center; height:100vh; }
    .card { background:#fff; padding:24px; border:1px solid #ddd; border-radius:8px; width:320px; }
    input { width:100%; padding:8px; margin:6px 0; }
    button { width:100%; padding:10px; background:#1976d2; color:#fff; border:0; border-radius:6px; cursor:pointer; }
    .error { color:#c62828; margin-top:8px; }
  </style>
</head>
<body>
  <form class="card" method="post">
    <h2>Admin Login</h2>
    <input name="username" placeholder="Username" required>
    <input name="password" type="password" placeholder="Password" required>
    <button type="submit">Sign in</button>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <p style="margin-top:10px; font-size:12px; color:#555">Default: super / super123</p>
  </form>
</body>
</html>
