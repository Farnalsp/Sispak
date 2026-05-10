<?php
session_start();
require_once __DIR__ . '/config.php';

// ── Hanya terima POST ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ── Ambil & validasi nama ────────────────────────────────────────────────
$nama = trim($_POST['nama'] ?? '');
if ($nama === '') {
    header('Location: index.php?error=' . urlencode('Nama lengkap wajib diisi!'));
    exit;
}

// ── Ambil nilai gejala ───────────────────────────────────────────────────
// Skala 1-10
$raw = [
    'g01' => max(1, min(10, (int)($_POST['g01'] ?? 1))),
    'g02' => max(1, min(10, (int)($_POST['g02'] ?? 1))),
    'g03' => max(1, min(10, (int)($_POST['g03'] ?? 1))),
    'g06' => max(1, min(10, (int)($_POST['g06'] ?? 1))),
    'g07' => max(1, min(10, (int)($_POST['g07'] ?? 1))),
    'g08' => max(1, min(10, (int)($_POST['g08'] ?? 1))),
    'g09' => max(1, min(10, (int)($_POST['g09'] ?? 1))),
    'g10' => max(1, min(10, (int)($_POST['g10'] ?? 1))),
    // Ya / Tidak
    'g04' => (($_POST['g04'] ?? '') === 'ya') ? 1 : 0,
    'g05' => (($_POST['g05'] ?? '') === 'ya') ? 1 : 0,
    'g11' => (($_POST['g11'] ?? '') === 'ya') ? 1 : 0,
    'g12' => (($_POST['g12'] ?? '') === 'ya') ? 1 : 0,
];

// Validasi: radio Ya/Tidak wajib dipilih
$yoFields = ['g04', 'g05', 'g11', 'g12'];
foreach ($yoFields as $f) {
    if (!isset($_POST[$f])) {
        header('Location: index.php?error=' . urlencode('Semua pertanyaan wajib dijawab!'));
        exit;
    }
}

// ── Konversi ke binary pakai threshold ≥ 5 ──────────────────────────────
const THR = 5;
$G = [
    'G01' => $raw['g01'] >= THR ? 1 : 0,
    'G02' => $raw['g02'] >= THR ? 1 : 0,
    'G03' => $raw['g03'] >= THR ? 1 : 0,
    'G04' => $raw['g04'],
    'G05' => $raw['g05'],
    'G06' => $raw['g06'] >= THR ? 1 : 0,
    'G07' => $raw['g07'] >= THR ? 1 : 0,
    'G08' => $raw['g08'] >= THR ? 1 : 0,
    'G09' => $raw['g09'] >= THR ? 1 : 0,
    'G10' => $raw['g10'] >= THR ? 1 : 0,
    'G11' => $raw['g11'],
    'G12' => $raw['g12'],
];

// ── Definisi aturan Forward Chaining ────────────────────────────────────
$rules = [
    'R01' => [
        'penyakit' => 'corona',
        'syarat'   => ['G01','G02','G03'],
        'label'    => 'G01 AND G02 AND G03 → Coronavirus',
        'tinggi'   => false,
    ],
    'R02' => [
        'penyakit' => 'corona',
        'syarat'   => ['G04','G05'],
        'label'    => 'G04 AND G05 → Coronavirus',
        'tinggi'   => false,
    ],
    'R03' => [
        'penyakit' => 'corona',
        'syarat'   => ['G01','G02','G04','G05'],
        'label'    => 'G01 AND G02 AND G04 AND G05 → Coronavirus (keyakinan tinggi)',
        'tinggi'   => true,
    ],
    'R04' => [
        'penyakit' => 'hanta',
        'syarat'   => ['G01','G06','G11'],
        'label'    => 'G01 AND G06 AND G11 → Hantavirus',
        'tinggi'   => false,
    ],
    'R05' => [
        'penyakit' => 'hanta',
        'syarat'   => ['G03','G09','G12'],
        'label'    => 'G03 AND G09 AND G12 → Hantavirus',
        'tinggi'   => false,
    ],
    'R06' => [
        'penyakit' => 'hanta',
        'syarat'   => ['G01','G06','G10','G11','G12'],
        'label'    => 'G01 AND G06 AND G10 AND G11 AND G12 → Hantavirus (keyakinan tinggi)',
        'tinggi'   => true,
    ],
];

// ── Forward Chaining: evaluasi aturan ───────────────────────────────────
$fired   = [];
$unfired = [];

foreach ($rules as $rid => $rule) {
    $terpenuhi = true;
    foreach ($rule['syarat'] as $g) {
        if (!$G[$g]) { $terpenuhi = false; break; }
    }
    if ($terpenuhi) {
        $fired[$rid] = $rule;
    } else {
        $unfired[$rid] = $rule;
    }
}

// ── Hitung skor ──────────────────────────────────────────────────────────
// Semua gejala unik yang terlibat tiap penyakit (dari semua aturan)
$coronaAllG = array_unique(array_merge(
    ...array_map(fn($r) => $r['syarat'],
       array_filter($rules, fn($r) => $r['penyakit'] === 'corona'))
));
$hantaAllG = array_unique(array_merge(
    ...array_map(fn($r) => $r['syarat'],
       array_filter($rules, fn($r) => $r['penyakit'] === 'hanta'))
));

$coronaMatch = count(array_filter($coronaAllG, fn($g) => $G[$g]));
$hantaMatch  = count(array_filter($hantaAllG,  fn($g) => $G[$g]));

$coronaPct = count($coronaAllG) > 0 ? round($coronaMatch / count($coronaAllG) * 100) : 0;
$hantaPct  = count($hantaAllG)  > 0 ? round($hantaMatch  / count($hantaAllG)  * 100) : 0;

// Boost 20% jika aturan keyakinan tinggi terpenuhi
$coronaBoost = 0; $hantaBoost = 0;
foreach ($fired as $rid => $r) {
    if ($r['tinggi']) {
        if ($r['penyakit'] === 'corona') $coronaBoost = max($coronaBoost, 20);
        if ($r['penyakit'] === 'hanta')  $hantaBoost  = max($hantaBoost, 20);
    }
}

$skor_corona = min(100, $coronaPct + $coronaBoost);
$skor_hanta  = min(100, $hantaPct  + $hantaBoost);

// ── Tentukan hasil ───────────────────────────────────────────────────────
if ($skor_corona === 0 && $skor_hanta === 0) {
    $hasil = 'Tidak Teridentifikasi';
} elseif ($skor_corona > $skor_hanta) {
    $hasil = 'Coronavirus';
} elseif ($skor_hanta > $skor_corona) {
    $hasil = 'Hantavirus';
} else {
    $hasil = 'Coronavirus & Hantavirus';
}

// ── Simpan ke database ───────────────────────────────────────────────────
$firedStr = implode(',', array_keys($fired));
$stmt = $pdo->prepare(
    "INSERT INTO diagnosa
        (nama,g01,g02,g03,g04,g05,g06,g07,g08,g09,g10,g11,g12,
         hasil,skor_corona,skor_hanta,aturan)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
);
$stmt->execute([
    $nama,
    $raw['g01'], $raw['g02'], $raw['g03'],
    $raw['g04'], $raw['g05'],
    $raw['g06'], $raw['g07'], $raw['g08'],
    $raw['g09'], $raw['g10'],
    $raw['g11'], $raw['g12'],
    $hasil, $skor_corona, $skor_hanta, $firedStr,
]);
$lastId = $pdo->lastInsertId();

// ── Simpan ke session untuk hasil.php ───────────────────────────────────
$_SESSION['hasil_diagnosa'] = [
    'id'           => $lastId,
    'nama'         => $nama,
    'raw'          => $raw,
    'G'            => $G,
    'fired'        => $fired,
    'unfired'      => $unfired,
    'skor_corona'  => $skor_corona,
    'skor_hanta'   => $skor_hanta,
    'hasil'        => $hasil,
    'coronaAllG'   => $coronaAllG,
    'hantaAllG'    => $hantaAllG,
    'diff'         => abs($skor_corona - $skor_hanta),
];

header('Location: hasil.php');
exit;
