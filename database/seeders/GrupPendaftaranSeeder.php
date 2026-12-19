<?php
// Deployment tracking: seed kelompok_id pada pendaftaran induk dan data pembahasan per mahasiswa.
class PendaftaranSeederComponent extends Seeder
{
    public static $pendaftaranIds = [];

    public function run()
    {
        // pilihan_dosen = anak dari pendaftaran (diisi PilihanDosenSeederComponent). Dikosongkan
        // lebih dulu karena memiliki FK ke pendaftaran.
        $this->truncate('pilihan_dosen');
        $this->truncate('pendaftaran');

        self::$pendaftaranIds = [];

        $daftarPendaftaran = [
            'Kelompok Demo Pendaftaran 2026'   => '2026-11-02 10:00:00',
            'Kelompok Demo Pendaftaran 2026 B' => '2026-11-03 10:00:00',
            'Kelompok Demo Pendaftaran 2026 C' => '2026-11-04 10:00:00',
            'Kelompok Demo Pendaftaran 2026 D' => '2026-11-05 10:00:00',
            'Pendaftaran Individu Alya'        => '2026-11-06 09:00:00',
            'Pendaftaran Individu Fajar'       => '2026-11-07 09:00:00',
            'Pendaftaran Individu Gita'        => '2026-11-08 09:00:00',
            'Pendaftaran Individu Hendra'      => '2026-11-09 09:00:00',
            'Pendaftaran Individu Putri'       => '2026-11-09 10:00:00',
        ];

        $kelompokPendaftaran = [
            'Kelompok Demo Pendaftaran 2026'   => 'Kelompok Demo Pendaftaran 2026',
            'Kelompok Demo Pendaftaran 2026 B' => 'Kelompok Demo Pendaftaran 2026 B',
            'Kelompok Demo Pendaftaran 2026 C' => 'Kelompok Demo Pendaftaran 2026 C',
            'Kelompok Demo Pendaftaran 2026 D' => 'Kelompok Demo Pendaftaran 2026 D',
        ];

        // Identitas kelompok hanya disimpan pada pendaftaran induk; baris anak tetap per mahasiswa.
        foreach ($daftarPendaftaran as $namaPendaftaran => $tanggalPengajuan) {
            $namaKelompok = $kelompokPendaftaran[$namaPendaftaran] ?? null;
            $this->insert('pendaftaran', [[
                'kelompok_id'       => $namaKelompok === null
                    ? null
                    : $this->idOf('kelompok', 'nama_kelompok', $namaKelompok),
                'tanggal_pengajuan' => $tanggalPengajuan,
                'status'            => 'diajukan',
                'catatan_admin'     => null,
            ]], false);

            self::$pendaftaranIds[$namaPendaftaran] = (int) $this->db->lastInsertId();
        }
    }

    public static function idForApplication($key)
    {
        if (!isset(self::$pendaftaranIds[$key])) {
            throw new RuntimeException("No seeded pendaftaran found for '{$key}'. Run PendaftaranSeederComponent first.");
        }

        return self::$pendaftaranIds[$key];
    }
}

class PilihanDosenSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pilihan_dosen');

        $nipAndi = '20390144503122011'; // Dr. Andi Pratama, M.Kom.
        $nipBudi = '20390144503122022'; // Budi Setiawan, M.T.
        $nipRudi = '20390144503122033'; // Rudi Hartono, M.Kom.

        $dosen1 = $this->idOf('dosen', 'nip', $nipAndi);
        $dosen2 = $this->idOf('dosen', 'nip', $nipBudi);
        $dosen3 = $this->idOf('dosen', 'nip', $nipRudi);

        $pendaftar = [
            'Kelompok Demo Pendaftaran 2026'   => ['2507411002', '2507411004'],
            'Kelompok Demo Pendaftaran 2026 B' => ['2507411003', '2507411005'],
            'Kelompok Demo Pendaftaran 2026 C' => ['2507411009', '2507411010'],
            'Kelompok Demo Pendaftaran 2026 D' => ['2507411011', '2507411012'],
            'Pendaftaran Individu Alya'        => ['2507411001'],
            'Pendaftaran Individu Fajar'       => ['2507411006'],
            'Pendaftaran Individu Gita'        => ['2507411007'],
            'Pendaftaran Individu Hendra'      => ['2507411008'],
            'Pendaftaran Individu Putri'       => ['2507411015'],
        ];

        // Setiap mahasiswa memilih tepat 3 dosen (3 baris per mahasiswa di tabel pilihan_dosen)
        $pilihanDosenRows = [];
        foreach ($pendaftar as $namaPendaftaran => $nims) {
            $pendaftaranId = PendaftaranSeederComponent::idForApplication($namaPendaftaran);

            foreach ($nims as $nim) {
                $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);

                foreach ([$dosen1, $dosen2, $dosen3] as $dId) {
                    $pilihanDosenRows[] = [
                        'pendaftaran_id' => $pendaftaranId,
                        'mahasiswa_id'   => $mahasiswaId,
                        'dosen_id'       => $dId,
                    ];
                }
            }
        }
        $this->insert('pilihan_dosen', $pilihanDosenRows, false);
    }
}

class PendaftaranPembahasanSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('pendaftaran_pembahasan');

        $rows = [];
        $pendaftar = [
            'Kelompok Demo Pendaftaran 2026'   => ['2507411002', '2507411004'],
            'Kelompok Demo Pendaftaran 2026 B' => ['2507411003', '2507411005'],
            'Kelompok Demo Pendaftaran 2026 C' => ['2507411009', '2507411010'],
            'Kelompok Demo Pendaftaran 2026 D' => ['2507411011', '2507411012'],
            'Pendaftaran Individu Alya'        => ['2507411001'],
            'Pendaftaran Individu Fajar'       => ['2507411006'],
            'Pendaftaran Individu Gita'        => ['2507411007'],
            'Pendaftaran Individu Hendra'      => ['2507411008'],
            'Pendaftaran Individu Putri'       => ['2507411015'],
        ];

        foreach ($pendaftar as $namaPendaftaran => $nims) {
            $pendaftaranId = PendaftaranSeederComponent::idForApplication($namaPendaftaran);

            foreach ($nims as $nim) {
                $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
                $rows[] = [
                    'pendaftaran_id' => $pendaftaranId,
                    'mahasiswa_id'   => $mahasiswaId,
                    'pembahasan_id'  => $this->idWhere('pembahasan', ['mahasiswa_id' => $mahasiswaId]),
                ];
            }
        }

        $this->insert('pendaftaran_pembahasan', $rows, false);

        // Kelompok D dan Individu Gita tetap berstatus 'diajukan', sisanya 'diterima'
        $pendaftaranDiterima = [
            'Kelompok Demo Pendaftaran 2026',
            'Kelompok Demo Pendaftaran 2026 B',
            'Kelompok Demo Pendaftaran 2026 C',
            'Pendaftaran Individu Alya',
            'Pendaftaran Individu Fajar',
            'Pendaftaran Individu Hendra',
            'Pendaftaran Individu Putri',
        ];
        $upd = $this->db->prepare(
            "UPDATE pendaftaran SET status = 'diterima', catatan_admin = ? WHERE id = ?"
        );
        $aktifkanPembahasan = $this->db->prepare(
            "UPDATE pembahasan pb
               JOIN pendaftaran_pembahasan pp ON pp.pembahasan_id = pb.id
                SET pb.status = 'aktif'
              WHERE pp.pendaftaran_id = ?"
        );
        $aktifkanKelompok = $this->db->prepare(
            "UPDATE kelompok k
               JOIN pendaftaran p ON p.kelompok_id = k.id
                SET k.status = 'aktif'
              WHERE p.id = ?"
        );
        foreach ($pendaftaranDiterima as $namaPendaftaran) {
            $pendaftaranId = PendaftaranSeederComponent::idForApplication($namaPendaftaran);
            $upd->execute(['Pendaftaran diterima untuk pengajuan demo.', $pendaftaranId]);
            $aktifkanPembahasan->execute([$pendaftaranId]);
            $aktifkanKelompok->execute([$pendaftaranId]);
        }
    }
}

class PendaftaranSidangSeederComponent extends Seeder
{
    private $mahasiswa = [
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411002',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411005',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Pendaftaran Individu Alya',
            'nim'           => '2507411001',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Pendaftaran Individu Hendra',
            'nim'           => '2507411008',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026 C',
            'nim'           => '2507411010',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Pendaftaran Individu Putri',
            'nim'           => '2507411015',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
    ];

    private $mahasiswaPengajuan = [
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026',
            'nim'           => '2507411004',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026 B',
            'nim'           => '2507411003',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
        ],
        [
            'pendaftaran_key' => 'Kelompok Demo Pendaftaran 2026 C',
            'nim'           => '2507411009',
            'jenis_sidang'  => 'proposal',
            'tanggal_pengajuan' => '2026-11-18 09:00:00',
            'status'        => 'menunggu',
        ],
    ];

    public function run()
    {
        // pendaftaran_sidang = induk dari sidang dan turunannya (diisi komponen berikutnya). Semuanya
        // dikosongkan lebih dulu, anak lebih dulu, karena memiliki FK ke pendaftaran_sidang.
        $this->truncate('approval_berita_acara');
        $this->truncate('revisi');
        $this->truncate('riwayat_penilaian');
        $this->truncate('penilaian_skripsi_terkunci');
        $this->truncate('penilaian_sidang');
        $this->truncate('peserta_sidang');
        $this->truncate('penguji_sidang');
        $this->truncate('sidang');
        $this->truncate('pendaftaran_sidang');

        foreach ($this->mahasiswaPengajuan as $data) {
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = PendaftaranSeederComponent::idForApplication($data['pendaftaran_key']);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => $data['jenis_sidang'],
                'tanggal_pengajuan' => $data['tanggal_pengajuan'],
                'percobaan_ke'   => 1,
                'status'         => $data['status'] ?? 'diajukan',
            ]], false);
        }

        foreach ($this->mahasiswa as $data) {
            $mahasiswaId   = $this->idOf('mahasiswa', 'nim', $data['nim']);
            $pendaftaranId = PendaftaranSeederComponent::idForApplication($data['pendaftaran_key']);

            $this->insert('pendaftaran_sidang', [[
                'pendaftaran_id' => $pendaftaranId,
                'mahasiswa_id'   => $mahasiswaId,
                'jenis_sidang'   => $data['jenis_sidang'],
                'tanggal_pengajuan' => $data['tanggal_pengajuan'],
                'percobaan_ke'   => 1,
                'status'         => 'diajukan',
            ]], false);
        }
    }
}

class GrupPendaftaranSeeder extends Seeder
{
    public function run()
    {
        (new PendaftaranSeederComponent())->run();
        (new PilihanDosenSeederComponent())->run();
        (new PendaftaranPembahasanSeederComponent())->run();
        (new PendaftaranSidangSeederComponent())->run();
    }
}
