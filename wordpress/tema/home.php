<?php
/**
 * Pagina Blog: testi e newsletter si modificano dalla pagina "Blog";
 * gli articoli compaiono dove c'è [articoli].
 */
get_header();
$blog = get_post( (int) get_option( 'page_for_posts' ) );
?>
<section class="page is-active" id="blog">
  <div class="wrap">
<?php echo $blog ? apply_filters( 'the_content', $blog->post_content ) : do_shortcode( '[articoli]' ); ?>
  </div>
</section>
<?php
get_footer();
