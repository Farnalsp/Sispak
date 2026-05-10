<?php
session_start();
if (!isset($_SESSION['hasil_diagnosa'])) {
    header('Location: index.php');
    exit;
}
$d = $_SESSION['hasil_diagnosa'];
unset($_SESSION['hasil_diagnosa']); // consume

// Gejala labels
$gLabel = [
    'G01'=>'Demam tinggi','G02'=>'Batuk kering','G03'=>'Sesak napas',
    'G04'=>'Hilang penciuman','G05'=>'Hilang perasa','G06'=>'Kelelahan & nyeri otot',
    'G07'=>'Sakit kepala','G08'=>'Mual/muntah/diare','G09'=>'Nyeri dada',
    'G10'=>'Menggigil & berkeringat','G11'=>'Kontak hewan pengerat','G12'=>'Penurunan tekanan darah',
];

// Determine recommendation
function getRekomendasi($hasil, $skorMax) {
    if ($skorMax >= 60 && $hasil !== 'Tidak Teridentifikasi') {
        return ['danger',
            '⚠ Segera Konsultasi ke Dokter',
            'Skor kecocokan gejala cukup tinggi. Segera periksakan diri ke fasilitas kesehatan atau IGD rumah sakit. Jangan tunda penanganan medis.'];
    } elseif ($skorMax >= 30) {
        return ['warn',
            '🔍 Pantau Gejala dengan Cermat',
            'Beberapa gejala terdeteksi. Istirahat cukup, perbanyak cairan, dan pantau perkembangan. Segera ke dokter jika memburuk dalam 1–2 hari.'];
    } else {
        return ['info',
            '✅ Pantau di Rumah',
            'Gejala masih sedikit / tidak teridentifikasi. Jaga kebersihan, istirahat cukup, dan kunjungi dokter jika ada gejala baru.'];
    }
}

$skorMax = max($d['skor_corona'], $d['skor_hanta']);
[$recType, $recTitle, $recMsg] = getRekomendasi($d['hasil'], $skorMax);
$showBoth = $d['diff'] <= 15 && $d['skor_corona'] > 0 && $d['skor_hanta'] > 0 && $d['skor_corona'] !== $d['skor_hanta'];
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hasil Diagnosa — <?= htmlspecialchars($d['nama']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{
      --bg:#0b0f1a;--bg2:#111827;--card:#161d2e;--card2:#1e2740;
      --border:#263050;--accent:#6366f1;--accent2:#818cf8;
      --text:#e2e8f0;--text2:#94a3b8;--text3:#64748b;
      --corona:#f97316;--hanta:#22c55e;
      --success:#10b981;--warn:#f59e0b;--danger:#ef4444;
      --radius:14px;
    }
    body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;line-height:1.6}
    .wrap{max-width:680px;margin:0 auto;padding:0 16px 80px}
    header{text-align:center;padding:44px 0 32px}
    header h1{font-size:clamp(1.3rem,3.5vw,1.9rem);font-weight:800;
              background:linear-gradient(135deg,#e0e7ff,var(--accent2));
              -webkit-background-clip:text;-webkit-text-fill-color:transparent;letter-spacing:-0.5px;margin-bottom:6px}
    header .meta{color:var(--text2);font-size:.88rem}
    header .meta strong{color:var(--text)}

    /* cards */
    .card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:16px;overflow:hidden}
    .card-head{padding:20px 24px;border-bottom:1px solid var(--border)}
    .card-head .pretitle{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text3);margin-bottom:6px}
    .card-head h2{font-size:1.2rem;font-weight:800}
    .card-head h2.corona{color:var(--corona)}
    .card-head h2.hanta{color:var(--hanta)}
    .card-head h2.none{color:var(--text2)}
    .card-body{padding:20px 24px}

    /* progress bar */
    .prog-item{margin-bottom:18px}
    .prog-item:last-child{margin-bottom:0}
    .prog-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}
    .prog-name{font-size:.9rem;font-weight:600}
    .prog-name.corona{color:var(--corona)}
    .prog-name.hanta{color:var(--hanta)}
    .prog-pct{font-size:.85rem;font-weight:700;color:var(--text2)}
    .bar-track{height:10px;background:var(--bg2);border-radius:999px;overflow:hidden}
    .bar-fill{height:100%;border-radius:999px;transition:width 1.2s cubic-bezier(.22,1,.36,1);width:0}
    .bar-fill.corona{background:linear-gradient(90deg,#f97316,#fb923c)}
    .bar-fill.hanta{background:linear-gradient(90deg,#22c55e,#4ade80)}

    /* section sub-titles */
    .sec{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:var(--text3);margin:0 0 12px}

    /* rules table */
    .rules-list{display:flex;flex-direction:column;gap:0}
    .rule-row{display:flex;align-items:flex-start;gap:12px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,.04)}
    .rule-row:last-child{border-bottom:none}
    .rule-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0;margin-top:5px}
    .rule-dot.fired{background:var(--success)}
    .rule-dot.off{background:var(--text3)}
    .rule-text{font-size:.83rem;color:var(--text2);flex:1}
    .rule-text .rid{font-weight:700;color:var(--text);font-size:.78rem}
    .rule-badge{font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:999px;flex-shrink:0}
    .rule-badge.fired{background:rgba(16,185,129,.15);color:var(--success)}
    .rule-badge.off{background:rgba(100,116,139,.1);color:var(--text3)}

    /* gejala tags */
    .tags{display:flex;flex-wrap:wrap;gap:8px}
    .tag{font-size:.78rem;font-weight:500;padding:4px 12px;border-radius:999px;border:1.5px solid}
    .tag.match{background:rgba(16,185,129,.1);border-color:rgba(16,185,129,.4);color:var(--success)}
    .tag.no{background:rgba(100,116,139,.1);border-color:rgba(100,116,139,.25);color:var(--text3)}

    /* recommendation */
    .rec-box{padding:16px 18px;border-radius:12px;display:flex;gap:14px;align-items:flex-start}
    .rec-box.danger{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3)}
    .rec-box.warn{background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.3)}
    .rec-box.info{background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.25)}
    .rec-icon{font-size:1.3rem;line-height:1;flex-shrink:0}
    .rec-title{font-size:.9rem;font-weight:700;margin-bottom:4px}
    .rec-box.danger .rec-title{color:var(--danger)}
    .rec-box.warn   .rec-title{color:var(--warn)}
    .rec-box.info   .rec-title{color:var(--success)}
    .rec-msg{font-size:.83rem;color:var(--text2);line-height:1.6}

    /* disclaimer */
    .disclaimer{background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.2);
                border-radius:10px;padding:14px 16px;font-size:.78rem;color:var(--text3);line-height:1.6}
    .disclaimer strong{color:var(--warn)}

    /* back btn */
    .btn-back{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;
              border-radius:10px;background:var(--card2);border:1.5px solid var(--border);
              color:var(--text2);font-size:.88rem;font-weight:600;cursor:pointer;
              font-family:inherit;text-decoration:none;transition:all .2s;margin-top:4px}
    .btn-back:hover{color:var(--text);border-color:var(--accent2)}

    /* divider */
    .div{height:1px;background:var(--border);margin:20px 0}

    /* id badge */
    .id-badge{display:inline-block;padding:3px 10px;border-radius:6px;
              background:rgba(99,102,241,.12);border:1px solid rgba(99,102,241,.3);
              font-size:.72rem;font-weight:600;color:var(--accent2)}
  </style>
</head>
<body>
<div class="wrap">

  <header>
    <h1>Hasil Diagnosa</h1>
    <p class="meta">Pasien: <strong><?= htmlspecialchars($d['nama']) ?></strong>
      &nbsp;<span class="id-badge">#<?= $d['id'] ?></span></p>
  </header>

  <!-- ── Skor Keyakinan ── -->
  <div class="card">
    <div class="card-head">
      <div class="pretitle">Diagnosa Utama</div>
      <h2 class="<?= $d['hasil'] === 'Coronavirus' ? 'corona' : ($d['hasil'] === 'Hantavirus' ? 'hanta' : 'none') ?>">
        <?= htmlspecialchars($d['hasil']) ?>
      </h2>
    </div>
    <div class="card-body">
      <p class="sec">Skor Kecocokan Gejala</p>
      <div class="prog-item">
        <div class="prog-top">
          <span class="prog-name corona">Coronavirus</span>
          <span class="prog-pct"><?= $d['skor_corona'] ?>%</span>
        </div>
        <div class="bar-track"><div class="bar-fill corona" data-w="<?= $d['skor_corona'] ?>"></div></div>
      </div>
      <div class="prog-item">
        <div class="prog-top">
          <span class="prog-name hanta">Hantavirus</span>
          <span class="prog-pct"><?= $d['skor_hanta'] ?>%</span>
        </div>
        <div class="bar-track"><div class="bar-fill hanta" data-w="<?= $d['skor_hanta'] ?>"></div></div>
      </div>
      <?php if ($showBoth): ?>
      <p style="margin-top:12px;font-size:.8rem;color:var(--text3)">
        ⚖ Selisih skor hanya <?= $d['diff'] ?>% — kedua penyakit muncul sebagai kemungkinan.
      </p>
      <?php endif; ?>
    </div>
  </div>

  <!-- ── Status Aturan ── -->
  <div class="card">
    <div class="card-head"><div class="pretitle">Forward Chaining</div><h2 style="font-size:1rem">Status Aturan IF-THEN</h2></div>
    <div class="card-body">
      <?php
      $allRules = array_merge(
          array_map(fn($r,$k)=>array_merge($r,['id'=>$k,'fired'=>true]),  array_values($d['fired']),   array_keys($d['fired'])),
          array_map(fn($r,$k)=>array_merge($r,['id'=>$k,'fired'=>false]), array_values($d['unfired']), array_keys($d['unfired']))
      );
      usort($allRules, fn($a,$b)=>strcmp($a['id'],$b['id']));
      ?>
      <div class="rules-list">
        <?php foreach ($allRules as $r): ?>
        <div class="rule-row">
          <div class="rule-dot <?= $r['fired'] ? 'fired' : 'off' ?>"></div>
          <div class="rule-text">
            <span class="rid"><?= $r['id'] ?>:</span>
            <?= htmlspecialchars($r['label']) ?>
          </div>
          <span class="rule-badge <?= $r['fired'] ? 'fired' : 'off' ?>"><?= $r['fired'] ? 'Terpenuhi' : 'Tidak' ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ── Kecocokan Gejala: Corona ── -->
  <?php if ($d['skor_corona'] > 0 || count($d['coronaAllG']) > 0): ?>
  <div class="card">
    <div class="card-head" style="border-color:rgba(249,115,22,.2)">
      <div class="pretitle">Kecocokan Gejala</div>
      <h2 class="corona" style="font-size:1rem">Coronavirus</h2>
    </div>
    <div class="card-body">
      <div class="tags">
        <?php foreach ($d['coronaAllG'] as $g): ?>
        <span class="tag <?= $d['G'][$g] ? 'match' : 'no' ?>">
          <?= $d['G'][$g] ? '✓' : '✗' ?> <?= $g ?>: <?= htmlspecialchars($gLabel[$g] ?? $g) ?>
        </span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Kecocokan Gejala: Hanta ── -->
  <?php if ($d['skor_hanta'] > 0 || count($d['hantaAllG']) > 0): ?>
  <div class="card">
    <div class="card-head" style="border-color:rgba(34,197,94,.2)">
      <div class="pretitle">Kecocokan Gejala</div>
      <h2 class="hanta" style="font-size:1rem">Hantavirus</h2>
    </div>
    <div class="card-body">
      <div class="tags">
        <?php foreach ($d['hantaAllG'] as $g): ?>
        <span class="tag <?= $d['G'][$g] ? 'match' : 'no' ?>">
          <?= $d['G'][$g] ? '✓' : '✗' ?> <?= $g ?>: <?= htmlspecialchars($gLabel[$g] ?? $g) ?>
        </span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Rekomendasi ── -->
  <div class="card">
    <div class="card-head"><h2 style="font-size:1rem">Rekomendasi Tindakan</h2></div>
    <div class="card-body">
      <div class="rec-box <?= $recType ?>">
        <span class="rec-icon">
          <?= $recType === 'danger' ? '🚨' : ($recType === 'warn' ? '⚠' : '✅') ?>
        </span>
        <div>
          <div class="rec-title"><?= $recTitle ?></div>
          <div class="rec-msg"><?= $recMsg ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Disclaimer ── -->
  <div class="disclaimer">
    <strong>⚠ Disclaimer:</strong> Hasil ini <u>bukan merupakan diagnosa medis resmi</u>.
    Sistem pakar ini bersifat pendukung keputusan awal berdasarkan gejala yang dipilih.
    Untuk diagnosa akurat, selalu konsultasikan dengan tenaga medis atau dokter profesional.
  </div>

  <div style="margin-top:20px">
    <a href="index.php" class="btn-back">← Diagnosa Ulang</a>
  </div>

</div>

<script>
// Animate progress bars
window.addEventListener('DOMContentLoaded', () => {
  setTimeout(() => {
    document.querySelectorAll('.bar-fill[data-w]').forEach(el => {
      el.style.width = el.dataset.w + '%';
    });
  }, 120);
});
</script>
</body>
</html>
