<?php
/**
 * Colonna accanto agli articoli del blog: fino a tre articoli simili e l'invito alla newsletter.
 * Finché gli articoli sono pochi, i posti liberi vanno agli spettacoli.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Prima gli articoli con un'etichetta o una categoria in comune, poi i più recenti. */
function ffr_articoli_simili( $id, $quanti ) {
	$base      = array( 'numberposts' => $quanti, 'fields' => 'ids' );
	$categorie = array_diff( wp_get_post_categories( $id ), array( (int) get_option( 'default_category' ) ) );
	$etichette = wp_get_post_tags( $id, array( 'fields' => 'ids' ) );
	$simili    = array();
	if ( $etichette ) {
		$simili = get_posts( $base + array( 'tag__in' => $etichette, 'exclude' => array( $id ) ) );
	}
	if ( $categorie && count( $simili ) < $quanti ) {
		$simili = array_merge( $simili, get_posts( $base + array( 'category__in' => $categorie, 'exclude' => array_merge( array( $id ), $simili ) ) ) );
	}
	$trovati = count( $simili );
	if ( $trovati < $quanti ) {
		$simili = array_merge( $simili, get_posts( $base + array( 'exclude' => array_merge( array( $id ), $simili ) ) ) );
	}
	return array( array_slice( $simili, 0, $quanti ), $trovati > 0 );
}

/** Gli spettacoli: le due pagine del sito e quelli aggiunti dal pannello. */
function ffr_spettacoli_colonna() {
	$voci = array();
	foreach ( array(
		'piccolo-circo-degli-errori' => 'piccolo-circo/scheda.webp',
		'sensi'                      => 'sensi-work-in-progress.webp',
	) as $slug => $foto ) {
		$pagina = get_page_by_path( $slug );
		if ( $pagina && 'publish' === $pagina->post_status ) {
			$voci[] = array( $pagina, '<img src="' . esc_url( get_template_directory_uri() . '/sito/image/' . $foto ) . '" alt="" loading="lazy">' );
		}
	}
	foreach ( ffr_spettacoli() as $spettacolo ) {
		$voci[] = array( $spettacolo, get_the_post_thumbnail( $spettacolo, 'medium', array( 'alt' => '' ) ) );
	}
	return $voci;
}

function ffr_voce_colonna( $voce, $foto, $nota ) {
	echo '<a class="accanto-voce" href="' . esc_url( get_permalink( $voce ) ) . '">' . $foto
		. '<span><strong>' . esc_html( get_the_title( $voce ) ) . '</strong><span>' . esc_html( $nota ) . '</span></span></a>';
}

function ffr_colonna_articolo( $id, $blog ) {
	$posti = 3;
	list( $articoli, $simili ) = ffr_articoli_simili( $id, $posti );
	$spettacoli = array_slice( ffr_spettacoli_colonna(), 0, $posti - count( $articoli ) );

	echo '<aside class="accanto" aria-label="Altro da leggere e da vedere"><div class="accanto-dentro">';
	if ( $articoli ) {
		echo '<h2>' . ( $simili ? 'Articoli simili' : 'Altri articoli' ) . '</h2>';
		foreach ( $articoli as $articolo ) {
			$data = get_the_date( 'j', $articolo ) . ' ' . ffr_mesi()[ (int) get_the_date( 'n', $articolo ) - 1 ] . ' ' . get_the_date( 'Y', $articolo );
			ffr_voce_colonna( $articolo, get_the_post_thumbnail( $articolo, 'medium', array( 'alt' => '' ) ), $data );
		}
	}
	if ( $spettacoli ) {
		echo '<h2>I miei spettacoli</h2>';
		foreach ( $spettacoli as list( $spettacolo, $foto ) ) {
			ffr_voce_colonna( $spettacolo, $foto, 'Scopri lo spettacolo' );
		}
	}
	echo '<a class="accanto-newsletter" href="' . esc_url( $blog . '#newsletter' ) . '"><strong>Ti scrivo io!</strong>Lascia la tua email e ti avviso quando esce un nuovo articolo.</a>';
	echo '</div></aside>';
}
