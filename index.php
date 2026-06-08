<?php
require_once __DIR__ . '/logic/weights.php';
require_once __DIR__ . '/logic/data_loader.php';
require_once __DIR__ . '/logic/cbr.php';
require_once __DIR__ . '/logic/dt.php';
require_once __DIR__ . '/logic/koneksi.php';

$cases     = load_base_cases();
$n         = count($cases);

$input     = [];
$res_cbr   = null;
$res_dt    = null;
$top_k     = [];
$votes     = [];
$dt_result = null;
$path_json = 'null';
$processed = false;
$retained  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $processed = true;
    $input = [
        'sex'       => $_POST['sex']       ?? 'M',
        'address'   => $_POST['address']   ?? 'U',
        'pstatus'   => $_POST['pstatus']   ?? 'T',
        'studytime' => (int)($_POST['studytime'] ?? 2),
        'failures'  => (int)($_POST['failures']  ?? 0),
        'romantic'  => $_POST['romantic']  ?? 'no',
        'famrel'    => (int)($_POST['famrel']    ?? 3),
        'freetime'  => (int)($_POST['freetime']  ?? 3),
        'goout'     => (int)($_POST['goout']     ?? 3),
        'absences'  => (int)($_POST['absences']  ?? 0),
    ];
    $top_k     = cbr_retrieve($input, $cases, 7);
    $cbr_out   = cbr_reuse($top_k);
    $res_cbr   = $cbr_out['label'];
    $votes     = $cbr_out['votes'];
    $dt_result = dt_classify($input);
    $res_dt    = $dt_result['label'];
    $path_json = json_encode($dt_result['path']);

    // Retain — simpan ke DB jika tombol Retain diklik
    if (isset($_POST['retained'])) {
        cbr_retain($input, $_POST['retain_label']);
        $retained = true;
        // Reload cases agar jumlah update
        $cases = load_base_cases();
        $n     = count($cases);
    }
}

function lc($l) { return strtolower($l ?? 'unknown'); }
function sel($cur, $val) { return ($cur ?? '') == $val ? 'selected' : ''; }
function isel($cur, $val) { return isset($cur) && $cur !== '' && $cur == $val ? 'selected' : ''; }
function label_color($l) {
    if ($l==='Normal')  return '#16a34a';
    if ($l==='Waspada') return '#d97706';
    if ($l==='Bahaya')  return '#dc2626';
    return '#374151';
}
function label_bg($l) {
    if ($l==='Normal')  return '#f0fdf4';
    if ($l==='Waspada') return '#fffbeb';
    if ($l==='Bahaya')  return '#fef2f2';
    return '#f9fafb';
}
function label_bd($l) {
    if ($l==='Normal')  return '#bbf7d0';
    if ($l==='Waspada') return '#fde68a';
    if ($l==='Bahaya')  return '#fecaca';
    return '#e5e7eb';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Klasifikasi Alkohol Siswa (Kelompok 4)</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <a href="index.php" class="site-logo">
      <span class="material-icons">psychology</span>
      CBR Alkohol Siswa
    </a>
    <nav class="site-nav">
      <a href="index.php" class="nav-link active">
        <span class="material-icons">manage_search</span> Klasifikasi
      </a>
      <a href="basis_kasus.php" class="nav-link">
        <span class="material-icons">dataset</span> Basis Kasus
      </a>
    </nav>
  </div>
</header>

<div class="wrap">
  <div class="page-title">
    <h1>Sistem Klasifikasi Konsumsi Alkohol Siswa</h1>
    <p>Decision Tree C4.5 &amp; CBR Weight Similarity · Dataset UCI Student Alcohol · <?= $n ?> kasus basis</p>
  </div>

  <div style="display:grid;grid-template-columns:300px 1fr;gap:1.25rem;align-items:start" class="mcols">

    <!-- ── FORM ───────────────────────────────────── -->
    <div class="card">
      <div class="card-header">
        <span class="material-icons">edit_note</span>
        Input Data Siswa
      </div>
      <div class="card-body">
        <form method="POST">
          <div class="form-grid">
            <div class="form-group">
              <label>Jenis Kelamin</label>
              <select name="sex" class="form-control">
                <option value="M" <?= sel($input['sex']??'','M') ?>>Male (M)</option>
                <option value="F" <?= sel($input['sex']??'','F') ?>>Female (F)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Alamat</label>
              <select name="address" class="form-control">
                <option value="U" <?= sel($input['address']??'','U') ?>>Urban (U)</option>
                <option value="R" <?= sel($input['address']??'','R') ?>>Rural (R)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Status Orang Tua</label>
              <select name="pstatus" class="form-control">
                <option value="T" <?= sel($input['pstatus']??'','T') ?>>Together (T)</option>
                <option value="A" <?= sel($input['pstatus']??'','A') ?>>Apart (A)</option>
              </select>
            </div>
            <div class="form-group">
              <label>Romantis</label>
              <select name="romantic" class="form-control">
                <option value="no"  <?= sel($input['romantic']??'','no')  ?>>Tidak</option>
                <option value="yes" <?= sel($input['romantic']??'','yes') ?>>Ya</option>
              </select>
            </div>
          </div>

          <div class="form-group" style="margin-top:.75rem">
            <label>Waktu Belajar / Minggu</label>
            <select name="studytime" class="form-control">
              <option value="1" <?= isel($input['studytime']??0,1) ?>>&lt; 2 jam</option>
              <option value="2" <?= isel($input['studytime']??0,2) ?>>2–5 jam</option>
              <option value="3" <?= isel($input['studytime']??0,3) ?>>5–10 jam</option>
              <option value="4" <?= isel($input['studytime']??0,4) ?>>&gt;10 jam</option>
            </select>
          </div>
          <div class="form-group" style="margin-top:.75rem">
            <label>Kegagalan Kelas</label>
            <select name="failures" class="form-control">
              <?php for($i=0;$i<=3;$i++): ?>
              <option value="<?=$i?>" <?= isel($input['failures']??0,$i) ?>><?=$i?> kali</option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="form-grid" style="margin-top:.75rem">
            <div class="form-group">
              <label>Hub. Keluarga (1–5)</label>
              <select name="famrel" class="form-control">
                <?php for($i=1;$i<=5;$i++): ?>
                <option value="<?=$i?>" <?= isel($input['famrel']??4,$i) ?>><?=$i?></option>
                <?php endfor; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Waktu Luang (1–5)</label>
              <select name="freetime" class="form-control">
                <?php for($i=1;$i<=5;$i++): ?>
                <option value="<?=$i?>" <?= isel($input['freetime']??3,$i) ?>><?=$i?></option>
                <?php endfor; ?>
              </select>
            </div>
          </div>

          <div class="form-group" style="margin-top:.75rem">
            <label>Goout — Intensitas Keluar (1–5)</label>
            <select name="goout" class="form-control">
              <?php for($i=1;$i<=5;$i++): ?>
              <option value="<?=$i?>" <?= isel($input['goout']??3,$i) ?>><?=$i?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="form-group" style="margin-top:.75rem">
            <label>Absensi</label>
            <select name="absences" class="form-control">
              <option value="0" <?= isel($input['absences']??0,0) ?>>Jarang — &lt;10 hari (0)</option>
              <option value="1" <?= isel($input['absences']??0,1) ?>>Sering — ≥10 hari (1)</option>
            </select>
          </div>

          <button type="submit" class="btn-submit">
            <span class="material-icons">play_arrow</span>
            Proses Klasifikasi
          </button>
        </form>
      </div>
    </div>

    <!-- ── HASIL ──────────────────────────────────── -->
    <div>
    <?php if ($processed): ?>

      <!-- 1. LABEL FINAL & KONSISTENSI -->
      <div class="card" style="margin-bottom:1rem">
        <div class="card-header">
          <span class="material-icons">check_circle</span>
          Hasil Klasifikasi
        </div>
        <div class="card-body">
          <div class="result-grid" style="margin-bottom:1rem">
            <div class="result-box <?= lc($res_cbr) ?>">
              <div class="result-method">CBR Weight Similarity</div>
              <div class="result-label"><?= $res_cbr ?></div>
              <div class="result-sub">Voting K=7 kasus terdekat</div>
            </div>
            <div class="result-box <?= lc($res_dt) ?>">
              <div class="result-method">Decision Tree C4.5</div>
              <div class="result-label"><?= $res_dt ?></div>
              <div class="result-sub">Klasifikasi berbasis aturan</div>
            </div>
          </div>

          <?php $same = $res_cbr === $res_dt; ?>
          <div class="consistency <?= $same?'match':'mismatch' ?>">
            <span class="material-icons"><?= $same?'check_circle':'warning' ?></span>
            <?php if($same): ?>
              Kedua metode menghasilkan label yang sama —
              label final: <strong style="margin-left:.25rem"><?= $res_cbr ?></strong>
            <?php else: ?>
              Hasil berbeda — label final menggunakan CBR:
              <strong style="margin-left:.25rem"><?= $res_cbr ?></strong>
              (kasus borderline)
            <?php endif; ?>
          </div>

          <!-- TOMBOL RETAIN -->
          <?php if (!$retained): ?>
          <form method="POST" style="margin-top:1rem">
            <?php foreach($input as $k => $v): ?>
              <input type="hidden" name="<?= $k ?>" value="<?= htmlspecialchars($v) ?>">
            <?php endforeach; ?>
            <input type="hidden" name="retained" value="1">
            <input type="hidden" name="retain_label" value="<?= $res_cbr ?>">
            <button type="submit" style="
              background:#2563eb;color:#fff;border:none;padding:.6rem 1.2rem;
              border-radius:8px;cursor:pointer;font-size:.875rem;display:flex;
              align-items:center;gap:.4rem">
              <span class="material-icons" style="font-size:1rem">save</span>
              Simpan Kasus Ini ke Basis Kasus
            </button>
          </form>
          <?php else: ?>
          <div style="margin-top:1rem;padding:.75rem 1rem;background:#f0fdf4;
               border:1px solid #bbf7d0;border-radius:8px;color:#16a34a;
               display:flex;align-items:center;gap:.5rem">
            <span class="material-icons" style="font-size:1rem">check_circle</span>
            Kasus berhasil disimpan ke basis kasus!
            <a href="basis_kasus.php" style="margin-left:auto;font-size:.82rem;color:#2563eb">
              Lihat Basis Kasus →
            </a>
          </div>
          <?php endif; ?>

        </div>
      </div>

      <!-- 2. PENJELASAN CBR -->
      <div class="card" style="margin-bottom:1rem">
        <div class="card-header">
          <span class="material-icons">search</span>
          Tahap Retrieve — Mengapa Hasilnya <?= $res_cbr ?>?
          <span class="badge-count">dari <?= $n ?> kasus basis</span>
        </div>
        <div style="overflow-x:auto">
          <table class="tbl">
            <thead>
              <tr>
                <th>#</th>
                <th>Kemiripan</th>
                <th>Profil Kasus</th>
                <th>Label</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach($top_k as $rank => $nb): ?>
              <tr <?= $rank===0?'class="top"':'' ?>>
                <td style="color:#9ca3af;font-size:.8rem;font-weight:600"><?= $rank+1 ?></td>
                <td>
                  <div class="sim-wrap">
                    <div class="sim-track">
                      <div class="sim-fill" style="width:<?= round($nb['similarity']*100,1) ?>%"></div>
                    </div>
                    <span class="sim-num"><?= round($nb['similarity']*100,2) ?>%</span>
                  </div>
                </td>
                <td>
                  <div style="display:flex;flex-wrap:wrap;gap:.3rem">
                    <span class="tag">Sex:<?= $nb['case']['sex'] ?></span>
                    <span class="tag">Addr:<?= $nb['case']['address'] ?></span>
                    <span class="tag">Pstatus:<?= $nb['case']['pstatus'] ?></span>
                    <span class="tag">Study:<?= $nb['case']['studytime'] ?></span>
                    <span class="tag">Fail:<?= $nb['case']['failures'] ?></span>
                    <span class="tag">Romantic:<?= $nb['case']['romantic'] ?></span>
                    <span class="tag">Famrel:<?= $nb['case']['famrel'] ?></span>
                    <span class="tag">Freetime:<?= $nb['case']['freetime'] ?></span>
                    <span class="tag">Goout:<?= $nb['case']['goout'] ?></span>
                    <span class="tag">Abs:<?= $nb['case']['absences'] ?></span>
                  </div>
                </td>
                <td><span class="badge <?= $nb['label'] ?>"><?= $nb['label'] ?></span></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Voting -->
        <div class="card-body" style="border-top:1px solid #f3f4f6;padding-top:.9rem">
          <div class="slabel" style="margin-bottom:.6rem">Voting Mayoritas (Tahap Reuse)</div>
          <?php foreach($votes as $lbl=>$cnt): ?>
          <div class="vote-row">
            <span class="vote-lbl <?= $lbl ?>"><?= $lbl ?></span>
            <div class="vote-track">
              <div class="vote-fill <?= $lbl ?>" style="width:<?= ($cnt/7)*100 ?>%"></div>
            </div>
            <span class="vote-num"><?= $cnt ?> / 7</span>
          </div>
          <?php endforeach; ?>
          <div class="info-box" style="margin-top:.75rem">
            <span class="material-icons">info</span>
            Dari 7 kasus paling mirip, mayoritas berlabel
            <strong style="color:<?= label_color($res_cbr) ?>"><?= $res_cbr ?></strong>
            — sehingga siswa baru ini diklasifikasikan sebagai
            <strong style="color:<?= label_color($res_cbr) ?>"><?= $res_cbr ?></strong>.
          </div>
        </div>
      </div>

      <!-- 3. DT PATH + TREE VISUAL -->
      <div class="card">
        <div class="card-header">
          <span class="material-icons">account_tree</span>
          Alur Keputusan Decision Tree C4.5
        </div>
        <div class="card-body">

          <div class="slabel">Jalur yang dilalui</div>
          <div class="path-trace" style="margin-bottom:1rem">
            <span class="path-lbl">PATH</span>
            <?php foreach($dt_result['path'] as $i => $step): ?>
              <?php if($i>0): ?><span class="path-sep">→</span><?php endif; ?>
              <span class="path-node">
                <?= htmlspecialchars($step['node']) ?> = <?= htmlspecialchars($step['value']) ?>
              </span>
            <?php endforeach; ?>
            <span class="path-sep">→</span>
            <span class="path-result <?= lc($res_dt) ?>"><?= $res_dt ?></span>
          </div>

          <div class="slabel">Visualisasi pohon keputusan</div>
          <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;overflow-x:auto;padding:.5rem 0">
            <div id="tree-wrap" data-result="<?= htmlspecialchars($res_dt) ?>"></div>
          </div>

          <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:.6rem">
            <div style="display:flex;align-items:center;gap:.35rem;font-size:.75rem;color:#6b7280">
              <div style="width:10px;height:10px;border-radius:50%;background:#eff6ff;border:2px solid #2563eb"></div> Node keputusan
            </div>
            <div style="display:flex;align-items:center;gap:.35rem;font-size:.75rem;color:#6b7280">
              <div style="width:10px;height:10px;border-radius:50%;background:#f0fdf4;border:2px solid #16a34a"></div> Normal
            </div>
            <div style="display:flex;align-items:center;gap:.35rem;font-size:.75rem;color:#6b7280">
              <div style="width:10px;height:10px;border-radius:50%;background:#fffbeb;border:2px solid #d97706"></div> Waspada
            </div>
            <div style="display:flex;align-items:center;gap:.35rem;font-size:.75rem;color:#6b7280">
              <div style="width:10px;height:10px;border-radius:50%;background:#fef2f2;border:2px solid #dc2626"></div> Bahaya
            </div>
            <span style="margin-left:auto;font-size:.72rem;color:#9ca3af">Badge biru = nilai yang diambil</span>
          </div>

        </div>
      </div>

    <?php else: ?>
      <div class="card">
        <div class="card-body">
          <div class="empty">
            <span class="material-icons">pending</span>
            <h3>Belum Ada Prediksi</h3>
            <p>Isi data siswa di sebelah kiri,<br>lalu klik <strong>Proses Klasifikasi</strong>.</p>
          </div>
        </div>
      </div>
    <?php endif; ?>
    </div>

  </div>
</div>

<?php if ($processed): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/d3/7.8.5/d3.min.js"></script>
<script src="assets/tree.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function(){
    TreeViz.init(null, <?= $path_json ?>, <?= json_encode($res_dt) ?>);
  });
</script>
<?php endif; ?>

</body>
</html>