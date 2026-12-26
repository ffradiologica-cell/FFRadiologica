<?php
/**
 * Elenchi per categoria, etichetta, mese, e risultati di ricerca.
 */
get_header();
?>
<section class="page is-active" id="elenco">
  <div class="wrap">
    <a class="post-back" href="<?php echo esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ); ?>">Torna al blog</a>
    <div class="sec-head"><span class="eyebrow">Blog</span><h1><?php echo is_search() ? 'Risultati per: ' . esc_html( get_search_query() ) : wp_kses_post( get_the_archive_title() ); ?></h1></div>
    <?php if ( have_posts() ) : ?>
      <div class="grid g-2">
        <?php
        while ( have_posts() ) {
          the_post();
          ffr_scheda_articolo();
        }
        ?>
      </div>
      <?php the_posts_pagination( array( 'prev_text' => 'Più recenti', 'next_text' => 'Più vecchi', 'screen_reader_text' => 'Altri articoli' ) ); ?>
    <?php else : ?>
      <p class="lead">Qui non c'è ancora niente.</p>
    <?php endif; ?>
  </div>
</section>
<?php
get_footer();
