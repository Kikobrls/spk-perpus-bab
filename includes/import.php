<?php
/**
 * Library Parser File Import (CSV & Excel XLSX)
 * Untuk membaca hasil ekspor Google Form
 */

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
 * Parse file XLSX (sheet pertama) menggunakan ZipArchive + SimpleXML.
 */
function parseXlsxFile(string $path): array {
    if (!class_exists('ZipArchive')) {
        throw new Exception('Ekstensi ZIP PHP tidak tersedia untuk membaca .xlsx');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new Exception('Gagal membuka file Excel. Pastikan file valid.');
    }

    // Shared strings
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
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
    $wbXml = $zip->getFromName('xl/workbook.xml');
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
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

    $sheetXml = $zip->getFromName($sheetPath);
    $zip->close();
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
