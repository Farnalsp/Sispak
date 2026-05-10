<?php
// ─── Konfigurasi Database ───────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_sispak');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("
    <div style='font-family:sans-serif;max-width:600px;margin:60px auto;padding:24px;
                background:#fee2e2;border:1px solid #ef4444;border-radius:12px;'>
        <h3 style='color:#b91c1c'>❌ Koneksi Database Gagal</h3>
        <p>Pastikan <strong>Laragon sudah berjalan</strong> dan database <strong>db_sispak</strong> sudah dibuat.</p>
        <p>Jalankan terlebih dahulu: <a href='/Sispak/install.php'>http://localhost/Sispak/install.php</a></p>
        <hr style='border-color:#fca5a5;margin:12px 0'>
        <code style='font-size:.85rem;color:#7f1d1d'>" . htmlspecialchars($e->getMessage()) . "</code>
    </div>");
}
