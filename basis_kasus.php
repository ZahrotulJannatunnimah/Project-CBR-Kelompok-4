<?php
require_once __DIR__ . '/logic/koneksi.php';

// Ambil semua data dari database
$stmt = $pdo->query("SELECT * FROM basis_kasus ORDER BY id ASC");
$cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = count($cases);

// Hitung distribusi label
$dist = ['Normal' => 0, 'Waspada' => 0, 'Bahaya' => 0];
foreach ($cases as $c) $dist[$c['label']]++;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Basis Kasus CBR Alkohol Siswa</title>
<link rel="stylesheet" href="assets/style.css">
<style>
  .stat-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.5rem }
  .stat-card { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:1rem 1.25rem }
  .stat-num  { font-size:1.8rem; font-weight:700; color:#1d4ed8 }
  .stat-num.normal  { color:#16a34a }
  .stat-num.waspada { color:#d97706 }
  .stat-num.bahaya  { color:#dc2626 }
  .stat-lbl  { font-size:.8rem; color:#6b7280; margin-top:.2rem }
  .search-bar { display:flex; gap:.75rem; margin-bottom:1rem; align-items:center }
  .search-bar input, .search-bar select {
    padding:.5rem .75rem; border:1px solid #e5e7eb;
    border-radius:8px; font-size:.875rem; outline:none }
  .search-bar input:focus, .search-bar select:focus { border-color:#2563eb }
  .tbl-wrap { overflow-x:auto }
  .tbl-basis { width:100%; border-collapse:collapse; font-size:.82rem }
  .tbl-basis th { background:#1d4ed8; color:#fff; padding:.6rem .75rem; text-align:left; white-space:nowrap }
  .tbl-basis td { padding:.55rem .75rem; border-bottom:1px solid #f3f4f6; white-space:nowrap }
  .tbl-basis tr:hover td { background:#f0f9ff }
  .tbl-basis tr:nth-child(even) td { background:#f8faff }
  .tbl-basis tr:nth-child(even):hover td { background:#e0f0ff }
  .badge { display:inline-block; padding:.2rem .6rem; border-radius:99px; font-size:.75rem; font-weight:600 }
  .badge.Normal  { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0 }
  .badge.Waspada { background:#fffbeb; color:#d97706; border:1px solid #fde68a }
  .badge.Bahaya  { background:#fef2f2; color:#dc2626; border:1px solid #fecaca }
  .no-data { text-align:center; padding:2rem; color:#9ca3af }
  .pg-btn {
  padding:.35rem .7rem; border:1px solid #e5e7eb; border-radius:6px;
  background:#fff; cursor:pointer; font-size:.82rem; color:#374151;
}
.pg-btn:hover:not(:disabled) { background:#eff6ff; border-color:#2563eb; color:#2563eb }
.pg-btn.active { background:#2563eb; color:#fff; border-color:#2563eb; font-weight:600 }
.pg-btn:disabled { opacity:.4; cursor:not-allowed }
</style>
</head>
<body>

<header class="site-header">
  <div class="header-inner">
    <a href="index.php" class="site-logo">
      <span class="material-icons">psychology</span>
      CBR Alkohol Siswa
    </a>
    <nav class="site-nav">
      <a href="index.php" class="nav-link">
        <span class="material-icons">manage_search</span> Klasifikasi
      </a>
      <a href="basis_kasus.php" class="nav-link active">
        <span class="material-icons">dataset</span> Basis Kasus
      </a>
    </nav>
  </div>
</header>

<div class="wrap">
  <div class="page-title">
    <h1>Basis Kasus</h1>
    <p>Data kasus yang digunakan sebagai referensi klasifikasi CBR</p>
  </div>

  <!-- Statistik -->
  <div class="stat-grid">
    <div class="stat-card">
      <div class="stat-num"><?= $total ?></div>
      <div class="stat-lbl">Total Kasus</div>
    </div>
    <div class="stat-card">
      <div class="stat-num normal"><?= $dist['Normal'] ?></div>
      <div class="stat-lbl">Normal (<?= round($dist['Normal']/$total*100,1) ?>%)</div>
    </div>
    <div class="stat-card">
      <div class="stat-num waspada"><?= $dist['Waspada'] ?></div>
      <div class="stat-lbl">Waspada (<?= round($dist['Waspada']/$total*100,1) ?>%)</div>
    </div>
    <div class="stat-card">
      <div class="stat-num bahaya"><?= $dist['Bahaya'] ?></div>
      <div class="stat-lbl">Bahaya (<?= round($dist['Bahaya']/$total*100,1) ?>%)</div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <span class="material-icons">table_view</span>
      Data Kasus Basis
      <span class="badge-count"><?= $total ?> kasus</span>
    </div>
    <div class="card-body">

      <!-- Search & Filter -->
      <div class="search-bar">
        <input type="text" id="searchInput" placeholder="Cari..." oninput="filterTable()">
        <select id="filterLabel" onchange="filterTable()">
          <option value="">Semua Label</option>
          <option value="Normal">Normal</option>
          <option value="Waspada">Waspada</option>
          <option value="Bahaya">Bahaya</option>
        </select>
        <select id="filterSex" onchange="filterTable()">
          <option value="">Semua Jenis Kelamin</option>
          <option value="M">Male (M)</option>
          <option value="F">Female (F)</option>
        </select>
        <span id="countInfo" style="font-size:.82rem;color:#6b7280;margin-left:auto"></span>
      </div>

      <!-- Tabel -->
      <div class="tbl-wrap">
        <table class="tbl-basis" id="tabelKasus">
          <thead>
            <tr>
              <th>#</th>
              <th>Sex</th>
              <th>Address</th>
              <th>Pstatus</th>
              <th>Studytime</th>
              <th>Failures</th>
              <th>Romantic</th>
              <th>Famrel</th>
              <th>Freetime</th>
              <th>Goout</th>
              <th>Absences</th>
              <th>Label</th>
            </tr>
          </thead>
          <tbody id="tabelBody">
          <?php foreach ($cases as $c): ?>
            <tr>
              <td style="color:#9ca3af"><?= $c['id'] ?></td>
              <td><?= $c['sex'] ?></td>
              <td><?= $c['address'] ?></td>
              <td><?= $c['pstatus'] ?></td>
              <td><?= $c['studytime'] ?></td>
              <td><?= $c['failures'] ?></td>
              <td><?= $c['romantic'] ?></td>
              <td><?= $c['famrel'] ?></td>
              <td><?= $c['freetime'] ?></td>
              <td><?= $c['goout'] ?></td>
              <td><?= $c['absences'] == 0 ? '0 (<10)' : '1 (≥10)' ?></td>
              <td><span class="badge <?= $c['label'] ?>"><?= $c['label'] ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <div id="pagination" style="display:flex;gap:.4rem;align-items:center;justify-content:center;margin-top:1rem;flex-wrap:wrap"></div>
        <div id="noData" class="no-data" style="display:none">Tidak ada data yang cocok.</div>
      </div>

    </div>
  </div>
</div>

<script>
const ROWS_PER_PAGE = 10;
let currentPage = 1;
let filteredRows = [];

function filterTable() {
  const search = document.getElementById('searchInput').value.toLowerCase();
  const label  = document.getElementById('filterLabel').value;
  const sex    = document.getElementById('filterSex').value;
  const rows   = Array.from(document.querySelectorAll('#tabelBody tr'));

  filteredRows = rows.filter(row => {
    const text   = row.innerText.toLowerCase();
    const rowLbl = row.cells[11].innerText.trim();
    const rowSex = row.cells[1].innerText.trim();
    return text.includes(search) &&
           (label === '' || rowLbl === label) &&
           (sex   === '' || rowSex === sex);
  });

  currentPage = 1;
  renderPage();
}

function renderPage() {
  const rows  = Array.from(document.querySelectorAll('#tabelBody tr'));
  const total = filteredRows.length;
  const start = (currentPage - 1) * ROWS_PER_PAGE;
  const end   = start + ROWS_PER_PAGE;

  // Sembunyikan semua dulu
  rows.forEach(r => r.style.display = 'none');

  // Tampilkan yang sesuai halaman
  filteredRows.slice(start, end).forEach(r => r.style.display = '');

  // Update info
  document.getElementById('noData').style.display = total === 0 ? 'block' : 'none';
  document.getElementById('countInfo').innerText =
    total === 0 ? '' : `Menampilkan ${Math.min(start+1, total)}–${Math.min(end, total)} dari ${total} kasus`;

  renderPagination(total);
}

function renderPagination(total) {
  const totalPages = Math.ceil(total / ROWS_PER_PAGE);
  const container  = document.getElementById('pagination');
  container.innerHTML = '';

  if (totalPages <= 1) return;

  const btn = (label, page, disabled, active) => {
    const b = document.createElement('button');
    b.innerHTML  = label;
    b.disabled   = disabled;
    b.className  = 'pg-btn' + (active ? ' active' : '');
    b.onclick    = () => { currentPage = page; renderPage(); };
    return b;
  };

  container.appendChild(btn('‹', currentPage - 1, currentPage === 1, false));

  for (let i = 1; i <= totalPages; i++) {
    if (i === 1 || i === totalPages || Math.abs(i - currentPage) <= 1) {
      container.appendChild(btn(i, i, false, i === currentPage));
    } else if (Math.abs(i - currentPage) === 2) {
      const dots = document.createElement('span');
      dots.innerText = '…';
      dots.style.cssText = 'padding:0 .4rem;color:#9ca3af';
      container.appendChild(dots);
    }
  }

  container.appendChild(btn('›', currentPage + 1, currentPage === totalPages, false));
}

filterTable();
</script>

</body>
</html>