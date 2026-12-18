<?php
$slug          = $slug ?? 'komite/log-aktivitas';
$up            = '../..';
$tableReady    = $tableReady ?? true;
$summary       = $summary ?? ['total' => 0, 'hari_ini' => 0, 'login_sukses' => 0, 'perubahan_data' => 0, 'total_error' => 0];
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
        'error'           => ['bg-danger text-white border-danger', 'Error Sistem'],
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
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Log Tercatat</div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= number_format($summary['total']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Aktivitas Hari Ini</div>
                    <div class="fs-4 fw-bold text-primary mt-1"><?= number_format($summary['hari_ini']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Login Berhasil</div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= number_format($summary['login_sukses']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Perubahan Data</div>
                    <div class="fs-4 fw-bold text-warning-emphasis mt-1"><?= number_format($summary['perubahan_data']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Error / Gagal</div>
                    <div class="fs-4 fw-bold text-danger mt-1"><?= number_format((int) ($summary['total_error'] ?? 0)) ?></div>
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
                        <th style="width: 155px;">Metode &amp; IP</th>
                        <th class="pe-3 text-center" style="width: 95px;">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-2 d-block mb-2"></i>
                                Belum ada catatan log aktivitas yang cocok.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $startNo = (($currentPage - 1) * $perPage) + 1; ?>
                        <?php foreach ($rows as $idx => $row): ?>
                            <?php
                            [$badgeCls, $badgeLabel] = $aksiBadge($row['aktivitas'] ?? '');
                            $hasDetailError = trim((string) ($row['detail_error'] ?? '')) !== '';
                            $isErrorRow = $hasDetailError || strtolower((string) ($row['aktivitas'] ?? '')) === 'error';
                            $logPayload = [
                                'waktu'        => date('d M Y H:i:s', strtotime((string) $row['created_at'])),
                                'pengguna'     => $row['username'] ?: ($row['akun_email'] ?: 'Guest'),
                                'role'         => strtoupper((string) ($row['role'] ?: '-')),
                                'aktivitas'    => $badgeLabel,
                                'modul'        => $row['modul'] ?? '-',
                                'deskripsi'    => $row['deskripsi'] ?: '-',
                                'detail_error' => $row['detail_error'] ?? '',
                                'method'       => $row['method'] ?? '-',
                                'url'          => $row['url'] ?: '-',
                                'ip'           => $row['ip_address'] ?: '-',
                                'user_agent'   => $row['user_agent'] ?: '-',
                            ];
                            ?>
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
                                <td>
                                    <span class="badge bg-light text-dark border"><?= $e($row['method'] ?? '-') ?></span>
                                    <div class="small text-muted mt-1"><?= $e($row['ip_address'] ?: '-') ?></div>
                                </td>
                                <td class="pe-3 text-center">
                                    <button type="button"
                                            class="btn btn-sm <?= $isErrorRow ? 'btn-outline-danger' : 'btn-outline-secondary' ?> js-btn-detail-log"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDetailLog"
                                            data-log="<?= $e(json_encode($logPayload, JSON_UNESCAPED_UNICODE)) ?>">
                                        <i class="bi bi-eye me-1"></i>Detail
                                    </button>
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

<!-- Modal Detail Log Aktivitas -->
<div class="modal fade" id="modalDetailLog" tabindex="-1" aria-labelledby="modalDetailLogLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header px-4 py-3 border-bottom">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="modalDetailLogLabel" style="color: var(--primary);">Detail Log Aktivitas</h5>
                    <small class="text-muted">Informasi lengkap kejadian &amp; detail error sistem</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <div class="card border bg-white rounded-3 p-3 mb-3">
                    <div class="row g-2 small">
                        <div class="col-md-6"><span class="text-muted">Waktu:</span> <strong id="logDetailWaktu">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Aktivitas:</span> <strong id="logDetailAktivitas">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Pengguna:</span> <strong id="logDetailPengguna">-</strong> (<span id="logDetailRole">-</span>)</div>
                        <div class="col-md-6"><span class="text-muted">Modul:</span> <code id="logDetailModul">-</code></div>
                        <div class="col-md-6"><span class="text-muted">Metode &amp; IP:</span> <strong id="logDetailMethodIp">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">URL:</span> <span id="logDetailUrl" class="text-break">-</span></div>
                        <div class="col-12"><span class="text-muted">User Agent:</span> <span id="logDetailUa" class="text-break text-secondary">-</span></div>
                    </div>
                </div>

                <div class="card border bg-white rounded-3 p-3 mb-3">
                    <div class="small fw-semibold text-muted mb-1">Deskripsi</div>
                    <div id="logDetailDeskripsi" class="text-dark small text-break">-</div>
                </div>

                <div id="logDetailErrorWrapper" class="card border border-danger-subtle bg-white rounded-3 p-3 d-none">
                    <div class="small fw-semibold text-danger mb-2">
                        <i class="bi bi-bug me-1"></i>Detail Error / Stack Trace
                    </div>
                    <pre id="logDetailError" class="bg-dark text-light p-3 rounded-3 small mb-0" style="max-height: 320px; overflow: auto; white-space: pre-wrap; word-break: break-word;"></pre>
                </div>
            </div>
            <div class="modal-footer px-4 py-2 bg-white border-top">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-btn-detail-log').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var data = {};
            try {
                data = JSON.parse(btn.getAttribute('data-log') || '{}');
            } catch (e) {
                data = {};
            }

            document.getElementById('logDetailWaktu').textContent = data.waktu || '-';
            document.getElementById('logDetailAktivitas').textContent = data.aktivitas || '-';
            document.getElementById('logDetailPengguna').textContent = data.pengguna || '-';
            document.getElementById('logDetailRole').textContent = data.role || '-';
            document.getElementById('logDetailModul').textContent = data.modul || '-';
            document.getElementById('logDetailMethodIp').textContent = (data.method || '-') + ' • ' + (data.ip || '-');
            document.getElementById('logDetailUrl').textContent = data.url || '-';
            document.getElementById('logDetailUa').textContent = data.user_agent || '-';
            document.getElementById('logDetailDeskripsi').textContent = data.deskripsi || '-';

            var errWrap = document.getElementById('logDetailErrorWrapper');
            var errPre = document.getElementById('logDetailError');
            var errText = (data.detail_error || '').trim();
            if (errText !== '') {
                errPre.textContent = errText;
                errWrap.classList.remove('d-none');
            } else {
                errPre.textContent = '';
                errWrap.classList.add('d-none');
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
