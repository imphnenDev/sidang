<?php
$baseUrl = htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8');
$activePage = $activePage ?? 'beranda';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#004684">
  <meta name="description" content="<?= htmlspecialchars($pageDescription ?? 'Sistem SIDANG Politeknik Negeri Jakarta untuk pengelolaan bimbingan, seminar proposal, dan sidang skripsi.', ENT_QUOTES, 'UTF-8') ?>">
  <title><?= htmlspecialchars($pageTitle ?? 'SIDANG', ENT_QUOTES, 'UTF-8') ?> — SIDANG</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/landing.css">
</head>
<body>
  <header class="site-header">
    <div class="utility-bar">
      <div class="header-inner utility-inner">
        <span>Politeknik Negeri Jakarta</span>
        <span>Jurusan Teknik Informatika dan Komputer</span>
      </div>
    </div>
    <div class="header-main">
      <div class="header-inner navigation">
        <a class="brand" href="<?= $baseUrl ?>/" aria-label="SIDANG, beranda">
          <img class="brand-logo" src="<?= $baseUrl ?>/assets/img/logoTIK.png" alt="">
          <span class="brand-copy">
            <strong>SIDANG</strong>
            <span>Sistem Penilaian Sempro dan Skripsi</span>
          </span>
        </a>

        <nav class="site-nav" aria-label="Navigasi utama">
          <button
            class="menu-button"
            type="button"
            popovertarget="landing-menu"
            popovertargetaction="toggle"
            aria-controls="landing-menu"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
              <line x1="4" y1="7" x2="20" y2="7"></line>
              <line x1="4" y1="12" x2="20" y2="12"></line>
              <line x1="4" y1="17" x2="20" y2="17"></line>
            </svg>
            <span>Menu</span>
          </button>

          <ul id="landing-menu" class="site-menu" popover="auto">
            <li><a class="nav-link<?= $activePage === 'beranda' ? ' active' : '' ?>" href="<?= $baseUrl ?>/"<?= $activePage === 'beranda' ? ' aria-current="page"' : '' ?>>Beranda</a></li>
            <li><a class="nav-link<?= $activePage === 'tentang' ? ' active' : '' ?>" href="<?= $baseUrl ?>/tentang"<?= $activePage === 'tentang' ? ' aria-current="page"' : '' ?>>Tentang</a></li>
            <li><a class="nav-link<?= $activePage === 'fitur' ? ' active' : '' ?>" href="<?= $baseUrl ?>/fitur"<?= $activePage === 'fitur' ? ' aria-current="page"' : '' ?>>Fitur</a></li>
            <li class="site-menu-cta">
              <a class="button button-primary button-small" href="<?= $baseUrl ?>/auth">Masuk <span aria-hidden="true">→</span></a>
            </li>
          </ul>
        </nav>
      </div>
    </div>
  </header>
