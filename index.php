<?php
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/includes/ahp.php';

$kriteria = getAllKriteria();
$alternatif = getAllAlternatif();
$saw = calculateSAW();
$results = $saw['results'];
$normalized = $saw['normalized'];
$topAlternative = $results[0] ?? null;
$ahp = getLatestAppliedAhpAnalysis() ?: getLatestAhpAnalysis();
$totalWeight = $saw['totalWeight'] > 0 ? $saw['totalWeight'] : 1;
?>

<?php if (empty($results)): ?>
<div class="bg-slate-800/30 rounded-2xl border border-slate-800 p-12 text-center">
  <i data-lucide="bar-chart-3" class="w-16 h-16 text-slate-600 mx-auto mb-6"></i>
  <h2 class="text-xl font-bold text-slate-200 mb-2 uppercase tracking-wider">Belum Ada Data</h2>
  <p class="text-slate-500 font-mono-app text-sm">
    Silakan tambahkan data kriteria, alternatif, dan nilai terlebih dahulu pada menu di sebelah kiri untuk melihat hasil perhitungan.
  </p>
</div>
<?php else: ?>

<div class="space-y-12">
  <!-- Header section -->
  <header class="flex flex-col md:flex-row justify-between items-start md:items-end border-b border-slate-800 pb-6">
    <div class="flex flex-col">
      <span class="text-emerald-400 font-mono-app text-sm tracking-[0.3em] uppercase mb-2">Hasil Analisis</span>
      <h1 class="text-5xl font-black tracking-tighter leading-none">
        DASH<span class="text-emerald-500">BOARD</span>
      </h1>
    </div>
    <div class="flex flex-col md:items-end gap-3 mt-4 md:mt-0">
      <div class="text-left md:text-right">
        <p class="text-xl font-light text-slate-400">Peringkat Layanan</p>
        <p class="text-xs font-mono-app text-emerald-400 mt-1">METODE: AHP + SAW</p>
      </div>
      <div class="flex gap-2">
        <a href="export.php?format=pdf"
           class="flex items-center gap-2 bg-rose-500/90 hover:bg-rose-400 text-white px-4 py-2 rounded font-bold uppercase tracking-wider text-[10px] transition-colors">
          <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Ekspor PDF
        </a>
        <a href="export.php?format=excel"
           class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-4 py-2 rounded font-bold uppercase tracking-wider text-[10px] transition-colors">
          <i data-lucide="table" class="w-3.5 h-3.5"></i> Ekspor Excel
        </a>
      </div>
    </div>
  </header>

  <!-- Uji Konsistensi AHP -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Bobot AHP &amp; Uji Konsistensi
    </h2>
    <?php if ($ahp): ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-6">
      <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
        <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">&lambda; Maks</p>
        <p class="text-3xl font-bold font-mono-app text-slate-100"><?= number_format((float)$ahp['lambda_max'], 4) ?></p>
      </div>
      <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
        <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Consistency Index (CI)</p>
        <p class="text-3xl font-bold font-mono-app text-slate-100"><?= number_format((float)$ahp['ci'], 4) ?></p>
      </div>
      <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
        <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Consistency Ratio (CR)</p>
        <p class="text-3xl font-bold font-mono-app text-slate-100"><?= number_format((float)$ahp['cr'], 4) ?></p>
      </div>
      <div class="p-6 rounded-xl border <?= $ahp['is_consistent'] ? 'bg-emerald-500 border-emerald-400 text-slate-900' : 'bg-rose-500/15 border-rose-500/40 text-rose-400' ?>">
        <p class="text-xs uppercase tracking-widest font-bold mb-1 <?= $ahp['is_consistent'] ? 'text-emerald-900' : 'text-rose-300' ?>">Status Konsistensi</p>
        <p class="text-2xl font-black tracking-tight"><?= $ahp['is_consistent'] ? 'KONSISTEN' : 'TIDAK KONSISTEN' ?></p>
        <p class="text-[10px] font-mono-app mt-1 opacity-80">CR <?= $ahp['is_consistent'] ? '&le;' : '&gt;' ?> 0.10</p>
      </div>
    </div>
    <?php else: ?>
    <div class="px-5 py-4 rounded-xl border bg-amber-500/10 border-amber-500/30 text-amber-400 font-mono-app text-xs mb-6">
      Belum ada analisis AHP. <a href="import_ahp.php" class="underline hover:text-amber-300">Import data pairwise comparison dari Google Form &rarr;</a>
      Bobot di bawah adalah bobot manual dari menu Kriteria.
    </div>
    <?php endif; ?>

    <!-- Bobot per kriteria -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-<?= min(5, max(1, count($kriteria))) ?> gap-4">
      <?php foreach ($kriteria as $k): ?>
      <div class="bg-slate-800/30 border border-slate-800 rounded-xl p-5">
        <div class="flex items-center justify-between mb-2">
          <span class="font-mono-app text-xs text-emerald-400 font-bold"><?= e($k['kode']) ?></span>
          <span class="text-[9px] uppercase font-bold px-2 py-0.5 rounded <?= $k['tipe'] === 'benefit' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400' ?>"><?= e($k['tipe']) ?></span>
        </div>
        <p class="text-xs text-slate-400 mb-3 truncate" title="<?= e($k['nama']) ?>"><?= e($k['nama']) ?></p>
        <p class="text-2xl font-bold font-mono-app text-slate-100"><?= number_format((float)$k['bobot'] / $totalWeight, 4) ?></p>
        <div class="mt-2 h-1.5 bg-slate-800 rounded-full overflow-hidden">
          <div class="h-full bg-emerald-500" style="width: <?= min(100, ((float)$k['bobot'] / $totalWeight) * 100) ?>%"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Top Cards Grid -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Total Kriteria</p>
      <p class="text-4xl font-bold text-slate-100"><?= count($kriteria) ?></p>
    </div>
    <div class="bg-slate-800/50 p-6 rounded-xl border-l-4 border-emerald-500">
      <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Total Alternatif</p>
      <p class="text-4xl font-bold text-slate-100"><?= count($alternatif) ?></p>
    </div>
    <?php if ($topAlternative): ?>
    <div class="bg-emerald-500 p-6 rounded-xl text-slate-900 border border-emerald-400">
      <p class="text-xs uppercase tracking-widest text-emerald-900 font-bold mb-1">Alternatif Terbaik</p>
      <p class="text-3xl font-black truncate tracking-tight" title="<?= e($topAlternative['nama']) ?>">
        <?= e($topAlternative['nama']) ?>
      </p>
      <p class="text-sm font-mono-app mt-1 opacity-80 font-bold border-t border-emerald-600/30 pt-1">
        SKOR: <?= number_format($topAlternative['score'], 4) ?>
      </p>
    </div>
    <?php endif; ?>
  </div>

  <!-- Final Ranking -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Ranking Alternatif Teratas
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <table class="w-full text-left">
        <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50">
          <tr>
            <th class="py-4 px-6 font-bold tracking-wider">Peringkat</th>
            <th class="py-4 px-6 font-bold tracking-wider">Unit Pelayanan</th>
            <th class="py-4 px-6 font-bold tracking-wider text-right">Skor Akhir (V)</th>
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
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Normalization Matrix -->
  <div>
    <h2 class="text-xl font-bold mb-6 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Matriks Ternormalisasi (R)
    </h2>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-300">
          <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50 whitespace-nowrap">
            <tr>
              <th class="py-4 px-6 font-bold tracking-wider">Alternatif</th>
              <?php foreach ($kriteria as $k): ?>
              <th class="py-4 px-6 font-bold tracking-wider text-right"><?= e($k['kode']) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <?php foreach ($alternatif as $a): ?>
            <tr class="hover:bg-slate-800/20 transition-colors">
              <td class="py-4 px-6 font-medium text-slate-200"><?= e($a['kode']) ?> - <?= e($a['nama']) ?></td>
              <?php foreach ($kriteria as $k): ?>
              <td class="py-4 px-6 text-right font-mono-app text-slate-400">
                <?= number_format($normalized[$a['id']][$k['id']] ?? 0, 4) ?>
              </td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
