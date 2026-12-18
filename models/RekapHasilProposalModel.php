<?php

require_once __DIR__ . '/../config/database.php';

class RekapHasilProposalModel
{
    private $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function getMahasiswaByAkunId($akunId)
    {
        $stmt = $this->db->prepare(
            "SELECT m.id, m.nim, m.nama, m.program_studi_id,
                    ps.nama AS program_studi, COALESCE(ps.kode, '') AS program_studi_kode,
                    kls.nama AS kelas
               FROM mahasiswa m
               LEFT JOIN program_studi ps ON ps.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
              WHERE m.akun_id = :akun_id
              LIMIT 1"
        );
        $stmt->execute([':akun_id' => (int) $akunId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Ambil rekap hasil seminar proposal terbaru milik mahasiswa beserta kriteria penilaian
     * dan dewan penguji & pembimbing.
     */
    public function getRekapProposalByMahasiswaId($mahasiswaId)
    {
        return $this->buildRekapProposal((int) $mahasiswaId, null, null, null, false);
    }

    public function getFinalizedRekapProposalByMahasiswaId($mahasiswaId)
    {
        return $this->buildRekapProposal((int) $mahasiswaId, null, null, null, true);
    }

    public function getRekapProposalByPesertaSidangIdForDosen($pesertaSidangId, $dosenId, $dosenRole, $requireFinalized = true)
    {
        if (!in_array($dosenRole, ['penguji', 'pembimbing'], true)) {
            throw new InvalidArgumentException('Peran dosen untuk rekap proposal tidak valid.');
        }

        return $this->buildRekapProposal(
            null,
            (int) $pesertaSidangId,
            $dosenId === null ? null : (int) $dosenId,
            $dosenRole,
            (bool) $requireFinalized
        );
    }

    public function getRekapProposalByPesertaSidangId($pesertaSidangId, $requireFinalized = false)
    {
        return $this->buildRekapProposal(
            null,
            (int) $pesertaSidangId,
            null,
            null,
            (bool) $requireFinalized
        );
    }

    public function getPesertaBySidangId($sidangId)
    {
        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id, ps.mahasiswa_id, m.nama, m.nim
               FROM peserta_sidang ps
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
              WHERE ps.sidang_id = :sidang_id
              ORDER BY ps.id ASC"
        );
        $stmt->execute([':sidang_id' => (int) $sidangId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildRekapProposal(
        $mahasiswaId,
        $pesertaSidangId,
        $dosenId,
        $dosenRole,
        $requireFinalized
    ) {
        $where = [
            "s.jenis_sidang IN ('proposal', 'sempro', 'seminar_proposal')",
            "s.status <> 'dibatalkan'",
        ];
        $params = [];

        if ($mahasiswaId !== null) {
            $where[] = 'ps.mahasiswa_id = :mahasiswa_id';
            $params[':mahasiswa_id'] = (int) $mahasiswaId;
        }
        if ($pesertaSidangId !== null) {
            $where[] = 'ps.id = :peserta_sidang_id';
            $params[':peserta_sidang_id'] = (int) $pesertaSidangId;
        }
        if ($requireFinalized) {
            $where[] = 's.waktu_finalisasi IS NOT NULL';
            $where[] = 'ps.nilai_akhir IS NOT NULL';
            $where[] = 'ps.hasil IS NOT NULL';
        }
        if ($dosenId !== null && $dosenRole === 'penguji') {
            $where[] = "EXISTS (
                SELECT 1
                  FROM penguji_sidang pj
                 WHERE pj.sidang_id = ps.sidang_id
                   AND pj.dosen_id = :dosen_id
                   AND pj.peran_penguji IN (
                       'ketua_penguji', 'anggota_1', 'anggota_2',
                       'penguji_1', 'penguji_2', 'penguji_3'
                   )
            )";
            $params[':dosen_id'] = (int) $dosenId;
        } elseif ($dosenId !== null && $dosenRole === 'pembimbing') {
            $where[] = "EXISTS (
                SELECT 1
                  FROM bimbingan_mahasiswa bm
                 WHERE bm.mahasiswa_id = ps.mahasiswa_id
                   AND bm.dosen_id = :dosen_id
                   AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
                   AND bm.id = (
                       SELECT bm2.id
                         FROM bimbingan_mahasiswa bm2
                        WHERE bm2.mahasiswa_id = bm.mahasiswa_id
                          AND LOWER(TRIM(bm2.status)) NOT IN ('', 'diajukan', 'selesai')
                        ORDER BY bm2.id DESC
                        LIMIT 1
                   )
            )";
            $params[':dosen_id'] = (int) $dosenId;
        }

        $stmt = $this->db->prepare(
            "SELECT ps.id AS peserta_sidang_id,
                    ps.mahasiswa_id,
                    ps.sidang_id,
                    ps.kelompok_id,
                    ps.nilai_akhir,
                    ps.hasil,
                    ps.status_kehadiran,
                    s.jenis_sidang,
                    s.versi_kriteria_id,
                    s.tanggal,
                    s.jam_mulai,
                    s.jam_selesai,
                    s.lokasi,
                    s.status AS status_sidang,
                    s.waktu_finalisasi,
                    pa.tahun_ajaran,
                    pa.semester,
                    m.nama,
                    m.nim,
                    COALESCE(prodi.nama, '-') AS program_studi,
                    COALESCE(prodi.kode, '') AS program_studi_kode,
                    COALESCE(kls.nama, '') AS kelas,
                    COALESCE(NULLIF(pb.judul, ''), t.nama, '-') AS judul_proposal,
                    pb.sub_judul,
                    t.nama AS topik_nama
               FROM peserta_sidang ps
               JOIN sidang s ON s.id = ps.sidang_id
               JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
               JOIN mahasiswa m ON m.id = ps.mahasiswa_id
               LEFT JOIN program_studi prodi ON prodi.id = m.program_studi_id
               LEFT JOIN kelas kls ON kls.id = m.kelas_id
               LEFT JOIN pendaftaran_sidang pds ON pds.id = s.pendaftaran_sidang_id
               LEFT JOIN pendaftaran_pembahasan pp
                 ON pp.pendaftaran_id = pds.pendaftaran_id AND pp.mahasiswa_id = ps.mahasiswa_id
               LEFT JOIN pembahasan pb ON pb.id = COALESCE(pp.pembahasan_id, (
                   SELECT pb2.id
                     FROM pembahasan pb2
                    WHERE pb2.mahasiswa_id = ps.mahasiswa_id
                    ORDER BY pb2.updated_at DESC, pb2.id DESC
                    LIMIT 1
               ))
               LEFT JOIN topik t ON t.id = pb.topik_id
              WHERE " . implode(' AND ', $where) . "
              ORDER BY s.tanggal DESC, s.id DESC
              LIMIT 1"
        );
        $stmt->execute($params);
        $header = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($header === false) {
            return null;
        }

        $pesertaSidangId = (int) $header['peserta_sidang_id'];
        $mahasiswaId     = (int) $header['mahasiswa_id'];
        $sidangId        = (int) $header['sidang_id'];
        $versiKriteriaId = (int) $header['versi_kriteria_id'];

        $stmtKetua = $this->db->prepare(
            "SELECT id
               FROM penguji_sidang
              WHERE sidang_id = :sidang_id
                AND peran_penguji = 'ketua_penguji'
              ORDER BY id
              LIMIT 1"
        );
        $stmtKetua->execute([':sidang_id' => $sidangId]);
        $pengujiSidangId = $stmtKetua->fetchColumn();

        // 1. Kriteria penilaian dan skor ketua penguji, sama dengan rekap dosen
        $stmtKrit = $this->db->prepare(
            "SELECT kn.id,
                    kn.nama,
                    kn.deskripsi,
                    kn.bobot
               FROM kriteria_nilai kn
              WHERE kn.versi_kriteria_id = :versi_kriteria_id
              ORDER BY kn.id ASC"
        );
        $stmtKrit->execute([
            ':versi_kriteria_id' => $versiKriteriaId,
        ]);

        $kriteriaList = [];
        $nilaiTotal   = $header['nilai_akhir'] === null
            ? null
            : (float) $header['nilai_akhir'];
        $hasAnyScore  = false;
        $penilaianLengkap = false;

        $kriteria = $stmtKrit->fetchAll(PDO::FETCH_ASSOC);
        $stmtNilai = $this->db->prepare(
            'SELECT kriteria_nilai_id, nilai
               FROM penilaian_sidang
              WHERE sidang_id = :sidang_id
                AND peserta_sidang_id = :peserta_sidang_id
                AND penguji_sidang_id = :penguji_sidang_id'
        );
        $stmtNilai->execute([
            ':sidang_id' => $sidangId,
            ':peserta_sidang_id' => $pesertaSidangId,
            ':penguji_sidang_id' => $pengujiSidangId === false ? 0 : (int) $pengujiSidangId,
        ]);
        $nilaiByKriteria = [];
        foreach ($stmtNilai->fetchAll(PDO::FETCH_ASSOC) as $nilaiRow) {
            $nilaiByKriteria[(int) $nilaiRow['kriteria_nilai_id']] = (float) $nilaiRow['nilai'];
        }

        $penilaianLengkap = count($kriteria) > 0
            && count($nilaiByKriteria) === count($kriteria);
        $nilaiHitung = 0.0;
        foreach ($kriteria as $row) {
            $bobot = (float) $row['bobot'];
            $idKriteria = (int) $row['id'];
            $hasScore = array_key_exists($idKriteria, $nilaiByKriteria);
            $skor = $hasScore ? $nilaiByKriteria[$idKriteria] : null;
            $nilai = $hasScore ? $skor * $bobot : null;

            if ($hasScore) {
                $hasAnyScore = true;
                $nilaiHitung += $nilai;
            }

            $kriteriaList[] = [
                'id'             => (int) $row['id'],
                'nama'           => $row['nama'],
                'deskripsi'      => $row['deskripsi'] ?? '',
                'bobot'          => $bobot,
                'skor'           => $skor,
                'nilai'          => $nilai,
                'jumlah_penilai' => $hasScore ? 1 : 0,
            ];
        }
        if ($penilaianLengkap) {
            $nilaiTotal = round($nilaiHitung, 2);
        }

        // 2. Dewan Penguji (penguji_1, penguji_2, penguji_3)
        $stmtPenguji = $this->db->prepare(
            "SELECT pj.id AS penguji_sidang_id,
                    pj.peran_penguji,
                    d.id AS dosen_id,
                    d.nama,
                    d.nip,
                    COUNT(pn.id) AS jumlah_nilai
               FROM penguji_sidang pj
               JOIN dosen d ON d.id = pj.dosen_id
               LEFT JOIN penilaian_sidang pn
                 ON pn.penguji_sidang_id = pj.id
                AND pn.peserta_sidang_id = :peserta_sidang_id
              WHERE pj.sidang_id = :sidang_id
              GROUP BY pj.id, pj.peran_penguji, d.id, d.nama, d.nip
              ORDER BY FIELD(pj.peran_penguji, 'ketua_penguji', 'anggota_1', 'anggota_2', 'penguji_1', 'penguji_2', 'penguji_3'), pj.id ASC"
        );
        $stmtPenguji->execute([
            ':peserta_sidang_id' => $pesertaSidangId,
            ':sidang_id'         => $sidangId,
        ]);
        $stmtApproval = $this->db->prepare(
            "SELECT dosen_id, status, catatan, waktu_approval
               FROM approval_berita_acara
              WHERE sidang_id = :sidang_id
                AND peserta_sidang_id = :peserta_sidang_id"
        );
        $stmtApproval->execute([
            ':sidang_id' => $sidangId,
            ':peserta_sidang_id' => $pesertaSidangId,
        ]);
        $approvalMap = [];
        foreach ($stmtApproval->fetchAll(PDO::FETCH_ASSOC) as $approval) {
            $approvalMap[(int) $approval['dosen_id']] = [
                'approved' => $approval['status'] === 'disetujui',
                'catatan' => trim((string) ($approval['catatan'] ?? '')),
                'waktu_approval' => $approval['waktu_approval'] ?? null,
            ];
        }

        $isFinalized = !empty($header['waktu_finalisasi']);
        $pengujiMap  = [];
        foreach ($stmtPenguji->fetchAll(PDO::FETCH_ASSOC) as $pj) {
            $peran = (string) $pj['peran_penguji'];
            $slot = match ($peran) {
                'ketua_penguji', 'penguji_1' => 'penguji_1',
                'anggota_1', 'penguji_2' => 'penguji_2',
                'anggota_2', 'penguji_3' => 'penguji_3',
                default => null,
            };
            if ($slot === null) {
                continue;
            }
            $label = match ($peran) {
                'ketua_penguji', 'penguji_1' => 'Ketua Sidang',
                'anggota_1', 'penguji_2' => 'Penguji 2',
                'anggota_2', 'penguji_3' => 'Penguji 3',
                default     => ucwords(str_replace('_', ' ', $peran)),
            };
            $approvalRow = $approvalMap[(int) $pj['dosen_id']] ?? null;
            $pengujiMap[$slot] = [
                'role'           => $label,
                'nama'           => $pj['nama'],
                'nip'            => $pj['nip'],
                'validated'      => $isFinalized || ((int) $pj['jumlah_nilai'] > 0),
                'approved'       => !empty($approvalRow['approved']),
                'catatan_approval' => $approvalRow['catatan'] ?? '',
                'waktu_approval' => $approvalRow['waktu_approval'] ?? null,
            ];
        }

        // 3. Dosen Pembimbing aktif
        $stmtPembimbing = $this->db->prepare(
            "SELECT d.id, d.nama, d.nip
               FROM bimbingan_mahasiswa bm
               JOIN dosen d ON d.id = bm.dosen_id
              WHERE bm.mahasiswa_id = :mahasiswa_id
                AND LOWER(TRIM(bm.status)) NOT IN ('', 'diajukan', 'selesai')
              ORDER BY bm.id DESC
              LIMIT 1"
        );
        $stmtPembimbing->execute([':mahasiswa_id' => $mahasiswaId]);
        $pembimbing = $stmtPembimbing->fetch(PDO::FETCH_ASSOC);

        // Cek persetujuan pembimbing tahap proposal (jika ada)
        $stmtPersetujuan = $this->db->prepare(
            "SELECT status
               FROM persetujuan_pembimbing
              WHERE mahasiswa_id = :mahasiswa_id
                AND tahap = 'proposal'
              ORDER BY id DESC
              LIMIT 1"
        );
        $stmtPersetujuan->execute([':mahasiswa_id' => $mahasiswaId]);
        $statusPersetujuan = $stmtPersetujuan->fetchColumn();

        $dewanList = [
            $pengujiMap['penguji_1'] ?? ['role' => 'Ketua Sidang', 'nama' => '-', 'nip' => '', 'validated' => false, 'approved' => false],
            $pengujiMap['penguji_2'] ?? ['role' => 'Penguji 2', 'nama' => '-', 'nip' => '', 'validated' => false, 'approved' => false],
            $pengujiMap['penguji_3'] ?? ['role' => 'Penguji 3', 'nama' => '-', 'nip' => '', 'validated' => false, 'approved' => false],
            [
                'role'      => 'Pembimbing',
                'nama'      => $pembimbing ? $pembimbing['nama'] : '-',
                'nip'       => $pembimbing ? $pembimbing['nip'] : '',
                'validated' => $isFinalized || ($statusPersetujuan === 'disetujui') || (!empty($header['hasil'])),
            ],
        ];

        // 4. Catatan penguji dari tabel revisi (jika ada)
        $stmtCatatan = $this->db->prepare(
            "SELECT pj.peran_penguji,
                    d.nama AS dosen_nama,
                    TRIM(r.tipe) AS kriteria_nama,
                    r.catatan
               FROM revisi r
               JOIN penguji_sidang pj ON pj.id = r.penguji_sidang_id
               JOIN dosen d ON d.id = pj.dosen_id
              WHERE r.peserta_sidang_id = :peserta_sidang_id
                AND TRIM(COALESCE(r.catatan, '')) <> ''
              ORDER BY pj.peran_penguji ASC, r.id ASC"
        );
        $stmtCatatan->execute([':peserta_sidang_id' => $pesertaSidangId]);
        $catatanList = $stmtCatatan->fetchAll(PDO::FETCH_ASSOC);

        return [
            'header'        => $header,
            'kriteria'      => $kriteriaList,
            'has_any_score' => $hasAnyScore,
            'has_total'     => $nilaiTotal !== null,
            'nilai_total'   => $nilaiTotal,
            'dewan'         => $dewanList,
            'catatan'       => $catatanList,
        ];
    }
}
