<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../config.php';

// Handle delete
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $pdo->prepare("DELETE FROM diagnosa WHERE id = ?")->execute([$_GET['hapus']]);
    header('Location: dashboard.php?msg=deleted');
    exit;
}

// Statistik
$total       = $pdo->query("SELECT COUNT(*) FROM diagnosa")->fetchColumn();
$jmlCorona   = $pdo->query("SELECT COUNT(*) FROM diagnosa WHERE hasil LIKE '%Coronavirus%'")->fetchColumn();
$jmlHanta    = $pdo->query("SELECT COUNT(*) FROM diagnosa WHERE hasil = 'Hantavirus'")->fetchColumn();
$jmlTidak    = $pdo->query("SELECT COUNT(*) FROM diagnosa WHERE hasil = 'Tidak Teridentifikasi'")->fetchColumn();

// Data
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM diagnosa WHERE nama LIKE ? ORDER BY created_at DESC");
    $stmt->execute(['%' . $search . '%']);
} else {
    $stmt = $pdo->query("SELECT * FROM diagnosa ORDER BY created_at DESC");
}
$rows = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — Data Diagnosa</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{
      --bg:#0b0f1a;--bg2:#111827;--card:#161d2e;--card2:#1e2740;
      --border:#263050;--accent:#6366f1;--accent2:#818cf8;
      --text:#e2e8f0;--text2:#94a3b8;--text3:#64748b;
      --corona:#f97316;--hanta:#22c55e;
      --danger:#ef4444;--warn:#f59e0b;--success:#10b981;
    }
    body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}

    /* ── Top bar ── */
    .topbar{background:var(--card);border-bottom:1px solid var(--border);
            padding:16px 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
    .topbar h1{font-size:1.1rem;font-weight:700}
    .topbar-right{display:flex;align-items:center;gap:12px}
    .user-pill{font-size:.82rem;color:var(--text2);background:var(--bg2);
               border:1px solid var(--border);padding:6px 14px;border-radius:999px}
    .btn-logout{padding:7px 16px;border-radius:8px;border:1px solid rgba(239,68,68,.4);
                background:rgba(239,68,68,.1);color:#fca5a5;font-size:.82rem;
                font-weight:600;text-decoration:none;transition:all .2s}
    .btn-logout:hover{background:rgba(239,68,68,.2)}

    /* ── Wrap ── */
    .wrap{max-width:1100px;margin:0 auto;padding:28px 20px 60px}

    /* ── Stats ── */
    .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px}
    @media(max-width:640px){.stats{grid-template-columns:1fr 1fr}}
    .stat-card{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:18px 20px}
    .stat-val{font-size:1.8rem;font-weight:800;line-height:1;margin-bottom:4px}
    .stat-val.total{color:var(--accent2)}
    .stat-val.corona{color:var(--corona)}
    .stat-val.hanta{color:var(--hanta)}
    .stat-val.none{color:var(--text3)}
    .stat-label{font-size:.78rem;color:var(--text3)}

    /* ── Alert ── */
    .alert-ok{padding:11px 16px;border-radius:8px;margin-bottom:16px;font-size:.83rem;
              background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:var(--success)}

    /* ── Search ── */
    .toolbar{display:flex;justify-content:space-between;align-items:center;
             gap:12px;flex-wrap:wrap;margin-bottom:16px}
    .search-wrap{display:flex;gap:8px;flex:1;max-width:320px}
    .search-wrap input{flex:1;padding:9px 14px;border-radius:8px;
                       background:var(--bg2);border:1.5px solid var(--border);
                       color:var(--text);font-family:inherit;font-size:.85rem;outline:none}
    .search-wrap input:focus{border-color:var(--accent)}
    .search-wrap button{padding:9px 16px;border-radius:8px;border:none;cursor:pointer;
                        background:var(--accent);color:#fff;font-size:.85rem;font-weight:600;font-family:inherit}
    .count{font-size:.83rem;color:var(--text3)}

    /* ── Table ── */
    .tbl-wrap{overflow-x:auto;border-radius:12px;border:1px solid var(--border)}
    table{width:100%;border-collapse:collapse;font-size:.83rem}
    thead tr{background:var(--card2)}
    th{padding:12px 14px;text-align:left;font-size:.72rem;font-weight:700;text-transform:uppercase;
       letter-spacing:.5px;color:var(--text3);border-bottom:1px solid var(--border);white-space:nowrap}
    td{padding:12px 14px;border-bottom:1px solid rgba(38,48,80,.5);vertical-align:middle}
    tr:last-child td{border-bottom:none}
    tr:hover td{background:rgba(30,39,64,.5)}

    .hasil-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.74rem;font-weight:700}
    .hasil-badge.corona{background:rgba(249,115,22,.15);color:var(--corona)}
    .hasil-badge.hanta{background:rgba(34,197,94,.15);color:var(--hanta)}
    .hasil-badge.none{background:rgba(100,116,139,.12);color:var(--text3)}
    .hasil-badge.both{background:rgba(99,102,241,.15);color:var(--accent2)}

    .score{font-weight:600}
    .score.corona{color:var(--corona)}
    .score.hanta{color:var(--hanta)}

    .btn-del{padding:4px 10px;border-radius:6px;border:1px solid rgba(239,68,68,.3);
             background:rgba(239,68,68,.08);color:#fca5a5;font-size:.74rem;
             font-weight:600;text-decoration:none;transition:all .2s;cursor:pointer}
    .btn-del:hover{background:rgba(239,68,68,.2)}

    .empty{text-align:center;padding:48px 20px;color:var(--text3);font-size:.9rem}

    /* ── Gejala toggle ── */
    .detail-toggle{color:var(--accent2);cursor:pointer;font-size:.78rem;text-decoration:underline}
    .gejala-detail{display:none;margin-top:8px;font-size:.76rem;color:var(--text2);line-height:1.8}
    .gejala-detail.open{display:block}
    .g-row{display:flex;gap:6px;align-items:baseline}
    .g-code{font-weight:700;color:var(--text);min-width:32px}
  </style>
</head>
<body>

<div class="topbar">
  <h1>📊 Dashboard Admin — Data Diagnosa</h1>
  <div class="topbar-right">
    <span class="user-pill">👤 <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
    <a href="logout.php" class="btn-logout">Keluar</a>
  </div>
</div>

<div class="wrap">

  <?php if ($msg === 'deleted'): ?>
  <div class="alert-ok">✅ Data berhasil dihapus.</div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats">
    <div class="stat-card"><div class="stat-val total"><?= $total ?></div><div class="stat-label">Total Diagnosa</div></div>
    <div class="stat-card"><div class="stat-val corona"><?= $jmlCorona ?></div><div class="stat-label">Coronavirus</div></div>
    <div class="stat-card"><div class="stat-val hanta"><?= $jmlHanta ?></div><div class="stat-label">Hantavirus</div></div>
    <div class="stat-card"><div class="stat-val none"><?= $jmlTidak ?></div><div class="stat-label">Tidak Teridentifikasi</div></div>
  </div>

  <!-- Toolbar -->
  <div class="toolbar">
    <form method="GET" action="" class="search-wrap">
      <input type="text" name="q" placeholder="Cari nama pasien…" value="<?= htmlspecialchars($search) ?>">
      <button type="submit">Cari</button>
    </form>
    <span class="count"><?= count($rows) ?> record<?= count($rows) !== 1 ? 's' : '' ?></span>
  </div>

  <!-- Table -->
  <div class="tbl-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Nama Pasien</th>
          <th>Tanggal</th>
          <th>Hasil Diagnosa</th>
          <th>Skor Corona</th>
          <th>Skor Hanta</th>
          <th>Aturan</th>
          <th>Detail Gejala</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
        <tr><td colspan="9"><div class="empty">Belum ada data diagnosa.</div></td></tr>
        <?php else: ?>
        <?php foreach ($rows as $i => $row): ?>
        <?php
          // Badge class
          if (stripos($row['hasil'], 'Coronavirus') !== false && stripos($row['hasil'], 'Hantavirus') !== false) $bc = 'both';
          elseif (stripos($row['hasil'], 'Coronavirus') !== false) $bc = 'corona';
          elseif (stripos($row['hasil'], 'Hantavirus') !== false) $bc = 'hanta';
          else $bc = 'none';
        ?>
        <tr>
          <td style="color:var(--text3)"><?= $row['id'] ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($row['nama']) ?></td>
          <td style="color:var(--text2);white-space:nowrap"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
          <td><span class="hasil-badge <?= $bc ?>"><?= htmlspecialchars($row['hasil']) ?></span></td>
          <td><span class="score corona"><?= $row['skor_corona'] ?>%</span></td>
          <td><span class="score hanta"><?= $row['skor_hanta'] ?>%</span></td>
          <td style="color:var(--text3);font-size:.76rem"><?= htmlspecialchars($row['aturan'] ?: '—') ?></td>
          <td>
            <span class="detail-toggle" onclick="toggleDetail(<?= $row['id'] ?>)">Lihat ▾</span>
            <div class="gejala-detail" id="det_<?= $row['id'] ?>">
              <?php
              $gFields = ['g01'=>'Demam','g02'=>'Batuk','g03'=>'Sesak','g04'=>'Penciuman','g05'=>'Perasa',
                          'g06'=>'Kelelahan','g07'=>'Sakit kepala','g08'=>'Mual','g09'=>'Nyeri dada',
                          'g10'=>'Menggigil','g11'=>'Kontak hewan','g12'=>'Syok TD'];
              foreach ($gFields as $f => $lbl):
                $val = $row[$f];
                // For scale (g01-g03, g06-g10): show number; for boolean (g04,g05,g11,g12): show ya/tidak
                $boolFields = ['g04','g05','g11','g12'];
                $display = in_array($f,$boolFields) ? ($val ? 'Ya' : 'Tidak') : $val.'/10';
              ?>
              <div class="g-row">
                <span class="g-code"><?= strtoupper($f) ?></span>
                <span><?= $lbl ?>: <strong><?= $display ?></strong></span>
              </div>
              <?php endforeach; ?>
            </div>
          </td>
          <td>
            <a href="?hapus=<?= $row['id'] ?>" class="btn-del"
               onclick="return confirm('Hapus data <?= htmlspecialchars(addslashes($row['nama'])) ?>?')">Hapus</a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>

<script>
function toggleDetail(id) {
  const el = document.getElementById('det_' + id);
  el.classList.toggle('open');
}
</script>
</body>
</html>
