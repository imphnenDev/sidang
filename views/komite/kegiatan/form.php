<?php
// ====================================================================
// PENGATURAN FORM -- ubah sesuai halamanmu
// ====================================================================
$label = 'Kegiatan';   // nama entitas untuk judul modal

// ====================================================================
// DATA DARI INDEX
// ====================================================================
$modalId = $modalFormId ?? ($modalId ?? 'modalForm');
$slug    = $slug ?? '';
?>

<!-- Modal Bootstrap: satu modal untuk Tambah, Edit, dan Detail -->
<div class="modal fade" id="<?= $modalId ?>" tabindex="-1" aria-labelledby="<?= $modalId ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-scroll-body">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- HEADER MODAL -->
            <div class="modal-header px-4 py-3 border-bottom align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <!-- Aksen garis biru vertikal di sebelah kiri judul -->
                    <div style="width: 8px; height: 32px; background-color: var(--primary); border-radius: 4px;"></div>
                    <div>
                        <h5 class="fw-bold mb-0 js-form-title" id="<?= $modalId ?>Label" style="color: var(--primary);"
                            data-title-add="Formulir Tambah <?= htmlspecialchars($label) ?>"
                            data-title-edit="Formulir Edit <?= htmlspecialchars($label) ?>"
                            data-title-detail="Detail <?= htmlspecialchars($label) ?>">
                            Formulir Tambah <?= htmlspecialchars($label) ?>
                        </h5>
                        <small style="font-size: 0.7rem; color: var(--color-text-desc);">Sistem SIDANG TIK PNJ &bull; Manajemen Agenda &amp; <?= htmlspecialchars($label) ?></small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- FORM & BODY MODAL -->
            <form class="js-form d-flex flex-column overflow-hidden"
                  action="<?= BASE_URL ?>/<?= $slug ?>/store" method="POST">

                <div class="modal-body px-4 py-2 bg-light scroll-thin">

                    <!-- fieldset disabled (diatur script) = semua input terkunci di mode Detail -->
                    <fieldset class="js-fieldset">

                        <!-- ============ INPUT: tambah / ubah / hapus di antara penanda ini ============ -->
                        <!-- name pada input harus sama dengan kunci di $formFields (index.php) dan kolom di model -->

                        <!-- ---------- Data Kegiatan ---------- -->
                        <div class="card border bg-white shadow-sm rounded-3 p-4">                        
                            <div class="mb-3">
                                <label class="form-label fw-semibold small" for="field-nama_kegiatan">
                                    Nama Kegiatan <span class="text-danger js-edit-only">*</span>
                                </label>
                                <input type="text" id="field-nama_kegiatan" name="nama_kegiatan" class="form-control bg-detail form-control-custom"
                                       maxlength="120" placeholder="Masukkan nama kegiatan akademik..." required>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small" for="field-periode_akademik_id">
                                        Periode Akademik <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <select id="field-periode_akademik_id" name="periode_akademik_id" class="form-select bg-detail form-control-custom" required>
                                        <option value="">-- Pilih Periode --</option>
                                        <?php foreach ($periodeList ?? [] as $p): ?>
                                            <option value="<?= (int) $p['id'] ?>"><?= htmlspecialchars((string) $p['label']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold small" for="field-jenis_kegiatan">
                                        Jenis Kegiatan / Integrasi Modul <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <select id="field-jenis_kegiatan" name="jenis_kegiatan" class="form-select bg-detail form-control-custom" required>
                                        <option value="">-- Pilih Jenis Kegiatan --</option>
                                        <?php foreach ($jenisOptions ?? [] as $key => $optLabel): ?>
                                            <option value="<?= htmlspecialchars((string) $key) ?>"><?= htmlspecialchars((string) $optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small" for="field-status_aktif">
                                        Status Aktivasi <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <select id="field-status_aktif" name="status_aktif" class="form-select bg-detail form-control-custom" required>
                                        <option value="aktif">Aktif</option>
                                        <option value="nonaktif">Nonaktif</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-mulai">
                                        Tanggal Mulai <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="date" id="field-mulai" name="mulai" class="form-control bg-detail form-control-custom" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small" for="field-selesai">
                                        Tanggal Selesai <span class="text-danger js-edit-only">*</span>
                                    </label>
                                    <input type="date" id="field-selesai" name="selesai" class="form-control bg-detail form-control-custom" required>
                                </div>
                            </div>

                            <div>
                                <label class="form-label fw-semibold small" for="field-deskripsi">
                                    Deskripsi Kegiatan
                                </label>
                                <textarea id="field-deskripsi" name="deskripsi" class="form-control bg-detail form-control-custom" rows="4"
                                          placeholder="Tuliskan deskripsi ringkas atau instruksi terkait pelaksanaan kegiatan ini..."></textarea>
                            </div>

                        </div>

                        <!-- ============ AKHIR INPUT ============ -->

                    </fieldset>
                </div>

                <!-- FOOTER MODAL -->
                <div class="modal-footer px-4 py-2 bg-white border-top d-flex justify-content-between align-items-center">
                    <div class="text-muted small js-edit-only">
                        <i class="bi bi-info-circle me-1"></i> ( <span class="text-danger">*</span> ) Bidang bertanda bintang wajib diisi
                    </div>

                    <div class="d-flex gap-2 ms-auto">
                        <button type="submit" class="btn text-white px-4 js-edit-only" style="background-color: var(--primary);"
                                data-text-add="Simpan Data <?= htmlspecialchars($label) ?>" data-text-edit="Simpan Perubahan">
                            <i class="bi bi-check-lg me-1"></i> <span class="js-submit-text">Simpan Data <?= htmlspecialchars($label) ?></span>
                        </button>
                        <button type="button" class="btn px-4 js-detail-only d-none" data-bs-dismiss="modal" style="background-color: var(--danger); color: white;">
                            Tutup
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>

<!-- Script khusus form Kegiatan: tanggal selesai tidak boleh sebelum tanggal mulai -->
<script>
    (function () {
        var modalEl = document.getElementById('<?= $modalId ?>');
        if (!modalEl) return;

        var mulai   = document.getElementById('field-mulai');
        var selesai = document.getElementById('field-selesai');

        function syncMin() {
            if (!mulai || !selesai) return;
            selesai.min = mulai.value || '';
            if (mulai.value && selesai.value && selesai.value < mulai.value) {
                selesai.value = mulai.value;
            }
        }

        if (mulai) mulai.addEventListener('change', syncMin);

        // dipanggil index.php setelah input terisi (mode add / edit / detail)
        modalEl.addEventListener('form:filled', syncMin);
    })();
</script>
