<?php
/**
 * Alla prima attivazione crea pagine, foto, menu e date uguali al sito attuale.
 * Si può interrompere e riprende da dove era rimasta. Non tocca mai pagine già esistenti.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || 'fatto' === get_option( 'ffr_semina' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	ffr_semina();
} );

function ffr_semina() {
	if ( get_transient( 'ffr_semina_in_corso' ) ) {
		return;
	}
	set_transient( 'ffr_semina_in_corso', 1, 2 * MINUTE_IN_SECONDS );
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$cartella = get_template_directory();
	$dati     = json_decode( file_get_contents( $cartella . '/contenuti/pagine.json' ), true );
	$foto     = get_option( 'ffr_semina_foto', array() );
	$pagine   = get_option( 'ffr_semina_pagine', array() );

	foreach ( $dati['foto'] as $segnaposto => $voce ) {
		if ( isset( $foto[ $segnaposto ] ) && get_post( $foto[ $segnaposto ] ) ) {
			continue;
		}
		$copia = wp_tempnam( basename( $voce['file'] ) );
		copy( $cartella . '/sito/image/' . $voce['file'], $copia );
		$id = media_handle_sideload( array( 'name' => basename( $voce['file'] ), 'tmp_name' => $copia ), 0 );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $copia );
			ffr_semina_errore( $voce['file'] . ': ' . $id->get_error_message() );
			return;
		}
		if ( $voce['alt'] ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $voce['alt'] ) );
		}
		$foto[ $segnaposto ] = $id;
		update_option( 'ffr_semina_foto', $foto, false );
	}

	// Prima le pagine vuote, così i collegamenti tra una e l'altra hanno già l'indirizzo giusto.
	foreach ( $dati['pagine'] as $slug => $pagina ) {
		if ( isset( $pagine[ $slug ] ) && get_post( $pagine[ $slug ] ) ) {
			continue;
		}
		$id = wp_insert_post( wp_slash( array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_name'    => $slug,
			'post_title'   => $pagina['titolo'],
			'post_excerpt' => $pagina['descrizione'],
		) ), true );
		if ( is_wp_error( $id ) ) {
			ffr_semina_errore( $pagina['titolo'] . ': ' . $id->get_error_message() );
			return;
		}
		$pagine[ $slug ] = $id;
		update_option( 'ffr_semina_pagine', $pagine, false );
	}

	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );

	foreach ( $dati['pagine'] as $slug => $pagina ) {
		if ( 'draft' !== get_post_status( $pagine[ $slug ] ) ) {
			continue;
		}
		wp_update_post( wp_slash( array(
			'ID'           => $pagine[ $slug ],
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_content' => ffr_semina_contenuto( $pagina['contenuto'], $foto ),
		) ) );
	}

	ffr_semina_impostazioni( $pagine );
	ffr_semina_menu( $pagine );
	ffr_semina_date( $dati['date'], $pagine );
	ffr_semina_articolo( $dati['articolo'], $foto );

	flush_rewrite_rules();
	update_option( 'ffr_semina', 'fatto' );
	delete_option( 'ffr_semina_errore' );
	delete_transient( 'ffr_semina_in_corso' );
}

/** Mette numeri e indirizzi veri al posto dei segnaposto. */
function ffr_semina_contenuto( $testo, $foto ) {
	foreach ( $foto as $segnaposto => $id ) {
		$testo = str_replace(
			array( 'http://foto.invalid/' . $segnaposto, (string) $segnaposto ),
			array( wp_get_attachment_url( $id ), (string) $id ),
			$testo
		);
	}
	return str_replace( 'http://sito.invalid', untrailingslashit( home_url() ), $testo );
}

function ffr_semina_impostazioni( $pagine ) {
	$impostazioni = array(
		'blogname'                     => 'FFRadiologica',
		'blogdescription'              => 'La Medicina e la Scienza diventano Spettacolo',
		'show_on_front'                => 'page',
		'page_on_front'                => $pagine['home'],
		'page_for_posts'               => $pagine['blog'],
		'wp_page_for_privacy_policy'   => $pagine['privacy'],
		'timezone_string'              => 'Europe/Rome',
		'blog_public'                  => ffr_in_prova() ? 0 : 1,
		'comment_moderation'           => 1,
		'show_avatars'                 => 0,
		'show_comments_cookies_opt_in' => 0,
		'default_ping_status'          => 'closed',
		'default_pingback_flag'        => 0,
	);
	foreach ( $impostazioni as $nome => $valore ) {
		update_option( $nome, $valore );
	}
	// I contenuti di esempio di WordPress, solo se nessuno li ha modificati.
	foreach ( array( 'post' => array( 'hello-world', 'ciao-mondo' ), 'page' => array( 'sample-page', 'pagina-di-esempio' ) ) as $tipo => $nomi ) {
		foreach ( $nomi as $nome ) {
			$esempio = get_page_by_path( $nome, OBJECT, $tipo );
			if ( $esempio && $esempio->post_date === $esempio->post_modified ) {
				wp_trash_post( $esempio->ID );
			}
		}
	}
}

function ffr_semina_menu( $pagine ) {
	$menu = array(
		'principale' => array( 'Menu in alto', array( 'home' => 'Home', 'chi-sono' => 'Chi sono', 'spettacoli' => 'Spettacoli', '>piccolo-circo-degli-errori' => 'Il Piccolo Circo degli Errori', '>sensi' => 'SENSI: a Science Show', '>prossime-date' => 'Tutte le prossime date', 'blog' => 'Blog', 'contatti' => 'Contattami' ) ),
		'piede'      => array( 'Menu in fondo', array( 'home' => 'Home', 'chi-sono' => 'Chi sono', 'spettacoli' => 'Spettacoli', 'blog' => 'Blog', 'contatti' => 'Contattami', 'privacy' => 'Privacy e cookie' ) ),
	);
	$posizioni = get_theme_mod( 'nav_menu_locations', array() );
	foreach ( $menu as $posizione => list( $nome, $voci ) ) {
		if ( ! empty( $posizioni[ $posizione ] ) || wp_get_nav_menu_object( $nome ) ) {
			continue;
		}
		$id    = wp_create_nav_menu( $nome );
		$padre = 0;
		foreach ( $voci as $slug => $titolo ) {
			$sotto = '>' === $slug[0];
			$voce  = wp_update_nav_menu_item( $id, 0, array(
				'menu-item-title'     => $titolo,
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $pagine[ ltrim( $slug, '>' ) ],
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $sotto ? $padre : 0,
			) );
			if ( ! $sotto ) {
				$padre = $voce;
			}
		}
		$posizioni[ $posizione ] = $id;
	}
	set_theme_mod( 'nav_menu_locations', $posizioni );
}

function ffr_semina_date( $date, $pagine ) {
	if ( get_posts( array( 'post_type' => 'ffr_data', 'post_status' => 'any', 'posts_per_page' => 1 ) ) ) {
		return;
	}
	foreach ( $date as $data ) {
		$id = wp_insert_post( wp_slash( array( 'post_type' => 'ffr_data', 'post_status' => 'publish', 'post_title' => $data['titolo'] ) ) );
		foreach ( array_keys( ffr_campi_data() ) as $campo ) {
			update_post_meta( $id, '_ffr_' . $campo, wp_slash( $data[ $campo ] ) );
		}
		update_post_meta( $id, '_ffr_pagina', $pagine[ $data['pagina'] ] );
	}
}

function ffr_semina_articolo( $articolo, $foto ) {
	if ( get_page_by_path( $articolo['slug'], OBJECT, 'post' ) ) {
		return;
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'post_name'      => $articolo['slug'],
		'post_title'     => $articolo['titolo'],
		'post_excerpt'   => $articolo['riassunto'],
		'post_content'   => ffr_semina_contenuto( $articolo['contenuto'], $foto ),
		'comment_status' => 'open',
	) ) );
	set_post_thumbnail( $id, $foto[ $articolo['foto'] ] );
}

function ffr_semina_errore( $messaggio ) {
	update_option( 'ffr_semina_errore', $messaggio, false );
	delete_transient( 'ffr_semina_in_corso' );
}

add_action( 'admin_notices', function () {
	$errore = get_option( 'ffr_semina_errore' );
	if ( $errore ) {
		echo '<div class="notice notice-error"><p><strong>FFRadiologica:</strong> la creazione delle pagine si è fermata (' . esc_html( $errore ) . '). Ricarica questa pagina per riprovare.</p></div>';
	}
} );
