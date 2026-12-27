</main>

<footer>
  <div class="wrap foot">
    <div>
      <div class="brand" style="cursor:default;margin-bottom:8px"><?php echo ffr_logo(); ?></div>
      <small>La Medicina e la Scienza diventano Spettacolo.</small>
    </div>
    <nav class="foot-nav" aria-label="Navigazione a pie di pagina"><?php ffr_menu( 'piede', false ); ?></nav>
    <nav class="foot-social" aria-label="Contatti social">
      <span>Seguimi</span>
      <a href="https://www.instagram.com/ffradiologica/" target="_blank" rel="noopener" aria-label="Instagram FFRadiologica"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg></a>
      <a href="https://www.tiktok.com/@ffradiologica" target="_blank" rel="noopener" aria-label="TikTok FFRadiologica"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 8v8a3 3 0 11-3-3M14 4c.5 3 2.5 4.5 5 4.8"/><path d="M14 4v10"/></svg></a>
      <a href="https://www.youtube.com/@FFRadiologica" target="_blank" rel="noopener" aria-label="YouTube FFRadiologica"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12s0-3.4-.4-5a2.8 2.8 0 0 0-2-2C17.9 4.5 12 4.5 12 4.5s-5.9 0-7.6.5a2.8 2.8 0 0 0-2 2C2 8.6 2 12 2 12s0 3.4.4 5a2.8 2.8 0 0 0 2 2c1.7.5 7.6.5 7.6.5s5.9 0 7.6-.5a2.8 2.8 0 0 0 2-2c.4-1.6.4-5 .4-5z"/><path d="M10 9l5 3-5 3z"/></svg></a>
    </nav>
    <small>© <?php echo esc_html( wp_date( 'Y' ) ); ?> FFRadiologica<br>Francesco Farioli<br>P. IVA 04227430362</small>
  </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
