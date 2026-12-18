<?php
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$header  = $rekap['header'] ?? [];
$ns      = $rekap['nilai_akhir'] ?? null;
$grade   = $rekap['grade'] ?? ['angka_mutu' => '-', 'huruf_mutu' => '-', 'predikat' => '-'];
$dewan   = $rekap['dewan'] ?? [];

$ketuaSidang      = $dewan[0] ?? ['nama' => '', 'nip' => ''];
$tglSidang        = $header['tanggal'] ?? null;
$batasHariRevisi  = max(1, (int) ($header['batas_hari_revisi'] ?? 10));
$tglPart          = DokumenSidangHelper::parseBagianTanggal($tglSidang);
$batasPart        = DokumenSidangHelper::addWorkingDaysParts($tglSidang, $batasHariRevisi);
$kodeProdi        = DokumenSidangHelper::resolveKodeProdi($header, $mahasiswa);
$tahunSurat       = !empty($tglPart['tahun']) && ctype_digit((string) $tglPart['tahun']) ? $tglPart['tahun'] : date('Y');

$namaMhs  = $mahasiswa['nama'] ?? ($header['nama'] ?? '');
$nimMhs   = $mahasiswa['nim'] ?? ($header['nim'] ?? '');
$judul    = $header['judul_skripsi'] ?? '';
$hasil    = strtolower(trim((string) ($header['hasil'] ?? '')));

$isLulus      = in_array($hasil, ['lulus', 'lulus_revisi', 'diterima', 'revisi'], true);
$isTidakLulus = in_array($hasil, ['tidak_lulus', 'ditolak'], true);

$nsText       = $ns !== null ? DokumenSidangHelper::formatAngka($ns) : '-';
$hurufMutu    = $grade['huruf_mutu'] ?? '-';
$angkaMutu    = $grade['angka_mutu'] ?? '-';
$predikat     = $grade['predikat'] ?? '-';

$backUrl  = $backUrl ?? (BASE_URL . '/mahasiswa/revisi-skripsi');
$docTitle = 'Surat Keputusan Sidang Skripsi - ' . $namaMhs;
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
    .f9-title-block {
        text-align: center;
        margin-bottom: 10px;
    }
    .f9-title-line {
        font-weight: 700;
        font-size: 12pt;
        text-decoration: underline;
        line-height: 1.3;
    }
    .f9-nomor {
        font-weight: 700;
        font-size: 10.5pt;
        margin-top: 2px;
    }
    .f9-tentang {
        text-align: center;
        font-size: 10.5pt;
        margin: 10px 0 12px 0;
        line-height: 1.3;
    }
    .f9-konsiderans {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
        margin-bottom: 12px;
    }
    .f9-konsiderans td {
        padding: 3px 0;
        vertical-align: top;
    }
    .f9-konsiderans td.lbl {
        width: 110px;
    }
    .f9-konsiderans td.sep {
        width: 24px;
    }
    .f9-memutuskan {
        text-align: center;
        font-weight: 700;
        font-size: 12pt;
        margin: 10px 0 10px 0;
        letter-spacing: 0.3px;
    }
    .f9-meta {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
        margin-bottom: 14px;
    }
    .f9-meta td {
        padding: 3px 0;
        vertical-align: top;
    }
    .f9-meta td.lbl {
        width: 195px;
    }
    .f9-meta td.sep {
        width: 16px;
    }
    .f9-nilai-box-sm {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #000000;
        min-width: 96px;
        height: 28px;
        padding: 2px 10px;
        font-weight: 700;
        font-size: 11pt;
        margin-bottom: 6px;
    }
    .f9-nilai-box-lg {
        display: flex;
        align-items: center;
        border: 1px solid #000000;
        width: 92%;
        min-height: 28px;
        padding: 3px 10px;
        font-size: 10pt;
    }
    .f9-syarat-title {
        font-weight: 700;
        font-size: 10.5pt;
        margin-bottom: 4px;
    }
    .f9-syarat-list {
        margin: 0 0 14px 0;
        padding-left: 20px;
        font-size: 10.5pt;
        line-height: 1.4;
        text-align: justify;
    }
    .f9-syarat-list li {
        margin-bottom: 4px;
    }
    .f9-fill {
        display: inline-block;
        border-bottom: 1px dotted #000000;
        padding: 0 5px;
        min-width: 44px;
        text-align: center;
    }
    .f9-penetapan {
        border-collapse: collapse;
        font-size: 10.5pt;
        margin-bottom: 12px;
    }
    .f9-penetapan td {
        padding: 1px 0;
    }
    .f9-penetapan td.lbl {
        width: 105px;
    }
    .f9-penetapan td.sep {
        width: 14px;
    }
    .f9-sign-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
    }
    .f9-sign-table td {
        width: 50%;
        vertical-align: top;
    }
    .f9-sign-table td.right-col {
        padding-left: 16%;
    }
    .f9-sign-space {
        height: 58px;
    }
    .f9-sign-name {
        display: inline-block;
        min-width: 195px;
        border-bottom: 1px dotted #000000;
        padding-bottom: 2px;
    }
</style>

<div class="doc-sheet">
    <?php $renderKopSurat(); ?>

    <div class="f9-title-block">
        <div class="f9-title-line">SURAT KEPUTUSAN SIDANG SKRIPSI</div>
        <div class="f9-title-line">JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</div>
        <div class="f9-title-line">POLITEKNIK NEGERI JAKARTA</div>
        <div class="f9-nomor">
            Nomor : ....../PAN-TA/<?= $e($kodeProdi !== '' ? $kodeProdi : '..................') ?>/<?= $e($tahunSurat) ?>
        </div>
    </div>

    <div class="f9-tentang">
        <div>Tentang</div>
        <div style="font-weight: 700;">Alat/Program Aplikasi Sidang Skripsi</div>
    </div>

    <table class="f9-konsiderans">
        <tr>
            <td class="lbl">Mengingat</td>
            <td class="sep">:</td>
            <td>
                <div>- Peraturan Akademik Politeknik Negeri Jakarta Tahun 2019</div>
                <div>- Pedoman skripsi Jurusan Teknik Informatika dan Komputer Tahun 2024</div>
            </td>
        </tr>
        <tr>
            <td class="lbl" style="padding-top: 8px;">Menimbang</td>
            <td class="sep" style="padding-top: 8px;">:</td>
            <td style="padding-top: 8px;">
                <div>- Batas kelulusan minimal dalam penilaian</div>
                <div>- Alat/Program Aplikasi/ Produk evaluasi penguji dan pembimbing</div>
            </td>
        </tr>
    </table>

    <div class="f9-memutuskan">MEMUTUSKAN</div>

    <table class="f9-meta">
        <tr>
            <td class="lbl">Nama Mahasiswa</td>
            <td class="sep">:</td>
            <td><?= $e($namaMhs) ?></td>
        </tr>
        <tr>
            <td class="lbl">N I M</td>
            <td class="sep">:</td>
            <td><?= $e($nimMhs) ?></td>
        </tr>
        <tr>
            <td class="lbl">Judul skripsi</td>
            <td class="sep">:</td>
            <td><?= $e($judul) ?></td>
        </tr>
        <tr>
            <td class="lbl" style="padding-top: 6px;">Dinyatakan</td>
            <td class="sep" style="padding-top: 6px;">:</td>
            <td style="padding-top: 6px; font-weight: 700;">
                <?php if ($isLulus): ?>
                    Lulus / <span style="text-decoration: line-through;">Tidak Lulus</span> *
                <?php elseif ($isTidakLulus): ?>
                    <span style="text-decoration: line-through;">Lulus</span> / Tidak Lulus *
                <?php else: ?>
                    Lulus / Tidak Lulus *
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="lbl" style="padding-top: 6px;">Dengan Nilai</td>
            <td class="sep" style="padding-top: 6px;">:</td>
            <td style="padding-top: 6px;">
                <div class="f9-nilai-box-sm"><?= $e($hurufMutu) ?></div>
                <div class="f9-nilai-box-lg">
                    Nilai Akhir: <?= $e($nsText) ?> &nbsp;|&nbsp; Angka Mutu: <?= $e($angkaMutu) ?> (<?= $e($predikat) ?>)
                </div>
            </td>
        </tr>
    </table>

    <div class="f9-syarat-title">Persyaratan Kelulusan :</div>
    <ol class="f9-syarat-list">
        <li>
            Merevisi Alat/Program Aplikasi dan atau laporan skripsi sesuai Form F8 dan harus dipenuhi paling lambat pada
            tanggal <span class="f9-fill"><?= $e($batasPart['tanggal']) ?></span>,
            bulan <span class="f9-fill" style="min-width: 110px;"><?= $e($batasPart['bulan']) ?></span>,
            tahun <span class="f9-fill" style="min-width: 68px;"><?= $e($batasPart['tahun']) ?></span>,
            yaitu <strong><?= (int) $batasHariRevisi ?> hari kerja</strong> setelah tanggal pelaksanaan sidang.
        </li>
        <li>
            Jika revisi tidak dipenuhi sampai batas waktu pada poin (1), putusan ini dinyatakan <strong>batal</strong> dan teruji harus mengikuti sidang ulang pada periode sidang yang ditentukan.
        </li>
    </ol>

    <table class="f9-penetapan">
        <tr>
            <td class="lbl">Ditetapkan di</td>
            <td class="sep">:</td>
            <td>Depok</td>
        </tr>
        <tr>
            <td class="lbl">Pada Tanggal</td>
            <td class="sep">:</td>
            <td><?= $e($tglPart['lengkap']) ?></td>
        </tr>
    </table>

    <table class="f9-sign-table">
        <tr>
            <td>
                <div>Persetujuan Teruji,</div>
                <div class="f9-sign-space"></div>
                <div><span class="f9-sign-name"><?= $e($namaMhs) ?></span></div>
                <div style="margin-top: 2px;">NIM. <?= $e($nimMhs) ?></div>
            </td>
            <td class="right-col">
                <div>Ketua Sidang,</div>
                <div class="f9-sign-space"></div>
                <div><span class="f9-sign-name"><?= $e($ketuaSidang['nama'] ?? '') ?></span></div>
                <div style="margin-top: 2px;">NIP. <?= $e($ketuaSidang['nip'] ?? '') ?></div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
