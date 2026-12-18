<?php

require_once __DIR__ . '/../config/database.php';

class LogAktivitasModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function tableExists()
    {
        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'log_aktivitas'");
            return $stmt !== false && $stmt->fetchColumn() !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function hasDetailErrorColumn()
    {
        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM log_aktivitas LIKE 'detail_error'");
            return $stmt !== false && $stmt->fetchColumn() !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function getSummary()
    {
        if (!$this->tableExists()) {
            return [
                'total'          => 0,
                'hari_ini'       => 0,
                'login_sukses'   => 0,
                'perubahan_data' => 0,
                'total_error'    => 0,
            ];
        }

        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) AS hari_ini,
                    SUM(CASE WHEN aktivitas = 'login' THEN 1 ELSE 0 END) AS login_sukses,
                    SUM(CASE WHEN aktivitas IN ('create', 'update', 'delete') THEN 1 ELSE 0 END) AS perubahan_data,
                    SUM(CASE WHEN aktivitas IN ('error', 'login_gagal') THEN 1 ELSE 0 END) AS total_error
               FROM log_aktivitas"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'total'          => (int) ($row['total'] ?? 0),
            'hari_ini'       => (int) ($row['hari_ini'] ?? 0),
            'login_sukses'   => (int) ($row['login_sukses'] ?? 0),
            'perubahan_data' => (int) ($row['perubahan_data'] ?? 0),
            'total_error'    => (int) ($row['total_error'] ?? 0),
        ];
    }

    public function getLogs(array $filters = [], $page = 1, $perPage = 10)
    {
        $page    = max(1, (int) $page);
        $perPage = max(5, min(100, (int) $perPage));

        if (!$this->tableExists()) {
            return [
                'rows'       => [],
                'total'      => 0,
                'page'       => 1,
                'perPage'    => $perPage,
                'totalPages' => 1,
            ];
        }

        $where  = [];
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $searchFields = "l.username LIKE :search OR l.modul LIKE :search OR l.deskripsi LIKE :search OR l.url LIKE :search OR l.ip_address LIKE :search";
            if ($this->hasDetailErrorColumn()) {
                $searchFields .= " OR l.detail_error LIKE :search";
            }
            $where[] = "({$searchFields})";
            $params[':search'] = '%' . $search . '%';
        }

        $aktivitas = trim((string) ($filters['aktivitas'] ?? ''));
        if ($aktivitas !== '') {
            $where[] = "l.aktivitas = :aktivitas";
            $params[':aktivitas'] = $aktivitas;
        }

        $role = trim((string) ($filters['role'] ?? ''));
        if ($role !== '') {
            $where[] = "l.role = :role";
            $params[':role'] = $role;
        }

        $dari = trim((string) ($filters['dari'] ?? ''));
        if ($dari !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
            $where[] = "DATE(l.created_at) >= :dari";
            $params[':dari'] = $dari;
        }

        $sampai = trim((string) ($filters['sampai'] ?? ''));
        if ($sampai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
            $where[] = "DATE(l.created_at) <= :sampai";
            $params[':sampai'] = $sampai;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM log_aktivitas l {$whereSql}");
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT l.*, a.email AS akun_email
                  FROM log_aktivitas l
                  LEFT JOIN akun a ON a.id = l.akun_id
                  {$whereSql}
                 ORDER BY l.id DESC
                 LIMIT {$perPage} OFFSET {$offset}";

        $stmtRows = $this->db->prepare($sql);
        $stmtRows->execute($params);

        return [
            'rows'       => $stmtRows->fetchAll(PDO::FETCH_ASSOC),
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public function getFilterOptions()
    {
        if (!$this->tableExists()) {
            return ['aktivitas' => [], 'roles' => []];
        }

        $aktivitas = $this->db->query(
            "SELECT DISTINCT aktivitas FROM log_aktivitas WHERE aktivitas <> '' ORDER BY aktivitas ASC"
        )->fetchAll(PDO::FETCH_COLUMN);

        $roles = $this->db->query(
            "SELECT DISTINCT role FROM log_aktivitas WHERE role IS NOT NULL AND role <> '' ORDER BY role ASC"
        )->fetchAll(PDO::FETCH_COLUMN);

        return [
            'aktivitas' => $aktivitas ?: [],
            'roles'     => $roles ?: [],
        ];
    }
}
