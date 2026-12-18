<?php
// ====================================================================
// PENGATURAN HALAMAN DETAIL REVISI SIDANG SKRIPSI (PEMBIMBING)
// ====================================================================
$slug       = $slug ?? 'dosen/revisi-skripsi-pembimbing';
$up         = '../..';              // views/dosen/revisiSkripsiPembimbing/ -> views/
$menuKey    = $menuKey ?? 'dosen';
$breadcrumb = $breadcrumb ?? 'Catatan Revisi';

$detail        = $detail ?? [];
$revisiAlat    = $detail['revisi_alat'] ?? [];
$revisiLaporan = $detail['revisi_laporan'] ?? [];

$topikSkripsi = trim((string) ($detail['topik'] ?? ''));
$topikDisplay = $topikSkripsi !== '' ? '"' . $topikSkripsi . '"' : '-';

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../../core/DokumenSidangHelper.php';
require_once __DIR__ . '/' . $up . '/layout/header.php';
$pesertaId     = (int) ($pesertaId ?? ($detail['id'] ?? 0));
$dokumenStatus = $dokumenStatus ?? [];
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div class="d-flex flex-column gap-1">
                <h3 class="mb-0 fw-bold">Revisi Sidang Skripsi</h3>
                <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
            </div>
            <?php if ($pesertaId > 0): ?>
                <div class="d-flex flex-wrap gap-2">
                    <?= DokumenSidangHelper::renderDownloadButtons(
                        DokumenSidangHelper::getSkripsiDokumenList(),
                        $dokumenStatus,
                        BASE_URL . '/' . $slug . '/' . $pesertaId
                    ) ?>
                </div>
            <?php endif; ?>
        </div>

        <div id="content" class="main-content">

            <!-- ===================== CARD DATA MAHASISWA ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-primary d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-person"></i>
                        <span>Data Mahasiswa</span>
                    </h6>

                    <div class="row g-2 small">
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Nama Mahasiswa</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['nama'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">NIM</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['nim'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Program Studi</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['prodi'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Kelas</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['kelas'] ?? '-') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row g-1">
                                <div class="col-5 text-secondary">Tanggal Sidang</div>
                                <div class="col-7 fw-semibold text-dark text-break">: <?= $e($detail['tanggal_lengkap'] ?? '-') ?></div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3 border-secondary-subtle">

                    <div class="row g-2 small">
                        <div class="col-12">
                            <div class="row g-1">
                                <div class="col-md-2 col-5 text-secondary">Topik</div>
                                <div class="col-md-10 col-7 fw-semibold text-dark text-break">: <?= $e($topikDisplay) ?></div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="row g-1">
                                <div class="col-md-2 col-5 text-secondary">Sub Judul</div>
                                <div class="col-md-10 col-7 fw-semibold text-dark text-break">: <?= $e($detail['sub_judul'] ?? '-') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================== CARD LEMBAR REVISI ===================== -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-primary d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-clipboard-check"></i>
                        <span>Lembar Revisi</span>
                    </h6>

                    <div class="border rounded-3 p-3 p-md-4 bg-white">
                        <!-- Revisi Alat/Program Aplikasi Skripsi -->
                        <div>
                            <div class="small text-secondary fw-medium mb-2">Revisi Alat/Program Aplikasi Skripsi</div>
                            <div class="bg-light border rounded-3 p-3 small text-dark">
                                <?php if (empty($revisiAlat)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi alat/program aplikasi skripsi.</p>
                                <?php else: ?>
                                    <?php $totalAlat = count($revisiAlat); ?>
                                    <?php foreach ($revisiAlat as $idx => $item): ?>
                                        <div class="<?= ($idx + 1) < $totalAlat ? 'mb-3' : 'mb-0' ?>">
                                            <div class="fw-semibold mb-1">
                                                <?= ($idx + 1) ?>. <?= $e($item['judul'] ?? '-') ?>
                                            </div>
                                            <div class="ps-3 d-flex flex-column gap-1">
                                                <?php if (trim((string) ($item['deskripsi'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Deskripsi Revisi</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['deskripsi'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (trim((string) ($item['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Hasil Perbaikan</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['hasil_perbaikan'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Revisi Laporan Skripsi -->
                        <div class="mt-4">
                            <div class="small text-secondary fw-medium mb-2">Revisi Laporan Skripsi</div>
                            <div class="bg-light border rounded-3 p-3 small text-dark">
                                <?php if (empty($revisiLaporan)): ?>
                                    <p class="text-muted mb-0">Belum ada catatan revisi laporan skripsi.</p>
                                <?php else: ?>
                                    <?php $totalLaporan = count($revisiLaporan); ?>
                                    <?php foreach ($revisiLaporan as $idx => $item): ?>
                                        <div class="<?= ($idx + 1) < $totalLaporan ? 'mb-3' : 'mb-0' ?>">
                                            <div class="fw-semibold mb-1">
                                                <?= ($idx + 1) ?>. <?= $e($item['judul'] ?? '-') ?>
                                            </div>
                                            <div class="ps-3 d-flex flex-column gap-1">
                                                <?php if (trim((string) ($item['deskripsi'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Deskripsi Revisi</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['deskripsi'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (trim((string) ($item['hasil_perbaikan'] ?? '')) !== ''): ?>
                                                    <div class="row g-1">
                                                        <div class="col-sm-3 col-lg-2 text-nowrap fw-medium">- Hasil Perbaikan</div>
                                                        <div class="col-sm-9 col-lg-10 text-break">: <?= nl2br($e($item['hasil_perbaikan'])) ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center gap-2 mt-3">
                <a class="btn btn-sidang-outline" href="<?= $e(BASE_URL . '/' . $slug) ?>">Kembali</a>
                <?php if (($detail['hasil'] ?? '') === 'tidak_lulus'): ?>
                    <span class="badge rounded-pill badge-nonaktif">Tidak Lulus</span>
                <?php elseif (!empty($detail['accepted_by_me'])): ?>
                    <span class="badge rounded-pill badge-aktif fw-semibold">Revisi diterima</span>
                <?php elseif (!empty($detail['can_accept']) && ($detail['hasil'] ?? '') === 'lulus_revisi'): ?>
                    <button type="button" class="btn btn-sidang" data-bs-toggle="modal" data-bs-target="#konfirmasiRevisiPembimbing">
                        Terima Revisi
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php if (!empty($detail['can_accept']) && empty($detail['accepted_by_me']) && ($detail['hasil'] ?? '') === 'lulus_revisi'): ?>
    <div class="modal fade" id="konfirmasiRevisiPembimbing" tabindex="-1" aria-labelledby="konfirmasiRevisiPembimbingLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content assessment-confirm-modal">
                <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/' . (int) $detail['id'] . '/accept') ?>">
                    <div class="modal-header assessment-confirm-header">
                        <h5 class="modal-title" id="konfirmasiRevisiPembimbingLabel">Konfirmasi</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        Terima revisi skripsi <strong><?= $e($detail['nama'] ?? '') ?></strong>?
                        <p class="small text-secondary mb-0">Revisi selesai setelah ketiga penguji dan pembimbing menerima revisi.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-sidang px-4">Ya</button>
                        <button type="button" class="btn btn-sidang-outline px-4" data-bs-dismiss="modal">Tidak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
