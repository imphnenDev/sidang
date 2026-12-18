<?php
// ====================================================================
// PENGATURAN HALAMAN INI
// ====================================================================
$slug    = $slug ?? 'dosen/revisi-skripsi-pembimbing';
$up      = '../..';              // views/dosen/revisiSkripsiPembimbing/ -> views/
$menuKey = $menuKey ?? 'dosen';

// data dari controller (kunci 'rows')
$rows = $rows ?? [];

$searchPlaceholder = 'Cari nama mahasiswa, NIM, prodi, atau judul...';
$itemLabel         = 'Mahasiswa';

// ====================================================================
// DATA DARI CONTROLLER (semua punya nilai bawaan yang aman)
// ====================================================================
$search      = $search ?? '';
$total       = (int) ($total       ?? count($rows));
$perPage     = (int) ($perPage     ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages  = (int) ($totalPages  ?? 1);
$flash       = $flash ?? null;

$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to   = $total > 0 ? $from + count($rows) - 1 : 0;

$pageUrl = fn($p) => htmlspecialchars(
    BASE_URL . '/' . $slug . '?' . http_build_query(['page' => $p, 'q' => $search])
);

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-column gap-1">
            <h3 class="mb-0 fw-bold">Revisi Sidang Skripsi Mahasiswa</h3>
            <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
        </div>

        <?php if (!empty($flash['message'])): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="content" class="main-content">

            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <!-- ===================== SEARCH ===================== -->
                    <form action="<?= BASE_URL ?>/<?= $slug ?>" method="GET"
                          class="d-flex flex-wrap align-items-stretch gap-3 pb-3" role="search">
                        <div class="flex-grow-1">
                            <div class="d-flex gap-2">
                                <input type="text" name="q" class="form-control px-3 py-2 input-sidang rounded-3"
                                       placeholder="<?= htmlspecialchars($searchPlaceholder) ?>"
                                       value="<?= htmlspecialchars($search) ?>">

                                <button type="submit"
                                        class="btn btn-sidang px-3 d-flex align-items-center gap-2 text-nowrap rounded-3">
                                    <i class="bi bi-search"></i> Cari
                                </button>
                            </div>
                        </div>
                    </form>

                    <?php if (empty($rows)): ?>

                        <!-- ===================== DATA KOSONG ===================== -->
                        <div class="text-center p-5 border rounded">
                            <i class="bi bi-inbox text-muted fs-1"></i>
                            <?php if ($search !== ''): ?>
                                <p class="mt-3 mb-3 text-muted">Tidak ada data revisi sidang skripsi yang cocok dengan "<?= htmlspecialchars($search) ?>".</p>
                                <a href="<?= BASE_URL ?>/<?= $slug ?>" class="btn btn-outline-secondary btn-sm">Hapus pencarian</a>
                            <?php else: ?>
                                <p class="mt-3 mb-0 text-muted">Belum ada data revisi sidang skripsi mahasiswa bimbingan.</p>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>

                        <!-- ===================== TABEL ===================== -->
                        <div class="border rounded overflow-hidden">
                            <div class="table-responsive">
                                <table class="table tbl-sidang table-hover align-middle mb-0">
                                    <thead>
                                    <tr>
                                        <th class="py-2">Mahasiswa</th>
                                        <th class="py-2">Prodi &amp; Kelas</th>
                                        <th class="py-2">Hari &amp; Tanggal</th>
                                        <th class="py-2">Status</th>
                                        <th class="py-2">Catatan</th>
                                        <th class="py-2">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php $isSelesai = ($row['status_revisi'] ?? 'berjalan') === 'selesai'; ?>
                                        <tr>
                                            <td class="py-3 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['nama'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['nama'] ?? '-') ?>
                                                </div>
                                                <div class="cell-sub cell-ellipsis">
                                                    NIM <?= htmlspecialchars($row['nim'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['prodi_kelas'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['prodi_kelas'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-3 fw-semibold">
                                                <div class="cell-ellipsis" title="<?= htmlspecialchars($row['tanggal_lengkap'] ?? '') ?>">
                                                    <?= htmlspecialchars($row['tanggal_singkat'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <?php if (($row['status_revisi'] ?? '') === 'tidak_lulus'): ?>
                                                    <span class="badge rounded-pill badge-nonaktif">Tidak Lulus</span>
                                                <?php elseif ($isSelesai): ?>
                                                    <span class="badge rounded-pill badge-selesai fw-semibold">Selesai</span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill badge-berlangsung fw-semibold">Berjalan</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3">
                                                <a href="<?= BASE_URL ?>/<?= $slug ?>/<?= (int) ($row['id'] ?? 0) ?>"
                                                   class="btn btn-sidang btn-sm px-3 py-2 d-inline-flex align-items-center gap-2 text-nowrap">
                                                    <i class="bi bi-file-earmark-text"></i>
                                                    <span>Catatan Revisi</span>
                                                </a>
                                            </td>
                                            <td class="py-3">
                                                <?php if (($row['hasil'] ?? '') === 'tidak_lulus'): ?>
                                                    <span class="badge rounded-pill badge-nonaktif">Tidak Lulus</span>
                                                <?php elseif (!empty($row['accepted_by_me'])): ?>
                                                    <span class="badge rounded-pill badge-aktif fw-semibold">Diterima</span>
                                                <?php elseif (!empty($row['can_accept']) && ($row['hasil'] ?? '') === 'lulus_revisi'): ?>
                                                    <button type="button" class="btn btn-sm px-3"
                                                            style="color: #fff; background-color: var(--success); border-color: var(--success);"
                                                            data-id="<?= (int) $row['id'] ?>"
                                                            data-nama="<?= htmlspecialchars($row['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                            data-bs-toggle="modal" data-bs-target="#modalTerimaRevisiPembimbing">
                                                        Terima
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- ===================== PAGINATION ===================== -->
                            <?php
                            $window = 2;
                            $start  = max(1, $currentPage - $window);
                            $end    = min($totalPages, $currentPage + $window);
                            ?>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 bg-light">
                                <small class="text-secondary">
                                    Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                    dari <strong class="text-dark"><?= $total ?></strong> <?= htmlspecialchars($itemLabel) ?>
                                </small>

                                <nav aria-label="Pagination">
                                    <ul class="pagination pagination-sm mb-0 gap-1">
                                        <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link rounded text-body"
                                               href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                        </li>

                                        <?php if ($start > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link rounded text-body" href="<?= $pageUrl(1) ?>">1</a>
                                            </li>
                                            <?php if ($start > 2): ?>
                                                <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <?php for ($i = $start; $i <= $end; $i++): ?>
                                            <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                                                <a class="page-link rounded <?= $i === $currentPage ? 'btn-sidang text-white' : 'text-body' ?>"
                                                   href="<?= $pageUrl($i) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($end < $totalPages): ?>
                                            <?php if ($end < $totalPages - 1): ?>
                                                <li class="page-item disabled"><span class="page-link rounded">&hellip;</span></li>
                                            <?php endif; ?>
                                            <li class="page-item">
                                                <a class="page-link rounded text-body" href="<?= $pageUrl($totalPages) ?>"><?= $totalPages ?></a>
                                            </li>
                                        <?php endif; ?>

                                        <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                                            <a class="page-link rounded text-body"
                                               href="<?= $pageUrl(min($totalPages, $currentPage + 1)) ?>">Selanjutnya</a>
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

    <div class="modal fade" id="modalTerimaRevisiPembimbing" tabindex="-1"
         aria-labelledby="modalTerimaRevisiPembimbingLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <form id="formTerimaRevisiPembimbing" method="POST" action="">
                    <div class="modal-header px-4 py-3 border-0" style="background-color: var(--primary);">
                        <h5 class="modal-title fw-semibold text-white mb-0" id="modalTerimaRevisiPembimbingLabel">Konfirmasi</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body bg-white p-4">
                        <p>Terima revisi skripsi <strong id="terimaRevisiNama"></strong>?</p>
                        <p class="text-muted small">Revisi selesai setelah ketiga penguji dan pembimbing menerima revisi.</p>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" class="btn btn-sidang px-4">Ya</button>
                            <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Tidak</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var modal = document.getElementById('modalTerimaRevisiPembimbing');
            modal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                if (!button || !button.dataset.id) {
                    event.preventDefault();
                    return;
                }
                document.getElementById('formTerimaRevisiPembimbing').action =
                    <?= json_encode(BASE_URL . '/' . $slug, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                    + '/' + encodeURIComponent(button.dataset.id) + '/accept';
                document.getElementById('terimaRevisiNama').textContent = button.dataset.nama || 'mahasiswa';
            });
        })();
    </script>

<?php require_once __DIR__ . '/' . $up . '/layout/footer.php'; ?>
