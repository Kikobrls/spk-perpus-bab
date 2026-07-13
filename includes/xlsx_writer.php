<?php
/**
 * Penulis file XLSX sederhana (tanpa dependensi eksternal).
 * Mendukung banyak sheet, tiap sheet berupa array baris (array of arrays).
 *
 * Versi ini TIDAK menggunakan ZipArchive maupun file sementara (tempnam),
 * sehingga kompatibel dengan hosting gratis seperti InfinityFree yang
 * sering menonaktifkan ekstensi zip / membatasi akses direktori temp
 * (penyebab umum HTTP 500 saat ekspor Excel).
 * Arsip ZIP dibangun langsung di memori dengan gzdeflate + crc32.
 */

function xlsxEscape(string $s): string {
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function xlsxColLetter(int $idx): string {
    $letter = '';
    $idx++;
    while ($idx > 0) {
        $mod = ($idx - 1) % 26;
        $letter = chr(65 + $mod) . $letter;
        $idx = intdiv($idx - 1, 26);
    }
    return $letter;
}

/**
 * Pembuat arsip ZIP murni PHP (in-memory, tanpa ekstensi zip).
 */
class SimpleZipBuilder {
    private string $data = '';
    private array $central = [];
    private int $count = 0;

    public function addFile(string $name, string $content): void {
        $crc = crc32($content);
        $usize = strlen($content);
        $compressed = gzdeflate($content, 6);
        $csize = strlen($compressed);
        $method = 8; // deflate
        if ($csize >= $usize) { // simpan tanpa kompresi jika tidak menguntungkan
            $compressed = $content;
            $csize = $usize;
            $method = 0;
        }
        $offset = strlen($this->data);

        // Local file header
        $this->data .= "PK\x03\x04"
            . pack('v', 20)          // version needed
            . pack('v', 0x0800)      // flags: UTF-8 names
            . pack('v', $method)
            . pack('v', 0) . pack('v', 0) // time, date
            . pack('V', $crc)
            . pack('V', $csize)
            . pack('V', $usize)
            . pack('v', strlen($name))
            . pack('v', 0)
            . $name
            . $compressed;

        // Central directory record
        $this->central[] = "PK\x01\x02"
            . pack('v', 20)          // version made by
            . pack('v', 20)          // version needed
            . pack('v', 0x0800)
            . pack('v', $method)
            . pack('v', 0) . pack('v', 0)
            . pack('V', $crc)
            . pack('V', $csize)
            . pack('V', $usize)
            . pack('v', strlen($name))
            . pack('v', 0) . pack('v', 0) // extra, comment
            . pack('v', 0)                // disk
            . pack('v', 0)                // internal attrs
            . pack('V', 32)               // external attrs
            . pack('V', $offset)
            . $name;
        $this->count++;
    }

    public function build(): string {
        $cd = implode('', $this->central);
        $cdOffset = strlen($this->data);
        return $this->data . $cd
            . "PK\x05\x06"
            . pack('v', 0) . pack('v', 0)
            . pack('v', $this->count) . pack('v', $this->count)
            . pack('V', strlen($cd))
            . pack('V', $cdOffset)
            . pack('v', 0);
    }
}

/**
 * Bangun konten XLSX sebagai string biner (in-memory).
 *
 * @param array $sheets map namaSheet => array baris
 */
function buildXlsxString(array $sheets): string {
    $zip = new SimpleZipBuilder();

    $sheetNames = array_keys($sheets);
    $n = count($sheetNames);

    // [Content_Types].xml
    $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
    for ($i = 1; $i <= $n; $i++) {
        $ct .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    }
    $ct .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>';
    $zip->addFile('[Content_Types].xml', $ct);

    // _rels/.rels
    $zip->addFile('_rels/.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>');

    // xl/workbook.xml
    $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
    foreach ($sheetNames as $i => $name) {
        $sheetId = $i + 1;
        $safe = xlsxEscape(mb_substr($name, 0, 31));
        $wb .= '<sheet name="' . $safe . '" sheetId="' . $sheetId . '" r:id="rId' . $sheetId . '"/>';
    }
    $wb .= '</sheets></workbook>';
    $zip->addFile('xl/workbook.xml', $wb);

    // xl/_rels/workbook.xml.rels
    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    for ($i = 1; $i <= $n; $i++) {
        $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
    }
    $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
    $rels .= '</Relationships>';
    $zip->addFile('xl/_rels/workbook.xml.rels', $rels);

    // xl/styles.xml (default + bold header)
    $zip->addFile('xl/styles.xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
        . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
        . '</styleSheet>');

    // Sheets
    foreach ($sheetNames as $i => $name) {
        $rows = $sheets[$name];
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        foreach ($rows as $r => $row) {
            $rowNum = $r + 1;
            $xml .= '<row r="' . $rowNum . '">';
            foreach ($row as $c => $cell) {
                $ref = xlsxColLetter($c) . $rowNum;
                $style = $r === 0 ? ' s="1"' : '';
                if (is_int($cell) || is_float($cell) || (is_string($cell) && $cell !== '' && is_numeric($cell))) {
                    $xml .= '<c r="' . $ref . '"' . $style . '><v>' . (0 + $cell) . '</v></c>';
                } else {
                    $xml .= '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . xlsxEscape((string)$cell) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';
        $zip->addFile('xl/worksheets/sheet' . ($i + 1) . '.xml', $xml);
    }

    return $zip->build();
}

/**
 * Kompatibilitas lama: tulis XLSX ke file.
 *
 * @param array $sheets map namaSheet => array baris
 * @param string $outputPath path file tujuan
 */
function writeXlsx(array $sheets, string $outputPath): void {
    $bin = buildXlsxString($sheets);
    if (file_put_contents($outputPath, $bin) === false) {
        throw new Exception('Gagal membuat file XLSX.');
    }
}
