<?php
/**
 * Library Parser File Import (CSV & Excel XLSX)
 * Untuk membaca hasil ekspor Google Form
 */

// Polyfill ringan agar tetap berjalan bila ekstensi mbstring dimatikan
// oleh hosting (beberapa paket gratis menonaktifkannya secara default).
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($s, $enc = 'UTF-8') { return strtolower($s); }
}
if (!function_exists('mb_strpos')) {
    function mb_strpos($h, $n, $o = 0, $enc = 'UTF-8') { return strpos($h, $n, $o); }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($s, $enc = 'UTF-8') { return strlen($s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $length = null, $enc = 'UTF-8') { return substr($s, $start, $length ?? strlen($s)); }
}

/**
 * Membaca file upload (CSV atau XLSX) menjadi array baris.
 * Baris pertama dianggap header.
 *
 * @return array{headers: array, rows: array} atau throw Exception
 */
function parseUploadedFile(string $tmpPath, string $originalName): array {
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext === 'csv' || $ext === 'txt') {
        $data = parseCsvFile($tmpPath);
    } elseif ($ext === 'xlsx') {
        $data = parseXlsxFile($tmpPath);
    } elseif ($ext === 'xls') {
        throw new Exception('Format .xls lama tidak didukung. Silakan simpan ulang sebagai .xlsx atau .csv');
    } else {
        throw new Exception('Format file tidak didukung. Gunakan file .csv atau .xlsx');
    }

    if (count($data) < 2) {
        throw new Exception('File tidak berisi data (minimal 1 baris header dan 1 baris data).');
    }

    $headers = array_map(fn($h) => trim((string)$h), array_shift($data));
    // Buang baris kosong
    $rows = array_values(array_filter($data, function ($row) {
        foreach ($row as $cell) {
            if (trim((string)$cell) !== '') return true;
        }
        return false;
    }));

    return ['headers' => $headers, 'rows' => $rows];
}

/**
 * Parse file CSV. Deteksi delimiter otomatis (koma, titik-koma, tab).
 */
function parseCsvFile(string $path): array {
    $content = file_get_contents($path);
    if ($content === false) throw new Exception('Gagal membaca file.');

    // Hapus BOM UTF-8
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

    // Deteksi delimiter dari baris pertama
    $firstLine = strtok($content, "\n");
    $delims = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
    arsort($delims);
    $delimiter = array_key_first($delims);
    if ($delims[$delimiter] === 0) $delimiter = ',';

    $rows = [];
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $content);
    rewind($fh);
    while (($row = fgetcsv($fh, 0, $delimiter, '"', '\\')) !== false) {
        $rows[] = $row;
    }
    fclose($fh);
    return $rows;
}

/**
 * Baca seluruh entri ZIP menjadi map nama => isi.
 * Menggunakan ZipArchive bila tersedia; jika tidak (mis. hosting gratis
 * seperti InfinityFree), gunakan parser ZIP murni PHP (gzinflate).
 */
function zipReadAllEntries(string $path): array {
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new Exception('Gagal membuka file Excel. Pastikan file valid.');
        }
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            if ($st === false) continue;
            $entries[$st['name']] = $zip->getFromIndex($i);
        }
        $zip->close();
        return $entries;
    }

    // ---- Fallback: parser ZIP manual ----
    $data = file_get_contents($path);
    if ($data === false) throw new Exception('Gagal membaca file Excel.');

    $eocd = strrpos($data, "PK\x05\x06");
    if ($eocd === false) throw new Exception('File Excel tidak valid (bukan arsip ZIP).');
    $u = unpack('vdisk/vcddisk/vnum/vtotal/Vcdsize/Vcdoffset/vclen', substr($data, $eocd + 4, 18));

    $entries = [];
    $pos = $u['cdoffset'];
    for ($i = 0; $i < $u['total']; $i++) {
        if (substr($data, $pos, 4) !== "PK\x01\x02") break;
        $h = unpack('vmade/vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/velen/vclen/vdisk/vint/Vext/Voffset',
            substr($data, $pos + 4, 42));
        $name = substr($data, $pos + 46, $h['nlen']);
        $lo = $h['offset'];
        if (substr($data, $lo, 4) === "PK\x03\x04") {
            $lh = unpack('vneed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/velen', substr($data, $lo + 4, 26));
            $raw = substr($data, $lo + 30 + $lh['nlen'] + $lh['elen'], $h['csize']);
            if ($h['method'] === 8) {
                $inflated = @gzinflate($raw);
                $entries[$name] = $inflated === false ? '' : $inflated;
            } elseif ($h['method'] === 0) {
                $entries[$name] = $raw;
            }
        }
        $pos += 46 + $h['nlen'] + $h['elen'] + $h['clen'];
    }
    if (empty($entries)) throw new Exception('File Excel tidak dapat dibaca.');
    return $entries;
}

/**
 * Parse file XLSX (sheet pertama) — tanpa ketergantungan wajib pada ZipArchive.
 */
function parseXlsxFile(string $path): array {
    $entries = zipReadAllEntries($path);
    $get = fn(string $name) => $entries[$name] ?? false;

    // Shared strings
    $sharedStrings = [];
    $ssXml = $get('xl/sharedStrings.xml');
    if ($ssXml !== false) {
        $ss = simplexml_load_string($ssXml);
        if ($ss !== false) {
            foreach ($ss->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } else {
                    // rich text: gabungkan semua run
                    $text = '';
                    foreach ($si->r as $r) $text .= (string)$r->t;
                    $sharedStrings[] = $text;
                }
            }
        }
    }

    // Cari sheet pertama via workbook & rels
    $sheetPath = 'xl/worksheets/sheet1.xml';
    $wbXml = $get('xl/workbook.xml');
    $relsXml = $get('xl/_rels/workbook.xml.rels');
    if ($wbXml !== false && $relsXml !== false) {
        $wb = simplexml_load_string($wbXml);
        $rels = simplexml_load_string($relsXml);
        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $relMap[(string)$rel['Id']] = (string)$rel['Target'];
        }
        if ($wb !== false && isset($wb->sheets->sheet[0])) {
            $firstSheet = $wb->sheets->sheet[0];
            $rid = (string)$firstSheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (isset($relMap[$rid])) {
                $target = $relMap[$rid];
                $sheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
            }
        }
    }

    $sheetXml = $get($sheetPath);
    if ($sheetXml === false) throw new Exception('Worksheet tidak ditemukan dalam file Excel.');

    $sheet = simplexml_load_string($sheetXml);
    if ($sheet === false) throw new Exception('Gagal mem-parsing worksheet Excel.');

    $rows = [];
    foreach ($sheet->sheetData->row as $row) {
        $cells = [];
        $maxCol = -1;
        foreach ($row->c as $c) {
            $ref = (string)$c['r'];
            $colIdx = xlsxColIndex(preg_replace('/\d+/', '', $ref));
            $type = (string)$c['t'];
            $value = '';
            if ($type === 's') {
                $idx = (int)$c->v;
                $value = $sharedStrings[$idx] ?? '';
            } elseif ($type === 'inlineStr') {
                $value = (string)$c->is->t;
            } else {
                $value = isset($c->v) ? (string)$c->v : '';
            }
            $cells[$colIdx] = $value;
            $maxCol = max($maxCol, $colIdx);
        }
        // Isi kolom kosong agar index rapi
        $rowArr = [];
        for ($i = 0; $i <= $maxCol; $i++) {
            $rowArr[] = $cells[$i] ?? '';
        }
        $rows[] = $rowArr;
    }
    return $rows;
}

function xlsxColIndex(string $letters): int {
    $letters = strtoupper($letters);
    $idx = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $idx = $idx * 26 + (ord($letters[$i]) - 64);
    }
    return $idx - 1;
}

/**
 * Ekstrak kode kriteria (C1, C2, ...) dari teks header/jawaban.
 * Mengembalikan array semua kode yang ditemukan berurutan.
 */
function extractKodeKriteria(string $text): array {
    preg_match_all('/\bC\d+\b/i', $text, $m);
    return array_map('strtoupper', $m[0]);
}

/**
 * Ekstrak kode alternatif (A1, A2, ...) dari teks.
 */
function extractKodeAlternatif(string $text): array {
    preg_match_all('/\bA\d+\b/i', $text, $m);
    return array_map('strtoupper', $m[0]);
}

/**
 * Ekstrak angka pertama (skala) dari sebuah teks jawaban Google Form.
 * Contoh: "5 - Sama penting", "1/3", "7", "Sangat Puas (5)"
 * Untuk pairwise mendukung pecahan "1/3" => 0.333...
 */
function extractNumericValue(string $text): ?float {
    $text = trim($text);
    if ($text === '') return null;

    // Pecahan eksplisit: 1/3, 1/5, dst
    if (preg_match('#^\s*(\d+(?:[.,]\d+)?)\s*/\s*(\d+(?:[.,]\d+)?)\s*$#', $text, $m)) {
        $num = (float)str_replace(',', '.', $m[1]);
        $den = (float)str_replace(',', '.', $m[2]);
        return $den != 0 ? $num / $den : null;
    }

    // Angka pertama dalam teks
    if (preg_match('/-?\d+(?:[.,]\d+)?/', $text, $m)) {
        return (float)str_replace(',', '.', $m[0]);
    }
    return null;
}

// ================= DUKUNGAN FORMAT SEDERHANA (FRASA + NAMA KRITERIA) =================

/**
 * Skala frasa AHP Bahasa Indonesia => nilai Saaty.
 * Urutan penting: frasa yang lebih spesifik/panjang dicek lebih dulu.
 */
function ahpPhraseScale(): array {
    return [
        'mutlak lebih penting'  => 9.0,
        'jauh lebih penting'    => 7.0,
        'sangat lebih penting'  => 7.0,
        'sedikit lebih penting' => 3.0,
        'agak lebih penting'    => 3.0,
        'lebih penting'         => 5.0,
        'sama penting'          => 1.0,
    ];
}

/**
 * Deteksi intensitas Saaty dari frasa dalam teks jawaban.
 * Contoh: "Mutlak lebih penting Kelengkapan Koleksi" => 9.0
 *         "Tanggap lebih penting" => 5.0, "Sama penting" => 1.0
 */
function ahpPhraseIntensity(string $text): ?float {
    $t = mb_strtolower($text);
    $t = preg_replace('/\s+/u', ' ', $t);
    foreach (ahpPhraseScale() as $phrase => $val) {
        if (mb_strpos($t, $phrase) !== false) return $val;
    }
    return null;
}

/**
 * Normalisasi teks untuk pencocokan nama kriteria.
 */
function normalizeNameText(string $s): string {
    $s = mb_strtolower($s);
    $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);
    return trim(preg_replace('/\s+/u', ' ', $s));
}

/**
 * Bangun peta nama kriteria (ternormalisasi) => KODE.
 * Varian yang dikenali: nama lengkap, nama tanpa bagian dalam kurung,
 * dan isi kurung. Contoh "Tanggap (Responsiveness)" =>
 * "tanggap responsiveness", "tanggap", "responsiveness".
 */
function buildKriteriaNameMap(array $kriteria): array {
    $map = [];
    foreach ($kriteria as $k) {
        $kode = strtoupper($k['kode']);
        $nama = trim((string)$k['nama']);
        $variants = [];
        if ($nama !== '') $variants[] = $nama;
        $noParen = trim(preg_replace('/\s*\([^)]*\)/', '', $nama));
        if ($noParen !== '' && strcasecmp($noParen, $nama) !== 0) $variants[] = $noParen;
        if (preg_match_all('/\(([^)]+)\)/', $nama, $m)) {
            foreach ($m[1] as $p) { $p = trim($p); if ($p !== '') $variants[] = $p; }
        }
        foreach ($variants as $v) {
            $norm = normalizeNameText($v);
            if ($norm !== '' && mb_strlen($norm) >= 3 && !isset($map[$norm])) {
                $map[$norm] = $kode;
            }
        }
    }
    // Nama terpanjang dicek lebih dulu agar substring tidak salah cocok
    uksort($map, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    return $map;
}

/**
 * Ekstrak kode kriteria dari teks berdasarkan NAMA kriteria yang disebut.
 * Mengembalikan array kode berurutan sesuai posisi kemunculan dalam teks.
 */
function extractKriteriaByName(string $text, array $nameMap): array {
    $norm = normalizeNameText($text);
    if ($norm === '' || empty($nameMap)) return [];
    $found = []; // posisi => kode
    foreach ($nameMap as $name => $kode) {
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/u';
        if (preg_match($pattern, $norm, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1];
            $len = strlen($m[0][0]);
            // Mask agar nama lebih pendek tidak cocok di area yang sama
            $norm = substr($norm, 0, $pos) . str_repeat('#', $len) . substr($norm, $pos + $len);
            $found[$pos] = $kode;
        }
    }
    ksort($found);
    return array_values(array_unique($found));
}
