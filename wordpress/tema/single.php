<?php
get_header();
the_post();
$blog = get_permalink( (int) get_option( 'page_for_posts' ) );
?>
<section class="page is-active" id="articolo">
  <div class="wrap con-colonna">
    <article class="post">
      <a class="post-back" href="<?php echo esc_url( $blog ); ?>">Torna al blog</a>
      <?php ffr_etichette_articolo(); ?>
      <h1><?php the_title(); ?></h1>
      <?php if ( has_excerpt() ) : ?>
        <p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
      <?php endif; ?>
      <?php the_post_thumbnail( 'large', array( 'class' => ffr_classi_copertina() ) ); ?>
      <div class="post-testo"><?php the_content(); ?></div>
      <p class="post-note">I contenuti di FFRadiologica hanno finalità divulgative e non sostituiscono il parere del medico.</p>
      <a class="btn btn-primary" href="<?php echo esc_url( $blog . '#newsletter' ); ?>">Iscriviti alla newsletter</a>
    </article>
    <?php ffr_colonna_articolo( get_the_ID(), $blog ); ?>
    <?php comments_template(); ?>
  </div>
</section>
<?php
get_footer();
