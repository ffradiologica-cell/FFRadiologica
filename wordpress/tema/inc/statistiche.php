<?php
/**
 * Statistiche: Koko Analytics senza cookie per il totale delle visite; Google Analytics solo per chi accetta.
 * Banner, link in fondo alla pagina e testi della Privacy compaiono da soli quando Site Kit è collegato a Google Analytics.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Codice di Google Analytics (G-...) scelto in Site Kit; vuoto se non è collegato o se il sito è una prova. */
function ffr_codice_analytics() {
	$moduli       = (array) get_option( 'googlesitekit_active_modules', array() );
	$impostazioni = (array) get_option( 'googlesitekit_analytics-4_settings', array() );
	$codice       = (string) ( $impostazioni['measurementID'] ?? '' );
	if ( ffr_in_prova() || ! defined( 'GOOGLESITEKIT_VERSION' ) || ! in_array( 'analytics-4', $moduli, true ) ) {
		return '';
	}
	return preg_match( '/^G-[A-Z0-9]+$/', $codice ) ? $codice : '';
}

// Site Kit caricherebbe Google Analytics a tutti, anche a chi non ha accettato: lo carica invece js/statistiche.js.
add_filter( 'googlesitekit_analytics-4_tag_blocked', '__return_true' );
// Site Kit prepara comunque il collegamento ai server di Google (dns-prefetch): via anche quello.
add_filter( 'wp_resource_hints', function ( $indirizzi ) {
	return array_filter( $indirizzi, function ( $voce ) {
		$indirizzo = is_array( $voce ) ? ( $voce['href'] ?? '' ) : $voce;
		return false === strpos( (string) $indirizzo, 'googletagmanager.com' );
	} );
}, 1000 );

add_action( 'wp_enqueue_scripts', function () {
	$codice = ffr_codice_analytics();
	if ( ! $codice ) {
		return;
	}
	$dati = array(
		'codice'  => $codice,
		// Le visite di chi gestisce il sito non vanno contate.
		'escluso' => current_user_can( 'edit_posts' ),
	);
	wp_enqueue_script( 'ffr-statistiche', get_template_directory_uri() . '/js/statistiche.js', array(), wp_get_theme()->get( 'Version' ), true );
	wp_add_inline_script( 'ffr-statistiche', 'window.ffrStatistiche = ' . wp_json_encode( $dati ) . ';', 'before' );
}, 21 );

add_action( 'wp_footer', function () {
	if ( ! ffr_codice_analytics() ) {
		return;
	}
	$privacy = get_page_by_path( 'privacy' );
	?>
<section class="cookie" id="cookie" aria-labelledby="cookie-titolo" tabindex="-1" hidden>
	<button type="button" class="cookie-chiudi" data-cookie="no" aria-label="Chiudi e continua senza accettare">×</button>
	<h2 id="cookie-titolo">Posso contare la tua visita?</h2>
	<p>Vorrei usare i cookie di Google Analytics per capire quali pagine interessano e da dove arrivano i visitatori. Partono solo se accetti. Se rifiuti o chiudi con la ×, restano spenti e il sito funziona allo stesso modo.<?php if ( $privacy ) : ?> <a href="<?php echo esc_url( get_permalink( $privacy ) ); ?>">Informativa privacy e cookie</a><?php endif; ?></p>
	<div class="cookie-scelte">
		<button type="button" class="btn btn-ghost" data-cookie="no">Rifiuta</button>
		<button type="button" class="btn btn-ghost" data-cookie="si">Accetta</button>
	</div>
</section>
	<?php
}, 5 );

/** Koko Analytics conta sempre senza cookie, anche se nelle sue impostazioni è scelto "Cookie". */
function ffr_koko_senza_cookie( $impostazioni ) {
	if ( 'cookie' === ( $impostazioni['tracking_method'] ?? 'cookie' ) ) {
		$impostazioni['tracking_method'] = 'fingerprint';
	}
	return $impostazioni;
}
add_filter( 'koko_analytics_settings', 'ffr_koko_senza_cookie' );
add_filter( 'koko_analytics_sanitize_settings', 'ffr_koko_senza_cookie' );

/** Una volta sola, quando Koko Analytics è attivo: senza cookie e senza contare le visite di chi gestisce il sito. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_koko_pronto' ) || ! current_user_can( 'manage_options' ) || ! class_exists( '\KokoAnalytics\Fingerprinter' ) ) {
		return;
	}
	try {
		$impostazioni                       = (array) get_option( 'koko_analytics_settings', array() );
		$impostazioni['tracking_method']    = 'fingerprint';
		$impostazioni['exclude_user_roles'] = array( 'administrator', 'editor' );
		update_option( 'koko_analytics_settings', $impostazioni, true );
		( new \KokoAnalytics\Fingerprinter() )->create_storage_dir();
		update_option( 'ffr_koko_pronto', 1 );
	} catch ( \Throwable $errore ) {
		error_log( 'FFRadiologica, Koko Analytics: ' . $errore->getMessage() );
	}
}, 42 );

/** Cambia nella pagina Privacy solo le frasi ancora uguali all'originale e aggiorna la data. */
function ffr_aggiorna_privacy( $frasi ) {
	$pagina = get_page_by_path( 'privacy' );
	if ( ! $pagina ) {
		return;
	}
	$testo = str_replace( array_keys( $frasi ), array_values( $frasi ), $pagina->post_content );
	if ( $testo === $pagina->post_content ) {
		return;
	}
	$oggi  = wp_date( 'j' ) . ' ' . ffr_mesi()[ (int) wp_date( 'n' ) - 1 ] . ' ' . wp_date( 'Y' );
	$testo = preg_replace( '/Ultimo aggiornamento: [^<]+/', 'Ultimo aggiornamento: ' . $oggi, $testo );
	wp_update_post( wp_slash( array( 'ID' => $pagina->ID, 'post_content' => $testo ) ) );
}

const FFR_PRIVACY_COMMENTI = "<!-- wp:paragraph -->\n<p><strong>Dati dei commenti.</strong>";

/** Una volta sola: la privacy parla del conteggio delle visite con Koko Analytics. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_privacy_koko' ) || ! get_option( 'ffr_koko_pronto' ) || ! get_option( 'ffr_privacy_newsletter' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	ffr_aggiorna_privacy( array(
		'Io non uso questi dati per identificarti né per statistiche.' => 'Io non uso questi dati per identificarti.',
		FFR_PRIVACY_COMMENTI => "<!-- wp:paragraph -->\n<p><strong>Conteggio delle visite.</strong> Conto le visite con Koko Analytics, un programma installato su questo sito: non usa cookie e non invia dati ad altri. Registra solo totali: pagine viste, numero di visitatori e siti da cui arrivano. Per non contare due volte la stessa persona, il server crea da indirizzo IP e browser un codice cifrato, che viene cancellato ogni giorno e non permette di riconoscerti nei giorni successivi.</p>\n<!-- /wp:paragraph -->\n\n" . FFR_PRIVACY_COMMENTI,
		'inviarti la newsletter se ti sei iscritto e rispettare' => 'inviarti la newsletter se ti sei iscritto, capire quali pagine interessano e rispettare',
		'a gestire le comunicazioni ricevute e a mantenere il sito sicuro (art. 6.1.f)' => 'a gestire le comunicazioni ricevute, a mantenere il sito sicuro e a contare le visite in forma aggregata (art. 6.1.f)',
	) );
	update_option( 'ffr_privacy_koko', 1 );
}, 43 );

/** Una volta sola, quando Google Analytics è collegato: la privacy parla di Google Analytics, dei cookie e del consenso. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_privacy_analytics' ) || ! ffr_codice_analytics() || ! get_option( 'ffr_privacy_newsletter' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	ffr_aggiorna_privacy( array(
		'Il sito <strong>non usa cookie</strong> di profilazione, analytics o pubblicità: per questo non c\'è il banner cookie.' => 'Il sito non usa cookie di pubblicità. I cookie di Google Analytics, che misurano le visite, si attivano <strong>solo se li accetti</strong>.',
		'L\'unico servizio esterno è il modulo della newsletter, nella Home e nella pagina Blog.' => 'Se non accetti Google Analytics, l\'unico servizio esterno è il modulo della newsletter, nella Home e nella pagina Blog.',
		FFR_PRIVACY_COMMENTI => "<!-- wp:paragraph -->\n<p><strong>Google Analytics, solo se accetti.</strong> Se premi \"Accetta\" nel riquadro dei cookie, Google Analytics raccoglie le pagine che guardi e per quanto tempo, i clic sui link, il sito da cui arrivi, il tipo di dispositivo e di browser e la zona approssimativa (per esempio la città), ricavata dall'indirizzo IP, che Google Analytics non conserva. Leggo questi dati come statistiche. Ho tenuto spente le funzioni pubblicitarie. I dati legati ai singoli visitatori vengono cancellati dopo 2 mesi.</p>\n<!-- /wp:paragraph -->\n\n" . FFR_PRIVACY_COMMENTI,
		'inviarti la newsletter se ti sei iscritto e rispettare' => 'inviarti la newsletter se ti sei iscritto, capire quali pagine interessano e rispettare',
		' e la pubblicazione dei commenti si basano' => ', la pubblicazione dei commenti e le statistiche di Google Analytics si basano',
		'OVHcloud per l\'hosting del sito,' => 'OVHcloud per l\'hosting del sito, Google Ireland Limited per le statistiche di Google Analytics (solo se le accetti),',
		'Questo sito non installa cookie di profilazione, di marketing o di analytics e non usa pixel di tracciamento.' => 'Questo sito non usa cookie di pubblicità. Usa un cookie tecnico, <strong>ffr_cookie</strong>, che ricorda per 6 mesi la tua scelta. Solo se accetti, Google Analytics installa i cookie <strong>_ga</strong> e <strong>_ga_</strong> seguito da un codice, che durano fino a 6 mesi e servono a distinguere un visitatore dall\'altro. Puoi cambiare idea quando vuoi con il link "Preferenze cookie" in fondo a ogni pagina: se rifiuti, i cookie di Google Analytics vengono cancellati.',
		' Non è quindi necessario un banner per il consenso.' => '',
		'Se in futuro aggiungessi strumenti di questo tipo' => 'Se in futuro aggiungessi altri strumenti di questo tipo',
	) );
	update_option( 'ffr_privacy_analytics', 1 );
}, 44 );
