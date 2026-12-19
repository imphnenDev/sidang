<?php
class JadwalBimbinganSeederComponent extends Seeder
{
    public function run()
    {
        $this->truncate('persetujuan_pembimbing');
        $this->truncate('riwayat_logbook_mahasiswa');
        $this->truncate('logbook_mahasiswa');
        $this->truncate('bimbingan');
        $this->truncate('jadwal_bimbingan');

        $dosenAndi = $this->idOf('dosen', 'nip', '20390144503122011');
        $dosenBudi  = $this->idOf('dosen', 'nip', '20390144503122022');

        // Proposal
        $tanggalDosenBudi = ['2026-11-11', '2026-11-13', '2026-11-16'];
        foreach ($tanggalDosenBudi as $tanggal) {
            $this->insert('jadwal_bimbingan', [[
                'dosen_id'        => $dosenBudi,
                'tanggal'         => $tanggal,
                'jam_mulai'       => '09:00:00',
                'jam_selesai'     => '10:30:00',
                'tempat'          => 'Ruang Bimbingan Proposal TIK',
                'kuota_bimbingan' => 2,
                'status'          => 'tersedia',
            ]], false);
        }

        $tanggalDosenAndi = ['2026-11-11', '2026-11-13', '2026-11-16'];
        foreach ($tanggalDosenAndi as $tanggal) {
            $this->insert('jadwal_bimbingan', [[
                'dosen_id'        => $dosenAndi,
                'tanggal'         => $tanggal,
                'jam_mulai'       => '09:00:00',
                'jam_selesai'     => '18:30:00',
                'tempat'          => 'Ruang Bimbingan Proposal TIK',
                'kuota_bimbingan' => 7,
                'status'          => 'tersedia',
            ]], false);
        }

        
        // Skripsi - Andi
        $tanggalSkripsi = [
            '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05',
            '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10',
        ];
        foreach ($tanggalSkripsi as $tanggal) {
            $this->insert('jadwal_bimbingan', [[
                'dosen_id'        => $dosenAndi,
                'tanggal'         => $tanggal,
                'jam_mulai'       => '13:00:00',
                'jam_selesai'     => '17:30:00',
                'tempat'          => 'Ruang Bimbingan Skripsi TIK',
                'kuota_bimbingan' => 4,
                'status'          => 'tersedia',
            ]], false);
        }
    }
}

class BimbinganSeederComponent extends Seeder
{
    public function run()
    {
        $dosenAndi = $this->idOf('dosen', 'nip', '20390144503122011');
        $dosenBudi  = $this->idOf('dosen', 'nip', '20390144503122022');  
        $nimAndi = ['2507411001','2507411002','2507411003','2507411004','2507411005','2507411008','2507411015'];

        foreach ($nimAndi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenAndi,
                'tanggal'  => '2026-11-11',
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $mahasiswaId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        foreach ($nimAndi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenAndi,
                'tanggal'  => '2026-11-13',
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $mahasiswaId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        foreach ($nimAndi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenAndi,
                'tanggal'  => '2026-11-16',
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $mahasiswaId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        //budi
        $indahId = $this->idOf('mahasiswa', 'nim', '2507411009');
        $jokoId = $this->idOf('mahasiswa', 'nim', '2507411010');
        $tanggalDosenBudi = ['2026-11-11', '2026-11-13', '2026-11-16'];
        
        foreach ($tanggalDosenBudi as $tanggal) {
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenBudi,
                'tanggal'  => $tanggal,
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $indahId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        foreach ($tanggalDosenBudi as $tanggal) {
            $jadwalId = $this->idWhere('jadwal_bimbingan', [
                'dosen_id' => $dosenBudi,
                'tanggal'  => $tanggal,
            ]);
            $this->insert('bimbingan', [[
                'jadwal_bimbingan_id' => $jadwalId,
                'mahasiswa_id'        => $jokoId,
                'tahap'               => 'proposal',
                'status'              => 'selesai',
            ]], false);
        }

        //skripsi
        $nimSkripsi = ['2507411001','2507411002','2507411008','2507411015'];
        $tanggalSkripsi = [
            '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05',
            '2026-12-06', '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10',
        ];

        foreach ($nimSkripsi as $nim) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $nim);
            foreach ($tanggalSkripsi as $tanggal) {
                $jadwalId = $this->idWhere('jadwal_bimbingan', [
                    'dosen_id' => $dosenAndi,
                    'tanggal'  => $tanggal,
                ]);
                $this->insert('bimbingan', [[
                    'jadwal_bimbingan_id' => $jadwalId,
                    'mahasiswa_id'        => $mahasiswaId,
                    'tahap'               => 'skripsi',
                    'status'              => 'selesai',
                ]], false);
            }
        }
    }
}

class LogbookMahasiswaSeederComponent extends Seeder
{
    public function run()
    {
        $logProposal = [
            '2026-11-11' => ['materi' => 'Latar Belakang',     'capaian' => 'Bab Satu'],
            '2026-11-13' => ['materi' => 'Tinjauan Pustaka',   'capaian' => 'Bab Dua'],
            '2026-11-16' => ['materi' => 'Metodologi Sistem',  'capaian' => 'Bab Tiga'],
        ];

        $logSkripsi = [
            '2026-12-01' => ['materi' => 'Analisis Kebutuhan',  'capaian' => 'Dokumen Analisis'],
            '2026-12-02' => ['materi' => 'Desain Sistem',       'capaian' => 'Diagram Sistem'],
            '2026-12-03' => ['materi' => 'Struktur Database',   'capaian' => 'Skema Tabel'],
            '2026-12-04' => ['materi' => 'Antarmuka Pengguna',  'capaian' => 'Desain UI'],
            '2026-12-05' => ['materi' => 'Implementasi Modul',  'capaian' => 'Kode Modul'],
            '2026-12-06' => ['materi' => 'Integrasi API',       'capaian' => 'Endpoint Siap'],
            '2026-12-07' => ['materi' => 'Pengujian Sistem',    'capaian' => 'Hasil Uji'],
            '2026-12-08' => ['materi' => 'Evaluasi Kinerja',    'capaian' => 'Laporan Evaluasi'],
            '2026-12-09' => ['materi' => 'Revisi Naskah',       'capaian' => 'Naskah Rapi'],
            '2026-12-10' => ['materi' => 'Finalisasi Laporan',  'capaian' => 'Siap Sidang'],
        ];

        $stmt = $this->db->query(
            "SELECT b.id AS bimbingan_id, b.tahap, jb.tanggal
               FROM bimbingan b
               JOIN jadwal_bimbingan jb ON jb.id = b.jadwal_bimbingan_id
              ORDER BY b.id"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $map = $row['tahap'] === 'proposal' ? $logProposal : $logSkripsi;
            if (!isset($map[$row['tanggal']])) {
                continue;
            }

            $item = $map[$row['tanggal']];
            $this->insert('logbook_mahasiswa', [[
                'bimbingan_id'      => $row['bimbingan_id'],
                'materi_pembahasan' => $item['materi'],
                'capaian'           => $item['capaian'],
                'status'            => 'disetujui',
                'catatan_dosen'     => 'Disetujui pembimbing.',
                'waktu_pembuatan'   => $row['tanggal'] . ' 18:30:00',
                'waktu_verifikasi'  => $row['tanggal'] . ' 19:00:00',
            ]], false);
        }
    }
}

class PersetujuanPembimbingSeederComponent extends Seeder
{
    public function run()
    {
        $persetujuanAndi = [            
            ['nim' => '2507411002', 'tahap' => 'proposal'],
            ['nim' => '2507411004', 'tahap' => 'proposal'],
            ['nim' => '2507411003', 'tahap' => 'proposal'],
            ['nim' => '2507411005', 'tahap' => 'proposal'],
            ['nim' => '2507411008', 'tahap' => 'proposal'],
            ['nim' => '2507411001', 'tahap' => 'proposal'],
            ['nim' => '2507411015', 'tahap' => 'proposal'],
            
            // Individu terdaftar pendaftaran_sidang & terhubung dosen Andi -> tahap skripsi
            ['nim' => '2507411001', 'tahap' => 'skripsi'],
            
            ['nim' => '2507411008', 'tahap' => 'skripsi'],
            ['nim' => '2507411015', 'tahap' => 'skripsi'],
        ];

        $dosenAndi = $this->idOf('dosen', 'nip', '20390144503122011');
        $dosenBudi  = $this->idOf('dosen', 'nip', '20390144503122022');
        $indahId = $this->idOf('mahasiswa', 'nim', '2507411009');
        $jokoId = $this->idOf('mahasiswa', 'nim', '2507411010');
        $bimaId = $this->idOf('mahasiswa', 'nim', '2507411002');

        foreach ($persetujuanAndi as $data) {
            $mahasiswaId = $this->idOf('mahasiswa', 'nim', $data['nim']);

            $this->insert('persetujuan_pembimbing', [[
                'mahasiswa_id' => $mahasiswaId,
                'tahap'        => $data['tahap'],
                'dosen_id'     => $dosenAndi,
                'status'       => 'disetujui',
                'catatan'      => 'Disetujui untuk mengikuti sidang ' . $data['tahap'] . '.',
                'waktu_keputusan' => $data['tahap'] === 'proposal' ? '2026-11-19 09:00:00' : '2026-12-12 09:00:00',
            ]], false);
        }    

        //skripsi belum setuju
        $this->insert('persetujuan_pembimbing', [[
            'mahasiswa_id' => $bimaId,
            'tahap'        => 'skripsi',
            'dosen_id'     => $dosenAndi,
            'status'       => 'menunggu',
            'catatan'      => 'Menunggu untuk mengikuti sidang skripsi.',
        ]], false);

        //budi
        $this->insert('persetujuan_pembimbing', [[
            'mahasiswa_id' => $jokoId,
            'tahap'        => 'proposal',
            'dosen_id'     => $dosenBudi,
            'status'       => 'disetujui',
            'catatan'      => 'Disetujui untuk mengikuti seminar proposal.',
            'waktu_keputusan' => '2026-11-19 09:00:00',
        ]], false);

        $this->insert('persetujuan_pembimbing', [[
            'mahasiswa_id' => $indahId,
            'tahap'        => 'proposal',
            'dosen_id'     => $dosenBudi,
            'status'       => 'menunggu',
            'catatan'      => 'Menunggu untuk mengikuti seminar proposal.',
        ]], false);
        
    }
}

class GrupBimbinganSeeder extends Seeder
{
    public function run()
    {
        (new JadwalBimbinganSeederComponent())->run();
        (new BimbinganSeederComponent())->run();
        (new LogbookMahasiswaSeederComponent())->run();
        (new PersetujuanPembimbingSeederComponent())->run();
    }
}