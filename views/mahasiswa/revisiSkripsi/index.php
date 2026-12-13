<?php
$up        = '../..';
$slug      = $slug ?? 'mahasiswa/revisi-skripsi';
$menuKey   = $menuKey ?? 'mahasiswa';
$pageTitle = 'Revisi Sidang Skripsi';

require_once __DIR__ . '/../../layout/header.php';

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$hasSidang     = $hasSidang ?? false;
$revisiAlat    = $revisiAlat ?? [];
$revisiLaporan = $revisiLaporan ?? [];
$dokumenStatus = $dokumenStatus ?? [
    'berita_acara'       => ['lengkap' => false, 'kurang' => ['Data belum lengkap']],
    'rekapitulasi_nilai' => ['lengkap' => false, 'kurang' => ['Data belum lengkap']],
    'surat_keputusan'    => ['lengkap' => false, 'kurang' => ['Data belum lengkap']],
    'tanda_bukti_revisi' => ['lengkap' => false, 'kurang' => ['Data belum lengkap']],
];

$dokumenList = [
    [
        'key'   => 'berita_acara',
        'label' => 'Berita Acara Sidang',
        'param' => 'berita-acara',
        'icon'  => 'bi-file-earmark-text',
    ],
    [
        'key'   => 'rekapitulasi_nilai',
        'label' => 'Rekapitulasi Nilai',
        'param' => 'rekapitulasi-nilai',
        'icon'  => 'bi-table',
    ],
    [
        'key'   => 'surat_keputusan',
        'label' => 'Surat Keputusan',
        'param' => 'surat-keputusan',
        'icon'  => 'bi-award',
    ],
    [
        'key'   => 'tanda_bukti_revisi',
        'label' => 'Tanda Bukti Revisi',
        'param' => 'tanda-bukti-revisi',
        'icon'  => 'bi-patch-check',
    ],
];

$renderRevisiList = static function (array $items, string $emptyText) use ($e) {
    if (empty($items)) {
        echo '<p class="text-muted mb-0">' . $e($emptyText) . '</p>';
        return;
    }

    $total = count($items);
    foreach ($items as $idx => $item) {
        $marginClass = ($idx + 1) < $total ? 'mb-3' : 'mb-0';
        $judul       = $item['judul'] ?? '-';
        $deskripsi   = trim((string) ($item['deskripsi'] ?? ''));
        $hasil       = trim((string) ($item['hasil_perbaikan'] ?? ''));
        ?>
        <div class="<?= $marginClass ?>">
            <div class="fw-semibold text-dark mb-1">
                <?= ($idx + 1) ?>. <?= $e($judul) ?>
            </div>
            <div class="ps-3 d-flex flex-column gap-1">
                <?php if ($deskripsi !== ''): ?>
                    <div class="row g-1">
                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium text-secondary">- Deskripsi Revisi</div>
                        <div class="col-sm-9 col-lg-10 text-break text-dark">: <?= nl2br($e($deskripsi)) ?></div>
                    </div>
                <?php endif; ?>
                <?php if ($hasil !== ''): ?>
                    <div class="row g-1">
                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium text-secondary">- Hasil Perbaikan</div>
                        <div class="col-sm-9 col-lg-10 text-break text-dark">: <?= nl2br($e($hasil)) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
};
?>

<style>
    .rs-page {
        color: #0f172a;
        width: 100%;
    }
    .rs-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .rs-section-title {
        color: #004684;
        font-size: 0.9rem;
        font-weight: 700;
        margin-bottom: 0.65rem;
    }
    .rs-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 1rem 1.25rem;
        font-size: 0.85rem;
        line-height: 1.6;
    }
</style>

<div class="rs-page d-flex flex-column gap-3">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em;">
                Revisi Sidang Skripsi
            </h3>
            <p class="text-muted mb-0" style="font-size: 0.875rem;">
                Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($dokumenList as $doc): ?>
                <?php
                    $st      = $dokumenStatus[$doc['key']] ?? ['lengkap' => false, 'kurang' => []];
                    $lengkap = !empty($st['lengkap']);
                    $tooltip = $lengkap
                        ? 'Download / Cetak ' . $doc['label']
                        : 'Data belum lengkap: ' . implode(', ', $st['kurang'] ?? []);
                ?>
                <?php if ($lengkap): ?>
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?cetak=' . $doc['param']) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="<?= $e($tooltip) ?>"
                       class="btn text-white fw-semibold px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2"
                       style="background-color: #004684; font-size: 0.85rem;">
                        <i class="bi <?= $e($doc['icon']) ?>"></i>
                        <span><?= $e($doc['label']) ?></span>
                    </a>
                <?php else: ?>
                    <button type="button"
                            title="<?= $e($tooltip) ?>"
                            class="btn text-white fw-semibold px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2 opacity-50"
                            style="background-color: #004684; font-size: 0.85rem; cursor: not-allowed;"
                            disabled>
                        <i class="bi <?= $e($doc['icon']) ?>"></i>
                        <span><?= $e($doc['label']) ?></span>
                    </button>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (!$hasSidang): ?>
        <div class="rs-card p-4 p-md-5 text-center">
            <div class="mb-3" style="color: #004684;">
                <i class="bi bi-clipboard2-check fs-1"></i>
            </div>
            <h5 class="fw-bold text-dark mb-2">Catatan Revisi Belum Tersedia</h5>
            <p class="text-muted small mb-3 mx-auto" style="max-width: 480px;">
                Anda belum memiliki jadwal atau catatan revisi Sidang Skripsi yang tercatat di sistem.
            </p>
            <a href="<?= $e(BASE_URL . '/mahasiswa/rekap-hasil-skripsi') ?>" class="btn btn-sm text-white rounded-3 px-3 fw-semibold" style="background-color: #004684;">
                Lihat Rekap Hasil Skripsi
            </a>
        </div>
    <?php else: ?>
        <div class="rs-card p-3 p-md-4 d-flex flex-column gap-4">
            <!-- Revisi Alat/Program Aplikasi Skripsi -->
            <div>
                <div class="rs-section-title">Revisi Alat/Program Aplikasi Skripsi</div>
                <div class="rs-box">
                    <?php $renderRevisiList($revisiAlat, 'Belum ada catatan revisi alat/program aplikasi skripsi.'); ?>
                </div>
            </div>

            <!-- Revisi Laporan Skripsi -->
            <div>
                <div class="rs-section-title">Revisi Laporan Skripsi</div>
                <div class="rs-box">
                    <?php $renderRevisiList($revisiLaporan, 'Belum ada catatan revisi laporan skripsi.'); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
