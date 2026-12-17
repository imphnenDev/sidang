<?php

class PengaturanSistem
{
    private $load;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load = new Loader();
    }

    public function index()
    {
        $this->requireSuperadmin();

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view('views/komite/pengaturanSistem/index.php', [
            'slug'               => 'komite/pengaturan-sistem',
            'menuKey'            => 'komite',
            'enforcementEnabled' => KegiatanGuard::isEnforcementEnabled(),
            'jenisStatusList'    => KegiatanGuard::getAllJenisStatus(),
            'flash'              => $flash,
        ]);
    }

    public function update($id = null)
    {
        $this->requireSuperadmin();

        $enabled = ($_POST['validasi_jadwal_kegiatan'] ?? '0') === '1';
        KegiatanGuard::setEnforcementEnabled($enabled);

        $_SESSION['flash'] = [
            'type'    => 'success',
            'message' => $enabled
                ? 'Validasi jadwal kegiatan berhasil DIAKTIFKAN. Semua modul kini mengikuti jadwal kegiatan dari Komite.'
                : 'Validasi jadwal kegiatan berhasil DINONAKTIFKAN (Mode Testing). Semua modul dapat diakses tanpa batas jadwal kegiatan.',
        ];

        header('Location: ' . BASE_URL . '/komite/pengaturan-sistem');
        exit;
    }

    private function requireSuperadmin()
    {
        $accountId = (int) ($_SESSION['user_id'] ?? 0);
        if (!AccessControl::isSuperadmin($accountId)) {
            renderForbidden('Halaman Pengaturan Sistem hanya dapat diakses oleh Super Admin.');
        }
    }
}
