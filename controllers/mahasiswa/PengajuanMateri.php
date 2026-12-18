<?php

class PengajuanMateri
{
    private $load;
    private $model;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load  = new Loader();
        $this->model = $this->load->model('PengajuanMateri');
    }

    public function index()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        $mahasiswaId = (int) $mhs['id'];
        $existing    = $this->model->getExistingPengajuan($mahasiswaId);
        $pendingInvitations = $this->model->getPendingInvitations($mahasiswaId);

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        // Jika sudah ada pengajuan di DB (dan bukan klik Ajukan Ulang / konfirmasi ulang saat ditolak)
        $isConfirmFromRejected = $existing !== null
            && ($existing['status_pendaftaran'] ?? '') === 'ditolak'
            && (($_GET['step'] ?? '') === 'confirm')
            && is_array($_SESSION['pengajuan_materi_draft'] ?? null);

        $isAjukanUlang = ((($_GET['ulang'] ?? '') === '1') || $isConfirmFromRejected)
            && $existing !== null
            && ($existing['status_pendaftaran'] ?? '') === 'ditolak';

        $dosenList = $this->model->getDosenList();

        if ($existing !== null && !$isAjukanUlang) {
            $accSteps = $this->buildAccSteps($existing);
            $this->load->view('views/mahasiswa/pengajuanMateri/index.php', [
                'slug'               => 'mahasiswa/pengajuan-materi',
                'menuKey'            => 'mahasiswa',
                'step'               => 'status',
                'mahasiswa'          => $mhs,
                'dosenList'          => $dosenList,
                'existing'           => $existing,
                'accSteps'           => $accSteps,
                'pendingInvitations' => $pendingInvitations,
                'flash'              => $flash,
            ]);
            return;
        }

        $topikList = $this->model->getTopikDosenList();
        $mahasiswaList = $this->model->getAvailableMahasiswa($mahasiswaId);

        $draft = $_SESSION['pengajuan_materi_draft'] ?? null;
        $requestedStep = ($_GET['step'] ?? '') === 'confirm' && is_array($draft) ? 'confirm' : 'form';

        // Map nama untuk tampilan konfirmasi
        $dosenMap = [];
        foreach ($dosenList as $d) {
            $dosenMap[(int) $d['id']] = $d['nama'];
        }
        $topikMap = [];
        foreach ($topikList as $t) {
            $topikMap[(int) $t['id']] = $t['nama_topik'];
        }
        $mhsMap = [
            $mahasiswaId => [
                'id'   => $mahasiswaId,
                'nama' => $mhs['nama'],
                'nim'  => $mhs['nim'],
            ],
        ];
        foreach ($mahasiswaList as $row) {
            $mhsMap[(int) $row['id']] = $row;
        }

        $this->load->view('views/mahasiswa/pengajuanMateri/index.php', [
            'slug'               => 'mahasiswa/pengajuan-materi',
            'menuKey'            => 'mahasiswa',
            'step'               => $requestedStep,
            'mahasiswa'          => $mhs,
            'dosenList'          => $dosenList,
            'topikList'          => $topikList,
            'mahasiswaList'      => $mahasiswaList,
            'dosenMap'           => $dosenMap,
            'topikMap'           => $topikMap,
            'mhsMap'             => $mhsMap,
            'draft'              => $draft,
            'pendingInvitations' => $pendingInvitations,
            'flash'              => $flash,
        ]);
    }

    /**
     * Tahap 1 -> Tahap 2: Validasi form dan simpan draft ke session untuk halaman konfirmasi.
     */
    public function preview()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            exit();
        }

        $dosenIds = [
            (int) ($_POST['dosen_1'] ?? 0),
            (int) ($_POST['dosen_2'] ?? 0),
            (int) ($_POST['dosen_3'] ?? 0),
        ];

        $anggotaRaw = $_POST['anggota_ids'] ?? [];
        $anggotaIds = array_values(array_unique(array_filter(array_map('intval', (array) $anggotaRaw))));

        $topikDosenId = filter_var($_POST['topik_dosen_id'] ?? null, FILTER_VALIDATE_INT);
        $topikDosenId = $topikDosenId !== false && $topikDosenId > 0 ? (int) $topikDosenId : 0;
        $topikUsulan = isset($_POST['topik_usulan']) && is_string($_POST['topik_usulan'])
            ? trim($_POST['topik_usulan'])
            : '';
        $selection = $topikDosenId > 0
            ? $this->model->getApprovedTopikDosenSelection($topikDosenId)
            : null;
        $topikId = $selection !== null ? (int) $selection['topik_id'] : 0;
        $judul = isset($_POST['judul']) && is_string($_POST['judul'])
            ? trim($_POST['judul'])
            : '';
        $subJudul   = trim((string) ($_POST['sub_judul'] ?? ''));
        $abstrak    = trim((string) ($_POST['abstrak'] ?? ''));
        $studiKasus = trim((string) ($_POST['studi_kasus'] ?? ''));

        $refNasJudul = (array) ($_POST['ref_nas_judul'] ?? []);
        $refNasUrl   = (array) ($_POST['ref_nas_url'] ?? []);
        $refIntJudul = (array) ($_POST['ref_int_judul'] ?? []);
        $refIntUrl   = (array) ($_POST['ref_int_url'] ?? []);

        $refNasional = [];
        for ($i = 0; $i < count($refNasJudul); $i++) {
            $j = trim((string) ($refNasJudul[$i] ?? ''));
            $u = trim((string) ($refNasUrl[$i] ?? ''));
            if ($j !== '' || $u !== '') {
                $refNasional[] = ['judul' => $j, 'url' => $u];
            }
        }

        $refInternasional = [];
        for ($i = 0; $i < count($refIntJudul); $i++) {
            $j = trim((string) ($refIntJudul[$i] ?? ''));
            $u = trim((string) ($refIntUrl[$i] ?? ''));
            if ($j !== '' || $u !== '') {
                $refInternasional[] = ['judul' => $j, 'url' => $u];
            }
        }

        $draft = [
            'dosen_ids'               => $dosenIds,
            'anggota_ids'             => $anggotaIds,
            'topik_dosen_id'          => $topikDosenId,
            'topik_usulan'            => $topikUsulan,
            'topik_id'                => $topikId,
            'judul'                   => $judul,
            'sub_judul'               => $subJudul,
            'abstrak'                 => $abstrak,
            'studi_kasus'             => $studiKasus,
            'referensi_nasional'      => $refNasional,
            'referensi_internasional' => $refInternasional,
        ];
        $_SESSION['pengajuan_materi_draft'] = $draft;

        // Validasi
        $errors = [];
        if (count(array_filter($dosenIds, static function ($id) {
            return $id > 0;
        })) !== 3) {
            $errors[] = 'Semua 3 pilihan dosen pembimbing wajib dipilih.';
        } elseif (count(array_unique($dosenIds)) < 3) {
            $errors[] = 'Ketiga pilihan dosen pembimbing harus berbeda.';
        }

        if ($topikDosenId === 0 && $topikUsulan === '') {
            $errors[] = 'Topik dari dosen atau topik usulan wajib diisi salah satunya.';
        } elseif ($topikDosenId > 0 && $topikUsulan !== '') {
            $errors[] = 'Pilih salah satu saja: topik dari dosen atau topik usulan.';
        } elseif ($topikDosenId > 0 && $selection === null) {
            $errors[] = 'Topik dari dosen sudah tidak tersedia. Silakan pilih topik lain.';
        }
        if ($topikUsulan !== '' && (function_exists('mb_strlen') ? mb_strlen($topikUsulan, 'UTF-8') : strlen($topikUsulan)) > 120) {
            $errors[] = 'Topik usulan maksimal 120 karakter.';
        }
        if ($judul === '') {
            $errors[] = 'Judul penelitian wajib diisi.';
        } elseif ((function_exists('mb_strlen') ? mb_strlen($judul, 'UTF-8') : strlen($judul)) > 255) {
            $errors[] = 'Judul penelitian maksimal 255 karakter.';
        }
        if ((function_exists('mb_strlen') ? mb_strlen($subJudul, 'UTF-8') : strlen($subJudul)) > 255) {
            $errors[] = 'Sub judul penelitian maksimal 255 karakter.';
        }
        if ($abstrak === '') {
            $errors[] = 'Abstrak ringkas wajib diisi.';
        }

        if (count($refNasional) < 3) {
            $errors[] = 'Minimal 3 referensi Jurnal Nasional wajib diisi.';
        } else {
            foreach ($refNasional as $idx => $r) {
                if ($r['judul'] === '' || $r['url'] === '') {
                    $errors[] = 'Judul dan tautan Jurnal Nasional #' . ($idx + 1) . ' harus lengkap.';
                    break;
                }
            }
        }

        if (count($refInternasional) < 2) {
            $errors[] = 'Minimal 2 referensi Jurnal Internasional wajib diisi.';
        } else {
            foreach ($refInternasional as $idx => $r) {
                if ($r['judul'] === '' || $r['url'] === '') {
                    $errors[] = 'Judul dan tautan Jurnal Internasional #' . ($idx + 1) . ' harus lengkap.';
                    break;
                }
            }
        }

        if (!empty($errors)) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => implode(' ', $errors)];
            $existing = $this->model->getExistingPengajuan((int) $mhs['id']);
            $ulangQuery = ($existing !== null && ($existing['status_pendaftaran'] ?? '') === 'ditolak') ? '?ulang=1' : '';
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi' . $ulangQuery);
            exit();
        }

        header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi?step=confirm');
        exit();
    }

    /**
     * Simpan pengajuan dan tampilkan proses verifikasi komite.
     */
    public function submit()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            exit();
        }

        $draft = $_SESSION['pengajuan_materi_draft'] ?? null;
        if (!is_array($draft)) {
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Data pengajuan tidak ditemukan. Silakan isi form kembali.'];
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            exit();
        }

        try {
            $invitedRows = $this->model->submitPengajuan((int) $mhs['id'], $draft);
            unset($_SESSION['pengajuan_materi_draft']);

            if (!empty($invitedRows)) {
                $_SESSION['flash'] = [
                    'type'    => 'success',
                    'message' => 'Pengajuan disimpan. Anggota dapat menerima atau menolak undangan melalui notifikasi dan halaman pengajuan materi di web.',
                ];
            } else {
                $_SESSION['flash'] = [
                    'type'    => 'success',
                    'message' => 'Pengajuan materi berhasil dikonfirmasi dan dikirim untuk proses verifikasi (ACC).',
                ];
            }
        } catch (\Throwable $e) {
            $_SESSION['flash'] = [
                'type'    => 'danger',
                'message' => 'Gagal menyimpan pengajuan: ' . $e->getMessage(),
            ];
            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi?step=confirm');
            exit();
        }

        header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
        exit();
    }

    /**
     * Endpoint konfirmasi undangan anggota kelompok melalui aplikasi.
     * Jika menerima undangan, anggota mengisi judul dan dapat mengisi sub judul.
     */
    public function responUndangan()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $akId = (int) ($_POST['anggota_kelompok_id'] ?? 0);
            $aksi = $_POST['aksi'] ?? '';
            if (!in_array($aksi, ['terima', 'tolak'], true)) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Tindakan undangan tidak valid.'];
                header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
                exit();
            }

            try {
                $memberData = [];
                if ($aksi === 'terima') {
                    $judul    = trim((string) ($_POST['judul'] ?? ''));
                    $subJudul = trim((string) ($_POST['sub_judul'] ?? ''));
                    if ($judul === '') {
                        throw new \RuntimeException('Judul penelitian wajib diisi sebelum menerima undangan.');
                    }
                    if ((function_exists('mb_strlen') ? mb_strlen($judul, 'UTF-8') : strlen($judul)) > 255) {
                        throw new \RuntimeException('Judul penelitian maksimal 255 karakter.');
                    }
                    if ($subJudul !== '' && (function_exists('mb_strlen') ? mb_strlen($subJudul, 'UTF-8') : strlen($subJudul)) > 255) {
                        throw new \RuntimeException('Sub judul maksimal 255 karakter.');
                    }
                    $memberData = [
                        'judul'     => $judul,
                        'sub_judul' => $subJudul,
                    ];
                }

                $statusBaru = $this->model->respondInvitation($akId, (int) $mhs['id'], $aksi, $memberData);
                $_SESSION['flash'] = [
                    'type'    => $statusBaru === 'disetujui' ? 'success' : 'info',
                    'message' => $statusBaru === 'disetujui'
                        ? 'Anda bergabung dalam kelompok dengan pilihan dosen pembimbing yang sama dengan pengaju. Proses bimbingan dan sidang selanjutnya tetap berjalan mandiri.'
                        : 'Anda telah menolak undangan kelompok tersebut.',
                ];
            } catch (\Throwable $e) {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
            }

            header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
            exit();
        }

        header('Location: ' . BASE_URL . '/mahasiswa/pengajuan-materi');
        exit();
    }

    private function buildAccSteps(array $existing)
    {
        $statusPend = strtolower((string) ($existing['status_pendaftaran'] ?? 'diajukan'));
        $pembimbing = is_array($existing['pembimbing'] ?? null) ? $existing['pembimbing'] : [];
        $hasPembimbing = false;
        $hasPembimbingRejection = false;
        foreach ($pembimbing as $assignment) {
            if (!empty($assignment['ditolak_pada'])) {
                $hasPembimbingRejection = true;
                continue;
            }
            $status = strtolower(trim((string) ($assignment['status'] ?? '')));
            if (!in_array($status, ['', 'diajukan', 'selesai'], true)) {
                $hasPembimbing = true;
                break;
            }
        }

        // Step 1: Verifikasi Pendaftaran (Komite)
        if ($statusPend === 'diterima') {
            $s1 = ['state' => 'done', 'badge' => 'DISETUJUI'];
        } elseif ($statusPend === 'ditolak') {
            $s1 = ['state' => 'rejected', 'badge' => 'DITOLAK'];
        } elseif ($statusPend === 'menunggu_konfirmasi') {
            $s1 = ['state' => 'active', 'badge' => 'MENUNGGU ANGGOTA'];
        } else {
            $s1 = ['state' => 'active', 'badge' => 'MENUNGGU'];
        }

        // Step 2: Penetapan Dosen Pembimbing oleh Komite
        if ($statusPend === 'diterima' && $hasPembimbing) {
            $s2 = ['state' => 'done', 'badge' => 'DITETAPKAN'];
        } elseif ($statusPend === 'diterima') {
            $s2 = ['state' => 'active', 'badge' => $hasPembimbingRejection ? 'PENUGASAN ULANG' : 'MENUNGGU'];
        } else {
            $s2 = ['state' => 'pending', 'badge' => 'MENUNGGU'];
        }

        return [
            [
                'num'      => 1,
                'title'    => 'Verifikasi Pendaftaran',
                'subtitle' => 'Komite',
                'state'    => $s1['state'],
                'badge'    => $s1['badge'],
            ],
            [
                'num'      => 2,
                'title'    => 'Penetapan Dosen Pembimbing',
                'subtitle' => 'Komite',
                'state'    => $s2['state'],
                'badge'    => $s2['badge'],
            ],
        ];
    }

    private function requireMahasiswa()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'mahasiswa') {
            renderForbidden('Halaman ini hanya dapat diakses oleh mahasiswa.');
        }

        $mhs = $this->model->getMahasiswaByAkunId($akunId);
        if ($mhs === null) {
            renderForbidden('Profil mahasiswa tidak ditemukan atau belum terhubung ke akun.');
        }

        return $mhs;
    }
}
