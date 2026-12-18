<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class UpdateBimbinganPhotoAndReportLink extends AbstractMigration
{
    public function up(): void
    {
        $logbook = $this->table('logbook_mahasiswa');
        if ($logbook->hasColumn('bukti_foto')) {
            // Konversi baris binary lama (jika ada) sebelum mengubah kolom ke MEDIUMTEXT untuk base64 (maks 2 MB foto ≈ 2.7 MB teks)
            $this->execute("ALTER TABLE logbook_mahasiswa MODIFY COLUMN bukti_foto MEDIUMTEXT NULL");
        }

        $bm = $this->table('bimbingan_mahasiswa');
        if (!$bm->hasColumn('link_laporan_proposal')) {
            $bm->addColumn('link_laporan_proposal', 'string', [
                'limit' => 500,
                'null' => true,
                'after' => 'status',
            ]);
        }
        if (!$bm->hasColumn('link_laporan_skripsi')) {
            $bm->addColumn('link_laporan_skripsi', 'string', [
                'limit' => 500,
                'null' => true,
                'after' => 'link_laporan_proposal',
            ]);
        }
        $bm->update();
    }

    public function down(): void
    {
        $bm = $this->table('bimbingan_mahasiswa');
        if ($bm->hasColumn('link_laporan_skripsi')) {
            $bm->removeColumn('link_laporan_skripsi');
        }
        if ($bm->hasColumn('link_laporan_proposal')) {
            $bm->removeColumn('link_laporan_proposal');
        }
        $bm->update();

        $logbook = $this->table('logbook_mahasiswa');
        if ($logbook->hasColumn('bukti_foto')) {
            $this->execute("ALTER TABLE logbook_mahasiswa MODIFY COLUMN bukti_foto BLOB NULL");
        }
    }
}
