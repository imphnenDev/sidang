<?php $baseUrl = htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8'); ?>
  <footer class="site-footer">
    <div class="footer-inner">
      <a class="footer-brand" href="<?= $baseUrl ?>/">
        <img src="<?= $baseUrl ?>/assets/img/logoPNJ.png" alt="">
        <span>Politeknik Negeri Jakarta</span>
      </a>
      <nav class="footer-links" aria-label="Navigasi footer">
        <a href="<?= $baseUrl ?>/">Beranda</a>
        <a href="<?= $baseUrl ?>/tentang">Tentang</a>
        <a href="<?= $baseUrl ?>/fitur">Fitur</a>
        <a href="<?= $baseUrl ?>/auth">Masuk</a>
      </nav>
      <span class="footer-copy">SIDANG · Sistem Penilaian Sempro dan Skripsi</span>
    </div>
  </footer>
  <script>
    (() => {
      if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
        import('https://unpkg.com/@oddbird/popover-polyfill@latest/dist/popover.min.js').catch(() => {});
      }

      const header = document.querySelector('.site-header');
      const navRow = document.querySelector('.navigation');
      const menu = document.getElementById('landing-menu');
      if (header && navRow && menu) {
        let lastWidth = 0;
        const syncNavLayout = () => {
          const wasOpen = menu.matches(':popover-open');
          header.classList.add('is-measuring', 'is-wide');
          menu.removeAttribute('popover');
          const fitsInline = navRow.scrollWidth <= navRow.clientWidth;
          header.classList.toggle('is-wide', fitsInline);
          if (fitsInline) {
            menu.removeAttribute('popover');
          } else {
            menu.setAttribute('popover', 'auto');
            if (wasOpen) {
              try { menu.showPopover(); } catch (_) {}
            }
          }
          requestAnimationFrame(() => header.classList.remove('is-measuring'));
        };

        const observer = new ResizeObserver((entries) => {
          const width = entries[0]?.contentRect.width ?? navRow.clientWidth;
          if (header.classList.contains('is-wide') || width > lastWidth) {
            syncNavLayout();
          }
          lastWidth = width;
        });
        observer.observe(navRow);
        observer.observe(menu);
        syncNavLayout();
      }

      const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const revealTargets = document.querySelectorAll([
        '.page-banner-inner',
        '.about-heading', '.about-copy',
        '.value-section .section-heading', '.value-card',
        '.consideration-heading', '.consideration-copy',
        '.closing-inner > *',
        '.about-detail > *',
        '.purpose-section .section-heading', '.purpose-card',
        '.about-callout > *',
        '.feature-details .section-heading', '.feature-detail-card',
        '.feature-roles-inner > *'
      ].join(','));

      if (reducedMotion || !('IntersectionObserver' in window)) {
        revealTargets.forEach((element) => element.classList.add('is-revealed'));
        return;
      }

      revealTargets.forEach((element, index) => {
        element.classList.add('reveal-item', 'from-bottom');
        element.style.setProperty('--reveal-delay', `${(index % 3) * 70}ms`);
      });

      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('is-revealed');
          observer.unobserve(entry.target);
        });
      }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

      revealTargets.forEach((element) => observer.observe(element));
    })();
  </script>
</body>
</html>
