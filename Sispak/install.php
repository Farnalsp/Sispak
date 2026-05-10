<?php
/**
 * install.php — Jalankan SATU KALI untuk membuat database & tabel.
 * Setelah berhasil, HAPUS file ini demi keamanan.
 */
$host = 'localhost';
$user = 'root';
$pass = '';

$steps = [];

try {
    // Konek tanpa pilih database
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass,
                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    // 1. Buat database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS db_sispak CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $steps[] = ['ok', 'Database <strong>db_sispak</strong> berhasil dibuat / sudah ada.'];

    // 2. Pilih database
    $pdo->exec("USE db_sispak");

    // 3. Tabel diagnosa (buat jika belum ada)
    $pdo->exec("CREATE TABLE IF NOT EXISTS diagnosa (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        nama          VARCHAR(255) NOT NULL,
        g01 TINYINT NOT NULL DEFAULT 0, g02 TINYINT NOT NULL DEFAULT 0,
        g03 TINYINT NOT NULL DEFAULT 0, g04 TINYINT NOT NULL DEFAULT 0,
        g05 TINYINT NOT NULL DEFAULT 0, g06 TINYINT NOT NULL DEFAULT 1,
        g07 TINYINT NOT NULL DEFAULT 0, g08 TINYINT NOT NULL DEFAULT 0,
        g09 TINYINT NOT NULL DEFAULT 0, g10 TINYINT NOT NULL DEFAULT 0,
        g11 TINYINT NOT NULL DEFAULT 0, g12 TINYINT NOT NULL DEFAULT 0,
        g13 TINYINT NOT NULL DEFAULT 0, g14 TINYINT NOT NULL DEFAULT 0,
        g15 TINYINT NOT NULL DEFAULT 0, g16 TINYINT NOT NULL DEFAULT 0,
        g17 TINYINT NOT NULL DEFAULT 0, g18 TINYINT NOT NULL DEFAULT 0,
        g19 TINYINT NOT NULL DEFAULT 0, g20 TINYINT NOT NULL DEFAULT 0,
        hasil         VARCHAR(100),
        skor_corona   DECIMAL(5,2),
        skor_hanta    DECIMAL(5,2),
        aturan        VARCHAR(255),
        created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Tambah kolom g13-g20 jika belum ada (untuk upgrade dari versi lama)
    $newCols = [
        'g13'=>'Nyeri tenggorokan (0/1)', 'g14'=>'Hidung tersumbat/pilek (0/1)',
        'g15'=>'Nyeri perut/kram (0/1)',  'g16'=>'Delirium/kebingungan (0/1)',
        'g17'=>'Penurunan nafsu makan (0/1)', 'g18'=>'Ruam/bintik merah (0/1)',
        'g19'=>'Nyeri sendi parah (0/1)', 'g20'=>'Gejala memburuk < 48 jam (0/1)',
    ];
    foreach ($newCols as $col => $comment) {
        try {
            $pdo->exec("ALTER TABLE diagnosa ADD COLUMN $col TINYINT NOT NULL DEFAULT 0 COMMENT '$comment'");
        } catch (PDOException $ex) {
            // kolom sudah ada — abaikan
        }
    }
    $steps[] = ['ok', 'Tabel <strong>diagnosa</strong> (20 gejala) berhasil disiapkan.'];

    // 4. Tabel admin
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        username   VARCHAR(100) NOT NULL UNIQUE,
        password   VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['ok', 'Tabel <strong>admin</strong> berhasil dibuat.'];

    // 5. Insert akun admin default (username: admin / password: admin123)
    $hash = password_hash('admin123', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO admin (username, password) VALUES (?, ?)");
    $stmt->execute(['admin', $hash]);
    $steps[] = ['ok', 'Akun admin default dibuat: <strong>username:</strong> admin | <strong>password:</strong> admin123'];

    $success = true;

} catch (PDOException $e) {
    $steps[] = ['err', 'Error: ' . htmlspecialchars($e->getMessage())];
    $success = false;
}
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Instalasi Sistem Pakar</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body{font-family:'Inter',sans-serif;background:#0b0f1a;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
    .box{background:#161d2e;border:1px solid #263050;border-radius:16px;padding:36px 40px;max-width:520px;width:100%}
    h1{font-size:1.4rem;margin-bottom:6px}
    .sub{color:#94a3b8;font-size:.9rem;margin-bottom:24px}
    .step{display:flex;gap:12px;align-items:flex-start;padding:10px 0;border-bottom:1px solid #1e2740}
    .step:last-child{border-bottom:none}
    .icon{font-size:1.1rem;margin-top:1px}
    .step-text{font-size:.9rem}
    .actions{margin-top:24px;display:flex;gap:12px;flex-wrap:wrap}
    .btn{display:inline-block;padding:11px 24px;border-radius:10px;font-size:.9rem;font-weight:600;text-decoration:none;color:#fff;font-family:inherit}
    .btn-primary{background:linear-gradient(135deg,#6366f1,#7c3aed)}
    .btn-secondary{background:#1e2740;border:1px solid #263050;color:#94a3b8}
    .warn{margin-top:20px;padding:14px;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.3);border-radius:10px;font-size:.82rem;color:#fbbf24}
  </style>
</head>
<body>
<div class="box">
  <h1>⚙ Instalasi Sistem Pakar Virus</h1>
  <p class="sub">Proses setup database dan tabel</p>
  <?php foreach ($steps as [$type, $msg]): ?>
  <div class="step">
    <span class="icon"><?= $type === 'ok' ? '✅' : '❌' ?></span>
    <span class="step-text"><?= $msg ?></span>
  </div>
  <?php endforeach; ?>
  <div class="actions">
    <?php if ($success): ?>
    <a href="/Sispak/index.php" class="btn btn-primary">Buka Aplikasi →</a>
    <a href="/Sispak/admin/login.php" class="btn btn-secondary">Admin Login</a>
    <?php endif; ?>
  </div>
  <div class="warn">
    ⚠ <strong>Penting:</strong> Setelah instalasi berhasil, hapus file <code>install.php</code> dari server demi keamanan.
  </div>
</div>
</body>
</html>
