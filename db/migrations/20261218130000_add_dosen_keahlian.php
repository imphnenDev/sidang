<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDosenKeahlian extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('dosen');
        if (!$table->hasColumn('keahlian')) {
            $table->addColumn('keahlian', 'string', [
                'limit' => 500,
                'null' => false,
                'default' => '',
                'after' => 'nama',
            ]);
            $table->update();
        }
    }
}
