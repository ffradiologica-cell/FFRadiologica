<?php
get_header();
the_post();
$id       = get_the_ID();
$contatti = get_page_by_path( 'contatti' );
$contatti = $contatti ? get_permalink( $contatti ) : home_url( '/' );
$elenco   = get_page_by_path( 'spettacoli' );
$testo    = trim( get_the_content() );
$righe    = array();
foreach ( array( 'genere' => 'Genere', 'pubblico' => 'Pubblico', 'debutto' => 'Debutto', 'durata' => 'Durata', 'spazio' => 'Spazio', 'dove' => 'Dove', 'serve' => 'Cosa serve' ) as $campo => $nome ) {
	$valore = ffr_valore_spettacolo( $id, $campo );
	if ( $valore ) {
		$righe[ $nome ] = $valore;
	}
}
?>
<section class="page is-active" id="spettacolo">
  <div class="wrap">
    <?php if ( $elenco ) : ?>
      <p class="post-back"><a href="<?php echo esc_url( get_permalink( $elenco ) ); ?>">Tutti gli spettacoli</a></p>
    <?php endif; ?>
    <div class="show-hero<?php echo has_post_thumbnail() ? '' : ' senza-foto'; ?>">
      <div>
        <p class="eyebrow"><?php echo esc_html( ffr_valore_spettacolo( $id, 'occhiello' ) ?: 'Spettacolo dal vivo' ); ?></p>
        <h1><?php echo preg_replace( '/(\S+)$/u', '<span class="text-highlight">$1</span>', esc_html( trim( get_the_title() ) ) ); ?></h1>
        <?php if ( has_excerpt() ) : ?>
          <p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
        <?php endif; ?>
        <?php echo ffr_etichette_spettacolo( $id ); ?>
        <div class="cta-row"><a class="btn btn-donate freccia" href="<?php echo esc_url( $contatti ); ?>">Richiedi questo spettacolo</a></div>
      </div>
      <?php the_post_thumbnail( 'large', array( 'class' => 'show-poster' ) ); ?>
    </div>
    <?php if ( $testo || $righe ) : ?>
    <div class="show-about<?php echo $testo && $righe ? '' : ' una-colonna'; ?>">
      <?php if ( $testo ) : ?>
        <div class="show-testo"><h2>Lo spettacolo</h2><?php the_content(); ?></div>
      <?php endif; ?>
      <?php if ( $righe ) : ?>
        <dl class="facts">
          <?php foreach ( $righe as $nome => $valore ) : ?>
            <div class="fact"><dt class="k"><?php echo esc_html( $nome ); ?></dt><dd class="v"><?php echo esc_html( $valore ); ?></dd></div>
          <?php endforeach; ?>
        </dl>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="banner">
      <div><h2>Vuoi questo spettacolo al tuo evento?</h2><p>Scrivimi per avere più informazioni per festival, scuole o eventi privati.</p></div>
      <a class="btn btn-primary" href="<?php echo esc_url( $contatti ); ?>">Scrivimi</a>
    </div>
  </div>
</section>
<?php
get_footer();
