<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../config.php';

// Handle delete
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $pdo->prepare("DELETE FROM diagnosa WHERE id = ?")->execute([$_GET['hapus']]);
    header('Location: dashboard.php?msg=deleted'); exit;
}

$total     = $pdo->query("SELECT COUNT(*) FROM diagnosa")->fetchColumn();
$jmlCorona = $pdo->query("SELECT COUNT(*) FROM diagnosa WHERE hasil LIKE '%Coronavirus%'")->fetchColumn();
$jmlHanta  = $pdo->query("SELECT COUNT(*) FROM diagnosa WHERE hasil = 'Hantavirus'")->fetchColumn();
$jmlTidak  = $pdo->query("SELECT COUNT(*) FROM diagnosa WHERE hasil = 'Tidak Teridentifikasi'")->fetchColumn();

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM diagnosa WHERE nama LIKE ? ORDER BY created_at DESC");
    $stmt->execute(['%'.$search.'%']);
} else {
    $stmt = $pdo->query("SELECT * FROM diagnosa ORDER BY created_at DESC");
}
$rows = $stmt->fetchAll();
$msg  = $_GET['msg'] ?? '';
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

    .wrap{max-width:1150px;margin:0 auto;padding:28px 20px 60px}

    .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px}
    @media(max-width:640px){.stats{grid-template-columns:1fr 1fr}}
    .stat-card{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:18px 20px}
    .stat-val{font-size:1.8rem;font-weight:800;line-height:1;margin-bottom:4px}
    .stat-val.total{color:var(--accent2)} .stat-val.corona{color:var(--corona)}
    .stat-val.hanta{color:var(--hanta)}  .stat-val.none{color:var(--text3)}
    .stat-label{font-size:.78rem;color:var(--text3)}

    .alert-ok{padding:11px 16px;border-radius:8px;margin-bottom:16px;font-size:.83rem;
              background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);color:var(--success)}

    .toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
    .search-wrap{display:flex;gap:8px;flex:1;max-width:320px}
    .search-wrap input{flex:1;padding:9px 14px;border-radius:8px;background:var(--bg2);
                       border:1.5px solid var(--border);color:var(--text);font-family:inherit;font-size:.85rem;outline:none}
    .search-wrap input:focus{border-color:var(--accent)}
    .search-wrap button{padding:9px 16px;border-radius:8px;border:none;cursor:pointer;
                        background:var(--accent);color:#fff;font-size:.85rem;font-weight:600;font-family:inherit}
    .count{font-size:.83rem;color:var(--text3)}

    .tbl-wrap{overflow-x:auto;border-radius:12px;border:1px solid var(--border)}
    table{width:100%;border-collapse:collapse;font-size:.83rem}
    thead tr{background:var(--card2)}
    th{padding:12px 14px;text-align:left;font-size:.72rem;font-weight:700;text-transform:uppercase;
       letter-spacing:.5px;color:var(--text3);border-bottom:1px solid var(--border);white-space:nowrap}
    td{padding:12px 14px;border-bottom:1px solid rgba(38,48,80,.5);vertical-align:middle}
    tr:last-child td{border-bottom:none}
    tr:hover td{background:rgba(30,39,64,.4)}

    .hasil-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.74rem;font-weight:700}
    .hasil-badge.corona{background:rgba(249,115,22,.15);color:var(--corona)}
    .hasil-badge.hanta{background:rgba(34,197,94,.15);color:var(--hanta)}
    .hasil-badge.none{background:rgba(100,116,139,.12);color:var(--text3)}
    .hasil-badge.both{background:rgba(99,102,241,.15);color:var(--accent2)}
    .score{font-weight:600} .score.corona{color:var(--corona)} .score.hanta{color:var(--hanta)}

    .btn-del{padding:5px 12px;border-radius:7px;border:1px solid rgba(239,68,68,.35);
             background:rgba(239,68,68,.08);color:#fca5a5;font-size:.76rem;
             font-weight:600;cursor:pointer;font-family:inherit;transition:all .2s}
    .btn-del:hover{background:rgba(239,68,68,.2)}

    .empty{text-align:center;padding:48px 20px;color:var(--text3);font-size:.9rem}

    /* Detail gejala */
    .detail-toggle{color:var(--accent2);cursor:pointer;font-size:.77rem;text-decoration:underline;white-space:nowrap}
    .gejala-detail{display:none;margin-top:10px;padding:12px;background:var(--bg);
                   border-radius:10px;border:1px solid var(--border)}
    .gejala-detail.open{display:block}
    .g-grid{display:grid;grid-template-columns:1fr 1fr;gap:4px 16px}
    .g-row{display:flex;gap:6px;align-items:baseline;padding:3px 0;font-size:.76rem}
    .g-code{font-weight:700;color:var(--text);min-width:30px}

    /* ── Custom Modal ── */
    .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:1000;
                   display:none;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
    .modal-overlay.open{display:flex;animation:fadeIn .2s ease}
    @keyframes fadeIn{from{opacity:0}to{opacity:1}}
    .modal-box{background:var(--card);border:1px solid var(--border);border-radius:16px;
               padding:28px 32px;max-width:400px;width:90%;text-align:center;
               animation:slideUp .22s ease}
    @keyframes slideUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
    .modal-icon{font-size:2.5rem;margin-bottom:12px}
    .modal-title{font-size:1.1rem;font-weight:800;margin-bottom:6px}
    .modal-msg{font-size:.88rem;color:var(--text2);margin-bottom:22px;line-height:1.6}
    .modal-name{color:var(--text);font-weight:700}
    .modal-actions{display:flex;gap:10px;justify-content:center}
    .modal-btn{padding:10px 24px;border-radius:10px;font-size:.9rem;font-weight:700;
               cursor:pointer;font-family:inherit;border:none;transition:all .2s}
    .modal-btn.cancel{background:var(--card2);border:1.5px solid var(--border);color:var(--text2)}
    .modal-btn.cancel:hover{color:var(--text);border-color:var(--accent2)}
    .modal-btn.confirm{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff}
    .modal-btn.confirm:hover{transform:translateY(-1px);box-shadow:0 4px 16px rgba(239,68,68,.4)}
  </style>
</head>
<body>

<!-- ── Custom Delete Modal ── -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal-box">
    <div class="modal-icon">🗑️</div>
    <div class="modal-title">Hapus Data Diagnosa?</div>
    <div class="modal-msg">
      Anda akan menghapus data diagnosa atas nama<br>
      <span class="modal-name" id="modalName">—</span>.<br>
      Tindakan ini <strong>tidak dapat dibatalkan</strong>.
    </div>
    <div class="modal-actions">
      <button class="modal-btn cancel" onclick="closeModal()">Batal</button>
      <a href="#" id="modalConfirmBtn" class="modal-btn confirm">Ya, Hapus</a>
    </div>
  </div>
</div>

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

  <div class="stats">
    <div class="stat-card"><div class="stat-val total"><?= $total ?></div><div class="stat-label">Total Diagnosa</div></div>
    <div class="stat-card"><div class="stat-val corona"><?= $jmlCorona ?></div><div class="stat-label">Coronavirus</div></div>
    <div class="stat-card"><div class="stat-val hanta"><?= $jmlHanta ?></div><div class="stat-label">Hantavirus</div></div>
    <div class="stat-card"><div class="stat-val none"><?= $jmlTidak ?></div><div class="stat-label">Tidak Teridentifikasi</div></div>
  </div>

  <div class="toolbar">
    <form method="GET" action="" class="search-wrap">
      <input type="text" name="q" placeholder="Cari nama pasien…" value="<?= htmlspecialchars($search) ?>">
      <button type="submit">Cari</button>
    </form>
    <span class="count"><?= count($rows) ?> record<?= count($rows) !== 1 ? 's' : '' ?></span>
  </div>

  <div class="tbl-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Nama Pasien</th><th>Tanggal</th><th>Hasil Diagnosa</th>
          <th>Skor Corona</th><th>Skor Hanta</th><th>Aturan</th>
          <th>Detail Gejala</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
        <tr><td colspan="9"><div class="empty">Belum ada data diagnosa.</div></td></tr>
        <?php else: foreach ($rows as $row):
          if (stripos($row['hasil'],'Coronavirus')!==false && stripos($row['hasil'],'Hantavirus')!==false) $bc='both';
          elseif (stripos($row['hasil'],'Coronavirus')!==false) $bc='corona';
          elseif (stripos($row['hasil'],'Hantavirus')!==false) $bc='hanta';
          else $bc='none';
        ?>
        <tr>
          <td style="color:var(--text3)"><?= $row['id'] ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($row['nama']) ?></td>
          <td style="color:var(--text2);white-space:nowrap"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
          <td><span class="hasil-badge <?= $bc ?>"><?= htmlspecialchars($row['hasil']) ?></span></td>
          <td><span class="score corona"><?= $row['skor_corona'] ?>%</span></td>
          <td><span class="score hanta"><?= $row['skor_hanta'] ?>%</span></td>
          <td style="color:var(--text3);font-size:.75rem"><?= htmlspecialchars($row['aturan'] ?: '—') ?></td>
          <td>
            <span class="detail-toggle" onclick="toggleDetail(<?= $row['id'] ?>)">Lihat ▾</span>
            <div class="gejala-detail" id="det_<?= $row['id'] ?>">
              <?php
              $gFields = [
                'g01'=>'Demam tinggi','g02'=>'Batuk kering','g03'=>'Sesak napas',
                'g04'=>'Hilang penciuman','g05'=>'Hilang perasa','g06'=>'Kelelahan (skala)',
                'g07'=>'Sakit kepala','g08'=>'Mual/diare','g09'=>'Nyeri dada',
                'g10'=>'Menggigil','g11'=>'Kontak hewan','g12'=>'Syok TD',
                'g13'=>'Nyeri tenggorokan','g14'=>'Hidung tersumbat',
                'g15'=>'Nyeri perut','g16'=>'Delirium/kebingungan',
                'g17'=>'Turun nafsu makan','g18'=>'Ruam merah',
                'g19'=>'Nyeri sendi parah','g20'=>'Gejala < 48 jam',
              ];
              ?>
              <div class="g-grid">
              <?php foreach ($gFields as $f => $lbl):
                $val = $row[$f] ?? 0;
                if ($f === 'g06') {
                  $display = $val . ' / 5';
                  $color   = $val >= 3 ? '#f97316' : '#10b981';
                } else {
                  $display = $val ? 'Ya' : 'Tidak';
                  $color   = $val ? '#f97316' : '#64748b';
                }
              ?>
              <div class="g-row">
                <span class="g-code"><?= strtoupper($f) ?></span>
                <span><?= $lbl ?>: <strong style="color:<?= $color ?>"><?= $display ?></strong></span>
              </div>
              <?php endforeach; ?>
              </div>
            </div>
          </td>
          <td>
            <button class="btn-del"
              onclick="openModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['nama'])) ?>')">
              Hapus
            </button>
          </td>
        </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

</div>

<script>
function toggleDetail(id) {
  document.getElementById('det_' + id).classList.toggle('open');
}

function openModal(id, nama) {
  document.getElementById('modalName').textContent = nama;
  document.getElementById('modalConfirmBtn').href = '?hapus=' + id;
  document.getElementById('deleteModal').classList.add('open');
}

function closeModal() {
  document.getElementById('deleteModal').classList.remove('open');
}

// Tutup modal kalau klik di luar box
document.getElementById('deleteModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});

// Tutup dengan Escape
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeModal();
});
</script>
</body>
</html>
