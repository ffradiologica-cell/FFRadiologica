<?php
get_header();
the_post();
?>
<section class="page is-active" id="pagina-<?php echo esc_attr( $post->post_name ); ?>">
  <div class="wrap">
<?php the_content(); ?>
  </div>
</section>
<?php
get_footer();
