<?php
/**
 * Newsletter con MailPoet: impostazioni iniziali, modulo di iscrizione e testi della privacy.
 * Finché il modulo "Newsletter FFRadiologica" è spento, il sito mostra ancora quello di EmailOctopus.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FFR_MODULO_MAILPOET = 'Newsletter FFRadiologica';

/** Numero del modulo MailPoet, se è acceso (MailPoet > Moduli); altrimenti 0. */
function ffr_modulo_mailpoet() {
	static $numero = null;
	if ( null === $numero ) {
		$numero = 0;
		if ( class_exists( '\MailPoet\API\API' ) && get_option( 'ffr_mailpoet_pronto' ) ) {
			global $wpdb;
			$numero = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}mailpoet_forms WHERE id = %d AND status = 'enabled' AND deleted_at IS NULL",
				get_option( 'ffr_mailpoet_pronto' )
			) );
		}
	}
	return $numero;
}

/** Una volta sola, quando MailPoet è installato: lista, modulo (spento) e impostazioni rispettose della privacy. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_mailpoet_pronto' ) || ! current_user_can( 'manage_options' ) || ! class_exists( '\MailPoet\API\API' ) ) {
		return;
	}
	global $wpdb;
	try {
		$impostazioni = \MailPoet\Settings\SettingsController::getInstance();
		$api          = \MailPoet\API\API::MP( 'v1' );
		if ( ! $api->isSetupComplete() && ! $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}mailpoet_forms'" ) ) {
			return;
		}
		$lista = 0;
		foreach ( $api->getLists() as $esistente ) {
			if ( FFR_MODULO_MAILPOET === $esistente['name'] ) {
				$lista = $esistente['id'];
			}
		}
		if ( ! $lista ) {
			$lista = $api->addList( array( 'name' => FFR_MODULO_MAILPOET, 'description' => 'Iscritti dal sito.' ) )['id'];
		}

		// Aperture e clic solo per chi dà il permesso, nessun cookie, nessun dato d'uso a MailPoet.
		$impostazioni->set( 'tracking.level', 'partial' );
		$impostazioni->set( 'tracking.consent.subscriber_choice', 'ask_all' );
		$impostazioni->set( 'collect_subscriber_timezones.enabled', false );
		$impostazioni->set( 'analytics.enabled', '' );
		$impostazioni->set( '3rd_party_libs.enabled', '' );
		$impostazioni->set( 'signup_confirmation.enabled', true );
		$impostazioni->set( 'signup_confirmation.use_mailpoet_editor', false );
		$impostazioni->set( 'signup_confirmation.subject', 'Conferma la tua iscrizione a FFRadiologica' );
		$impostazioni->set( 'signup_confirmation.body', "Ciao!\n\nQualcuno, spero tu, ha chiesto di ricevere la newsletter di FFRadiologica a questo indirizzo.\n\n[activation_link]Conferma l'iscrizione[/activation_link]\n\nSe non sei stato tu, ignora questa email: senza conferma non riceverai altro.\n\nFrancesco\nFFRadiologica" );

		$blocchi = array(
			array(
				'type'   => 'text',
				'id'     => 'email',
				'name'   => 'Email',
				'params' => array( 'label' => 'La tua email', 'required' => '1', 'label_within' => '1' ),
				'styles' => array( 'full_width' => '1' ),
			),
			array(
				'type'   => 'submit',
				'id'     => 'submit',
				'name'   => 'Submit',
				'params' => array( 'label' => 'Iscriviti' ),
				'styles' => array( 'full_width' => '0' ),
			),
			array(
				'type'   => 'checkbox',
				'id'     => 'tracking_consent',
				'name'   => 'Aperture e clic',
				'params' => array(
					'label'      => '',
					'hide_label' => '1',
					'required'   => '',
					'values'     => array( array( 'value' => 'Facoltativo: puoi misurare se apro le email e su cosa clicco, per capire quali contenuti interessano.', 'is_checked' => '' ) ),
				),
			),
		);
		$scelte = array(
			'segments'             => array( (string) $lista ),
			'segments_selected_by' => 'admin',
			'on_success'           => 'message',
			'success_message'      => 'Quasi fatto! Ti ho mandato un\'email: premi il link per confermare. Se non la vedi, guarda nello spam.',
			'success_page'         => '',
			'form_placement'       => array(),
		);
		$wpdb->insert( $wpdb->prefix . 'mailpoet_forms', array(
			'name'       => FFR_MODULO_MAILPOET,
			'status'     => 'disabled',
			'body'       => serialize( $blocchi ),
			'settings'   => serialize( $scelte ),
			'styles'     => '',
			'created_at' => current_time( 'mysql', true ),
		) );
		if ( $wpdb->insert_id ) {
			update_option( 'ffr_mailpoet_pronto', $wpdb->insert_id );
		}
	} catch ( \Throwable $errore ) {
		error_log( 'FFRadiologica, MailPoet: ' . $errore->getMessage() );
	}
}, 40 );

/** Una volta sola, quando il modulo viene acceso: la privacy parla di MailPoet al posto di EmailOctopus. */
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || get_option( 'ffr_privacy_mailpoet' ) || ! get_option( 'ffr_privacy_newsletter' ) || ! ffr_modulo_mailpoet() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$pagina = get_page_by_path( 'privacy' );
	if ( $pagina ) {
		$frasi = array(
			'<strong>dal sito stesso</strong>. Se non accetti Google Analytics, l\'unico servizio esterno è il modulo della newsletter, nella Home e nella pagina Blog.' => '<strong>dal sito stesso</strong>, compreso il modulo della newsletter.',
			'<strong>dal sito stesso</strong>. L\'unico servizio esterno è il modulo della newsletter, nella Home e nella pagina Blog.' => '<strong>dal sito stesso</strong>, compreso il modulo della newsletter.',
			'e i dati che dimostrano l\'iscrizione, come data e ora del consenso.' => 'e i dati che dimostrano l\'iscrizione: data e ora, indirizzo IP e scelte che hai fatto nel modulo.',
			' Nella Home e nella pagina Blog il modulo della newsletter viene caricato dai server di EmailOctopus, che ricevono gli stessi dati tecnici.' => '',
			'Le email della newsletter possono contenere una piccola immagine invisibile (pixel di tracciamento) e link che registrano se e quando apri il messaggio e su cosa clicchi. Mi serve per capire quali contenuti interessano e migliorare la newsletter. I dati sono raccolti tramite EmailOctopus. Se vuoi continuare a ricevere la newsletter senza questa misurazione, scrivimi: puoi chiederlo in ogni momento.' => 'Solo se lo permetti, con la casella facoltativa nel modulo, le email della newsletter contengono una piccola immagine invisibile (pixel di tracciamento) e link che registrano se e quando apri il messaggio e su cosa clicchi. Mi serve per capire quali contenuti interessano e migliorare la newsletter. Se non lo permetti, ricevi le stesse email senza questa misurazione. Puoi cambiare idea in ogni momento dalla pagina di gestione dell\'iscrizione o scrivendomi.',
			'ed EmailOctopus (Three Hearts Digital Ltd, Regno Unito) per la newsletter. EmailOctopus conserva gli elenchi degli iscritti nell\'Unione Europea, principalmente in Irlanda.' => 'e MailPoet (gruppo Automattic, WooCommerce Ireland Ltd., Irlanda) per spedire la newsletter. L\'elenco degli iscritti è conservato nel database di questo sito. Per la spedizione MailPoet tratta gli indirizzi dei destinatari anche su server negli Stati Uniti e cancella i registri degli invii dopo 90 giorni.',
			'possono misurare aperture e clic, come spiegato al punto 2.' => 'misurano aperture e clic solo se lo permetti, come spiegato al punto 2.',
		);
		$testo = str_replace( array_keys( $frasi ), array_values( $frasi ), $pagina->post_content );
		if ( $testo !== $pagina->post_content ) {
			wp_update_post( wp_slash( array( 'ID' => $pagina->ID, 'post_content' => $testo ) ) );
		}
	}
	update_option( 'ffr_privacy_mailpoet', 1 );
}, 41 );
