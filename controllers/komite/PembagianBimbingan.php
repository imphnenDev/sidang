<?php

// Deployment tracking: tambah/edit pembagian bimbingan hanya memengaruhi mahasiswa yang dipilih.
class PembagianBimbingan
{
    private $slug = 'komite/pembagian-bimbingan';
    private $viewPath = 'views/komite/pembagianBimbingan/index.php';
    private $model;
    private $load;
    private $perPage = 10;

    public function __construct()
    {
        $this->load = new Loader();
        $this->model = $this->load->model('ManajemenBimbingan');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // if (!isset($_SESSION['user_id'])) {
        //     header('Location: ' . BASE_URL . '/auth');
        //     exit;
        // }
        // if (($_SESSION['user_tipe'] ?? '') !== 'komite') {
        //     http_response_code(403);
        //     echo '403 - Anda tidak memiliki akses ke halaman ini';
        //     exit;
        // }
    }

    public function index()
    {
        $search = trim($_GET['q'] ?? '');
        $total = $this->model->countAllPembagianBimbingan($search);
        $totalPages = max(1, (int) ceil($total / $this->perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $rows = $this->model->getAllPembagianBimbingan(
            $search,
            $this->perPage,
            ($page - 1) * $this->perPage
        );

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath, [
            'rows' => $rows,
            'summary' => $this->model->getSummaryCounts(),
            'dosenList' => $this->model->getDaftarDosenPembimbing(),
            'pilihanMahasiswa' => $this->model->getPilihanPembagianBimbingan(),
            'search' => $search,
            'total' => $total,
            'perPage' => $this->perPage,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'flash' => $flash,
        ]);
    }

    public function store()
    {
        $dosenId = (int) ($_POST['dosen_id'] ?? 0);
        $mahasiswaIds = $this->getPostedMahasiswaIds();

        if ($dosenId < 1 || $mahasiswaIds === null || !$mahasiswaIds) {
            $this->flash('danger', 'Pilih dosen dan minimal satu mahasiswa yang memenuhi syarat.');
            $this->back();
        }

        try {
            $ok = $this->model->createPembagianBimbingan($dosenId, $mahasiswaIds);
            if ($ok) {
                $msg = 'Pembagian bimbingan berhasil ditetapkan dan langsung aktif.';
                try {
                    require_once __DIR__ . '/../../core/NotificationMailer.php';
                    $mailRes = NotificationMailer::sendPembagianBimbingan($dosenId, $mahasiswaIds, false);
                    if ($mailRes['sent'] > 0) {
                        $msg .= " Notifikasi email dikirim ke {$mailRes['sent']} penerima.";
                    }
                } catch (\Throwable $mailError) {
                    error_log($mailError);
                }
                $this->flash('success', $msg);
            } else {
                $this->flash('warning', 'Pastikan pengajuan sudah diterima, mahasiswa belum memiliki pembimbing, dan dosen yang dipilih memiliki role Pembimbing aktif.');
            }
        } catch (\OverflowException $e) {
            $this->flash('warning', $e->getMessage());
        } catch (\Throwable $e) {
            error_log($e);
            $this->flash('danger', 'Terjadi kesalahan. Silakan coba lagi.');
        }

        $this->back();
    }

    public function update($id)
    {
        $mahasiswaIds = $this->getPostedMahasiswaIds();
        if (!ctype_digit((string) $id) || (int) $id < 1 || $mahasiswaIds === null) {
            $this->flash('danger', 'Data pembagian bimbingan tidak valid.');
            $this->back();
        }

        try {
            $ok = $this->model->updatePembagianBimbingan((int) $id, $mahasiswaIds);
            if ($ok) {
                $addedIds = $this->model->getLastAddedMahasiswaIds();
                $msg = !empty($addedIds)
                    ? 'Pembagian bimbingan berhasil diperbarui. Penugasan mahasiswa langsung aktif.'
                    : 'Pembagian bimbingan berhasil diperbarui.';
                if (!empty($addedIds)) {
                    try {
                        require_once __DIR__ . '/../../core/NotificationMailer.php';
                        $mailRes = NotificationMailer::sendPembagianBimbingan((int) $id, $addedIds, true);
                        if ($mailRes['sent'] > 0) {
                            $msg .= " Notifikasi email dikirim ke {$mailRes['sent']} penerima.";
                        }
                    } catch (\Throwable $mailError) {
                        error_log($mailError);
                    }
                }
                $this->flash('success', $msg);
            } else {
                $this->flash('warning', 'Pastikan pengajuan sudah diterima, penugasan mahasiswa tidak ganda, dan dosen yang dipilih memiliki role Pembimbing aktif.');
            }
        } catch (\OverflowException $e) {
            $this->flash('warning', $e->getMessage());
        } catch (\Throwable $e) {
            error_log($e);
            $this->flash('danger', 'Terjadi kesalahan. Silakan coba lagi.');
        }

        $this->back();
    }

    private function getPostedMahasiswaIds()
    {
        $posted = $_POST['mahasiswa_ids'] ?? [];
        if (!is_array($posted)) {
            return null;
        }

        $ids = [];
        foreach ($posted as $id) {
            if (!ctype_digit((string) $id) || (int) $id < 1) {
                return null;
            }
            $ids[] = (int) $id;
        }

        return array_values(array_unique($ids));
    }

    private function flash($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function back()
    {
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }
}
