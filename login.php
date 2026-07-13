<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            header('Location: index.php');
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - SPK Kepuasan Perpustakaan</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <style>
    body { font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; }
    .font-mono-app { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
  </style>
</head>
<body class="min-h-screen bg-[#0F172A] text-slate-100 flex items-center justify-center p-6">
  <div class="w-full max-w-md">
    <div class="text-center mb-10">
      <span class="text-emerald-400 font-mono-app text-[10px] tracking-[0.3em] uppercase mb-2 block">Library System</span>
      <h1 class="text-5xl font-black tracking-tighter leading-none">
        SPK<span class="text-emerald-500">SAW</span>
      </h1>
      <p class="text-slate-500 font-mono-app text-xs uppercase tracking-widest mt-4">Sistem Pendukung Keputusan<br>Kepuasan Pelayanan Perpustakaan</p>
    </div>

    <div class="bg-slate-800/30 rounded-2xl border border-slate-800 p-8">
      <h2 class="text-lg font-bold flex items-center gap-2 italic uppercase tracking-wider text-slate-100 mb-6">
        <div class="h-1 w-8 bg-emerald-500"></div>
        Masuk
      </h2>

      <?php if ($error): ?>
      <div class="mb-5 px-4 py-3 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-400 font-mono-app text-xs">
        <?= e($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="login.php" class="space-y-5">
        <div>
          <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Username</label>
          <input type="text" name="username" required autofocus
                 value="<?= e($_POST['username'] ?? '') ?>"
                 class="w-full bg-slate-900 border border-slate-700 rounded px-4 py-3 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200"
                 placeholder="admin">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Password</label>
          <input type="password" name="password" required
                 class="w-full bg-slate-900 border border-slate-700 rounded px-4 py-3 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200"
                 placeholder="••••••••">
        </div>
        <button type="submit"
                class="w-full flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-5 py-3.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
          <i data-lucide="log-in" class="w-4 h-4"></i>
          Login
        </button>
      </form>

      <p class="text-center text-slate-600 font-mono-app text-[10px] uppercase tracking-widest mt-6">
        Default: admin / admin123
      </p>
    </div>
  </div>
  <script>lucide.createIcons();</script>
</body>
</html>
