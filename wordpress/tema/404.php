<?php get_header(); ?>
<section class="page is-active" id="non-trovata">
  <div class="wrap nf-layout">
    <div class="char-404-wrap">
      <svg class="bubble" viewBox="0 0 210 130" aria-hidden="true"><path d="M34 22 C 72 4, 152 4, 184 26 C 206 42, 202 74, 174 86 C 176 98, 182 110, 192 122 C 172 116, 158 104, 150 92 C 112 100, 52 100, 24 80 C 4 66, 6 36, 34 22 Z" fill="#fff" stroke="#141410" stroke-width="5.5" stroke-linejoin="round" stroke-linecap="round"/><text x="100" y="64" text-anchor="middle" font-family="Permanent Marker, cursive" font-size="40" fill="#141410">Ops...</text></svg>
      <img class="char char-404" src="<?php echo esc_url( get_template_directory_uri() ); ?>/sito/image/personaggio-in-piedi.webp" alt="" width="239" height="720">
    </div>
    <div>
    <div class="sec-head"><span class="eyebrow">Errore 404</span><h2>Questa pagina <span class="text-highlight">non esiste</span></h2>
      <p class="lead">Forse il link è sbagliato o la pagina è stata spostata. Nessuna diagnosi grave: puoi tornare alla home o scrivermi se cercavi qualcosa in particolare.</p></div>
    <div class="hero-actions" style="display:flex;flex-wrap:wrap;gap:16px;margin-top:28px">
      <a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">Torna alla home</a>
      <a class="btn btn-ghost" href="<?php echo esc_url( home_url( '/contatti/' ) ); ?>">Contattami</a>
    </div>
    </div>
  </div>
</section>
<?php get_footer();
