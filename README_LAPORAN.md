<div align="center">

# SIDANG
### Sistem Informasi Pengelolaan Seminar Proposal dan Sidang Skripsi

<img src="assets/img/logoTIK.png" alt="SIDANG Logo" width="180"/>

<br>
<br>

[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Phinx](https://img.shields.io/badge/Phinx-Migrations-004684?style=for-the-badge)](https://phinx.org/)
[![GitHub](https://img.shields.io/badge/GitHub-Repository-181717?style=for-the-badge&logo=github)](https://github.com/mhmdjefr/sidang)
[![PBL](https://img.shields.io/badge/PBL-JTIK_PNJ-success?style=for-the-badge)](#)

**Project-Based Learning (PBL) — Jurusan Teknik Informatika dan Komputer, Politeknik Negeri Jakarta**

**By Tim Pengembang SIDANG — JTIK PNJ**

</div>

---

## 📋 Daftar Isi

- [Tentang Proyek](#-tentang-proyek)
- [Fitur Unggulan](#-fitur-unggulan)
- [Demo & Screenshot](#-demo--screenshot)
- [Teknologi](#-teknologi)
- [Arsitektur Sistem](#-arsitektur-sistem)
- [Instalasi & Setup](#-instalasi--setup)
- [Penggunaan](#-penggunaan)
- [API & Route Documentation](#-api--route-documentation)
- [Testing](#-testing)
- [Tim Developer](#-tim-developer)
- [Lisensi](#-lisensi)

---

## 👥 Tim Developer

| Nama | Peran | GitHub |
|------|-------|--------|
| **Muhammad Jeffri** | Full Stack Developer | [@mhmdjefr](https://github.com/mhmdjefr) |
| **Farrell Adriansyah** | Full Stack Developer | [@FarrellAdriansyah](https://github.com/FarrellAdriansyah) |
| **Bintang Putra Adryan** | Full Stack Developer | [@Shilycia](https://github.com/Shilycia) |
| **Rafid Ismail Dwithama** | Full Stack Developer | [@riv-lnx](https://github.com/riv-lnx) |
| **Izyan Faris** | UI/UX Designer & Frontend Developer | [@izyanfrs](https://github.com/izyanfrs) |

---

## 🎯 Tentang Proyek

### Latar Belakang

Pelaksanaan **Seminar Proposal (Sempro)** dan **Sidang Skripsi** di Jurusan Teknik Informatika dan Komputer (JTIK) Politeknik Negeri Jakarta melibatkan koordinasi berlapis antara mahasiswa, dosen pembimbing, dewan penguji, dan komite sidang. Pada proses konvensional, berbagai informasi krusial—seperti pengajuan topik/materi, pencatatan logbook bimbingan, verifikasi syarat minimal bimbingan, penjadwalan ruangan dan dosen penguji, penilaian rubrik berbobot, tindak lanjut revisi, hingga penyusunan dokumen berita acara resmi—sering tersebar di media terpisah. Hal ini menyulitkan pelacakan progres, memicu konfirmasi berulang, serta berisiko menimbulkan bentrok jadwal maupun ketidakkonsistenan dokumen akademik.

### Solusi yang Ditawarkan

**SIDANG** menjawab kebutuhan tersebut melalui satu platform web terintegrasi yang menghubungkan seluruh alur akademik dari **Mahasiswa → Dosen (Pembimbing & Penguji) → Komite / Superadmin**:

1. **Pengajuan Materi & Bimbingan Terstruktur** — Mendukung pengajuan judul/topik penelitian (baik individu maupun kelompok dengan mekanisme undangan & konfirmasi anggota), pemilihan topik dosen, pembagian dosen pembimbing per mahasiswa beserta kuota bimbingan, jadwal bimbingan anti-bentrok, dan logbook perkembangan proposal maupun skripsi.
2. **Validasi Kelayakan & Penjadwalan Otomatis** — Mengevaluasi syarat minimal bimbingan (3 kali untuk proposal dan 10 kali untuk skripsi), persetujuan pembimbing, dan kelayakan tahap secara otomatis, lalu menjadwalkan ruangan serta 3 dosen penguji dengan validasi anti-bentrok lokasi, penguji, dan rentang periode akademik di tingkat basis data.
3. **Penilaian Berbasis Rubrik & Penguncian Nilai** — Mengelola versi rubrik berbobot untuk Seminar Proposal (5 kriteria, total bobot 100%) dan Sidang Skripsi (12 kriteria dalam kategori *Tata Tulis Laporan*, *Keterampilan*, dan *Etika Kerja*), menghitung Nilai Rata-Rata Penguji (**NRP**), Nilai Pembimbing (**NB**), Nilai Akhir Skripsi (**NS** = `(2 × NRP + NB) / 3`), serta mengunci nilai pasca-submit dan finalisasi.
4. **Revisi, Dokumen Resmi (F2–F11) & Tata Kelola Akses** — Memantau catatan serta persetujuan revisi lintas pembimbing dan penguji, menyediakan cetak dokumen resmi PNJ (**F2, F3, F5, F8, F9, F11**) dengan validasi kelengkapan otomatis, dilengkapi notifikasi *in-app* + email SMTP, manajemen role dinamis (RBAC), dan *audit trail* `log_aktivitas`.

Pendekatan ini dirancang sebagai pendamping koordinasi: sistem memastikan data, syarat, dan dokumentasi rapi serta tervalidasi, sementara keputusan akademik tetap berada pada mahasiswa, dosen, dan komite.

### Tujuan Proyek

- 🎯 **Tujuan Utama**: Mendigitalisasi seluruh siklus pengelolaan bimbingan, seminar proposal, sidang skripsi, penilaian rubrik, pemantauan revisi, dan penerbitan dokumen resmi sidang pada JTIK Politeknik Negeri Jakarta.
- 📊 **Target Pengguna**: Mahasiswa JTIK PNJ (Program Studi TI, TMD, TMJ), Dosen (Pembimbing dan/atau Penguji dalam satu akun terpadu), Komite Sidang, dan Superadmin.
- 💡 **Value Proposition**: Satu sistem MVC PHP murni yang memadukan aturan bisnis di level database (*stored procedures*, *functions*, *views*, dan *triggers*), RBAC dinamis per modul, notifikasi lintas peran (*in-app* & email SMTP), impor/ekspor Excel murni, serta generator dokumen resmi PNJ F2–F11 dalam satu alur yang saling terhubung.

---

## ✨ Fitur Unggulan

### Fitur Utama

| Fitur | Deskripsi | Keunggulan |
|----------|--------------|---------------|
| **Manajemen Akun, RBAC Dinamis & Audit Log** | Pengelolaan akun Mahasiswa, Dosen, Komite, dan Superadmin; impor/ekspor Excel (`.xlsx`, `.xls` SpreadsheetML, dan `.csv`), pengiriman *password sementara* otomatis via email, wajib ganti password saat login pertama, matriks izin role per modul, dan log aktivitas sistem | Otorisasi granular (`view`, `create`, `update`, `delete`) dengan hierarki `authority_level`, kebijakan password ketat (`PasswordPolicy` min. 12 karakter, huruf besar/kecil, angka, simbol), serta *audit trail* otomatis tiap aksi `POST` |
| **Pengajuan Materi & Bimbingan Proposal/Skripsi** | Pengajuan topik/judul individu atau kelompok (lengkap dengan undangan & konfirmasi anggota), usulan topik dosen, pembagian dosen pembimbing per mahasiswa (memperhatikan kuota), jadwal bimbingan, dan logbook + riwayat logbook | Validasi anti-bentrok jadwal bimbingan dosen (`sp_validasi_jadwal_bimbingan`) dan pemantauan syarat minimal bimbingan (3× proposal, 10× skripsi) secara otomatis melalui *SQL functions* & `v_kesiapan_sidang` |
| **Penjadwalan Seminar Proposal & Sidang Skripsi** | Persetujuan kelayakan dari pembimbing, verifikasi pengajuan oleh komite, serta penjadwalan tanggal, sesi jam, gedung/ruangan, dan dewan penguji (Ketua Sidang, Penguji 2, Penguji 3) untuk sidang tunggal maupun multi-peserta | Validasi bentrok jadwal penguji, bentrok penggunaan ruangan di jam yang tumpang tindih, dan validasi periode akademik langsung di level database (`sp_validasi_jadwal_sidang`, `sp_validasi_periode_sidang`) |
| **Penilaian Berbasis Rubrik & Finalisasi Nilai** | Pengelolaan versi rubrik Proposal (5 kriteria berbobot) dan Skripsi (12 kriteria: Tata Tulis, Keterampilan, Etika Kerja); input nilai oleh Pembimbing dan Penguji 1–3; rekap & finalisasi oleh Ketua Sidang | Perhitungan nilai terbobot *live* di antarmuka, penguncian nilai pasca-submit (`penilaian_skripsi_terkunci`), validasi rentang skor via `sp_validasi_penilaian`, serta rumus resmi `NS = (2 × NRP + NB) / 3` dengan konversi huruf mutu `A`–`E` |
| **Catatan Revisi & Cetak Dokumen Resmi (F2–F11)** | Pemberian & verifikasi persetujuan revisi proposal/skripsi dari pembimbing dan penguji (batas 10 hari kerja), serta pencetakan dokumen **F2** (Penilaian Proposal), **F3** (Berita Acara Proposal), **F5** (Berita Acara Sidang), **F8** (Rekapitulasi Nilai), **F9** (Surat Keputusan), dan **F11** (Tanda Bukti Revisi) | Pemeriksaan kelengkapan otomatis via `DokumenSidangHelper` — tombol unduh/cetak aktif otomatis hanya jika seluruh data penilaian, dewan penguji, dan persetujuan revisi terpenuhi |
| **Notifikasi Terintegrasi (In-App & Email SMTP)** | Pusat notifikasi lonceng di *topbar* dengan filter *Semua* / *Belum Dibaca* dan fitur *tandai semua dibaca* (`/notifikasi`), ditambah email HTML ber-template (logo TIK & header wave) via SMTP STARTTLS | Terhubung lintas peran untuk akun baru, verifikasi pengajuan pembahasan, pembagian pembimbing, jadwal bimbingan/sidang, hingga catatan revisi, lengkap dengan pencatatan log pengiriman di `storage/logs/email_notifikasi.log` |

### Fitur Tambahan

- **Dasbor Multi-Peran** — Ringkasan metrik, jadwal aktif, dan aktivitas terbaru khusus untuk Komite, Dosen Pembimbing, Dosen Penguji, dan Mahasiswa.
- **Satu Akun Dosen untuk Pembimbing & Penguji** — Dosen cukup memiliki satu role `dosen`; menu bimbingan, pengujian, penilaian, revisi, dan rekap menyesuaikan penugasan secara dinamis.
- **Manajemen Master Akademik & Lokasi** — Pengelolaan terpusat untuk Periode & Jadwal Kegiatan, Program Studi (`TI`, `TMD`, `TMJ`), Kelas Mahasiswa, Gedung, dan Ruangan melalui *base controller* `MasterAkademikController`.
- **Import & Export Excel Anti-Scientific Notation** — `ExcelHelper` menghasilkan `.xls` (SpreadsheetML XML) dan membaca `.xlsx`, `.xls` SpreadsheetML, serta `.csv` dengan format teks murni (`@`) sehingga NIM, NIP, dan nomor telepon tetap utuh.
- **Perhitungan Kompen Keterlambatan Skripsi** — View `v_kompen_skripsi` menghitung keterlambatan pemenuhan syarat skripsi terhadap `aturan_kompen` per periode akademik.
- **Landing Page Publik Informatif** — Halaman publik `/`, `/tentang`, dan `/fitur` responsif dengan *Design System* JTIK PNJ (`#004684`).
- **CLI Generator & Seeder Internal** — Skrip Composer (`makeMVC`, `makeModel`, `makeController`, `makeSeeder`, `seed`) untuk mempercepat pembuatan modul CRUD dan pengisian data demo.

---

## 📸 Demo & Screenshot

### Akses Aplikasi

| Layanan / Platform | Link |
|---|---|
| 🌐 Aplikasi Lokal (`composer serve`) | `http://localhost:5000` |
| 🌐 Aplikasi Lokal (XAMPP Apache) | `http://localhost/proyek/pbl1` |
| 🔐 Halaman Autentikasi | `http://localhost:5000/auth` |
| 💻 Repositori GitHub | https://github.com/mhmdjefr/sidang |

### Screenshot Aplikasi

> Simpan tangkapan layar aplikasi di folder `docs/screenshots/` agar langsung tampil saat laporan dibuka atau diekspor ke PDF.

<div align="center">
  <img src="docs/screenshots/homepage.png" alt="Landing Page SIDANG" width="800"/>
  <p><em>Landing Page — Halaman utama publik SIDANG (Politeknik Negeri Jakarta)</em></p>

  <img src="docs/screenshots/login.png" alt="Halaman Login" width="800"/>
  <p><em>Autentikasi — Halaman login terpadu (Email / NIM / NIP)</em></p>

  <img src="docs/screenshots/dasbor-komite.png" alt="Dasbor Komite" width="800"/>
  <p><em>Komite — Dasbor statistik, kegiatan aktif, dan daftar sidang terbaru</em></p>

  <img src="docs/screenshots/dasbor-mahasiswa.png" alt="Dasbor Mahasiswa" width="800"/>
  <p><em>Mahasiswa — Dasbor progres bimbingan, pengajuan materi, seminar, dan sidang</em></p>

  <img src="docs/screenshots/dasbor-dosen.png" alt="Dasbor Dosen" width="800"/>
  <p><em>Dosen — Dasbor pembimbing & penguji beserta daftar mahasiswa bimbingan</em></p>

  <img src="docs/screenshots/penilaian-rubrik.png" alt="Penilaian Rubrik" width="800"/>
  <p><em>Dosen Penguji/Pembimbing — Form penilaian berbasis rubrik berbobot</em></p>

  <img src="docs/screenshots/dokumen-sidang.png" alt="Dokumen Resmi Sidang" width="800"/>
  <p><em>Dokumen Resmi — Cetak Berita Acara, Rekapitulasi Nilai, SK, & Bukti Revisi (F2–F11)</em></p>
</div>

### Video Demo

📹 **[Link Video Demo](#)** _(opsional — tautan video presentasi/demo sistem)_

---

## 🛠️ Teknologi

### Tech Stack

#### Frontend
```
Templating   : Native PHP Views (Server-Side Rendering)
UI Library   : Bootstrap 5.3 + Bootstrap Icons 1.11 + Font Awesome 6.5
Styling      : Custom CSS (assets/css/style.css & landing.css) + Google Fonts (Poppins)
Interactivity: Vanilla JavaScript (Combobox pencarian, kalkulasi rubrik live, AJAX notifikasi)
Dokumen Cetak: HTML/CSS Print Layout Standar Formulir PNJ (F2, F3, F5, F8, F9, F11)
```

#### Backend
```
Runtime      : PHP 8.1+ (Ekstensi pdo_mysql, simplexml, openssl)
Architecture : Native PHP MVC (Custom Front Controller index.php + Loader)
Database     : MySQL / MariaDB (InnoDB, utf8mb4_unicode_ci)
DB Driver    : PHP PDO (Prepared Statements)
Migration    : Robmorgan Phinx (^0.16.12) — 41 file migrasi
Mailer       : Native SMTP STARTTLS Client (core/MailHelper.php & NotificationMailer.php)
Auth & Guard : PHP Session + PasswordPolicy + AccessControl (RBAC) + ActivityLogger
```

#### DevOps & Tools
```
Local Server : XAMPP (Apache + MySQL) / PHP Built-in Server (composer serve)
Package Mgr  : Composer (Dependency, Migration, Seeding, dan CLI Code Generator)
Version Ctrl : Git & GitHub
Testing      : PHP Lint (php -l) + Black-Box, End-to-End & Security Test Script (Excel)
```

### Alasan Pemilihan Teknologi

| Teknologi | Alasan Pemilihan |
|-----------|------------------|
| **Native PHP 8.1+ (Custom MVC)** | Memberikan kontrol penuh atas alur request-response, *front controller routing*, manajemen sesi, dan pemisahan arsitektur MVC tanpa *overhead* framework besar. |
| **MySQL (Views, Functions, Procedures, Triggers)** | Menjaga integritas data dan aturan akademik (anti-bentrok jadwal, minimal bimbingan, validasi skor rubrik, penguncian finalisasi) langsung di lapisan database. |
| **Phinx Migration** | Memastikan perubahan skema 49 tabel dan rutin SQL tersinkronisasi secara konsisten antar anggota tim melalui migrasi terversi (`composer migrate` / `rollback`). |
| **Bootstrap 5.3 + Vanilla JS** | Cepat dalam menyusun antarmuka responsif, konsisten dengan *Design System* JTIK PNJ (`#004684`), dan ringan tanpa proses *build* JavaScript kompleks. |
| **Custom MailHelper & ExcelHelper** | Mendukung pengiriman email HTML SMTP (inline image CID) dan impor `.xlsx`, Excel SpreadsheetML/CSV, serta ekspor SpreadsheetML dengan format teks murni untuk NIM/NIP. |

### Dependencies Utama

```json
{
  "require-dev": {
    "robmorgan/phinx": "^0.16.12"
  },
  "scripts": {
    "serve": "php -S localhost:5000 index.php",
    "makeMVC": "php tools/make-mvc.php",
    "makeModel": "php tools/make-model.php",
    "makeController": "php tools/make-controller.php",
    "makeSeeder": "php tools/make-seeder.php",
    "seed": "php tools/seed.php",
    "migrate": "vendor/bin/phinx migrate",
    "rollback": "vendor/bin/phinx rollback",
    "rollbackAll": "vendor/bin/phinx rollback -t 0",
    "status": "vendor/bin/phinx status"
  }
}
```

---

## 🏗️ Arsitektur Sistem

### System Architecture

```
┌──────────────────────────  CLIENT (Browser / Bootstrap 5)  ───────────────────────────┐
│                                                                                       │
│  Publik (/ · /tentang · /fitur) → Auth (/auth · /auth/change-password · /auth/logout) │
│  ┌──────────────────┐  ┌──────────────────────────┐  ┌──────────────────────────┐     │
│  │    MAHASISWA     │  │   DOSEN (Pembimbing &    │  │   KOMITE & SUPERADMIN    │     │
│  │ Dasbor & Jadwal  │  │         Penguji)         │  │ Dasbor & Log Aktivitas   │     │
│  │ Pengajuan Materi │  │ Dasbor & Jadwal          │  │ Akun Mhs/Dosen/Komite    │     │
│  │ Bimbingan Prop/  │  │ Topik Dosen & Mhs Bimb.  │  │ Role & Matriks Akses     │     │
│  │   Skripsi        │  │ Bimbingan Prop/Skripsi   │  │ Master Akademik & Lokasi │     │
│  │ Rekap & Revisi   │  │ Pengajuan & Penilaian    │  │ Rubrik Proposal/Skripsi  │     │
│  │ Cetak F2–F11     │  │ Catatan Revisi & Rekap   │  │ Pembagian Bimbingan      │     │
│  │ Profil           │  │ Profil                   │  │ Seminar & Sidang         │     │
│  └──────────────────┘  └──────────────────────────┘  └──────────────────────────┘     │
└──────────────────────────────────────────┬────────────────────────────────────────────┘
                                           │ HTTP GET / POST + JSON (/notifikasi)
┌──────────────────────────────────────────▼────────────────────────────────────────────┐
│                         FRONT CONTROLLER (index.php)                                  │
│  Canonical URL Parser → First-Login Guard → AccessControl (RBAC) →                    │
│  ActivityLogger (Audit POST) → Controller Dispatch                                    │
└──────────────────────────────────────────┬────────────────────────────────────────────┘
                                           │
         ┌─────────────────────────────────┼─────────────────────────────────┐
         ▼                                 ▼                                 ▼
┌──────────────────┐             ┌──────────────────┐             ┌──────────────────┐
│   controllers/   │────────────▶│     models/      │             │      core/       │
│  61 Controller   │             │  35 Model PDO    │             │ AccessControl,   │
│  (Shared, Komite,│◀────────────│  (SQL & JOINs    │             │ ExcelHelper,     │
│   Dosen, Mhs)    │             │   lintas role)   │             │ DokumenSidang,   │
└────────┬─────────┘             └────────┬─────────┘             │ Mailer, Policy   │
         │                                │                       └────────┬─────────┘
         ▼                                ▼                                │
┌──────────────────┐             ┌────────────────────────┐                ▼
│      views/      │             │   MySQL (pbl_sidang)   │       ┌──────────────────┐
│ Layout, Landing, │             │ • 49 Tabel Aktif       │       │  SMTP Server     │
│ Role Views,      │             │ • 6 SQL Views          │       │  (STARTTLS Email │
│ Dokumen F2–F11   │             │ • 5 Stored Functions   │       │   Notifikasi &   │
└──────────────────┘             │ • 6 Stored Procedures  │       │   Kredensial)    │
                                 │ • 37 Triggers          │       └──────────────────┘
                                 └────────────────────────┘
```

> **Arsitektur Modular:** Seluruh query SQL (termasuk `JOIN` dan transaksi) dipusatkan di `models/` sehingga satu model dapat dipakai ulang lintas peran (*shared models*). Akses setiap URL dijaga otomatis oleh `AccessControl` berdasarkan pemetaan tabel `role`, `role_akses`, dan `akses` di database.

### Database Schema

Skema `pbl_sidang` dibangun secara bertahap melalui **41 file migrasi Phinx** (49 tabel aktif, 6 views, 5 functions, 6 stored procedures, dan 37 triggers):

```
Akun, RBAC & Audit (8 tabel)
  akun                       -> id, username, email, password, tipe_profil(superadmin|komite|dosen|mahasiswa), status, password_must_change
  role                       -> id, nama, deskripsi, status, authority_level
  akun_role                  -> id, akun_id, role_id
  akses / modul_akses        -> katalog modul & permission (view|create|update|delete)
  role_akses                 -> matriks izin antara role_id dan akses_id
  log_aktivitas              -> id, akun_id, username, role, aktivitas, modul, deskripsi, method, url, ip_address, user_agent, created_at
  notifikasi_baca            -> pencatatan status baca notifikasi per akun_id & notif_key

Master Akademik & Lokasi (9 tabel)
  periode_akademik           -> id, tahun_ajaran, semester(ganjil|genap), tanggal_mulai, tanggal_selesai, status
  jurusan                    -> id, kode(TIK), nama
  program_studi              -> id, jurusan_id, kode(TI|TMJ|TMD), nama
  kelas                      -> id, program_studi_id, nama
  gedung / ruangan           -> master lokasi gedung & ruang pelaksanaan sidang
  jadwal_kegiatan            -> id, periode_akademik_id, nama, jenis_kegiatan, tanggal_mulai, tanggal_selesai, status
  aturan_tahap               -> tahap(proposal|skripsi), minimal_bimbingan(3|10), jeda_bulan_setelah_proposal
  aturan_kompen              -> periode_akademik_id, batas_waktu, satuan_hari, kompen_per_satuan

Profil Pengguna (6 tabel)
  komite                     -> akun_id, nama
  dosen                      -> id, akun_id, nip, nama, kuota_bimbingan
  mahasiswa                  -> id, akun_id, nim, nama, program_studi_id, kelas_id, angkatan, semester, status_mahasiswa
  data_pribadi_mahasiswa     -> mahasiswa_id, alamat, nomor_telepon, tanggal_lahir
  orang_tua / orang_tua_mahasiswa -> data wali/orang tua mahasiswa

Kelompok, Topik & Pembahasan (8 tabel)
  kelompok / anggota_kelompok -> pengelompokan penelitian & status_konfirmasi undangan anggota
  topik / topik_dosen / usulan_topik_dosen -> daftar topik penelitian & usulan topik dosen (approval komite)
  pembahasan / referensi_pembahasan -> judul, sub_judul, topik, dan referensi penelitian mahasiswa
  pilihan_dosen              -> preferensi dosen pembimbing yang diajukan mahasiswa

Pendaftaran & Bimbingan (9 tabel)
  pendaftaran / pendaftaran_pembahasan -> pengajuan pembahasan & status verifikasi komite
  pendaftaran_sidang         -> pendaftaran seminar proposal & sidang skripsi beserta percobaan_ke
  bimbingan_mahasiswa        -> penetapan dosen pembimbing per mahasiswa (menggantikan dosen_pembimbing_kelompok)
  jadwal_bimbingan           -> jadwal sesi bimbingan dosen (validasi bentrok via sp_validasi_jadwal_bimbingan)
  bimbingan                  -> catatan pertemuan bimbingan tahap proposal/skripsi & status
  logbook_mahasiswa / riwayat_logbook_mahasiswa -> logbook progres mahasiswa & histori perubahannya
  persetujuan_pembimbing     -> persetujuan pembimbing per (mahasiswa_id, tahap) untuk maju seminar/sidang

Rubrik, Sidang, Penilaian & Revisi (9 tabel)
  versi_kriteria / kriteria_nilai -> versi rubrik proposal/skripsi, bobot, batas_bawah, batas_atas, peran
  sidang                     -> jenis_sidang(proposal|skripsi), tanggal, jam_mulai, jam_selesai, lokasi, status, waktu_finalisasi
  peserta_sidang             -> mahasiswa_id, sidang_id, status_kehadiran, nilai_akhir, hasil(lulus|lulus_revisi|tidak_lulus)
  penguji_sidang             -> sidang_id, dosen_id, peran_penguji(ketua_penguji|anggota_1|anggota_2|pembimbing)
  penilaian_sidang           -> skor per peserta_sidang_id, penguji_sidang_id, kriteria_nilai_id
  penilaian_skripsi_terkunci -> penguncian nilai skripsi setelah disubmit oleh pembimbing/penguji
  riwayat_penilaian          -> histori audit perubahan penilaian sidang
  revisi                     -> catatan & status persetujuan revisi proposal/skripsi dari pembimbing dan penguji

SQL Views (6), Stored Functions (5) & Stored Procedures (6)
  Views      : v_fakta_penilaian · v_kesiapan_sidang · v_ketua_kelompok · v_kompen_skripsi · v_nilai_peserta · v_validasi_nilai_akhir
  Functions  : fn_bimbingan_selesai · fn_disetujui_pembimbing · fn_sidang_final · fn_tanggal_layak_skripsi · fn_tanggal_syarat_terpenuhi
  Procedures : sp_buka_pendaftaran_skripsi · sp_finalisasi_sidang · sp_validasi_jadwal_bimbingan · sp_validasi_jadwal_sidang · sp_validasi_penilaian · sp_validasi_periode_sidang
```

### Folder Structure

```
pbl1/
├── index.php                       # Front controller, router, RBAC & activity logging
├── composer.json                   # Dependensi Phinx & perintah pintasan (scripts)
├── phinx.php                       # Konfigurasi migrasi database Phinx
├── pbl_sidang.sql                  # SQL dump referensi basis data
├── Test_Script_PBL_Sidang.xlsx     # Dokumen skenario uji sistem (8 sheet)
├── config/
│   ├── database.php                # Koneksi PDO MySQL (mendukung override database.local.php)
│   └── img/                        # Aset logo konfigurasi
├── core/
│   ├── Loader.php                  # Pemanggil model & view dari controller
│   ├── AccessControl.php           # Otorisasi RBAC dinamis & penyaring menu sidebar
│   ├── ActivityLogger.php          # Pencatatan audit trail ke tabel log_aktivitas
│   ├── DokumenSidangHelper.php     # Validasi kelengkapan & tombol cetak dokumen F2–F11
│   ├── ExcelHelper.php             # Export & template Excel (.xls SpreadsheetML); import .xlsx, .xls XML, dan CSV
│   ├── MailHelper.php              # SMTP STARTTLS client & template email HTML inline-CID
│   ├── NotificationMailer.php      # Pengirim notifikasi email lintas peristiwa akademik
│   ├── CredentialHelper.php        # Generator password sementara akun baru
│   ├── PasswordPolicy.php          # Validasi kebijakan password (min. 12 karakter)
│   ├── MasterAkademikController.php# Base controller abstrak modul master akademik & lokasi
│   └── Seeder.php                  # Base class untuk database seeder
├── controllers/
│   ├── Auth.php · Landing.php · Tentang.php · Fitur.php · Notifikasi.php  (5 shared)
│   ├── komite/                     # 23 controller (Dasbor, Akun, Role, Master, Rubrik, Seminar, Sidang)
│   ├── dosen/                      # 23 controller (Pembimbing & Penguji: Dasbor, Jadwal, Bimbingan, Nilai, Revisi, Rekap)
│   └── mahasiswa/                  # 10 controller (Dasbor, Jadwal, PengajuanMateri, Bimbingan, Rekap, Revisi, Profile)
├── models/                         # 35 model PDO (berbagi pakai lintas role)
├── views/
│   ├── layout/                     # header.php, sidebar.php, footer.php, menu.php, config.php
│   ├── landing/                    # Beranda, Tentang, Fitur + partials/
│   ├── auth/                       # Login & form wajib ganti password
│   ├── errors/                     # Halaman 403, under-construction (404), dan crash (500)
│   ├── komite/                     # Tampilan modul komite & superadmin
│   ├── dosen/                      # Tampilan modul dosen pembimbing & penguji
│   └── mahasiswa/                  # Tampilan modul mahasiswa & dokumen cetak F2–F11 (views/mahasiswa/dokumen/)
├── assets/
│   ├── css/                        # style.css & landing.css
│   └── img/                        # logoPNJ.png, logoTIK.png, email-wave.png, foto hero
├── db/
│   └── migrations/                 # 41 file migrasi Phinx (tabel, views, functions, procedures, triggers)
├── database/
│   └── seeders/                    # DatabaseSeeder + 9 grup seeder data awal/demo
├── tools/                          # CLI generator (make-mvc, make-model, make-controller, make-seeder, seed)
├── docs/                           # Dokumentasi MVC (01–08) & design-system.md
├── storage/                        # Log pengiriman email (storage/logs/email_notifikasi.log)
└── README_LAPORAN.md               # Dokumentasi laporan sistem
```

---

## ⚙️ Instalasi & Setup

### Prerequisites

Pastikan Anda telah menginstall:
- **PHP** (v8.1 atau lebih tinggi, dengan ekstensi `pdo_mysql`, `simplexml`, dan `openssl`)
- **Composer**
- **MySQL / MariaDB** (disarankan menggunakan XAMPP)
- **Git**

### Langkah Instalasi

#### 1️⃣ Clone Repository

```bash
git clone https://github.com/mhmdjefr/sidang.git
cd sidang
```

#### 2️⃣ Install Dependensi (Composer & Phinx)

```bash
composer install
```

#### 3️⃣ Buat Database & Jalankan Migrasi + Seeder

Pastikan MySQL berjalan, lalu buat database kosong bernama `pbl_sidang`:

```sql
CREATE DATABASE pbl_sidang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Jika kredensial MySQL lokal berbeda dari default (`localhost`, user `root`, password kosong), buat file `config/database.local.php` (tidak ikut ter-commit ke Git):

```php
<?php
return [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'pbl_sidang',
    'user' => 'root',
    'pass' => '',
];
```

Jalankan migrasi struktur database dan pengisian data awal/demo:

```bash
composer migrate
composer seed
```

> **Catatan Windows / XAMPP:** Jalankan seluruh perintah `composer ...` dari PowerShell / CMD Windows dengan PHP XAMPP (`C:\xampp\php`) pada `PATH` agar ekstensi `pdo_mysql` aktif dan dapat menjangkau MySQL XAMPP.

#### 4️⃣ Setup Environment Variables (Opsional — untuk Email SMTP)

Buat file `.env` pada direktori *root* proyek apabila ingin mengaktifkan pengiriman email notifikasi & kredensial akun otomatis:

```env
# Konfigurasi SMTP Email Notifikasi (default Gmail STARTTLS)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=email-anda@gmail.com
MAIL_PASSWORD=app-password-anda
MAIL_FROM_ADDRESS=email-anda@gmail.com
MAIL_FROM_NAME="Portal Sidang Akademik"
```

---

## 🚀 Penggunaan

### Menjalankan Aplikasi

```bash
# Development server (berjalan di http://localhost:5000)
composer serve

# Cek status migrasi database
composer status

# Migrasi & rollback database
composer migrate
composer rollback
composer rollbackAll

# Mengisi ulang data demo (seeders)
composer seed
```

Aplikasi juga dapat diakses langsung melalui Apache XAMPP (misalnya `http://localhost/proyek/pbl1`).

### Akun Demo

Berikut kredensial bawaan hasil `composer migrate` dan `composer seed`:

| Role | Email / Username / NIM / NIP | Password |
|------|------------------------------|----------|
| **Superadmin** | `superadmin@sidang.pnj.ac.id` / `superadmin` | `SuperAdmin#2026` |
| **Komite (Admin TIK)** | `admin@sidang.com` / `admin` | `admin123` |
| **Dosen (Pembimbing & Penguji)** | `demo.dosen001@example.invalid` / NIP `20390144503122011` | `Demo123!` |
| **Mahasiswa** | `demo.mhs2507411001@example.invalid` / NIM `2507411001` | `Demo123!` |

> Akun mahasiswa/dosen baru yang ditambahkan melalui panel Komite menerima password sementara acak via email dan wajib menggantinya di `/auth/change-password` pada saat login pertama.

### User Guide

#### Untuk Mahasiswa

1. **Login** di `/auth` menggunakan Email atau NIM.
2. Ajukan judul/topik di **Pengajuan Materi** (`/mahasiswa/pengajuan-materi`) secara individu maupun kelompok (kirim/terima undangan anggota dan pilih usulan dosen/topik).
3. Catat perkembangan pada **Bimbingan Proposal** (minimal 3× selesai) dan **Bimbingan Skripsi** (minimal 10× selesai) serta pantau jadwal di menu **Jadwal**.
4. Setelah seminar proposal atau sidang skripsi difinalisasi, buka **Rekap Hasil Proposal** / **Rekap Hasil Skripsi** untuk melihat nilai, huruf mutu, dan mengunduh dokumen resmi (**F2, F3, F5, F8, F9, F11**).
5. Pantau catatan serta status persetujuan revisi pada menu **Revisi Proposal** dan **Revisi Skripsi**.

#### Untuk Dosen (Pembimbing & Penguji)

1. **Login** di `/auth` menggunakan Email atau NIP. Satu akun dosen langsung menampilkan menu peran pembimbing dan penguji sesuai penugasan.
2. Ajukan topik penelitian di **Topik Dosen**, pantau mahasiswa di **Mahasiswa Bimbingan**, kelola sesi di **Jadwal Pembimbing**, dan verifikasi logbook pada **Bimbingan Proposal** / **Bimbingan Skripsi**.
3. Setujui kelayakan mahasiswa maju seminar/sidang melalui **Pengajuan Seminar Proposal** dan **Pengajuan Sidang Skripsi**.
4. Lakukan input nilai rubrik di **Penilaian Proposal**, **Penilaian Skripsi (Pembimbing)**, dan **Penilaian Skripsi (Penguji)** (Ketua Sidang meninjau rekap dan memfinalisasi sidang).
5. Berikan serta setujui tindak lanjut pada menu **Catatan Revisi**, lalu tinjau hasil akhir di menu **Rekap Hasil**.

#### Untuk Komite & Superadmin

1. **Komite** mengelola akun **Mahasiswa** & **Dosen** (termasuk impor/ekspor Excel & generate akun), **Kegiatan**, **Master Akademik & Lokasi** (Gedung, Ruangan, Program Studi, Kelas), serta **Rubrik Proposal & Skripsi**.
2. Komite memverifikasi **Pengajuan Proposal**, **Approval Topik Dosen**, mengatur **Pembagian Bimbingan** per mahasiswa, memverifikasi **Pengajuan Seminar/Sidang**, dan menjadwalkan **Seminar** serta **Sidang** (ruangan, waktu, dan 3 penguji).
3. **Superadmin** mengelola **Manajemen Komite** (`/komite/akun-komite`), mengatur **Manajemen Role & Matriks Akses** (`/komite/role`), serta memantau **Log Aktivitas** (`/komite/log-aktivitas`).

---

## 📚 API & Route Documentation

### Base URL

```
PHP Built-in Server : http://localhost:5000
XAMPP Apache        : http://localhost/proyek/pbl1
```

### Endpoints

Seluruh permintaan diproses melalui *front controller* `index.php` dengan pola `/{role?}/{page-name}/{id?}/{action?}`. Aksi mutasi data (`store`, `update`, `delete`, `login`, `accept`, `reject`, `revision`, `import`, `generate-akun`, `finalize`, `status`, `preview`, `submit`) hanya menerima metode `POST` dan tercatat di `log_aktivitas`.

#### Publik & Autentikasi

```http
GET    /                                          # Landing page publik (Beranda)
GET    /tentang                                   # Halaman Tentang SIDANG
GET    /fitur                                     # Halaman Fitur SIDANG
GET    /auth                                      # Halaman login
POST   /auth/login                                # Autentikasi (Email / NIM / NIP)
GET    /auth/change-password                      # Halaman wajib ganti password pertama kali
POST   /auth/change-password                      # Simpan password baru (sesuai PasswordPolicy)
GET    /auth/logout                               # Keluar sesi & hapus cookie session
```

#### Notifikasi (JSON API)

```http
GET    /notifikasi                                # Ambil daftar notifikasi & jumlah belum dibaca (JSON)
POST   /notifikasi/store                          # Tandai 1 notifikasi (action=read) atau semua (action=read_all) dibaca
```

#### Modul Komite & Superadmin

```http
GET    /komite                                    # Dasbor Komite (Superadmin redirect ke Log Aktivitas)
GET    /komite/mahasiswa                          # Daftar mahasiswa (+ /store, /{id}/update, /export, /template, /import, /generate-akun)
GET    /komite/dosen                              # Daftar dosen (+ /store, /{id}/update, /export, /template, /import, /generate-akun)
GET    /komite/akun-komite                        # Manajemen akun komite (Superadmin)
GET    /komite/role                               # Manajemen role, authority level & matriks akses modul
GET    /komite/log-aktivitas                      # Log audit aktivitas sistem (Superadmin)
GET    /komite/kegiatan                           # Manajemen jadwal kegiatan & periode akademik
GET    /komite/gedung                             # Master data gedung
GET    /komite/ruangan                            # Master data ruangan
GET    /komite/program-studi                      # Master data program studi (TI, TMD, TMJ)
GET    /komite/kelas                              # Master data kelas mahasiswa
GET    /komite/rubrik-proposal                    # Manajemen rubrik & bobot penilaian proposal
GET    /komite/rubrik-skripsi                     # Manajemen rubrik & bobot penilaian skripsi
GET    /komite/pendaftaran-pembahasan             # Verifikasi pengajuan proposal/materi (+ /{id}/accept, /{id}/reject)
GET    /komite/topik-dosen                        # Approval usulan topik dosen (+ /{id}/accept, /{id}/reject)
GET    /komite/pembahasan-skripsi                 # Data skripsi mahasiswa (+ recapProposal, recapSkripsi)
GET    /komite/pembagian-bimbingan                # Penetapan dosen pembimbing per mahasiswa
GET    /komite/bimbingan-proposal                 # Monitoring bimbingan proposal
GET    /komite/bimbingan-skripsi                  # Monitoring bimbingan skripsi
GET    /komite/pengajuan-seminar                  # Verifikasi & penjadwalan pengajuan seminar proposal
GET    /komite/seminar                            # Manajemen jadwal seminar proposal
GET    /komite/pengajuan-sidang                   # Verifikasi & penjadwalan pengajuan sidang skripsi
GET    /komite/sidang                             # Manajemen jadwal sidang skripsi
```

#### Modul Dosen (Pembimbing & Penguji)

```http
GET    /dosen/dasbor-pembimbing                   # Dasbor dosen sebagai pembimbing
GET    /dosen/dasbor-penguji                      # Dasbor dosen sebagai penguji
GET    /dosen/jadwal-pembimbing                   # Jadwal bimbingan & sidang (+ /store sesi bimbingan)
GET    /dosen/jadwal-penguji                      # Jadwal seminar & sidang penguji
GET    /dosen/topik-dosen                         # Pengelolaan usulan topik dosen (+ /store)
GET    /dosen/mahasiswa-bimbingan                 # Daftar & detail mahasiswa bimbingan (+ /{id}/accept)
GET    /dosen/bimbingan-proposal                  # Verifikasi logbook proposal (+ /{id}/accept, /{id}/revision)
GET    /dosen/bimbingan-skripsi                   # Verifikasi logbook skripsi (+ /{id}/accept, /{id}/revision)
GET    /dosen/pengajuan-seminar-proposal          # Persetujuan maju seminar proposal (+ /{id}/accept, /{id}/reject)
GET    /dosen/penilaian-proposal                  # Penilaian rubrik proposal (+ /{id}/detail, /{id}/recap, /store)
GET    /dosen/revisi-proposal-pembimbing          # Pemantauan revisi proposal (pembimbing)
GET    /dosen/revisi-proposal-penguji             # Catatan & persetujuan revisi proposal (penguji)
GET    /dosen/pengajuan-sidang-skripsi            # Persetujuan maju sidang skripsi (+ /{id}/accept, /{id}/reject)
GET    /dosen/penilaian-skripsi-pembimbing        # Penilaian rubrik skripsi pembimbing (+ /store, /{id}/finalize)
GET    /dosen/penilaian-skripsi-penguji           # Penilaian rubrik skripsi penguji (+ /{id}/recap, /{id}/finalize)
GET    /dosen/revisi-skripsi-pembimbing           # Catatan & persetujuan revisi skripsi (pembimbing)
GET    /dosen/revisi-skripsi-penguji              # Catatan & persetujuan revisi skripsi (penguji)
GET    /dosen/rekap-seminar-proposal              # Rekap hasil seminar proposal (pembimbing)
GET    /dosen/rekap-sidang-skripsi                # Rekap hasil sidang skripsi (pembimbing)
GET    /dosen/rekap-seminar-proposal-penguji      # Rekap hasil seminar proposal (penguji)
GET    /dosen/rekap-sidang-skripsi-penguji        # Rekap hasil sidang skripsi (penguji)
GET    /dosen/profile                             # Profil & ubah kata sandi dosen
```

#### Modul Mahasiswa

```http
GET    /mahasiswa                                 # Dasbor progres tugas akhir mahasiswa
GET    /mahasiswa/jadwal                          # Jadwal kegiatan, bimbingan, seminar & sidang
GET    /mahasiswa/pengajuan-materi                # Pengajuan judul/topik (+ /preview, /submit, /respon-undangan)
GET    /mahasiswa/bimbingan-proposal              # Pencatatan logbook bimbingan proposal (+ /store)
GET    /mahasiswa/bimbingan-skripsi               # Pencatatan logbook bimbingan skripsi (+ /store)
GET    /mahasiswa/rekap-hasil-proposal            # Rekap nilai proposal & cetak F2, F3 (?cetak=penilaian-proposal|berita-acara)
GET    /mahasiswa/revisi-proposal                 # Pemantauan & pemenuhan revisi proposal
GET    /mahasiswa/rekap-hasil-skripsi             # Rekap nilai skripsi & cetak F5, F8, F9, F11 (?cetak=...)
GET    /mahasiswa/revisi-skripsi                  # Pemantauan & pemenuhan revisi skripsi
GET    /mahasiswa/profile                         # Profil & ubah kata sandi mahasiswa
```

### Example Request

```javascript
// Ambil daftar notifikasi terbaru pengguna yang sedang login (JSON API)
const response = await fetch('/notifikasi', {
  method: 'GET',
  credentials: 'same-origin',
  headers: { 'Accept': 'application/json' }
});
const payload = await response.json();

// Tandai seluruh notifikasi sebagai sudah dibaca
const body = new FormData();
body.append('action', 'read_all');
await fetch('/notifikasi/store', {
  method: 'POST',
  credentials: 'same-origin',
  body
});
```

📖 **[Front Controller (`index.php`)](./index.php)** · **[Konfigurasi Menu (`views/layout/menu.php`)](./views/layout/menu.php)** · **[Dokumentasi Arsitektur MVC (`docs/`)](./docs/)**

> **Catatan:** Daftar rute dan aksi di atas disusun langsung dari implementasi `index.php`, `views/layout/menu.php`, serta 61 *controller* pada folder `controllers/`.

---

## 🧪 Testing

### Running Tests

```bash
# Cek sintaks PHP seluruh file (PowerShell)
Get-ChildItem -Recurse -Filter *.php -Exclude vendor | ForEach-Object { php -l $_.FullName }

# Cek status seluruh migrasi database Phinx
composer status

# Eksekusi pengujian fungsional, End-to-End, dan keamanan
# Gunakan dokumen test script resmi: Test_Script_PBL_Sidang.xlsx
```

### Cakupan Pengujian (`Test_Script_PBL_Sidang.xlsx`)

```
Sheet 1 — Ringkasan & Panduan            : Lingkungan pengujian, akun uji, dan ringkasan hasil
Sheet 2 — 1. Auth & Keamanan             : Login (Email/NIM/NIP), first-login password policy, RBAC 403
Sheet 3 — 2. Modul Komite                : Akun (CRUD/Import/Export), Role, Master Akademik, Rubrik, Penjadwalan
Sheet 4 — 3. Modul Mahasiswa             : Pengajuan Materi, Bimbingan, Jadwal, Rekap, Revisi, Cetak F2–F11
Sheet 5 — 4. Modul Dosen                 : Pembimbing & Penguji (Topik, Bimbingan, Penilaian, Revisi, Rekap)
Sheet 6 — 5. End-to-End                  : Integrasi lintas role dari pendaftaran hingga finalisasi nilai
Sheet 7 — 6. Worst-Case & Security       : Bentrok jadwal, validasi batas nilai, manipulasi URL/HTTP method
Sheet 8 — 7. Alur Lengkap (Login→Revisi) : Uji alur penuh dari login awal sampai persetujuan revisi final
```

---

## 📄 Lisensi

Proyek ini dikembangkan untuk keperluan akademik **Project-Based Learning (PBL)** Jurusan Teknik Informatika dan Komputer, Politeknik Negeri Jakarta.

---

<div align="center">

**Made with ❤️ by Tim Pengembang SIDANG — JTIK Politeknik Negeri Jakarta**

</div>
