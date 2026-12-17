<?php
// Deployment tracking: daftar calon dan penugasan pembimbing dikelola per mahasiswa.
$slug      = 'komite/pembagian-bimbingan';
$modalName = 'PembagianBimbingan';
$up        = '../..';

$columns = [
    'dosen'           => 'Pembimbing',
    'total_mahasiswa' => 'Total Mahasiswa',
    'status'          => 'Status',
];
$widths = [
    'dosen'           => 40,
    'total_mahasiswa' => 16,
    'status'          => 20,
];
$centeredColumns = ['total_mahasiswa', 'status'];
$searchPlaceholder = 'Cari nama dosen atau NIP...';
$itemLabel         = 'dosen pembimbing';
$modalFormId       = 'modalForm' . $modalName;

$rows           = $rows ?? [];
$summary        = $summary ?? [];
$dosenList      = $dosenList ?? [];
$pilihanMahasiswa = $pilihanMahasiswa ?? [];
$search         = $search ?? '';
$total          = (int) ($total ?? count($rows));
$perPage        = (int) ($perPage ?? 10);
$currentPage    = (int) ($currentPage ?? 1);
$totalPages     = (int) ($totalPages ?? 1);
$flash          = $flash ?? null;

$statTotalDosen     = (int) ($summary['total_dosen'] ?? $total);
$statTotalMahasiswa = (int) ($summary['total_mahasiswa'] ?? array_sum(array_column($rows, 'total_mahasiswa')));
$statMenungguAcc    = (int) ($summary['menunggu_acc'] ?? array_sum(array_column($rows, 'menunggu_acc')));
$statMenungguTetap  = count($pilihanMahasiswa);

$from   = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to     = $total > 0 ? $from + count($rows) - 1 : 0;
$pageUrl = fn($page) => BASE_URL . '/' . $slug . '?' . http_build_query([
    'page' => $page,
    'q'    => $search,
]);

require_once __DIR__ . '/' . $up . '/layout/header.php';
require __DIR__ . '/form.php';
?>

<div class="d-flex flex-column gap-4">
    <!-- Page Header -->
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold">Manajemen Pembagian Bimbingan</h3>
        <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

    <!-- Flash Notification -->
    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div id="content" class="main-content">

        <!-- ===================== KARTU STATISTIK ===================== -->
        <?php if ($statTotalDosen > 0 || $statMenungguTetap > 0): ?>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stat-label">Total Dosen Pembimbing</div>
                                <div class="stat-value"><?= $statTotalDosen ?></div>
                            </div>
                            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                        </div>
                        <div class="stat-desc mt-2">Dosen memiliki mahasiswa bimbingan</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stat-label">Total Mahasiswa Bimbingan</div>
                                <div class="stat-value"><?= $statTotalMahasiswa ?></div>
                            </div>
                            <div class="stat-icon"><i class="bi bi-mortarboard-fill"></i></div>
                        </div>
                        <div class="stat-desc mt-2">
                            <?= $statMenungguAcc > 0
                                ? ($statMenungguAcc . ' mahasiswa menunggu ACC dosen pembimbing')
                                : 'Seluruh penugasan telah disetujui dosen' ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="stat-label">Menunggu Penetapan (Tahap 2)</div>
                                <div class="stat-value"><?= $statMenungguTetap ?></div>
                            </div>
                            <div class="stat-icon"><i class="bi bi-person-plus-fill"></i></div>
                        </div>
                        <div class="stat-desc mt-2">Pengajuan diterima &amp; belum ditetapkan pembimbing</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===================== INFO MAHASISWA MENUNGGU PENETAPAN (TAHAP 2) ===================== -->
        <?php if (!empty($pilihanMahasiswa)): ?>
        <?php
        $statPenugasanUlang = count(array_filter(
            $pilihanMahasiswa,
            static fn($calon) => !empty($calon['dosen_terakhir_menolak'])
        ));
        ?>
        <div class="alert alert-info border-0 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-0"
             style="background-color: var(--color-secondary); color: var(--primary); border-radius: 10px;">
            <div class="d-flex align-items-center gap-2 small">
                <i class="bi bi-hourglass-split fs-5"></i>
                <span>
                    Terdapat <strong><?= $statMenungguTetap ?> mahasiswa</strong> yang pengajuannya telah diterima dan menunggu penetapan dosen pembimbing<?php if ($statPenugasanUlang > 0): ?> (<strong><?= $statPenugasanUlang ?></strong> penugasan ulang)<?php endif; ?>.
                </span>
            </div>
            <button type="button"
                    class="btn btn-sidang btn-sm text-nowrap"
                    data-bs-toggle="modal"
                    data-bs-target="#<?= $e($modalFormId . '-tambah') ?>">
                <i class="bi bi-person-plus me-1"></i>Tetapkan Sekarang
            </button>
        </div>
        <?php endif; ?>

        <!-- Main Table Card -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <!-- Search + Add -->
                <div class="d-flex flex-column flex-sm-row gap-2 pb-3 border-bottom">
                    <form action="<?= $e(BASE_URL . '/' . $slug) ?>" method="GET"
                          role="search" class="d-flex gap-2 flex-grow-1">
                        <input type="search" name="q" class="form-control input-sidang"
                               placeholder="<?= $e($searchPlaceholder) ?>"
                               value="<?= $e($search) ?>"
                               aria-label="<?= $e($searchPlaceholder) ?>">
                        <button type="submit" class="btn btn-sidang d-inline-flex align-items-center gap-2 text-nowrap">
                            <i class="bi bi-search"></i> Cari
                        </button>
                    </form>
                    <button type="button"
                            class="btn btn-sidang d-inline-flex align-items-center gap-2 text-nowrap"
                            data-bs-toggle="modal"
                            data-bs-target="#<?= $e($modalFormId . '-tambah') ?>">
                        <i class="bi bi-plus-lg"></i> Tambah Data
                    </button>
                </div>

                <?php if (!$rows): ?>
                    <!-- Empty State -->
                    <div class="text-center py-5">
                        <div class="mb-3">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                                  style="width:80px;height:80px;background:var(--color-secondary);">
                                <i class="bi bi-inbox fs-2" style="color:var(--primary);"></i>
                            </span>
                        </div>
                        <?php if ($search !== ''): ?>
                            <p class="mb-2 fw-semibold text-secondary">Tidak ada dosen yang cocok dengan pencarian.</p>
                            <a href="<?= $e(BASE_URL . '/' . $slug) ?>"
                               class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-x-circle me-1"></i>Hapus pencarian
                            </a>
                        <?php else: ?>
                            <p class="mb-3 fw-semibold text-secondary">Belum ada dosen dengan mahasiswa bimbingan.</p>
                            <button type="button"
                                    class="btn btn-sidang btn-sm d-inline-flex align-items-center gap-2"
                                    data-bs-toggle="modal"
                                    data-bs-target="#<?= $e($modalFormId . '-tambah') ?>">
                                <i class="bi bi-plus-lg"></i> Tambah Pembagian Bimbingan Pertama
                            </button>
                        <?php endif; ?>
                    </div>

                <?php else: ?>
                    <!-- Table -->
                    <div class="border rounded overflow-hidden mt-3">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <?php foreach ($columns as $key => $label): ?>
                                            <th class="py-2 <?= in_array($key, $centeredColumns, true) ? 'text-center' : '' ?>"
                                                style="width: <?= (int) ($widths[$key] ?? 0) ?>%;">
                                                <?= $e($label) ?>
                                            </th>
                                        <?php endforeach; ?>
                                        <th class="py-2 text-center" style="width:12%;">Detail</th>
                                        <th class="py-2 text-center" style="width:12%;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <tr>
                                            <!-- Kolom: Pembimbing -->
                                            <td class="py-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                                          style="width:36px;height:36px;background:var(--color-secondary);color:var(--primary);font-size:.8rem;">
                                                        <?php
                                                        $inisial = '';
                                                        foreach (array_slice(preg_split('/\s+/', trim((string)$row['dosen'])), 0, 2) as $bagian) {
                                                            $inisial .= mb_strtoupper(mb_substr($bagian, 0, 1));
                                                        }
                                                        echo $e($inisial ?: 'D');
                                                        ?>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <div class="cell-ellipsis fw-semibold"
                                                             title="<?= $e($row['dosen']) ?>">
                                                            <?= $e($row['dosen']) ?>
                                                        </div>
                                                        <div class="cell-sub cell-ellipsis">NIP: <?= $e($row['nip']) ?></div>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Kolom: Total Mahasiswa -->
                                            <td class="py-2 text-center">
                                                <span class="badge rounded-pill fw-bold px-3 py-2"
                                                      style="background:var(--color-secondary);color:var(--primary);font-size:.82rem;">
                                                    <?= (int) $row['total_mahasiswa'] ?>
                                                </span>
                                            </td>

                                            <!-- Kolom: Status -->
                                            <td class="py-2 text-center">
                                                <?php if (!empty($row['menunggu_acc'])): ?>
                                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">
                                                        <?= (int) $row['menunggu_acc'] ?> Menunggu ACC
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill badge-aktif">
                                                        Semua Disetujui
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Kolom: Detail -->
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#<?= $e($modalFormId . '-detail-' . $row['dosen_id']) ?>">
                                                    <i class="bi bi-eye-fill"></i> Lihat
                                                </button>
                                            </td>

                                            <!-- Kolom: Aksi -->
                                            <td class="py-2 text-center">
                                                <button type="button" class="btn btn-sidang btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#<?= $e($modalFormId . '-ubah-' . $row['dosen_id']) ?>">Edit
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php
                        $window = 2;
                        $start  = max(1, $currentPage - $window);
                        $end    = min($totalPages, $currentPage + $window);
                        ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2"
                             style="background: var(--bg-input);">
                            <small style="color: var(--color-text-desc);">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> <?= $e($itemLabel) ?>
                            </small>
                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded"
                                           style="color: var(--color-text);"
                                           href="<?= $e($pageUrl(max(1, $currentPage - 1))) ?>">
                                            <i class="bi bi-chevron-left"></i>
                                        </a>
                                    </li>

                                    <?php if ($start > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded"
                                               style="color: var(--color-text);"
                                               href="<?= $e($pageUrl(1)) ?>">1</a>
                                        </li>
                                        <?php if ($start > 2): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link rounded">&hellip;</span>
                                            </li>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $start; $i <= $end; $i++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $i === $currentPage ? 'text-white' : '' ?>"
                                               style="<?= $i === $currentPage
                                                   ? 'background: var(--primary); border-color: var(--primary);'
                                                   : 'color: var(--color-text);' ?>"
                                               href="<?= $e($pageUrl($i)) ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($end < $totalPages): ?>
                                        <?php if ($end < $totalPages - 1): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link rounded">&hellip;</span>
                                            </li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link rounded"
                                               style="color: var(--color-text);"
                                               href="<?= $e($pageUrl($totalPages)) ?>"><?= $totalPages ?></a>
                                        </li>
                                    <?php endif; ?>

                                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                        <a class="page-link rounded"
                                           style="color: var(--color-text);"
                                           href="<?= $e($pageUrl(min($totalPages, $currentPage + 1))) ?>">
                                            <i class="bi bi-chevron-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
