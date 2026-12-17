<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePengaturanSistem extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('pengaturan_sistem')) {
            $this->table('pengaturan_sistem', [
                'id' => false,
                'primary_key' => ['kunci'],
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ])
                ->addColumn('kunci', 'string', ['limit' => 100, 'null' => false])
                ->addColumn('nilai', 'string', ['limit' => 255, 'null' => false])
                ->addColumn('deskripsi', 'string', ['limit' => 255, 'null' => true])
                ->addColumn('updated_at', 'datetime', [
                    'null' => false,
                    'default' => 'CURRENT_TIMESTAMP',
                    'update' => 'CURRENT_TIMESTAMP',
                ])
                ->create();
        }

        $this->execute(
            "INSERT IGNORE INTO pengaturan_sistem (kunci, nilai, deskripsi) VALUES (?, ?, ?)",
            [
                'validasi_jadwal_kegiatan',
                '1',
                'Aktifkan pembatasan aksi modul berdasarkan jadwal kegiatan akademik (nonaktifkan untuk mode testing)',
            ]
        );
    }

    public function down(): void
    {
        if ($this->hasTable('pengaturan_sistem')) {
            $this->table('pengaturan_sistem')->drop()->save();
        }
    }
}
