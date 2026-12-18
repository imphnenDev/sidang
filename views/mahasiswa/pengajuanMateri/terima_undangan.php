<?php
$slug       = $slug ?? 'mahasiswa/pengajuan-materi';
$invitation = $invitation ?? [];
$dosenList  = $dosenList ?? [];
$sig        = $sig ?? '';
$flash      = $flash ?? null;

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$refNas = $invitation['referensi_nasional'] ?? [];
$refInt = $invitation['referensi_internasional'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Undangan Kelompok</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4 py-md-5" style="max-width: 780px;">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-1" style="color: #004684;">Terima Undangan Kelompok Pendaftaran</h5>
            <p class="text-muted small mb-3">
                Data topik, abstrak, studi kasus, dan referensi sudah terisi otomatis dari pengajuan ketua kelompok.
                Anda cukup memastikan <strong>data diri</strong>, mengisi <strong>judul</strong>, dan memilih <strong>3 dosen pembimbing</strong>.
            </p>

            <?php if (!empty($flash['message'])): ?>
                <div class="alert alert-<?= $e($flash['type'] ?? 'danger') ?> small">
                    <?= $e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <div class="p-3 rounded-3 mb-3" style="background-color: #eef5fc; border-left: 4px solid #004684;">
                <div class="small text-muted">Diundang oleh:</div>
                <div class="fw-bold text-dark">
                    <?= $e($invitation['ketua_nama'] ?? '-') ?> (<?= $e($invitation['ketua_nim'] ?? '-') ?>)
                </div>
                <div class="small text-muted mt-1">
                    Kelompok: <strong><?= $e($invitation['nama_kelompok'] ?? '-') ?></strong>
                    · Topik: <strong><?= $e($invitation['topik_nama'] ?? '-') ?></strong>
                </div>
            </div>

            <!-- Data Diri Mahasiswa -->
            <div class="border rounded-3 p-3 mb-3 bg-white">
                <div class="fw-bold text-uppercase small mb-2" style="color: #004684;">Data Diri Anda</div>
                <div class="row g-2 small">
                    <div class="col-md-4">
                        <div class="text-muted">Nama</div>
                        <div class="fw-semibold text-dark"><?= $e($invitation['anggota_nama'] ?? '-') ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">NIM</div>
                        <div class="fw-semibold text-dark"><?= $e($invitation['anggota_nim'] ?? '-') ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Program Studi</div>
                        <div class="fw-semibold text-dark">
                            <?= $e($invitation['anggota_prodi'] ?? '-') ?>
                            <?php if (!empty($invitation['anggota_jenjang'])): ?>
                                (<?= $e($invitation['anggota_jenjang']) ?>)
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST" action="<?= $e(BASE_URL . '/' . $slug . '/respon-undangan') ?>" id="formTerimaEmail">
                <input type="hidden" name="anggota_kelompok_id" value="<?= (int) ($invitation['id'] ?? 0) ?>">
                <input type="hidden" name="aksi" value="terima">
                <input type="hidden" name="sig" value="<?= $e($sig) ?>">

                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold small" for="field-judul">
                            Judul Penelitian Anda <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="field-judul" name="judul" class="form-control"
                               maxlength="255" value="<?= $e($invitation['judul_usulan'] ?? '') ?>"
                               placeholder="Masukkan judul penelitian Anda..." required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small" for="field-sub_judul">
                            Sub Judul <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="field-sub_judul" name="sub_judul" class="form-control"
                               maxlength="255" placeholder="Sub judul dari judul besar kelompok..." required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold small" for="field-dosen_<?= $i ?>">
                                Pilihan Pembimbing <?= $i ?> <span class="text-danger">*</span>
                            </label>
                            <select id="field-dosen_<?= $i ?>" name="dosen_<?= $i ?>" class="form-select js-dosen-pick" required>
                                <option value="">Pilih dosen <?= $i ?>...</option>
                                <?php foreach ($dosenList as $d): ?>
                                    <option value="<?= (int) $d['id'] ?>"><?= $e($d['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endfor; ?>
                </div>

                <div class="text-danger small mb-3 d-none" id="dosenErrMsg">
                    Ketiga pilihan dosen pembimbing harus berbeda.
                </div>

                <!-- Ringkasan Materi Terisi Otomatis -->
                <div class="border rounded-3 p-3 mb-3 bg-light">
                    <div class="fw-bold text-uppercase small mb-2" style="color: #004684;">Materi &amp; Referensi (Terisi Otomatis)</div>
                    <div class="mb-2">
                        <div class="small fw-semibold text-muted">Abstrak Ringkas</div>
                        <div class="small text-dark"><?= nl2br($e($invitation['abstrak'] ?? '-')) ?></div>
                    </div>
                    <div class="mb-2">
                        <div class="small fw-semibold text-muted">Studi Kasus</div>
                        <div class="small text-dark"><?= $e($invitation['studi_kasus'] ?: '-') ?></div>
                    </div>
                    <?php if (!empty($refNas) || !empty($refInt)): ?>
                        <div class="row g-2 mt-1 small">
                            <div class="col-md-6">
                                <div class="fw-semibold text-muted mb-1">Referensi Jurnal Nasional</div>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($refNas as $ref): ?>
                                        <li><?= $e($ref['judul'] ?? '-') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <div class="fw-semibold text-muted mb-1">Referensi Jurnal Internasional</div>
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($refInt as $ref): ?>
                                        <li><?= $e($ref['judul'] ?? '-') ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= $e(BASE_URL . '/auth') ?>" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-success fw-semibold px-4">Konfirmasi &amp; Gabung</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    (function () {
        var selects = Array.from(document.querySelectorAll('.js-dosen-pick'));
        function syncDosenPick() {
            var chosen = selects.map(function (s) { return s.value; }).filter(Boolean);
            selects.forEach(function (select) {
                var current = select.value;
                Array.prototype.forEach.call(select.options, function (opt) {
                    if (!opt.value) return;
                    var used = opt.value !== current && chosen.indexOf(opt.value) !== -1;
                    opt.hidden = used;
                    opt.disabled = used;
                });
            });
        }
        selects.forEach(function (s) { s.addEventListener('change', syncDosenPick); });
        syncDosenPick();

        document.getElementById('formTerimaEmail').addEventListener('submit', function (e) {
            var vals = selects.map(function (s) { return s.value; }).filter(Boolean);
            var err = document.getElementById('dosenErrMsg');
            if (vals.length === 3 && new Set(vals).size < 3) {
                e.preventDefault();
                err.classList.remove('d-none');
            } else {
                err.classList.add('d-none');
            }
        });
    })();
</script>
</body>
</html>
