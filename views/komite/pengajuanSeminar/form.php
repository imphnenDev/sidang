<?php
$modalId       = $modalFormId ?? 'modalFormPengajuanSeminar';
$rows          = $rows ?? [];
$scheduledView = !empty($scheduledView);

$show = static fn($v) => ($v === null || $v === '') ? '-' : htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<?php foreach ($rows as $item): ?>
    <?php
    $mid = $modalId . '-' . ($item['id'] ?? '');
    $dosenNama = is_array($item['dosen'] ?? null) ? ($item['dosen'][0]['nama'] ?? '') : ($item['dosen'] ?? '');
    $dosenNip  = is_array($item['dosen'] ?? null) ? ($item['dosen'][0]['nip'] ?? '') : ($item['nip'] ?? '');
    ?>
    <div class="modal fade" id="<?= htmlspecialchars($mid, ENT_QUOTES, 'UTF-8') ?>" tabindex="-1"
         aria-labelledby="<?= htmlspecialchars($mid, ENT_QUOTES, 'UTF-8') ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header px-4 py-3 border-bottom align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                        <div>
                            <h5 class="fw-bold mb-0" id="<?= htmlspecialchars($mid, ENT_QUOTES, 'UTF-8') ?>Label" style="color: var(--primary);">
                                Detail Pengajuan Seminar Proposal
                            </h5>
                            <small style="font-size: 0.7rem; color: var(--color-text-desc);">
                                Sistem SIDANG TIK PNJ &bull; Verifikasi Berkas &amp; Penjadwalan Seminar
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body bg-light scroll-thin p-4">
                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Informasi Mahasiswa &amp; Pembimbing</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">Nama Mahasiswa</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['mahasiswa'] ?? '') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">NIM</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold"><?= $show($item['nim'] ?? '') ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">Program Studi / Kelas</div>
                                <div class="rounded-2 border bg-light px-3 py-2">
                                    <?= $show(trim(($item['prodi'] ?? '') . (!empty($item['kelas']) ? ' - ' . $item['kelas'] : ''))) ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label fw-semibold small">Dosen Pembimbing</div>
                                <div class="rounded-2 border bg-light px-3 py-2">
                                    <?= $show($dosenNama) ?><?= $dosenNip !== '' ? ' (' . $show($dosenNip) . ')' : '' ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border bg-white shadow-sm rounded-3 p-4 mb-3">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Dokumen Laporan Seminar Proposal</h6>
                        <div class="form-label fw-semibold small">Link File Laporan</div>
                        <?php if (!empty($item['link_file'])): ?>
                            <div class="rounded-2 border bg-light px-3 py-2 text-break">
                                <a href="<?= htmlspecialchars((string) $item['link_file'], ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank" rel="noopener noreferrer">
                                    <?= htmlspecialchars((string) $item['link_file'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="rounded-2 border bg-light px-3 py-2 text-muted">-</div>
                        <?php endif; ?>
                    </div>

                    <div class="card border bg-white shadow-sm rounded-3 p-4">
                        <h6 class="fw-bold pb-2 mb-3 border-bottom" style="color: var(--primary);">Topik &amp; Judul Skripsi</h6>
                        <div class="d-flex flex-column gap-3">
                            <div>
                                <div class="form-label fw-semibold small">Topik / Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Sub Judul</div>
                                <div class="rounded-2 border bg-light px-3 py-2 fw-semibold"><?= $show($item['sub_judul'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Abstrak Ringkas</div>
                                <div class="rounded-2 border bg-light px-3 py-2 small" style="line-height: 1.7;"><?= $show($item['abstrak'] ?? '') ?></div>
                            </div>
                            <div>
                                <div class="form-label fw-semibold small">Studi Kasus</div>
                                <div class="rounded-2 border bg-light px-3 py-2"><?= $show($item['studi_kasus'] ?? '') ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer px-4 py-2 bg-white border-top d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                    <?php if (!$scheduledView): ?>
                        <a href="<?= BASE_URL ?>/komite/pengajuan-seminar/<?= (int) ($item['pendaftaran_sidang_id'] ?? $item['id'] ?? 0) ?>/jadwalkan"
                           class="btn btn-sidang px-4">
                            Jadwalkan Seminar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
