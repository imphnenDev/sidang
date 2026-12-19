<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddLogbookDiluarJadwal extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('ALTER TABLE `bimbingan` MODIFY `jadwal_bimbingan_id` BIGINT UNSIGNED NULL');
        $this->execute(
            'ALTER TABLE `bimbingan`
                ADD COLUMN `dosen_id` BIGINT UNSIGNED NULL AFTER `jadwal_bimbingan_id`,
                ADD COLUMN `tanggal_bimbingan` DATE NULL AFTER `dosen_id`,
                ADD CONSTRAINT `fk_bimbingan_dosen_manual`
                    FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE RESTRICT'
        );

        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_bi`');
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_bi` BEFORE INSERT ON `bimbingan` FOR EACH ROW BEGIN
    DECLARE v_kuota INT UNSIGNED;
    DECLARE v_dosen BIGINT UNSIGNED;
    DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    IF NEW.jadwal_bimbingan_id IS NULL THEN
        IF NEW.dosen_id IS NULL OR NEW.tanggal_bimbingan IS NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Logbook di luar jadwal harus memiliki dosen dan tanggal bimbingan';
        END IF;

        IF NEW.tanggal_bimbingan > CURDATE() THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Tanggal logbook bimbingan tidak boleh di masa depan';
        END IF;

        IF NOT EXISTS (
            SELECT 1
              FROM bimbingan_mahasiswa bm
             WHERE bm.mahasiswa_id = NEW.mahasiswa_id
               AND bm.dosen_id = NEW.dosen_id
               AND LOWER(TRIM(bm.status)) = 'aktif'
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Logbook hanya dapat diajukan kepada dosen pembimbing aktif';
        END IF;
    ELSE
        IF NEW.dosen_id IS NOT NULL OR NEW.tanggal_bimbingan IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Sesi terjadwal tidak boleh memiliki data sesi mandiri';
        END IF;

        SELECT kuota_bimbingan, dosen_id, status
          INTO v_kuota, v_dosen, v_status
          FROM jadwal_bimbingan
         WHERE id = NEW.jadwal_bimbingan_id
         FOR UPDATE;

        IF v_status IS NULL OR v_status <> 'tersedia' THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Jadwal bimbingan tidak tersedia';
        END IF;

        IF (SELECT COUNT(*)
              FROM bimbingan
             WHERE jadwal_bimbingan_id = NEW.jadwal_bimbingan_id
               AND status NOT IN ('ditolak', 'dibatalkan')) >= v_kuota THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Kuota jadwal bimbingan sudah penuh';
        END IF;

        IF NOT EXISTS (
            SELECT 1
              FROM bimbingan_mahasiswa bm
             WHERE bm.mahasiswa_id = NEW.mahasiswa_id
               AND bm.dosen_id = v_dosen
               AND LOWER(TRIM(bm.status)) = 'aktif'
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Mahasiswa hanya dapat bimbingan dengan dosen pembimbing aktifnya';
        END IF;
    END IF;
END
SQL);
        $this->replaceEligibilityDateFunction(true);
    }

    public function down(): void
    {
        $manualRows = $this->fetchRow(
            'SELECT COUNT(*) AS n FROM `bimbingan` WHERE `jadwal_bimbingan_id` IS NULL'
        );
        if ((int) ($manualRows['n'] ?? 0) > 0) {
            throw new RuntimeException(
                'Rollback ditolak: masih ada logbook di luar jadwal yang memakai sesi bimbingan mandiri.'
            );
        }

        $this->execute('DROP TRIGGER IF EXISTS `trg_bimbingan_bi`');
        $this->replaceEligibilityDateFunction(false);
        $this->execute(
            'ALTER TABLE `bimbingan`
                DROP FOREIGN KEY `fk_bimbingan_dosen_manual`,
                DROP COLUMN `tanggal_bimbingan`,
                DROP COLUMN `dosen_id`,
                MODIFY `jadwal_bimbingan_id` BIGINT UNSIGNED NOT NULL'
        );
        $this->execute(<<<'SQL'
CREATE TRIGGER `trg_bimbingan_bi` BEFORE INSERT ON `bimbingan` FOR EACH ROW BEGIN
    DECLARE v_kuota INT UNSIGNED;
    DECLARE v_dosen BIGINT UNSIGNED;
    DECLARE v_status VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    SELECT kuota_bimbingan, dosen_id, status
      INTO v_kuota, v_dosen, v_status
      FROM jadwal_bimbingan
     WHERE id = NEW.jadwal_bimbingan_id
     FOR UPDATE;

    IF v_status IS NULL OR v_status <> 'tersedia' THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Jadwal bimbingan tidak tersedia';
    END IF;

    IF (SELECT COUNT(*)
          FROM bimbingan
         WHERE jadwal_bimbingan_id = NEW.jadwal_bimbingan_id
           AND status NOT IN ('ditolak', 'dibatalkan')) >= v_kuota THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Kuota jadwal bimbingan sudah penuh';
    END IF;

    IF NOT EXISTS (
        SELECT 1
          FROM bimbingan_mahasiswa bm
         WHERE bm.mahasiswa_id = NEW.mahasiswa_id
           AND bm.dosen_id = v_dosen
           AND LOWER(TRIM(bm.status)) = 'aktif'
    ) THEN
        SIGNAL SQLSTATE '45000'
          SET MESSAGE_TEXT = 'Mahasiswa hanya dapat bimbingan dengan dosen pembimbing aktifnya';
    END IF;
END
SQL);
    }

    private function replaceEligibilityDateFunction(bool $includeManualSessions): void
    {
        $scheduleJoin = $includeManualSessions
            ? 'LEFT JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id'
            : 'JOIN jadwal_bimbingan j ON j.id = b.jadwal_bimbingan_id';
        $sessionDate = $includeManualSessions
            ? 'COALESCE(b.tanggal_bimbingan, j.tanggal)'
            : 'j.tanggal';

        $this->execute('DROP FUNCTION IF EXISTS `fn_tanggal_syarat_terpenuhi`');
        $this->execute(<<<SQL
CREATE FUNCTION `fn_tanggal_syarat_terpenuhi` (
    `p_mahasiswa_id` BIGINT UNSIGNED,
    `p_tahap` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
) RETURNS DATE READS SQL DATA BEGIN
    DECLARE v_min INT UNSIGNED;
    DECLARE v_offset INT UNSIGNED;
    DECLARE v_tgl_bimbingan DATE;
    DECLARE v_tgl_setuju DATE;

    SELECT minimal_bimbingan INTO v_min
      FROM aturan_tahap
     WHERE tahap = p_tahap;
    IF v_min IS NULL THEN
        RETURN NULL;
    END IF;

    SELECT DATE(waktu_keputusan) INTO v_tgl_setuju
      FROM persetujuan_pembimbing
     WHERE mahasiswa_id = p_mahasiswa_id
       AND tahap = p_tahap
       AND status = 'disetujui';
    IF v_tgl_setuju IS NULL THEN
        RETURN NULL;
    END IF;

    SET v_offset = v_min - 1;
    SELECT {$sessionDate} INTO v_tgl_bimbingan
      FROM bimbingan b
      {$scheduleJoin}
     WHERE b.mahasiswa_id = p_mahasiswa_id
       AND b.tahap = p_tahap
       AND b.status = 'selesai'
     ORDER BY {$sessionDate}, b.id
     LIMIT 1 OFFSET v_offset;
    IF v_tgl_bimbingan IS NULL THEN
        RETURN NULL;
    END IF;

    RETURN GREATEST(v_tgl_bimbingan, v_tgl_setuju);
END
SQL);
    }
}
