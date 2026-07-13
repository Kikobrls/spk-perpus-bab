<?php
/**
 * Ekspor Hasil Perhitungan AHP + SAW
 * - format=excel : file XLSX multi-sheet
 * - format=pdf   : file PDF (FPDF)
 */
session_start();
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ahp.php';
requireLogin();

$format = $_GET['format'] ?? 'pdf';

$kriteria = getAllKriteria();
$alternatif = getAllAlternatif();
$penilaian = getAllPenilaian();
$saw = calculateSAW();
$ahp = getLatestAppliedAhpAnalysis() ?: getLatestAhpAnalysis();
$user = currentUser();

$totalWeight = $saw['totalWeight'] > 0 ? $saw['totalWeight'] : 1;
$tanggal = date('Y-m-d_His');

// ============ Susun data tabel ============

// 1. Bobot kriteria (AHP)
$tblKriteria = [['Kode', 'Nama Kriteria', 'Bobot', 'Tipe']];
foreach ($kriteria as $k) {
    $tblKriteria[] = [$k['kode'], $k['nama'], number_format((float)$k['bobot'], 6), ucfirst($k['tipe'])];
}

// 2. Uji konsistensi AHP
$tblKonsistensi = [['Parameter', 'Nilai']];
if ($ahp) {
    $tblKonsistensi[] = ['File Sumber', $ahp['filename']];
    $tblKonsistensi[] = ['Jumlah Responden', $ahp['jumlah_responden']];
    $tblKonsistensi[] = ['Lambda Maks', number_format((float)$ahp['lambda_max'], 6)];
    $tblKonsistensi[] = ['Consistency Index (CI)', number_format((float)$ahp['ci'], 6)];
    $tblKonsistensi[] = ['Consistency Ratio (CR)', number_format((float)$ahp['cr'], 6)];
    $tblKonsistensi[] = ['Random Index (RI)', number_format(ahpRandomIndex(count($ahp['weights'])), 2)];
    $tblKonsistensi[] = ['Status', $ahp['is_consistent'] ? 'KONSISTEN (CR <= 0.10)' : 'TIDAK KONSISTEN (CR > 0.10)'];
} else {
    $tblKonsistensi[] = ['Status', 'Belum ada analisis AHP'];
}

// 3. Matriks pairwise AHP
$tblPairwise = null;
if ($ahp && !empty($ahp['matrix'])) {
    $kodes = array_keys($ahp['matrix']);
    $tblPairwise = [array_merge(['Kriteria'], $kodes)];
    foreach ($kodes as $ki) {
        $row = [$ki];
        foreach ($kodes as $kj) $row[] = number_format((float)$ahp['matrix'][$ki][$kj], 4);
        $tblPairwise[] = $row;
    }
}

// 4. Matriks keputusan
$headerK = array_map(fn($k) => $k['kode'], $kriteria);
$tblKeputusan = [array_merge(['Alternatif'], $headerK)];
foreach ($alternatif as $a) {
    $row = [$a['kode'] . ' - ' . $a['nama']];
    foreach ($kriteria as $k) $row[] = number_format($penilaian[$a['id']][$k['id']] ?? 0, 2);
    $tblKeputusan[] = $row;
}

// 5. Normalisasi SAW
$tblNormalisasi = [array_merge(['Alternatif'], $headerK)];
foreach ($alternatif as $a) {
    $row = [$a['kode'] . ' - ' . $a['nama']];
    foreach ($kriteria as $k) $row[] = number_format($saw['normalized'][$a['id']][$k['id']] ?? 0, 4);
    $tblNormalisasi[] = $row;
}
$rowBobot = ['Bobot (W)'];
foreach ($kriteria as $k) $rowBobot[] = number_format((float)$k['bobot'] / $totalWeight, 4);
$tblNormalisasi[] = $rowBobot;

// 6. Hasil akhir & peringkat
$tblHasil = [['Peringkat', 'Kode', 'Alternatif', 'Nilai Preferensi (V)', 'Keterangan']];
foreach ($saw['results'] as $r) {
    $tblHasil[] = [$r['rank'], $r['kode'], $r['nama'], number_format($r['score'], 4), $r['rank'] === 1 ? 'Terbaik' : ''];
}

// ============ EXCEL ============
if ($format === 'excel') {
    require_once __DIR__ . '/includes/xlsx_writer.php';

    $sheets = [
        'Bobot AHP' => $tblKriteria,
        'Uji Konsistensi' => $tblKonsistensi,
        'Matriks Keputusan' => $tblKeputusan,
        'Normalisasi SAW' => $tblNormalisasi,
        'Hasil & Peringkat' => $tblHasil,
    ];
    if ($tblPairwise) {
        $sheets = array_merge(array_slice($sheets, 0, 2), ['Matriks Pairwise' => $tblPairwise], array_slice($sheets, 2));
    }

    // Bangun XLSX sepenuhnya di memori (tanpa ZipArchive / tempnam / readfile)
    // agar kompatibel dengan hosting gratis seperti InfinityFree (menghindari
    // error 500 akibat ekstensi zip nonaktif atau direktori temp terbatas).
    try {
        $bin = buildXlsxString($sheets);
    } catch (Throwable $ex) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Gagal membuat file Excel: ' . $ex->getMessage();
        exit;
    }

    // Bersihkan semua output buffer agar file tidak korup
    while (ob_get_level() > 0) { ob_end_clean(); }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="hasil_ahp_saw_' . $tanggal . '.xlsx"');
    header('Content-Length: ' . strlen($bin));
    header('Cache-Control: max-age=0, no-cache, must-revalidate');
    header('Pragma: public');
    echo $bin;
    exit;
}

// ============ PDF ============
require_once __DIR__ . '/lib/fpdf.php';

class ReportPDF extends FPDF {
    function Header() {
        $this->SetFont('Helvetica', 'B', 14);
        $this->Cell(0, 8, 'LAPORAN HASIL SISTEM PENDUKUNG KEPUTUSAN', 0, 1, 'C');
        $this->SetFont('Helvetica', '', 10);
        $this->Cell(0, 6, 'Kepuasan Pelayanan Perpustakaan - Metode AHP & SAW', 0, 1, 'C');
        $this->Ln(4);
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Helvetica', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
    function SectionTitle(string $title) {
        $this->SetFont('Helvetica', 'B', 11);
        $this->SetFillColor(5, 150, 105);
        $this->SetTextColor(255);
        $this->Cell(0, 7, '  ' . $title, 0, 1, 'L', true);
        $this->SetTextColor(0);
        $this->Ln(2);
    }
    function DataTable(array $rows, array $widths = [], array $aligns = []) {
        if (empty($rows)) return;
        $cols = count($rows[0]);
        $pageW = $this->GetPageWidth() - 20;
        if (empty($widths)) {
            $widths = array_fill(0, $cols, $pageW / $cols);
        }
        // Header
        $this->SetFont('Helvetica', 'B', 8.5);
        $this->SetFillColor(230, 247, 241);
        foreach ($rows[0] as $i => $cell) {
            $this->Cell($widths[$i], 6.5, $this->trimText((string)$cell, $widths[$i]), 1, 0, 'C', true);
        }
        $this->Ln();
        // Body
        $this->SetFont('Helvetica', '', 8.5);
        for ($r = 1; $r < count($rows); $r++) {
            if ($this->GetY() > $this->GetPageHeight() - 25) $this->AddPage();
            foreach ($rows[$r] as $i => $cell) {
                $align = $aligns[$i] ?? ($i === 0 ? 'L' : 'R');
                $this->Cell($widths[$i], 6, $this->trimText((string)$cell, $widths[$i]), 1, 0, $align);
            }
            $this->Ln();
        }
        $this->Ln(5);
    }
    private function trimText(string $text, float $width): string {
        $text = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text) ?: $text;
        while ($this->GetStringWidth($text) > $width - 2 && mb_strlen($text) > 3) {
            $text = mb_substr($text, 0, -4) . '...';
        }
        return $text;
    }
}

$pdf = new ReportPDF();
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

$pdf->SetFont('Helvetica', '', 9);
$pdf->Cell(0, 5, 'Dicetak: ' . date('d-m-Y H:i') . ' oleh ' . ($user['nama_lengkap'] ?? 'Admin'), 0, 1, 'R');
$pdf->Ln(2);

// 1. Bobot AHP
$pdf->SectionTitle('1. Bobot Kriteria (Hasil AHP)');
$pdf->DataTable($tblKriteria, [25, 95, 35, 35], ['C', 'L', 'R', 'C']);

// 2. Uji Konsistensi
$pdf->SectionTitle('2. Uji Konsistensi AHP (CI & CR)');
$pdf->DataTable($tblKonsistensi, [95, 95], ['L', 'L']);

// 3. Matriks pairwise
if ($tblPairwise) {
    $pdf->SectionTitle('3. Matriks Perbandingan Berpasangan');
    $nCols = count($tblPairwise[0]);
    $w = array_merge([40], array_fill(0, $nCols - 1, (190 - 40) / ($nCols - 1)));
    $pdf->DataTable($tblPairwise, $w);
}

// 4. Matriks keputusan
$pdf->SectionTitle(($tblPairwise ? '4' : '3') . '. Matriks Keputusan (Rata-rata Nilai Responden)');
$nCols = count($tblKeputusan[0]);
$w = array_merge([70], array_fill(0, $nCols - 1, (190 - 70) / ($nCols - 1)));
$pdf->DataTable($tblKeputusan, $w);

// 5. Normalisasi
$pdf->SectionTitle(($tblPairwise ? '5' : '4') . '. Matriks Normalisasi SAW (R)');
$nCols = count($tblNormalisasi[0]);
$w = array_merge([70], array_fill(0, $nCols - 1, (190 - 70) / ($nCols - 1)));
$pdf->DataTable($tblNormalisasi, $w);

// 6. Hasil akhir
$pdf->SectionTitle(($tblPairwise ? '6' : '5') . '. Nilai Akhir dan Peringkat');
$pdf->DataTable($tblHasil, [25, 25, 80, 35, 25], ['C', 'C', 'L', 'R', 'C']);

// Kesimpulan
if (!empty($saw['results'])) {
    $best = $saw['results'][0];
    $pdf->SectionTitle(($tblPairwise ? '7' : '6') . '. Kesimpulan');
    $pdf->SetFont('Helvetica', '', 9.5);
    $teks = 'Berdasarkan perhitungan bobot kriteria dengan metode AHP'
        . ($ahp ? ' (CR = ' . number_format((float)$ahp['cr'], 4) . ', ' . ($ahp['is_consistent'] ? 'konsisten' : 'tidak konsisten') . ')' : '')
        . ' dan perangkingan dengan metode SAW, alternatif dengan tingkat kepuasan tertinggi adalah '
        . $best['nama'] . ' (' . $best['kode'] . ') dengan nilai preferensi ' . number_format($best['score'], 4) . '.';
    $teks = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $teks) ?: $teks;
    $pdf->MultiCell(0, 5.5, $teks);
}

$pdf->Output('D', 'hasil_ahp_saw_' . $tanggal . '.pdf');
exit;
