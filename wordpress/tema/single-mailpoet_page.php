<?php
/** Pagine di servizio di MailPoet: conferma, gestione e cancellazione dell'iscrizione. */
get_header();
the_post();
?>
<section class="page is-active">
  <div class="wrap pagina-newsletter">
    <h1><?php the_title(); ?></h1>
<?php the_content(); ?>
  </div>
</section>
<?php
get_footer();
