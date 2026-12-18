<?php
$slug               = $slug ?? 'komite/pengaturan-sistem';
$up                 = '../..';
$enforcementEnabled = $enforcementEnabled ?? true;
$envBypassActive    = $envBypassActive ?? false;
$jenisStatusList    = $jenisStatusList ?? [];
$flash              = $flash ?? null;

$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$formatTanggal = static function ($ymd) {
    if (!$ymd) {
        return '-';
    }
    $ts = strtotime((string) $ymd);
    if (!$ts) {
        return (string) $ymd;
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Pengaturan Sistem</h3>
        <p class="small m-0 text-secondary">Kontrol Super Admin untuk Integrasi Jadwal Kegiatan &amp; Mode Testing</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="main-content d-flex flex-column gap-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h5 class="mb-0 fw-bold">Validasi Jadwal Kegiatan Akademik</h5>
                            <?php if ($enforcementEnabled): ?>
                                <span class="badge rounded-pill badge-aktif fw-semibold">Aktif</span>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-warning text-dark fw-semibold">Nonaktif (Mode Testing)</span>
                            <?php endif; ?>
                        </div>
                        <p class="small text-secondary mb-0">
                            Saat <strong>Aktif</strong>, aksi pengajuan, bimbingan, seminar, sidang, penilaian, dan revisi pada modul terkait hanya dapat dilakukan sesuai rentang tanggal dan status aktif pada <em>Manajemen Kegiatan</em>.
                            Saat <strong>Nonaktif (Mode Testing)</strong>, pembatasan jadwal dilewati sementara agar seluruh alur dapat diuji kapan saja.
                        </p>
                        <?php if ($envBypassActive): ?>
                            <div class="alert alert-warning py-2 px-3 small mt-2 mb-0">
                                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                                Bypass sedang dipaksa aktif melalui environment variable (<code>SIDANG_TESTING_MODE</code> / <code>TESTING_MODE</code> / <code>APP_ENV=testing</code>).
                            </div>
                        <?php endif; ?>
                    </div>

                    <form action="<?= $e(BASE_URL . '/' . $slug . '/0/update') ?>" method="POST" class="flex-shrink-0">
                        <input type="hidden" name="validasi_jadwal_kegiatan" value="<?= $enforcementEnabled ? '0' : '1' ?>">
                        <?php if ($enforcementEnabled): ?>
                            <button type="submit" class="btn btn-outline-warning text-dark fw-semibold px-4">
                                <i class="bi bi-toggle-on me-1" aria-hidden="true"></i> Nonaktifkan (Mode Testing)
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-sidang fw-semibold px-4">
                                <i class="bi bi-toggle-off me-1" aria-hidden="true"></i> Aktifkan Validasi Jadwal
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="mb-3">
                    <h6 class="mb-1 fw-bold" style="color: var(--primary);">Status Integrasi Jadwal Per Tahapan Modul</h6>
                    <small class="text-secondary">Ringkasan jadwal kegiatan aktif yang diatur oleh Komite untuk masing-masing tahapan.</small>
                </div>

                <div class="border rounded overflow-hidden">
                    <div class="table-responsive">
                        <table class="table tbl-sidang table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="py-2 ps-3">Tahapan / Jenis Kegiatan</th>
                                    <th class="py-2">Nama Kegiatan Terakhir</th>
                                    <th class="py-2">Rentang Jadwal</th>
                                    <th class="py-2 text-center">Status Jadwal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jenisStatusList as $item): ?>
                                    <?php $sched = $item['latest_schedule']; ?>
                                    <tr>
                                        <td class="py-2 ps-3 fw-semibold"><?= $e($item['label']) ?></td>
                                        <td class="py-2"><?= $e($sched['nama'] ?? '-') ?></td>
                                        <td class="py-2">
                                            <?php if ($sched): ?>
                                                <?= $e($formatTanggal($sched['mulai'])) ?> &ndash; <?= $e($formatTanggal($sched['selesai'])) ?>
                                            <?php else: ?>
                                                <span class="text-secondary">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-2 text-center">
                                            <?php if ($item['is_open']): ?>
                                                <span class="badge rounded-pill badge-aktif fw-semibold">Terbuka</span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill bg-secondary text-white fw-semibold" title="<?= $e($item['closed_message']) ?>">Tertutup</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
