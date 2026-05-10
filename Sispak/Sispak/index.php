<?php
session_start();
$error = htmlspecialchars($_GET['error'] ?? '');

// Label gejala
$gejalaInfo = [
    'G01' => ['label' => 'Seberapa tinggi demam yang Anda rasakan?',              'type' => 'scale',  'hint' => '1 = Tidak demam',   'hint2' => '10 = Sangat tinggi'],
    'G02' => ['label' => 'Seberapa parah batuk yang Anda alami?',                  'type' => 'scale',  'hint' => '1 = Tidak batuk',    'hint2' => '10 = Sangat parah'],
    'G03' => ['label' => 'Seberapa parah sesak napas yang Anda rasakan?',          'type' => 'scale',  'hint' => '1 = Tidak sesak',    'hint2' => '10 = Sangat sesak'],
    'G04' => ['label' => 'Apakah Anda kehilangan indra penciuman (anosmia)?',      'type' => 'yn'],
    'G05' => ['label' => 'Apakah Anda kehilangan indra perasa (ageusia)?',         'type' => 'yn'],
    'G06' => ['label' => 'Seberapa parah kelelahan dan nyeri otot yang Anda rasakan?', 'type' => 'scale', 'hint' => '1 = Tidak lelah', 'hint2' => '10 = Sangat lemah'],
    'G07' => ['label' => 'Seberapa parah sakit kepala yang Anda alami?',           'type' => 'scale',  'hint' => '1 = Tidak sakit',   'hint2' => '10 = Sangat parah'],
    'G08' => ['label' => 'Seberapa parah mual, muntah, atau diare yang Anda rasakan?', 'type' => 'scale', 'hint' => '1 = Tidak ada', 'hint2' => '10 = Sangat parah'],
    'G09' => ['label' => 'Seberapa parah nyeri dada mendalam yang Anda rasakan?', 'type' => 'scale',  'hint' => '1 = Tidak nyeri',   'hint2' => '10 = Sangat nyeri'],
    'G10' => ['label' => 'Seberapa parah menggigil dan berkeringat yang Anda alami?', 'type' => 'scale', 'hint' => '1 = Tidak ada', 'hint2' => '10 = Sangat parah'],
    'G11' => ['label' => 'Apakah Anda pernah kontak dengan hewan pengerat atau berada di area endemis Hantavirus?', 'type' => 'yn'],
    'G12' => ['label' => 'Apakah Anda mengalami penurunan tekanan darah secara tiba-tiba (syok)?', 'type' => 'yn'],
];
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Pakar — Diagnosa Penyakit Virus</title>
  <meta name="description" content="Sistem pakar diagnosa awal Coronavirus dan Hantavirus dengan metode Forward Chaining.">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{
      --bg:#0b0f1a; --bg2:#111827; --card:#161d2e; --card2:#1e2740;
      --border:#263050; --accent:#6366f1; --accent2:#818cf8;
      --text:#e2e8f0; --text2:#94a3b8; --text3:#64748b;
      --success:#10b981; --warn:#f59e0b; --danger:#ef4444;
      --radius:14px;
    }
    body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;line-height:1.6}
    a{color:var(--accent2);text-decoration:none}
    a:hover{text-decoration:underline}

    /* ── Layout ── */
    .wrap{max-width:680px;margin:0 auto;padding:0 16px 80px}

    /* ── Header ── */
    header{text-align:center;padding:52px 0 36px}
    header h1{font-size:clamp(1.5rem,4vw,2.2rem);font-weight:800;
              background:linear-gradient(135deg,#e0e7ff,var(--accent2));
              -webkit-background-clip:text;-webkit-text-fill-color:transparent;
              letter-spacing:-0.5px;margin-bottom:8px}
    header p{color:var(--text2);font-size:.92rem;max-width:460px;margin:0 auto 12px}
    .badge{display:inline-block;padding:5px 14px;border-radius:999px;font-size:.75rem;
           font-weight:600;letter-spacing:.6px;text-transform:uppercase;
           background:rgba(99,102,241,.15);border:1px solid rgba(99,102,241,.4);color:var(--accent2)}

    /* ── Alert ── */
    .alert{padding:14px 18px;border-radius:10px;font-size:.88rem;margin-bottom:20px;
           background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.4);color:#fca5a5;
           display:flex;gap:10px;align-items:center}
    .alert svg{width:18px;height:18px;fill:currentColor;flex-shrink:0}

    /* ── Card ── */
    .card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);
          padding:28px;margin-bottom:20px}
    .card-title{font-size:1rem;font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:8px}
    .card-title .num{width:26px;height:26px;border-radius:8px;background:linear-gradient(135deg,var(--accent),#7c3aed);
                     display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:#fff;flex-shrink:0}
    .card-sub{color:var(--text2);font-size:.85rem;margin-bottom:18px}

    /* ── Form: text input ── */
    .form-group{margin-bottom:4px}
    .form-group label{display:block;font-size:.88rem;font-weight:600;color:var(--text2);margin-bottom:8px}
    .form-group .req{color:var(--danger)}
    .form-group input[type="text"]{
      width:100%;padding:13px 16px;border-radius:10px;
      background:var(--bg2);border:1.5px solid var(--border);
      color:var(--text);font-family:inherit;font-size:.95rem;
      transition:border-color .2s,box-shadow .2s;outline:none
    }
    .form-group input[type="text"]:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(99,102,241,.2)}
    .form-group input[type="text"]::placeholder{color:var(--text3)}

    /* ── Divider ── */
    .divider{height:1px;background:var(--border);margin:28px 0}

    /* ── Section title ── */
    .sec-title{font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;
               color:var(--text3);margin-bottom:20px;display:flex;align-items:center;gap:8px}
    .sec-title::after{content:'';flex:1;height:1px;background:var(--border)}

    /* ── Question card ── */
    .question{border:1.5px solid var(--border);border-radius:12px;padding:20px;
              margin-bottom:14px;background:var(--bg2);transition:border-color .2s}
    .question:hover{border-color:rgba(99,102,241,.4)}
    .q-head{display:flex;align-items:flex-start;gap:12px;margin-bottom:14px}
    .q-num{width:28px;height:28px;border-radius:8px;background:var(--card2);border:1px solid var(--border);
           display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;
           color:var(--accent2);flex-shrink:0;margin-top:1px}
    .q-info .q-code{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
                    color:var(--accent2);margin-bottom:3px}
    .q-info .q-label{font-size:.9rem;font-weight:500;color:var(--text);line-height:1.5}

    /* ── Scale slider ── */
    .slider-wrap{padding:0 4px}
    .scale-meta{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}
    .scale-val{font-size:1.5rem;font-weight:800;color:var(--accent2);line-height:1}
    .scale-desc{font-size:.75rem;color:var(--text3)}
    input[type="range"]{
      -webkit-appearance:none;appearance:none;
      width:100%;height:6px;border-radius:999px;
      background:linear-gradient(to right,var(--accent) 0%,var(--accent) 0%,var(--border) 0%,var(--border) 100%);
      outline:none;cursor:pointer;margin-bottom:8px
    }
    input[type="range"]::-webkit-slider-thumb{
      -webkit-appearance:none;appearance:none;
      width:22px;height:22px;border-radius:50%;
      background:var(--accent);border:3px solid var(--bg2);
      box-shadow:0 0 8px rgba(99,102,241,.5);cursor:pointer;transition:transform .15s
    }
    input[type="range"]::-webkit-slider-thumb:hover{transform:scale(1.2)}
    .scale-labels{display:flex;justify-content:space-between;font-size:.72rem;color:var(--text3)}

    /* ── Yes/No ── */
    .yn-wrap{display:flex;gap:12px}
    .yn-opt{flex:1}
    .yn-opt input{display:none}
    .yn-opt label{
      display:flex;align-items:center;justify-content:center;gap:8px;
      padding:12px;border-radius:10px;border:1.5px solid var(--border);
      background:var(--card);font-size:.9rem;font-weight:600;
      cursor:pointer;transition:all .2s;color:var(--text2)
    }
    .yn-opt input:checked + label{
      border-color:var(--accent);background:rgba(99,102,241,.15);color:var(--accent2)
    }
    .yn-opt.ya input:checked + label{border-color:var(--success);background:rgba(16,185,129,.12);color:var(--success)}
    .yn-opt.tidak input:checked + label{border-color:#ef4444;background:rgba(239,68,68,.1);color:#fca5a5}
    .yn-opt label:hover{border-color:var(--accent2)}

    /* ── Submit ── */
    .submit-area{margin-top:8px}
    .btn-submit{
      width:100%;padding:15px;border-radius:12px;
      background:linear-gradient(135deg,var(--accent),#7c3aed);
      color:#fff;font-size:1rem;font-weight:700;font-family:inherit;
      border:none;cursor:pointer;transition:all .2s;
      box-shadow:0 4px 20px rgba(99,102,241,.35);
      display:flex;align-items:center;justify-content:center;gap:10px
    }
    .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(99,102,241,.45)}
    .btn-submit:active{transform:translateY(0)}
    .btn-submit svg{width:20px;height:20px;fill:currentColor}

    /* ── Footer ── */
    footer{text-align:center;padding:24px;color:var(--text3);font-size:.8rem;
           border-top:1px solid var(--border);margin-top:20px}
    footer a{color:var(--accent2)}
  </style>
</head>
<body>
<div class="wrap">

  <header>
    <h1>Sistem Pakar Diagnosa Penyakit Virus</h1>
    <p>Diagnosa awal Coronavirus &amp; Hantavirus menggunakan Metode Forward Chaining</p>
    <span class="badge">⚙ Forward Chaining</span>
  </header>

  <?php if ($error): ?>
  <div class="alert">
    <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 15h-2v-2h2zm0-4h-2V7h2z"/></svg>
    <?= $error ?>
  </div>
  <?php endif; ?>

  <form action="proses.php" method="POST" id="form-diagnosa" novalidate>

    <!-- ── Identitas ── -->
    <div class="card">
      <div class="card-title">
        <span class="num">✎</span> Identitas Pasien
      </div>
      <p class="card-sub">Isi nama lengkap Anda sebelum menjawab pertanyaan di bawah ini.</p>
      <div class="form-group">
        <label for="nama">Nama Lengkap <span class="req">*</span></label>
        <input type="text" id="nama" name="nama" placeholder="Contoh: Budi Santoso"
               maxlength="200" autocomplete="name">
      </div>
    </div>

    <!-- ── Pertanyaan ── -->
    <div class="card">
      <div class="card-title">
        <span class="num">?</span> Pertanyaan Gejala
      </div>
      <p class="card-sub">Jawab semua pertanyaan sesuai kondisi yang Anda rasakan saat ini. <strong>Semua pertanyaan wajib dijawab.</strong></p>
      <div class="divider"></div>

      <?php $no = 1; foreach ($gejalaInfo as $code => $g): $name = strtolower($code); ?>
      <div class="question" id="q_<?= $name ?>">
        <div class="q-head">
          <span class="q-num"><?= $no ?></span>
          <div class="q-info">
            <div class="q-code"><?= $code ?></div>
            <div class="q-label"><?= htmlspecialchars($g['label']) ?></div>
          </div>
        </div>

        <?php if ($g['type'] === 'scale'): ?>
        <!-- SKALA 1-10 -->
        <div class="slider-wrap">
          <div class="scale-meta">
            <div>
              <div class="scale-val" id="disp_<?= $name ?>">1</div>
              <div class="scale-desc">dari 10</div>
            </div>
            <div class="scale-desc" id="desc_<?= $name ?>"><?= htmlspecialchars($g['hint']) ?></div>
          </div>
          <input type="range" name="<?= $name ?>" id="<?= $name ?>"
                 min="1" max="10" value="1"
                 oninput="updateSlider('<?= $name ?>',this.value,'<?= addslashes($g['hint']) ?>','<?= addslashes($g['hint2']) ?>')">
          <div class="scale-labels">
            <span><?= htmlspecialchars($g['hint']) ?></span>
            <span><?= htmlspecialchars($g['hint2']) ?></span>
          </div>
        </div>

        <?php else: ?>
        <!-- YA / TIDAK -->
        <div class="yn-wrap">
          <div class="yn-opt ya">
            <input type="radio" name="<?= $name ?>" id="<?= $name ?>_ya" value="ya">
            <label for="<?= $name ?>_ya">✓ &nbsp;Ya</label>
          </div>
          <div class="yn-opt tidak">
            <input type="radio" name="<?= $name ?>" id="<?= $name ?>_tidak" value="tidak">
            <label for="<?= $name ?>_tidak">✕ &nbsp;Tidak</label>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <?php $no++; endforeach; ?>

    </div><!-- /card pertanyaan -->

    <!-- ── Tombol ── -->
    <div class="submit-area">
      <button type="button" onclick="submitForm()" class="btn-submit">
        <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
        Diagnosa Sekarang
      </button>
    </div>

  </form>
</div>

<footer>
  Sistem Pakar Forward Chaining &nbsp;|&nbsp; <a href="admin/login.php">Admin Panel</a>
</footer>

<script>
// ── Update slider display ────────────────────────────────────────────────
function updateSlider(name, val, hint1, hint10) {
  val = parseInt(val);
  document.getElementById('disp_' + name).textContent = val;
  // Update hint text
  let desc = val <= 3 ? hint1 : (val >= 8 ? hint10 : 'Sedang');
  document.getElementById('desc_' + name).textContent = desc;
  // Update track fill
  const pct = (val - 1) / 9 * 100;
  const el  = document.getElementById(name);
  el.style.background = `linear-gradient(to right, #6366f1 ${pct}%, #263050 ${pct}%)`;
}

// Init sliders on load
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('input[type="range"]').forEach(el => {
    const pct = (el.value - 1) / 9 * 100;
    el.style.background = `linear-gradient(to right,#6366f1 ${pct}%,#263050 ${pct}%)`;
  });
});

// ── Validate & submit ────────────────────────────────────────────────────
function submitForm() {
  const form  = document.getElementById('form-diagnosa');
  const nama  = form.nama.value.trim();
  const ynFields = ['g04','g05','g11','g12'];
  const qCards   = document.querySelectorAll('.question');

  // Nama
  if (!nama) {
    showError('Nama lengkap wajib diisi!');
    document.getElementById('nama').focus();
    return;
  }

  // Ya/Tidak
  for (const f of ynFields) {
    const radios = form.querySelectorAll(`input[name="${f}"]`);
    const checked = [...radios].some(r => r.checked);
    if (!checked) {
      const q   = document.getElementById('q_' + f);
      showError('Semua pertanyaan wajib dijawab. Cek pertanyaan yang belum dipilih.');
      q.style.borderColor = '#ef4444';
      q.scrollIntoView({ behavior:'smooth', block:'center' });
      return;
    }
  }

  // Reset red borders
  qCards.forEach(q => q.style.borderColor = '');
  form.submit();
}

function showError(msg) {
  // Remove old alert if any
  const old = document.querySelector('.alert');
  if (old) old.remove();
  const div = document.createElement('div');
  div.className = 'alert';
  div.innerHTML = `<svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm1 15h-2v-2h2zm0-4h-2V7h2z"/></svg> ${msg}`;
  document.querySelector('.wrap').insertBefore(div, document.querySelector('form'));
  div.scrollIntoView({ behavior:'smooth', block:'center' });
}
</script>
</body>
</html>
