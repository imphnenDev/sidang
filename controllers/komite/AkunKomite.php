<?php

class AkunKomite
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('AkunKomite');
    }

    public function index()
    {
        $this->requireSuperadmin();

        $search  = trim((string) ($_GET['search'] ?? ''));
        $status  = trim((string) ($_GET['status'] ?? ''));
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 15;

        $summary = $this->model->getSummary();
        $result  = $this->model->getList($search, $status, $page, $perPage);
        $flash   = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/akunKomite/index.php', [
            'slug'        => 'komite/akun-komite',
            'menuKey'     => 'komite',
            'summary'     => $summary,
            'rows'        => $result['rows'],
            'total'       => $result['total'],
            'currentPage' => $result['page'],
            'totalPages'  => $result['totalPages'],
            'perPage'     => $result['perPage'],
            'search'      => $search,
            'status'      => $status,
            'flash'       => $flash,
        ]);
    }

    public function store()
    {
        $this->requireSuperadmin();

        try {
            $this->model->create(
                $_POST['username'] ?? '',
                $_POST['email'] ?? '',
                $_POST['password'] ?? '',
                $_POST['status'] ?? 'aktif'
            );
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Akun komite berhasil dibuat.'];
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        header('Location: ' . BASE_URL . '/komite/akun-komite');
        exit();
    }

    public function update($id)
    {
        $this->requireSuperadmin();

        try {
            $this->model->update(
                (int) $id,
                $_POST['username'] ?? '',
                $_POST['email'] ?? '',
                $_POST['status'] ?? 'aktif',
                $_POST['password'] ?? ''
            );
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Akun komite berhasil diperbarui.'];
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        header('Location: ' . BASE_URL . '/komite/akun-komite');
        exit();
    }

    public function delete($id)
    {
        $this->requireSuperadmin();

        try {
            $this->model->delete((int) $id);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Akun komite berhasil dihapus.'];
        } catch (\Throwable $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }

        header('Location: ' . BASE_URL . '/komite/akun-komite');
        exit();
    }

    private function requireSuperadmin()
    {
        $accountId = (int) ($_SESSION['user_id'] ?? 0);
        if (!AccessControl::isSuperadmin($accountId)) {
            renderForbidden('Halaman Manajemen Akun Komite hanya dapat diakses oleh Super Admin.');
        }
    }
}
