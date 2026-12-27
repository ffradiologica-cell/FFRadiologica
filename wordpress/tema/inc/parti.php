<?php
/**
 * Pezzi riutilizzabili: menu, newsletter, elenchi di articoli.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Il menu scelto in Aspetto > Menu, con lo stesso HTML del sito originale. */
function ffr_menu( $posizione, $con_sottomenu = true ) {
	$posizioni = get_nav_menu_locations();
	$voci      = empty( $posizioni[ $posizione ] ) ? array() : wp_get_nav_menu_items( $posizioni[ $posizione ] );
	if ( ! $voci ) {
		return;
	}
	$attuale = is_home() || is_singular( 'post' ) || is_archive() ? (int) get_option( 'page_for_posts' ) : get_queried_object_id();
	$figli   = array();
	foreach ( $voci as $voce ) {
		$figli[ (int) $voce->menu_item_parent ][] = $voce;
	}
	if ( $con_sottomenu ) {
		$figli = ffr_menu_spettacoli( $voci, $figli );
	}
	$qui     = function ( $voce ) use ( $attuale ) {
		return in_array( $voce->object, array( 'page', 'ffr_spettacolo' ), true ) && $attuale && (int) $voce->object_id === $attuale;
	};
	$link    = function ( $voce, $attributi = '' ) {
		return '<a href="' . esc_url( $voce->url ) . '"' . $attributi . '>' . esc_html( $voce->title ) . '</a>';
	};

	foreach ( $figli[0] ?? array() as $voce ) {
		$sotto  = $con_sottomenu ? ( $figli[ $voce->ID ] ?? array() ) : array();
		$attiva = $qui( $voce ) || array_filter( $sotto, $qui );
		$riga   = $link( $voce, $attiva && $con_sottomenu ? ' class="active"' : '' );
		if ( $sotto ) {
			$riga = '<div class="menu-group">' . $riga . '<div class="submenu">';
			foreach ( $sotto as $figlio ) {
				$riga .= $link( $figlio, $qui( $figlio ) ? ' aria-current="page"' : '' );
			}
			$riga .= '</div></div>';
		}
		echo $riga;
	}
}

function ffr_logo() {
	return '<span class="brand-mark" aria-hidden="true"><img class="brand-logo" src="' . esc_url( get_template_directory_uri() . '/sito/image/logo.png' ) . '" alt=""></span><span>FFRadiologica</span>';
}

/** [newsletter]Testo sotto il titolo[/newsletter]: il riquadro giallo con il modulo EmailOctopus. */
add_shortcode( 'newsletter', function ( $opzioni, $testo = '' ) {
	$privacy = get_page_by_path( 'privacy' );
	$mailpoet = ffr_modulo_mailpoet();
	$modulo  = 'd83d9580-0139-11f2-82ba-a5b0eba4166f';
	$testo   = trim( $testo ) ? $testo : 'Lascia la tua email e ti avviso quando esce un nuovo articolo del blog. Puoi cancellarti quando vuoi, con un clic.';

	return '<div class="newsletter' . ( is_front_page() ? ' newsletter-home' : '' ) . '" id="newsletter">'
		. '<img class="char newsletter-char" src="' . esc_url( get_template_directory_uri() . '/sito/image/personaggio-in-piedi.webp' ) . '" alt="" loading="lazy">'
		. '<div class="newsletter-body"><h2>Ti scrivo io!</h2><p>' . wp_kses_post( $testo ) . '</p>'
		. '<div class="newsletter-form">' . ( $mailpoet ? do_shortcode( '[mailpoet_form id="' . $mailpoet . '"]' ) : '<script async src="https://eomail5.com/form/' . $modulo . '.js" data-form="' . $modulo . '"></script>' ) . '</div>'
		. ( $privacy ? '<p class="newsletter-privacy">' . ( $mailpoet ? '' : 'Nelle email posso misurare aperture e clic, per capire quali contenuti interessano. ' ) . 'Qui trovi l\'<a href="' . esc_url( get_permalink( $privacy ) ) . '">informativa privacy</a>.</p>' : '' )
		. '</div></div>';
} );

/** Categoria e data dell'articolo corrente. */
function ffr_etichette_articolo() {
	$categorie = array_filter( get_the_category(), function ( $categoria ) {
		return (int) get_option( 'default_category' ) !== $categoria->term_id;
	} );
	echo '<div class="taglist">';
	if ( $categorie ) {
		echo '<span class="pill fill">' . esc_html( reset( $categorie )->name ) . '</span>';
	}
	echo '<time class="pill" datetime="' . esc_attr( get_the_date( 'Y-m-d' ) ) . '">' . esc_html( get_the_date( 'j' ) . ' ' . ffr_mesi()[ (int) get_the_date( 'n' ) - 1 ] . ' ' . get_the_date( 'Y' ) ) . '</time></div>';
}

/** Riquadro piccolo di un articolo. */
function ffr_scheda_articolo() {
	?>
	<article class="card">
		<?php if ( has_post_thumbnail() ) : ?>
			<a class="thumb comic-thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'medium_large', array( 'alt' => '' ) ); ?></a>
		<?php endif; ?>
		<?php ffr_etichette_articolo(); ?>
		<h3><?php the_title(); ?></h3>
		<p><?php echo esc_html( get_the_excerpt() ); ?></p>
		<p class="card-link"><a href="<?php the_permalink(); ?>">Leggi l'articolo</a></p>
	</article>
	<?php
}

/** Riquadro grande, per l'articolo più recente. */
function ffr_articolo_in_evidenza() {
	?>
	<article class="post-feature<?php echo has_post_thumbnail() ? '' : ' senza-foto'; ?>">
		<?php if ( has_post_thumbnail() ) : ?>
			<a class="post-feature-img" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'large', array( 'alt' => '' ) ); ?></a>
		<?php endif; ?>
		<div class="post-feature-text">
			<?php ffr_etichette_articolo(); ?>
			<h3><?php the_title(); ?></h3>
			<p><?php echo esc_html( get_the_excerpt() ); ?></p>
			<a class="btn btn-ghost freccia" href="<?php the_permalink(); ?>">Leggi l'articolo</a>
		</div>
	</article>
	<?php
}

/** [articoli]: elenco completo, nella pagina Blog. Il primo è in grande. */
add_shortcode( 'articoli', function () {
	if ( ! is_home() || ! have_posts() ) {
		return '';
	}
	ob_start();
	if ( ! is_paged() ) {
		the_post();
		ffr_articolo_in_evidenza();
	}
	if ( have_posts() ) {
		echo '<div class="grid g-2 altri-articoli">';
		while ( have_posts() ) {
			the_post();
			ffr_scheda_articolo();
		}
		echo '</div>';
	}
	the_posts_pagination( array(
		'prev_text'          => 'Più recenti',
		'next_text'          => 'Più vecchi',
		'screen_reader_text' => 'Altri articoli',
	) );
	return ob_get_clean();
} );

/** [ultimi_articoli]: i tre più recenti, nella Home. Senza articoli non mostra nulla. */
add_shortcode( 'ultimi_articoli', function () {
	$articoli = new WP_Query( array(
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) );
	if ( ! $articoli->have_posts() ) {
		return '';
	}
	ob_start();
	?>
	<div class="wrap latest">
		<div class="latest-head">
			<h2>Ultimi <span class="text-highlight">articoli</span></h2>
			<p class="card-link"><a href="<?php echo esc_url( get_permalink( (int) get_option( 'page_for_posts' ) ) ); ?>">Vai al blog</a></p>
		</div>
		<div class="grid g-3">
			<?php
			while ( $articoli->have_posts() ) {
				$articoli->the_post();
				ffr_scheda_articolo();
			}
			wp_reset_postdata();
			?>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );
