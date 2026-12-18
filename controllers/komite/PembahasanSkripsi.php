<?php
// controllers/komite/PembahasanSkripsi.php
// Halaman data pembahasan skripsi mahasiswa (pendaftaran yang diterima) untuk komite.
// Actions: index (GET), update (POST)

class PembahasanSkripsi
{
    private $model;
    private $proposalRecapModel;
    private $skripsiRecapModel;
    private $load;

    // ================================================================
    // KONFIGURASI
    // ================================================================
    private $viewPath  = 'views/komite/pembahasanSkripsi/index.php';
    private $modelName = 'ManajemenSkripsi';
    private $perPage   = 10;
    private $slug      = 'komite/pembahasan-skripsi';
    // ================================================================

    public function __construct()
    {
        $this->load  = new Loader();
        $this->model = $this->load->model($this->modelName);
        $this->proposalRecapModel = $this->load->model('RekapHasilProposal');
        $this->skripsiRecapModel = $this->load->model('RekapHasilSkripsi');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // ================================================================
    // INDEX (GET) — tampilkan pendaftaran yang sudah diterima
    // ================================================================
    public function index()
    {
        $search  = trim($_GET['q'] ?? '');
        $filter  = trim($_GET['filter'] ?? '');   // '', 'individu', 'kelompok'
        $perPage = $this->perPage;

        $total      = $this->model->countPembahasan($search, $filter);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);

        $rows = $this->model->getAllPembahasan($search, $filter, $perPage, ($page - 1) * $perPage);

        // Flash message dari update
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $this->load->view($this->viewPath, [
            'rows'           => $rows,
            'search'         => $search,
            'filter'         => $filter,
            'total'          => $total,
            'currentPage'    => $page,
            'totalPages'     => $totalPages,
            'perPage'        => $perPage,
            'flash'          => $flash,
        ]);
    }

    // ================================================================
    // UPDATE (POST) — perubahan data pengajuan hanya dapat dilakukan oleh pengaju
    // URL: /komite/pembahasan-skripsi/{id}/update
    // ================================================================
    public function update($id)
    {
        $_SESSION['flash'] = [
            'type' => 'warning',
            'message' => sprintf(
                'Komite hanya dapat meninjau data pengajuan #%d. Perubahan isi harus dilakukan oleh pengaju.',
                (int) $id
            ),
        ];
        header('Location: ' . BASE_URL . '/' . $this->slug);
        exit;
    }

    public function recapProposal($id)
    {
        $this->renderFinalizedRecap($id, 'proposal');
    }

    public function recapSkripsi($id)
    {
        $this->renderFinalizedRecap($id, 'skripsi');
    }

    private function renderFinalizedRecap($id, $jenis)
    {
        if (!$this->requireKomite()) {
            return;
        }

        $mahasiswaId = filter_var($id, FILTER_VALIDATE_INT);
        if ($mahasiswaId === false || $mahasiswaId === null || $mahasiswaId < 1) {
            http_response_code(404);
            echo '404 - Rekap tidak ditemukan';
            return;
        }

        $model = $jenis === 'proposal' ? $this->proposalRecapModel : $this->skripsiRecapModel;
        $method = $jenis === 'proposal'
            ? 'getFinalizedRekapProposalByMahasiswaId'
            : 'getFinalizedRekapSkripsiByMahasiswaId';
        $rekap = $model->$method($mahasiswaId);
        if ($rekap === null) {
            http_response_code(404);
            echo '404 - Rekap belum difinalisasi atau tidak ditemukan';
            return;
        }

        require_once __DIR__ . '/../../core/DokumenSidangHelper.php';
        $dokumenStatus = $jenis === 'proposal'
            ? DokumenSidangHelper::evaluateProposalDokumen($rekap)
            : DokumenSidangHelper::evaluateSkripsiDokumen($rekap);
        $docList = $jenis === 'proposal'
            ? DokumenSidangHelper::getProposalDokumenList()
            : DokumenSidangHelper::getSkripsiDokumenList();
        $recapUrl = BASE_URL . '/' . $this->slug . '/' . $mahasiswaId . '/recap-' . $jenis;

        $cetak = (string) ($_GET['cetak'] ?? '');
        if ($cetak !== '') {
            foreach ($docList as $doc) {
                if ($doc['param'] === $cetak) {
                    if (!empty($dokumenStatus[$doc['key']]['lengkap'])) {
                        $this->load->view($doc['view'], [
                            'slug'      => $this->slug,
                            'menuKey'   => 'komite',
                            'mahasiswa' => $rekap['header'] ?? [],
                            'rekap'     => $rekap,
                            'backUrl'   => $recapUrl,
                        ]);
                        return;
                    }
                    header('Location: ' . $recapUrl);
                    exit();
                }
            }
        }

        $this->load->view('views/komite/pembahasanSkripsi/recap.php', [
            'slug'          => $this->slug,
            'menuKey'       => 'komite',
            'jenisRekap'    => $jenis,
            'rekap'         => $rekap,
            'dokumenStatus' => $dokumenStatus,
            'recapBaseUrl'  => $recapUrl,
        ]);
    }

    private function requireKomite()
    {
        $role = strtolower((string) ($_SESSION['user_tipe'] ?? ''));
        if (
            empty($_SESSION['user_id'])
            || !in_array($role, ['komite', 'superadmin'], true)
        ) {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk komite';
            return false;
        }

        return true;
    }
}