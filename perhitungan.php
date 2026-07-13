<?php
$pageTitle = 'Perhitungan SAW';
$activePage = 'perhitungan';
require_once __DIR__ . '/includes/header.php';

$kriteria = getAllKriteria();
$alternatif = getAllAlternatif();
$penilaian = getAllPenilaian();
$saw = calculateSAW();
$results = $saw['results'];
$normalized = $saw['normalized'];
$minmax = $saw['minmax'];
$totalWeight = $saw['totalWeight'];
?>

<?php if (empty($results)): ?>
<div class="bg-slate-800/30 rounded-2xl border border-slate-800 p-12 text-center">
  <i data-lucide="bar-chart-3" class="w-16 h-16 text-slate-600 mx-auto mb-6"></i>
  <h2 class="text-xl font-bold text-slate-200 mb-2 uppercase tracking-wider">Belum Ada Data</h2>
  <p class="text-slate-500 font-mono-app text-sm">
    Silakan lengkapi data kriteria, alternatif, dan nilai penilaian terlebih dahulu.
  </p>
</div>
<?php else: ?>

<div class="space-y-12">
  <header class="flex flex-col md:flex-row justify-between items-start md:items-end border-b border-slate-800 pb-6">
    <div class="flex flex-col">
      <span class="text-emerald-400 font-mono-app text-sm tracking-[0.3em] uppercase mb-2">Langkah Demi Langkah</span>
      <h1 class="text-5xl font-black tracking-tighter leading-none">
        PERHI<span class="text-emerald-500">TUNGAN</span>
      </h1>
    </div>
    <div class="text-left md:text-right mt-4 md:mt-0">
      <p class="text-xl font-light text-slate-400">Simple Additive Weighting</p>
      <p class="text-xs font-mono-app text-emerald-400 mt-1">4 TAHAP PERHITUNGAN</p>
    </div>
  </header>

  <!-- STEP 1: Decision Matrix -->
  <div>
    <h2 class="text-xl font-bold mb-2 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Tahap 1 &mdash; Matriks Keputusan (X)
    </h2>
    <p class="text-xs text-slate-500 font-mono-app mb-6 uppercase tracking-wide">Nilai asli setiap alternatif terhadap setiap kriteria.</p>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-300">
          <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50 whitespace-nowrap">
            <tr>
              <th class="py-4 px-6 font-bold tracking-wider">Alternatif</th>
              <?php foreach ($kriteria as $k): ?>
              <th class="py-4 px-6 font-bold tracking-wider text-right">
                <?= e($k['kode']) ?>
                <span class="block text-[9px] font-normal normal-case text-slate-600"><?= e($k['tipe']) ?> &middot; w=<?= e($k['bobot']) ?></span>
              </th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <?php foreach ($alternatif as $a): ?>
            <tr class="hover:bg-slate-800/20 transition-colors">
              <td class="py-4 px-6 font-medium text-slate-200"><?= e($a['kode']) ?> - <?= e($a['nama']) ?></td>
              <?php foreach ($kriteria as $k): ?>
              <td class="py-4 px-6 text-right font-mono-app text-slate-400">
                <?= rtrim(rtrim(number_format($penilaian[$a['id']][$k['id']] ?? 0, 2), '0'), '.') ?>
              </td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            <tr class="bg-slate-800/40 font-mono-app text-xs">
              <td class="py-3 px-6 text-emerald-400 uppercase tracking-wider font-bold">Max / Min</td>
              <?php foreach ($kriteria as $k): ?>
              <td class="py-3 px-6 text-right text-emerald-400">
                <?php if (isset($minmax[$k['id']])): ?>
                  <?= $k['tipe'] === 'benefit' ? 'max=' . rtrim(rtrim(number_format($minmax[$k['id']]['max'], 2), '0'), '.') : 'min=' . rtrim(rtrim(number_format($minmax[$k['id']]['min'], 2), '0'), '.') ?>
                <?php else: ?>-<?php endif; ?>
              </td>
              <?php endforeach; ?>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- STEP 2: Normalization -->
  <div>
    <h2 class="text-xl font-bold mb-2 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Tahap 2 &mdash; Normalisasi Matriks (R)
    </h2>
    <p class="text-xs text-slate-500 font-mono-app mb-6 uppercase tracking-wide">
      Benefit: r = x / max(x) &nbsp;&middot;&nbsp; Cost: r = min(x) / x
    </p>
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

  <!-- STEP 3: Weighted -->
  <div>
    <h2 class="text-xl font-bold mb-2 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Tahap 3 &mdash; Nilai Preferensi (V = &Sigma; w &times; r)
    </h2>
    <p class="text-xs text-slate-500 font-mono-app mb-6 uppercase tracking-wide">
      Bobot dinormalisasi (total bobot = <?= number_format($totalWeight, 2) ?>) lalu dikalikan matriks R.
    </p>
    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-300">
          <thead class="text-xs uppercase text-slate-500 border-b border-slate-800 bg-slate-800/50 whitespace-nowrap">
            <tr>
              <th class="py-4 px-6 font-bold tracking-wider">Alternatif</th>
              <?php foreach ($kriteria as $k): ?>
              <th class="py-4 px-6 font-bold tracking-wider text-right">
                <?= e($k['kode']) ?> &times; w
              </th>
              <?php endforeach; ?>
              <th class="py-4 px-6 font-bold tracking-wider text-right text-emerald-400">Total (V)</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/50">
            <?php foreach ($alternatif as $a): ?>
            <tr class="hover:bg-slate-800/20 transition-colors">
              <td class="py-4 px-6 font-medium text-slate-200"><?= e($a['kode']) ?> - <?= e($a['nama']) ?></td>
              <?php
              $total = 0;
              foreach ($kriteria as $k):
                $w = $totalWeight > 0 ? (float)$k['bobot'] / $totalWeight : 0;
                $val = ($normalized[$a['id']][$k['id']] ?? 0) * $w;
                $total += $val;
              ?>
              <td class="py-4 px-6 text-right font-mono-app text-slate-400"><?= number_format($val, 4) ?></td>
              <?php endforeach; ?>
              <td class="py-4 px-6 text-right font-mono-app text-emerald-400 font-bold"><?= number_format($total, 4) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- STEP 4: Ranking -->
  <div>
    <h2 class="text-xl font-bold mb-2 flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
      <div class="h-1 w-8 bg-emerald-500"></div>
      Tahap 4 &mdash; Peringkat Akhir
    </h2>
    <p class="text-xs text-slate-500 font-mono-app mb-6 uppercase tracking-wide">Alternatif diurutkan dari nilai preferensi tertinggi.</p>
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
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
