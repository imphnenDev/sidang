<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDetailErrorToLogAktivitas extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('log_aktivitas')) {
            $table = $this->table('log_aktivitas');
            if (!$table->hasColumn('detail_error')) {
                $table->addColumn('detail_error', 'text', [
                    'limit' => \Phinx\Db\Adapter\MysqlAdapter::TEXT_LONG,
                    'null' => true,
                    'after' => 'deskripsi',
                ])->update();
            }
        }
    }

    public function down(): void
    {
        if ($this->hasTable('log_aktivitas')) {
            $table = $this->table('log_aktivitas');
            if ($table->hasColumn('detail_error')) {
                $table->removeColumn('detail_error')->update();
            }
        }
    }
}
