# Manual Book SIDANG — Mahasiswa

## 1. Pendahuluan

Panduan ini menjelaskan penggunaan SIDANG oleh mahasiswa, mulai dari pengajuan materi, bimbingan dan logbook, hingga seminar proposal, sidang skripsi, hasil, dan revisi.

Contoh acuan adalah **Hendra Wijaya**, mahasiswa individu pada data demo seeder. Data demo menggambarkan pengajuan materi yang telah diterima, pembimbing yang ditetapkan, riwayat bimbingan, hasil proposal, serta jadwal sidang skripsi. Isi halaman sebenarnya dapat berbeda jika data telah berubah atau seeder belum dijalankan.

Panduan ini disusun dari kode dan data seeder; aplikasi lokal dan basis data tidak tersedia saat penyusunan, sehingga tampilan akun Hendra belum diverifikasi melalui login. Kata sandi demo tidak dicantumkan dalam panduan; gunakan kredensial yang diberikan pengelola lingkungan demo.

### Petunjuk penempatan foto

Foto belum disertakan. Setiap petunjuk **Foto** di bawah menunjukkan halaman yang perlu difoto dan nama berkasnya.

1. Buat folder `images/mahasiswa` di dalam folder `docs`, sejajar dengan berkas manual ini.
2. Simpan tangkapan layar sebagai PNG dengan nama persis seperti petunjuk. Referensi Markdown untuk setiap gambar sudah tersedia tepat di bawah petunjuknya.
3. Gunakan akun Hendra untuk halaman dan status yang tersedia. Untuk formulir awal, undangan kelompok, revisi logbook, atau hasil lain yang tidak tersedia pada akun tersebut, gunakan akun/data demo yang sesuai dan berizin. Jangan mengubah data Hendra hanya agar foto dapat diambil.
4. Tampilkan judul halaman dan bagian yang dijelaskan. Jika bagian terlalu panjang, ambil gambar yang tetap terbaca atau gunakan lebih dari satu tangkapan layar sesuai kebutuhan.
5. Samarkan NIM, email, nomor telepon, nama dan identitas pihak lain, nilai, catatan, serta data pribadi sebelum membagikan gambar. Jangan tampilkan kata sandi atau isi dokumen pribadi.
6. Untuk foto konfirmasi, buka jendelanya tanpa mengirim, menyetujui, atau mengubah data nyata hanya untuk foto.

Status, periode, jumlah bimbingan, dan ketersediaan tombol mengikuti data dan pengaturan aplikasi. **Mode Testing**, bila aktif, dapat menonaktifkan pembatasan tanggal kegiatan.

## 2. Masuk dan mengenal aplikasi

### 2.1 Login

1. Buka alamat SIDANG yang diberikan pengelola. Jika aplikasi dijalankan pada lingkungan lokal dengan folder proyek `sidang`, contohnya `http://localhost/sidang/auth`.
2. Masukkan **email atau NIM** dan kata sandi akun mahasiswa, kemudian masuk. Untuk data demo, pilih akun Hendra sesuai seeder.
3. Jika diminta mengganti kata sandi, buat kata sandi baru minimal 12 karakter yang mencakup huruf besar, huruf kecil, angka, dan simbol, lalu konfirmasikan.
4. Pastikan nama dan data pada dasbor sesuai dengan akun Anda. Jangan membagikan kata sandi.

**Foto 01 — `01-login.png`:** halaman login sebelum kata sandi diisi.

![Halaman login SIDANG](./images/mahasiswa/01-login.png)

### 2.2 Dasbor

1. Buka **Dasbor**. Periksa nama, status mahasiswa, program studi, judul, dan jumlah logbook.
2. Perhatikan **Progres Bimbingan**, **Bimbingan Terdekat**, dan **Periode Saat Ini**. Tahap dan jumlah minimal mengikuti data akun.
3. Pada **List Ketersediaan Jadwal Bimbingan**, periksa slot pembimbing. Tombol **Ajukan Bimbingan** pada slot mengirim pengajuan untuk tahap yang sedang aktif.
4. Gunakan kalender dan ikon lonceng untuk memantau agenda dan notifikasi. Tombol **Tambah Log Book** mengarahkan ke halaman bimbingan terkait; logbook tetap diisi dan disimpan di halaman tersebut.

**Foto 02 — `02-dasbor.png`:** dasbor Hendra yang memperlihatkan ringkasan progres, slot, dan kalender.

![Dasbor mahasiswa](./images/mahasiswa/02-dasbor.png)

### 2.3 Profil dan keluar

1. Klik nama atau ikon akun pada bagian atas, lalu pilih **Profil**.
2. Periksa identitas, status akun, dan informasi akademik. Hubungi komite/admin jika data tidak sesuai.
3. Setelah selesai menggunakan aplikasi, buka menu akun dan pilih **Keluar**.

**Foto 03 — `03-profil.png`:** halaman profil Hendra dengan data pribadi disamarkan.

![Profil mahasiswa](./images/mahasiswa/03-profil.png)

### 2.4 Menu mahasiswa

| Menu | Kegunaan |
| --- | --- |
| Dasbor | Ringkasan progres, slot bimbingan, periode, dan kalender. |
| Jadwal | Kalender agenda dan daftar kegiatan. |
| Pengajuan Materi | Pengajuan topik, pilihan pembimbing, undangan kelompok, dan status verifikasi. |
| Bimbingan → Bimbingan Proposal / Bimbingan Skripsi | Pengajuan jadwal, pengisian logbook, dan pengajuan seminar/sidang. |
| Seminar Proposal → Rekap Hasil Proposal / Revisi Proposal | Melihat hasil dan catatan revisi proposal. |
| Sidang Skripsi → Rekap Hasil Skripsi / Revisi Skripsi | Melihat hasil dan catatan revisi skripsi. |

## 3. Pengajuan materi

### 3.1 Mengisi dan mengirim pengajuan

1. Buka **Pengajuan Materi**. Jika sudah ada pengajuan, halaman dapat langsung menampilkan statusnya, bukan formulir baru.
2. Pilih **Pilihan Dosen Pembimbing 1, 2, dan 3**. Ketiganya wajib berbeda; pilihan merupakan referensi bagi komite, bukan penetapan pembimbing otomatis.
3. Untuk pengajuan individu, biarkan **Anggota Kelompok** kosong. Untuk kelompok, cari anggota yang tersedia berdasarkan nama atau NIM dan tambahkan.
4. Pilih salah satu: **Topik dari Dosen** atau isi **Topik Usulan**, bukan keduanya. Topik usulan maksimal 120 karakter.
5. Isi **Judul Penelitian** dan **Abstrak Ringkas**. **Sub Judul** dan **Studi Kasus** opsional; judul dan subjudul masing-masing maksimal 255 karakter.
6. Isi minimal **3 referensi jurnal nasional** dan **2 referensi jurnal internasional**, masing-masing dengan judul dan tautan. Gunakan tombol tambah referensi bila diperlukan.
7. Klik **Ajukan**, periksa seluruh isian pada halaman konfirmasi, lalu klik **Konfirmasi** untuk mengirim. Kembali ke formulir jika masih ada yang harus diperbaiki.

**Foto 04 — `04-form-pengajuan-materi.png`:** formulir kosong yang menampilkan pilihan pembimbing, anggota, topik, judul, dan abstrak. Gunakan akun demo yang belum memiliki pengajuan jika formulir Hendra tidak tersedia.

![Formulir pengajuan materi](./images/mahasiswa/04-form-pengajuan-materi.png)

**Foto 05 — `05-referensi-pengajuan.png`:** bagian referensi nasional dan internasional pada formulir pengajuan.

![Referensi pengajuan materi](./images/mahasiswa/05-referensi-pengajuan.png)

**Foto 06 — `06-konfirmasi-pengajuan.png`:** halaman pemeriksaan pengajuan sebelum **Konfirmasi**; jangan mengirim hanya untuk foto.

![Konfirmasi pengajuan materi](./images/mahasiswa/06-konfirmasi-pengajuan.png)

### 3.2 Undangan kelompok dan status

1. Jika mengundang anggota, pantau status pada **Pengajuan Materi**. Undangan disampaikan melalui notifikasi dan halaman pengajuan di aplikasi.
2. Anggota yang diundang masuk dengan akunnya sendiri dan membuka undangan. Untuk menerima, isi **Judul Penelitian Anda** yang berbeda dari judul pengaju; subjudul opsional. Klik **Konfirmasi & Gabung**. Anggota juga dapat menolak undangan.
3. Pilihan pembimbing anggota mengikuti pengaju secara otomatis. Setelah semua anggota merespons, pengajuan diteruskan ke komite hanya jika seluruh anggota menerima; jika ada penolakan, pengajuan kelompok dibatalkan.
4. Pantau tahap **Verifikasi Pendaftaran** dan **Penetapan Dosen Pembimbing** oleh komite. Jika pengajuan ditolak, baca catatannya dan gunakan **Ajukan Ulang** bila tersedia.
5. Setelah komite menetapkan pembimbing aktif, buka **Bimbingan Proposal**. Bimbingan dan sidang selanjutnya tetap berjalan masing-masing mahasiswa.

Hendra merupakan contoh pengajuan individu; undangan kelompok memerlukan data demo lain yang sesuai.

**Foto 07 — `07-undangan-kelompok.png`:** undangan pada akun anggota demo dengan pilihan menerima atau menolak, tanpa mengirim respons hanya untuk foto.

![Undangan kelompok](./images/mahasiswa/07-undangan-kelompok.png)

**Foto 08 — `08-status-pengajuan.png`:** halaman status pengajuan Hendra yang memperlihatkan tahapan komite dan pembimbing jika tersedia.

![Status pengajuan materi](./images/mahasiswa/08-status-pengajuan.png)

## 4. Melihat jadwal

1. Buka **Jadwal** untuk melihat kalender dan daftar **Jadwal Kegiatan**.
2. Gunakan panah bulan untuk melihat bulan sebelumnya atau berikutnya. Klik kegiatan pada kalender untuk melihat **Detail Kegiatan**.
3. Periksa agenda bimbingan serta periode kegiatan yang ditampilkan. Informasi pada kalender bergantung pada data yang tersedia; konfirmasikan rincian pelaksanaan kepada pembimbing atau komite jika belum jelas.
4. Klik **Ajukan Jadwal Bimbingan** untuk menuju halaman bimbingan sesuai tahap aktif.

**Foto 09 — `09-jadwal.png`:** kalender dan daftar kegiatan pada akun Hendra.

![Kalender dan jadwal kegiatan mahasiswa](./images/mahasiswa/09-jadwal.png)

**Foto 10 — `10-detail-kegiatan.png`:** jendela **Detail Kegiatan** setelah memilih agenda pada kalender.

![Detail kegiatan mahasiswa](./images/mahasiswa/10-detail-kegiatan.png)

## 5. Bimbingan dan logbook

### 5.1 Memilih sesi bimbingan

1. Buka **Bimbingan → Bimbingan Proposal** atau **Bimbingan → Bimbingan Skripsi** sesuai tahap.
2. Periksa nama dan kontak **Dosen Pembimbing**, status persyaratan, dan **Ketersediaan Jadwal Bimbingan**.
3. Pilih slot berdasarkan tanggal, jam, mode, lokasi, dan sisa kuota, lalu klik **Ajukan Bimbingan** pada slot tersebut.
4. Pantau sesi pada daftar. Jika belum ada slot, hubungi pembimbing dan periksa kembali kemudian.
5. Bimbingan skripsi baru dapat digunakan setelah seminar proposal lulus dan revisi proposal yang ada telah diterima.

**Foto 11 — `11-bimbingan-proposal.png`:** halaman bimbingan proposal Hendra, termasuk pembimbing, status, dan daftar sesi.

![Bimbingan proposal](./images/mahasiswa/11-bimbingan-proposal.png)

**Foto 12 — `12-slot-bimbingan.png`:** slot bimbingan yang tersedia, dengan tanggal, kuota, dan tombol **Ajukan Bimbingan**. Gunakan data demo yang memiliki slot jika diperlukan.

![Slot bimbingan tersedia](./images/mahasiswa/12-slot-bimbingan.png)

### 5.2 Mengisi logbook

1. Setelah bimbingan terlaksana, cari sesi yang sesuai dan klik **Isi Logbook**. Tanggal harus sesuai dengan tanggal sesi.
2. Untuk bimbingan di luar jadwal aplikasi, klik **Tambah Logbook Mandiri** pada halaman tahap yang sesuai. Pilih tanggal pelaksanaan yang tidak berada di masa depan; pembimbing aktif harus sudah ditetapkan.
3. Isi **Uraian Bimbingan & Catatan Diskusi** dan **Rencana Pencapaian Berikutnya**.
4. Pilih **Foto Bukti Bimbingan** berformat JPG, PNG, atau WebP, maksimal **2 MB**.
5. Klik **Simpan Logbook**. Logbook menunggu pemeriksaan pembimbing. Gunakan **Detail** pada sesi untuk melihat informasi dan catatan yang tersedia.

**Foto 13 — `13-daftar-sesi-logbook.png`:** daftar sesi dengan tombol **Isi Logbook** atau **Detail**.

![Daftar sesi dan logbook](./images/mahasiswa/13-daftar-sesi-logbook.png)

**Foto 14 — `14-form-logbook.png`:** formulir logbook yang memperlihatkan tanggal, uraian, rencana pencapaian, foto bukti, dan **Simpan Logbook**. Jangan mengirim hanya untuk foto.

![Formulir logbook bimbingan](./images/mahasiswa/14-form-logbook.png)

**Foto 15 — `15-logbook-mandiri.png`:** formulir setelah membuka **Tambah Logbook Mandiri**, termasuk petunjuk logbook di luar jadwal.

![Formulir logbook mandiri](./images/mahasiswa/15-logbook-mandiri.png)

### 5.3 Memantau dan memperbaiki logbook

1. Perhatikan status sesi seperti **Menunggu Review**, **Disetujui**, **Perlu Perbaikan**, atau **Ditolak**.
2. Jika **Perlu Perbaikan**, baca **Catatan Revisi Dosen**, lalu klik **Perbaiki & Ajukan Ulang** pada sesi tersebut.
3. Perbaiki uraian bimbingan dan rencana pencapaian sesuai catatan, klik **Ajukan Ulang**, lalu tunggu pemeriksaan kembali.
4. Hanya logbook **Disetujui** yang dihitung untuk persyaratan pengajuan seminar atau sidang.

**Foto 16 — `16-perbaikan-logbook.png`:** sesi berstatus **Perlu Perbaikan** dan formulir perbaikannya. Gunakan akun/data demo yang memiliki status tersebut.

![Perbaikan logbook](./images/mahasiswa/16-perbaikan-logbook.png)

## 6. Mengajukan seminar proposal

1. Buka **Bimbingan → Bimbingan Proposal**.
2. Pastikan pembimbing aktif telah ditetapkan dan jumlah logbook proposal yang disetujui memenuhi syarat pada halaman. Aplikasi mensyaratkan sedikitnya **3** sesi; pengaturan yang berlaku dapat menetapkan jumlah lebih tinggi.
3. Klik **Ajukan Seminar** jika tersedia. Masukkan **Link File Laporan Seminar Proposal** yang valid dan dapat diakses pemeriksa.
4. Periksa kembali, lalu klik **YA** untuk mengirim ke pembimbing; pilih **TIDAK** jika belum siap.
5. Pantau status persetujuan. Jika ditolak, baca catatan pembimbing, perbaiki laporan, dan ajukan kembali saat tombol tersedia. Setelah disetujui, pantau penjadwalan dari komite.
6. Jika hasil seminar yang telah difinalisasi menyatakan tidak lulus, ajukan seminar ulang melalui halaman yang sama setelah memperbaiki laporan, tanpa menunggu penerimaan revisi. Pengajuan ulang tetap memerlukan persetujuan pembimbing.

**Foto 17 — `17-ajukan-seminar.png`:** status syarat dan tombol **Ajukan Seminar** pada akun yang memenuhi syarat.

![Pengajuan seminar proposal](./images/mahasiswa/17-ajukan-seminar.png)

**Foto 18 — `18-konfirmasi-seminar.png`:** jendela konfirmasi dan kolom tautan laporan seminar, tanpa menekan **YA** hanya untuk foto.

![Konfirmasi pengajuan seminar](./images/mahasiswa/18-konfirmasi-seminar.png)

## 7. Hasil dan revisi seminar proposal

### 7.1 Rekap hasil

1. Buka **Seminar Proposal → Rekap Hasil Proposal**.
2. Periksa status, misalnya **Menunggu Penilaian**, **Diterima**, **Diterima dengan Revisi**, atau **Tidak Diterima**.
3. Jika tersedia, periksa rincian penilaian, nilai total, dewan penguji, pembimbing, dan catatan. Jika hasil belum tersedia, pantau kembali setelah proses penilaian.

**Foto 19 — `19-rekap-proposal.png`:** rekap proposal Hendra yang menampilkan status dan informasi hasil yang tersedia.

![Rekap hasil proposal](./images/mahasiswa/19-rekap-proposal.png)

### 7.2 Catatan revisi

1. Buka **Seminar Proposal → Revisi Proposal** setelah hasil difinalisasi.
2. Baca catatan **Revisi Alat/Program Aplikasi Skripsi** dan **Revisi Laporan Skripsi**, termasuk hasil perbaikan apabila sudah dicatat.
3. Lakukan perbaikan dan ikuti arahan pembimbing untuk penyerahan serta penerimaan revisi. Halaman mahasiswa ini hanya menampilkan catatan; tidak menyediakan formulir unggah atau persetujuan revisi.
4. Jika catatan belum tersedia, periksa rekap dan hubungi pembimbing atau komite bila diperlukan. Revisi proposal disetujui oleh pembimbing.

**Foto 20 — `20-revisi-proposal.png`:** halaman revisi proposal dengan catatan jika tersedia; samarkan isi sensitif.

![Catatan revisi proposal](./images/mahasiswa/20-revisi-proposal.png)

## 8. Mengajukan sidang skripsi

1. Pastikan seminar proposal telah lulus dan revisi yang diperlukan telah diterima, lalu buka **Bimbingan → Bimbingan Skripsi**.
2. Lakukan bimbingan dan isi logbook sebagaimana pada Bagian 5. Aplikasi mensyaratkan sedikitnya **10** logbook skripsi yang disetujui; pengaturan yang berlaku dapat menetapkan jumlah lebih tinggi.
3. Jika syarat dan pembimbing aktif terpenuhi, klik **Ajukan Sidang**. Masukkan **Link File Laporan Sidang Skripsi** yang valid dan dapat diakses pemeriksa.
4. Klik **YA** untuk mengirim kepada pembimbing. Pantau status dan catatan penolakan jika ada; setelah disetujui, pantau penjadwalan dari komite.
5. Jika hasil sidang yang difinalisasi menyatakan tidak lulus, perbaiki laporan dan ajukan sidang ulang melalui halaman ini tanpa menunggu penerimaan revisi. Pengajuan kembali memerlukan persetujuan pembimbing.
6. Kesempatan sidang skripsi maksimal **dua kali dalam satu tahun akademik**. Setelah dua kali tidak lulus, pengajuan kembali menunggu tahun akademik berikutnya; perhatikan pesan pada aplikasi.

**Foto 21 — `21-bimbingan-skripsi.png`:** halaman bimbingan skripsi Hendra dengan progres dan daftar sesi.

![Bimbingan skripsi](./images/mahasiswa/21-bimbingan-skripsi.png)

**Foto 22 — `22-konfirmasi-sidang.png`:** status syarat dan jendela **Ajukan Sidang** dengan kolom tautan laporan. Gunakan data yang memenuhi syarat dan jangan mengirim hanya untuk foto.

![Konfirmasi pengajuan sidang skripsi](./images/mahasiswa/22-konfirmasi-sidang.png)

## 9. Hasil dan revisi sidang skripsi

### 9.1 Rekap hasil

1. Buka **Sidang Skripsi → Rekap Hasil Skripsi**.
2. Periksa **Status Kelulusan**, misalnya **Menunggu Penilaian**, **Lulus**, **Lulus dengan Revisi**, atau **Tidak Lulus**.
3. Bila ditampilkan, periksa nilai penguji dan pembimbing, nilai akhir, angka/huruf mutu, serta validasi dewan.
4. Baca **Persyaratan Kelulusan** dan batas waktu revisi yang tercantum, atau informasi pengajuan sidang ulang jika tidak lulus.

**Foto 23 — `23-rekap-skripsi.png`:** rekap sidang skripsi Hendra yang memperlihatkan status dan bagian validasi yang tersedia. Untuk rincian nilai yang belum ada, gunakan data demo yang telah difinalisasi.

![Rekap hasil sidang skripsi](./images/mahasiswa/23-rekap-skripsi.png)

### 9.2 Catatan revisi

1. Buka **Sidang Skripsi → Revisi Skripsi** setelah hasil difinalisasi.
2. Baca catatan pada bagian alat/program dan laporan, termasuk hasil perbaikan yang sudah dicatat.
3. Kerjakan perbaikan sesuai arahan dan tenggat. Ikuti mekanisme penyerahan yang ditetapkan pembimbing atau program studi; halaman ini tidak menyediakan unggah berkas atau tombol persetujuan mahasiswa.
4. Pantau status pada rekap dan koordinasikan penerimaan revisi dengan pembimbing serta penguji.

**Foto 24 — `24-revisi-skripsi.png`:** catatan revisi skripsi pada data yang sudah difinalisasi; jika belum tersedia, foto keadaan kosong atau tunggu data demo yang sesuai.

![Catatan revisi skripsi](./images/mahasiswa/24-revisi-skripsi.png)

## 10. Kendala yang sering ditemui

- **Tidak bisa login:** periksa email/NIM dan kata sandi, lalu hubungi pengelola akun. Jangan mengirim kata sandi dalam laporan kendala.
- **Formulir pengajuan tidak muncul:** periksa status pengajuan yang sudah ada atau undangan kelompok yang menunggu respons.
- **Undangan kelompok ditolak:** tunggu seluruh anggota merespons dan periksa status pengajuan; pengajuan tidak diteruskan ke komite jika ada anggota menolak.
- **Pembimbing atau slot belum tersedia:** tunggu penetapan pembimbing oleh komite atau hubungi pembimbing untuk ketersediaan slot.
- **Logbook gagal disimpan:** periksa tahap, sesi dan tanggal, seluruh kolom wajib, serta jenis dan ukuran foto. Untuk logbook mandiri, tanggal tidak boleh di masa depan.
- **Tombol ajukan seminar/sidang tidak aktif:** periksa jumlah logbook yang disetujui, pembimbing aktif, status pengajuan, kelulusan dan revisi proposal, serta pesan pada halaman.
- **Tautan laporan ditolak:** pastikan tautan valid dan dapat diakses, lalu coba kembali. Jangan menggunakan tautan yang memerlukan izin yang belum diberikan.
- **Hasil atau catatan revisi belum ada:** tunggu penilaian/finalisasi dan periksa kembali menu yang sesuai. Untuk dokumen resmi atau masalah data, hubungi komite.
