<?php
/**
 * Da copia di prova a sito ufficiale: vecchi indirizzi, informativa privacy, passaggio al dominio vero.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Dopo il passaggio, l'indirizzo di prova porta al sito ufficiale.
add_action( 'template_redirect', function () {
	if ( ! ffr_in_prova() && 0 === stripos( $_SERVER['HTTP_HOST'] ?? '', 'prova.' ) ) {
		wp_safe_redirect( untrailingslashit( home_url() ) . ( $_SERVER['REQUEST_URI'] ?? '/' ), 301 );
		exit;
	}
}, 0 );

// Gli indirizzi del vecchio sito (chi-sono.html) portano alle pagine nuove.
add_action( 'template_redirect', function () {
	$percorso = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( ! preg_match( '#^/([a-z0-9-]+)\.html$#', $percorso, $trovato ) ) {
		return;
	}
	$pagina = 'index' === $trovato[1] ? 0 : get_page_by_path( $trovato[1] );
	if ( 0 === $pagina || ( $pagina && 'publish' === $pagina->post_status ) ) {
		wp_safe_redirect( $pagina ? get_permalink( $pagina ) : home_url( '/' ), 301 );
		exit;
	}
}, 1 );

// Il nome utente con cui si entra nel pannello non deve essere pubblico.
add_filter( 'wp_sitemaps_add_provider', function ( $elenco, $nome ) {
	return 'users' === $nome ? false : $elenco;
}, 10, 2 );
add_action( 'template_redirect', function () {
	if ( is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );
add_filter( 'rest_endpoints', function ( $indirizzi ) {
	if ( ! is_user_logged_in() ) {
		foreach ( array_keys( $indirizzi ) as $indirizzo ) {
			if ( 0 === strpos( $indirizzo, '/wp/v2/users' ) ) {
				unset( $indirizzi[ $indirizzo ] );
			}
		}
	}
	return $indirizzi;
} );
add_filter( 'oembed_response_data', function ( $dati ) {
	unset( $dati['author_name'], $dati['author_url'] );
	return $dati;
} );
add_filter( 'the_author', function ( $nome ) {
	return is_feed() ? 'FFRadiologica' : $nome;
} );

/** Una volta sola: l'informativa parla di OVHcloud e dei commenti. Cambia solo le frasi ancora uguali all'originale. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_privacy_ovh' ) || 'fatto' !== get_option( 'ffr_semina' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$pagina = get_page_by_path( 'privacy' );
	if ( $pagina ) {
		$dati  = "ricevono gli stessi dati tecnici.</p>\n<!-- /wp:paragraph -->";
		$frasi = array(
			'quando mi scrivi o quando ti iscrivi alla newsletter.</li>' => 'quando mi scrivi, quando lasci un commento o quando ti iscrivi alla newsletter.</li>',
			'Ultimo aggiornamento: 26 dicembre 2026' => 'Ultimo aggiornamento: 27 dicembre 2026',
			'Il sito è ospitato su GitHub Pages (servizio di GitHub, Inc.).' => 'Il sito è ospitato sui server di OVHcloud (gruppo OVH, Francia).',
			$dati => $dati . "\n\n<!-- wp:paragraph -->\n<p><strong>Dati dei commenti.</strong> Se commenti un articolo, tratto il nome che scegli, il tuo indirizzo email, il testo del commento, la data e i dati tecnici dell'invio (indirizzo IP e browser), che servono a difendere il sito dallo spam. Leggo ogni commento prima di pubblicarlo. Sul sito compaiono solo nome, data e testo: l'email non viene pubblicata.</p>\n<!-- /wp:paragraph -->",
			'<p>Per rispondere ai tuoi messaggi, valutare' => '<p>Per rispondere ai tuoi messaggi, pubblicare i tuoi commenti, valutare',
			'la newsletter si basa sul tuo consenso (art. 6.1.a), che puoi revocare in ogni momento.' => 'la newsletter e la pubblicazione dei commenti si basano sul tuo consenso (art. 6.1.a), che puoi revocare in ogni momento.',
			'resta in archivio finché non ti cancelli.' => 'resta in archivio finché non ti cancelli. I commenti e i loro dati restano finché l\'articolo è online o finché non mi chiedi di cancellarli.',
			'GitHub per l\'hosting del sito' => 'OVHcloud per l\'hosting del sito',
		);
		$testo = str_replace( array_keys( $frasi ), array_values( $frasi ), $pagina->post_content );
		if ( $testo !== $pagina->post_content ) {
			wp_update_post( wp_slash( array( 'ID' => $pagina->ID, 'post_content' => $testo ) ) );
		}
	}
	update_option( 'ffr_privacy_ovh', 1 );
}, 30 );

/** Una volta sola: partita IVA e misurazione di aperture e clic nella newsletter. Cambia solo le frasi ancora uguali all'originale. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_privacy_newsletter' ) || ! get_option( 'ffr_privacy_ovh' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$pagina = get_page_by_path( 'privacy' );
	if ( $pagina ) {
		$iscrizione = "senza, semplicemente non ricevi la newsletter.</p>\n<!-- /wp:paragraph -->";
		$frasi      = array(
			'Il titolare del trattamento è Francesco Farioli / FFRadiologica.' => 'Il titolare del trattamento è Francesco Farioli / FFRadiologica, P. IVA 04227430362.',
			$iscrizione => $iscrizione . "\n\n<!-- wp:paragraph -->\n<p><strong>Aperture e clic nelle email.</strong> Le email della newsletter possono contenere una piccola immagine invisibile (pixel di tracciamento) e link che registrano se e quando apri il messaggio e su cosa clicchi. Mi serve per capire quali contenuti interessano e migliorare la newsletter. I dati sono raccolti tramite EmailOctopus. Se vuoi continuare a ricevere la newsletter senza questa misurazione, scrivimi: puoi chiederlo in ogni momento.</p>\n<!-- /wp:paragraph -->",
			'la newsletter e la pubblicazione dei commenti si basano' => 'la newsletter, la misurazione di aperture e clic nelle sue email e la pubblicazione dei commenti si basano',
			'resta in archivio finché non ti cancelli.' => 'resta in archivio finché non ti cancelli, insieme ai dati su aperture e clic.',
			' Anche le email della newsletter sono inviate senza tracciare aperture e clic. Non è quindi necessario un banner per il consenso.' => ' Non è quindi necessario un banner per il consenso. Le email della newsletter, invece, possono misurare aperture e clic, come spiegato al punto 2.',
		);
		$testo = str_replace( array_keys( $frasi ), array_values( $frasi ), $pagina->post_content );
		if ( $testo !== $pagina->post_content ) {
			wp_update_post( wp_slash( array( 'ID' => $pagina->ID, 'post_content' => $testo ) ) );
		}
	}
	update_option( 'ffr_privacy_newsletter', 1 );
}, 31 );

/** Una volta sola, appena l'indirizzo diventa www.ffradiologica.it: collegamenti, Google e articolo di esempio. */
add_action( 'init', function () {
	if ( ffr_in_prova() || get_option( 'ffr_ufficiale' ) || ! add_option( 'ffr_ufficiale', 1 ) ) {
		return;
	}
	global $wpdb;
	foreach ( array( 'https', 'http' ) as $schema ) {
		$wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->posts} SET post_content = REPLACE( post_content, %s, %s ) WHERE post_type <> 'revision'",
			$schema . '://prova.ffradiologica.it',
			untrailingslashit( home_url() )
		) );
	}
	wp_cache_flush();
	update_option( 'blog_public', 1 );
	$esempio = get_page_by_path( 'articolo-di-esempio', OBJECT, 'post' );
	if ( $esempio && 'publish' === $esempio->post_status && 'Articolo di esempio' === $esempio->post_title ) {
		wp_update_post( array( 'ID' => $esempio->ID, 'post_status' => 'draft' ) );
	}
}, 99 );
