<?php

class DokumenSidangHelper
{
    private const HARI_INDO = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    private const BULAN_INDO = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function isFilled($value): bool
    {
        if ($value === null) {
            return false;
        }
        $str = trim((string) $value);
        return $str !== '' && $str !== '-';
    }

    public static function formatTanggalIndonesia($dateStr): string
    {
        if (empty($dateStr)) {
            return '-';
        }
        $ts = strtotime((string) $dateStr);
        if ($ts === false) {
            return (string) $dateStr;
        }
        $d = (int) date('j', $ts);
        $m = self::BULAN_INDO[(int) date('n', $ts)] ?? date('F', $ts);
        $y = date('Y', $ts);

        return "{$d} {$m} {$y}";
    }

    public static function parseBagianTanggal($dateStr): array
    {
        if (empty($dateStr)) {
            return [
                'hari'    => '................',
                'tanggal' => '........',
                'bulan'   => '....................',
                'tahun'   => '..........',
                'lengkap' => '-',
            ];
        }
        $ts = strtotime((string) $dateStr);
        if ($ts === false) {
            return [
                'hari'    => '................',
                'tanggal' => '........',
                'bulan'   => '....................',
                'tahun'   => '..........',
                'lengkap' => (string) $dateStr,
            ];
        }

        $hari    = self::HARI_INDO[(int) date('w', $ts)] ?? '';
        $tanggal = (string) ((int) date('j', $ts));
        $bulan   = self::BULAN_INDO[(int) date('n', $ts)] ?? date('F', $ts);
        $tahun   = date('Y', $ts);

        return [
            'hari'    => $hari,
            'tanggal' => $tanggal,
            'bulan'   => $bulan,
            'tahun'   => $tahun,
            'lengkap' => "{$tanggal} {$bulan} {$tahun}",
        ];
    }

    public static function addWorkingDaysParts($dateStr, int $workingDays = 10): array
    {
        if (empty($dateStr)) {
            return self::parseBagianTanggal(null);
        }
        try {
            $dt = new DateTimeImmutable((string) $dateStr);
        } catch (Throwable $e) {
            return self::parseBagianTanggal(null);
        }

        $added = 0;
        while ($added < $workingDays) {
            $dt = $dt->modify('+1 day');
            if ((int) $dt->format('N') <= 5) {
                $added++;
            }
        }

        return self::parseBagianTanggal($dt->format('Y-m-d'));
    }

    public static function formatAngka($val, int $decimals = 1): string
    {
        if ($val === null || $val === '') {
            return '';
        }
        return rtrim(rtrim(number_format((float) $val, $decimals, '.', ''), '0'), '.');
    }

    public static function resolveKodeProdi(array $header, array $mahasiswa = []): string
    {
        $kode = strtoupper(trim((string) ($header['program_studi_kode'] ?? $mahasiswa['program_studi_kode'] ?? '')));
        if ($kode !== '') {
            return $kode;
        }

        $nama = strtolower(trim((string) ($header['program_studi'] ?? $mahasiswa['program_studi'] ?? '')));
        if (str_contains($nama, 'multimedia') || str_contains($nama, 'tmd')) {
            return 'TMD';
        }
        if (str_contains($nama, 'jaringan') || str_contains($nama, 'tmj')) {
            return 'TMJ';
        }
        if (str_contains($nama, 'informatika') || str_contains($nama, 'ti')) {
            return 'TI';
        }

        return '';
    }

    /**
     * Render "TI / TMD / TMJ *" dengan mencoret prodi yang tidak sesuai.
     */
    public static function renderProdiChoices(array $header, array $mahasiswa = [], string $separator = ' / '): string
    {
        $kode = self::resolveKodeProdi($header, $mahasiswa);
        $choices = ['TI', 'TMD', 'TMJ'];

        if (!in_array($kode, $choices, true)) {
            $nama = trim((string) ($header['program_studi'] ?? $mahasiswa['program_studi'] ?? ''));
            if ($kode !== '') {
                return htmlspecialchars($kode . ($nama !== '' && $nama !== '-' ? ' (' . $nama . ')' : ''), ENT_QUOTES, 'UTF-8');
            }
            if ($nama !== '' && $nama !== '-') {
                return htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
            }
            return 'TI / TMD / TMJ <sup>*</sup>';
        }

        $parts = [];
        foreach ($choices as $c) {
            if ($c === $kode) {
                $parts[] = '<span>' . $c . '</span>';
            } else {
                $parts[] = '<span style="text-decoration: line-through;">' . $c . '</span>';
            }
        }

        return implode($separator, $parts) . ' <sup>*</sup>';
    }

    /**
     * Cek kelengkapan data F2 (Penilaian Proposal Skripsi).
     */
    public static function cekKelengkapanPenilaianProposal(?array $rekap, array $mahasiswa): array
    {
        $kurang = [];
        if ($rekap === null) {
            return ['lengkap' => false, 'kurang' => ['Hasil seminar proposal belum difinalisasi']];
        }

        $header   = $rekap['header'] ?? [];
        $kriteria = $rekap['kriteria'] ?? [];
        $dewan    = $rekap['dewan'] ?? [];

        if (!self::isFilled($mahasiswa['nama'] ?? $header['nama'] ?? null)) {
            $kurang[] = 'Nama mahasiswa';
        }
        if (!self::isFilled($mahasiswa['nim'] ?? $header['nim'] ?? null)) {
            $kurang[] = 'NIM mahasiswa';
        }
        if (!self::isFilled($header['judul_proposal'] ?? null)) {
            $kurang[] = 'Judul proposal';
        }
        if (!self::isFilled($header['tanggal'] ?? null)) {
            $kurang[] = 'Tanggal seminar proposal';
        }
        if (empty($kriteria)) {
            $kurang[] = 'Kriteria penilaian proposal';
        } else {
            foreach ($kriteria as $row) {
                if ($row['skor'] === null || $row['nilai'] === null) {
                    $kurang[] = 'Skor penilaian semua kriteria';
                    break;
                }
            }
        }
        if (empty($rekap['has_total']) || ($rekap['nilai_total'] ?? null) === null) {
            $kurang[] = 'Nilai total proposal';
        }
        if (!self::isFilled($dewan[0]['nama'] ?? null)) {
            $kurang[] = 'Ketua Sidang';
        }

        return ['lengkap' => empty($kurang), 'kurang' => $kurang];
    }

    /**
     * Cek kelengkapan data F3 (Berita Acara Proposal Skripsi).
     */
    public static function cekKelengkapanBeritaAcaraProposal(?array $rekap, array $mahasiswa): array
    {
        $kurang = [];
        if ($rekap === null) {
            return ['lengkap' => false, 'kurang' => ['Hasil seminar proposal belum difinalisasi']];
        }

        $header = $rekap['header'] ?? [];
        $dewan  = $rekap['dewan'] ?? [];

        if (!self::isFilled($header['waktu_finalisasi'] ?? null) || !self::isFilled($header['hasil'] ?? null)) {
            $kurang[] = 'Hasil seminar proposal belum difinalisasi';
        }
        if (!self::isFilled($mahasiswa['nama'] ?? $header['nama'] ?? null)) {
            $kurang[] = 'Nama mahasiswa';
        }
        if (!self::isFilled($mahasiswa['nim'] ?? $header['nim'] ?? null)) {
            $kurang[] = 'NIM mahasiswa';
        }
        if (!self::isFilled($header['program_studi'] ?? $mahasiswa['program_studi'] ?? null)) {
            $kurang[] = 'Program studi';
        }
        if (!self::isFilled($header['judul_proposal'] ?? null)) {
            $kurang[] = 'Judul proposal';
        }
        if (!self::isFilled($header['tanggal'] ?? null)) {
            $kurang[] = 'Tanggal seminar proposal';
        }
        if (!self::isFilled($dewan[0]['nama'] ?? null)) {
            $kurang[] = 'Ketua / Penguji 1';
        }
        if (!self::isFilled($dewan[1]['nama'] ?? null)) {
            $kurang[] = 'Penguji 2';
        }
        if (!self::isFilled($dewan[2]['nama'] ?? null)) {
            $kurang[] = 'Penguji 3';
        }
        foreach ([0, 1, 2] as $index) {
            if (empty($dewan[$index]['approved'])) {
                $kurang[] = 'Approval berita acara Penguji ' . ($index + 1);
            }
        }
        if (!self::isFilled($dewan[3]['nama'] ?? null)) {
            $kurang[] = 'Pembimbing';
        }

        return ['lengkap' => empty($kurang), 'kurang' => $kurang];
    }

    /**
     * Cek kelengkapan data F5 (Berita Acara Sidang Skripsi).
     */
    public static function cekKelengkapanBeritaAcaraSkripsi(?array $rekap, array $mahasiswa): array
    {
        $kurang = [];
        if ($rekap === null) {
            return ['lengkap' => false, 'kurang' => ['Hasil sidang skripsi belum difinalisasi']];
        }

        $header = $rekap['header'] ?? [];
        $dewan  = $rekap['dewan'] ?? [];

        if (!self::isFilled($header['waktu_finalisasi'] ?? null) || !self::isFilled($header['hasil'] ?? null)) {
            $kurang[] = 'Hasil sidang skripsi belum difinalisasi';
        }
        if (!self::isFilled($mahasiswa['nama'] ?? $header['nama'] ?? null)) {
            $kurang[] = 'Nama mahasiswa';
        }
        if (!self::isFilled($mahasiswa['nim'] ?? $header['nim'] ?? null)) {
            $kurang[] = 'NIM mahasiswa';
        }
        if (!self::isFilled($header['program_studi'] ?? $mahasiswa['program_studi'] ?? null)) {
            $kurang[] = 'Program studi';
        }
        if (!self::isFilled($header['judul_skripsi'] ?? null)) {
            $kurang[] = 'Judul skripsi';
        }
        if (!self::isFilled($header['tanggal'] ?? null)) {
            $kurang[] = 'Tanggal sidang skripsi';
        }
        if (!self::isFilled($dewan[0]['nama'] ?? null)) {
            $kurang[] = 'Ketua / Penguji 1';
        }
        if (!self::isFilled($dewan[1]['nama'] ?? null)) {
            $kurang[] = 'Penguji 2';
        }
        if (!self::isFilled($dewan[2]['nama'] ?? null)) {
            $kurang[] = 'Penguji 3';
        }
        if (!self::isFilled($dewan[3]['nama'] ?? null)) {
            $kurang[] = 'Pembimbing';
        }

        return ['lengkap' => empty($kurang), 'kurang' => $kurang];
    }

    /**
     * Cek kelengkapan data F8 (Rekapitulasi Nilai Sidang Skripsi).
     */
    public static function cekKelengkapanRekapNilaiSkripsi(?array $rekap, array $mahasiswa): array
    {
        $kurang = [];
        if ($rekap === null) {
            return ['lengkap' => false, 'kurang' => ['Hasil sidang skripsi belum difinalisasi']];
        }

        $header = $rekap['header'] ?? [];
        $np     = $rekap['nilai_penguji'] ?? [];
        $nb     = $rekap['nilai_pembimbing'] ?? null;
        $ns     = $rekap['nilai_akhir'] ?? null;
        $grade  = $rekap['grade'] ?? [];
        $dewan  = $rekap['dewan'] ?? [];

        if (!self::isFilled($mahasiswa['nama'] ?? $header['nama'] ?? null)) {
            $kurang[] = 'Nama mahasiswa';
        }
        if (!self::isFilled($mahasiswa['nim'] ?? $header['nim'] ?? null)) {
            $kurang[] = 'NIM mahasiswa';
        }
        if (!self::isFilled($header['program_studi'] ?? $mahasiswa['program_studi'] ?? null)) {
            $kurang[] = 'Program studi';
        }
        if (!self::isFilled($header['judul_skripsi'] ?? null)) {
            $kurang[] = 'Judul skripsi';
        }
        if (!self::isFilled($header['tanggal'] ?? null)) {
            $kurang[] = 'Tanggal sidang';
        }
        if (!self::isFilled($dewan[0]['nama'] ?? null)) {
            $kurang[] = 'Ketua Sidang';
        }
        if (!self::isFilled($dewan[3]['nama'] ?? null)) {
            $kurang[] = 'Pembimbing';
        }
        if (($np['penguji_1'] ?? null) === null || ($np['penguji_2'] ?? null) === null || ($np['penguji_3'] ?? null) === null || ($np['nrp'] ?? null) === null) {
            $kurang[] = 'Nilai seluruh penguji (1, 2, 3) dan NRP';
        }
        if ($nb === null) {
            $kurang[] = 'Nilai pembimbing (NRB)';
        }
        if ($ns === null || !self::isFilled($grade['angka_mutu'] ?? null) || !self::isFilled($grade['huruf_mutu'] ?? null)) {
            $kurang[] = 'Nilai akhir, angka mutu, dan huruf mutu';
        }

        return ['lengkap' => empty($kurang), 'kurang' => $kurang];
    }

    /**
     * Cek kelengkapan data F9 (Surat Keputusan Sidang Skripsi).
     */
    public static function cekKelengkapanSuratKeputusanSkripsi(?array $rekap, array $mahasiswa): array
    {
        $kurang = [];
        if ($rekap === null) {
            return ['lengkap' => false, 'kurang' => ['Hasil sidang skripsi belum difinalisasi']];
        }

        $header = $rekap['header'] ?? [];
        $ns     = $rekap['nilai_akhir'] ?? null;
        $grade  = $rekap['grade'] ?? [];
        $dewan  = $rekap['dewan'] ?? [];

        if (!self::isFilled($mahasiswa['nama'] ?? $header['nama'] ?? null)) {
            $kurang[] = 'Nama mahasiswa';
        }
        if (!self::isFilled($mahasiswa['nim'] ?? $header['nim'] ?? null)) {
            $kurang[] = 'NIM mahasiswa';
        }
        if (!self::isFilled($header['judul_skripsi'] ?? null)) {
            $kurang[] = 'Judul skripsi';
        }
        if (!self::isFilled($header['tanggal'] ?? null)) {
            $kurang[] = 'Tanggal sidang';
        }
        if (!self::isFilled($header['hasil'] ?? null)) {
            $kurang[] = 'Status kelulusan sidang';
        }
        if ($ns === null || !self::isFilled($grade['huruf_mutu'] ?? null)) {
            $kurang[] = 'Nilai akhir dan huruf mutu';
        }
        if (!self::isFilled($dewan[0]['nama'] ?? null)) {
            $kurang[] = 'Ketua Sidang';
        }

        return ['lengkap' => empty($kurang), 'kurang' => $kurang];
    }

    /**
     * Cek kelengkapan data F11 (Lembar Tanda Bukti Revisi Skripsi).
     */
    public static function cekKelengkapanTandaBuktiRevisiSkripsi(?array $rekap, array $mahasiswa): array
    {
        $kurang = [];
        if ($rekap === null) {
            return ['lengkap' => false, 'kurang' => ['Hasil sidang skripsi belum difinalisasi']];
        }

        $header      = $rekap['header'] ?? [];
        $dewan       = $rekap['dewan'] ?? [];
        $persetujuan = $rekap['persetujuan_revisi'] ?? ['semua_diterima' => false];
        $hasil       = strtolower(trim((string) ($header['hasil'] ?? '')));

        if (!self::isFilled($mahasiswa['nama'] ?? $header['nama'] ?? null)) {
            $kurang[] = 'Nama mahasiswa';
        }
        if (!self::isFilled($mahasiswa['nim'] ?? $header['nim'] ?? null)) {
            $kurang[] = 'NIM mahasiswa';
        }
        if (!self::isFilled($header['program_studi'] ?? $mahasiswa['program_studi'] ?? null)) {
            $kurang[] = 'Program studi';
        }
        if (!self::isFilled($header['judul_skripsi'] ?? null)) {
            $kurang[] = 'Judul skripsi';
        }
        if (!self::isFilled($dewan[3]['nama'] ?? null)) {
            $kurang[] = 'Pembimbing 1';
        }
        if (!self::isFilled($dewan[0]['nama'] ?? null)) {
            $kurang[] = 'Penguji 1';
        }
        if (!self::isFilled($dewan[1]['nama'] ?? null)) {
            $kurang[] = 'Penguji 2';
        }
        if (!self::isFilled($dewan[2]['nama'] ?? null)) {
            $kurang[] = 'Penguji 3';
        }

        if ($hasil === 'lulus_revisi') {
            if (empty($persetujuan['semua_diterima'])) {
                $kurang[] = 'Persetujuan revisi dari Pembimbing dan seluruh Penguji (1, 2, 3)';
            }
        } elseif (!in_array($hasil, ['lulus', 'diterima'], true)) {
            $kurang[] = 'Status kelulusan sidang skripsi';
        }

        return ['lengkap' => empty($kurang), 'kurang' => $kurang];
    }

    public static function getProposalDokumenList(): array
    {
        return [
            [
                'key'   => 'penilaian_proposal',
                'label' => 'Penilaian Proposal Skripsi',
                'param' => 'penilaian-proposal',
                'view'  => 'views/mahasiswa/dokumen/penilaian_proposal.php',
            ],
            [
                'key'   => 'berita_acara',
                'label' => 'Berita Acara Proposal',
                'param' => 'berita-acara',
                'view'  => 'views/mahasiswa/dokumen/berita_acara_proposal.php',
            ],
        ];
    }

    public static function getSkripsiDokumenList(): array
    {
        return [
            [
                'key'   => 'berita_acara',
                'label' => 'Berita Acara Sidang',
                'param' => 'berita-acara',
                'view'  => 'views/mahasiswa/dokumen/berita_acara_skripsi.php',
            ],
            [
                'key'   => 'rekapitulasi_nilai',
                'label' => 'Rekapitulasi Nilai',
                'param' => 'rekapitulasi-nilai',
                'view'  => 'views/mahasiswa/dokumen/rekapitulasi_nilai_skripsi.php',
            ],
            [
                'key'   => 'surat_keputusan',
                'label' => 'Surat Keputusan',
                'param' => 'surat-keputusan',
                'view'  => 'views/mahasiswa/dokumen/surat_keputusan_skripsi.php',
            ],
            [
                'key'   => 'tanda_bukti_revisi',
                'label' => 'Tanda Bukti Revisi',
                'param' => 'tanda-bukti-revisi',
                'view'  => 'views/mahasiswa/dokumen/tanda_bukti_revisi_skripsi.php',
            ],
        ];
    }

    public static function evaluateProposalDokumen(?array $rekap, array $mahasiswa = []): array
    {
        $mhs = !empty($mahasiswa) ? $mahasiswa : ($rekap['header'] ?? []);
        return [
            'penilaian_proposal' => self::cekKelengkapanPenilaianProposal($rekap, $mhs),
            'berita_acara'       => self::cekKelengkapanBeritaAcaraProposal($rekap, $mhs),
        ];
    }

    public static function evaluateSkripsiDokumen(?array $rekap, array $mahasiswa = []): array
    {
        $mhs = !empty($mahasiswa) ? $mahasiswa : ($rekap['header'] ?? []);
        return [
            'berita_acara'       => self::cekKelengkapanBeritaAcaraSkripsi($rekap, $mhs),
            'rekapitulasi_nilai' => self::cekKelengkapanRekapNilaiSkripsi($rekap, $mhs),
            'surat_keputusan'    => self::cekKelengkapanSuratKeputusanSkripsi($rekap, $mhs),
            'tanda_bukti_revisi' => self::cekKelengkapanTandaBuktiRevisiSkripsi($rekap, $mhs),
        ];
    }

    /**
     * Render tombol download dokumen yang seragam untuk semua role.
     * Tombol terlihat jelas dapat di-download (ikon download + label Download ...),
     * dan otomatis disabled dengan tooltip kekurangan jika data belum lengkap.
     */
    public static function renderDownloadButtons(array $dokumenList, array $dokumenStatus, string $baseUrl, bool $small = false): string
    {
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $sizeClass = $small ? 'btn-sm px-2 py-1' : 'px-3 py-2';
        $fontSize  = $small ? '0.8rem' : '0.85rem';
        $sep       = str_contains($baseUrl, '?') ? '&' : '?';

        $html = '';
        foreach ($dokumenList as $doc) {
            $key     = $doc['key'];
            $label   = $doc['label'];
            $param   = $doc['param'];
            $st      = $dokumenStatus[$key] ?? ['lengkap' => false, 'kurang' => ['Data belum lengkap']];
            $lengkap = !empty($st['lengkap']);
            $tooltip = $lengkap
                ? 'Download / Cetak ' . $label
                : 'Data belum lengkap: ' . implode(', ', $st['kurang'] ?? []);

            if ($lengkap) {
                $href = $baseUrl . $sep . 'cetak=' . rawurlencode($param);
                $html .= '<a href="' . $e($href) . '"'
                    . ' target="_blank" rel="noopener noreferrer"'
                    . ' title="' . $e($tooltip) . '"'
                    . ' class="btn text-white fw-semibold ' . $sizeClass . ' rounded-3 d-inline-flex align-items-center gap-2"'
                    . ' style="background-color: #004684; font-size: ' . $fontSize . ';">'
                    . '<i class="bi bi-download"></i>'
                    . '<span>Download ' . $e($label) . '</span>'
                    . '</a>';
            } else {
                $html .= '<button type="button"'
                    . ' title="' . $e($tooltip) . '"'
                    . ' class="btn text-white fw-semibold ' . $sizeClass . ' rounded-3 d-inline-flex align-items-center gap-2 opacity-50"'
                    . ' style="background-color: #004684; font-size: ' . $fontSize . '; cursor: not-allowed;"'
                    . ' disabled>'
                    . '<i class="bi bi-download"></i>'
                    . '<span>Download ' . $e($label) . '</span>'
                    . '</button>';
            }
        }

        return $html;
    }
}
