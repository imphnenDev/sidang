<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddBeritaAcaraApproval extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('approval_berita_acara', [
            'id' => false,
            'primary_key' => ['id'],
            'encoding' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
        ]);
        $table
            ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
            ->addColumn('sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('peserta_sidang_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('dosen_id', 'biginteger', ['signed' => false, 'null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'disetujui'])
            ->addColumn('catatan', 'text', ['null' => true])
            ->addColumn('waktu_approval', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(
                ['sidang_id', 'peserta_sidang_id', 'dosen_id'],
                ['name' => 'uq_approval_berita_acara', 'unique' => true]
            )
            ->addForeignKey('sidang_id', 'sidang', 'id', [
                'constraint' => 'fk_approval_ba_sidang',
                'delete' => 'CASCADE',
            ])
            ->addForeignKey('peserta_sidang_id', 'peserta_sidang', 'id', [
                'constraint' => 'fk_approval_ba_peserta',
                'delete' => 'CASCADE',
            ])
            ->addForeignKey('dosen_id', 'dosen', 'id', [
                'constraint' => 'fk_approval_ba_dosen',
                'delete' => 'RESTRICT',
            ])
            ->create();
    }
}
