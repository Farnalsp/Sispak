<?php
session_start();
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

// ── Validasi nama ─────────────────────────────────────────────────────────
$nama = trim($_POST['nama'] ?? '');
if ($nama === '') {
    header('Location: index.php?error=' . urlencode('Nama lengkap wajib diisi!')); exit;
}

// ── Validasi semua field ──────────────────────────────────────────────────
$ynFields = ['g01','g02','g03','g04','g05','g07','g08','g09','g10','g11','g12',
             'g13','g14','g15','g16','g17','g18','g19','g20'];
foreach (array_merge($ynFields, ['g06']) as $f) {
    if (!isset($_POST[$f]) || $_POST[$f] === '') {
        header('Location: index.php?error=' . urlencode('Semua pertanyaan wajib dijawab!')); exit;
    }
}

// ── Ambil nilai mentah ────────────────────────────────────────────────────
function yn(string $k): int { return (($_POST[$k] ?? '') === 'ya') ? 1 : 0; }

$raw = [
    'g01'=>yn('g01'), 'g02'=>yn('g02'), 'g03'=>yn('g03'),
    'g04'=>yn('g04'), 'g05'=>yn('g05'),
    'g06'=>max(1, min(5, (int)$_POST['g06'])),   // skala 1-5
    'g07'=>yn('g07'), 'g08'=>yn('g08'), 'g09'=>yn('g09'),
    'g10'=>yn('g10'), 'g11'=>yn('g11'), 'g12'=>yn('g12'),
    'g13'=>yn('g13'), 'g14'=>yn('g14'), 'g15'=>yn('g15'),
    'g16'=>yn('g16'), 'g17'=>yn('g17'), 'g18'=>yn('g18'),
    'g19'=>yn('g19'), 'g20'=>yn('g20'),
];

// ── Binary untuk Forward Chaining (G06: ≥3 dari skala 1-5) ───────────────
$G = [];
foreach ($raw as $k => $v) {
    $G[strtoupper($k)] = ($k === 'g06') ? ($v >= 3 ? 1 : 0) : $v;
}

// ── 10 Aturan Forward Chaining ────────────────────────────────────────────
$rules = [
  // 6 aturan original
  'R01'=>['penyakit'=>'corona','syarat'=>['G01','G02','G03'],            'label'=>'G01 AND G02 AND G03 → Coronavirus',                             'tinggi'=>false],
  'R02'=>['penyakit'=>'corona','syarat'=>['G04','G05'],                  'label'=>'G04 AND G05 → Coronavirus',                                     'tinggi'=>false],
  'R03'=>['penyakit'=>'corona','syarat'=>['G01','G02','G04','G05'],      'label'=>'G01 AND G02 AND G04 AND G05 → Coronavirus (keyakinan tinggi)',   'tinggi'=>true],
  'R04'=>['penyakit'=>'hanta', 'syarat'=>['G01','G06','G11'],            'label'=>'G01 AND G06 AND G11 → Hantavirus',                              'tinggi'=>false],
  'R05'=>['penyakit'=>'hanta', 'syarat'=>['G03','G09','G12'],            'label'=>'G03 AND G09 AND G12 → Hantavirus',                              'tinggi'=>false],
  'R06'=>['penyakit'=>'hanta', 'syarat'=>['G01','G06','G10','G11','G12'],'label'=>'G01 AND G06 AND G10 AND G11 AND G12 → Hantavirus (keyakinan tinggi)','tinggi'=>true],
  // 4 aturan baru (G13-G20)
  'R07'=>['penyakit'=>'corona','syarat'=>['G01','G02','G13'],            'label'=>'G01 AND G02 AND G13 → Coronavirus',                             'tinggi'=>false],
  'R08'=>['penyakit'=>'corona','syarat'=>['G04','G05','G14'],            'label'=>'G04 AND G05 AND G14 → Coronavirus',                             'tinggi'=>false],
  'R09'=>['penyakit'=>'hanta', 'syarat'=>['G01','G11','G15'],            'label'=>'G01 AND G11 AND G15 → Hantavirus',                              'tinggi'=>false],
  'R10'=>['penyakit'=>'hanta', 'syarat'=>['G11','G16','G12'],            'label'=>'G11 AND G16 AND G12 → Hantavirus (keyakinan tinggi)',            'tinggi'=>true],
];

// ── Evaluasi aturan ───────────────────────────────────────────────────────
$fired = []; $unfired = [];
foreach ($rules as $rid => $rule) {
    $ok = true;
    foreach ($rule['syarat'] as $g) { if (!$G[$g]) { $ok = false; break; } }
    if ($ok) $fired[$rid] = $rule; else $unfired[$rid] = $rule;
}

// ── Hitung skor persentase ────────────────────────────────────────────────
$coronaAllG = []; $hantaAllG = [];
foreach ($rules as $r) {
    if ($r['penyakit']==='corona') $coronaAllG = array_unique(array_merge($coronaAllG, $r['syarat']));
    else                           $hantaAllG  = array_unique(array_merge($hantaAllG,  $r['syarat']));
}
$cMatch = count(array_filter($coronaAllG, fn($g) => $G[$g]));
$hMatch = count(array_filter($hantaAllG,  fn($g) => $G[$g]));
$cPct   = count($coronaAllG) > 0 ? round($cMatch / count($coronaAllG) * 100) : 0;
$hPct   = count($hantaAllG)  > 0 ? round($hMatch  / count($hantaAllG)  * 100) : 0;

$cBoost = 0; $hBoost = 0;
foreach ($fired as $rid => $r) {
    if ($r['tinggi'] && $r['penyakit']==='corona') $cBoost = 20;
    if ($r['tinggi'] && $r['penyakit']==='hanta')  $hBoost = 20;
}
$skor_corona = min(100, $cPct + $cBoost);
$skor_hanta  = min(100, $hPct  + $hBoost);

// ── Tentukan hasil ────────────────────────────────────────────────────────
// "Tidak Teridentifikasi" muncul ketika TIDAK ADA aturan yang terpenuhi
// atau kedua skor sangat rendah (< 15%)
if (empty($fired) || ($skor_corona < 15 && $skor_hanta < 15)) {
    $hasil = 'Tidak Teridentifikasi';
} elseif ($skor_corona > $skor_hanta) {
    $hasil = 'Coronavirus';
} elseif ($skor_hanta > $skor_corona) {
    $hasil = 'Hantavirus';
} else {
    $hasil = 'Coronavirus & Hantavirus';
}

// ── Simpan ke database ────────────────────────────────────────────────────
try {
    $stmt = $pdo->prepare(
        "INSERT INTO diagnosa
            (nama,g01,g02,g03,g04,g05,g06,g07,g08,g09,g10,g11,g12,
             g13,g14,g15,g16,g17,g18,g19,g20,
             hasil,skor_corona,skor_hanta,aturan)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );
    $stmt->execute([
        $nama,
        $raw['g01'],$raw['g02'],$raw['g03'],$raw['g04'],$raw['g05'],$raw['g06'],
        $raw['g07'],$raw['g08'],$raw['g09'],$raw['g10'],$raw['g11'],$raw['g12'],
        $raw['g13'],$raw['g14'],$raw['g15'],$raw['g16'],$raw['g17'],$raw['g18'],
        $raw['g19'],$raw['g20'],
        $hasil, $skor_corona, $skor_hanta, implode(',', array_keys($fired)),
    ]);
    $lastId = $pdo->lastInsertId();
} catch (Exception $e) {
    // DB belum di-setup → arahkan ke install.php
    header('Location: install.php'); exit;
}

// ── Simpan ke session → hasil.php ────────────────────────────────────────
$_SESSION['hasil_diagnosa'] = [
    'id'=>$lastId, 'nama'=>$nama, 'raw'=>$raw, 'G'=>$G,
    'fired'=>$fired, 'unfired'=>$unfired,
    'skor_corona'=>$skor_corona, 'skor_hanta'=>$skor_hanta,
    'hasil'=>$hasil,
    'coronaAllG'=>$coronaAllG, 'hantaAllG'=>$hantaAllG,
    'diff'=>abs($skor_corona - $skor_hanta),
];
header('Location: hasil.php');
exit;
