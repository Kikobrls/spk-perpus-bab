<?php
/**
 * Library Perhitungan AHP (Analytical Hierarchy Process)
 * - Membangun matriks perbandingan berpasangan dari jawaban Google Form
 * - Agregasi antar responden dengan rata-rata geometrik
 * - Normalisasi, priority vector (eigen vector), CI, CR
 */

require_once __DIR__ . '/import.php';

/**
 * Random Index (RI) Saaty
 */
function ahpRandomIndex(int $n): float {
    $ri = [1 => 0.00, 2 => 0.00, 3 => 0.58, 4 => 0.90, 5 => 1.12, 6 => 1.24,
           7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49, 11 => 1.51, 12 => 1.48,
           13 => 1.56, 14 => 1.57, 15 => 1.59];
    return $ri[$n] ?? 1.59;
}

/**
 * Bangun matriks perbandingan berpasangan dari data Google Form.
 *
 * Format yang didukung:
 * - Header kolom mengandung 2 kode kriteria, mis. "Perbandingan C1 vs C2",
 *   "Seberapa penting C1 dibanding C2?"
 *   ATAU 2 NAMA kriteria, mis. "Daya Tanggap vs Kelengkapan Koleksi"
 * - Jawaban dapat berupa:
 *   a) Angka skala Saaty: "5", "3 - Sedikit lebih penting", "1/3"
 *      => nilai a_ij untuk (kriteria pertama vs kedua)
 *   b) Teks yang menyebut kode pemenang + intensitas: "C2 (5)", "C2 lebih penting - 5"
 *      => jika pemenang = kriteria kedua, nilai dibalik (1/intensitas)
 *   c) FRASA SEDERHANA (Google Form skala pilihan), mis.:
 *      "Mutlak lebih penting Kelengkapan Koleksi"  => 9 untuk Kelengkapan Koleksi
 *      "Sangat lebih penting Kenyamanan Ruang Baca" => 7 untuk Kenyamanan Ruang Baca
 *      "Tanggap lebih penting"                      => 5 untuk kriteria Tanggap
 *      "Sedikit lebih penting <nama>"               => 3 untuk kriteria tsb
 *      "Sama penting"                               => 1
 *
 * @param array $headers header kolom
 * @param array $rows    baris jawaban responden
 * @param array $kriteria daftar kriteria dari DB (harus punya 'id' dan 'kode')
 * @return array{matrix: array, pairCount: int, respondenCount: int, warnings: array}
 */
function buildPairwiseMatrix(array $headers, array $rows, array $kriteria): array {
    $kodeToId = [];
    foreach ($kriteria as $k) {
        $kodeToId[strtoupper($k['kode'])] = $k['id'];
    }
    $nameMap = buildKriteriaNameMap($kriteria);

    // Petakan kolom -> pasangan kriteria (berdasarkan kode ATAU nama kriteria)
    $pairCols = []; // colIndex => [kodeA, kodeB]
    foreach ($headers as $i => $h) {
        $codes = extractKodeKriteria($h);
        $codes = array_values(array_unique(array_filter($codes, fn($c) => isset($kodeToId[$c]))));
        if (count($codes) < 2) {
            // Coba cocokkan berdasarkan NAMA kriteria, mis. "Daya Tanggap vs Kelengkapan Koleksi"
            $codes = extractKriteriaByName($h, $nameMap);
        }
        if (count($codes) >= 2) {
            $pairCols[$i] = [$codes[0], $codes[1]];
        }
    }

    if (empty($pairCols)) {
        throw new Exception('Tidak ditemukan kolom perbandingan berpasangan. Pastikan header kolom mengandung dua kode kriteria (contoh: "Perbandingan C1 vs C2") atau dua nama kriteria (contoh: "Daya Tanggap vs Kelengkapan Koleksi").');
    }

    $warnings = [];
    // Kumpulkan nilai per pasangan dari semua responden
    $pairValues = []; // "C1|C2" => [nilai, nilai, ...]
    $respondenCount = 0;
    foreach ($rows as $rowIdx => $row) {
        $hasAnswer = false;
        foreach ($pairCols as $col => [$ka, $kb]) {
            $raw = trim((string)($row[$col] ?? ''));
            if ($raw === '') continue;

            $value = parsePairwiseAnswer($raw, $ka, $kb, $nameMap);
            if ($value === null || $value <= 0) {
                $warnings[] = "Baris " . ($rowIdx + 2) . ", kolom \"{$headers[$col]}\": jawaban \"$raw\" tidak dapat dibaca, dilewati.";
                continue;
            }
            $pairValues["$ka|$kb"][] = $value;
            $hasAnswer = true;
        }
        if ($hasAnswer) $respondenCount++;
    }

    if (empty($pairValues)) {
        throw new Exception('Tidak ada jawaban perbandingan yang valid dalam file.');
    }

    // Rata-rata geometrik per pasangan
    $aggregated = [];
    foreach ($pairValues as $key => $values) {
        $logSum = 0;
        foreach ($values as $v) $logSum += log($v);
        $aggregated[$key] = exp($logSum / count($values));
    }

    // Bentuk matriks n x n (index berdasarkan kode kriteria terurut)
    $kodes = array_map(fn($k) => strtoupper($k['kode']), $kriteria);
    $n = count($kodes);
    $matrix = [];
    foreach ($kodes as $i => $ki) {
        foreach ($kodes as $j => $kj) {
            if ($i === $j) {
                $matrix[$ki][$kj] = 1.0;
            } else {
                $matrix[$ki][$kj] = null; // diisi di bawah
            }
        }
    }
    foreach ($aggregated as $key => $v) {
        [$ka, $kb] = explode('|', $key);
        $matrix[$ka][$kb] = $v;
        // Reciprocal — jika pasangan kebalikannya juga ada di form, rata-ratakan geometrik
        if (isset($aggregated["$kb|$ka"])) {
            $recip = 1 / $aggregated["$kb|$ka"];
            $matrix[$ka][$kb] = sqrt($v * $recip);
        }
        $matrix[$kb][$ka] = 1 / $matrix[$ka][$kb];
    }

    // Validasi kelengkapan
    $missing = [];
    foreach ($kodes as $ki) {
        foreach ($kodes as $kj) {
            if ($matrix[$ki][$kj] === null) {
                if ($ki < $kj) $missing[] = "$ki vs $kj";
                $matrix[$ki][$kj] = 1.0; // fallback netral
            }
        }
    }
    if (!empty($missing)) {
        $warnings[] = 'Pasangan tidak ditemukan di file (diasumsikan sama penting = 1): ' . implode(', ', array_unique($missing));
    }

    return [
        'matrix' => $matrix,
        'pairCount' => count($pairCols),
        'respondenCount' => $respondenCount,
        'warnings' => $warnings,
    ];
}

/**
 * Parse satu jawaban pairwise.
 * @param array $nameMap peta nama kriteria ternormalisasi => kode (opsional)
 * @return float|null nilai a_ij untuk (kodeA vs kodeB)
 */
function parsePairwiseAnswer(string $raw, string $kodeA, string $kodeB, array $nameMap = []): ?float {
    $codesInAnswer = extractKodeKriteria($raw);
    $num = extractNumericValue($raw);
    $phrase = ahpPhraseIntensity($raw); // intensitas dari frasa, mis. "mutlak lebih penting" => 9

    // Tentukan pemenang: dari kode (C1/C2) atau dari NAMA kriteria yang disebut
    $winner = null;
    if (!empty($codesInAnswer)) {
        $winner = $codesInAnswer[0];
    } elseif (!empty($nameMap)) {
        $byName = extractKriteriaByName($raw, $nameMap);
        if (!empty($byName)) $winner = $byName[0];
    }

    if ($winner !== null) {
        // Jawaban menyebut kriteria pemenang, mis. "C2 lebih penting (5)"
        // atau "Mutlak lebih penting Kelengkapan Koleksi"
        $intensity = $phrase ?? (($num !== null && $num > 0) ? $num : 1.0);
        if ($intensity < 1) $intensity = 1 / $intensity; // normalisasi jika user isi pecahan
        if ($winner === $kodeA) return $intensity;
        if ($winner === $kodeB) return 1 / $intensity;
        return null;
    }

    // Frasa tanpa nama kriteria: "Sama penting" => 1 (netral)
    if ($phrase !== null) {
        if (abs($phrase - 1.0) < 1e-9) return 1.0;
        // Frasa intensitas tanpa pemenang jelas => dianggap memihak kriteria pertama
        return $phrase;
    }

    // Jawaban murni angka / pecahan: langsung a_ij (A vs B)
    if ($num !== null && $num > 0) return $num;
    return null;
}

/**
 * Hitung AHP lengkap dari matriks perbandingan berpasangan.
 *
 * @param array $matrix matriks [kode][kode] => nilai
 * @return array{normalized: array, colSums: array, weights: array, lambdaMax: float, ci: float, cr: float, ri: float, isConsistent: bool}
 */
function calculateAHP(array $matrix): array {
    $kodes = array_keys($matrix);
    $n = count($kodes);
    if ($n < 2) throw new Exception('Minimal 2 kriteria diperlukan untuk AHP.');

    // 1. Jumlah tiap kolom
    $colSums = [];
    foreach ($kodes as $kj) {
        $sum = 0;
        foreach ($kodes as $ki) $sum += $matrix[$ki][$kj];
        $colSums[$kj] = $sum;
    }

    // 2. Normalisasi matriks
    $normalized = [];
    foreach ($kodes as $ki) {
        foreach ($kodes as $kj) {
            $normalized[$ki][$kj] = $colSums[$kj] != 0 ? $matrix[$ki][$kj] / $colSums[$kj] : 0;
        }
    }

    // 3. Priority vector (eigen vector aproksimasi = rata-rata baris)
    $weights = [];
    foreach ($kodes as $ki) {
        $weights[$ki] = array_sum($normalized[$ki]) / $n;
    }

    // 4. Lambda max: rata-rata dari (A·w)_i / w_i
    $lambdaMax = 0;
    foreach ($kodes as $ki) {
        $aw = 0;
        foreach ($kodes as $kj) $aw += $matrix[$ki][$kj] * $weights[$kj];
        if ($weights[$ki] > 0) $lambdaMax += $aw / $weights[$ki];
    }
    $lambdaMax /= $n;

    // 5. CI dan CR
    $ci = $n > 1 ? ($lambdaMax - $n) / ($n - 1) : 0;
    $ri = ahpRandomIndex($n);
    $cr = $ri > 0 ? $ci / $ri : 0;

    return [
        'normalized' => $normalized,
        'colSums' => $colSums,
        'weights' => $weights,
        'lambdaMax' => $lambdaMax,
        'ci' => $ci,
        'cr' => $cr,
        'ri' => $ri,
        'isConsistent' => $cr <= 0.1,
    ];
}

// ================= PERSISTENSI HASIL AHP =================

function saveAhpAnalysis(string $filename, int $respondenCount, array $matrix, array $ahp, bool $applied): int {
    $conn = getConnection();
    $stmt = $conn->prepare(
        "INSERT INTO ahp_analysis (filename, jumlah_responden, matrix_json, normalized_json, weights_json, lambda_max, ci, cr, is_consistent, applied)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $matrixJson = json_encode($matrix);
    $normJson = json_encode($ahp['normalized']);
    $weightsJson = json_encode($ahp['weights']);
    $isCons = $ahp['isConsistent'] ? 1 : 0;
    $appliedInt = $applied ? 1 : 0;
    $stmt->bind_param('sisssdddii', $filename, $respondenCount, $matrixJson, $normJson, $weightsJson,
        $ahp['lambdaMax'], $ahp['ci'], $ahp['cr'], $isCons, $appliedInt);
    $stmt->execute();
    return $conn->insert_id;
}

function getLatestAhpAnalysis(): ?array {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM ahp_analysis ORDER BY id DESC LIMIT 1");
    $row = $result->fetch_assoc();
    if (!$row) return null;
    $row['matrix'] = json_decode($row['matrix_json'], true);
    $row['normalized'] = json_decode($row['normalized_json'], true);
    $row['weights'] = json_decode($row['weights_json'], true);
    return $row;
}

function getLatestAppliedAhpAnalysis(): ?array {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM ahp_analysis WHERE applied = 1 ORDER BY id DESC LIMIT 1");
    $row = $result->fetch_assoc();
    if (!$row) return null;
    $row['matrix'] = json_decode($row['matrix_json'], true);
    $row['normalized'] = json_decode($row['normalized_json'], true);
    $row['weights'] = json_decode($row['weights_json'], true);
    return $row;
}

/**
 * Terapkan bobot AHP ke tabel kriteria.
 * @param array $weights map kode => bobot
 */
function applyAhpWeights(array $weights): void {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE kriteria SET bobot = ? WHERE UPPER(kode) = ?");
    foreach ($weights as $kode => $bobot) {
        $kodeUpper = strtoupper($kode);
        $stmt->bind_param('ds', $bobot, $kodeUpper);
        $stmt->execute();
    }
}

// ================= IMPORT SAW =================

/**
 * Proses file penilaian responden (Google Form) untuk SAW.
 *
 * Format header yang didukung — setiap kolom penilaian harus mengandung
 * kode alternatif (A1..) DAN kode kriteria (C1..), contoh:
 *   "Penilaian Layanan Sirkulasi (A1) - Daya Tanggap (C1)"
 *   "[A1] C1 - Tanggap"
 *
 * Nilai jawaban berupa angka atau teks berskala, mis. "4", "Puas (4)".
 *
 * @return array{averages: array, respondenCount: int, colCount: int, warnings: array}
 */
function processSawImport(array $headers, array $rows, array $kriteria, array $alternatif): array {
    $kodeK = [];
    foreach ($kriteria as $k) $kodeK[strtoupper($k['kode'])] = $k['id'];
    $kodeA = [];
    foreach ($alternatif as $a) $kodeA[strtoupper($a['kode'])] = $a['id'];

    // Petakan kolom -> (alternatif_id, kriteria_id)
    $mapCols = [];
    foreach ($headers as $i => $h) {
        $aCodes = array_values(array_filter(extractKodeAlternatif($h), fn($c) => isset($kodeA[$c])));
        $cCodes = array_values(array_filter(extractKodeKriteria($h), fn($c) => isset($kodeK[$c])));
        if (!empty($aCodes) && !empty($cCodes)) {
            $mapCols[$i] = [$kodeA[$aCodes[0]], $kodeK[$cCodes[0]], $aCodes[0], $cCodes[0]];
        }
    }

    if (empty($mapCols)) {
        throw new Exception('Tidak ditemukan kolom penilaian. Pastikan header kolom mengandung kode alternatif dan kriteria, contoh: "Penilaian Layanan Sirkulasi (A1) - Daya Tanggap (C1)".');
    }

    $warnings = [];
    $sums = [];   // [altId][kritId] => total
    $counts = []; // [altId][kritId] => jumlah
    $respondenCount = 0;

    foreach ($rows as $rowIdx => $row) {
        $hasAnswer = false;
        foreach ($mapCols as $col => [$altId, $kritId, $ka, $kc]) {
            $raw = trim((string)($row[$col] ?? ''));
            if ($raw === '') continue;
            $val = extractNumericValue($raw);
            if ($val === null) {
                $warnings[] = "Baris " . ($rowIdx + 2) . ", kolom \"{$headers[$col]}\": nilai \"$raw\" tidak dapat dibaca, dilewati.";
                continue;
            }
            $sums[$altId][$kritId] = ($sums[$altId][$kritId] ?? 0) + $val;
            $counts[$altId][$kritId] = ($counts[$altId][$kritId] ?? 0) + 1;
            $hasAnswer = true;
        }
        if ($hasAnswer) $respondenCount++;
    }

    if ($respondenCount === 0) {
        throw new Exception('Tidak ada jawaban penilaian yang valid dalam file.');
    }

    // Rata-rata per sel
    $averages = [];
    foreach ($sums as $altId => $perKrit) {
        foreach ($perKrit as $kritId => $total) {
            $averages[$altId][$kritId] = $total / $counts[$altId][$kritId];
        }
    }

    return [
        'averages' => $averages,
        'respondenCount' => $respondenCount,
        'colCount' => count($mapCols),
        'warnings' => $warnings,
    ];
}

function saveSawImportLog(string $filename, int $respondenCount, array $averages): void {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO saw_import_log (filename, jumlah_responden, detail_json) VALUES (?, ?, ?)");
    $json = json_encode($averages);
    $stmt->bind_param('sis', $filename, $respondenCount, $json);
    $stmt->execute();
}

function getLatestSawImportLog(): ?array {
    $conn = getConnection();
    $result = $conn->query("SELECT * FROM saw_import_log ORDER BY id DESC LIMIT 1");
    return $result->fetch_assoc() ?: null;
}
