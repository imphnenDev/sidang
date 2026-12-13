<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AllowSharedSidangLocationWithoutOverlap extends AbstractMigration
{
    public function up(): void
    {
        $this->replaceScheduleProcedure();
    }

    public function down(): void
    {
        $this->replaceScheduleProcedure();
    }

    private function replaceScheduleProcedure(): void
    {
        $this->execute('DROP PROCEDURE IF EXISTS `sp_validasi_jadwal_sidang`');
        $this->execute(<<<'SQL'
CREATE PROCEDURE `sp_validasi_jadwal_sidang` (
    IN `p_id` BIGINT UNSIGNED,
    IN `p_tanggal` DATE,
    IN `p_mulai` TIME,
    IN `p_selesai` TIME,
    IN `p_lokasi` VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
    IN `p_status` VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
)
BEGIN
    IF p_status <> 'dibatalkan' THEN
        IF EXISTS (
            SELECT 1
              FROM sidang s
             WHERE s.id <> p_id
               AND s.tanggal = p_tanggal
               AND s.lokasi = p_lokasi
               AND s.status <> 'dibatalkan'
               AND p_mulai < s.jam_selesai
               AND s.jam_mulai < p_selesai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Lokasi sudah dipakai sidang lain pada jam tersebut';
        END IF;

        IF EXISTS (
            SELECT 1
              FROM penguji_sidang p1
              JOIN penguji_sidang p2
                ON p2.dosen_id = p1.dosen_id
               AND p2.sidang_id <> p1.sidang_id
              JOIN sidang s2 ON s2.id = p2.sidang_id
             WHERE p1.sidang_id = p_id
               AND s2.status <> 'dibatalkan'
               AND s2.tanggal = p_tanggal
               AND p_mulai < s2.jam_selesai
               AND s2.jam_mulai < p_selesai
        ) THEN
            SIGNAL SQLSTATE '45000'
              SET MESSAGE_TEXT = 'Salah satu dosen penguji bentrok dengan sidang lain';
        END IF;
    END IF;
END
SQL);
    }
}
