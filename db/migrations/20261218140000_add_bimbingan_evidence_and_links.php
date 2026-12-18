<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddBimbinganEvidenceAndLinks extends AbstractMigration
{
    public function change(): void
    {
        $logbook = $this->table('logbook_mahasiswa');
        if (!$logbook->hasColumn('bukti_foto')) {
            $logbook->addColumn('bukti_foto', 'blob', ['null' => true, 'after' => 'catatan_dosen']);
        }
        if (!$logbook->hasColumn('bukti_foto_mime')) {
            $logbook->addColumn('bukti_foto_mime', 'string', ['limit' => 80, 'null' => true, 'after' => 'bukti_foto']);
        }
        if (!$logbook->hasColumn('bukti_foto_nama')) {
            $logbook->addColumn('bukti_foto_nama', 'string', ['limit' => 255, 'null' => true, 'after' => 'bukti_foto_mime']);
        }
        if (!$logbook->hasColumn('link_laporan')) {
            $logbook->addColumn('link_laporan', 'string', ['limit' => 500, 'null' => true, 'after' => 'bukti_foto_nama']);
        }
        $logbook->update();

        $jadwal = $this->table('jadwal_bimbingan');
        if (!$jadwal->hasColumn('mode_bimbingan')) {
            $jadwal->addColumn('mode_bimbingan', 'string', [
                'limit' => 10,
                'null' => false,
                'default' => 'offline',
                'after' => 'tempat',
            ]);
            $jadwal->update();
        }

        $pendaftaran = $this->table('pendaftaran_sidang');
        if (!$pendaftaran->hasColumn('link_file')) {
            $pendaftaran->addColumn('link_file', 'string', [
                'limit' => 500,
                'null' => true,
                'after' => 'status',
            ]);
            $pendaftaran->update();
        }
    }
}
