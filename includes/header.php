<?php
require_once __DIR__ . '/functions.php';
requireLogin();
$user = currentUser();
$activePage = $activePage ?? '';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'SPK SAW') ?> - SPK Kepuasan Perpustakaan</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <style>
    body { font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; }
    .font-mono-app { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
  </style>
</head>
<body class="min-h-screen bg-[#0F172A] text-slate-100">
<div class="min-h-screen flex flex-col md:flex-row">

  <!-- Sidebar -->
  <aside class="w-full md:w-64 bg-[#0F172A] border-r border-slate-800 flex-shrink-0 flex flex-col md:min-h-screen">
    <div class="p-8 border-b border-slate-800">
      <span class="text-emerald-400 font-mono-app text-[10px] tracking-[0.3em] uppercase mb-2 block">Library System</span>
      <h1 class="text-3xl font-black tracking-tighter leading-none">
        SPK<span class="text-emerald-500">SAW</span>
      </h1>
    </div>
    <nav class="flex-1 p-4 space-y-2">
      <a href="index.php"
         class="w-full flex items-center gap-3 px-4 py-4 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors <?= $activePage === 'dashboard' ? 'bg-emerald-500/10 text-emerald-400 border-l-4 border-emerald-500' : 'text-slate-500 hover:bg-slate-800/50 hover:text-slate-300 border-l-4 border-transparent' ?>">
        <i data-lucide="calculator" class="w-5 h-5"></i>
        Dashboard
      </a>
      <a href="kriteria.php"
         class="w-full flex items-center gap-3 px-4 py-4 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors <?= $activePage === 'kriteria' ? 'bg-emerald-500/10 text-emerald-400 border-l-4 border-emerald-500' : 'text-slate-500 hover:bg-slate-800/50 hover:text-slate-300 border-l-4 border-transparent' ?>">
        <i data-lucide="settings" class="w-5 h-5"></i>
        Kriteria
      </a>
      <a href="alternatif.php"
         class="w-full flex items-center gap-3 px-4 py-4 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors <?= $activePage === 'alternatif' ? 'bg-emerald-500/10 text-emerald-400 border-l-4 border-emerald-500' : 'text-slate-500 hover:bg-slate-800/50 hover:text-slate-300 border-l-4 border-transparent' ?>">
        <i data-lucide="layers" class="w-5 h-5"></i>
        Alternatif
      </a>
      <a href="import_ahp.php"
         class="w-full flex items-center gap-3 px-4 py-4 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors <?= $activePage === 'import_ahp' ? 'bg-emerald-500/10 text-emerald-400 border-l-4 border-emerald-500' : 'text-slate-500 hover:bg-slate-800/50 hover:text-slate-300 border-l-4 border-transparent' ?>">
        <i data-lucide="git-compare" class="w-5 h-5"></i>
        Import AHP
      </a>
      <a href="import_saw.php"
         class="w-full flex items-center gap-3 px-4 py-4 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors <?= $activePage === 'import_saw' ? 'bg-emerald-500/10 text-emerald-400 border-l-4 border-emerald-500' : 'text-slate-500 hover:bg-slate-800/50 hover:text-slate-300 border-l-4 border-transparent' ?>">
        <i data-lucide="file-up" class="w-5 h-5"></i>
        Import SAW
      </a>
      <a href="perhitungan.php"
         class="w-full flex items-center gap-3 px-4 py-4 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors <?= $activePage === 'perhitungan' ? 'bg-emerald-500/10 text-emerald-400 border-l-4 border-emerald-500' : 'text-slate-500 hover:bg-slate-800/50 hover:text-slate-300 border-l-4 border-transparent' ?>">
        <i data-lucide="bar-chart-3" class="w-5 h-5"></i>
        Perhitungan
      </a>
      <a href="laporan.php"
         class="w-full flex items-center gap-3 px-4 py-4 rounded-lg text-xs font-bold uppercase tracking-widest transition-colors <?= $activePage === 'laporan' ? 'bg-emerald-500/10 text-emerald-400 border-l-4 border-emerald-500' : 'text-slate-500 hover:bg-slate-800/50 hover:text-slate-300 border-l-4 border-transparent' ?>">
        <i data-lucide="file-text" class="w-5 h-5"></i>
        Laporan
      </a>
    </nav>
    <div class="p-4 border-t border-slate-800">
      <div class="flex items-center justify-between px-4 py-3">
        <div>
          <p class="text-xs font-bold text-slate-300"><?= e($user['nama_lengkap']) ?></p>
          <p class="text-[10px] font-mono-app text-slate-500 uppercase">@<?= e($user['username']) ?></p>
        </div>
        <a href="logout.php" title="Keluar" class="text-slate-500 hover:text-rose-400 transition-colors">
          <i data-lucide="log-out" class="w-5 h-5"></i>
        </a>
      </div>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="flex-1 overflow-auto bg-[#0F172A] p-6 md:p-10">
    <div class="max-w-6xl mx-auto">
      <?php if ($flash): ?>
      <div class="mb-6 px-5 py-4 rounded-xl border font-mono-app text-sm <?= $flash['type'] === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-rose-500/10 border-rose-500/30 text-rose-400' ?>">
        <?= e($flash['message']) ?>
      </div>
      <?php endif; ?>
