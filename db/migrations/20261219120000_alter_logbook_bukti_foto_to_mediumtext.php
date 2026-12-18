<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AlterLogbookBuktiFotoToMediumtext extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('logbook_mahasiswa')) {
            $rows = $this->fetchAll('SELECT id, bukti_foto FROM logbook_mahasiswa WHERE bukti_foto IS NOT NULL');
            $this->execute('ALTER TABLE logbook_mahasiswa MODIFY COLUMN bukti_foto MEDIUMTEXT NULL');

            foreach ($rows as $row) {
                $raw = (string) ($row['bukti_foto'] ?? '');
                if ($raw === '') {
                    continue;
                }
                // Jika masih raw binary (bukan base64 valid), konversi ke base64
                if (base64_encode((string) base64_decode($raw, true)) !== $raw) {
                    $encoded = base64_encode($raw);
                    $this->execute(
                        'UPDATE logbook_mahasiswa SET bukti_foto = ? WHERE id = ?',
                        [$encoded, (int) $row['id']]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        if ($this->hasTable('logbook_mahasiswa')) {
            $this->execute('ALTER TABLE logbook_mahasiswa MODIFY COLUMN bukti_foto BLOB NULL');
        }
    }
}
