<?php
/**
 * core/ExcelHelper.php
 * Helper untuk Export, Template, dan Import Excel (SpreadsheetML / CSV)
 * Mendukung format string murni sehingga angka NIM, NIP, dan No HP tidak berubah menjadi scientific notation.
 */

class ExcelHelper
{
    /**
     * Download file Excel (.xls SpreadsheetML)
     */
    public static function exportXml(string $filename, string $sheetTitle, array $headers, array $rows): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0, no-cache, must-revalidate, proxy-revalidate');
            header('Pragma: public');
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
  <Author>Sistem SIDANG TIK PNJ</Author>
  <Created><?= date('Y-m-d\TH:i:s\Z') ?></Created>
 </DocumentProperties>
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Borders/>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <Interior/>
   <NumberFormat/>
   <Protection/>
  </Style>
  <Style ss:ID="Header">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>
   <Interior ss:Color="#004684" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="CellText">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <NumberFormat ss:Format="@"/>
  </Style>
  <Style ss:ID="CellCenter">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <NumberFormat ss:Format="@"/>
  </Style>
  <Style ss:ID="SampleCell">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#64748B" ss:Italic="1"/>
   <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
   <NumberFormat ss:Format="@"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="<?= htmlspecialchars(substr($sheetTitle, 0, 31)) ?>">
  <Table ss:DefaultRowHeight="22">
   <!-- Header Row -->
   <Row ss:Height="26">
    <?php foreach ($headers as $h): ?>
     <Cell ss:StyleID="Header"><Data ss:Type="String"><?= htmlspecialchars((string) $h) ?></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <!-- Data Rows -->
   <?php foreach ($rows as $row): ?>
   <Row ss:Height="22">
    <?php foreach ($row as $val): ?>
     <Cell ss:StyleID="CellText"><Data ss:Type="String"><?= htmlspecialchars((string) $val) ?></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <?php endforeach; ?>
  </Table>
  <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
   <FreezePanes/>
   <FrozenNoSplit/>
   <SplitPane>1</SplitPane>
   <SplitPaneRow>1</SplitPaneRow>
   <TopRowBottomPane>1</TopRowBottomPane>
  </WorksheetOptions>
 </Worksheet>
</Workbook>
        <?php
        exit;
    }

    /**
     * Download Template Excel (.xls) — hanya header + baris kosong, tanpa data contoh
     */
    public static function exportTemplate(string $filename, string $sheetTitle, array $headers, int $emptyRows = 20): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0, no-cache, must-revalidate, proxy-revalidate');
            header('Pragma: public');
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        ?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
  <Author>Sistem SIDANG TIK PNJ</Author>
 </DocumentProperties>
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
  </Style>
  <Style ss:ID="Header">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="11" ss:Color="#FFFFFF" ss:Bold="1"/>
   <Interior ss:Color="#004684" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="InputCell">
   <Alignment ss:Vertical="Center"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/>
   </Borders>
   <Font ss:FontName="Segoe UI" ss:Size="10" ss:Color="#1E293B"/>
   <NumberFormat ss:Format="@"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="<?= htmlspecialchars(substr($sheetTitle, 0, 31)) ?>">
  <Table ss:DefaultRowHeight="22">
   <!-- Header Row -->
   <Row ss:Height="26">
    <?php foreach ($headers as $h): ?>
     <Cell ss:StyleID="Header"><Data ss:Type="String"><?= htmlspecialchars((string) $h) ?></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <!-- Empty rows for user input -->
   <?php for ($i = 0; $i < $emptyRows; $i++): ?>
   <Row ss:Height="22">
    <?php foreach ($headers as $h): ?>
     <Cell ss:StyleID="InputCell"><Data ss:Type="String"></Data></Cell>
    <?php endforeach; ?>
   </Row>
   <?php endfor; ?>
  </Table>
 </Worksheet>
</Workbook>
        <?php
        exit;
    }

    /**
     * Membaca file yang di-upload (Mendukung .xlsx, XML Spreadsheet .xls, dan .csv)
     * Mengembalikan array baris asosiatif berdasarkan header kolom.
     */
    public static function parseUploadedFile(string $filePath): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new Exception("File tidak dapat dibaca atau tidak ditemukan.");
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new Exception("Gagal membaca file yang diunggah.");
        }

        if (strpos($content, 'urn:schemas-microsoft-com:office:spreadsheet') !== false) {
            return self::parseXmlSpreadsheet($content);
        }

        if (substr($content, 0, 2) === 'PK') {
            return self::parseXlsx($content);
        }

        if (substr($content, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
            throw new Exception("File .xls biner tidak didukung. Simpan sebagai .xlsx atau gunakan template .xls dari aplikasi.");
        }

        return self::parseCsv($filePath);
    }

    /**
     * Parser file Excel .xlsx
     */
    private static function parseXlsx(string $content): array
    {
        try {
            $workbook = self::readArchiveXml($content, 'xl/workbook.xml');
            $relationships = self::readArchiveXml($content, 'xl/_rels/workbook.xml.rels');
        } catch (Throwable $e) {
            throw new Exception("Format file Excel .xlsx tidak valid.");
        }

        $workbook->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $sheets = $workbook->xpath('//x:sheets/x:sheet');
        if (empty($sheets)) {
            return [];
        }

        $relationshipId = (string) $sheets[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $relationships->registerXPathNamespace('p', 'http://schemas.openxmlformats.org/package/2006/relationships');
        $relationshipNodes = $relationships->xpath('//p:Relationship');
        $sheetPath = '';
        foreach ($relationshipNodes as $relationship) {
            if ((string) $relationship['Id'] === $relationshipId) {
                $target = (string) $relationship['Target'];
                $sheetPath = strpos($target, '/') === 0
                    ? ltrim($target, '/')
                    : 'xl/' . ltrim($target, '/');
                break;
            }
        }

        if ($sheetPath === '' || strpos($sheetPath, '..') !== false) {
            throw new Exception("Worksheet pertama pada file Excel tidak ditemukan.");
        }

        try {
            $worksheet = self::readArchiveXml($content, $sheetPath);
        } catch (Throwable $e) {
            throw new Exception("Worksheet pertama pada file Excel tidak dapat dibaca.");
        }

        $sharedStrings = [];
        if (self::readZipEntry($content, 'xl/sharedStrings.xml') !== null) {
            $sharedStringXml = self::readArchiveXml($content, 'xl/sharedStrings.xml');
            $sharedStringXml->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            foreach ($sharedStringXml->xpath('//x:si') as $item) {
                $item->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $parts = $item->xpath('.//x:t');
                $sharedStrings[] = implode('', array_map('strval', $parts));
            }
        }

        $worksheet->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xmlRows = $worksheet->xpath('//x:sheetData/x:row');
        $rawRows = [];
        $dateColumns = [];
        foreach ($xmlRows as $xmlRow) {
            $xmlRow->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $rowValues = [];
            $nextColumn = 0;
            foreach ($xmlRow->xpath('x:c') as $cell) {
                $cell->registerXPathNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $reference = (string) $cell['r'];
                $columnLetters = preg_replace('/[0-9]/', '', $reference);
                $columnIndex = 0;
                if ($columnLetters !== '') {
                    foreach (str_split(strtoupper($columnLetters)) as $letter) {
                        $columnIndex = ($columnIndex * 26) + ord($letter) - ord('A') + 1;
                    }
                    $columnIndex--;
                } else {
                    $columnIndex = $nextColumn;
                }
                $nextColumn = $columnIndex + 1;

                $type = (string) $cell['t'];
                $valueNodes = $cell->xpath('x:v');
                $value = !empty($valueNodes) ? (string) $valueNodes[0] : '';
                if ($type === 's') {
                    $value = $sharedStrings[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $textNodes = $cell->xpath('.//x:is//x:t');
                    $value = implode('', array_map('strval', $textNodes));
                }
                if (empty($rawRows)) {
                    $header = strtolower(trim($value));
                    if (strpos($header, 'tanggal') !== false || strpos($header, 'date') !== false) {
                        $dateColumns[$columnIndex] = true;
                    }
                } elseif (isset($dateColumns[$columnIndex]) && is_numeric($value)) {
                    $value = self::excelSerialToDate($value);
                }
                $rowValues[$columnIndex] = trim($value);
            }

            if (!empty(array_filter($rowValues, fn($value) => $value !== ''))) {
                ksort($rowValues);
                $rawRows[] = array_replace(array_fill(0, max(array_keys($rowValues)) + 1, ''), $rowValues);
            }
        }

        return self::rowsToAssociative($rawRows);
    }

    private static function excelSerialToDate(string $value): string
    {
        $days = (int) floor((float) $value);
        if ($days < 1 || $days > 2958465) {
            return $value;
        }

        $baseDate = new DateTimeImmutable($days < 60 ? '1899-12-31' : '1899-12-30');
        return $baseDate->modify('+' . $days . ' days')->format('Y-m-d');
    }

    private static function readArchiveXml(string $content, string $path): SimpleXMLElement
    {
        $entry = self::readZipEntry($content, $path);
        if ($entry === null) {
            throw new Exception("Berkas {$path} tidak ditemukan di dalam Excel.");
        }

        $xml = @simplexml_load_string($entry, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new Exception("Berkas {$path} di dalam Excel tidak valid.");
        }

        return $xml;
    }

    private static function readZipEntry(string $content, string $entryName): ?string
    {
        $endOffset = strrpos($content, "PK\x05\x06");
        if ($endOffset === false || $endOffset + 22 > strlen($content)) {
            throw new Exception("Arsip Excel .xlsx tidak valid.");
        }

        $endRecord = unpack('vdisk/vdirectoryDisk/vdiskEntries/vtotalEntries/VdirectorySize/VdirectoryOffset/vcommentLength', substr($content, $endOffset + 4, 18));
        if ($endRecord['totalEntries'] === 0xFFFF
            || $endRecord['directoryOffset'] === 0xFFFFFFFF
            || $endRecord['directorySize'] === 0xFFFFFFFF
            || $endRecord['disk'] !== 0
            || $endRecord['directoryDisk'] !== 0
            || $endRecord['diskEntries'] !== $endRecord['totalEntries']
            || $endOffset + 22 + $endRecord['commentLength'] !== strlen($content)
            || $endRecord['directoryOffset'] + $endRecord['directorySize'] > $endOffset) {
            throw new Exception("Format arsip Excel .xlsx tidak didukung atau tidak valid.");
        }

        $offset = $endRecord['directoryOffset'];
        $directoryEnd = $offset + $endRecord['directorySize'];
        for ($i = 0; $i < $endRecord['totalEntries']; $i++) {
            if ($offset + 46 > $directoryEnd || substr($content, $offset, 4) !== "PK\x01\x02") {
                throw new Exception("Direktori arsip Excel .xlsx tidak valid.");
            }

            $header = unpack('vversionMade/vversionNeeded/vflags/vmethod/vmodifiedTime/vmodifiedDate/Vcrc/VcompressedSize/VuncompressedSize/vnameLength/vextraLength/vcommentLength/vdiskStart/vinternalAttributes/VexternalAttributes/VlocalOffset', substr($content, $offset + 4, 42));
            $nameOffset = $offset + 46;
            $name = str_replace('\\', '/', substr($content, $nameOffset, $header['nameLength']));
            $offset = $nameOffset + $header['nameLength'] + $header['extraLength'] + $header['commentLength'];
            if ($offset > $directoryEnd) {
                throw new Exception("Direktori arsip Excel .xlsx tidak valid.");
            }

            if ($name !== $entryName) {
                continue;
            }

            if (($header['flags'] & 1) !== 0 || $header['uncompressedSize'] > 67108864) {
                throw new Exception("Entri Excel .xlsx terenkripsi atau terlalu besar.");
            }

            $localOffset = $header['localOffset'];
            if ($localOffset + 30 > strlen($content) || substr($content, $localOffset, 4) !== "PK\x03\x04") {
                throw new Exception("Entri {$entryName} di dalam Excel tidak valid.");
            }
            $localHeader = unpack('vversionNeeded/vflags/vmethod/vmodifiedTime/vmodifiedDate/Vcrc/VcompressedSize/VuncompressedSize/vnameLength/vextraLength', substr($content, $localOffset + 4, 26));
            $dataOffset = $localOffset + 30 + $localHeader['nameLength'] + $localHeader['extraLength'];
            if ($dataOffset + $header['compressedSize'] > strlen($content)) {
                throw new Exception("Entri {$entryName} di dalam Excel terpotong.");
            }

            $compressed = substr($content, $dataOffset, $header['compressedSize']);
            if ($header['method'] === 0) {
                $data = $compressed;
            } elseif ($header['method'] === 8) {
                $data = gzinflate($compressed);
            } else {
                throw new Exception("Metode kompresi Excel .xlsx tidak didukung.");
            }

            if ($data === false
                || strlen($data) !== $header['uncompressedSize']
                || sprintf('%u', crc32($data)) !== (string) $header['crc']) {
                throw new Exception("Entri {$entryName} di dalam Excel tidak dapat didekompresi.");
            }

            return $data;
        }

        return null;
    }

    private static function rowsToAssociative(array $rawRows): array
    {
        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map('strtolower', array_map('trim', $rawRows[0]));
        $result = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $assoc = [];
            foreach ($headers as $index => $header) {
                $assoc[$header] = $rawRows[$i][$index] ?? '';
            }
            $result[] = $assoc;
        }

        return $result;
    }

    /**
     * Parser XML Spreadsheet
     */
    private static function parseXmlSpreadsheet(string $xmlContent): array
    {
        $xml = @simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml === false) {
            throw new Exception("Format file XML Spreadsheet tidak valid.");
        }

        $ssNs = 'urn:schemas-microsoft-com:office:spreadsheet';
        // Daftarkan namespace ss
        $xml->registerXPathNamespace('ss', $ssNs);
        $tables = $xml->xpath('//ss:Worksheet[1]//ss:Table');

        if (empty($tables)) {
            return [];
        }

        $table = $tables[0];
        $table->registerXPathNamespace('ss', $ssNs);
        $xmlRows = $table->xpath('ss:Row');

        if (empty($xmlRows)) {
            return [];
        }

        $rawRows = [];
        foreach ($xmlRows as $r) {
            $r->registerXPathNamespace('ss', $ssNs);
            $cells = $r->xpath('ss:Cell');
            $rowVals = [];
            $colIdx = 0;
            foreach ($cells as $c) {
                $cellAttrs = $c->attributes($ssNs);
                if (isset($cellAttrs['Index'])) {
                    $targetIdx = max(0, ((int) $cellAttrs['Index']) - 1);
                    while ($colIdx < $targetIdx) {
                        $rowVals[$colIdx] = '';
                        $colIdx++;
                    }
                }
                $c->registerXPathNamespace('ss', $ssNs);
                $data = $c->xpath('ss:Data');
                $val = !empty($data) ? trim((string) $data[0]) : '';
                if (!empty($data)) {
                    $dataAttrs = $data[0]->attributes($ssNs);
                    $dataType = (string) ($dataAttrs['Type'] ?? '');
                    if ($dataType === 'DateTime' && preg_match('/^(\d{4}-\d{2}-\d{2})T/', $val, $dm)) {
                        $val = $dm[1];
                    }
                }
                $rowVals[$colIdx] = $val;
                $colIdx++;
            }
            if (!empty(array_filter($rowVals, fn($v) => $v !== ''))) {
                $rawRows[] = $rowVals;
            }
        }

        return self::rowsToAssociative($rawRows);
    }

    /**
     * Parser CSV (Otomatis mendeteksi pemisah koma vs titik koma)
     */
    private static function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new Exception("Gagal membuka file CSV.");
        }

        // Baca baris pertama untuk deteksi delimiter
        $firstLine = fgets($handle);
        rewind($handle);

        $delimiter = is_string($firstLine) && substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        // Lewati BOM UTF-8 jika ada
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $rawRows = [];
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $cleaned = array_map('trim', $row);
            if (!empty(array_filter($cleaned, fn($v) => $v !== ''))) {
                $rawRows[] = $cleaned;
            }
        }
        fclose($handle);

        return self::rowsToAssociative($rawRows);
    }
}
