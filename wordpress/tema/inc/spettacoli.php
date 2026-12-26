<?php
/**
 * Spettacoli: si aggiungono dal pannello, voce "Spettacoli".
 * Da ogni scheda nascono da soli la pagina, il riquadro nella pagina Spettacoli e la voce nel menu.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ffr_campi_spettacolo() {
	return array(
		'occhiello' => array( 'Scritta sopra il titolo', 'Spettacolo dal vivo' ),
		'genere'    => array( 'Genere', 'Giocoleria comica' ),
		'pubblico'  => array( 'Pubblico', 'Tutte le età' ),
		'durata'    => array( 'Durata', '45-60 minuti' ),
		'debutto'   => array( 'Debutto, se deve ancora debuttare', 'Previsto per febbraio 2027' ),
		'spazio'    => array( 'Spazio', 'Minimo 5x4 m' ),
		'dove'      => array( 'Dove', "Sia all'aperto che al chiuso" ),
		'serve'     => array( 'Cosa serve', 'Corrente elettrica' ),
	);
}

add_action( 'init', function () {
	register_post_type( 'ffr_spettacolo', array(
		'labels'            => array(
			'name'                  => 'Spettacoli',
			'singular_name'         => 'Spettacolo',
			'add_new'               => 'Aggiungi uno spettacolo',
			'add_new_item'          => 'Aggiungi uno spettacolo',
			'edit_item'             => 'Modifica lo spettacolo',
			'view_item'             => 'Vedi la pagina',
			'all_items'             => 'Tutti gli spettacoli',
			'search_items'          => 'Cerca uno spettacolo',
			'not_found'             => 'Nessuno spettacolo',
			'not_found_in_trash'    => 'Nessuno spettacolo nel cestino',
			'featured_image'        => 'Foto o locandina',
			'set_featured_image'    => 'Scegli la foto',
			'remove_featured_image' => 'Togli la foto',
			'use_featured_image'    => 'Usa questa foto',
		),
		'public'            => true,
		'show_in_nav_menus' => false, // Nel menu ci vanno già da soli.
		'menu_icon'         => 'dashicons-tickets-alt',
		'menu_position'     => 7,
		'supports'          => array( 'title', 'editor', 'thumbnail' ),
		'rewrite'           => array( 'slug' => 'spettacoli', 'with_front' => false ),
	) );
} );

add_filter( 'enter_title_here', function ( $testo, $post ) {
	return 'ffr_spettacolo' === $post->post_type ? 'Nome dello spettacolo' : $testo;
}, 10, 2 );

add_action( 'edit_form_after_title', function ( $post ) {
	if ( 'ffr_spettacolo' === $post->post_type ) {
		echo '<h2 style="padding:18px 0 0;font-size:14px">Descrizione</h2><p class="description">Racconta lo spettacolo. Con "Aggiungi media" puoi mettere altre foto: se crei una galleria, diventano foto che scorrono.</p>';
	}
} );

add_action( 'add_meta_boxes_ffr_spettacolo', function () {
	add_meta_box( 'ffr-spettacolo', 'Scheda dello spettacolo', 'ffr_riquadro_spettacolo', 'ffr_spettacolo', 'normal', 'high' );
} );

function ffr_riquadro_spettacolo( $post ) {
	wp_nonce_field( 'ffr_spettacolo', 'ffr_spettacolo_nonce' );
	echo '<p class="description">I campi lasciati vuoti non compaiono sul sito.</p><table class="form-table"><tbody>';
	// "excerpt" è il riassunto di WordPress: lo salva da solo.
	echo '<tr><th><label for="ffr_frase">Frase breve</label></th><td><textarea id="ffr_frase" name="excerpt" rows="3" class="large-text">' . esc_textarea( $post->post_excerpt ) . '</textarea><p class="description">Compare nel riquadro della pagina Spettacoli e sotto il titolo.</p></td></tr>';
	foreach ( ffr_campi_spettacolo() as $campo => list( $nome, $esempio ) ) {
		printf(
			'<tr><th><label for="ffr_%1$s">%2$s</label></th><td><input type="text" id="ffr_%1$s" name="ffr_%1$s" value="%3$s" placeholder="%4$s" class="regular-text"></td></tr>',
			esc_attr( $campo ),
			esc_html( $nome ),
			esc_attr( get_post_meta( $post->ID, '_ffr_' . $campo, true ) ),
			esc_attr( 'Per esempio: ' . $esempio )
		);
	}
	echo '</tbody></table>';
}

add_action( 'save_post_ffr_spettacolo', function ( $id ) {
	if ( ! isset( $_POST['ffr_spettacolo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ffr_spettacolo_nonce'] ), 'ffr_spettacolo' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( array_keys( ffr_campi_spettacolo() ) as $campo ) {
		update_post_meta( $id, '_ffr_' . $campo, sanitize_text_field( wp_unslash( $_POST[ 'ffr_' . $campo ] ?? '' ) ) );
	}
} );

add_action( 'admin_notices', function () {
	$schermata = get_current_screen();
	if ( $schermata && 'edit-ffr_spettacolo' === $schermata->id ) {
		echo '<div class="notice notice-info"><p>Qui aggiungi gli spettacoli nuovi. <strong>Il Piccolo Circo degli Errori</strong> e <strong>SENSI</strong> si modificano da <a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">Pagine</a>.</p></div>';
	}
} );

function ffr_spettacoli() {
	return get_posts( array( 'post_type' => 'ffr_spettacolo', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'ASC' ) );
}

function ffr_valore_spettacolo( $id, $campo ) {
	return (string) get_post_meta( $id, '_ffr_' . $campo, true );
}

/** Le due etichette: pubblico, poi debutto oppure durata. */
function ffr_etichette_spettacolo( $id ) {
	$debutto  = ffr_valore_spettacolo( $id, 'debutto' );
	$pubblico = ffr_valore_spettacolo( $id, 'pubblico' );
	$altra    = $debutto ? 'Debutto: ' . $debutto : ffr_valore_spettacolo( $id, 'durata' );
	if ( ! $pubblico && ! $altra ) {
		return '';
	}
	return '<p class="taglist">'
		. ( $pubblico ? '<span class="pill fill">' . esc_html( $pubblico ) . '</span>' : '' )
		. ( $altra ? '<span class="pill">' . esc_html( $altra ) . '</span>' : '' )
		. '</p>';
}

/** [spettacoli]: i riquadri degli spettacoli del pannello, nella pagina Spettacoli. */
add_shortcode( 'spettacoli', function () {
	$html = '';
	foreach ( ffr_spettacoli() as $spettacolo ) {
		$foto  = get_the_post_thumbnail( $spettacolo, 'large' );
		$html .= '<div class="card card-click">'
			. ( $foto ? '<div class="thumb show-thumb">' . $foto . '</div>' : '' )
			. ffr_etichette_spettacolo( $spettacolo->ID )
			. '<h3>' . esc_html( get_the_title( $spettacolo ) ) . '</h3>'
			. ( $spettacolo->post_excerpt ? '<p>' . esc_html( $spettacolo->post_excerpt ) . '</p>' : '' )
			. '<p class="card-link"><a href="' . esc_url( get_permalink( $spettacolo ) ) . '">Scopri lo spettacolo</a></p></div>';
	}
	return $html;
} );

/** Aggiunge gli spettacoli del pannello sotto la voce "Spettacoli", prima di "Tutte le prossime date". */
function ffr_menu_spettacoli( $voci, $figli ) {
	$pagina = get_page_by_path( 'spettacoli' );
	$date   = get_page_by_path( 'prossime-date' );
	foreach ( $voci as $voce ) {
		if ( ! $pagina || 'page' !== $voce->object || (int) $voce->object_id !== $pagina->ID ) {
			continue;
		}
		$sotto = $figli[ $voce->ID ] ?? array();
		$nuove = array_map( function ( $spettacolo ) {
			return (object) array(
				'ID'        => 0,
				'object'    => 'ffr_spettacolo',
				'object_id' => $spettacolo->ID,
				'url'       => get_permalink( $spettacolo ),
				'title'     => get_the_title( $spettacolo ),
			);
		}, ffr_spettacoli() );
		$punto = count( $sotto );
		foreach ( $sotto as $numero => $figlio ) {
			if ( $date && 'page' === $figlio->object && (int) $figlio->object_id === $date->ID ) {
				$punto = $numero;
			}
		}
		array_splice( $sotto, $punto, 0, $nuove );
		$figli[ $voce->ID ] = $sotto;
		break;
	}
	return $figli;
}

// Le gallerie nella descrizione diventano foto che scorrono (js/prepara.js).
add_filter( 'post_gallery', function ( $html, $opzioni ) {
	if ( ! is_singular( 'ffr_spettacolo' ) || empty( $opzioni['ids'] ) ) {
		return $html;
	}
	$foto = '';
	foreach ( wp_parse_id_list( $opzioni['ids'] ) as $id ) {
		$foto .= wp_get_attachment_image( $id, 'large' );
	}
	return $foto ? '<figure class="wp-block-gallery carousel">' . $foto . '</figure>' : $html;
}, 10, 2 );

/**
 * Una volta sola, dopo l'aggiornamento del tema: mette [spettacoli] in coda ai riquadri
 * della pagina Spettacoli già esistente e attiva gli indirizzi delle nuove pagine.
 */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_spettacoli_pronti' ) || 'fatto' !== get_option( 'ffr_semina' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$pagina = get_page_by_path( 'spettacoli' );
	if ( $pagina && ! has_shortcode( $pagina->post_content, 'spettacoli' ) ) {
		$blocco  = "<!-- wp:shortcode -->\n[spettacoli]\n<!-- /wp:shortcode -->";
		$fine    = "</div>\n<!-- /wp:group -->\n\n<!-- wp:group {\"className\":\"banner mt-26\"} -->";
		$testo   = $pagina->post_content;
		$testo   = 1 === substr_count( $testo, $fine )
			? str_replace( $fine, "\n\n" . $blocco . $fine, $testo )
			: $testo . "\n\n<!-- wp:group {\"className\":\"grid g-2 mt-26\"} -->\n<div class=\"wp-block-group grid g-2 mt-26\">" . $blocco . "</div>\n<!-- /wp:group -->";
		wp_update_post( wp_slash( array( 'ID' => $pagina->ID, 'post_content' => $testo ) ) );
	}
	flush_rewrite_rules();
	update_option( 'ffr_spettacoli_pronti', 1 );
}, 20 );
