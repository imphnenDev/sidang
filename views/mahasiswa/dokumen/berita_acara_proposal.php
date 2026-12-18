<?php
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$header  = $rekap['header'] ?? [];
$dewan   = $rekap['dewan'] ?? [];
$tglPart = DokumenSidangHelper::parseBagianTanggal($header['tanggal'] ?? null);

$namaMhs    = $mahasiswa['nama'] ?? ($header['nama'] ?? '');
$nimMhs     = $mahasiswa['nim'] ?? ($header['nim'] ?? '');
$judul      = $header['judul_proposal'] ?? '';
$prodiHtml  = DokumenSidangHelper::renderProdiChoices($header, $mahasiswa);

$penguji1   = $dewan[0] ?? ['nama' => '', 'nip' => ''];
$penguji2   = $dewan[1] ?? ['nama' => '', 'nip' => ''];
$penguji3   = $dewan[2] ?? ['nama' => '', 'nip' => ''];
$pembimbing = $dewan[3] ?? ['nama' => '', 'nip' => ''];

$backUrl  = $backUrl ?? (BASE_URL . '/mahasiswa/revisi-proposal');
$docTitle = 'Berita Acara Proposal Skripsi - ' . $namaMhs;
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
    .f3-title {
        text-align: center;
        font-weight: 700;
        font-size: 12.5pt;
        text-decoration: underline;
        margin: 4px 0 18px 0;
    }
    .f3-intro {
        font-size: 11pt;
        line-height: 1.7;
        margin-bottom: 18px;
        text-align: justify;
    }
    .f3-fill {
        display: inline-block;
        border-bottom: 1px dotted #000000;
        padding: 0 6px;
        min-width: 60px;
        text-align: center;
    }
    .f3-meta {
        width: 100%;
        border-collapse: collapse;
        font-size: 11pt;
        margin-bottom: 24px;
    }
    .f3-meta td {
        padding: 4px 0;
        vertical-align: top;
    }
    .f3-meta td.lbl {
        width: 195px;
    }
    .f3-meta td.sep {
        width: 14px;
    }
    .f3-pelaksana-title {
        font-size: 11pt;
        margin-bottom: 12px;
    }
    .f3-pelaksana {
        width: 100%;
        border-collapse: collapse;
        font-size: 11pt;
        margin-bottom: 42px;
    }
    .f3-pelaksana td {
        padding: 7px 0;
        vertical-align: bottom;
    }
    .f3-pelaksana td.role {
        width: 165px;
    }
    .f3-pelaksana td.sep {
        width: 14px;
    }
    .f3-pelaksana td.nama {
        width: 240px;
        padding-right: 10px;
    }
    .f3-pelaksana .nama-line {
        border-bottom: 1px dotted #000000;
        padding-bottom: 1px;
        min-height: 18px;
    }
    .f3-pelaksana td.ttd {
        white-space: nowrap;
    }
    .f3-pelaksana .ttd-line {
        display: inline-block;
        width: 135px;
        border-bottom: 1px dotted #000000;
        margin-left: 4px;
    }
    .f3-depok {
        margin-left: 42%;
        font-size: 11pt;
        margin-bottom: 12px;
    }
    .f3-sign-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11pt;
    }
    .f3-sign-table td {
        width: 50%;
        vertical-align: top;
    }
    .f3-sign-table td.right-col {
        padding-left: 16%;
    }
    .f3-sign-space {
        height: 68px;
    }
    .f3-sign-name {
        display: inline-block;
        min-width: 195px;
        border-bottom: 1px dotted #000000;
        padding-bottom: 2px;
    }
</style>

<div class="doc-sheet">
    <?php $renderKopSurat(); ?>

    <div class="f3-title">BERITA ACARA PROPOSAL SKRIPSI</div>

    <div class="f3-intro">
        Pada hari ini <span class="f3-fill" style="min-width: 105px;"><?= $e($tglPart['hari']) ?></span>,
        tanggal <span class="f3-fill" style="min-width: 50px;"><?= $e($tglPart['tanggal']) ?></span>,
        bulan <span class="f3-fill" style="min-width: 125px;"><?= $e($tglPart['bulan']) ?></span>,
        tahun <span class="f3-fill" style="min-width: 75px;"><?= $e($tglPart['tahun']) ?></span>,
        telah diadakan penilaian proposal skripsi untuk saudara :
    </div>

    <table class="f3-meta">
        <tr>
            <td class="lbl">Nama mahasiswa</td>
            <td class="sep">:</td>
            <td><?= $e($namaMhs) ?></td>
        </tr>
        <tr>
            <td class="lbl">Nomor Induk Mahasiswa</td>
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
    </table>

    <div class="f3-pelaksana-title">Bertindak sebagai pelaksana :</div>

    <table class="f3-pelaksana">
        <?php
            $renderApprovalCell = static function ($anggota) use ($e) {
                if (!empty($anggota['approved'])) {
                    $waktu = !empty($anggota['waktu_approval']) ? ' (' . $e($anggota['waktu_approval']) . ')' : '';
                    return '<span style="font-size: 9pt; font-weight: 700;">Disetujui Digital' . $waktu . '</span>';
                }
                return 'Tanda tangan <span class="ttd-line"></span>';
            };
        ?>
        <tr>
            <td class="role">1. Ketua / Penguji &ndash; 1</td>
            <td class="sep">:</td>
            <td class="nama"><div class="nama-line"><?= $e($penguji1['nama'] ?? '') ?></div></td>
            <td class="ttd"><?= $renderApprovalCell($penguji1) ?></td>
        </tr>
        <tr>
            <td class="role">2. Penguji &ndash; 2</td>
            <td class="sep">:</td>
            <td class="nama"><div class="nama-line"><?= $e($penguji2['nama'] ?? '') ?></div></td>
            <td class="ttd"><?= $renderApprovalCell($penguji2) ?></td>
        </tr>
        <tr>
            <td class="role">3. Penguji &ndash; 3</td>
            <td class="sep">:</td>
            <td class="nama"><div class="nama-line"><?= $e($penguji3['nama'] ?? '') ?></div></td>
            <td class="ttd"><?= $renderApprovalCell($penguji3) ?></td>
        </tr>
        <tr>
            <td class="role">4. Pembimbing &ndash;1</td>
            <td class="sep">:</td>
            <td class="nama"><div class="nama-line"><?= $e($pembimbing['nama'] ?? '') ?></div></td>
            <td class="ttd">Tanda tangan <span class="ttd-line"></span></td>
        </tr>
    </table>

    <?php
        $catatanApprovalList = [];
        foreach ([['Ketua / Penguji 1', $penguji1], ['Penguji 2', $penguji2], ['Penguji 3', $penguji3]] as [$labelP, $dataP]) {
            $catP = trim((string) ($dataP['catatan_approval'] ?? ''));
            if ($catP !== '') {
                $catatanApprovalList[] = ['label' => $labelP, 'nama' => $dataP['nama'] ?? '', 'catatan' => $catP];
            }
        }
    ?>
    <?php if (!empty($catatanApprovalList)): ?>
        <div style="margin-top: 12px; font-size: 10pt;">
            <div style="font-weight: 700; margin-bottom: 4px;">Catatan Approval Dewan Penguji :</div>
            <ul style="margin: 0; padding-left: 18px;">
                <?php foreach ($catatanApprovalList as $catItem): ?>
                    <li><strong><?= $e($catItem['label']) ?> (<?= $e($catItem['nama']) ?>):</strong> <?= nl2br($e($catItem['catatan'])) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="f3-depok">
        Depok, <?= $e($tglPart['lengkap']) ?>
    </div>

    <table class="f3-sign-table">
        <tr>
            <td>
                <div>Mahasiswa Ybs,</div>
                <div class="f3-sign-space"></div>
                <div><span class="f3-sign-name"><?= $e($namaMhs) ?></span></div>
                <div style="margin-top: 2px;">NIM. <?= $e($nimMhs) ?></div>
            </td>
            <td class="right-col">
                <div>Ketua Sidang,</div>
                <div class="f3-sign-space"></div>
                <div><span class="f3-sign-name"><?= $e($penguji1['nama'] ?? '') ?></span></div>
                <div style="margin-top: 2px;">NIP. <?= $e($penguji1['nip'] ?? '') ?></div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
