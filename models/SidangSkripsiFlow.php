<?php

class SidangSkripsiFlow
{
    public static function tahunPengajuanSql($alias)
    {
        return "(SELECT pa.tahun_ajaran FROM periode_akademik pa
                  WHERE DATE($alias.tanggal_pengajuan) BETWEEN pa.tanggal_mulai AND pa.tanggal_selesai
                  ORDER BY pa.tanggal_mulai DESC, pa.id DESC LIMIT 1)";
    }

    public static function tahapPengajuanSql($alias)
    {
        $jadwal = "(SELECT s_tahap.id FROM sidang s_tahap
                     JOIN peserta_sidang ps_tahap ON ps_tahap.sidang_id = s_tahap.id
                    WHERE ps_tahap.mahasiswa_id = $alias.mahasiswa_id
                      AND s_tahap.jenis_sidang IN ('skripsi', 'sidang_skripsi')
                      AND s_tahap.status <> 'dibatalkan'
                      AND (s_tahap.pendaftaran_sidang_id = $alias.id OR (
                          $alias.tanggal_pengajuan <= COALESCE(s_tahap.waktu_finalisasi,
                              TIMESTAMP(s_tahap.tanggal, s_tahap.jam_selesai))
                          AND NOT EXISTS (
                              SELECT 1 FROM pendaftaran_sidang berikut
                               WHERE berikut.mahasiswa_id = $alias.mahasiswa_id
                                 AND berikut.jenis_sidang = 'skripsi'
                                 AND berikut.status <> 'ditolak' AND berikut.id > $alias.id
                                 AND berikut.tanggal_pengajuan <= COALESCE(s_tahap.waktu_finalisasi,
                                     TIMESTAMP(s_tahap.tanggal, s_tahap.jam_selesai))
                          )))
                    ORDER BY s_tahap.tanggal, s_tahap.id LIMIT 1)";
        $tahunPengajuan = self::tahunPengajuanSql($alias);
        $tahun = "COALESCE(
            (SELECT pa_jadwal.tahun_ajaran FROM sidang s_jadwal
              JOIN periode_akademik pa_jadwal ON pa_jadwal.id = s_jadwal.periode_akademik_id
             WHERE s_jadwal.id = $jadwal),
            CASE WHEN $alias.status IN ('menunggu', 'diajukan')
                       AND $alias.id = (SELECT MAX(terbaru.id) FROM pendaftaran_sidang terbaru
                                         WHERE terbaru.mahasiswa_id = $alias.mahasiswa_id
                                           AND terbaru.jenis_sidang = 'skripsi')
                 THEN (SELECT pa_sekarang.tahun_ajaran FROM periode_akademik pa_sekarang
                        WHERE CURRENT_DATE BETWEEN pa_sekarang.tanggal_mulai AND pa_sekarang.tanggal_selesai
                        ORDER BY pa_sekarang.tanggal_mulai DESC, pa_sekarang.id DESC LIMIT 1)
                 ELSE $tahunPengajuan END)";
        return "(CASE WHEN $tahun IS NULL THEN NULL ELSE 1 + (
            SELECT COUNT(*) FROM peserta_sidang ps_sebelum
              JOIN sidang s_sebelum ON s_sebelum.id = ps_sebelum.sidang_id
              JOIN periode_akademik pa_sebelum ON pa_sebelum.id = s_sebelum.periode_akademik_id
             WHERE ps_sebelum.mahasiswa_id = $alias.mahasiswa_id
               AND s_sebelum.jenis_sidang IN ('skripsi', 'sidang_skripsi')
               AND s_sebelum.status <> 'dibatalkan'
               AND pa_sebelum.tahun_ajaran = $tahun
               AND (s_sebelum.tanggal < COALESCE(
                       (SELECT target.tanggal FROM sidang target WHERE target.id = $jadwal),
                       DATE($alias.tanggal_pengajuan))
                    OR (s_sebelum.tanggal = COALESCE(
                           (SELECT target.tanggal FROM sidang target WHERE target.id = $jadwal),
                           DATE($alias.tanggal_pengajuan))
                        AND ($jadwal IS NULL OR s_sebelum.id < $jadwal)))
        ) END)";
    }

    public static function belumDijadwalkanSql($alias)
    {
        return "NOT EXISTS (
            SELECT 1 FROM peserta_sidang peserta
            JOIN sidang jadwal ON jadwal.id = peserta.sidang_id
            WHERE peserta.mahasiswa_id = $alias.mahasiswa_id
              AND jadwal.jenis_sidang IN ('skripsi', 'sidang_skripsi') AND jadwal.status <> 'dibatalkan'
              AND (jadwal.pendaftaran_sidang_id = $alias.id
                   OR $alias.tanggal_pengajuan <= COALESCE(jadwal.waktu_finalisasi,
                       TIMESTAMP(jadwal.tanggal, jadwal.jam_selesai)))
        )";
    }
}
