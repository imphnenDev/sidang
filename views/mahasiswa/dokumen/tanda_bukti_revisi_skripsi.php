<?php
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$header      = $rekap['header'] ?? [];
$dewan       = $rekap['dewan'] ?? [];
$persetujuan = $rekap['persetujuan_revisi'] ?? ['detail' => [], 'tanggal_terakhir' => null];
$detailRev   = $persetujuan['detail'] ?? [];

$penguji1   = $dewan[0] ?? ['nama' => '', 'nip' => ''];
$penguji2   = $dewan[1] ?? ['nama' => '', 'nip' => ''];
$penguji3   = $dewan[2] ?? ['nama' => '', 'nip' => ''];
$pembimbing = $dewan[3] ?? ['nama' => '', 'nip' => ''];

$namaMhs   = $mahasiswa['nama'] ?? ($header['nama'] ?? '');
$nimMhs    = $mahasiswa['nim'] ?? ($header['nim'] ?? '');
$judul     = $header['judul_skripsi'] ?? '';
$prodiHtml = DokumenSidangHelper::renderProdiChoices($header, $mahasiswa, ' / ');

$tanggalDokumen = DokumenSidangHelper::formatTanggalIndonesia(
    $persetujuan['tanggal_terakhir'] ?? ($header['tanggal'] ?? null)
);

$formatKetRevisi = static function (string $slot) use ($detailRev): string {
    $info = $detailRev[$slot] ?? null;
    if (empty($info['diterima'])) {
        return '';
    }
    $tgl = !empty($info['tanggal']) ? DokumenSidangHelper::formatTanggalIndonesia($info['tanggal']) : '';
    return $tgl !== '' && $tgl !== '-' ? ('Diterima, ' . $tgl) : 'Diterima';
};

$backUrl  = $backUrl ?? (BASE_URL . '/mahasiswa/revisi-skripsi');
$docTitle = 'Lembar Tanda Bukti Revisi Skripsi - ' . $namaMhs;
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
    .f11-title {
        text-align: center;
        font-family: "Times New Roman", Times, "Liberation Serif", Georgia, serif;
        font-weight: 700;
        font-size: 12.5pt;
        margin: 8px 0 26px 0;
        line-height: 1.35;
    }
    .f11-title span {
        text-decoration: underline;
    }
    .f11-body {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10.5pt;
        line-height: 1.45;
    }
    .f11-meta {
        width: 100%;
        border-collapse: collapse;
        margin: 14px 0 42px 0;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10.5pt;
    }
    .f11-meta td {
        padding: 2px 0;
        vertical-align: top;
    }
    .f11-meta td.lbl {
        width: 118px;
    }
    .f11-meta td.sep {
        width: 10px;
    }
    .f11-table {
        width: 96%;
        margin: 18px auto 34px auto;
        border-collapse: collapse;
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10pt;
    }
    .f11-table th,
    .f11-table td {
        border: 1px solid #000000;
        padding: 8px 8px;
        vertical-align: middle;
    }
    .f11-table thead th {
        text-align: center;
        font-weight: 700;
        padding: 10px 6px;
    }
    .f11-table tbody td {
        height: 44px;
    }
    .f11-table tbody td.role-cell {
        text-align: center;
        font-weight: 700;
        width: 22%;
    }
    .f11-table tbody td.nama-cell {
        width: 28%;
    }
    .f11-table tbody td.ttd-cell {
        width: 25%;
    }
    .f11-table tbody td.ket-cell {
        width: 25%;
        text-align: center;
        font-size: 9.5pt;
    }
    .f11-sign-block {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10.5pt;
        margin-top: 8px;
    }
    .f11-sign-header {
        margin-left: 52%;
        line-height: 1.4;
    }
    .f11-sign-space {
        height: 62px;
    }
    .f11-sign-footer {
        margin-left: 52%;
        line-height: 1.45;
    }
    .f11-ketua-name {
        text-decoration: underline;
        font-weight: 700;
    }
</style>

<div class="doc-sheet">
    <?php $renderKopSurat(); ?>

    <div class="f11-title">
        <div><span>LEMBAR TANDA BUKTI REVISI SKRIPSI</span></div>
        <div><span>(Alat/Program/Aplikasi Multimedia dan atau Laporan Skripsi)</span></div>
    </div>

    <div class="f11-body">
        <div>Yang bertanda tangan dibawah ini adalah Pembimbing dan Penguji, menyatakan bahwa mahasiswa :</div>

        <table class="f11-meta">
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
                <td class="lbl">Program Studi</td>
                <td class="sep">:</td>
                <td style="font-weight: 700;"><?= $prodiHtml ?></td>
            </tr>
            <tr>
                <td class="lbl">Judul Skripsi</td>
                <td class="sep">:</td>
                <td><?= $e($judul) ?></td>
            </tr>
        </table>

        <div>Telah menyelesaikan revisi Alat/Program Aplikasi dan atau laporan skripsi.</div>

        <table class="f11-table">
            <thead>
                <tr>
                    <th style="width: 22%;"></th>
                    <th style="width: 28%;">NAMA</th>
                    <th style="width: 25%;">TANDA TANGAN</th>
                    <th style="width: 25%;">KETERANGAN/<br>TANGGAL<br>PENYERAHAN</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="role-cell">PEMBIMBING 1</td>
                    <td class="nama-cell"><?= $e($pembimbing['nama'] ?? '') ?></td>
                    <td class="ttd-cell"></td>
                    <td class="ket-cell"><?= $e($formatKetRevisi('pembimbing')) ?></td>
                </tr>
                <tr>
                    <td class="role-cell">PENGUJI 1</td>
                    <td class="nama-cell"><?= $e($penguji1['nama'] ?? '') ?></td>
                    <td class="ttd-cell"></td>
                    <td class="ket-cell"><?= $e($formatKetRevisi('penguji_1')) ?></td>
                </tr>
                <tr>
                    <td class="role-cell">PENGUJI 2</td>
                    <td class="nama-cell"><?= $e($penguji2['nama'] ?? '') ?></td>
                    <td class="ttd-cell"></td>
                    <td class="ket-cell"><?= $e($formatKetRevisi('penguji_2')) ?></td>
                </tr>
                <tr>
                    <td class="role-cell">PENGUJI 3</td>
                    <td class="nama-cell"><?= $e($penguji3['nama'] ?? '') ?></td>
                    <td class="ttd-cell"></td>
                    <td class="ket-cell"><?= $e($formatKetRevisi('penguji_3')) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="f11-sign-block">
            <div class="f11-sign-header">
                <div>Depok, <?= $e($tanggalDokumen) ?></div>
                <div>Ketua Komite skripsi</div>
            </div>
            <div class="f11-sign-space"></div>
            <div class="f11-sign-footer">
                <div class="f11-ketua-name">RIZKI ELISA NALAWATI, S.T., M.T.</div>
                <div style="font-weight: 700;">NIP. 199201302019032018</div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
