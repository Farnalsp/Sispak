<?php
session_start();
$error = htmlspecialchars($_GET['error'] ?? '');

$gejala = [
  'G01'=>['label'=>'Apakah Anda mengalami demam tinggi (suhu tubuh lebih dari 38°C)?',                           'type'=>'yn'],
  'G02'=>['label'=>'Apakah Anda mengalami batuk kering atau batuk terus-menerus?',                               'type'=>'yn'],
  'G03'=>['label'=>'Apakah Anda mengalami sesak napas atau kesulitan bernapas?',                                 'type'=>'yn'],
  'G04'=>['label'=>'Apakah Anda kehilangan indra penciuman (tidak bisa mencium bau)?',                           'type'=>'yn'],
  'G05'=>['label'=>'Apakah Anda kehilangan indra perasa (tidak bisa merasakan rasa makanan)?',                   'type'=>'yn'],
  'G06'=>['label'=>'Seberapa parah tingkat kelelahan yang Anda rasakan saat ini?',                              'type'=>'scale5'],
  'G07'=>['label'=>'Apakah Anda mengalami sakit kepala yang parah?',                                            'type'=>'yn'],
  'G08'=>['label'=>'Apakah Anda mengalami mual, muntah, atau diare?',                                           'type'=>'yn'],
  'G09'=>['label'=>'Apakah Anda merasakan nyeri dada yang mendalam?',                                           'type'=>'yn'],
  'G10'=>['label'=>'Apakah Anda mengalami menggigil dan berkeringat berlebihan?',                               'type'=>'yn'],
  'G11'=>['label'=>'Apakah Anda pernah kontak dengan hewan pengerat atau berada di area endemis Hantavirus?',   'type'=>'yn'],
  'G12'=>['label'=>'Apakah Anda mengalami penurunan tekanan darah secara tiba-tiba (syok)?',                    'type'=>'yn'],
  'G13'=>['label'=>'Apakah Anda mengalami nyeri atau sakit tenggorokan?',                                       'type'=>'yn'],
  'G14'=>['label'=>'Apakah hidung Anda tersumbat atau mengalami pilek berlebihan?',                             'type'=>'yn'],
  'G15'=>['label'=>'Apakah Anda mengalami nyeri atau kram perut yang cukup parah?',                             'type'=>'yn'],
  'G16'=>['label'=>'Apakah Anda mengalami kebingungan, disorientasi, atau delirium?',                           'type'=>'yn'],
  'G17'=>['label'=>'Apakah nafsu makan Anda menurun secara signifikan dalam beberapa hari terakhir?',           'type'=>'yn'],
  'G18'=>['label'=>'Apakah Anda mengalami ruam atau bintik-bintik merah pada kulit?',                           'type'=>'yn'],
  'G19'=>['label'=>'Apakah Anda mengalami nyeri sendi atau nyeri otot yang sangat parah?',                      'type'=>'yn'],
  'G20'=>['label'=>'Apakah gejala Anda muncul dan memburuk dalam kurang dari 48 jam?',                          'type'=>'yn'],
];
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Pakar — Diagnosa Penyakit Virus</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    :root{
      --bg:#0b0f1a;--bg2:#111827;--card:#161d2e;--card2:#1e2740;
      --border:#263050;--accent:#6366f1;--accent2:#818cf8;
      --text:#e2e8f0;--text2:#94a3b8;--text3:#64748b;
      --success:#10b981;--warn:#f59e0b;--danger:#ef4444;
    }
    body{font-family:'Inter',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;line-height:1.6}

    .admin-btn{position:fixed;top:16px;right:16px;display:inline-flex;align-items:center;gap:7px;
               padding:9px 16px;border-radius:10px;background:var(--card);border:1.5px solid var(--border);
               color:var(--text2);font-size:.8rem;font-weight:600;text-decoration:none;z-index:999;
               transition:all .2s;box-shadow:0 4px 16px rgba(0,0,0,.3);backdrop-filter:blur(8px)}
    .admin-btn:hover{color:var(--accent2);border-color:var(--accent2);text-decoration:none}

    .wrap{max-width:680px;margin:0 auto;padding:0 16px 80px}
    header{text-align:center;padding:52px 0 32px}
    header h1{font-size:clamp(1.4rem,4vw,2rem);font-weight:800;letter-spacing:-0.5px;
              background:linear-gradient(135deg,#e0e7ff,var(--accent2));
              -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:8px}
    header p{color:var(--text2);font-size:.9rem;max-width:460px;margin:0 auto 12px}
    .badge{display:inline-block;padding:5px 14px;border-radius:999px;font-size:.75rem;
           font-weight:600;letter-spacing:.5px;text-transform:uppercase;
           background:rgba(99,102,241,.15);border:1px solid rgba(99,102,241,.4);color:var(--accent2)}

    .alert{display:flex;gap:10px;align-items:center;padding:13px 16px;border-radius:10px;
           font-size:.86rem;margin-bottom:20px;
           background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.35);color:#fca5a5}

    .card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:26px;margin-bottom:18px}
    .card-title{font-size:.95rem;font-weight:700;margin-bottom:5px}
    .card-sub{color:var(--text2);font-size:.83rem;margin-bottom:18px}

    .fg label{display:block;font-size:.83rem;font-weight:600;color:var(--text2);margin-bottom:7px}
    .fg .req{color:var(--danger)}
    .fg input{width:100%;padding:12px 14px;border-radius:10px;
              background:var(--bg2);border:1.5px solid var(--border);
              color:var(--text);font-family:inherit;font-size:.93rem;outline:none;transition:border-color .2s,box-shadow .2s}
    .fg input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(99,102,241,.2)}
    .fg input::placeholder{color:var(--text3)}

    .div{height:1px;background:var(--border);margin:20px 0}

    /* Section separator */
    .q-section{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;
                color:var(--text3);margin:20px 0 12px;display:flex;align-items:center;gap:8px}
    .q-section::after{content:'';flex:1;height:1px;background:var(--border)}

    .question{border:1.5px solid var(--border);border-radius:12px;padding:18px 20px;
              margin-bottom:10px;background:var(--bg2);transition:border-color .2s}
    .question.has-error{border-color:var(--danger)!important}
    .q-top{display:flex;gap:12px;align-items:flex-start;margin-bottom:14px}
    .q-num{min-width:28px;height:28px;border-radius:8px;background:var(--card2);border:1px solid var(--border);
           display:flex;align-items:center;justify-content:center;font-size:.74rem;font-weight:700;color:var(--accent2);flex-shrink:0}
    .q-body .q-code{font-size:.67rem;font-weight:700;letter-spacing:.6px;text-transform:uppercase;color:var(--accent2);margin-bottom:3px}
    .q-body .q-lbl{font-size:.88rem;font-weight:500;color:var(--text);line-height:1.5}

    /* Ya / Tidak */
    .yn-row{display:flex;gap:10px}
    .yn-opt{flex:1}
    .yn-opt input{display:none}
    .yn-opt label{display:flex;align-items:center;justify-content:center;gap:6px;padding:11px;
                  border-radius:10px;border:1.5px solid var(--border);background:var(--card);
                  font-size:.88rem;font-weight:600;cursor:pointer;transition:all .2s;color:var(--text2)}
    .yn-opt label:hover{border-color:var(--accent2)}
    .yn-opt.ya  input:checked + label{border-color:var(--success);background:rgba(16,185,129,.12);color:var(--success)}
    .yn-opt.tdk input:checked + label{border-color:#ef4444;background:rgba(239,68,68,.1);color:#fca5a5}

    /* Scale 1-5 */
    .s5-row{display:grid;grid-template-columns:repeat(5,1fr);gap:8px}
    .s5-opt input{display:none}
    .s5-opt label{display:flex;flex-direction:column;align-items:center;gap:5px;padding:12px 6px;
                  border-radius:10px;border:1.5px solid var(--border);background:var(--card);
                  cursor:pointer;transition:all .2s;text-align:center}
    .s5-opt label:hover{border-color:var(--accent2)}
    .s5-num{font-size:1.2rem;font-weight:800;color:var(--accent2)}
    .s5-lbl{font-size:.68rem;color:var(--text3);line-height:1.3}
    .s5-opt:nth-child(1) input:checked+label{border-color:#10b981;background:rgba(16,185,129,.1)}
    .s5-opt:nth-child(1) input:checked+label .s5-num{color:#10b981}
    .s5-opt:nth-child(2) input:checked+label{border-color:#84cc16;background:rgba(132,204,22,.1)}
    .s5-opt:nth-child(2) input:checked+label .s5-num{color:#84cc16}
    .s5-opt:nth-child(3) input:checked+label{border-color:#f59e0b;background:rgba(245,158,11,.1)}
    .s5-opt:nth-child(3) input:checked+label .s5-num{color:#f59e0b}
    .s5-opt:nth-child(4) input:checked+label{border-color:#f97316;background:rgba(249,115,22,.1)}
    .s5-opt:nth-child(4) input:checked+label .s5-num{color:#f97316}
    .s5-opt:nth-child(5) input:checked+label{border-color:#ef4444;background:rgba(239,68,68,.1)}
    .s5-opt:nth-child(5) input:checked+label .s5-num{color:#ef4444}

    .btn-submit{width:100%;padding:15px;border-radius:12px;border:none;cursor:pointer;
                background:linear-gradient(135deg,#6366f1,#7c3aed);color:#fff;font-size:1rem;
                font-weight:700;font-family:inherit;transition:all .2s;
                box-shadow:0 4px 20px rgba(99,102,241,.35);
                display:flex;align-items:center;justify-content:center;gap:10px;margin-top:4px}
    .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 28px rgba(99,102,241,.45)}
    .btn-submit:active{transform:none}

    footer{text-align:center;padding:24px;color:var(--text3);font-size:.78rem;border-top:1px solid var(--border);margin-top:10px}
  </style>
</head>
<body>

<a href="admin/login.php" class="admin-btn">🔐 Login Admin</a>

<div class="wrap">
  <header>
    <h1>Sistem Pakar Diagnosa Penyakit Virus</h1>
    <p>Diagnosa awal Coronavirus &amp; Hantavirus — Metode Forward Chaining</p>
    <span class="badge">⚙ Forward Chaining · 20 Pertanyaan</span>
  </header>

  <?php if ($error): ?>
  <div class="alert">⚠ <?= $error ?></div>
  <?php endif; ?>

  <form action="proses.php" method="POST" id="frm" novalidate>

    <div class="card">
      <div class="card-title">Identitas Pasien</div>
      <p class="card-sub">Isi nama lengkap Anda sebelum menjawab pertanyaan.</p>
      <div class="fg">
        <label for="nama">Nama Lengkap <span class="req">*</span></label>
        <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap Anda" maxlength="200">
      </div>
    </div>

    <div class="card">
      <div class="card-title">Pertanyaan Gejala</div>
      <p class="card-sub">Jawab semua <strong>20 pertanyaan</strong> berikut sesuai kondisi Anda. Semua wajib dijawab.</p>
      <div class="div"></div>

      <?php $no = 1; foreach ($gejala as $code => $g):
            $name = strtolower($code);
            if ($code === 'G13'): ?>
      <?php endif; ?>

      <div class="question" id="q_<?= $name ?>">
        <div class="q-top">
          <span class="q-num"><?= $no ?></span>
          <div class="q-body">
            <div class="q-code"><?= $code ?></div>
            <div class="q-lbl"><?= htmlspecialchars($g['label']) ?></div>
          </div>
        </div>

        <?php if ($g['type'] === 'yn'): ?>
        <div class="yn-row">
          <div class="yn-opt ya">
            <input type="radio" name="<?= $name ?>" id="<?= $name ?>_ya" value="ya">
            <label for="<?= $name ?>_ya">✓ Ya</label>
          </div>
          <div class="yn-opt tdk">
            <input type="radio" name="<?= $name ?>" id="<?= $name ?>_tdk" value="tidak">
            <label for="<?= $name ?>_tdk">✕ Tidak</label>
          </div>
        </div>
        <?php else: /* scale 1-5 untuk G06 */ ?>
        <div class="s5-row">
          <?php foreach(['1'=>'Tidak lelah','2'=>'Sedikit','3'=>'Cukup lelah','4'=>'Lelah','5'=>'Sangat parah'] as $v=>$l): ?>
          <div class="s5-opt">
            <input type="radio" name="<?= $name ?>" id="<?= $name ?>_<?= $v ?>" value="<?= $v ?>">
            <label for="<?= $name ?>_<?= $v ?>"><span class="s5-num"><?= $v ?></span><span class="s5-lbl"><?= $l ?></span></label>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <?php $no++; endforeach; ?>
    </div>

    <button type="button" onclick="submitFrm()" class="btn-submit">
      ✓ &nbsp;Diagnosa Sekarang
    </button>
  </form>
</div>

<footer>Sistem Pakar Diagnosa Awal Penyakit Coronavirus dan Hantavirus Menggunakan Metode Forward Chaining Kelompok 11</footer>

<script>
const ynNames = ['g01','g02','g03','g04','g05','g07','g08','g09','g10','g11','g12',
                 'g13','g14','g15','g16','g17','g18','g19','g20'];

function submitFrm() {
  document.querySelectorAll('.has-error').forEach(el => el.classList.remove('has-error'));
  const old = document.querySelector('.alert'); if (old) old.remove();
  const form = document.getElementById('frm');

  if (!form.nama.value.trim()) {
    showErr('Nama lengkap wajib diisi!');
    document.getElementById('nama').focus();
    return;
  }
  for (const n of ynNames) {
    const radios = form.querySelectorAll(`input[name="${n}"]`);
    if (![...radios].some(r => r.checked)) {
      const q = document.getElementById('q_' + n);
      q.classList.add('has-error');
      showErr('Semua pertanyaan wajib dijawab. Pertanyaan yang belum dijawab ditandai merah.');
      q.scrollIntoView({behavior:'smooth',block:'center'});
      return;
    }
  }
  const g06 = form.querySelectorAll('input[name="g06"]');
  if (![...g06].some(r => r.checked)) {
    const q = document.getElementById('q_g06');
    q.classList.add('has-error');
    showErr('Pertanyaan tingkat kelelahan (G06) wajib dijawab.');
    q.scrollIntoView({behavior:'smooth',block:'center'});
    return;
  }
  form.submit();
}

function showErr(msg) {
  const div = document.createElement('div');
  div.className = 'alert';
  div.innerHTML = '⚠ ' + msg;
  document.querySelector('.wrap').insertBefore(div, document.querySelector('form'));
  window.scrollTo({top:0,behavior:'smooth'});
}
</script>
</body>
</html>
