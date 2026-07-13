<?php
session_start();
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ahp.php';
requireLogin();

$kriteria = getAllKriteria();
$alternatif = getAllAlternatif();
$importOk = null;
$importError = null;
$importInfo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_saw'])) {
    try {
        $file = $_FILES['file_saw'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Gagal mengunggah file (kode error: ' . $file['error'] . ').');
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Ukuran file maksimal 5 MB.');
        }
        if (empty($kriteria) || empty($alternatif)) {
            throw new Exception('Data kriteria dan alternatif harus ada terlebih dahulu.');
        }

        // 1. Baca file
        $parsed = parseUploadedFile($file['tmp_name'], $file['name']);

        // 2. Proses: rata-rata nilai responden per alternatif/kriteria
        $result = processSawImport($parsed['headers'], $parsed['rows'], $kriteria, $alternatif);

        // 3. Simpan ke tabel penilaian (matriks keputusan)
        foreach ($result['averages'] as $altId => $perKrit) {
            savePenilaian((int)$altId, $perKrit);
        }
        saveSawImportLog($file['name'], $result['respondenCount'], $result['averages']);

        $importOk = true;
        $importInfo = $result;
        $importInfo['filename'] = $file['name'];
    } catch (Exception $ex) {
        $importError = $ex->getMessage();
    }
}

// Hitung SAW terkini (bobot dari AHP jika sudah diterapkan)
$saw = calculateSAW();
$penilaian = getAllPenilaian();
$latestAhp = getLatestAppliedAhpAnalysis();
$latestLog = getLatestSawImportLog();

$pageTitle = 'Import SAW';
$activePage = 'import_saw';
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-10">
  <header class="flex flex-col md:flex-row justify-between items-start md:items-end border-b border-slate-800 pb-6">
    <div class="flex flex-col">
      <span class="text-emerald-400 font-mono-app text-sm tracking-[0.3em] uppercase mb-2">Google Form &rarr; SAW</span>
      <h1 class="text-5xl font-black tracking-tighter leading-none">
        IMPORT <span class="text-emerald-500">SAW</span>
      </h1>
    </div>
    <div class="text-left md:text-right mt-4 md:mt-0">
      <p class="text-xl font-light text-slate-400">Penilaian Responden</p>
      <p class="text-xs font-mono-app text-emerald-400 mt-1">CSV / XLSX HASIL GOOGLE FORM</p>
    </div>
  </header>

  <?php if ($importError): ?>
  <div class="px-5 py-4 rounded-xl border bg-rose-500/10 border-rose-500/30 text-rose-400 font-mono-app text-sm">
    <strong>Gagal import:</strong> <?= e($importError) ?>
  </div>
  <?php endif; ?>

  <?php if ($importOk): ?>
  <div class="px-5 py-4 rounded-xl border bg-emerald-500/10 border-emerald-500/30 text-emerald-400 font-mono-app text-sm">
    File <strong><?= e($importInfo['filename']) ?></strong> berhasil diproses &mdash;
    <?= (int)$importInfo['respondenCount'] ?> responden, <?= (int)$importInfo['colCount'] ?> kolom penilaian.
    Nilai rata-rata telah disimpan ke matriks keputusan dan hasil SAW diperbarui.
  </div>
  <?php if (!empty($importInfo['warnings'])): ?>
  <div class="px-5 py-4 rounded-xl border bg-amber-500/10 border-amber-500/30 text-amber-400 font-mono-app text-xs space-y-1">
    <p class="font-bold uppercase tracking-wider">Peringatan (<?= count($importInfo['warnings']) ?>):</p>
    <?php foreach (array_slice($importInfo['warnings'], 0, 10) as $w): ?>
    <p>&bull; <?= e($w) ?></p>
    <?php endforeach; ?>
    <?php if (count($importInfo['warnings']) > 10): ?><p>... dan <?= count($importInfo['warnings']) - 10 ?> lainnya</p><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>

  <!-- Info bobot AHP -->
  <?php if ($latestAhp): ?>
  <div class="px-5 py-3 rounded-xl border bg-slate-800/40 border-slate-700 text-slate-400 font-mono-app text-xs flex items-center gap-2">
    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i>
    Perhitungan menggunakan <strong class="text-emerald-400">bobot AHP</strong>
    (CR = <?= number_format($latestAhp['cr'], 4) ?>, konsisten) dari file <strong class="text-slate-300"><?= e($latestAhp['filename']) ?></strong>.
  </div>
  <?php else: ?>
  <div class="px-5 py-3 rounded-xl border bg-amber-500/10 border-amber-500/30 text-amber-400 font-mono-app text-xs flex items-center gap-2">
    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
    Belum ada bobot AHP yang diterapkan. Perhitungan memakai bobot manual dari menu Kriteria.
    <a href="import_ahp.php" class="underline hover:text-amber-300">Import data AHP terlebih dahulu &rarr;</a>
  </div>
  <?php endif; ?>

  <!-- Form Upload -->
  <div class="bg-slate-800/30 rounded-2xl border border-slate-800 p-8">
    <h2 class="text-sm font-bold uppercase tracking-widest text-slate-300 mb-4 flex items-center gap-2">
      <i data-lucide="upload" class="w-4 h-4 text-emerald-400"></i>
      Unggah File Penilaian Responden
    </h2>
    <form method="post" enctype="multipart/form-data" class="flex flex-col md:flex-row items-start md:items-center gap-4">
      <input type="file" name="file_saw" accept=".csv,.xlsx" required
             class="block text-sm text-slate-400 file:mr-4 file:py-2.5 file:px-5 file:rounded file:border-0 file:bg-emerald-500 file:text-slate-900 file:font-bold file:uppercase file:text-xs file:tracking-wider file:cursor-pointer hover:file:bg-emerald-400">
      <button type="submit"
              class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-6 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
        <i data-lucide="calculator" class="w-4 h-4"></i>
        Proses SAW
      </button>
      <a href="sample_saw.csv" download class="text-xs font-mono-app text-emerald-400 hover:underline flex items-center gap-1">
        <i data-lucide="download" class="w-3 h-3"></i> Unduh contoh format CSV
      </a>
    </form>
    <div class="mt-6 text-xs font-mono-app text-slate-500 space-y-1 border-t border-slate-800 pt-4">
      <p class="text-slate-400 font-bold uppercase tracking-wider mb-2">Format File:</p>
      <p>&bull; Baris pertama = header. Setiap kolom penilaian harus memuat <span class="text-emerald-400">kode alternatif dan kode kriteria</span>, contoh: <span class="text-slate-300">"Layanan Sirkulasi (A1) - Daya Tanggap (C1)"</span></p>
      <p>&bull; Jawaban berupa angka skala, mis. <span class="text-slate-300">"4"</span> atau <span class="text-slate-300">"Puas (4)"</span></p>
      <p>&bull; Nilai semua responden otomatis <span class="text-emerald-400">dirata-rata</span> menjadi matriks keputusan</p>
      <p>&bull; Alternatif: <?php foreach ($alternatif as $a): ?><span class="text-slate-300"><?= e($a['kode']) ?></span> <?php endforeach; ?>
         &nbsp;|&nbsp; Kriteria: <?php foreach ($kriteria as $k): ?><span class="text-slate-300"><?= e($k['kode']) ?></span> <?php endforeach; ?></p>
    </div>
  </div>

  <?php if (!empty($saw['results'])): ?>

  <?php if ($latestLog): ?>
  <div class="px-5 py-3 rounded-xl border bg-slate-800/40 border-slate-700 text-slate-400 font-mono-app text-xs">
    Import terakhir: <strong class="text-slate-300"><?= e($latestLog['filename']) ?></strong>
    (<?= (int)$latestLog['jumlah_responden'] ?> responden, <?= e($latestLog['created_at']) ?>)
  </div>
  <?php endif; ?>

  <!-- Matriks Keputusan -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Matriks Keputusan (Rata-rata Responden)
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-300">
          <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
            <tr>
              <th class="py-3 px-5 font-bold tracking-wider">Alternatif</th>
              <?php foreach ($kriteria as $k): ?>
              <th class="py-3 px-5 font-bold tracking-wider text-right"><?= e($k['kode']) ?> <span class="text-[9px] text-slate-600">(<?= e($k['tipe']) ?>)</span></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <?php foreach ($alternatif as $a): ?>
            <tr class="hover:bg-slate-800/20">
              <td class="py-3 px-5 font-medium text-slate-200"><?= e($a['kode']) ?> - <?= e($a['nama']) ?></td>
              <?php foreach ($kriteria as $k): ?>
              <td class="py-3 px-5 text-right font-mono-app text-slate-400"><?= number_format($penilaian[$a['id']][$k['id']] ?? 0, 2) ?></td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Normalisasi -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Matriks Ternormalisasi (R)
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-300">
          <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
            <tr>
              <th class="py-3 px-5 font-bold tracking-wider">Alternatif</th>
              <?php foreach ($kriteria as $k): ?>
              <th class="py-3 px-5 font-bold tracking-wider text-right"><?= e($k['kode']) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <?php foreach ($alternatif as $a): ?>
            <tr class="hover:bg-slate-800/20">
              <td class="py-3 px-5 font-medium text-slate-200"><?= e($a['kode']) ?> - <?= e($a['nama']) ?></td>
              <?php foreach ($kriteria as $k): ?>
              <td class="py-3 px-5 text-right font-mono-app text-slate-400"><?= number_format($saw['normalized'][$a['id']][$k['id']] ?? 0, 4) ?></td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            <tr class="bg-slate-800/40 border-t-2 border-slate-700">
              <td class="py-3 px-5 font-bold text-emerald-400 text-xs uppercase tracking-wider">Bobot (W)</td>
              <?php $tw = $saw['totalWeight'] > 0 ? $saw['totalWeight'] : 1; ?>
              <?php foreach ($kriteria as $k): ?>
              <td class="py-3 px-5 text-right font-mono-app text-emerald-400"><?= number_format((float)$k['bobot'] / $tw, 4) ?></td>
              <?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Hasil Akhir -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Nilai Preferensi &amp; Peringkat
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <table class="w-full text-left">
        <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
          <tr>
            <th class="py-4 px-6 font-bold tracking-wider">Peringkat</th>
            <th class="py-4 px-6 font-bold tracking-wider">Alternatif</th>
            <th class="py-4 px-6 font-bold tracking-wider text-right">Nilai Preferensi (V)</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/50">
          <?php foreach ($saw['results'] as $r): ?>
          <tr class="<?= $r['rank'] === 1 ? 'bg-emerald-500/5' : 'hover:bg-slate-800/40 transition-colors' ?>">
            <td class="py-4 px-6 font-black text-2xl <?= $r['rank'] === 1 ? 'text-emerald-400' : 'text-slate-500 opacity-80' ?>">
              <?= str_pad($r['rank'], 2, '0', STR_PAD_LEFT) ?>
            </td>
            <td class="py-4 px-6">
              <p class="font-bold text-slate-200"><?= e($r['nama']) ?></p>
              <p class="text-xs font-mono-app text-slate-500"><?= e($r['kode']) ?></p>
            </td>
            <td class="py-4 px-6 font-mono-app text-xl text-right text-emerald-400"><?= number_format($r['score'], 4) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
