<?php
$slug          = $slug ?? 'komite/log-aktivitas';
$up            = '../..';
$tableReady    = $tableReady ?? true;
$summary       = $summary ?? ['total' => 0, 'hari_ini' => 0, 'login_sukses' => 0, 'perubahan_data' => 0];
$rows          = $rows ?? [];
$total         = (int) ($total ?? 0);
$currentPage   = (int) ($currentPage ?? 1);
$totalPages    = (int) ($totalPages ?? 1);
$perPage       = (int) ($perPage ?? 10);
$filters       = $filters ?? ['search' => '', 'aktivitas' => '', 'role' => '', 'dari' => '', 'sampai' => ''];
$filterOptions = $filterOptions ?? ['aktivitas' => [], 'roles' => []];

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$aksiBadge = static function ($aksi) {
    $aksi = strtolower((string) $aksi);
    $map = [
        'login'           => ['bg-success-subtle text-success border-success-subtle', 'Login'],
        'logout'          => ['bg-secondary-subtle text-secondary border-secondary-subtle', 'Logout'],
        'login_gagal'     => ['bg-danger-subtle text-danger border-danger-subtle', 'Login Gagal'],
        'change_password' => ['bg-info-subtle text-info-emphasis border-info-subtle', 'Ubah Password'],
        'create'          => ['bg-primary-subtle text-primary border-primary-subtle', 'Tambah Data'],
        'update'          => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'Ubah Data'],
        'delete'          => ['bg-danger-subtle text-danger border-danger-subtle', 'Hapus Data'],
        'view'            => ['bg-light text-dark border', 'Lihat'],
    ];
    return $map[$aksi] ?? ['bg-light text-dark border', strtoupper($aksi)];
};

$roleBadge = static function ($role) {
    $role = strtolower((string) $role);
    $map = [
        'superadmin' => 'bg-dark text-white',
        'komite'     => 'bg-primary-subtle text-primary',
        'dosen'      => 'bg-info-subtle text-info-emphasis',
        'mahasiswa'  => 'bg-success-subtle text-success',
        'guest'      => 'bg-secondary-subtle text-secondary',
    ];
    return $map[$role] ?? 'bg-light text-dark';
};

require_once __DIR__ . '/../../layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h3 class="fw-bold mb-0" style="font-size: 1.5rem; color: #0f172a;">Log Aktivitas Sistem</h3>
                <span class="badge rounded-pill bg-dark">Super Admin</span>
            </div>
            <p class="text-muted mb-0 small">Pantau seluruh riwayat login, logout, dan perubahan data pengguna.</p>
        </div>
    </div>

    <?php if (!$tableReady): ?>
        <div class="alert alert-warning mb-0">
            Tabel <code>log_aktivitas</code> belum tersedia di database. Jalankan migrasi Phinx terlebih dahulu (<code>vendor/bin/phinx migrate</code>).
        </div>
    <?php endif; ?>

    <!-- Kartu Statistik -->
    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Log Tercatat</div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= number_format($summary['total']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Aktivitas Hari Ini</div>
                    <div class="fs-4 fw-bold text-primary mt-1"><?= number_format($summary['hari_ini']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Login Berhasil</div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= number_format($summary['login_sukses']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Perubahan Data</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1"><?= number_format($summary['perubahan_data']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
            <form method="GET" action="<?= $e(BASE_URL . '/' . $slug) ?>" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold mb-1" for="filter-search">Cari</label>
                    <input type="text" id="filter-search" name="search" class="form-control form-control-sm"
                           value="<?= $e($filters['search']) ?>" placeholder="Pengguna, modul, deskripsi, URL, IP...">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="filter-aktivitas">Aktivitas</label>
                    <select id="filter-aktivitas" name="aktivitas" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <?php foreach ($filterOptions['aktivitas'] as $opt): ?>
                            <option value="<?= $e($opt) ?>"<?= $filters['aktivitas'] === $opt ? ' selected' : '' ?>>
                                <?= $e($opt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="filter-role">Role</label>
                    <select id="filter-role" name="role" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <?php foreach ($filterOptions['roles'] as $opt): ?>
                            <option value="<?= $e($opt) ?>"<?= $filters['role'] === $opt ? ' selected' : '' ?>>
                                <?= $e($opt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="filter-dari">Dari Tanggal</label>
                    <input type="date" id="filter-dari" name="dari" class="form-control form-control-sm" value="<?= $e($filters['dari']) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1" for="filter-sampai">Sampai</label>
                    <input type="date" id="filter-sampai" name="sampai" class="form-control form-control-sm" value="<?= $e($filters['sampai']) ?>">
                </div>
                <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                    <a href="<?= $e(BASE_URL . '/' . $slug) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <button type="submit" class="btn btn-sm btn-primary px-3">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Log Aktivitas -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 56px;">#</th>
                        <th style="width: 155px;">Waktu</th>
                        <th style="width: 190px;">Pengguna</th>
                        <th style="width: 130px;">Aktivitas</th>
                        <th style="width: 185px;">Modul</th>
                        <th>Deskripsi</th>
                        <th class="pe-3" style="width: 165px;">Metode &amp; IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-2 d-block mb-2"></i>
                                Belum ada catatan log aktivitas yang cocok.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $startNo = (($currentPage - 1) * $perPage) + 1; ?>
                        <?php foreach ($rows as $idx => $row): ?>
                            <?php [$badgeCls, $badgeLabel] = $aksiBadge($row['aktivitas'] ?? ''); ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $startNo + $idx ?></td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold text-dark"><?= $e(date('d M Y', strtotime((string) $row['created_at']))) ?></div>
                                    <div class="small text-muted"><?= $e(date('H:i:s', strtotime((string) $row['created_at']))) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark text-truncate" style="max-width: 180px;">
                                        <?= $e($row['username'] ?: ($row['akun_email'] ?: 'Guest')) ?>
                                    </div>
                                    <?php if (!empty($row['role'])): ?>
                                        <span class="badge rounded-pill <?= $e($roleBadge($row['role'])) ?>" style="font-size: 0.7rem;">
                                            <?= $e(strtoupper($row['role'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge border <?= $e($badgeCls) ?> px-2 py-1">
                                        <?= $e($badgeLabel) ?>
                                    </span>
                                </td>
                                <td>
                                    <code class="small text-primary"><?= $e($row['modul'] ?? '-') ?></code>
                                </td>
                                <td>
                                    <div class="text-dark"><?= $e($row['deskripsi'] ?: '-') ?></div>
                                    <?php if (!empty($row['url'])): ?>
                                        <div class="small text-muted text-truncate" style="max-width: 320px;" title="<?= $e($row['url']) ?>">
                                            <?= $e($row['url']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-3">
                                    <span class="badge bg-light text-dark border"><?= $e($row['method'] ?? '-') ?></span>
                                    <div class="small text-muted mt-1"><?= $e($row['ip_address'] ?: '-') ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total > 0): ?>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 px-3">
                <div class="small text-muted">
                    Menampilkan <?= (($currentPage - 1) * $perPage) + 1 ?> - <?= min($total, $currentPage * $perPage) ?> dari <?= number_format($total) ?> log
                </div>
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Navigasi halaman log">
                        <ul class="pagination pagination-sm mb-0">
                            <?php
                            $baseQuery = array_filter($filters, static fn($v) => $v !== '');
                            $buildPageUrl = static function ($p) use ($slug, $baseQuery) {
                                $q = array_merge($baseQuery, ['page' => $p]);
                                return BASE_URL . '/' . $slug . '?' . http_build_query($q);
                            };
                            ?>
                            <li class="page-item<?= $currentPage <= 1 ? ' disabled' : '' ?>">
                                <a class="page-link" href="<?= $e($buildPageUrl(max(1, $currentPage - 1))) ?>">‹</a>
                            </li>
                            <?php
                            $startPage = max(1, $currentPage - 2);
                            $endPage   = min($totalPages, $currentPage + 2);
                            for ($p = $startPage; $p <= $endPage; $p++):
                            ?>
                                <li class="page-item<?= $p === $currentPage ? ' active' : '' ?>">
                                    <a class="page-link" href="<?= $e($buildPageUrl($p)) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item<?= $currentPage >= $totalPages ? ' disabled' : '' ?>">
                                <a class="page-link" href="<?= $e($buildPageUrl(min($totalPages, $currentPage + 1))) ?>">›</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
