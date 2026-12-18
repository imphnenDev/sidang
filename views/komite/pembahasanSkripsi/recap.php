<?php
$rekap = $rekap ?? null;
$header = $rekap['header'] ?? [];
$jenisRekap = $jenisRekap ?? 'proposal';
$showBeritaAcara = false;
$showMahasiswaData = true;
$showNilai = true;
$mahasiswa = $header;
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';
$recapBaseUrl = $recapBaseUrl ?? '';
$dokumenStatus = $dokumenStatus ?? [];
$dokumenDownloadHtml = '';
if ($recapBaseUrl !== '') {
    $docList = $jenisRekap === 'skripsi'
        ? DokumenSidangHelper::getSkripsiDokumenList()
        : DokumenSidangHelper::getProposalDokumenList();
    $dokumenDownloadHtml = DokumenSidangHelper::renderDownloadButtons($docList, $dokumenStatus, $recapBaseUrl);
}

if ($jenisRekap === 'skripsi') {
    $hasil = strtolower(trim((string) ($header['hasil'] ?? '')));
    $statusInfo = match ($hasil) {
        'lulus', 'diterima' => [
            'label' => 'LULUS',
            'tone' => 'success',
            'revisi_state' => 'Selesai / Lulus',
        ],
        'lulus_revisi', 'revisi' => [
            'label' => 'LULUS DENGAN REVISI',
            'tone' => 'warning',
            'revisi_state' => 'Menunggu Pemenuhan Revisi',
        ],
        'tidak_lulus', 'ditolak' => [
            'label' => 'TIDAK LULUS',
            'tone' => 'danger',
            'revisi_state' => 'Sidang Ulang',
        ],
        default => [
            'label' => 'MENUNGGU PENILAIAN',
            'tone' => 'info',
            'revisi_state' => 'Menunggu Finalisasi Nilai',
        ],
    };
    $tanggalSidang = $header['tanggal'] ?? null;
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggalTimestamp = !empty($tanggalSidang) ? strtotime($tanggalSidang) : false;
    $tanggalFormatted = $tanggalTimestamp
        ? date('j', $tanggalTimestamp) . ' ' . $bulan[(int) date('n', $tanggalTimestamp)] . ' ' . date('Y', $tanggalTimestamp)
        : '-';
    $batasHariRevisi = max(1, (int) ($header['batas_hari_revisi'] ?? 10));
    $batasRevisi = '-';
    if (!empty($tanggalSidang)) {
        $tanggal = new DateTimeImmutable((string) $tanggalSidang);
        $hariKerja = 0;
        while ($hariKerja < $batasHariRevisi) {
            $tanggal = $tanggal->modify('+1 day');
            if ((int) $tanggal->format('N') <= 5) {
                $hariKerja++;
            }
        }
        $batasRevisi = $tanggal->format('j') . ' ' . $bulan[(int) $tanggal->format('n')] . ' ' . $tanggal->format('Y');
    }
    $pageTitle = 'Rekap Hasil Sidang Skripsi';
    require __DIR__ . '/../../mahasiswa/rekapHasilSkripsi/index.php';
    return;
}

$hasil = strtolower(trim((string) ($header['hasil'] ?? '')));
$statusInfo = match ($hasil) {
    'lulus', 'diterima' => ['label' => 'DITERIMA', 'tone' => 'success'],
    'lulus_revisi', 'revisi' => ['label' => 'DITERIMA DENGAN REVISI', 'tone' => 'warning'],
    'tidak_lulus', 'ditolak' => ['label' => 'TIDAK DITERIMA', 'tone' => 'danger'],
    default => ['label' => 'MENUNGGU PENILAIAN', 'tone' => 'info'],
};
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tanggalTimestamp = !empty($header['tanggal']) ? strtotime($header['tanggal']) : false;
$tanggalFormatted = $tanggalTimestamp
    ? date('j', $tanggalTimestamp) . ' ' . $bulan[(int) date('n', $tanggalTimestamp)] . ' ' . date('Y', $tanggalTimestamp)
    : '-';
$pageTitle = 'Rekap Hasil Seminar Proposal';
require __DIR__ . '/../../mahasiswa/rekapHasilProposal/index.php';
