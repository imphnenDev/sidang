<?php

require_once __DIR__ . '/../../core/DokumenSidangHelper.php';

class RevisiProposal
{
    private $load;
    private $rekapModel;
    private $revisiDosenModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->load             = new Loader();
        $this->rekapModel       = $this->load->model('RekapHasilProposal');
        $this->revisiDosenModel = $this->load->model('RevisiProposalDosen');
    }

    public function index()
    {
        $mhs = $this->requireMahasiswa();
        if ($mhs === null) {
            return;
        }

        $rekap = $this->rekapModel->getFinalizedRekapProposalByMahasiswaId((int) $mhs['id']);

        $dokumenStatus = [
            'penilaian_proposal' => DokumenSidangHelper::cekKelengkapanPenilaianProposal($rekap, $mhs),
            'berita_acara'       => DokumenSidangHelper::cekKelengkapanBeritaAcaraProposal($rekap, $mhs),
        ];

        $cetak = (string) ($_GET['cetak'] ?? '');
        if ($cetak === 'penilaian-proposal') {
            if ($dokumenStatus['penilaian_proposal']['lengkap']) {
                $this->load->view('views/mahasiswa/dokumen/penilaian_proposal.php', [
                    'slug'      => 'mahasiswa/revisi-proposal',
                    'menuKey'   => 'mahasiswa',
                    'mahasiswa' => $mhs,
                    'rekap'     => $rekap,
                    'backUrl'   => BASE_URL . '/mahasiswa/revisi-proposal',
                ]);
                return;
            }
            header('Location: ' . BASE_URL . '/mahasiswa/revisi-proposal');
            exit();
        }
        if ($cetak === 'berita-acara') {
            if ($dokumenStatus['berita_acara']['lengkap']) {
                $this->load->view('views/mahasiswa/dokumen/berita_acara_proposal.php', [
                    'slug'      => 'mahasiswa/revisi-proposal',
                    'menuKey'   => 'mahasiswa',
                    'mahasiswa' => $mhs,
                    'rekap'     => $rekap,
                    'backUrl'   => BASE_URL . '/mahasiswa/revisi-proposal',
                ]);
                return;
            }
            header('Location: ' . BASE_URL . '/mahasiswa/revisi-proposal');
            exit();
        }

        $revisiAlat    = [];
        $revisiLaporan = [];
        $hasSidang     = ($rekap !== null);

        if ($hasSidang) {
            $pesertaSidangId = (int) ($rekap['header']['peserta_sidang_id'] ?? 0);
            if ($pesertaSidangId > 0) {
                $catatan       = $this->revisiDosenModel->getCatatanRevisi($pesertaSidangId);
                $revisiAlat    = $catatan['alat'] ?? [];
                $revisiLaporan = $catatan['laporan'] ?? [];
            }
        }

        $this->load->view('views/mahasiswa/revisiProposal/index.php', [
            'slug'          => 'mahasiswa/revisi-proposal',
            'menuKey'       => 'mahasiswa',
            'mahasiswa'     => $mhs,
            'hasSidang'     => $hasSidang,
            'revisiAlat'    => $revisiAlat,
            'revisiLaporan' => $revisiLaporan,
            'dokumenStatus' => $dokumenStatus,
        ]);
    }

    private function requireMahasiswa()
    {
        $akunId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($akunId === false || $akunId === null || $akunId < 1) {
            header('Location: ' . BASE_URL . '/auth');
            exit();
        }

        if (strtolower((string) ($_SESSION['user_tipe'] ?? '')) !== 'mahasiswa') {
            http_response_code(403);
            echo '403 - Halaman ini hanya untuk mahasiswa';
            return null;
        }

        $mhs = $this->rekapModel->getMahasiswaByAkunId($akunId);
        if ($mhs === null) {
            http_response_code(403);
            echo '403 - Profil mahasiswa tidak ditemukan';
            return null;
        }

        return $mhs;
    }
}
