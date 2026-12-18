<?php
$up        = '../..';
$slug      = $slug ?? 'mahasiswa/rekap-hasil-skripsi';
$menuKey   = $menuKey ?? 'mahasiswa';
$pageTitle = $pageTitle ?? 'Rekap Hasil Sidang Skripsi';
$showBeritaAcara = $showBeritaAcara ?? false;
$showMahasiswaData = $showMahasiswaData ?? false;
$showNilai = $showNilai ?? false;

require_once __DIR__ . '/../../layout/header.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$formatSkor = static function ($val) {
    if ($val === null || $val === '') {
        return '-';
    }
    return rtrim(rtrim(number_format((float) $val, 1, '.', ''), '0'), '.');
};

$mahasiswa        = $mahasiswa ?? ['nama' => '-', 'nim' => '-'];
$rekap            = $rekap ?? null;
$statusInfo       = $statusInfo ?? ['label' => 'BELUM ADA JADWAL', 'tone' => 'neutral', 'revisi_state' => '-'];
$tanggalFormatted = $tanggalFormatted ?? '-';
$batasRevisi      = $batasRevisi ?? '-';
$batasHariRevisi  = max(1, (int) ($batasHariRevisi ?? ($rekap['header']['batas_hari_revisi'] ?? 10)));

$toneStyles = [
    'success' => 'background-color:#ecfdf5;border:1px solid #34d399;color:#059669;',
    'warning' => 'background-color:#fffbeb;border:1px solid #fbbf24;color:#d97706;',
    'danger'  => 'background-color:#fef2f2;border:1px solid #f87171;color:#dc2626;',
    'info'    => 'background-color:#eff6ff;border:1px solid #60a5fa;color:#1d4ed8;',
    'neutral' => 'background-color:#f8fafc;border:1px solid #cbd5e1;color:#475569;',
];
$bannerStyle = $toneStyles[$statusInfo['tone']] ?? $toneStyles['neutral'];
?>

<style>
    .rhs-page {
        color: #0f172a;
        width: 100%;
    }
    .rhs-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .rhs-section-bar {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.95rem;
        font-weight: 700;
        color: #004684;
    }
    .rhs-accent-pill {
        width: 3px;
        height: 16px;
        border-radius: 99px;
        background-color: #004684;
        display: inline-block;
    }
    .rhs-status-banner {
        border-radius: 10px;
        padding: 0.75rem 1rem;
        text-align: center;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: 0.04em;
    }
    .rhs-table-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .rhs-table {
        margin-bottom: 0;
        font-size: 0.85rem;
    }
    .rhs-table thead tr:first-child th {
        background-color: #f1f7fd;
        color: #004684;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 0.75rem;
    }
    .rhs-table thead tr:nth-child(2) th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 600;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.65rem 0.75rem;
    }
    .rhs-table tbody td {
        padding: 0.95rem 0.75rem;
        font-size: 0.9rem;
        font-weight: 700;
        color: #0f172a;
        border: 0;
    }
    .rhs-metric-card {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.25rem 1rem;
        text-align: center;
        height: 100%;
    }
    .rhs-dewan-card {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem;
        text-align: center;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.65rem;
    }
    .rhs-badge-valid {
        background-color: #dcfce7;
        color: #15803d;
        border-radius: 6px;
        padding: 0.3rem 0.65rem;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-block;
    }
    .rhs-badge-wait {
        background-color: #f1f5f9;
        color: #64748b;
        border-radius: 6px;
        padding: 0.3rem 0.65rem;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-block;
    }
</style>

<div class="rhs-page d-flex flex-column gap-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em;">
                <?= $e($pageTitle) ?>
            </h3>
            <p class="text-muted mb-0" style="font-size: 0.875rem;">
                Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen
            </p>
        </div>
        <?php if (!empty($dokumenDownloadHtml)): ?>
            <div class="d-flex flex-wrap gap-2">
                <?= $dokumenDownloadHtml ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($showMahasiswaData && $rekap !== null): ?>
        <?php $dataMahasiswa = $rekap['header'] ?? []; ?>
        <div class="student-summary">
            <h6 class="assessment-section-title">
                <i class="bi bi-person me-2" aria-hidden="true"></i>Data Mahasiswa
            </h6>
            <div class="student-info-grid">
                <div class="student-info-item">
                    <span class="student-info-label">Nama Mahasiswa</span>
                    <span class="student-info-value"><?= $e($dataMahasiswa['nama'] ?? '-') ?></span>
                </div>
                <div class="student-info-item">
                    <span class="student-info-label">NIM</span>
                    <span class="student-info-value"><?= $e($dataMahasiswa['nim'] ?? '-') ?></span>
                </div>
                <div class="student-info-item">
                    <span class="student-info-label">Program Studi</span>
                    <span class="student-info-value"><?= $e($dataMahasiswa['program_studi'] ?? '-') ?></span>
                </div>
                <div class="student-info-item">
                    <span class="student-info-label">Kelas</span>
                    <span class="student-info-value"><?= $e($dataMahasiswa['kelas'] ?: '-') ?></span>
                </div>
                <div class="student-info-item student-info-project">
                    <span class="student-info-label">Topik</span>
                    <span class="student-info-value"><?= $e($dataMahasiswa['topik_nama'] ?: '-') ?></span>
                </div>
                <div class="student-info-item student-info-project">
                    <span class="student-info-label">Judul</span>
                    <span class="student-info-value"><?= $e($dataMahasiswa['judul_skripsi'] ?: '-') ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($rekap === null): ?>
        <!-- Empty State -->
        <div class="rhs-card p-4 p-md-5 text-center">
            <div class="mb-3" style="color: #004684;">
                <i class="bi bi-mortarboard fs-1"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Hasil Sidang Skripsi Belum Tersedia</h5>
            <p class="text-muted small mb-3 mx-auto" style="max-width: 480px;">
                Anda belum memiliki jadwal atau penilaian Sidang Skripsi yang tercatat di sistem.
                Silakan pantau jadwal pelaksanaan atau selesaikan bimbingan skripsi terlebih dahulu.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= $e(BASE_URL . '/mahasiswa/jadwal') ?>" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold">
                    Lihat Jadwal
                </a>
                <a href="<?= $e(BASE_URL . '/mahasiswa/bimbingan-skripsi') ?>" class="btn btn-sm text-white rounded-3 px-3 fw-semibold" style="background-color: #004684;">
                    Bimbingan Skripsi
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php
            $np    = $rekap['nilai_penguji'] ?? [];
            $nb    = $rekap['nilai_pembimbing'] ?? null;
            $ns    = $rekap['nilai_akhir'] ?? null;
            $grade = $rekap['grade'] ?? ['angka_mutu' => '-', 'huruf_mutu' => '-', 'predikat' => '-'];
            $dewan = $rekap['dewan'] ?? [];
        ?>

        <!-- Card 1: Status Kelulusan, Rekap Nilai, Dewan Penguji -->
        <div class="rhs-card p-3 p-md-4 d-flex flex-column gap-4">
            <!-- Status Kelulusan -->
            <div>
                <div class="rhs-section-bar mb-2">
                    <span class="rhs-accent-pill"></span>
                    <span>Status Kelulusan</span>
                </div>
                <p class="text-muted mb-3" style="font-size: 0.78rem; line-height: 1.6;">
                    Berdasarkan Peraturan Akademik Politeknik Negeri Jakarta Tahun 2019 Serta Pedoman Skripsi Jurusan Teknik Informatika Dan Komputer Tahun 2026, Serta Menimbang Batas Kelulusan Minimal Dalam Penilaian Dan Hasil Evaluasi Alat, Program Aplikasi, Atau Produk Dari Penguji Dan Pembimbing, Maka Mahasiswa <strong><?= $e($mahasiswa['nama']) ?></strong> Dengan NIM <strong><?= $e($mahasiswa['nim']) ?></strong> Dinyatakan,
                </p>
                <div class="rhs-status-banner" style="<?= $e($bannerStyle) ?>">
                    <?= $e($statusInfo['label']) ?>
                </div>
            </div>

            <?php if (!empty($showNilai)): ?>
                <!-- Lembar Rekapitulasi Nilai Akhir Skripsi -->
                <div>
                    <div class="d-flex align-items-center gap-2 mb-3" style="color: #004684; font-weight: 700; font-size: 0.9rem;">
                        <i class="bi bi-card-list"></i>
                        <span>Lembar Rekapitulasi Nilai Akhir Skripsi</span>
                    </div>

                    <div class="rhs-table-wrap table-responsive">
                        <table class="table rhs-table text-center align-middle">
                            <thead>
                                <tr>
                                    <th colspan="4" class="border-end">NILAI PENGUJI</th>
                                    <th colspan="2">NILAI PEMBIMBING</th>
                                </tr>
                                <tr>
                                    <th>Penguji 1</th>
                                    <th>Penguji 2</th>
                                    <th>Penguji 3</th>
                                    <th class="border-end" style="color:#004684;">Nilai Rata-rata (NRP)</th>
                                    <th>Pembimbing</th>
                                    <th style="color:#004684;">NB (Nilai Pembimbing)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?= $e($formatSkor($np['penguji_1'] ?? null)) ?></td>
                                    <td><?= $e($formatSkor($np['penguji_2'] ?? null)) ?></td>
                                    <td><?= $e($formatSkor($np['penguji_3'] ?? null)) ?></td>
                                    <td class="border-end" style="color:#004684;"><?= $e($formatSkor($np['nrp'] ?? null)) ?></td>
                                    <td><?= $e($formatSkor($nb)) ?></td>
                                    <td style="color:#004684;"><?= $e($formatSkor($nb)) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Perhitungan Nilai Akhir Skripsi (NS) -->
                <div>
                    <div class="d-flex align-items-center gap-2 mb-3" style="color: #004684; font-weight: 700; font-size: 0.9rem;">
                        <i class="bi bi-calculator"></i>
                        <span>Perhitungan Nilai Akhir Skripsi (NS)</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="rhs-metric-card">
                                <div class="text-muted fw-semibold mb-2" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                                    NILAI AKHIR SKRIPSI (NS)
                                </div>
                                <div class="fw-bold text-dark mb-1" style="font-size: 1.75rem;">
                                    <?= $e($formatSkor($ns)) ?>
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Skor Terhitung (Bobot 100%)
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="rhs-metric-card">
                                <div class="text-muted fw-semibold mb-2" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                                    ANGKA MUTU
                                </div>
                                <div class="fw-bold text-dark mb-1" style="font-size: 1.75rem;">
                                    <?= $e($grade['angka_mutu']) ?>
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    Skala Indeks Prestasi (0.00 - 4.00)
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="rhs-metric-card">
                                <div class="text-muted fw-semibold mb-2" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                                    HURUF MUTU
                                </div>
                                <div class="fw-bold mb-2" style="font-size: 1.75rem; color: #059669;">
                                    <?= $e($grade['huruf_mutu']) ?>
                                </div>
                                <span class="badge rounded-pill px-2 py-1" style="background-color: #dcfce7; color: #15803d; font-size: 0.68rem; font-weight: 700;">
                                    <?= $e($grade['predikat']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Dewan Penguji & Pembimbing -->
            <div class="border rounded-3 p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="fw-bold" style="color: #004684; font-size: 0.9rem;">
                        Dewan Penguji &amp; Pembimbing
                    </div>
                    <div class="text-muted" style="font-size: 0.78rem;">
                        Depok, <?= $e($tanggalFormatted) ?>
                    </div>
                </div>

                <div class="row g-3">
                    <?php foreach ($dewan as $anggotaDewan): ?>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="rhs-dewan-card">
                                <div>
                                    <div class="text-muted mb-1" style="font-size: 0.75rem;">
                                        <?= $e($anggotaDewan['role']) ?>
                                    </div>
                                    <div class="fw-bold text-dark" style="font-size: 0.85rem;">
                                        <?= $e($anggotaDewan['nama']) ?>
                                    </div>
                                </div>
                                <div>
                                    <?php if (!empty($anggotaDewan['validated'])): ?>
                                        <span class="rhs-badge-valid">
                                            Tervalidasi Digital <i class="bi bi-check2"></i>
                                        </span>
                                    <?php else: ?>
                                        <span class="rhs-badge-wait">
                                            Menunggu Validasi
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Card 2: Persyaratan Kelulusan / Informasi Pengajuan Sidang Ulang -->
        <?php $isTidakLulus = ($statusInfo['tone'] ?? '') === 'danger'; ?>
        <div class="rhs-card p-3 p-md-4">
            <div class="d-flex align-items-center gap-2 mb-3" style="color: <?= $isTidakLulus ? '#dc2626' : '#004684' ?>; font-weight: 700; font-size: 0.9rem;">
                <i class="bi bi-exclamation-circle"></i>
                <span><?= $isTidakLulus ? 'Informasi Pengajuan Sidang Ulang' : 'Persyaratan Kelulusan' ?></span>
            </div>

            <?php if ($isTidakLulus): ?>
                <ol class="text-muted small mb-3 ps-3 d-flex flex-column gap-2" style="line-height: 1.6;">
                    <li>
                        Mahasiswa yang dinyatakan <strong class="text-danger">TIDAK LULUS</strong> harus melakukan perbaikan berdasarkan evaluasi Dewan Penguji dan mengajukan <strong class="text-dark">Sidang Skripsi Ulang</strong> melalui halaman <strong class="text-dark">Bimbingan Skripsi</strong> setelah mengunggah link laporan terbaru dan memperoleh persetujuan Dosen Pembimbing.
                    </li>
                    <li>
                        Kesempatan mengikuti Sidang Skripsi diberikan maksimal <strong class="text-dark">2 (dua) kali</strong> dalam 1 (satu) tahun akademik berjalan. Apabila batas kesempatan telah terpenuhi, pengajuan sidang ulang baru dapat dilakukan pada tahun akademik berikutnya sesuai ketentuan Jurusan Teknik Informatika &amp; Komputer PNJ.
                    </li>
                </ol>
            <?php else: ?>
                <ol class="text-muted small mb-3 ps-3 d-flex flex-column gap-2" style="line-height: 1.6;">
                    <li>
                        Merevisi Alat/Program Aplikasi dan atau laporan skripsi sesuai Form F8 dan harus dipenuhi paling lambat pada tanggal
                        <strong class="text-dark"><?= $e($batasRevisi) ?></strong>, yaitu <?= (int) $batasHariRevisi ?> hari kerja setelah tanggal pelaksanaan sidang.
                    </li>
                    <li>
                        Jika revisi tidak dipenuhi sampai batas waktu pada poin (1), putusan ini dinyatakan batal dan teruji harus mengikuti sidang ulang pada periode sidang yang ditentukan.
                    </li>
                </ol>
            <?php endif; ?>

            <div class="border-top pt-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size: 0.78rem;">
                <span class="text-muted">
                    <i class="bi bi-shield-check me-1"></i>
                    Ketentuan mutlak panitia sidang Jurusan Teknik Informatika &amp; Komputer PNJ
                </span>
                <span class="fw-semibold" style="color: <?= $isTidakLulus ? '#dc2626' : '#004684' ?>;">
                    Status: <?= $e($statusInfo['revisi_state']) ?>
                </span>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
