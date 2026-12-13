<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/PasswordPolicy.php';

class AkunKomiteModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getSummary()
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) AS aktif,
                    SUM(CASE WHEN status <> 'aktif' THEN 1 ELSE 0 END) AS nonaktif
               FROM akun
              WHERE tipe_profil = 'komite'"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'total'    => (int) ($row['total'] ?? 0),
            'aktif'    => (int) ($row['aktif'] ?? 0),
            'nonaktif' => (int) ($row['nonaktif'] ?? 0),
        ];
    }

    public function getList($search = '', $status = '', $page = 1, $perPage = 15)
    {
        $page    = max(1, (int) $page);
        $perPage = max(5, min(100, (int) $perPage));

        $where  = ["a.tipe_profil = 'komite'"];
        $params = [];

        $search = trim((string) $search);
        if ($search !== '') {
            $where[] = "(a.username LIKE :search OR a.email LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        $status = trim((string) $status);
        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $where[] = "a.status = :status";
            $params[':status'] = $status;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM akun a {$whereSql}");
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            "SELECT a.id, a.username, a.email, a.status, a.created_at, a.updated_at
               FROM akun a
               {$whereSql}
              ORDER BY a.id DESC
              LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return [
            'rows'       => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, email, status, tipe_profil
               FROM akun
              WHERE id = :id AND tipe_profil = 'komite'
              LIMIT 1"
        );
        $stmt->execute([':id' => (int) $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    public function create($username, $email, $password, $status = 'aktif')
    {
        $username = trim((string) $username);
        $email    = trim((string) $email);
        $status   = $status === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($username === '' || strlen($username) > 50) {
            throw new InvalidArgumentException('Username wajib diisi dan maksimal 50 karakter.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            throw new InvalidArgumentException('Format email tidak valid atau melebihi 150 karakter.');
        }
        $pwErr = PasswordPolicy::validate($password);
        if ($pwErr !== null) {
            throw new InvalidArgumentException($pwErr);
        }

        $this->ensureUnique($username, $email, 0);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO akun (username, email, password, tipe_profil, status, password_must_change)
                 VALUES (:username, :email, :password, 'komite', :status, 0)"
            );
            $stmt->execute([
                ':username' => $username,
                ':email'    => $email,
                ':password' => password_hash($password, PASSWORD_BCRYPT),
                ':status'   => $status,
            ]);
            $akunId = (int) $this->db->lastInsertId();

            $roleId = (int) $this->db->query(
                "SELECT id FROM role WHERE nama = 'komite' LIMIT 1"
            )->fetchColumn();

            if ($roleId > 0) {
                $stmtRole = $this->db->prepare(
                    "INSERT IGNORE INTO akun_role (akun_id, role_id) VALUES (:akun_id, :role_id)"
                );
                $stmtRole->execute([
                    ':akun_id' => $akunId,
                    ':role_id' => $roleId,
                ]);
            }

            $this->db->commit();
            return $akunId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update($id, $username, $email, $status, $password = '')
    {
        $id       = (int) $id;
        $username = trim((string) $username);
        $email    = trim((string) $email);
        $status   = $status === 'nonaktif' ? 'nonaktif' : 'aktif';

        if ($this->findById($id) === null) {
            throw new RuntimeException('Akun komite tidak ditemukan.');
        }
        if ($username === '' || strlen($username) > 50) {
            throw new InvalidArgumentException('Username wajib diisi dan maksimal 50 karakter.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            throw new InvalidArgumentException('Format email tidak valid atau melebihi 150 karakter.');
        }

        $this->ensureUnique($username, $email, $id);

        if ($password !== '') {
            $pwErr = PasswordPolicy::validate($password);
            if ($pwErr !== null) {
                throw new InvalidArgumentException($pwErr);
            }
            $stmt = $this->db->prepare(
                "UPDATE akun
                    SET username = :username, email = :email, status = :status, password = :password
                  WHERE id = :id AND tipe_profil = 'komite'"
            );
            $stmt->execute([
                ':username' => $username,
                ':email'    => $email,
                ':status'   => $status,
                ':password' => password_hash($password, PASSWORD_BCRYPT),
                ':id'       => $id,
            ]);
        } else {
            $stmt = $this->db->prepare(
                "UPDATE akun
                    SET username = :username, email = :email, status = :status
                  WHERE id = :id AND tipe_profil = 'komite'"
            );
            $stmt->execute([
                ':username' => $username,
                ':email'    => $email,
                ':status'   => $status,
                ':id'       => $id,
            ]);
        }
    }

    public function delete($id)
    {
        $id = (int) $id;
        if ($this->findById($id) === null) {
            throw new RuntimeException('Akun komite tidak ditemukan.');
        }

        $stmt = $this->db->prepare("DELETE FROM akun WHERE id = :id AND tipe_profil = 'komite'");
        $stmt->execute([':id' => $id]);
    }

    private function ensureUnique($username, $email, $excludeId)
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, email
               FROM akun
              WHERE (username = :username OR email = :email)
                AND id <> :exclude_id
              LIMIT 1"
        );
        $stmt->execute([
            ':username'   => $username,
            ':email'      => $email,
            ':exclude_id' => (int) $excludeId,
        ]);
        $dup = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($dup !== false) {
            if (strcasecmp($dup['username'], $username) === 0) {
                throw new RuntimeException('Username "' . $username . '" sudah digunakan.');
            }
            throw new RuntimeException('Email "' . $email . '" sudah digunakan.');
        }
    }
}
