<?php
$slug        = $slug ?? 'komite/akun-komite';
$up          = '../..';
$summary     = $summary ?? ['total' => 0, 'aktif' => 0, 'nonaktif' => 0];
$rows        = $rows ?? [];
$total       = (int) ($total ?? 0);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages ?? 1);
$perPage     = (int) ($perPage ?? 10);
$search      = $search ?? '';
$status      = $status ?? '';
$flash       = $flash ?? null;

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../../layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h3 class="fw-bold mb-0" style="font-size: 1.5rem; color: #0f172a;">Manajemen Akun Komite</h3>
                <span class="badge rounded-pill bg-dark">Super Admin</span>
            </div>
            <p class="text-muted mb-0 small">Buat, perbarui, dan kelola status akun komite sistem.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 py-2 fw-semibold"
                data-bs-toggle="modal" data-bs-target="#modalTambahKomite">
            <i class="bi bi-plus-lg me-1"></i> Tambah Akun Komite
        </button>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'info') ?> alert-dismissible fade show flash-notification flash-notification-reference js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Kartu Statistik -->
    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Akun Komite</div>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= number_format($summary['total']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Akun Aktif</div>
                    <div class="fs-4 fw-bold text-success mt-1"><?= number_format($summary['aktif']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="text-muted small">Akun Nonaktif</div>
                    <div class="fs-4 fw-bold text-secondary mt-1"><?= number_format($summary['nonaktif']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
            <form method="GET" action="<?= $e(BASE_URL . '/' . $slug) ?>" class="row g-2 align-items-end">
                <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold mb-1" for="filter-search">Cari Akun</label>
                    <input type="text" id="filter-search" name="search" class="form-control form-control-sm"
                           value="<?= $e($search) ?>" placeholder="Cari username atau email komite...">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1" for="filter-status">Status</label>
                    <select id="filter-status" name="status" class="form-select form-select-sm">
                        <option value="">Semua Status</option>
                        <option value="aktif"<?= $status === 'aktif' ? ' selected' : '' ?>>Aktif</option>
                        <option value="nonaktif"<?= $status === 'nonaktif' ? ' selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-2 justify-content-end">
                    <a href="<?= $e(BASE_URL . '/' . $slug) ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Akun Komite -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 0.875rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 56px;">#</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th style="width: 120px;">Status</th>
                        <th style="width: 165px;">Dibuat</th>
                        <th class="text-end pe-3" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-person-x fs-2 d-block mb-2"></i>
                                Belum ada akun komite yang terdaftar.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $startNo = (($currentPage - 1) * $perPage) + 1; ?>
                        <?php foreach ($rows as $idx => $row): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $startNo + $idx ?></td>
                                <td class="fw-semibold text-dark"><?= $e($row['username']) ?></td>
                                <td><?= $e($row['email']) ?></td>
                                <td>
                                    <?php if (($row['status'] ?? '') === 'aktif'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small">
                                    <?= $e(date('d M Y, H:i', strtotime((string) $row['created_at']))) ?>
                                </td>
                                <td class="text-end pe-3">
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1 js-edit-komite"
                                            data-id="<?= (int) $row['id'] ?>"
                                            data-username="<?= $e($row['username']) ?>"
                                            data-email="<?= $e($row['email']) ?>"
                                            data-status="<?= $e($row['status']) ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalEditKomite">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger js-delete-komite"
                                            data-id="<?= (int) $row['id'] ?>"
                                            data-username="<?= $e($row['username']) ?>"
                                            data-bs-toggle="modal" data-bs-target="#modalHapusKomite">
                                        <i class="bi bi-trash"></i>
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
                    Menampilkan <?= (($currentPage - 1) * $perPage) + 1 ?> - <?= min($total, $currentPage * $perPage) ?> dari <?= number_format($total) ?> akun
                </div>
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Navigasi halaman akun komite">
                        <ul class="pagination pagination-sm mb-0">
                            <?php
                            $baseQ = array_filter(['search' => $search, 'status' => $status], static fn($v) => $v !== '');
                            $pageUrl = static fn($p) => BASE_URL . '/' . $slug . '?' . http_build_query(array_merge($baseQ, ['page' => $p]));
                            ?>
                            <li class="page-item<?= $currentPage <= 1 ? ' disabled' : '' ?>">
                                <a class="page-link" href="<?= $e($pageUrl(max(1, $currentPage - 1))) ?>">‹</a>
                            </li>
                            <?php for ($p = max(1, $currentPage - 2); $p <= min($totalPages, $currentPage + 2); $p++): ?>
                                <li class="page-item<?= $p === $currentPage ? ' active' : '' ?>">
                                    <a class="page-link" href="<?= $e($pageUrl($p)) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item<?= $currentPage >= $totalPages ? ' disabled' : '' ?>">
                                <a class="page-link" href="<?= $e($pageUrl(min($totalPages, $currentPage + 1))) ?>">›</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah Akun Komite -->
<div class="modal fade" id="modalTambahKomite" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/store') ?>">
                <div class="modal-header border-bottom px-4 py-3">
                    <h6 class="modal-title fw-bold mb-0">Tambah Akun Komite</h6>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3 d-grid gap-3">
                    <div>
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control form-control-sm" maxlength="50" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-sm" maxlength="150" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="12" required>
                        <div class="form-text">Minimal 12 karakter, wajib huruf besar, huruf kecil, angka, dan simbol.</div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Akun Komite -->
<div class="modal fade" id="modalEditKomite" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="" id="formEditKomite">
                <div class="modal-header border-bottom px-4 py-3">
                    <h6 class="modal-title fw-bold mb-0">Edit Akun Komite</h6>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3 d-grid gap-3">
                    <div>
                        <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="edit-komite-username" class="form-control form-control-sm" maxlength="50" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="edit-komite-email" class="form-control form-control-sm" maxlength="150" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Password Baru (Opsional)</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="12" placeholder="Kosongkan jika tidak diubah">
                        <div class="form-text">Jika diisi: minimal 12 karakter, huruf besar, huruf kecil, angka, dan simbol.</div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="edit-komite-status" class="form-select form-select-sm">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Akun Komite -->
<div class="modal fade" id="modalHapusKomite" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow rounded-4">
            <form method="POST" action="" id="formHapusKomite">
                <div class="modal-body p-4 text-center">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-2 mb-2 d-block"></i>
                    <h6 class="fw-bold mb-1">Hapus Akun Komite?</h6>
                    <p class="text-muted small mb-3">Akun <strong id="hapus-komite-nama"></strong> akan dihapus permanen.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-danger fw-semibold px-3">Hapus</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var baseSlug = '<?= $e(BASE_URL . '/' . $slug) ?>';
    document.querySelectorAll('.js-edit-komite').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('formEditKomite').action = baseSlug + '/' + btn.dataset.id + '/update';
            document.getElementById('edit-komite-username').value = btn.dataset.username || '';
            document.getElementById('edit-komite-email').value = btn.dataset.email || '';
            document.getElementById('edit-komite-status').value = btn.dataset.status || 'aktif';
        });
    });
    document.querySelectorAll('.js-delete-komite').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('formHapusKomite').action = baseSlug + '/' + btn.dataset.id + '/delete';
            document.getElementById('hapus-komite-nama').textContent = btn.dataset.username || '';
        });
    });
})();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
