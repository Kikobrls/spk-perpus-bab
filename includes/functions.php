<?php
/**
 * Fungsi-fungsi utama aplikasi
 * SPK Kepuasan Pelayanan Perpustakaan - Metode SAW
 */

require_once __DIR__ . '/../config/database.php';

// ================= AUTH =================

function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function currentUser(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'nama_lengkap' => $_SESSION['nama_lengkap'] ?? '',
    ];
}

// ================= KRITERIA =================

function getAllKriteria(): array {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM kriteria ORDER BY kode ASC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getKriteriaById(int $id): ?array {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM kriteria WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function addKriteria(string $kode, string $nama, float $bobot, string $tipe): bool {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO kriteria (kode, nama, bobot, tipe) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssds', $kode, $nama, $bobot, $tipe);
    return $stmt->execute();
}

function updateKriteria(int $id, string $kode, string $nama, float $bobot, string $tipe): bool {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE kriteria SET kode = ?, nama = ?, bobot = ?, tipe = ? WHERE id = ?");
    $stmt->bind_param('ssdsi', $kode, $nama, $bobot, $tipe, $id);
    return $stmt->execute();
}

function deleteKriteria(int $id): bool {
    $conn = getConnection();
    $stmt = $conn->prepare("DELETE FROM kriteria WHERE id = ?");
    $stmt->bind_param('i', $id);
    return $stmt->execute();
}

// ================= ALTERNATIF =================

function getAllAlternatif(): array {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM alternatif ORDER BY kode ASC");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getAlternatifById(int $id): ?array {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM alternatif WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function addAlternatif(string $kode, string $nama): int {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO alternatif (kode, nama) VALUES (?, ?)");
    $stmt->bind_param('ss', $kode, $nama);
    $stmt->execute();
    return $conn->insert_id;
}

function updateAlternatif(int $id, string $kode, string $nama): bool {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE alternatif SET kode = ?, nama = ? WHERE id = ?");
    $stmt->bind_param('ssi', $kode, $nama, $id);
    return $stmt->execute();
}

function deleteAlternatif(int $id): bool {
    $conn = getConnection();
    $stmt = $conn->prepare("DELETE FROM alternatif WHERE id = ?");
    $stmt->bind_param('i', $id);
    return $stmt->execute();
}

// ================= PENILAIAN =================

/**
 * Ambil semua nilai sebagai map [alternatif_id][kriteria_id] => nilai
 */
function getAllPenilaian(): array {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM penilaian");
    $map = [];
    while ($row = $result->fetch_assoc()) {
        $map[$row['alternatif_id']][$row['kriteria_id']] = (float)$row['nilai'];
    }
    return $map;
}

function savePenilaian(int $alternatifId, array $nilaiPerKriteria): void {
    $conn = getConnection();
    $stmt = $conn->prepare(
        "INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)"
    );
    foreach ($nilaiPerKriteria as $kriteriaId => $nilai) {
        $kid = (int)$kriteriaId;
        $val = (float)$nilai;
        $stmt->bind_param('iid', $alternatifId, $kid, $val);
        $stmt->execute();
    }
}

// ================= PERHITUNGAN SAW =================

/**
 * Menghitung hasil SAW (Simple Additive Weighting).
 *
 * Langkah:
 * 1. Bentuk matriks keputusan X dari data penilaian
 * 2. Normalisasi matriks R:
 *    - benefit : r_ij = x_ij / max(x_j)
 *    - cost    : r_ij = min(x_j) / x_ij
 * 3. Nilai preferensi V_i = Σ (w_j * r_ij), bobot dinormalisasi agar Σw = 1
 * 4. Ranking berdasarkan V_i tertinggi
 *
 * @return array{normalized: array, results: array, minmax: array, totalWeight: float}
 */
function calculateSAW(): array {
    $kriteria = getAllKriteria();
    $alternatif = getAllAlternatif();
    $penilaian = getAllPenilaian();

    if (empty($kriteria) || empty($alternatif) || empty($penilaian)) {
        return ['normalized' => [], 'results' => [], 'minmax' => [], 'totalWeight' => 0];
    }

    // 1. Min/Max tiap kriteria
    $minmax = [];
    foreach ($kriteria as $k) {
        $values = [];
        foreach ($alternatif as $a) {
            if (isset($penilaian[$a['id']][$k['id']])) {
                $values[] = $penilaian[$a['id']][$k['id']];
            }
        }
        if (!empty($values)) {
            $minmax[$k['id']] = ['min' => min($values), 'max' => max($values)];
        }
    }

    // 2. Normalisasi
    $normalized = [];
    foreach ($alternatif as $a) {
        foreach ($kriteria as $k) {
            $nilai = $penilaian[$a['id']][$k['id']] ?? 0;
            $r = 0;
            if (isset($minmax[$k['id']])) {
                if ($k['tipe'] === 'benefit') {
                    $max = $minmax[$k['id']]['max'];
                    $r = $max != 0 ? $nilai / $max : 0;
                } else {
                    $min = $minmax[$k['id']]['min'];
                    $r = $nilai != 0 ? $min / $nilai : 0;
                }
            }
            $normalized[$a['id']][$k['id']] = $r;
        }
    }

    // 3. Bobot ternormalisasi & nilai preferensi
    $totalWeight = array_sum(array_map(fn($k) => (float)$k['bobot'], $kriteria));

    $results = [];
    foreach ($alternatif as $a) {
        $score = 0;
        foreach ($kriteria as $k) {
            $w = $totalWeight > 0 ? (float)$k['bobot'] / $totalWeight : 0;
            $score += ($normalized[$a['id']][$k['id']] ?? 0) * $w;
        }
        $results[] = [
            'alternatif_id' => $a['id'],
            'kode' => $a['kode'],
            'nama' => $a['nama'],
            'score' => $score,
            'rank' => 0,
        ];
    }

    // 4. Ranking
    usort($results, fn($x, $y) => $y['score'] <=> $x['score']);
    foreach ($results as $i => &$r) {
        $r['rank'] = $i + 1;
    }
    unset($r);

    return [
        'normalized' => $normalized,
        'results' => $results,
        'minmax' => $minmax,
        'totalWeight' => $totalWeight,
    ];
}

// ================= HELPER =================

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function setFlash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
