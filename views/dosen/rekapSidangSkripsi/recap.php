<?php
$rekap = $rekap ?? null;
$header = $rekap['header'] ?? [];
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
$batasRevisi = '-';
if (!empty($tanggalSidang)) {
    $tanggal = new DateTimeImmutable((string) $tanggalSidang);
    $hariKerja = 0;
    while ($hariKerja < 10) {
        $tanggal = $tanggal->modify('+1 day');
        if ((int) $tanggal->format('N') <= 5) {
            $hariKerja++;
        }
    }
    $batasRevisi = $tanggal->format('j') . ' ' . $bulan[(int) $tanggal->format('n')] . ' ' . $tanggal->format('Y');
}
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';
$mahasiswa = $header;
$showBeritaAcara = false;
$showMahasiswaData = true;
$pageTitle = 'Rekap Hasil Sidang Skripsi';
$pesertaId = (int) ($pesertaId ?? ($header['peserta_sidang_id'] ?? 0));
$dokumenStatus = $dokumenStatus ?? DokumenSidangHelper::evaluateSkripsiDokumen($rekap);
$dokumenDownloadHtml = $pesertaId > 0
    ? DokumenSidangHelper::renderDownloadButtons(
        DokumenSidangHelper::getSkripsiDokumenList(),
        $dokumenStatus,
        BASE_URL . '/' . $slug . '/' . $pesertaId
    )
    : '';

require __DIR__ . '/../../mahasiswa/rekapHasilSkripsi/index.php';
