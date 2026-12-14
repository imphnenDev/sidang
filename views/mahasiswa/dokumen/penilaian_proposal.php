<?php
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$header           = $rekap['header'] ?? [];
$kriteria         = $rekap['kriteria'] ?? [];
$hasTotal         = !empty($rekap['has_total']);
$nilaiTotal       = $rekap['nilai_total'] ?? null;
$dewan            = $rekap['dewan'] ?? [];
$ketuaSidang      = $dewan[0] ?? ['nama' => '', 'nip' => ''];
$tanggalFormatted = DokumenSidangHelper::formatTanggalIndonesia($header['tanggal'] ?? null);

$namaMhs  = $mahasiswa['nama'] ?? ($header['nama'] ?? '');
$nimMhs   = $mahasiswa['nim'] ?? ($header['nim'] ?? '');
$judul    = $header['judul_proposal'] ?? '';

$backUrl  = $backUrl ?? (BASE_URL . '/mahasiswa/revisi-proposal');
$docTitle = 'Penilaian Proposal Skripsi - ' . $namaMhs;

$isDiterima = $hasTotal && ((float) $nilaiTotal >= 400);
$isDitolak  = $hasTotal && ((float) $nilaiTotal < 400);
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
    .f2-title {
        text-align: center;
        font-weight: 700;
        font-size: 11.5pt;
        margin-bottom: 14px;
    }
    .f2-title div {
        margin-bottom: 4px;
    }
    .f2-title span {
        text-decoration: underline;
    }
    .f2-meta {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
        font-size: 11pt;
    }
    .f2-meta td {
        padding: 2px 0;
        vertical-align: top;
    }
    .f2-meta td.lbl {
        width: 155px;
        font-weight: 700;
    }
    .f2-meta td.sep {
        width: 14px;
        font-weight: 700;
    }
    .f2-subhead {
        font-weight: 700;
        font-size: 11pt;
        margin: 6px 0 4px 0;
    }
    .f2-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
        margin-bottom: 8px;
    }
    .f2-table th,
    .f2-table td {
        border: 1px solid #000000;
        padding: 4px 6px;
        vertical-align: top;
    }
    .f2-table th {
        font-weight: 400;
        text-align: left;
    }
    .f2-table th.col-nilai {
        font-weight: 700;
        text-align: left;
    }
    .f2-table td.num {
        text-align: center;
    }
    .f2-notes {
        font-size: 10.5pt;
        margin: 0 0 12px 0;
        padding-left: 0;
        list-style: none;
    }
    .f2-notes li {
        display: flex;
        gap: 10px;
        margin-bottom: 2px;
        line-height: 1.35;
    }
    .f2-notes .note-no {
        min-width: 18px;
    }
    .f2-bottom {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8px;
    }
    .f2-bottom td {
        vertical-align: top;
    }
    .f2-ttd-col {
        width: 38%;
        font-size: 10.5pt;
        padding-right: 12px;
    }
    .f2-box-col {
        width: 62%;
    }
    .f2-note-box {
        border: 1px solid #000000;
        min-height: 145px;
        width: 100%;
        padding: 8px 10px;
        font-size: 9.5pt;
    }
    .f2-sign-space {
        height: 58px;
    }
    .f2-sign-name {
        display: inline-block;
        min-width: 175px;
        border-bottom: 1px dotted #000000;
        padding-bottom: 2px;
        font-weight: 400;
    }
</style>

<div class="doc-sheet">
    <?php $renderKopSurat(); ?>

    <div class="f2-title">
        <div><span>PENILAIAN PROPOSAL SKRIPSI</span></div>
        <div><span>JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</span></div>
    </div>

    <table class="f2-meta">
        <tr>
            <td class="lbl">Nama</td>
            <td class="sep">:</td>
            <td><?= $e($namaMhs) ?></td>
        </tr>
        <tr>
            <td class="lbl">NIM</td>
            <td class="sep">:</td>
            <td><?= $e($nimMhs) ?></td>
        </tr>
        <tr>
            <td class="lbl">JUDUL*</td>
            <td class="sep">:</td>
            <td><?= $e($judul) ?></td>
        </tr>
    </table>

    <div class="f2-subhead">KRITERIA PROPOSAL SKRIPSI</div>

    <table class="f2-table">
        <thead>
            <tr>
                <th style="width: 34px; text-align: center;">NO</th>
                <th style="width: 125px;">KRITERIA</th>
                <th>INDIKATOR PENILAIAN</th>
                <th style="width: 62px; text-align: center;">BOBOT</th>
                <th style="width: 62px; text-align: center;">SKOR</th>
                <th class="col-nilai" style="width: 72px; text-align: center;">NILAI</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($kriteria as $row): ?>
                <tr>
                    <td class="num"><?= $no++ ?></td>
                    <td><?= $e($row['nama']) ?></td>
                    <td><?= trim((string) ($row['deskripsi'] ?? '')) !== '' ? nl2br($e($row['deskripsi'])) : '-' ?></td>
                    <td class="num"><?= $e(DokumenSidangHelper::formatAngka($row['bobot'])) ?></td>
                    <td class="num"><?= $e(DokumenSidangHelper::formatAngka($row['skor'])) ?></td>
                    <td class="num"><?= $e(DokumenSidangHelper::formatAngka($row['nilai'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="5" style="text-align: center; padding: 4px 6px;">NILAI TOTAL</td>
                <td class="num" style="font-weight: 700;"><?= $hasTotal ? $e(DokumenSidangHelper::formatAngka($nilaiTotal)) : '' ?></td>
            </tr>
        </tbody>
    </table>

    <ul class="f2-notes">
        <li>
            <span class="note-no">1)</span>
            <span>Masing-masing kriteria diberi skor 1,2,4, dan 5 (1=sangat kurang, 2=kurang, 4=baik, 5=sangat baik) yang mencerminkan skor seluruh butir yang dinilai dalam masing-masing kriteria.</span>
        </li>
        <li>
            <span class="note-no">2)</span>
            <span>Nilai = Skor x Bobot; Nilai Total = N1+N2+N3+N4+N5</span>
        </li>
        <li>
            <span class="note-no">3)</span>
            <span>
                Hasil Penilaian :
                <?php if ($isDiterima): ?>
                    Nilai Total &ge; 400 ( Diterima ) ; <span style="text-decoration: line-through;">Nilai Total &lt; 400 ( Ditolak )</span>
                <?php elseif ($isDitolak): ?>
                    <span style="text-decoration: line-through;">Nilai Total &ge; 400 ( Diterima )</span> ; Nilai Total &lt; 400 ( Ditolak )
                <?php else: ?>
                    Nilai Total &ge; 400 ( Diterima ) ; Nilai Total &lt; 400 ( Ditolak )
                <?php endif; ?>
            </span>
        </li>
    </ul>

    <table class="f2-bottom">
        <tr>
            <td class="f2-ttd-col">
                <div style="margin-bottom: 8px;">* Coret yang tidak perlu</div>
                <div style="margin-bottom: 10px;">Depok, <?= $e($tanggalFormatted) ?></div>
                <div>Ketua Sidang</div>
                <div class="f2-sign-space"></div>
                <div>
                    <span class="f2-sign-name"><?= $e($ketuaSidang['nama'] ?? '') ?></span>
                </div>
                <div style="margin-top: 2px;">NIP. <?= $e($ketuaSidang['nip'] ?? '') ?></div>
            </td>
            <td class="f2-box-col">
                <div class="f2-note-box"></div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
