<?php
$activePage = 'fitur';
$pageTitle = 'Fitur SIDANG';
$pageDescription = 'Jelajahi fitur bimbingan, seminar proposal, sidang skripsi, penilaian, dan rekap hasil dalam SIDANG.';
require __DIR__ . '/partials/header.php';
?>
  <main>
    <section class="page-banner page-banner-photo page-banner-feature">
      <img class="page-banner-image" src="<?= $baseUrl ?>/assets/img/hero-presentation.jpg" alt="Mahasiswa mempresentasikan hasil kerja dalam proses akademik">
      <div class="page-banner-overlay" aria-hidden="true"></div>
      <div class="section-container page-banner-inner">
        <span class="section-kicker">DUKUNGAN UNTUK SETIAP TAHAP</span>
        <h1>Fitur SIDANG</h1>
        <p>Temukan fitur yang membantu mengelola proses akademik mahasiswa, dosen, dan komite.</p>
        <div class="page-breadcrumb"><a href="<?= $baseUrl ?>/">Beranda</a><span>/</span><span>Fitur</span></div>
      </div>
    </section>

    <section class="feature-details section-container">
      <div class="section-heading">
        <span class="section-kicker">DALAM SATU SISTEM</span>
        <h2>Dari bimbingan sampai hasil akhir.</h2>
        <p>Fitur SIDANG mencakup tahapan utama seminar proposal dan sidang skripsi.</p>
      </div>
      <div class="feature-detail-grid">
        <article class="feature-detail-card">
          <span class="detail-number">01</span>
          <span class="detail-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
          </span>
          <h3>Bimbingan proposal dan skripsi</h3>
          <p>Kelola jadwal bimbingan, catatan perkembangan, dan informasi mahasiswa bimbingan.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">02</span>
          <span class="detail-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          </span>
          <h3>Pengajuan dan penjadwalan</h3>
          <p>Dukung pengajuan seminar proposal dan sidang skripsi beserta pengaturan jadwal kegiatan.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">03</span>
          <span class="detail-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          </span>
          <h3>Penilaian dan rubrik</h3>
          <p>Kelola proses penilaian proposal dan skripsi serta rubrik yang digunakan dalam kegiatan.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">04</span>
          <span class="detail-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/></svg>
          </span>
          <h3>Rekap hasil</h3>
          <p>Lihat rangkuman hasil seminar proposal dan sidang skripsi sesuai akses pengguna.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">05</span>
          <span class="detail-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
          </span>
          <h3>Catatan revisi</h3>
          <p>Pantau tindak lanjut revisi proposal dan skripsi dari pembimbing maupun penguji.</p>
        </article>
        <article class="feature-detail-card">
          <span class="detail-number">06</span>
          <span class="detail-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
          <h3>Pengelolaan akademik</h3>
          <p>Bantu komite mengatur data mahasiswa, dosen, kegiatan, program studi, kelas, dan lokasi.</p>
        </article>
      </div>
    </section>

    <section class="feature-roles">
      <div class="section-container feature-roles-inner">
        <div><span class="section-kicker">AKSES BERDASARKAN PERAN</span><h2>Fitur yang relevan untuk setiap pengguna.</h2></div>
        <p>Mahasiswa memantau prosesnya, dosen membimbing dan menilai, sementara komite mengelola kegiatan dan data pendukung.</p>
      </div>
    </section>

    <section class="about-callout section-container">
      <div class="about-callout-copy">
        <span class="section-kicker">MULAI MENGGUNAKAN SIDANG</span>
        <h2>Masuk untuk melihat ruang kerjamu.</h2>
      </div>
      <a class="button button-primary" href="<?= $baseUrl ?>/auth">Masuk ke SIDANG <span aria-hidden="true">→</span></a>
    </section>
  </main>
<?php require __DIR__ . '/partials/footer.php'; ?>
