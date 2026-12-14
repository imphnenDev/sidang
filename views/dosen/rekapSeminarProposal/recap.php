<?php
$rekap = $rekap ?? null;
$header = $rekap['header'] ?? [];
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
require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';
$mahasiswa = $header;
$showBeritaAcara = false;
$showMahasiswaData = true;
$pageTitle = 'Rekap Hasil Seminar Proposal';
$pesertaId = (int) ($pesertaId ?? ($header['peserta_sidang_id'] ?? 0));
$dokumenStatus = $dokumenStatus ?? DokumenSidangHelper::evaluateProposalDokumen($rekap);
$dokumenDownloadHtml = $pesertaId > 0
    ? DokumenSidangHelper::renderDownloadButtons(
        DokumenSidangHelper::getProposalDokumenList(),
        $dokumenStatus,
        BASE_URL . '/' . $slug . '/' . $pesertaId
    )
    : '';

require __DIR__ . '/../../mahasiswa/rekapHasilProposal/index.php';
