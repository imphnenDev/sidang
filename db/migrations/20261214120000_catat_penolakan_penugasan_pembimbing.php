<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CatatPenolakanPenugasanPembimbing extends AbstractMigration
{
    public function change(): void
    {
        $this->table('bimbingan_mahasiswa')
            ->addColumn('ditolak_pada', 'datetime', ['null' => true, 'default' => null])
            ->update();
    }
}
