<?php
session_start();
if (isset($_SESSION['admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../config.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username']  = $admin['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Sistem Pakar</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',sans-serif;background:#0b0f1a;color:#e2e8f0;
         min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
    .box{background:#161d2e;border:1px solid #263050;border-radius:18px;
         padding:40px 36px;width:100%;max-width:400px}
    h1{font-size:1.4rem;font-weight:800;margin-bottom:6px;text-align:center}
    .sub{color:#94a3b8;font-size:.85rem;text-align:center;margin-bottom:28px}
    .form-group{margin-bottom:16px}
    label{display:block;font-size:.83rem;font-weight:600;color:#94a3b8;margin-bottom:7px}
    input[type="text"],input[type="password"]{
      width:100%;padding:12px 14px;border-radius:10px;
      background:#111827;border:1.5px solid #263050;
      color:#e2e8f0;font-family:inherit;font-size:.93rem;outline:none;
      transition:border-color .2s,box-shadow .2s
    }
    input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.2)}
    .btn{width:100%;padding:13px;border-radius:10px;border:none;cursor:pointer;
         background:linear-gradient(135deg,#6366f1,#7c3aed);
         color:#fff;font-size:.95rem;font-weight:700;font-family:inherit;
         transition:all .2s;margin-top:6px}
    .btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(99,102,241,.4)}
    .alert{padding:12px 14px;border-radius:8px;font-size:.83rem;margin-bottom:18px;
           background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#fca5a5}
    .back{display:block;text-align:center;margin-top:18px;color:#64748b;font-size:.82rem;text-decoration:none}
    .back:hover{color:#818cf8}
  </style>
</head>
<body>
<div class="box">
  <h1>🔐 Admin Login</h1>
  <p class="sub">Masuk untuk melihat data diagnosa</p>

  <?php if ($error): ?>
  <div class="alert">❌ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="">
    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" placeholder="admin"
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="username">
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password">
    </div>
    <button type="submit" class="btn">Masuk →</button>
  </form>
  <a href="../index.php" class="back">← Kembali ke Sistem Pakar</a>
</div>
</body>
</html>
