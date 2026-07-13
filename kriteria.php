<?php
session_start();
require_once __DIR__ . '/includes/functions.php';
requireLogin();

// ============ HANDLE ACTIONS ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $kode = trim($_POST['kode'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $bobot = (float)($_POST['bobot'] ?? 0);
        $tipe = in_array($_POST['tipe'] ?? '', ['benefit', 'cost']) ? $_POST['tipe'] : 'benefit';

        if ($kode === '' || $nama === '') {
            setFlash('error', 'Kode dan nama kriteria wajib diisi.');
        } elseif (addKriteria($kode, $nama, $bobot, $tipe)) {
            setFlash('success', "Kriteria \"$nama\" berhasil ditambahkan.");
        } else {
            setFlash('error', 'Gagal menambahkan kriteria. Kode mungkin sudah digunakan.');
        }
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $kode = trim($_POST['kode'] ?? '');
        $nama = trim($_POST['nama'] ?? '');
        $bobot = (float)($_POST['bobot'] ?? 0);
        $tipe = in_array($_POST['tipe'] ?? '', ['benefit', 'cost']) ? $_POST['tipe'] : 'benefit';

        if ($id > 0 && updateKriteria($id, $kode, $nama, $bobot, $tipe)) {
            setFlash('success', 'Kriteria berhasil diperbarui.');
        } else {
            setFlash('error', 'Gagal memperbarui kriteria.');
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && deleteKriteria($id)) {
            setFlash('success', 'Kriteria berhasil dihapus.');
        } else {
            setFlash('error', 'Gagal menghapus kriteria.');
        }
    }

    header('Location: kriteria.php');
    exit;
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

$pageTitle = 'Kriteria';
$activePage = 'kriteria';
require_once __DIR__ . '/includes/header.php';

$kriteria = getAllKriteria();
$totalBobot = array_sum(array_map(fn($k) => (float)$k['bobot'], $kriteria));
?>

<div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
  <div class="p-6 md:p-8 border-b border-slate-800 flex flex-col md:flex-row justify-between items-start md:items-center bg-slate-800/20 gap-4">
    <div>
      <h2 class="text-xl font-bold flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
        <div class="h-1 w-8 bg-emerald-500"></div>
        Data Kriteria
      </h2>
      <p class="text-xs text-slate-500 font-mono-app mt-2 tracking-wide uppercase">Kelola kriteria dan bobot untuk perhitungan SAW &middot; Total Bobot: <span class="text-emerald-400"><?= number_format($totalBobot, 2) ?></span></p>
    </div>
    <button onclick="document.getElementById('addForm').classList.toggle('hidden')"
            class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-5 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
      <i data-lucide="plus" class="w-4 h-4"></i>
      Tambah Kriteria
    </button>
  </div>

  <!-- Add Form -->
  <form id="addForm" method="POST" action="kriteria.php" class="hidden p-6 md:p-8 border-b border-slate-800 bg-emerald-500/5">
    <input type="hidden" name="action" value="add">
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
      <div>
        <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Kode</label>
        <input type="text" name="kode" required placeholder="C<?= count($kriteria) + 1 ?>"
               class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Nama Kriteria</label>
        <input type="text" name="nama" required placeholder="Nama kriteria"
               class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Bobot</label>
        <input type="number" name="bobot" step="0.01" min="0" max="1" required placeholder="0.10"
               class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Tipe</label>
        <select name="tipe"
                class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
          <option value="benefit">Benefit</option>
          <option value="cost">Cost</option>
        </select>
      </div>
      <div>
        <button type="submit"
                class="w-full flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-5 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
          <i data-lucide="save" class="w-4 h-4"></i>
          Simpan
        </button>
      </div>
    </div>
  </form>

  <div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-300">
      <thead class="bg-slate-800/50 text-slate-400 text-xs uppercase tracking-wider border-b border-slate-800">
        <tr>
          <th class="px-6 py-4 font-bold">Kode</th>
          <th class="px-6 py-4 font-bold">Nama Kriteria</th>
          <th class="px-6 py-4 font-bold">Bobot</th>
          <th class="px-6 py-4 font-bold">Tipe</th>
          <th class="px-6 py-4 font-bold text-right">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-800/50">
        <?php foreach ($kriteria as $k): ?>
        <?php if ($editId === (int)$k['id']): ?>
        <!-- Edit row -->
        <tr class="bg-emerald-500/5">
          <td class="px-6 py-4">
            <input type="text" name="kode" form="editKriteriaForm" value="<?= e($k['kode']) ?>" required
                   class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-1.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
          </td>
          <td class="px-6 py-4">
            <input type="text" name="nama" form="editKriteriaForm" value="<?= e($k['nama']) ?>" required
                   class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-1.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
          </td>
          <td class="px-6 py-4">
            <input type="number" name="bobot" form="editKriteriaForm" step="0.01" min="0" max="1" value="<?= e($k['bobot']) ?>" required
                   class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-1.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
          </td>
          <td class="px-6 py-4">
            <select name="tipe" form="editKriteriaForm"
                    class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-1.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
              <option value="benefit" <?= $k['tipe'] === 'benefit' ? 'selected' : '' ?>>Benefit</option>
              <option value="cost" <?= $k['tipe'] === 'cost' ? 'selected' : '' ?>>Cost</option>
            </select>
          </td>
          <td class="px-6 py-4 text-right">
            <div class="flex items-center justify-end gap-3">
              <button type="submit" form="editKriteriaForm" class="text-emerald-400 hover:text-emerald-300 transition-colors" title="Simpan">
                <i data-lucide="save" class="w-4 h-4"></i>
              </button>
              <a href="kriteria.php" class="text-slate-500 hover:text-slate-400 transition-colors" title="Batal">
                <i data-lucide="x" class="w-4 h-4"></i>
              </a>
            </div>
          </td>
        </tr>
        <?php else: ?>
        <tr class="hover:bg-slate-800/20 transition-colors">
          <td class="px-6 py-4 font-mono-app text-emerald-400"><?= e($k['kode']) ?></td>
          <td class="px-6 py-4 font-medium text-slate-200"><?= e($k['nama']) ?></td>
          <td class="px-6 py-4 font-mono-app"><?= rtrim(rtrim(number_format((float)$k['bobot'], 2), '0'), '.') ?></td>
          <td class="px-6 py-4">
            <span class="inline-flex items-center px-2 py-1 rounded border text-[10px] uppercase font-bold tracking-wider <?= $k['tipe'] === 'benefit' ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border-rose-500/20' ?>">
              <?= e($k['tipe']) ?>
            </span>
          </td>
          <td class="px-6 py-4 text-right">
            <div class="flex items-center justify-end gap-3">
              <a href="kriteria.php?edit=<?= (int)$k['id'] ?>" class="text-blue-400 hover:text-blue-300 transition-colors" title="Edit">
                <i data-lucide="edit-2" class="w-4 h-4"></i>
              </a>
              <form method="POST" action="kriteria.php" onsubmit="return confirm('Hapus kriteria <?= e($k['kode']) ?>? Semua nilai penilaian terkait juga akan dihapus.');" class="inline">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                <button type="submit" class="text-rose-400 hover:text-rose-300 transition-colors" title="Hapus">
                  <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endif; ?>
        <?php endforeach; ?>
        <?php if (empty($kriteria)): ?>
        <tr>
          <td colspan="5" class="px-6 py-12 text-center text-slate-500 font-mono-app text-sm uppercase tracking-wider">
            Belum ada data kriteria.
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($editId > 0): ?>
<form id="editKriteriaForm" method="POST" action="kriteria.php">
  <input type="hidden" name="action" value="edit">
  <input type="hidden" name="id" value="<?= $editId ?>">
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
