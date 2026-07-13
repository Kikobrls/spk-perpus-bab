<?php
session_start();
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ahp.php';
requireLogin();

$kriteria = getAllKriteria();
$importResult = null;
$importError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_ahp'])) {
    try {
        $file = $_FILES['file_ahp'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Gagal mengunggah file (kode error: ' . $file['error'] . ').');
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Ukuran file maksimal 5 MB.');
        }
        if (empty($kriteria)) {
            throw new Exception('Data kriteria belum ada. Tambahkan kriteria terlebih dahulu.');
        }

        // 1. Baca file
        $parsed = parseUploadedFile($file['tmp_name'], $file['name']);

        // 2. Bangun matriks perbandingan berpasangan (agregasi rata-rata geometrik)
        $pairwise = buildPairwiseMatrix($parsed['headers'], $parsed['rows'], $kriteria);

        // 3-6. Normalisasi, bobot, CI, CR
        $ahp = calculateAHP($pairwise['matrix']);

        // 7-8. Simpan; jika konsisten, terapkan bobot ke kriteria untuk SAW
        $applied = $ahp['isConsistent'];
        saveAhpAnalysis($file['name'], $pairwise['respondenCount'], $pairwise['matrix'], $ahp, $applied);
        if ($applied) {
            applyAhpWeights($ahp['weights']);
            $kriteria = getAllKriteria(); // refresh bobot
        }

        $importResult = [
            'filename' => $file['name'],
            'respondenCount' => $pairwise['respondenCount'],
            'pairCount' => $pairwise['pairCount'],
            'warnings' => $pairwise['warnings'],
            'matrix' => $pairwise['matrix'],
            'ahp' => $ahp,
            'applied' => $applied,
        ];
    } catch (Exception $ex) {
        $importError = $ex->getMessage();
    }
}

$latest = $importResult === null ? getLatestAhpAnalysis() : null;

$pageTitle = 'Import AHP';
$activePage = 'import_ahp';
require_once __DIR__ . '/includes/header.php';

// Helper tampilan
function fmt($v, $d = 4) { return number_format((float)$v, $d); }
?>

<div class="space-y-10">
  <header class="flex flex-col md:flex-row justify-between items-start md:items-end border-b border-slate-800 pb-6">
    <div class="flex flex-col">
      <span class="text-emerald-400 font-mono-app text-sm tracking-[0.3em] uppercase mb-2">Google Form &rarr; AHP</span>
      <h1 class="text-5xl font-black tracking-tighter leading-none">
        IMPORT <span class="text-emerald-500">AHP</span>
      </h1>
    </div>
    <div class="text-left md:text-right mt-4 md:mt-0">
      <p class="text-xl font-light text-slate-400">Pairwise Comparison Kriteria</p>
      <p class="text-xs font-mono-app text-emerald-400 mt-1">CSV / XLSX HASIL GOOGLE FORM</p>
    </div>
  </header>

  <?php if ($importError): ?>
  <div class="px-5 py-4 rounded-xl border bg-rose-500/10 border-rose-500/30 text-rose-400 font-mono-app text-sm">
    <strong>Gagal import:</strong> <?= e($importError) ?>
  </div>
  <?php endif; ?>

  <!-- Form Upload -->
  <div class="bg-slate-800/30 rounded-2xl border border-slate-800 p-8">
    <h2 class="text-sm font-bold uppercase tracking-widest text-slate-300 mb-4 flex items-center gap-2">
      <i data-lucide="upload" class="w-4 h-4 text-emerald-400"></i>
      Unggah File Jawaban Pairwise Comparison
    </h2>
    <form method="post" enctype="multipart/form-data" class="flex flex-col md:flex-row items-start md:items-center gap-4">
      <input type="file" name="file_ahp" accept=".csv,.xlsx" required
             class="block text-sm text-slate-400 file:mr-4 file:py-2.5 file:px-5 file:rounded file:border-0 file:bg-emerald-500 file:text-slate-900 file:font-bold file:uppercase file:text-xs file:tracking-wider file:cursor-pointer hover:file:bg-emerald-400">
      <button type="submit"
              class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-6 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
        <i data-lucide="calculator" class="w-4 h-4"></i>
        Proses AHP
      </button>
      <a href="sample_ahp.csv" download class="text-xs font-mono-app text-emerald-400 hover:underline flex items-center gap-1">
        <i data-lucide="download" class="w-3 h-3"></i> Unduh contoh format kode (C1 vs C2)
      </a>
      <a href="sample_ahp_simple.csv" download class="text-xs font-mono-app text-emerald-400 hover:underline flex items-center gap-1">
        <i data-lucide="download" class="w-3 h-3"></i> Unduh contoh format sederhana (frasa)
      </a>
    </form>
    <div class="mt-6 text-xs font-mono-app text-slate-500 space-y-1 border-t border-slate-800 pt-4">
      <p class="text-slate-400 font-bold uppercase tracking-wider mb-2">Format File yang Didukung:</p>
      <p>&bull; Baris pertama = header. Setiap kolom perbandingan harus memuat <span class="text-emerald-400">dua kode kriteria</span> (mis. <span class="text-slate-300">"Perbandingan C1 vs C2"</span>) <span class="text-slate-400">atau</span> <span class="text-emerald-400">dua nama kriteria</span> (mis. <span class="text-slate-300">"Tanggap vs Kelengkapan Koleksi"</span>)</p>
      <p>&bull; Jawaban boleh berupa angka skala Saaty 1&ndash;9 (<span class="text-slate-300">"5"</span>, <span class="text-slate-300">"1/3"</span>), teks yang menyebut pemenang (<span class="text-slate-300">"C2 (5)"</span>) &mdash; <span class="text-emerald-400">atau frasa sederhana</span> seperti pilihan Google Form, lihat legenda di bawah</p>
      <p>&bull; Jawaban banyak responden otomatis diagregasi dengan <span class="text-emerald-400">rata-rata geometrik</span></p>
      <p>&bull; Kriteria terdaftar: <?php foreach ($kriteria as $k): ?><span class="text-slate-300"><?= e($k['kode']) ?> &ndash; <?= e($k['nama']) ?></span><?php if ($k !== end($kriteria)): ?>, <?php endif; ?><?php endforeach; ?></p>
    </div>
  </div>

  <!-- Legenda Skala Frasa Sederhana -->
  <div class="bg-slate-800/30 rounded-2xl border border-slate-800 p-8">
    <h2 class="text-sm font-bold uppercase tracking-widest text-slate-300 mb-4 flex items-center gap-2">
      <i data-lucide="list-checks" class="w-4 h-4 text-emerald-400"></i>
      Legenda Skala Perbandingan (Format Sederhana)
    </h2>
    <p class="text-xs text-slate-400 mb-4">
      Cukup buat kolom Google Form berjudul misalnya <span class="text-emerald-400 font-mono-app">"Tanggap vs Kelengkapan Koleksi"</span>,
      lalu berikan pilihan jawaban berupa frasa berikut (contoh memihak <span class="text-slate-300 font-semibold">Kelengkapan Koleksi</span>
      di sisi kiri dan <span class="text-slate-300 font-semibold">Tanggap</span> di sisi kanan &mdash; sesuaikan nama kriteria sesuai kolom Anda):
    </p>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs text-slate-300">
        <thead class="text-[10px] uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
          <tr>
            <th class="py-2.5 px-4 font-bold tracking-wider">Pilihan Jawaban (contoh)</th>
            <th class="py-2.5 px-4 font-bold tracking-wider text-center">Nilai Saaty</th>
            <th class="py-2.5 px-4 font-bold tracking-wider">Memihak</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/50 font-mono-app">
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Mutlak lebih penting Kelengkapan Koleksi</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">9</td><td class="py-2 px-4">Kelengkapan Koleksi</td></tr>
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Sangat lebih penting Kelengkapan Koleksi</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">7</td><td class="py-2 px-4">Kelengkapan Koleksi</td></tr>
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Lebih penting Kelengkapan Koleksi</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">5</td><td class="py-2 px-4">Kelengkapan Koleksi</td></tr>
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Sedikit lebih penting Kelengkapan Koleksi</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">3</td><td class="py-2 px-4">Kelengkapan Koleksi</td></tr>
          <tr class="bg-slate-800/40"><td class="py-2 px-4 font-bold">Sama penting</td><td class="py-2 px-4 text-center text-slate-300 font-bold">1</td><td class="py-2 px-4">&mdash; (netral)</td></tr>
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Sedikit lebih penting Kenyamanan Ruang Baca</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">3</td><td class="py-2 px-4">Kenyamanan Ruang Baca</td></tr>
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Lebih penting Kenyamanan Ruang Baca</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">5</td><td class="py-2 px-4">Kenyamanan Ruang Baca</td></tr>
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Sangat lebih penting Kenyamanan Ruang Baca</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">7</td><td class="py-2 px-4">Kenyamanan Ruang Baca</td></tr>
          <tr class="hover:bg-slate-800/20"><td class="py-2 px-4">Mutlak lebih penting Kenyamanan Ruang Baca</td><td class="py-2 px-4 text-center text-emerald-400 font-bold">9</td><td class="py-2 px-4">Kenyamanan Ruang Baca</td></tr>
        </tbody>
      </table>
    </div>
    <p class="mt-4 text-[11px] text-slate-500">
      &bull; Ganti <span class="text-slate-300">"Kelengkapan Koleksi"</span> dan <span class="text-slate-300">"Kenyamanan Ruang Baca"</span> dengan
      nama kriteria yang sesuai pada masing-masing kolom perbandingan Anda &mdash; sistem akan mengenali kriteria secara otomatis dari namanya.<br>
      &bull; Sistem juga tetap mendukung format lama berbasis kode (C1, C2, dst) bila Anda lebih suka.
    </p>
  </div>

  <?php
  // Data untuk ditampilkan: hasil baru atau analisis terakhir
  $show = null;
  if ($importResult) {
      $show = [
          'filename' => $importResult['filename'],
          'respondenCount' => $importResult['respondenCount'],
          'matrix' => $importResult['matrix'],
          'normalized' => $importResult['ahp']['normalized'],
          'colSums' => $importResult['ahp']['colSums'],
          'weights' => $importResult['ahp']['weights'],
          'lambdaMax' => $importResult['ahp']['lambdaMax'],
          'ci' => $importResult['ahp']['ci'],
          'cr' => $importResult['ahp']['cr'],
          'ri' => $importResult['ahp']['ri'],
          'isConsistent' => $importResult['ahp']['isConsistent'],
          'applied' => $importResult['applied'],
          'warnings' => $importResult['warnings'],
          'isNew' => true,
      ];
  } elseif ($latest) {
      $ksTmp = array_keys($latest['matrix']);
      $colSums = [];
      foreach ($ksTmp as $kj) { $s = 0; foreach ($ksTmp as $ki) $s += $latest['matrix'][$ki][$kj]; $colSums[$kj] = $s; }
      $show = [
          'filename' => $latest['filename'],
          'respondenCount' => $latest['jumlah_responden'],
          'matrix' => $latest['matrix'],
          'normalized' => $latest['normalized'],
          'colSums' => $colSums,
          'weights' => $latest['weights'],
          'lambdaMax' => $latest['lambda_max'],
          'ci' => $latest['ci'],
          'cr' => $latest['cr'],
          'ri' => ahpRandomIndex(count($latest['weights'])),
          'isConsistent' => (bool)$latest['is_consistent'],
          'applied' => (bool)$latest['applied'],
          'warnings' => [],
          'isNew' => false,
      ];
  }
  ?>

  <?php if ($show): ?>
  <?php $kodes = array_keys($show['matrix']); ?>

  <?php if ($show['isNew']): ?>
  <div class="px-5 py-4 rounded-xl border bg-emerald-500/10 border-emerald-500/30 text-emerald-400 font-mono-app text-sm">
    File <strong><?= e($show['filename']) ?></strong> berhasil diproses &mdash; <?= (int)$show['respondenCount'] ?> responden terbaca.
    <?php if ($show['applied']): ?>Bobot kriteria telah <strong>diterapkan</strong> dan siap digunakan pada perhitungan SAW.<?php endif; ?>
  </div>
  <?php else: ?>
  <div class="px-5 py-3 rounded-xl border bg-slate-800/40 border-slate-700 text-slate-400 font-mono-app text-xs">
    Menampilkan hasil analisis terakhir: <strong class="text-slate-300"><?= e($show['filename']) ?></strong> (<?= (int)$show['respondenCount'] ?> responden)
  </div>
  <?php endif; ?>

  <?php if (!empty($show['warnings'])): ?>
  <div class="px-5 py-4 rounded-xl border bg-amber-500/10 border-amber-500/30 text-amber-400 font-mono-app text-xs space-y-1">
    <p class="font-bold uppercase tracking-wider">Peringatan (<?= count($show['warnings']) ?>):</p>
    <?php foreach (array_slice($show['warnings'], 0, 10) as $w): ?>
    <p>&bull; <?= e($w) ?></p>
    <?php endforeach; ?>
    <?php if (count($show['warnings']) > 10): ?><p>... dan <?= count($show['warnings']) - 10 ?> lainnya</p><?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Status Konsistensi -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">&lambda; Maks</p>
      <p class="text-3xl font-bold font-mono-app text-slate-100"><?= fmt($show['lambdaMax']) ?></p>
    </div>
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">CI</p>
      <p class="text-3xl font-bold font-mono-app text-slate-100"><?= fmt($show['ci']) ?></p>
    </div>
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">CR (RI=<?= fmt($show['ri'], 2) ?>)</p>
      <p class="text-3xl font-bold font-mono-app text-slate-100"><?= fmt($show['cr']) ?></p>
    </div>
    <div class="p-6 rounded-xl border <?= $show['isConsistent'] ? 'bg-emerald-500 border-emerald-400 text-slate-900' : 'bg-rose-500/15 border-rose-500/40 text-rose-400' ?>">
      <p class="text-xs uppercase tracking-widest font-bold mb-1 <?= $show['isConsistent'] ? 'text-emerald-900' : 'text-rose-300' ?>">Status</p>
      <p class="text-2xl font-black tracking-tight"><?= $show['isConsistent'] ? 'KONSISTEN' : 'TIDAK KONSISTEN' ?></p>
      <p class="text-[10px] font-mono-app mt-1 opacity-80">CR <?= $show['isConsistent'] ? '&le;' : '&gt;' ?> 0.10</p>
    </div>
  </div>

  <?php if (!$show['isConsistent']): ?>
  <div class="px-5 py-4 rounded-xl border bg-rose-500/10 border-rose-500/30 text-rose-300 font-mono-app text-xs">
    CR &gt; 0.10 &mdash; jawaban responden <strong>tidak konsisten</strong>. Bobot TIDAK diterapkan ke perhitungan SAW.
    Periksa kembali kuesioner atau kumpulkan data ulang.
  </div>
  <?php endif; ?>

  <!-- Matriks Perbandingan Berpasangan -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Matriks Perbandingan Berpasangan
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-300">
          <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
            <tr>
              <th class="py-3 px-5 font-bold tracking-wider">Kriteria</th>
              <?php foreach ($kodes as $kj): ?><th class="py-3 px-5 font-bold tracking-wider text-right"><?= e($kj) ?></th><?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <?php foreach ($kodes as $ki): ?>
            <tr class="hover:bg-slate-800/20">
              <td class="py-3 px-5 font-bold text-slate-200"><?= e($ki) ?></td>
              <?php foreach ($kodes as $kj): ?>
              <td class="py-3 px-5 text-right font-mono-app text-slate-400"><?= fmt($show['matrix'][$ki][$kj]) ?></td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            <tr class="bg-slate-800/40 border-t-2 border-slate-700">
              <td class="py-3 px-5 font-bold text-emerald-400 text-xs uppercase tracking-wider">Jumlah</td>
              <?php foreach ($kodes as $kj): ?>
              <td class="py-3 px-5 text-right font-mono-app text-emerald-400"><?= fmt($show['colSums'][$kj]) ?></td>
              <?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Matriks Normalisasi + Bobot -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Normalisasi &amp; Bobot Prioritas (Eigen Vector)
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-300">
          <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
            <tr>
              <th class="py-3 px-5 font-bold tracking-wider">Kriteria</th>
              <?php foreach ($kodes as $kj): ?><th class="py-3 px-5 font-bold tracking-wider text-right"><?= e($kj) ?></th><?php endforeach; ?>
              <th class="py-3 px-5 font-bold tracking-wider text-right text-emerald-400">Bobot (W)</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <?php foreach ($kodes as $ki): ?>
            <tr class="hover:bg-slate-800/20">
              <td class="py-3 px-5 font-bold text-slate-200"><?= e($ki) ?></td>
              <?php foreach ($kodes as $kj): ?>
              <td class="py-3 px-5 text-right font-mono-app text-slate-400"><?= fmt($show['normalized'][$ki][$kj]) ?></td>
              <?php endforeach; ?>
              <td class="py-3 px-5 text-right font-mono-app text-emerald-400 font-bold bg-emerald-500/5"><?= fmt($show['weights'][$ki]) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php if ($show['applied']): ?>
    <p class="mt-3 text-xs font-mono-app text-emerald-400 flex items-center gap-2">
      <i data-lucide="check-circle" class="w-4 h-4"></i>
      Bobot ini telah diterapkan pada tabel kriteria dan digunakan dalam perhitungan SAW.
    </p>
    <?php endif; ?>
  </div>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
