<?php
/**
 * Home: le fasce della pagina hanno già la loro larghezza (gruppi "wrap").
 */
get_header();
the_post();
?>
<section class="page is-active hero" id="home">
<?php the_content(); ?>
</section>
<?php
get_footer();
