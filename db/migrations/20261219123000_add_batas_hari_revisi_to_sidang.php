<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddBatasHariRevisiToSidang extends AbstractMigration
{
    public function change(): void
    {
        $sidang = $this->table('sidang');
        if (!$sidang->hasColumn('batas_hari_revisi')) {
            $sidang->addColumn('batas_hari_revisi', 'smallinteger', [
                'signed' => false,
                'null' => false,
                'default' => 10,
                'after' => 'status',
            ]);
            $sidang->update();
        }
    }
}
