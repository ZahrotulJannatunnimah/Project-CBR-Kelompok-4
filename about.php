<?php
require_once __DIR__ . '/logic/weights.php';
require_once __DIR__ . '/logic/data_loader.php';

$csv_path    = __DIR__ . '/data/student-mat.csv';
$base_cases  = load_base_cases($csv_path);
$total_cases = count($base_cases);

// Distribusi label
$dist = ['Normal'=>0,'Waspada'=>0,'Bahaya'=>0];
foreach ($base_cases as $c) $dist[$c['label']]++;

$weights_sorted = $GLOBALS['weights'];
arsort($weights_sorted);
$max_w = max($weights_sorted);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bobot & Metode — Kelompok 4</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-wrapper">

    <header class="app-header">
        <div class="header-badge"><span class="dot"></span> Kelompok 4 · Case-Based Reasoning</div>
        <h1 class="app-title">Bobot Atribut &amp; Metodologi</h1>
        <p class="app-subtitle">Information Gain C4.5 · CBR Weight Similarity · Dataset UCI (n=<?= $total_cases ?>)</p>
    </header>

    <div class="nav-tabs-custom">
        <a href="index.php" class="nav-tab">⚡ Klasifikasi</a>
        <a href="tree.php"  class="nav-tab">🌳 Decision Tree</a>
        <a href="about.php" class="nav-tab active">📊 Bobot &amp; Metode</a>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem" class="main-grid">

        <!-- Distribusi Dataset -->
        <div class="card-dark">
            <div class="card-head">
                <div class="icon" style="background:rgba(99,102,241,.15)">📦</div>
                Distribusi Dataset
            </div>
            <div class="card-body">
                <div style="margin-bottom:.6rem;font-size:.82rem;color:var(--text-muted)">
                    Total: <strong style="color:var(--text)"><?= $total_cases ?></strong> kasus · Formula label: (Dalc×0.6)+(Walc×0.4)
                </div>
                <?php foreach ($dist as $lbl => $cnt):
                    $pct = round($cnt/$total_cases*100,1);
                    $col = $lbl==='Normal'?'var(--normal)':($lbl==='Waspada'?'var(--waspada)':'var(--bahaya)');
                ?>
                <div class="vote-row" style="margin-bottom:.9rem">
                    <span class="vote-label" style="color:<?=$col?>;width:80px"><?=$lbl?></span>
                    <div class="vote-bar" style="height:12px">
                        <div class="vote-bar-fill <?=$lbl?>" style="width:<?=$pct?>%"></div>
                    </div>
                    <span style="font-family:var(--mono);font-size:.8rem;color:var(--text-muted);min-width:80px;text-align:right"><?=$cnt?> (<?=$pct?>%)</span>
                </div>
                <?php endforeach; ?>

                <div class="info-box" style="margin-top:1rem">
                    <strong>Threshold label:</strong><br>
                    Normal ≤ 2.0 &nbsp;|&nbsp; Waspada 2.1–3.4 &nbsp;|&nbsp; Bahaya ≥ 3.5
                </div>
            </div>
        </div>

        <!-- Formula -->
        <div class="card-dark">
            <div class="card-head">
                <div class="icon" style="background:rgba(245,158,11,.15)">🧮</div>
                Formula CBR Weight Similarity
            </div>
            <div class="card-body">
                <div style="background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:1rem;font-family:var(--mono);font-size:.82rem;margin-bottom:1rem;line-height:2">
                    <div style="color:var(--accent2)">// Bobot dari Information Gain Node 1</div>
                    <div>w_i = Gain_i / Σ Gain_j</div>
                    <br>
                    <div style="color:var(--accent2)">// Local Similarity</div>
                    <div>Nominal : sim = 1 jika sama, 0 jika beda</div>
                    <div>Ordinal  : sim = 1 − |t−s| / (n−1)</div>
                    <br>
                    <div style="color:var(--accent2)">// Global Weighted Similarity</div>
                    <div>Sim(T,S) = Σ(w_i × sim_i) / Σ w_i</div>
                </div>
                <div class="info-box">
                    <strong>Kenapa bobot dari Node 1?</strong><br>
                    Node 1 dihitung terhadap seluruh <?= $total_cases ?> data → paling representatif sebagai bobot global untuk perbandingan semua kasus.
                </div>
            </div>
        </div>

    </div>

    <!-- Tabel Bobot -->
    <div class="card-dark" style="margin-top:1.5rem">
        <div class="card-head">
            <div class="icon" style="background:rgba(16,185,129,.15)">⚖️</div>
            Tabel Bobot Atribut (Information Gain → Weight)
        </div>
        <div class="card-body" style="padding:0">
            <table class="weight-table">
                <thead>
                    <tr>
                        <th>Atribut</th>
                        <th>Tipe</th>
                        <th>Gain</th>
                        <th>Bobot (wi)</th>
                        <th>Visualisasi</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $attr_info = [
                    'goout'     => ['type'=>'Ordinal', 'desc'=>'ROOT NODE — Intensitas keluar rumah (1–5)'],
                    'sex'       => ['type'=>'Nominal', 'desc'=>'Jenis kelamin (M/F)'],
                    'studytime' => ['type'=>'Ordinal', 'desc'=>'Waktu belajar per minggu (1–4)'],
                    'freetime'  => ['type'=>'Ordinal', 'desc'=>'Waktu luang setelah sekolah (1–5)'],
                    'famrel'    => ['type'=>'Ordinal', 'desc'=>'Kualitas hub. keluarga (1–5)'],
                    'failures'  => ['type'=>'Ordinal', 'desc'=>'Jumlah kegagalan kelas (0–3)'],
                    'absences'  => ['type'=>'Nominal*','desc'=>'Absensi diskritisasi: 0=jarang, 1=sering (≥10 hari)'],
                    'address'   => ['type'=>'Nominal', 'desc'=>'Alamat tinggal (U/R)'],
                    'romantic'  => ['type'=>'Nominal', 'desc'=>'Status hubungan romantis (yes/no)'],
                    'pstatus'   => ['type'=>'Nominal', 'desc'=>'Status tinggal orang tua (T/A)'],
                ];
                $total_gain = array_sum($GLOBALS['weights']);
                foreach ($weights_sorted as $attr => $gain):
                    $weight = $gain / $total_gain;
                    $barW   = round(($gain / $max_w) * 180);
                    $info   = $attr_info[$attr] ?? ['type'=>'-','desc'=>'-'];
                    $isRoot = $attr === 'goout';
                ?>
                <tr>
                    <td style="font-weight:700;color:<?= $isRoot?'var(--accent2)':'var(--text)' ?>">
                        <?= strtoupper($attr) ?>
                        <?php if($isRoot): ?><span style="font-size:.65rem;background:rgba(99,102,241,.15);color:var(--accent2);padding:.1rem .4rem;border-radius:4px;margin-left:.3rem">ROOT</span><?php endif; ?>
                    </td>
                    <td style="color:var(--text-muted)"><?= $info['type'] ?></td>
                    <td><?= number_format($gain, 6) ?></td>
                    <td><?= number_format($weight, 4) ?></td>
                    <td><div class="w-bar" style="width:<?= $barW ?>px;opacity:.8"></div></td>
                    <td style="color:var(--text-muted);font-size:.78rem"><?= $info['desc'] ?></td>
                </tr>
                <?php endforeach; ?>
                    <tr style="border-top:2px solid var(--border)">
                        <td colspan="2" style="font-weight:700">TOTAL</td>
                        <td style="font-weight:700;font-family:var(--mono)"><?= number_format($total_gain, 6) ?></td>
                        <td style="font-weight:700;font-family:var(--mono)">1.0000</td>
                        <td colspan="2"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Siklus CBR -->
    <div class="card-dark" style="margin-top:1.5rem">
        <div class="card-head">
            <div class="icon" style="background:rgba(99,102,241,.15)">🔄</div>
            Siklus CBR — 4R
        </div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem">
                <?php
                $cbr4r = [
                    ['r'=>'RETRIEVE','icon'=>'🔍','desc'=>'Hitung Weighted Similarity ke seluruh '.$total_cases.' kasus basis → ambil K=5 paling mirip','color'=>'#6366f1'],
                    ['r'=>'REUSE',   'icon'=>'♻️','desc'=>'Voting mayoritas dari K=5 kasus terdekat → label prediksi CBR','color'=>'#10b981'],
                    ['r'=>'REVISE',  'icon'=>'✏️','desc'=>'Bandingkan hasil CBR dengan DT. Jika berbeda → kasus borderline','color'=>'#f59e0b'],
                    ['r'=>'RETAIN',  'icon'=>'💾','desc'=>'Simpan kasus baru ke case base untuk meningkatkan akurasi ke depan','color'=>'#ef4444'],
                ];
                foreach ($cbr4r as $r):
                ?>
                <div style="background:var(--bg3);border:1px solid var(--border);border-top:3px solid <?=$r['color']?>;border-radius:10px;padding:1rem;text-align:center">
                    <div style="font-size:1.5rem;margin-bottom:.5rem"><?=$r['icon']?></div>
                    <div style="font-weight:800;font-family:var(--mono);font-size:.8rem;color:<?=$r['color']?>;margin-bottom:.5rem"><?=$r['r']?></div>
                    <div style="font-size:.78rem;color:var(--text-muted);line-height:1.5"><?=$r['desc']?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>
</body>
</html>
