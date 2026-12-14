<?php

class LogAktivitas
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('LogAktivitas');
    }

    public function index()
    {
        $accountId = (int) ($_SESSION['user_id'] ?? 0);
        if (!AccessControl::isSuperadmin($accountId)) {
            renderForbidden('Halaman Log Aktivitas hanya dapat diakses oleh Super Admin.');
        }

        $filters = [
            'search'    => trim((string) ($_GET['search'] ?? '')),
            'aktivitas' => trim((string) ($_GET['aktivitas'] ?? '')),
            'role'      => trim((string) ($_GET['role'] ?? '')),
            'dari'      => trim((string) ($_GET['dari'] ?? '')),
            'sampai'    => trim((string) ($_GET['sampai'] ?? '')),
        ];
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;

        $tableReady = $this->model->tableExists();
        $summary    = $this->model->getSummary();
        $result     = $this->model->getLogs($filters, $page, $perPage);
        $options    = $this->model->getFilterOptions();

        $this->load->view('views/komite/logAktivitas/index.php', [
            'slug'          => 'komite/log-aktivitas',
            'menuKey'       => 'komite',
            'tableReady'    => $tableReady,
            'summary'       => $summary,
            'rows'          => $result['rows'],
            'total'         => $result['total'],
            'currentPage'   => $result['page'],
            'totalPages'    => $result['totalPages'],
            'perPage'       => $result['perPage'],
            'filters'       => $filters,
            'filterOptions' => $options,
        ]);
    }
}
