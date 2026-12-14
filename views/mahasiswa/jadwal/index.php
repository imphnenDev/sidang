<?php
$up        = '../..';
$slug      = $slug ?? 'mahasiswa/jadwal';
$menuKey   = $menuKey ?? 'mahasiswa';
$pageTitle = 'Jadwal & Kalender Sidang / Bimbingan';

require_once __DIR__ . '/../../layout/header.php';

$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$formatEventDate = static function ($value) {
    if ($value === null || $value === '') {
        return '-';
    }
    $timestamp = strtotime((string) $value);
    return $timestamp === false ? (string) $value : date('d/m/Y', $timestamp);
};

$hariIniLabel      = $hariIniLabel      ?? date('d M Y');
$monthLabel        = $monthLabel        ?? date('F Y');
$previousMonth     = $previousMonth     ?? date('Y-m');
$nextMonth         = $nextMonth         ?? date('Y-m');
$calendarDays      = $calendarDays      ?? [];
$bimbinganRoute    = $bimbinganRoute    ?? 'mahasiswa/bimbingan-proposal';
$upcomingBimbingan = $upcomingBimbingan ?? null;
$semproRangeLabel  = $semproRangeLabel  ?? null;
$kegiatanList      = $kegiatanList      ?? [];
$flash             = $flash             ?? null;

$dayHeaders = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
?>

<style>
    .mhs-jadwal-page {
        color: var(--color-text, #0f172a);
        width: 100%;
    }
    .mj-card {
        background: #ffffff;
        border: 1px solid var(--color-border, #e2e8f0);
        border-radius: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .mj-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 310px;
        gap: 1.25rem;
        align-items: start;
    }
    @media (max-width: 1100px) {
        .mj-layout {
            grid-template-columns: 1fr;
        }
    }
    .mj-cal-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    .mj-month-nav {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
    }
    .mj-legend {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
        font-size: 0.75rem;
    }
    .mj-legend-item {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    .mj-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .mj-kegiatan-item {
        border: 1px solid var(--color-border, #e2e8f0);
        border-radius: 10px;
        padding: 0.9rem 1rem;
        background: #ffffff;
    }
    .mj-kegiatan-date {
        background-color: #eef5fc;
        color: var(--primary, #004684);
        border-radius: 6px;
        padding: 0.35rem 0.6rem;
        font-size: 0.75rem;
        font-weight: 600;
        text-align: center;
    }
</style>

<div class="mhs-jadwal-page d-flex flex-column gap-3">

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification flash-notification-reference js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div>
        <h3 class="fw-bold mb-1" style="font-size: 1.5rem; color: #0f172a; letter-spacing: -0.01em;">
            Jadwal &amp; Kalender Sidang / Bimbingan
        </h3>
        <p class="text-muted mb-3" style="font-size: 0.875rem;">
            Agenda Sidang Skripsi, Seminar Proposal, dan Konsultasi Bimbingan Dosen
        </p>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge fw-semibold px-3 py-2 rounded-3"
                      style="background-color: #00a6a6; color: #ffffff; font-size: 0.8125rem;">
                    Hari Ini
                </span>
                <span class="fw-semibold text-dark" style="font-size: 0.9375rem;">
                    <?= $e($hariIniLabel) ?>
                </span>
            </div>

            <a href="<?= $e(BASE_URL . '/' . $bimbinganRoute) ?>"
               class="btn text-white fw-semibold px-3 py-2 rounded-3 d-inline-flex align-items-center gap-2"
               style="background-color: #003b73; font-size: 0.85rem;">
                <i class="bi bi-plus-lg"></i> Ajukan Jadwal Bimbingan
            </a>
        </div>
    </div>

    <!-- Main 2-column layout -->
    <div class="mj-layout mt-1">

        <!-- Left: Calendar Card -->
        <div class="mj-card p-3 p-md-4" data-cal-container="mahasiswa-jadwal">
            <div class="mj-cal-head">
                <div class="mj-month-nav">
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . urlencode($previousMonth)) ?>"
                       class="cal-nav-btn"
                       data-cal-nav
                       aria-label="Bulan Sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <span class="cal-month-title"><?= $e($monthLabel) ?></span>
                    <a href="<?= $e(BASE_URL . '/' . $slug . '?month=' . urlencode($nextMonth)) ?>"
                       class="cal-nav-btn"
                       data-cal-nav
                       aria-label="Bulan Berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>

                <div class="mj-legend">
                    <div class="mj-legend-item">
                        <span class="mj-dot" style="background-color: #00a6a6;"></span>
                        <span class="fw-semibold" style="color: #00a6a6;">Bimbingan Terjadwal Berikutnya</span>
                        <span class="text-muted">
                            (<?= $e($upcomingBimbingan ?? 'Belum ada jadwal') ?>)
                        </span>
                    </div>
                    <div class="mj-legend-item">
                        <span class="mj-dot" style="background-color: #004684;"></span>
                        <span class="fw-semibold" style="color: #004684;">Seminar Proposal</span>
                        <span class="text-muted">
                            (<?= $e($semproRangeLabel ?? 'Belum dijadwalkan') ?>)
                        </span>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <div class="cal-grid" style="min-width: 520px;">
                    <?php foreach ($dayHeaders as $index => $d): ?>
                        <div class="cal-head <?= $index === 6 ? 'is-sun' : '' ?>"><?= $e($d) ?></div>
                    <?php endforeach; ?>

                    <?php foreach ($calendarDays as $cell): ?>
                        <?php
                            $cellEvents = $cell['events'] ?? [];
                            $eventCount = count($cellEvents);
                            $hasOverflow = $eventCount > 3;
                            $classes = ['cal-cell'];
                            if (!$cell['is_current_month']) {
                                $classes[] = 'is-other';
                            }
                            if ($cell['is_today']) {
                                $classes[] = 'is-today';
                            }
                            if ((int) $cell['day_of_week'] === 7) {
                                $classes[] = 'is-sun';
                            }
                            if ($eventCount > 0) {
                                $classes[] = 'is-clickable';
                            }
                            $dayLabel = $cell['is_first_of_month']
                                ? ($cell['day'] . ' ' . $cell['short_month'])
                                : $cell['day'];
                        ?>
                        <div class="<?= implode(' ', $classes) ?>"
                             data-cal-date="<?= $e($cell['date']) ?>">
                            <div class="cal-num">
                                <span class="cal-num-val"><?= $e($dayLabel) ?></span>
                                <?php if ($cell['is_today']): ?>
                                    <span class="cal-today-badge">HARI INI</span>
                                <?php endif; ?>
                            </div>

                            <?php foreach ($cellEvents as $evIndex => $ev): ?>
                                <?php $evType = preg_replace('/[^a-z]/', '', strtolower((string) ($ev['type'] ?? 'deadline'))); ?>
                                <span class="cal-ev type-<?= $e($evType) ?><?= ($hasOverflow && $evIndex >= 2) ? ' cal-ev-overflow' : '' ?>"
                                      title="<?= $e($ev['label'] ?? '') ?>">
                                    <?= $e($ev['label'] ?? '') ?>
                                    <template data-cal-detail>
                                        <div class="card border bg-white shadow-sm rounded-3 p-4">
                                            <div class="mb-3">
                                                <div class="form-label fw-semibold small">Nama Kegiatan</div>
                                                <div class="form-control form-control-custom form-detail"><?= $e($ev['nama_kegiatan'] ?? $ev['label'] ?? '') ?></div>
                                            </div>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <div class="form-label fw-semibold small">Tanggal Mulai</div>
                                                    <div class="form-control form-control-custom form-detail"><?= $e($formatEventDate($ev['tanggal_mulai'] ?? null)) ?></div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-label fw-semibold small">Tanggal Selesai</div>
                                                    <div class="form-control form-control-custom form-detail"><?= $e($formatEventDate($ev['tanggal_selesai'] ?? null)) ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </span>
                            <?php endforeach; ?>

                            <?php if ($hasOverflow): ?>
                                <button type="button" class="cal-more" data-cal-more="1">
                                    +<?= $eventCount - 2 ?> lainnya
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Right: Jadwal Kegiatan Sidebar -->
        <div class="mj-card p-3 p-md-4">
            <h5 class="fw-bold text-uppercase mb-3"
                style="color: #004684; font-size: 0.9rem; letter-spacing: 0.04em;">
                JADWAL KEGIATAN
            </h5>

            <?php if (empty($kegiatanList)): ?>
                <div class="text-muted small py-3 text-center">
                    Belum ada jadwal kegiatan aktif.
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($kegiatanList as $keg): ?>
                        <div class="mj-kegiatan-item">
                            <div class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">
                                <?= $e($keg['nama'] ?? '-') ?>
                            </div>
                            <?php if (!empty($keg['deskripsi'])): ?>
                                <p class="text-muted mb-2" style="font-size: 0.78rem; line-height: 1.4;">
                                    <?= $e($keg['deskripsi']) ?>
                                </p>
                            <?php endif; ?>
                            <div class="mj-kegiatan-date">
                                <?= $e($keg['rentang_teks'] ?? '-') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<div class="modal fade" id="calDayEventsModal" tabindex="-1"
     aria-labelledby="mjAgendaTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header px-4 py-3 border-bottom align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="flex-shrink-0" style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 text-primary" id="mjAgendaTitle">Detail Kegiatan</h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; <span id="calDayEventsModalLabel"></span></small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body bg-light scroll-thin">
                <div id="calDayEventsModalBody"></div>
            </div>
            <div class="modal-footer px-4 py-2 bg-white border-top">
                <button type="button" class="btn text-white px-4" data-bs-dismiss="modal" style="background-color: var(--danger);">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
