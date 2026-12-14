<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class SeedSuperadminAndLogAktivitas extends AbstractMigration
{
    public function up(): void
    {
        // 1. Pastikan role 'superadmin' tersedia & aktif
        $superadminRole = $this->fetchRow("SELECT id FROM role WHERE nama = 'superadmin' LIMIT 1");
        if ($superadminRole === false) {
            $nextRoleId = (int) $this->fetchRow('SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM role')['next_id'];
            $this->execute(
                'INSERT INTO role (id, nama, deskripsi, status, authority_level) VALUES (?, ?, ?, ?, ?)',
                [$nextRoleId, 'superadmin', 'Otoritas tertinggi untuk pengelolaan sistem', 'aktif', 100]
            );
            $roleId = $nextRoleId;
        } else {
            $roleId = (int) $superadminRole['id'];
            $this->execute("UPDATE role SET status = 'aktif', authority_level = 100 WHERE id = ?", [$roleId]);
        }

        // 2. Buat akun superadmin jika belum ada
        $username = 'superadmin';
        $email    = 'superadmin@sidang.pnj.ac.id';
        $existingAkun = $this->fetchRow(
            "SELECT id FROM akun WHERE username = 'superadmin' OR email = 'superadmin@sidang.pnj.ac.id' LIMIT 1"
        );

        if ($existingAkun === false) {
            $passwordHash = password_hash('SuperAdmin#2026', PASSWORD_BCRYPT);
            $this->execute(
                'INSERT INTO akun (username, email, password, tipe_profil, status, password_must_change)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$username, $email, $passwordHash, 'superadmin', 'aktif', 0]
            );
            $akunId = (int) $this->fetchRow("SELECT id FROM akun WHERE username = 'superadmin' LIMIT 1")['id'];
        } else {
            $akunId = (int) $existingAkun['id'];
            $this->execute(
                "UPDATE akun SET tipe_profil = 'superadmin', status = 'aktif' WHERE id = ?",
                [$akunId]
            );
        }

        // Hubungkan akun superadmin dengan role superadmin di akun_role
        $existingAkunRole = $this->fetchRow(
            'SELECT id FROM akun_role WHERE akun_id = ' . (int) $akunId . ' AND role_id = ' . (int) $roleId . ' LIMIT 1'
        );
        if ($existingAkunRole === false) {
            $this->execute(
                'INSERT INTO akun_role (akun_id, role_id) VALUES (?, ?)',
                [$akunId, $roleId]
            );
        }

        // 3. Buat tabel log_aktivitas jika belum ada
        if (!$this->hasTable('log_aktivitas')) {
            $this->table('log_aktivitas', [
                'id' => false,
                'primary_key' => ['id'],
                'encoding' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ])
                ->addColumn('id', 'biginteger', ['signed' => false, 'identity' => true])
                ->addColumn('akun_id', 'biginteger', ['signed' => false, 'null' => true])
                ->addColumn('username', 'string', ['limit' => 100, 'null' => true])
                ->addColumn('role', 'string', ['limit' => 50, 'null' => true])
                ->addColumn('aktivitas', 'string', ['limit' => 50, 'null' => false])
                ->addColumn('modul', 'string', ['limit' => 100, 'null' => false])
                ->addColumn('deskripsi', 'text', ['null' => true])
                ->addColumn('method', 'string', ['limit' => 10, 'null' => false, 'default' => 'GET'])
                ->addColumn('url', 'string', ['limit' => 255, 'null' => false, 'default' => ''])
                ->addColumn('ip_address', 'string', ['limit' => 45, 'null' => true])
                ->addColumn('user_agent', 'string', ['limit' => 255, 'null' => true])
                ->addColumn('created_at', 'datetime', ['null' => false, 'default' => 'CURRENT_TIMESTAMP'])
                ->addIndex(['created_at'], ['name' => 'idx_log_aktivitas_created'])
                ->addIndex(['akun_id'], ['name' => 'idx_log_aktivitas_akun'])
                ->addIndex(['aktivitas'], ['name' => 'idx_log_aktivitas_aksi'])
                ->addIndex(['modul'], ['name' => 'idx_log_aktivitas_modul'])
                ->addForeignKey('akun_id', 'akun', 'id', ['constraint' => 'fk_log_aktivitas_akun', 'delete' => 'SET_NULL'])
                ->create();
        }

        // 4. Daftarkan izin komite/log-aktivitas dan komite/akun-komite di tabel akses (khusus superadmin)
        $this->execute(
            "INSERT IGNORE INTO akses (module, permission, deskripsi) VALUES (?, ?, ?)",
            ['komite/log-aktivitas', 'view', 'Lihat log aktivitas sistem (Super Admin)']
        );
        foreach (['view', 'create', 'update', 'delete'] as $perm) {
            $this->execute(
                "INSERT IGNORE INTO akses (module, permission, deskripsi) VALUES (?, ?, ?)",
                ['komite/akun-komite', $perm, ucfirst($perm) . ' komite/akun-komite (Super Admin)']
            );
        }
    }

    public function down(): void
    {
        if ($this->hasTable('log_aktivitas')) {
            $this->table('log_aktivitas')->drop()->save();
        }

        $this->execute(
            "DELETE FROM akses WHERE module IN ('komite/log-aktivitas', 'komite/akun-komite')"
        );

        $akun = $this->fetchRow("SELECT id FROM akun WHERE username = 'superadmin' AND email = 'superadmin@sidang.pnj.ac.id' LIMIT 1");
        if ($akun !== false) {
            $this->execute('DELETE FROM akun_role WHERE akun_id = ?', [(int) $akun['id']]);
            $this->execute('DELETE FROM akun WHERE id = ?', [(int) $akun['id']]);
        }
    }
}
