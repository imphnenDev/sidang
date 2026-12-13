<?php

require_once __DIR__ . '/../../core/DokumenSidangHelper.php';

class Seminar
{
    private $model;
    private $rekapProposalModel;
    private $load;

    private const PER_PAGE = 10;
    private const SORT_ALLOW = ['tanggal_asc', 'tanggal_desc', 'nama_asc', 'nama_desc'];

    public function __construct()
    {
        $this->load = new Loader();
        $this->model = $this->load->model('ManajemenSeminar');
        $this->rekapProposalModel = $this->load->model('RekapHasilProposal');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? '');
        if (!in_array($sort, self::SORT_ALLOW, true)) {
            $sort = '';
        }

        $total = $this->model->countSeminar($search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $currentPage = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $rows = $this->model->getAllSeminar(
            $search,
            $sort,
            self::PER_PAGE,
            ($currentPage - 1) * self::PER_PAGE
        );

        foreach ($rows as &$row) {
            $row['dokumen_peserta'] = $this->buildDokumenPeserta((int) ($row['id'] ?? 0));
        }
        unset($row);

        $month = (string) ($_GET['bulan'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }

        $selectedApplicationId = (int) ($_GET['pendaftaran_sidang_id'] ?? 0);
        $selectedApplication = $selectedApplicationId > 0
            ? $this->model->getPengajuanSeminarById($selectedApplicationId)
            : null;
        $selectedParticipants = [];
        if ($selectedApplication !== null) {
            $selectedParticipants[] = [
                'mahasiswa_id' => (int) $selectedApplication['mahasiswa_id'],
                'nama' => $selectedApplication['mahasiswa'],
                'nim' => $selectedApplication['nim'],
                'program_studi' => $selectedApplication['prodi'] ?? '',
                'kelas' => $selectedApplication['kelas'] ?? '',
                'pembimbing_id' => (int) ($selectedApplication['pembimbing_id'] ?? 0),
            ];
        }

        $this->load->view('views/komite/seminar/index.php', [
            'slug' => 'komite/seminar',
            'rows' => $rows,
            'search' => $search,
            'sort' => $sort,
            'total' => $total,
            'perPage' => self::PER_PAGE,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'flash' => $this->pullFlash(),
            'formatTanggal' => fn($date) => $this->formatTanggal($date),
            'applications' => $this->model->getAllPengajuanSeminar('', 'tanggal_asc', 100, 0),
            'dosenList' => $this->model->getDosenList(),
            'mahasiswaList' => $this->model->getMahasiswaList(),
            'selectedApplicationId' => $selectedApplicationId,
            'selectedParticipants' => $selectedParticipants,
            'events' => $this->model->getEventsByMonth($month),
            'upcoming' => $this->model->getUpcoming(),
            'periode' => $this->model->getPeriode(),
            'month' => $month,
        ]);
    }

    public function detail($id)
    {
        $pesertaId = filter_var($id, FILTER_VALIDATE_INT);
        if ($pesertaId === false || $pesertaId === null || $pesertaId < 1) {
            http_response_code(404);
            echo '404 - Data seminar proposal tidak ditemukan';
            return;
        }

        $rekap = $this->rekapProposalModel->getRekapProposalByPesertaSidangId($pesertaId, false);
        if ($rekap === null) {
            http_response_code(404);
            echo '404 - Data seminar proposal tidak ditemukan';
            return;
        }

        $dokumenStatus = DokumenSidangHelper::evaluateProposalDokumen($rekap);
        $cetak = (string) ($_GET['cetak'] ?? '');
        foreach (DokumenSidangHelper::getProposalDokumenList() as $doc) {
            if ($doc['param'] === $cetak) {
                if (!empty($dokumenStatus[$doc['key']]['lengkap'])) {
                    $this->load->view($doc['view'], [
                        'slug'      => 'komite/seminar',
                        'menuKey'   => 'komite',
                        'mahasiswa' => $rekap['header'] ?? [],
                        'rekap'     => $rekap,
                        'backUrl'   => BASE_URL . '/komite/seminar',
                    ]);
                    return;
                }
                break;
            }
        }

        $this->redirect();
    }

    private function buildDokumenPeserta(int $sidangId): array
    {
        if ($sidangId < 1) {
            return [];
        }

        $pesertaList = $this->rekapProposalModel->getPesertaBySidangId($sidangId);
        $dokumenList = DokumenSidangHelper::getProposalDokumenList();
        $result = [];

        foreach ($pesertaList as $p) {
            $pesertaId = (int) ($p['peserta_sidang_id'] ?? 0);
            $rekap = $this->rekapProposalModel->getRekapProposalByPesertaSidangId($pesertaId, false);
            $statusMap = DokumenSidangHelper::evaluateProposalDokumen($rekap);

            $docs = [];
            foreach ($dokumenList as $doc) {
                $st = $statusMap[$doc['key']] ?? ['lengkap' => false, 'kurang' => []];
                $docs[] = [
                    'label'   => $doc['label'],
                    'lengkap' => !empty($st['lengkap']),
                    'kurang'  => $st['kurang'] ?? [],
                    'url'     => BASE_URL . '/komite/seminar/' . $pesertaId . '?cetak=' . rawurlencode($doc['param']),
                ];
            }

            $result[] = [
                'nama'    => $p['nama'] ?? '-',
                'nim'     => $p['nim'] ?? '-',
                'dokumen' => $docs,
            ];
        }

        return $result;
    }

    public function store()
    {
        $data = $this->collectInput(true);
        if ($data === null) {
            $this->flash('danger', 'Data jadwal seminar belum lengkap atau tidak valid.');
            $this->redirect();
        }

        try {
            $this->model->createSeminar($data);
            $this->flash('success', 'Jadwal seminar berhasil ditambahkan.');
        } catch (Throwable $e) {
            $this->flash('danger', 'Gagal menambahkan jadwal seminar: ' . $e->getMessage());
        }

        $this->redirect();
    }

    public function update($id)
    {
        if (!ctype_digit((string) $id) || (int) $id < 1) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        $existing = $this->model->getSeminarById((int) $id);
        if ($existing === null) {
            http_response_code(404);
            echo '404 - Data not found';
            return;
        }

        $data = $this->collectInput(false);
        if ($data === null) {
            $this->flash('danger', 'Data jadwal seminar belum lengkap atau tidak valid.');
            $this->redirect();
        }

        try {
            $result = $this->model->updateSeminar((int) $id, $data);
            if ($result === 'deleted') {
                $this->flash('success', 'Jadwal seminar berhasil dihapus karena seluruh peserta dihapus.');
            } else {
                $this->flash('success', 'Jadwal seminar berhasil diperbarui.');
            }
        } catch (Throwable $e) {
            $this->flash('danger', 'Gagal memperbarui jadwal seminar: ' . $e->getMessage());
        }

        $this->redirect();
    }

    private function collectInput(bool $requireParticipants = true)
    {
        $rawPeserta = $_POST['mahasiswa_ids'] ?? [];
        $pesertaIds = [];
        if (is_array($rawPeserta)) {
            foreach ($rawPeserta as $pid) {
                if (ctype_digit((string) $pid) && (int) $pid > 0) {
                    $pesertaIds[] = (int) $pid;
                }
            }
        }
        $pesertaIds = array_values(array_unique($pesertaIds));

        if (!$requireParticipants && $pesertaIds === []) {
            return ['mahasiswa_ids' => []];
        }

        $data = [
            'lokasi' => trim((string) ($_POST['lokasi'] ?? '')),
            'tanggal' => trim((string) ($_POST['tanggal'] ?? '')),
            'jam_mulai' => trim((string) ($_POST['jam_mulai'] ?? '')),
            'jam_selesai' => trim((string) ($_POST['jam_selesai'] ?? '')),
            'penguji1' => trim((string) ($_POST['penguji1'] ?? '')),
            'penguji2' => trim((string) ($_POST['penguji2'] ?? '')),
            'penguji3' => trim((string) ($_POST['penguji3'] ?? '')),
        ];

        foreach ($data as $value) {
            if ($value === '') {
                return null;
            }
        }

        if ($requireParticipants && $pesertaIds === []) {
            return null;
        }

        foreach (['penguji1', 'penguji2', 'penguji3'] as $idField) {
            if (!ctype_digit($data[$idField]) || (int) $data[$idField] < 1) {
                return null;
            }
        }
        if (count(array_unique([$data['penguji1'], $data['penguji2'], $data['penguji3']])) !== 3) {
            return null;
        }

        $date = DateTime::createFromFormat('!Y-m-d', $data['tanggal']);
        if (!$date || $date->format('Y-m-d') !== $data['tanggal']) {
            return null;
        }
        foreach (['jam_mulai', 'jam_selesai'] as $timeField) {
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $data[$timeField])) {
                return null;
            }
        }
        if (strtotime($data['jam_selesai']) <= strtotime($data['jam_mulai'])) {
            return null;
        }

        $data['mahasiswa_ids'] = $pesertaIds;

        return $data;
    }

    private function formatTanggal($date)
    {
        if (!$date) {
            return '-';
        }

        $time = strtotime($date);
        if ($time === false) {
            return '-';
        }

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
    }

    private function pullFlash()
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    private function flash($type, $message)
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function redirect()
    {
        header('Location: ' . BASE_URL . '/komite/seminar');
        exit;
    }
}