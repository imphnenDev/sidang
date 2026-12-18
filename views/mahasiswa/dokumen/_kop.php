<?php
/**
 * Partial kop surat resmi PNJ Jurusan TIK (tanpa kotak kode F2/F3/F5/F8/F9/F11)
 * dan toolbar cetak/simpan PDF (.no-print).
 *
 * Variabel yang diharapkan:
 * - $backUrl (string)
 * - $docTitle (string)
 */
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$backUrl  = $backUrl ?? (BASE_URL . '/mahasiswa');
$docTitle = $docTitle ?? 'Dokumen Sidang';
?>
<style>
    * {
        box-sizing: border-box;
    }
    html, body {
        margin: 0;
        padding: 0;
        background: #e2e8f0;
        color: #000000;
        font-family: "Times New Roman", Times, "Liberation Serif", Georgia, serif;
        font-size: 11.5pt;
        line-height: 1.38;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .doc-toolbar {
        max-width: 210mm;
        margin: 16px auto 0;
        padding: 10px 14px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        font-size: 13px;
    }
    .doc-toolbar a.btn-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        text-decoration: none;
        font-weight: 600;
    }
    .doc-toolbar a.btn-back:hover {
        background: #f8fafc;
    }
    .doc-toolbar button.btn-print {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 16px;
        border-radius: 6px;
        border: none;
        background: #004684;
        color: #ffffff;
        font-weight: 600;
        cursor: pointer;
    }
    .doc-toolbar button.btn-print:hover {
        background: #003566;
    }
    .doc-sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 14px auto 28px;
        padding: 14mm 18mm 14mm 18mm;
        background: #ffffff;
        box-shadow: 0 6px 24px rgba(15, 23, 42, 0.14);
    }
    .kop-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 4px;
    }
    .kop-table td {
        vertical-align: middle;
        padding: 0;
    }
    .kop-logo-cell {
        width: 112px;
        text-align: left;
    }
    .kop-logo-cell img {
        width: 104px;
        height: 104px;
        object-fit: contain;
        display: block;
    }
    .kop-text-cell {
        text-align: center;
        font-family: "Times New Roman", Times, "Liberation Serif", Georgia, serif;
        line-height: 1.22;
    }
    .kop-spacer-cell {
        width: 112px;
    }
    .kop-line-1 {
        font-size: 11pt;
        font-weight: 400;
        letter-spacing: 0.1px;
    }
    .kop-line-2 {
        font-size: 11pt;
        font-weight: 400;
    }
    .kop-line-3 {
        font-size: 11.5pt;
        font-weight: 700;
        margin-bottom: 4px;
    }
    .kop-addr {
        font-size: 9.5pt;
        line-height: 1.25;
    }
    .kop-addr a {
        color: #000000;
        text-decoration: underline;
    }
    .kop-divider {
        border: 0;
        border-top: 3.5px solid #000000;
        margin: 6px 0 16px 0;
    }
    @page {
        size: A4 portrait;
        margin: 12mm 16mm;
    }
    @media print {
        html, body {
            background: #ffffff;
        }
        .no-print {
            display: none !important;
        }
        .doc-sheet {
            width: auto;
            min-height: auto;
            margin: 0;
            padding: 0;
            box-shadow: none;
        }
    }
</style>

<div class="doc-toolbar no-print">
    <a href="<?= $e($backUrl) ?>" class="btn-back">&larr; Kembali</a>
    <div style="font-weight: 600; color: #0f172a;"><?= $e($docTitle) ?></div>
    <button type="button" class="btn-print" onclick="window.print()">Download / Cetak PDF</button>
</div>
<?php
$renderKopSurat = static function () use ($e): void {
    ?>
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                <img src="<?= $e(BASE_URL) ?>/assets/img/logoPNJ.png" alt="Logo PNJ">
            </td>
            <td class="kop-text-cell">
                <div class="kop-line-1">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</div>
                <div class="kop-line-2">POLITEKNIK NEGERI JAKARTA</div>
                <div class="kop-line-3">JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</div>
                <div class="kop-addr">Jl. Prof.DR.G.A. Siwabessy, Kampus UI, Depok 16425</div>
                <div class="kop-addr">Telp. (021) 91274097, Fax (021) 7863531</div>
                <div class="kop-addr">Laman : <span style="text-decoration: underline;">http://www.pnj.ac.id</span>, e-mail:tik@pnj.ac.id</div>
            </td>
            <td class="kop-spacer-cell"></td>
        </tr>
    </table>
    <hr class="kop-divider">
    <?php
};
