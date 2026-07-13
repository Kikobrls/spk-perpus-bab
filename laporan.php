<?php
session_start();
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$kriteria = getAllKriteria();
$alternatif = getAllAlternatif();
$penilaian = getAllPenilaian();
$saw = calculateSAW();
$results = $saw['results'];
$user = currentUser();

$isPrint = isset($_GET['print']);

if (!$isPrint) {
    $pageTitle = 'Laporan';
    $activePage = 'laporan';
    require_once __DIR__ . '/includes/header.php';
}
?>

<?php if ($isPrint): ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Laporan SPK Kepuasan Pelayanan Perpustakaan</title>
  <style>
    body { font-family: Arial, sans-serif; color: #111; margin: 40px; font-size: 13px; }
    h1 { font-size: 20px; text-align: center; margin-bottom: 4px; }
    h2 { font-size: 15px; margin-top: 28px; border-bottom: 2px solid #059669; padding-bottom: 4px; }
    .subtitle { text-align: center; color: #555; margin-bottom: 24px; font-size: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #999; padding: 6px 10px; text-align: left; }
    th { background: #e6f7f1; }
    .right { text-align: right; }
    .center { text-align: center; }
    .best { background: #d1fae5; font-weight: bold; }
    .footer { margin-top: 40px; display: flex; justify-content: flex-end; }
    .sign { text-align: center; width: 250px; }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>
  <div class="no-print" style="margin-bottom:20px;">
    <button onclick="window.print()" style="padding:8px 20px;background:#059669;color:white;border:none;border-radius:4px;cursor:pointer;font-weight:bold;">Cetak Laporan</button>
    <a href="laporan.php" style="margin-left:10px;">&larr; Kembali</a>
  </div>

  <h1>LAPORAN HASIL SISTEM PENDUKUNG KEPUTUSAN</h1>
  <div class="subtitle">
    Tingkat Kepuasan Pelayanan Perpustakaan &mdash; Metode Simple Additive Weighting (SAW)<br>
    Dicetak: <?= date('d-m-Y H:i') ?> oleh <?= e($user['nama_lengkap']) ?>
  </div>

  <h2>1. Data Kriteria</h2>
  <table>
    <tr><th>Kode</th><th>Nama Kriteria</th><th class="right">Bobot</th><th class="center">Tipe</th></tr>
    <?php foreach ($kriteria as $k): ?>
    <tr>
      <td><?= e($k['kode']) ?></td>
      <td><?= e($k['nama']) ?></td>
      <td class="right"><?= e($k['bobot']) ?></td>
      <td class="center"><?= e(ucfirst($k['tipe'])) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>

  <h2>2. Matriks Keputusan</h2>
  <table>
    <tr>
      <th>Alternatif</th>
      <?php foreach ($kriteria as $k): ?><th class="right"><?= e($k['kode']) ?></th><?php endforeach; ?>
    </tr>
    <?php foreach ($alternatif as $a): ?>
    <tr>
      <td><?= e($a['kode']) ?> - <?= e($a['nama']) ?></td>
      <?php foreach ($kriteria as $k): ?>
      <td class="right"><?= rtrim(rtrim(number_format($penilaian[$a['id']][$k['id']] ?? 0, 2), '0'), '.') ?></td>
      <?php endforeach; ?>
    </tr>
    <?php endforeach; ?>
  </table>

  <h2>3. Hasil Akhir dan Peringkat</h2>
  <table>
    <tr><th class="center">Peringkat</th><th>Alternatif</th><th class="right">Skor Akhir (V)</th></tr>
    <?php foreach ($results as $r): ?>
    <tr class="<?= $r['rank'] === 1 ? 'best' : '' ?>">
      <td class="center"><?= $r['rank'] ?></td>
      <td><?= e($r['kode']) ?> - <?= e($r['nama']) ?></td>
      <td class="right"><?= number_format($r['score'], 4) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>

  <?php if (!empty($results)): ?>
  <h2>4. Kesimpulan</h2>
  <p>
    Berdasarkan hasil perhitungan dengan metode Simple Additive Weighting (SAW), unit pelayanan dengan
    tingkat kepuasan tertinggi adalah <strong><?= e($results[0]['nama']) ?> (<?= e($results[0]['kode']) ?>)</strong>
    dengan skor akhir <strong><?= number_format($results[0]['score'], 4) ?></strong>.
  </p>
  <?php endif; ?>

  <div class="footer">
    <div class="sign">
      <p><?= date('d F Y') ?></p>
      <br><br><br>
      <p><strong><?= e($user['nama_lengkap']) ?></strong><br>Administrator</p>
    </div>
  </div>
</body>
</html>
<?php exit; endif; ?>

<div class="space-y-12">
  <header class="flex flex-col md:flex-row justify-between items-start md:items-end border-b border-slate-800 pb-6">
    <div class="flex flex-col">
      <span class="text-emerald-400 font-mono-app text-sm tracking-[0.3em] uppercase mb-2">Rekapitulasi</span>
      <h1 class="text-5xl font-black tracking-tighter leading-none">
        LAPO<span class="text-emerald-500">RAN</span>
      </h1>
    </div>
    <div class="flex flex-wrap gap-2 mt-4 md:mt-0">
      <a href="export.php?format=pdf"
         class="flex items-center gap-2 bg-rose-500/90 hover:bg-rose-400 text-white px-5 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
        <i data-lucide="file-text" class="w-4 h-4"></i>
        Ekspor PDF
      </a>
      <a href="export.php?format=excel"
         class="flex items-center gap-2 bg-sky-500/90 hover:bg-sky-400 text-white px-5 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
        <i data-lucide="table" class="w-4 h-4"></i>
        Ekspor Excel
      </a>
      <a href="laporan.php?print=1" target="_blank"
         class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-5 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
        <i data-lucide="printer" class="w-4 h-4"></i>
        Cetak Laporan
      </a>
    </div>
  </header>

  <?php if (empty($results)): ?>
  <div class="bg-slate-800/30 rounded-2xl border border-slate-800 p-12 text-center">
    <i data-lucide="file-text" class="w-16 h-16 text-slate-600 mx-auto mb-6"></i>
    <h2 class="text-xl font-bold text-slate-200 mb-2 uppercase tracking-wider">Belum Ada Data</h2>
    <p class="text-slate-500 font-mono-app text-sm">Lengkapi data terlebih dahulu untuk membuat laporan.</p>
  </div>
  <?php else: ?>

  <!-- Ringkasan -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Kriteria Dinilai</p>
      <p class="text-4xl font-bold text-slate-100"><?= count($kriteria) ?></p>
    </div>
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Alternatif Dievaluasi</p>
      <p class="text-4xl font-bold text-slate-100"><?= count($alternatif) ?></p>
    </div>
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Tanggal Laporan</p>
      <p class="text-2xl font-bold text-slate-100 font-mono-app"><?= date('d-m-Y') ?></p>
    </div>
  </div>

  <!-- Hasil Akhir -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Hasil Akhir Peringkat
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <table class="w-full text-left">
        <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
          <tr>
            <th class="py-4 px-6 font-bold tracking-wider">Peringkat</th>
            <th class="py-4 px-6 font-bold tracking-wider">Unit Pelayanan</th>
            <th class="py-4 px-6 font-bold tracking-wider text-right">Skor Akhir (V)</th>
            <th class="py-4 px-6 font-bold tracking-wider text-right">Keterangan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/50">
          <?php foreach ($results as $r): ?>
          <tr class="<?= $r['rank'] === 1 ? 'bg-emerald-500/5' : 'hover:bg-slate-800/40 transition-colors' ?>">
            <td class="py-5 px-6 font-black text-2xl <?= $r['rank'] === 1 ? 'text-emerald-400' : 'text-slate-500 opacity-80' ?>">
              <?= str_pad($r['rank'], 2, '0', STR_PAD_LEFT) ?>
            </td>
            <td class="py-5 px-6">
              <p class="font-bold text-lg text-slate-200"><?= e($r['nama']) ?></p>
              <p class="text-xs font-mono-app text-slate-500"><?= e($r['kode']) ?></p>
            </td>
            <td class="py-5 px-6 font-mono-app text-xl text-right text-emerald-400">
              <?= number_format($r['score'], 4) ?>
            </td>
            <td class="py-5 px-6 text-right">
              <?php if ($r['rank'] === 1): ?>
              <span class="inline-flex items-center gap-1 px-3 py-1 rounded border text-[10px] uppercase font-bold tracking-wider bg-emerald-500/10 text-emerald-400 border-emerald-500/20">
                <i data-lucide="trophy" class="w-3 h-3"></i> Terbaik
              </span>
              <?php else: ?>
              <span class="text-slate-600 font-mono-app text-xs">-</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Kesimpulan -->
  <div class="bg-emerald-500/5 border border-emerald-500/20 rounded-2xl p-8">
    <h3 class="text-sm font-bold uppercase tracking-widest text-emerald-400 mb-3 flex items-center gap-2">
      <i data-lucide="check-circle" class="w-4 h-4"></i>
      Kesimpulan
    </h3>
    <p class="text-slate-300 leading-relaxed">
      Berdasarkan hasil perhitungan dengan metode <strong>Simple Additive Weighting (SAW)</strong>,
      unit pelayanan dengan tingkat kepuasan tertinggi adalah
      <strong class="text-emerald-400"><?= e($results[0]['nama']) ?> (<?= e($results[0]['kode']) ?>)</strong>
      dengan skor akhir <strong class="text-emerald-400 font-mono-app"><?= number_format($results[0]['score'], 4) ?></strong>.
    </p>
  </div>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
