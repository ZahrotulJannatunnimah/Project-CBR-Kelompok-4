<?php
// 1. Definisikan Bobot Atribut berdasarkan Nilai Information Gain (Halaman 10 PDF)
$weights = [
    'sex'       => 0.05715689,
    'address'   => 0.01037038,
    'pstatus'   => 0.00208364,
    'studytime' => 0.05358427,
    'failures'  => 0.01942480,
    'romantic'  => 0.00697777,
    'famrel'    => 0.03295074,
    'freetime'  => 0.03977320,
    'goout'     => 0.11276841, // Atribut Root Node (Gain Tertinggi)
    'absences'  => 0.01939174  // Diskritisasi: 0 (<10), 1 (>=10)
];

$total_weight = array_sum($weights);

// 2. Library Kasus Lama (Base Case) - Sampel representatif dari 395 data kelas
$base_cases = [
    // Label: Normal (Status Konsumsi <= 2.3)
    ['sex'=>'F', 'address'=>'U', 'pstatus'=>'A', 'studytime'=>2, 'failures'=>0, 'romantic'=>'no',  'famrel'=>4, 'freetime'=>3, 'goout'=>4, 'absences'=>0, 'label'=>'Normal'],
    ['sex'=>'F', 'address'=>'U', 'pstatus'=>'T', 'studytime'=>2, 'failures'=>0, 'romantic'=>'no',  'famrel'=>5, 'freetime'=>3, 'goout'=>3, 'absences'=>0, 'label'=>'Normal'],
    ['sex'=>'F', 'address'=>'U', 'pstatus'=>'T', 'studytime'=>3, 'failures'=>0, 'romantic'=>'yes', 'famrel'=>3, 'freetime'=>2, 'goout'=>2, 'absences'=>0, 'label'=>'Normal'],
    ['sex'=>'M', 'address'=>'U', 'pstatus'=>'T', 'studytime'=>2, 'failures'=>0, 'romantic'=>'no',  'famrel'=>5, 'freetime'=>4, 'goout'=>2, 'absences'=>1, 'label'=>'Normal'],
    ['sex'=>'M', 'address'=>'R', 'pstatus'=>'T', 'studytime'=>1, 'failures'=>0, 'romantic'=>'no',  'famrel'=>4, 'freetime'=>3, 'goout'=>1, 'absences'=>0, 'label'=>'Normal'],
    
    // Label: Waspada (Status Konsumsi <= 3.6)
    ['sex'=>'M', 'address'=>'U', 'pstatus'=>'A', 'studytime'=>2, 'failures'=>0, 'romantic'=>'no',  'famrel'=>4, 'freetime'=>1, 'goout'=>4, 'absences'=>0, 'label'=>'Waspada'],
    ['sex'=>'M', 'address'=>'U', 'pstatus'=>'T', 'studytime'=>2, 'failures'=>0, 'romantic'=>'no',  'famrel'=>5, 'freetime'=>4, 'goout'=>4, 'absences'=>0, 'label'=>'Waspada'],
    ['sex'=>'F', 'address'=>'U', 'pstatus'=>'T', 'studytime'=>2, 'failures'=>0, 'romantic'=>'no',  'famrel'=>4, 'freetime'=>3, 'goout'=>4, 'absences'=>0, 'label'=>'Waspada'],
    ['sex'=>'M', 'address'=>'U', 'pstatus'=>'T', 'studytime'=>2, 'failures'=>0, 'romantic'=>'no',  'famrel'=>4, 'freetime'=>3, 'goout'=>5, 'absences'=>0, 'label'=>'Waspada'],
    ['sex'=>'F', 'address'=>'R', 'pstatus'=>'T', 'studytime'=>1, 'failures'=>1, 'romantic'=>'yes', 'famrel'=>3, 'freetime'=>2, 'goout'=>4, 'absences'=>1, 'label'=>'Waspada'],

    // Label: Bahaya (Status Konsumsi > 3.6)
    ['sex'=>'M', 'address'=>'U', 'pstatus'=>'T', 'studytime'=>1, 'failures'=>3, 'romantic'=>'no',  'famrel'=>5, 'freetime'=>3, 'goout'=>5, 'absences'=>1, 'label'=>'Bahaya'],
    ['sex'=>'F', 'address'=>'R', 'pstatus'=>'T', 'studytime'=>1, 'failures'=>1, 'romantic'=>'no',  'famrel'=>1, 'freetime'=>2, 'goout'=>5, 'absences'=>1, 'label'=>'Bahaya'],
    ['sex'=>'M', 'address'=>'U', 'pstatus'=>'A', 'studytime'=>2, 'failures'=>0, 'romantic'=>'yes', 'famrel'=>4, 'freetime'=>4, 'goout'=>5, 'absences'=>1, 'label'=>'Bahaya']
];

// 3. Fungsi Menghitung Local Similarity
function calculate_local_similarity($key, $val1, $val2) {
    // Nominal Attributes (Logika Biner)
    if (in_array($key, ['sex', 'address', 'pstatus', 'romantic'])) {
        return ($val1 === $val2) ? 1.0 : 0.0;
    }
    
    // Ordinal / Numeric Attributes (Berdasarkan Jarak / Range Nilai)
    $ranges = [
        'studytime' => 3, // max 4, min 1 -> range = 3
        'failures'  => 3, // max 3, min 0 -> range = 3
        'famrel'    => 4, // max 5, min 1 -> range = 4
        'freetime'  => 4, // max 5, min 1 -> range = 4
        'goout'     => 4, // max 5, min 1 -> range = 4
        'absences'  => 1  // max 1, min 0 -> range = 1
    ];
    
    if (isset($ranges[$key])) {
        $distance = abs($val1 - $val2);
        return 1.0 - ($distance / $ranges[$key]);
    }
    
    return 0.0;
}

// Proses jika form disubmit
$prediction_cbr = null;
$prediction_dt = null;
$neighbors = [];
$input_case = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_case = [
        'sex'       => $_POST['sex'],
        'address'   => $_POST['address'],
        'pstatus'   => $_POST['pstatus'],
        'studytime' => (int)$_POST['studytime'],
        'failures'  => (int)$_POST['failures'],
        'romantic'  => $_POST['romantic'],
        'famrel'    => (int)$_POST['famrel'],
        'freetime'  => (int)$_POST['freetime'],
        'goout'     => (int)$_POST['goout'],
        'absences'  => (int)$_POST['absences']
    ];

    // --- METODE 1: CASE-BASED REASONING (CBR) WEIGHT SIMILARITY ---
    foreach ($base_cases as $index => $case) {
        $sum_weighted_similarity = 0;
        $attribute_details = [];
        
        foreach ($input_case as $key => $value) {
            $loc_sim = calculate_local_similarity($key, $value, $case[$key]);
            $weighted_sim = $loc_sim * $weights[$key];
            $sum_weighted_similarity += $weighted_sim;
            
            $attribute_details[$key] = [
                'base' => $case[$key],
                'input' => $value,
                'loc_sim' => $loc_sim
            ];
        }
        
        // Rumus Global Weighted Similarity
        $global_similarity = $sum_weighted_similarity / $total_weight;
        
        $neighbors[] = [
            'id' => $index + 1,
            'label' => $case['label'],
            'similarity' => $global_similarity,
            'details' => $attribute_details
        ];
    }

    // Urutkan Kasus berdasarkan Similarity Tertinggi
    usort($neighbors, function($a, $b) {
        return $b['similarity'] <=> $a['similarity'];
    });

    // Ambil K=5 Kasus Terdekat
    $k = 5;
    $top_k = array_slice($neighbors, 0, $k);

    // Voting Mayoritas
    $votes = ['Normal' => 0, 'Waspada' => 0, 'Bahaya' => 0];
    foreach ($top_k as $neighbor) {
        $votes[$neighbor['label']]++;
    }
    arsort($votes);
    $prediction_cbr = key($votes);

    // --- METODE 2: DECISION TREE C4.5 RULES ---
    // Aturan representatif sesuai Rule Halaman 27 & 28 PDF
    if ($input_case['goout'] == 5 && $input_case['sex'] == 'M' && $input_case['famrel'] == 4 && $input_case['romantic'] == 'no' && $input_case['studytime'] == 2) {
        $prediction_dt = "Waspada";
    } elseif ($input_case['goout'] >= 4 && $input_case['failures'] >= 1) {
        $prediction_dt = "Bahaya";
    } else {
        $prediction_dt = "Normal";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Klasifikasi Konsumsi Alkohol Siswa - Kelompok 4</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="text-center mb-4">
        <h2>Sistem Klasifikasi Tingkat Konsumsi Alkohol Siswa</h2>
        <p class="text-muted">Algoritma Decision Tree C4.5 dan CBR Weight Similarity (Dataset Kaggle UCI)</p>
    </div>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">Input Target Case (Data Siswa Baru)</div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Jenis Kelamin (Sex)</label>
                                <select name="sex" class="form-select" required>
                                    <option value="M" <?= isset($input_case['sex']) && $input_case['sex'] == 'M' ? 'selected' : '' ?>>M (Male)</option>
                                    <option value="F" <?= isset($input_case['sex']) && $input_case['sex'] == 'F' ? 'selected' : '' ?>>F (Female)</option>
                                </select>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Alamat (Address)</label>
                                <select name="address" class="form-select" required>
                                    <option value="U" <?= isset($input_case['address']) && $input_case['address'] == 'U' ? 'selected' : '' ?>>U (Urban)</option>
                                    <option value="R" <?= isset($input_case['address']) && $input_case['address'] == 'R' ? 'selected' : '' ?>>R (Rural)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Status Rumah (Pstatus)</label>
                                <select name="pstatus" class="form-select" required>
                                    <option value="T" <?= isset($input_case['pstatus']) && $input_case['pstatus'] == 'T' ? 'selected' : '' ?>>T (Together)</option>
                                    <option value="A" <?= isset($input_case['pstatus']) && $input_case['pstatus'] == 'A' ? 'selected' : '' ?>>A (Apart)</option>
                                </select>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Hubungan Romantis</label>
                                <select name="romantic" class="form-select" required>
                                    <option value="no" <?= isset($input_case['romantic']) && $input_case['romantic'] == 'no' ? 'selected' : '' ?>>No</option>
                                    <option value="yes" <?= isset($input_case['romantic']) && $input_case['romantic'] == 'yes' ? 'selected' : '' ?>>Yes</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Waktu Belajar / Minggu (Study Time)</label>
                            <select name="studytime" class="form-select" required>
                                <option value="1" <?= isset($input_case['studytime']) && $input_case['studytime'] == 1 ? 'selected' : '' ?>>< 2 Jam (Skala 1)</option>
                                <option value="2" <?= isset($input_case['studytime']) && $input_case['studytime'] == 2 ? 'selected' : '' ?>>2 - 5 Jam (Skala 2)</option>
                                <option value="3" <?= isset($input_case['studytime']) && $input_case['studytime'] == 3 ? 'selected' : '' ?>>5 - 10 Jam (Skala 3)</option>
                                <option value="4" <?= isset($input_case['studytime']) && $input_case['studytime'] == 4 ? 'selected' : '' ?>>> 10 Jam (Skala 4)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jumlah Kegagalan Kelas (Failures)</label>
                            <select name="failures" class="form-select" required>
                                <option value="0" <?= isset($input_case['failures']) && $input_case['failures'] == 0 ? 'selected' : '' ?>>0 Kali</option>
                                <option value="1" <?= isset($input_case['failures']) && $input_case['failures'] == 1 ? 'selected' : '' ?>>1 Kali</option>
                                <option value="2" <?= isset($input_case['failures']) && $input_case['failures'] == 2 ? 'selected' : '' ?>>2 Kali</option>
                                <option value="3" <?= isset($input_case['failures']) && $input_case['failures'] == 3 ? 'selected' : '' ?>>3 Kali</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Hub. Keluarga (Famrel)</label>
                                <input type="number" name="famrel" min="1" max="5" class="form-select" value="<?= $input_case['famrel'] ?? 4 ?>" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Waktu Luang (Freetime)</label>
                                <input type="number" name="freetime" min="1" max="5" class="form-select" value="<?= $input_case['freetime'] ?? 3 ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Intensitas Keluar Rumah (GoOut)</label>
                            <input type="number" name="goout" min="1" max="5" class="form-select" value="<?= $input_case['goout'] ?? 5 ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Jumlah Absensi Sering/Jarang</label>
                            <select name="absences" class="form-select" required>
                                <option value="0" <?= isset($input_case['absences']) && $input_case['absences'] == 0 ? 'selected' : '' ?>>Jarang / Rendah (< 10 kali)</option>
                                <option value="1" <?= isset($input_case['absences']) && $input_case['absences'] == 1 ? 'selected' : '' ?>>Sering / Tinggi (>= 10 kali)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Proses Klasifikasi</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">Hasil Keputusan Prediksi</div>
                    <div class="card-body text-center">
                        <div class="row">
                            <div class="col-6 border-end">
                                <h5>Metode CBR Weight Similarity</h5>
                                <span class="badge bg-warning text-dark fs-4 px-4 py-2 mt-2"><?= $prediction_cbr ?></span>
                            </div>
                            <div class="col-6">
                                <h5>Metode Decision Tree C4.5</h5>
                                <span class="badge bg-danger fs-4 px-4 py-2 mt-2"><?= $prediction_dt ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm shadow-sm">
                    <div class="card-header bg-dark text-white">Tahap Retrieval: 5 Kasus Terdekat (K=5) & Voting</div>
                    <div class="card-body">
                        <p class="small text-muted">Kasus lama diurutkan berdasarkan nilai <i>Weighted Similarity</i> tertinggi menggunakan pembobotan gain.</p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped align-middle small">
                                <thead class="table-secondary">
                                    <tr>
                                        <th>Peringkat</th>
                                        <th>Kasus ID</th>
                                        <th>Karakteristik Utama (Kasus Basis)</th>
                                        <th>Nilai Kemiripan</th>
                                        <th>Label Kelas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_k as $rank => $neighbor): ?>
                                        <tr class="<?= $rank == 0 ? 'table-success font-weight-bold' : '' ?>">
                                            <td>#<?= $rank + 1 ?></td>
                                            <td>Base-<?= $neighbor['id'] ?></td>
                                            <td>
                                                <span class="badge bg-secondary">GoOut: <?= $neighbor['details']['goout']['base'] ?></span>
                                                <span class="badge bg-secondary">Sex: <?= $neighbor['details']['sex']['base'] ?></span>
                                                <span class="badge bg-secondary">StudyTime: <?= $neighbor['details']['studytime']['base'] ?></span>
                                            </td>
                                            <td><strong><?= round($neighbor['similarity'] * 100, 2) ?>%</strong></td>
                                            <td><span class="badge <?= $neighbor['label']=='Normal'?'bg-success':($neighbor['label']=='Waspada'?'bg-warning text-dark':'bg-danger') ?>"><?= $neighbor['label'] ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="alert alert-info mt-3 mb-0">
                            <strong>Hasil Voting Mayoritas:</strong><br>
                            Normal: <?= $votes['Normal'] ?> vote(s) | 
                            Waspada: <?= $votes['Waspada'] ?> vote(s) | 
                            Bahaya: <?= $votes['Bahaya'] ?> vote(s). <br>
                            Maka data baru disimpulkan berlabel <strong><?= $prediction_cbr ?></strong>.
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-secondary text-center py-5">
                    <h5>Menunggu Input Data</h5>
                    <p class="mb-0">Silakan isi form karakteristik siswa di sebelah kiri untuk melihat proses pencarian kemiripan kasus.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>