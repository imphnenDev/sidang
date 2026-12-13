<?php
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$header  = $rekap['header'] ?? [];
$np      = $rekap['nilai_penguji'] ?? [];
$nb      = $rekap['nilai_pembimbing'] ?? null;
$ns      = $rekap['nilai_akhir'] ?? null;
$grade   = $rekap['grade'] ?? ['angka_mutu' => '-', 'huruf_mutu' => '-', 'predikat' => '-'];
$dewan   = $rekap['dewan'] ?? [];

$ketuaSidang      = $dewan[0] ?? ['nama' => '', 'nip' => ''];
$pembimbing       = $dewan[3] ?? ['nama' => '', 'nip' => ''];
$tanggalFormatted = DokumenSidangHelper::formatTanggalIndonesia($header['tanggal'] ?? null);

$namaMhs   = $mahasiswa['nama'] ?? ($header['nama'] ?? '');
$nimMhs    = $mahasiswa['nim'] ?? ($header['nim'] ?? '');
$judul     = $header['judul_skripsi'] ?? '';
$prodiHtml = DokumenSidangHelper::renderProdiChoices($header, $mahasiswa);

$backUrl  = $backUrl ?? (BASE_URL . '/mahasiswa/revisi-skripsi');
$docTitle = 'Rekapitulasi Nilai Sidang Skripsi - ' . $namaMhs;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($docTitle) ?></title>
</head>
<body>
<?php require __DIR__ . '/_kop.php'; ?>
<style>
    .f8-title {
        text-align: center;
        font-weight: 700;
        font-size: 12pt;
        text-decoration: underline;
        margin: 4px 0 20px 0;
    }
    .f8-meta {
        width: 100%;
        border-collapse: collapse;
        font-size: 11pt;
        margin-bottom: 24px;
    }
    .f8-meta td {
        padding: 3px 0;
        vertical-align: top;
    }
    .f8-meta td.lbl {
        width: 155px;
    }
    .f8-meta td.sep {
        width: 16px;
    }
    .f8-meta tr.pembimbing-row td {
        padding-top: 14px;
    }
    .f8-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
        margin-bottom: 32px;
    }
    .f8-table th,
    .f8-table td {
        border: 1px solid #000000;
        padding: 6px 8px;
        vertical-align: middle;
    }
    .f8-table thead th {
        font-weight: 700;
        text-align: center;
    }
    .f8-table .sub-head th {
        vertical-align: top;
        text-align: center;
    }
    .f8-table .sub-head th.left-align {
        text-align: left;
    }
    .f8-table .val-row td {
        height: 44px;
        text-align: center;
        font-size: 11pt;
    }
    .f8-table .ns-formula-cell {
        text-align: center;
        font-weight: 700;
        font-size: 10.5pt;
        padding: 14px 8px;
    }
    .f8-table .mutu-head {
        text-align: center;
        font-weight: 400;
        font-size: 10.5pt;
        padding: 4px 6px;
    }
    .f8-table .mutu-val {
        height: 46px;
        text-align: center;
        font-weight: 700;
        font-size: 11.5pt;
    }
    .f8-sign {
        font-size: 11pt;
        margin-top: 8px;
    }
    .f8-sign-space {
        height: 64px;
    }
    .f8-sign-name {
        display: inline-block;
        min-width: 215px;
        border-bottom: 1px dotted #000000;
        padding-bottom: 2px;
    }
</style>

<div class="doc-sheet">
    <?php $renderKopSurat(); ?>

    <div class="f8-title">REKAPITULASI NILAI SIDANG SKRIPSI</div>

    <table class="f8-meta">
        <tr>
            <td class="lbl">Nama Mahasiswa</td>
            <td class="sep">:</td>
            <td><?= $e($namaMhs) ?></td>
        </tr>
        <tr>
            <td class="lbl">NIM</td>
            <td class="sep">:</td>
            <td><?= $e($nimMhs) ?></td>
        </tr>
        <tr>
            <td class="lbl">Program Studi</td>
            <td class="sep">:</td>
            <td><?= $prodiHtml ?></td>
        </tr>
        <tr>
            <td class="lbl">Judul skripsi</td>
            <td class="sep">:</td>
            <td><?= $e($judul) ?></td>
        </tr>
        <tr class="pembimbing-row">
            <td class="lbl" style="padding-left: 12px;">Pembimbing</td>
            <td class="sep">:</td>
            <td><?= $e($pembimbing['nama'] ?? '') ?></td>
        </tr>
    </table>

    <table class="f8-table">
        <thead>
            <tr>
                <th colspan="4">NILAI PENGUJI</th>
                <th colspan="3">NILAI PEMBIMBING</th>
            </tr>
            <tr class="sub-head">
                <th style="width: 11%;">1</th>
                <th style="width: 11%;">2</th>
                <th style="width: 11%;">3</th>
                <th class="left-align" style="width: 20%;">Nilai<br>Rata-rata, NRP</th>
                <th style="width: 10%;">1</th>
                <th style="width: 10%;">2</th>
                <th class="left-align" style="width: 27%;">Nilai Rata-rata, NRB</th>
            </tr>
        </thead>
        <tbody>
            <tr class="val-row">
                <td><?= $e(DokumenSidangHelper::formatAngka($np['penguji_1'] ?? null)) ?></td>
                <td><?= $e(DokumenSidangHelper::formatAngka($np['penguji_2'] ?? null)) ?></td>
                <td><?= $e(DokumenSidangHelper::formatAngka($np['penguji_3'] ?? null)) ?></td>
                <td><strong><?= $e(DokumenSidangHelper::formatAngka($np['nrp'] ?? null)) ?></strong></td>
                <td><?= $e(DokumenSidangHelper::formatAngka($nb)) ?></td>
                <td>-</td>
                <td><strong><?= $e(DokumenSidangHelper::formatAngka($nb)) ?></strong></td>
            </tr>
            <tr>
                <td colspan="5" rowspan="2" class="ns-formula-cell">
                    <div>NILAI SKRIPSI, NS = ( NRB + 2 NRP ) / 3</div>
                    <?php if ($ns !== null): ?>
                        <div style="margin-top: 6px; font-size: 11.5pt;">NS = <?= $e(DokumenSidangHelper::formatAngka($ns)) ?></div>
                    <?php endif; ?>
                </td>
                <td class="mutu-head">Angka Mutu</td>
                <td class="mutu-head">Huruf Mutu</td>
            </tr>
            <tr>
                <td class="mutu-val"><?= $e($grade['angka_mutu'] ?? '-') ?></td>
                <td class="mutu-val"><?= $e($grade['huruf_mutu'] ?? '-') ?></td>
            </tr>
        </tbody>
    </table>

    <div class="f8-sign">
        <div>Depok, <?= $e($tanggalFormatted) ?></div>
        <div>Ketua Sidang,</div>
        <div class="f8-sign-space"></div>
        <div><span class="f8-sign-name"><?= $e($ketuaSidang['nama'] ?? '') ?></span></div>
        <div style="margin-top: 2px;">NIP. <?= $e($ketuaSidang['nip'] ?? '') ?></div>
    </div>
</div>
</body>
</html>
