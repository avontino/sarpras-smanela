<?php

/**
 * Helper ringan baca & tulis file .xlsx (Excel) tanpa library eksternal.
 * Menggunakan ZipArchive + SimpleXML bawaan PHP.
 */
class SimpleXlsx
{
    private static function colName($index)
    {
        $name = '';
        $index = (int)$index;
        while ($index >= 0) {
            $name = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26) - 1;
        }
        return $name;
    }

    private static function colIndex($cellRef)
    {
        if (!preg_match('/^([A-Z]+)/i', $cellRef, $m)) {
            return 0;
        }
        $letters = strtoupper($m[1]);
        $len = strlen($letters);
        $idx = 0;
        for ($i = 0; $i < $len; $i++) {
            $idx = $idx * 26 + (ord($letters[$i]) - 64);
        }
        return $idx - 1;
    }

    private static function xmlEsc($str)
    {
        return htmlspecialchars((string)$str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Stream file .xlsx langsung ke browser
     */
    public static function download($filename, $headers, $rows)
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            die('Gagal membuat file Excel (.xlsx).');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets>
</workbook>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>
  </fills>
  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
  </cellXfs>
</styleSheet>');

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        // Header row (style s="1")
        $sheetXml .= '<row r="1">';
        foreach (array_values($headers) as $cIdx => $hVal) {
            $ref = self::colName($cIdx) . '1';
            $sheetXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . self::xmlEsc($hVal) . '</t></is></c>';
        }
        $sheetXml .= '</row>';

        // Data rows
        $rowNum = 2;
        foreach ($rows as $row) {
            $sheetXml .= '<row r="' . $rowNum . '">';
            foreach (array_values($row) as $cIdx => $val) {
                $ref = self::colName($cIdx) . $rowNum;
                if (is_int($val) || is_float($val) || (is_string($val) && preg_match('/^-?\d+(\.\d+)?$/', $val) && strlen($val) < 12 && strpos($val, '0') !== 0)) {
                    $sheetXml .= '<c r="' . $ref . '"><v>' . $val . '</v></c>';
                } else {
                    $sheetXml .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . self::xmlEsc($val) . '</t></is></c>';
                }
            }
            $sheetXml .= '</row>';
            $rowNum++;
        }

        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($tmpFile));
        readfile($tmpFile);
        @unlink($tmpFile);
        exit;
    }

    /**
     * Baca file .xlsx atau .csv menjadi array baris [ [col0, col1, ...], ... ]
     */
    public static function parseFile($tmpPath, $originalName = '')
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            return self::parseCsv($tmpPath);
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath) !== true) {
            return self::parseCsv($tmpPath);
        }

        $sharedStrings = [];
        $ssXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXmlStr !== false) {
            $ssXml = @simplexml_load_string($ssXmlStr);
            if ($ssXml && isset($ssXml->si)) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $txt = '';
                        foreach ($si->r as $r) {
                            $txt .= (string)$r->t;
                        }
                        $sharedStrings[] = $txt;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXmlStr = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXmlStr === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (strpos($name, 'xl/worksheets/sheet') === 0 && substr($name, -4) === '.xml') {
                    $sheetXmlStr = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXmlStr === false) {
            return [];
        }

        $sheetXml = @simplexml_load_string($sheetXmlStr);
        if (!$sheetXml || !isset($sheetXml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $rowNode) {
            $rowArr = [];
            $maxCol = -1;
            foreach ($rowNode->c as $c) {
                $ref = (string)$c['r'];
                $colIdx = $ref !== '' ? self::colIndex($ref) : ($maxCol + 1);
                while ($maxCol + 1 < $colIdx) {
                    $maxCol++;
                    $rowArr[$maxCol] = '';
                }
                $type = (string)$c['t'];
                $val = '';
                if ($type === 's') {
                    $sIdx = (int)$c->v;
                    $val = isset($sharedStrings[$sIdx]) ? $sharedStrings[$sIdx] : '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($c->is->t) ? (string)$c->is->t : '';
                } else {
                    $val = isset($c->v) ? (string)$c->v : '';
                }
                $rowArr[$colIdx] = $val;
                $maxCol = $colIdx;
            }
            $rows[] = $rowArr;
        }
        return $rows;
    }

    /**
     * Konversi serial tanggal Excel (mis. 46000) atau string tanggal ke YYYY-MM-DD
     */
    public static function parseDate($val)
    {
        $v = trim((string)$val);
        if ($v === '') {
            return date('Y-m-d');
        }
        if (is_numeric($v) && (float)$v > 25000 && (float)$v < 80000) {
            $unix = ((int)$v - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
    }

    private static function parseCsv($tmpPath)
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($tmpPath));
        $lines = preg_split("/\r\n|\n|\r/", $content);
        if (empty($lines)) {
            return [];
        }
        $delim = (substr_count($lines[0], ';') > substr_count($lines[0], ',')) ? ';' : ',';
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = str_getcsv($line, $delim);
        }
        return $rows;
    }
}
