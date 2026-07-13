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

        if ($kode === '' || $nama === '') {
            setFlash('error', 'Kode dan nama alternatif wajib diisi.');
        } else {
            $newId = addAlternatif($kode, $nama);
            if ($newId > 0) {
                // Simpan nilai penilaian jika dikirim
                if (!empty($_POST['nilai']) && is_array($_POST['nilai'])) {
                    savePenilaian($newId, $_POST['nilai']);
                }
                setFlash('success', "Alternatif \"$nama\" berhasil ditambahkan.");
            } else {
                setFlash('error', 'Gagal menambahkan alternatif. Kode mungkin sudah digunakan.');
            }
        }
    }

    if ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $kode = trim($_POST['kode'] ?? '');
        $nama = trim($_POST['nama'] ?? '');

        if ($id > 0 && updateAlternatif($id, $kode, $nama)) {
            if (!empty($_POST['nilai']) && is_array($_POST['nilai'])) {
                savePenilaian($id, $_POST['nilai']);
            }
            setFlash('success', 'Alternatif dan nilai penilaian berhasil diperbarui.');
        } else {
            setFlash('error', 'Gagal memperbarui alternatif.');
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && deleteAlternatif($id)) {
            setFlash('success', 'Alternatif berhasil dihapus.');
        } else {
            setFlash('error', 'Gagal menghapus alternatif.');
        }
    }

    header('Location: alternatif.php');
    exit;
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

$pageTitle = 'Alternatif';
$activePage = 'alternatif';
require_once __DIR__ . '/includes/header.php';

$kriteria = getAllKriteria();
$alternatif = getAllAlternatif();
$penilaian = getAllPenilaian();
?>

<div class="bg-slate-800/30 rounded-2xl border border-slate-800 overflow-hidden">
  <div class="p-6 md:p-8 border-b border-slate-800 flex flex-col md:flex-row justify-between items-start md:items-center bg-slate-800/20 gap-4">
    <div>
      <h2 class="text-xl font-bold flex items-center gap-2 italic uppercase tracking-wider text-slate-100">
        <div class="h-1 w-8 bg-emerald-500"></div>
        Data Alternatif &amp; Penilaian
      </h2>
      <p class="text-xs text-slate-500 font-mono-app mt-2 tracking-wide uppercase">Kelola alternatif layanan dan masukkan nilai untuk setiap kriteria.</p>
    </div>
    <button onclick="document.getElementById('addForm').classList.toggle('hidden')"
            class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-5 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
      <i data-lucide="plus" class="w-4 h-4"></i>
      Tambah Alternatif
    </button>
  </div>

  <!-- Add Form -->
  <form id="addForm" method="POST" action="alternatif.php" class="hidden p-6 md:p-8 border-b border-slate-800 bg-emerald-500/5">
    <input type="hidden" name="action" value="add">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
      <div>
        <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Kode</label>
        <input type="text" name="kode" required placeholder="A<?= count($alternatif) + 1 ?>"
               class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
      </div>
      <div>
        <label class="block text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Nama Alternatif</label>
        <input type="text" name="nama" required placeholder="Nama unit pelayanan"
               class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
      </div>
    </div>
    <?php if (!empty($kriteria)): ?>
    <p class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-3">Nilai per Kriteria</p>
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-4">
      <?php foreach ($kriteria as $k): ?>
      <div>
        <label class="block text-[10px] font-mono-app uppercase tracking-wider text-emerald-400 mb-1" title="<?= e($k['nama']) ?>"><?= e($k['kode']) ?></label>
        <input type="number" step="0.01" name="nilai[<?= (int)$k['id'] ?>]" value="0" required
               class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <button type="submit"
            class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-400 text-slate-900 px-5 py-2.5 rounded font-bold uppercase tracking-wider text-xs transition-colors">
      <i data-lucide="save" class="w-4 h-4"></i>
      Simpan
    </button>
  </form>

  <div class="overflow-x-auto">
    <table class="w-full text-left text-sm text-slate-300">
      <thead class="bg-slate-800/50 text-slate-400 text-xs uppercase tracking-wider border-b border-slate-800 whitespace-nowrap">
        <tr>
          <th class="px-6 py-4 font-bold min-w-[100px]">Kode</th>
          <th class="px-6 py-4 font-bold min-w-[200px]">Nama Alternatif</th>
          <?php foreach ($kriteria as $k): ?>
          <th class="px-6 py-4 font-bold min-w-[120px]" title="<?= e($k['nama']) ?>"><?= e($k['kode']) ?></th>
          <?php endforeach; ?>
          <th class="px-6 py-4 font-bold text-right min-w-[100px]">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-800/50">
        <?php foreach ($alternatif as $a): ?>
        <?php if ($editId === (int)$a['id']): ?>
        <!-- Edit row -->
        <tr class="bg-emerald-500/5">
          <td class="px-6 py-4">
            <input type="text" name="kode" form="editAltForm" value="<?= e($a['kode']) ?>" required
                   class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-1.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
          </td>
          <td class="px-6 py-4">
            <input type="text" name="nama" form="editAltForm" value="<?= e($a['nama']) ?>" required
                   class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-1.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
          </td>
          <?php foreach ($kriteria as $k): ?>
          <td class="px-6 py-4">
            <input type="number" step="0.01" name="nilai[<?= (int)$k['id'] ?>]" form="editAltForm"
                   value="<?= e((string)($penilaian[$a['id']][$k['id']] ?? 0)) ?>"
                   class="w-full bg-slate-900 border border-slate-700 rounded px-3 py-1.5 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none text-slate-200">
          </td>
          <?php endforeach; ?>
          <td class="px-6 py-4 text-right">
            <div class="flex items-center justify-end gap-3">
              <button type="submit" form="editAltForm" class="text-emerald-400 hover:text-emerald-300 transition-colors" title="Simpan">
                <i data-lucide="save" class="w-4 h-4"></i>
              </button>
              <a href="alternatif.php" class="text-slate-500 hover:text-slate-400 transition-colors" title="Batal">
                <i data-lucide="x" class="w-4 h-4"></i>
              </a>
            </div>
          </td>
        </tr>
        <?php else: ?>
        <tr class="hover:bg-slate-800/20 transition-colors">
          <td class="px-6 py-4 font-mono-app text-emerald-400"><?= e($a['kode']) ?></td>
          <td class="px-6 py-4 font-medium text-slate-200"><?= e($a['nama']) ?></td>
          <?php foreach ($kriteria as $k): ?>
          <td class="px-6 py-4 font-mono-app">
            <span class="text-slate-400"><?= rtrim(rtrim(number_format($penilaian[$a['id']][$k['id']] ?? 0, 2), '0'), '.') ?></span>
          </td>
          <?php endforeach; ?>
          <td class="px-6 py-4 text-right">
            <div class="flex items-center justify-end gap-3">
              <a href="alternatif.php?edit=<?= (int)$a['id'] ?>" class="text-blue-400 hover:text-blue-300 transition-colors" title="Edit">
                <i data-lucide="edit-2" class="w-4 h-4"></i>
              </a>
              <form method="POST" action="alternatif.php" onsubmit="return confirm('Hapus alternatif <?= e($a['kode']) ?>? Semua nilai penilaian terkait juga akan dihapus.');" class="inline">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                <button type="submit" class="text-rose-400 hover:text-rose-300 transition-colors" title="Hapus">
                  <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endif; ?>
        <?php endforeach; ?>
        <?php if (empty($alternatif)): ?>
        <tr>
          <td colspan="<?= count($kriteria) + 3 ?>" class="px-6 py-12 text-center text-slate-500 font-mono-app text-sm uppercase tracking-wider">
            Belum ada data alternatif.
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($editId > 0): ?>
<form id="editAltForm" method="POST" action="alternatif.php">
  <input type="hidden" name="action" value="edit">
  <input type="hidden" name="id" value="<?= $editId ?>">
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
