# Manual Book SIDANG — Dosen Pembimbing

## 1. Pendahuluan

Panduan ini menjelaskan penggunaan SIDANG untuk **dosen pembimbing**, mulai dari pengajuan topik dan pengaturan jadwal hingga pemeriksaan logbook, pengajuan seminar/sidang, penilaian, revisi, dan rekap hasil. Contoh tampilan menggunakan akun **Dr. Andi Pratama, M.Kom.**

Satu akun dosen dapat memiliki peran pembimbing dan penguji. Panduan ini hanya membahas pekerjaan sebagai pembimbing; pilih menu yang bertuliskan **Pembimbing** jika terdapat dua pilihan peran.

### Petunjuk penempatan foto

Foto belum disertakan. Setiap bagian di bawah memiliki petunjuk pengambilan dan tempat penyisipan foto. Untuk menampilkannya:

1. Buat folder `images/dosen-pembimbing` di dalam folder yang sama dengan berkas manual ini.
2. Simpan setiap tangkapan layar sebagai PNG dengan nama persis seperti yang tertulis pada petunjuk **Foto**. Referensi gambar sudah ditempatkan tepat setelah instruksinya.
3. Ambil gambar menggunakan akun Andi pada tampilan yang disebutkan. Pastikan judul halaman dan tombol yang dibahas terlihat.
4. Samarkan NIP, NIM, email, nomor telepon, data mahasiswa, nilai, catatan, dan informasi pribadi lain sebelum gambar dibagikan. Jangan tampilkan kata sandi.
5. Jika data atau tombol tidak tersedia, ambil gambar ketika ada data dengan status yang sesuai di lingkungan yang diizinkan. Jangan mengubah data nyata hanya untuk membuat foto.

Nama mahasiswa, status, jumlah data, ketersediaan tombol, dan periode pada layar dapat berbeda. Jika muncul **Mode Testing**, pembatasan tanggal kegiatan sedang dinonaktifkan; kondisi ini tidak selalu berlaku pada penggunaan normal.

## 2. Masuk dan mengenal aplikasi

### 2.1 Login

1. Buka alamat SIDANG yang diberikan pengelola. Pada lingkungan lokal, buka `http://localhost/sidang/auth`.
2. Masukkan email atau NIP serta kata sandi akun dosen, lalu masuk.
3. Jika diarahkan untuk mengganti kata sandi, ikuti formulir yang muncul. Kata sandi baru minimal 12 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.
4. Setelah berhasil masuk, buka **Dasbor Pembimbing**. Jangan membagikan kata sandi kepada orang lain.

**Foto 01 — `01-login.png`:** halaman login sebelum mengisi kata sandi.

![Halaman login SIDANG](./images/dosen-pembimbing/01-login.png)

### 2.2 Dasbor Pembimbing

1. Pilih **Dasbor Pembimbing** pada menu samping.
2. Periksa ringkasan mahasiswa bimbingan, logbook yang menunggu, jadwal minggu ini, dan progres yang tersedia.
3. Gunakan tautan **Lihat** atau **Logbook** pada bagian terkait untuk membuka rincian.
4. Ikon lonceng di bagian atas menampilkan notifikasi. Isi dan jumlah notifikasi bergantung pada aktivitas akun.

**Foto 02 — `02-dasbor-pembimbing.png`:** dasbor Andi yang memperlihatkan menu samping dan kartu ringkasan.

![Dasbor Pembimbing](./images/dosen-pembimbing/02-dasbor-pembimbing.png)

### 2.3 Profil dan keluar

1. Klik nama atau ikon akun di kanan atas, lalu pilih **Profil**.
2. Periksa identitas, status akun, dan peran yang tercantum. Jika data tidak sesuai, hubungi komite/admin karena data profil akademik dikelola oleh komite.
3. Untuk mengakhiri sesi, klik menu akun dan pilih **Keluar**.

**Foto 03 — `03-profil-dosen.png`:** halaman Profil Dosen Andi; samarkan NIP dan email.

![Profil Dosen](./images/dosen-pembimbing/03-profil-dosen.png)

## 3. Menu pembimbing dan alur kerja

| Menu | Kegunaan |
| --- | --- |
| Dasbor Pembimbing | Ringkasan kegiatan pembimbing. |
| Jadwal Pembimbing | Mengatur slot bimbingan dan melihat agenda. |
| Topik Dosen | Mengusulkan topik untuk diperiksa komite. |
| Bimbingan → Mahasiswa Bimbingan | Melihat mahasiswa yang ditetapkan. |
| Bimbingan → Bimbingan Proposal / Bimbingan Skripsi | Memeriksa dan menanggapi logbook. |
| Seminar Proposal → Pengajuan Seminar Proposal | Memeriksa pengajuan seminar. |
| Seminar Proposal → Catatan Revisi Proposal (Pembimbing) | Memeriksa dan menyetujui revisi proposal. |
| Sidang Skripsi → Pengajuan Sidang Skripsi | Memeriksa pengajuan sidang. |
| Sidang Skripsi → Penilaian Skripsi (Pembimbing) | Mengisi dan mengunci nilai pembimbing. |
| Sidang Skripsi → Catatan Revisi Skripsi (Pembimbing) | Memeriksa dan menerima revisi skripsi. |
| Rekap Hasil → Seminar Proposal (Pembimbing) / Sidang Skripsi (Pembimbing) | Melihat rekap hasil mahasiswa bimbingan. |

**Penetapan pembimbing berbeda dari persetujuan lainnya.** Setelah komite menetapkan pembimbing, mahasiswa langsung terhubung tanpa dosen menerima penugasan terlebih dahulu. Konfirmasi anggota kelompok tetap merupakan proses mahasiswa. Dosen tetap menanggapi logbook, pengajuan seminar/sidang, dan revisi pada menu masing-masing.

## 4. Topik Dosen

1. Pilih **Topik Dosen**.
2. Klik **Ajukan Topik**, lalu isi **Nama Topik** maksimal 120 karakter.
3. Klik **Kirim Topik**. Usulan diperiksa oleh komite.
4. Pantau status pada daftar: **Diajukan**, **Disetujui**, atau **Ditolak**. Jika tersedia, klik jumlah mahasiswa untuk melihat daftar mahasiswa yang memilih topik.

**Foto 04 — `04-topik-dosen.png`:** daftar Topik Dosen dan tombol **Ajukan Topik**.

![Daftar topik dosen](./images/dosen-pembimbing/04-topik-dosen.png)

**Foto 05 — `05-form-ajukan-topik.png`:** buka **Ajukan Topik** dan tampilkan formulir beserta tombol **Kirim Topik**; tidak perlu mengirim usulan hanya untuk foto.

![Formulir pengajuan topik](./images/dosen-pembimbing/05-form-ajukan-topik.png)

## 5. Jadwal Pembimbing

### 5.1 Menambah slot bimbingan

1. Buka **Jadwal Pembimbing**, lalu klik **Tambah Jadwal Bimbingan**.
2. Pada formulir **Buat Slot Bimbingan Baru**, pilih tanggal yang tidak lampau. Pilih tanggal yang sama lagi jika ingin menambah slot lain pada tanggal tersebut; gunakan tombol **×** untuk menghapus slot dari formulir.
3. Pada setiap slot, isi **Jam Mulai** dan **Jam Selesai** dalam format 24 jam. Jam selesai harus setelah jam mulai.
4. Pilih **Mode Bimbingan**: **Offline** atau **Online**. Isi **Lokasi / Tautan Daring** sesuai mode.
5. Atur **Kuota per Sesi** dengan tombol tambah atau kurang. Kuota berlaku untuk setiap slot, dengan rentang 1–8 mahasiswa per sesi.
6. Periksa kembali isian, kemudian klik **Simpan Jadwal Bimbingan**. Mahasiswa bimbingan dapat memilih slot yang tersedia.

**Foto 06 — `06-jadwal-pembimbing.png`:** kalender Jadwal Pembimbing dan tombol tambah jadwal.

![Kalender Jadwal Pembimbing](./images/dosen-pembimbing/06-jadwal-pembimbing.png)

**Foto 07 — `07-form-slot-bimbingan.png`:** buka formulir tambah jadwal dan pilih tanggal agar jam, mode, lokasi, dan kuota terlihat; jangan simpan hanya untuk foto.

![Formulir slot bimbingan](./images/dosen-pembimbing/07-form-slot-bimbingan.png)

### 5.2 Melihat agenda

Kalender menampilkan slot bimbingan serta agenda seminar atau sidang terkait peran pembimbing. Pilih agenda yang tersedia pada kalender atau daftar untuk melihat rinciannya, termasuk peserta jika ada.

**Foto 08 — `08-detail-jadwal.png`:** detail salah satu agenda atau slot bimbingan; diperlukan jadwal yang sudah tersedia.

![Detail jadwal pembimbing](./images/dosen-pembimbing/08-detail-jadwal.png)

## 6. Mahasiswa Bimbingan

1. Buka **Bimbingan → Mahasiswa Bimbingan**.
2. Cari mahasiswa berdasarkan nama, NIM, atau judul menggunakan kolom pencarian, kemudian klik **Cari**.
3. Pada baris mahasiswa, klik **Lihat** untuk memeriksa informasi mahasiswa, judul, dan anggota kelompok jika tersedia.
4. Penugasan yang ditetapkan komite langsung aktif. Tidak ada tindakan terima/tolak penugasan pada halaman ini. Hubungi komite jika penetapan perlu diperbaiki.

**Foto 09 — `09-mahasiswa-bimbingan.png`:** daftar mahasiswa bimbingan dan tombol **Lihat**.

![Daftar mahasiswa bimbingan](./images/dosen-pembimbing/09-mahasiswa-bimbingan.png)

**Foto 10 — `10-detail-mahasiswa.png`:** jendela **Lihat** pada salah satu mahasiswa; samarkan data pribadi seluruh anggota yang muncul.

![Detail mahasiswa bimbingan](./images/dosen-pembimbing/10-detail-mahasiswa.png)

## 7. Memeriksa logbook bimbingan

Langkah untuk proposal dan skripsi sama, tetapi daftar serta logbook berada pada menu tahap masing-masing.

1. Pilih **Bimbingan → Bimbingan Proposal** atau **Bimbingan → Bimbingan Skripsi**.
2. Cari mahasiswa jika diperlukan. Kolom total menunjukkan jumlah logbook yang terverifikasi dan, jika ditampilkan, batas minimal sesuai pengaturan.
3. Klik **Logbook** pada mahasiswa yang akan diperiksa.
4. Lihat daftar sesi dan statusnya. Klik **Detail** untuk membaca uraian, rencana, riwayat pengajuan/revisi, serta foto bukti apabila tersedia.
5. Untuk logbook yang masih menunggu tindakan, pilih salah satu:
   - **Terima** jika isi logbook sudah sesuai.
   - **Catatan Revisi** jika perlu perbaikan. Isi catatan yang wajib diisi, lalu klik **Kirim Catatan Revisi**. Mahasiswa dapat memperbaiki logbook yang sama.
6. Periksa kembali status setelah tindakan. Tombol tindakan hanya muncul ketika status dan hak akses memungkinkan.

Persetujuan logbook ini tidak sama dengan penerimaan penugasan pembimbing.

**Foto 11 — `11-daftar-bimbingan-proposal.png`:** daftar Bimbingan Proposal yang menampilkan kolom total dan tombol **Logbook**.

![Daftar bimbingan proposal](./images/dosen-pembimbing/11-daftar-bimbingan-proposal.png)

**Foto 12 — `12-logbook-proposal.png`:** buka **Logbook** seorang mahasiswa dan tampilkan daftar sesi. Untuk memperlihatkan tombol tindakan, gunakan sesi yang sedang menunggu.

![Logbook bimbingan proposal](./images/dosen-pembimbing/12-logbook-proposal.png)

**Foto 13 — `13-detail-logbook.png`:** klik **Detail** pada sesi yang memiliki isi atau foto bukti; tampilkan rincian dan riwayat tanpa membuka data pribadi yang tidak perlu.

![Detail logbook bimbingan](./images/dosen-pembimbing/13-detail-logbook.png)

**Foto 14 — `14-catatan-revisi-logbook.png`:** buka **Catatan Revisi** pada logbook yang menunggu; tampilkan formulir tanpa mengirimnya hanya untuk foto.

![Formulir catatan revisi logbook](./images/dosen-pembimbing/14-catatan-revisi-logbook.png)

**Foto 15 — `15-bimbingan-skripsi.png`:** halaman **Bimbingan Skripsi** atau logbook skripsi untuk menunjukkan pemilihan tahap yang berbeda.

![Bimbingan skripsi](./images/dosen-pembimbing/15-bimbingan-skripsi.png)

## 8. Pengajuan seminar proposal

1. Buka **Seminar Proposal → Pengajuan Seminar Proposal**.
2. Cari mahasiswa atau pengajuan pada daftar. Periksa jumlah bimbingan dan tahap yang ditampilkan.
3. Klik **Lihat** untuk membaca rincian pengajuan dan memeriksa tautan laporan apabila tersedia.
4. Pada pengajuan yang masih menunggu, pilih:
   - **Terima**, lalu konfirmasikan dengan **YA** jika pengajuan sudah layak.
   - **Tolak**, isi alasan yang diminta, dan konfirmasikan jika pengajuan perlu diperbaiki.
5. Setelah diterima pembimbing, pengajuan dapat dilanjutkan untuk proses komite, termasuk penjadwalan. Keputusan ini adalah persetujuan pengajuan seminar, bukan persetujuan penetapan pembimbing.

**Foto 16 — `16-pengajuan-seminar.png`:** daftar pengajuan seminar; untuk menampilkan tombol tindakan diperlukan pengajuan berstatus menunggu.

![Pengajuan seminar proposal](./images/dosen-pembimbing/16-pengajuan-seminar.png)

**Foto 17 — `17-detail-pengajuan-seminar.png`:** klik **Lihat** pada pengajuan dan tampilkan rincian serta tautan laporan jika tersedia.

![Detail pengajuan seminar](./images/dosen-pembimbing/17-detail-pengajuan-seminar.png)

## 9. Pengajuan sidang skripsi

1. Buka **Sidang Skripsi → Pengajuan Sidang Skripsi**.
2. Temukan pengajuan mahasiswa, lalu klik **Lihat** untuk memeriksa rincian dan laporan jika tersedia.
3. Untuk pengajuan yang menunggu, klik **Terima** dan konfirmasikan dengan **YA** jika sudah memenuhi syarat; atau klik **Tolak** dan isi alasan penolakan.
4. Jika muncul keterangan **Belum dapat diterima**, periksa informasi kelayakan yang ditampilkan dan tunggu hingga syarat terpenuhi. Penjadwalan selanjutnya dilakukan oleh komite.

**Foto 18 — `18-pengajuan-sidang.png`:** daftar pengajuan sidang dengan status dan tindakan yang tersedia.

![Pengajuan sidang skripsi](./images/dosen-pembimbing/18-pengajuan-sidang.png)

**Foto 19 — `19-detail-pengajuan-sidang.png`:** jendela **Lihat** pada pengajuan sidang yang tersedia.

![Detail pengajuan sidang](./images/dosen-pembimbing/19-detail-pengajuan-sidang.png)

## 10. Penilaian Skripsi (Pembimbing)

1. Buka **Sidang Skripsi → Penilaian Skripsi (Pembimbing)**.
2. Cari jadwal yang dimaksud. Klik **Lihat** untuk memeriksa detail jadwal dan peserta.
3. Klik **Input Nilai** jika tombol aktif. Jika terdapat beberapa peserta, pilih tab peserta yang akan dinilai.
4. Baca rubrik dan isi seluruh nilai sesuai rentang yang tertera.
5. Pastikan peserta dan nilai sudah benar, kemudian klik **Kirim & Kunci Nilai**.
6. Pada konfirmasi, pilih **Ya, lanjutkan**. Setelah dikirim, nilai terkunci dan tidak dapat diubah.

Tombol **Input Nilai** dapat tidak aktif jika jadwal atau syarat penilaian belum memungkinkan. Pengiriman dan penguncian terjadi dalam satu alur; tidak ada tahap penyimpanan terpisah yang perlu dilakukan terlebih dahulu.

**Foto 20 — `20-daftar-penilaian-skripsi.png`:** daftar penilaian pembimbing dengan tombol **Lihat** dan **Input Nilai**.

![Daftar penilaian skripsi pembimbing](./images/dosen-pembimbing/20-daftar-penilaian-skripsi.png)

**Foto 21 — `21-rubrik-penilaian.png`:** buka **Input Nilai** pada jadwal yang tersedia dan tampilkan peserta, rubrik, serta tombol **Kirim & Kunci Nilai**. Jangan mengirim nilai hanya untuk foto.

![Rubrik penilaian skripsi pembimbing](./images/dosen-pembimbing/21-rubrik-penilaian.png)

## 11. Revisi setelah seminar dan sidang

### 11.1 Revisi proposal

1. Buka **Seminar Proposal → Catatan Revisi Proposal (Pembimbing)**.
2. Cari mahasiswa dan klik **Catatan Revisi**.
3. Periksa lembar revisi alat/program dan laporan, termasuk hasil perbaikan apabila sudah tersedia.
4. Jika revisi sudah sesuai dan tombol tersedia, klik **Setujui Revisi sebagai Pembimbing**. Periksa status yang ditampilkan setelah tindakan.

**Foto 22 — `22-revisi-proposal.png`:** daftar revisi proposal pembimbing dan tombol **Catatan Revisi**.

![Daftar revisi proposal pembimbing](./images/dosen-pembimbing/22-revisi-proposal.png)

**Foto 23 — `23-detail-revisi-proposal.png`:** rincian lembar revisi proposal; tombol persetujuan hanya terlihat pada kondisi data yang memungkinkan.

![Detail revisi proposal pembimbing](./images/dosen-pembimbing/23-detail-revisi-proposal.png)

### 11.2 Revisi skripsi

1. Buka **Sidang Skripsi → Catatan Revisi Skripsi (Pembimbing)**.
2. Cari mahasiswa dan klik **Catatan Revisi**.
3. Periksa catatan serta hasil perbaikan yang tersedia.
4. Jika perbaikan sudah sesuai dan tombol tersedia, klik **Terima Revisi**, lalu konfirmasikan dengan **Ya**.
5. Pantau status revisi. Untuk menyelesaikan revisi skripsi, persetujuan pembimbing dan tiga penguji diperlukan sesuai status yang ditampilkan.

**Foto 24 — `24-revisi-skripsi.png`:** daftar revisi skripsi pembimbing.

![Daftar revisi skripsi pembimbing](./images/dosen-pembimbing/24-revisi-skripsi.png)

**Foto 25 — `25-detail-revisi-skripsi.png`:** rincian revisi dan, bila tersedia, tombol **Terima Revisi**; diperlukan hasil sidang dan status revisi yang sesuai.

![Detail revisi skripsi pembimbing](./images/dosen-pembimbing/25-detail-revisi-skripsi.png)

## 12. Rekap hasil

1. Buka **Rekap Hasil → Seminar Proposal (Pembimbing)** atau **Sidang Skripsi (Pembimbing)**.
2. Cari mahasiswa, lalu klik **Rekap Nilai** pada data yang tersedia.
3. Baca status hasil, rincian penilaian, dan catatan yang ditampilkan. Informasi yang muncul bergantung pada hasil dan tahap proses.
4. Untuk kebutuhan dokumen cetak resmi, hubungi komite.

**Foto 26 — `26-rekap-proposal.png`:** daftar atau rincian **Seminar Proposal (Pembimbing)** dengan status hasil.

![Rekap seminar proposal pembimbing](./images/dosen-pembimbing/26-rekap-proposal.png)

**Foto 27 — `27-rekap-skripsi.png`:** daftar atau rincian **Sidang Skripsi (Pembimbing)** dengan status hasil; gunakan data yang tersedia.

![Rekap sidang skripsi pembimbing](./images/dosen-pembimbing/27-rekap-skripsi.png)

## 13. Jika data atau tombol tidak tersedia

- **Mahasiswa belum muncul:** periksa akun, pencarian, dan periode; tanyakan kepada komite apakah penetapan pembimbing sudah dilakukan.
- **Logbook atau pengajuan belum terlihat:** periksa tahap dan status mahasiswa serta apakah data yang diperlukan sudah tersedia.
- **Tombol tindakan tidak muncul atau tidak aktif:** pastikan data masih menunggu, dosen memiliki peran yang sesuai, dan syarat serta periode kegiatan terpenuhi.
- **Hasil atau revisi belum tersedia:** tunggu proses penilaian dan finalisasi yang diperlukan; hubungi komite jika status tidak sesuai.
- **Foto tertentu belum dapat diambil:** biarkan petunjuk foto pada bagian terkait sebagai penanda sampai tersedia data yang sesuai dan izin pengambilan gambar.
