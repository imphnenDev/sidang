<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class EnforceSingleLogbookPerBimbingan extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TEMPORARY TABLE `tmp_duplicate_logbook_ids` (
  `id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MEMORY
SQL);
        $this->execute(<<<'SQL'
INSERT INTO `tmp_duplicate_logbook_ids` (`id`)
SELECT l.id
  FROM `logbook_mahasiswa` l
  JOIN (
      SELECT bimbingan_id, MAX(id) AS keep_id
        FROM `logbook_mahasiswa`
       GROUP BY bimbingan_id
      HAVING COUNT(*) > 1
  ) dup ON dup.bimbingan_id = l.bimbingan_id
 WHERE l.id <> dup.keep_id
SQL);
        $this->execute(<<<'SQL'
DELETE h
  FROM `riwayat_logbook_mahasiswa` h
  JOIN `tmp_duplicate_logbook_ids` dup ON dup.id = h.logbook_id
SQL);
        $this->execute(<<<'SQL'
DELETE l
  FROM `logbook_mahasiswa` l
  JOIN `tmp_duplicate_logbook_ids` dup ON dup.id = l.id
SQL);
        $this->execute('DROP TEMPORARY TABLE `tmp_duplicate_logbook_ids`');

        $this->table('logbook_mahasiswa')
            ->addIndex(['bimbingan_id'], [
                'name' => 'uq_logbook_bimbingan',
                'unique' => true,
            ])
            ->update();
    }

    public function down(): void
    {
        $this->table('logbook_mahasiswa')
            ->removeIndexByName('uq_logbook_bimbingan')
            ->update();
    }
}
