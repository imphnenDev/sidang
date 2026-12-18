<?php
$slug = $slug ?? 'dosen/penilaian-proposal';
$up = '../..';
$menuKey = $menuKey ?? 'dosen';
$title = $title ?? 'Penilaian Seminar Proposal';
$rows = $rows ?? [];
$search = $search ?? '';
$sort = $sort ?? '';
$sortOptions = $sortOptions ?? [];
$flash = $flash ?? null;
$total = (int) ($total ?? count($rows));
$perPage = (int) ($perPage ?? 10);
$currentPage = (int) ($currentPage ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$from = $total > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
$to = $total > 0 ? min($total, $from + count($rows) - 1) : 0;
$e = $e ?? static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$pageUrl = static function ($page) use ($e, $slug, $search, $sort) {
    return $e(BASE_URL . '/' . $slug . '?' . http_build_query(array_filter([
        'page' => $page,
        'q' => $search,
        'sort' => $sort,
    ], static fn($value) => $value !== '' && $value !== null)));
};

require_once __DIR__ . '/' . $up . '/layout/header.php';
?>

<div class="d-flex flex-column gap-4">
    <div class="d-flex flex-column gap-1">
        <h3 class="mb-0 fw-bold"><?= $e($title) ?></h3>
        <p class="small m-0 text-secondary">Sistem SIDANG Jurusan Teknik Informatika dan Komputer PNJ</p>
    </div>

    <?php if (!empty($flash['message'])): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'success') ?> alert-dismissible fade show flash-notification js-flash-notification mb-0"
             role="alert">
            <?= $e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div id="content" class="main-content">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <form action="<?= $e(BASE_URL . '/' . $slug) ?>" method="GET"
                      class="d-flex flex-wrap align-items-stretch gap-3 pb-3 border-bottom" role="search">
                    <div class="flex-grow-1">
                        <input type="search" name="q" class="form-control input-sidang"
                               placeholder="Cari nama mahasiswa, NIM, kelompok, atau lokasi..."
                               aria-label="Cari nama mahasiswa, NIM, kelompok, atau lokasi"
                               value="<?= $e($search) ?>">
                    </div>
                    <select name="sort" class="form-select input-sidang w-auto" aria-label="Urutkan jadwal">
                        <option value="">Urutkan</option>
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= $e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>>
                                <?= $e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sidang d-inline-flex align-items-center gap-2">
                        <i class="bi bi-search" aria-hidden="true"></i> Cari
                    </button>
                </form>

                <?php if (!$rows): ?>
                    <div class="text-center p-5 border rounded mt-3">
                        <i class="bi bi-inbox text-muted fs-1" aria-hidden="true"></i>
                        <p class="mt-3 mb-0 text-secondary">
                            <?= $search !== '' ? 'Tidak ada jadwal yang cocok dengan pencarian.' : 'Belum ada jadwal seminar proposal untuk Anda.' ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="border rounded overflow-hidden mt-3">
                        <div class="table-responsive">
                            <table class="table tbl-sidang table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Tempat</th>
                                        <th>Waktu</th>
                                        <th>Daftar Mahasiswa</th>
                                        <th>Status</th>
                                        <th class="text-center">Detail</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        $inputUrl = BASE_URL . '/' . $slug . '/' . (int) $row['id'];
                                        if (($row['resume_stage'] ?? 'assessment') === 'recap') {
                                            $inputUrl .= '/recap';
                                        }
                                        if (!empty($row['resume_peserta_sidang_id'])) {
                                            $inputUrl .= '?peserta_sidang_id=' . (int) $row['resume_peserta_sidang_id'];
                                        }
                                        ?>
                                        <tr>
                                            <td class="py-3">
                                                <div class="fw-semibold">ONLINE</div>
                                                <?php if (!empty($row['lokasi_tautan'])): ?>
                                                    <a class="cell-sub cell-ellipsis d-block"
                                                       href="<?= $e($row['lokasi_tautan']) ?>"
                                                       target="_blank" rel="noopener noreferrer"
                                                       title="<?= $e($row['lokasi'] ?? '') ?>">
                                                        <?= $e($row['lokasi'] ?? '') ?>
                                                    </a>
                                                <?php else: ?>
                                                    <div class="cell-sub cell-ellipsis" title="<?= $e($row['lokasi'] ?? '') ?>">
                                                        <?= $e($row['lokasi'] ?? 'Tautan belum tersedia') ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3 fw-semibold">
                                                <div class="cell-ellipsis"><?= $e($row['hari_tanggal'] ?? '-') ?></div>
                                                <div class="cell-sub cell-ellipsis"><?= $e($row['waktu'] ?? '-') ?></div>
                                            </td>
                                            <td class="py-3">
                                                <?php if (!empty($row['peserta'])): ?>
                                                    <div class="d-flex flex-column gap-1">
                                                        <?php foreach ($row['peserta'] as $peserta): ?>
                                                            <div class="small">
                                                                <span class="fw-semibold text-dark"><?= $e($peserta['nama'] ?? '-') ?></span>
                                                                <span class="text-secondary">(<?= $e($peserta['nim'] ?? '-') ?>)</span>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-secondary small">Belum ada peserta</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3">
                                                <span class="badge badge-keg rounded-pill fw-semibold <?= $e($row['status_class'] ?? 'badge-nonaktif') ?>">
                                                    <?= $e($row['status_label'] ?? '-') ?>
                                                </span>
                                            </td>
                                            <td class="py-3 text-center">
                                                <button type="button" class="btn btn-lihat btn-sm px-3"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalDetailProposal-<?= (int) $row['id'] ?>">
                                                    <i class="bi bi-eye me-1" aria-hidden="true"></i> Lihat
                                                </button>
                                            </td>
                                            <td class="py-3 text-center">
                                                <?php if (!empty($row['boleh_menilai']) && !empty($row['input_nilai_bisa'])): ?>
                                                    <a class="btn btn-sidang btn-sm px-3"
                                                       href="<?= $e($inputUrl) ?>">
                                                        Input Nilai
                                                    </a>
                                                <?php elseif (!empty($row['boleh_approval'])): ?>
                                                    <button type="button" class="btn btn-sidang btn-sm px-3"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalDetailProposal-<?= (int) $row['id'] ?>">
                                                        Approval Berita Acara
                                                    </button>
                                                <?php elseif (empty($row['boleh_menilai'])): ?>
                                                    <span class="text-secondary small">Hanya informasi</span>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-secondary btn-sm px-3" disabled>
                                                        Input Nilai
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php
                        $window = 2;
                        $start = max(1, $currentPage - $window);
                        $end = min($totalPages, $currentPage + $window);
                        ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 bg-light">
                            <small class="text-secondary">
                                Menampilkan <strong class="text-dark"><?= $from ?> - <?= $to ?></strong>
                                dari <strong class="text-dark"><?= $total ?></strong> sidang
                            </small>
                            <nav aria-label="Pagination">
                                <ul class="pagination pagination-sm mb-0 gap-1">
                                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                                        <a class="page-link rounded text-body"
                                           href="<?= $pageUrl(max(1, $currentPage - 1)) ?>">Sebelumnya</a>
                                    </li>
                                    <?php for ($page = $start; $page <= $end; $page++): ?>
                                        <li class="page-item">
                                            <a class="page-link rounded <?= $page === $currentPage ? 'text-white' : 'text-body' ?>"
                                               style="<?= $page === $currentPage ? 'background: var(--primary); border-color: var(--primary);' : '' ?>"
                                               href="<?= $pageUrl($page) ?>"><?= $page ?></a>
                                        </li>
                                    <?php endfor; ?>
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

<?php
require __DIR__ . '/form.php';
require_once __DIR__ . '/' . $up . '/layout/footer.php';
?>