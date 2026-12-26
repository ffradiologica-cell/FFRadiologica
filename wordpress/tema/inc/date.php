<?php
/**
 * Date degli spettacoli: si aggiungono dal pannello, voce "Prossime date".
 * Il giorno dopo lo spettacolo la data sparisce da sola dal sito.
 * Di un evento privato il sito mostra solo spettacolo e giorno: il resto si legge solo nel pannello.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ffr_campi_data() {
	return array(
		'giorno'    => array( 'Giorno', 'date' ),
		'ora'       => array( 'Ora di inizio', 'time' ),
		'fine'      => array( 'Ora di fine (facoltativa)', 'time' ),
		'luogo'     => array( 'Luogo, per esempio Manzolino (MO)', 'text' ),
		'etichetta' => array( 'Etichetta, per esempio Spettacolo di Carnevale', 'text' ),
		'note'      => array( 'Note, per esempio Ingresso libero', 'text' ),
	);
}

function ffr_data_privata( $id ) {
	return 'privato' === get_post_meta( $id, '_ffr_tipo', true );
}

add_action( 'init', function () {
	register_post_type( 'ffr_data', array(
		'labels'       => array(
			'name'               => 'Prossime date',
			'singular_name'      => 'Data',
			'add_new'            => 'Aggiungi una data',
			'add_new_item'       => 'Aggiungi una data',
			'edit_item'          => 'Modifica la data',
			'all_items'          => 'Tutte le date',
			'search_items'       => 'Cerca una data',
			'not_found'          => 'Nessuna data',
			'not_found_in_trash' => 'Nessuna data nel cestino',
		),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-calendar-alt',
		'menu_position' => 6,
		'supports'     => array( 'title' ),
	) );
} );

add_filter( 'enter_title_here', function ( $testo, $post ) {
	return 'ffr_data' === $post->post_type ? 'Nome dello spettacolo' : $testo;
}, 10, 2 );

add_action( 'add_meta_boxes_ffr_data', function () {
	add_meta_box( 'ffr-data', 'Quando e dove', 'ffr_riquadro_data', 'ffr_data', 'normal', 'high' );
} );

function ffr_riquadro_data( $post ) {
	wp_nonce_field( 'ffr_data', 'ffr_data_nonce' );
	$privata = ffr_data_privata( $post->ID );
	echo '<table class="form-table"><tbody>';
	echo '<tr><th>Tipo di evento</th><td><fieldset><legend class="screen-reader-text">Tipo di evento</legend>'
		. '<label><input type="radio" name="ffr_tipo" value="pubblico"' . checked( $privata, false, false ) . '> Pubblico</label><br>'
		. '<label><input type="radio" name="ffr_tipo" value="privato"' . checked( $privata, true, false ) . '> Privato</label>'
		. '<p class="description">Di un evento privato il sito mostra solo il nome dello spettacolo, il giorno e la scritta "Evento privato". Ora, luogo, etichetta e note restano qui come promemoria per te.</p></fieldset></td></tr>';
	foreach ( ffr_campi_data() as $campo => list( $nome, $tipo ) ) {
		printf(
			'<tr><th><label for="ffr_%1$s">%2$s</label></th><td><input type="%3$s" id="ffr_%1$s" name="ffr_%1$s" value="%4$s" class="regular-text"%5$s></td></tr>',
			esc_attr( $campo ),
			esc_html( $nome ),
			esc_attr( $tipo ),
			esc_attr( get_post_meta( $post->ID, '_ffr_' . $campo, true ) ),
			'giorno' === $campo ? ' required' : ''
		);
	}
	echo '<tr><th><label for="ffr_pagina">Pagina dello spettacolo</label></th><td>';
	ffr_scelta_pagina( (int) get_post_meta( $post->ID, '_ffr_pagina', true ) );
	echo '</td></tr></tbody></table>';
}

/** Elenco a discesa: prima gli spettacoli del pannello, poi le pagine. */
function ffr_scelta_pagina( $scelta ) {
	echo '<select name="ffr_pagina" id="ffr_pagina"><option value="0">Nessuna</option>';
	foreach ( array( 'Spettacoli' => 'ffr_spettacolo', 'Pagine' => 'page' ) as $gruppo => $tipo ) {
		$voci = get_posts( array( 'post_type' => $tipo, 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( ! $voci ) {
			continue;
		}
		echo '<optgroup label="' . esc_attr( $gruppo ) . '">';
		foreach ( $voci as $voce ) {
			echo '<option value="' . (int) $voce->ID . '"' . selected( $scelta, $voce->ID, false ) . '>' . esc_html( get_the_title( $voce ) ) . '</option>';
		}
		echo '</optgroup>';
	}
	echo '</select>';
}

add_action( 'save_post_ffr_data', function ( $id ) {
	if ( ! isset( $_POST['ffr_data_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ffr_data_nonce'] ), 'ffr_data' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( array_keys( ffr_campi_data() ) as $campo ) {
		update_post_meta( $id, '_ffr_' . $campo, sanitize_text_field( wp_unslash( $_POST[ 'ffr_' . $campo ] ?? '' ) ) );
	}
	update_post_meta( $id, '_ffr_tipo', 'privato' === ( $_POST['ffr_tipo'] ?? '' ) ? 'privato' : 'pubblico' );
	update_post_meta( $id, '_ffr_pagina', absint( $_POST['ffr_pagina'] ?? 0 ) );
} );

// Nell'elenco del pannello: giorno e luogo.
add_filter( 'manage_ffr_data_posts_columns', function () {
	return array(
		'cb'     => '<input type="checkbox">',
		'title'  => 'Spettacolo',
		'giorno' => 'Giorno',
		'luogo'  => 'Luogo',
		'tipo'   => 'Evento',
	);
} );
add_action( 'manage_ffr_data_posts_custom_column', function ( $colonna, $id ) {
	$valore = get_post_meta( $id, '_ffr_' . $colonna, true );
	if ( 'giorno' === $colonna && $valore ) {
		$valore = ffr_giorno_esteso( $valore );
	}
	if ( 'tipo' === $colonna ) {
		$valore = ffr_data_privata( $id ) ? 'Privato' : 'Pubblico';
	}
	echo esc_html( $valore );
}, 10, 2 );

/** "2027-01-31" diventa "domenica 31 gennaio 2027". */
function ffr_giorno_esteso( $giorno ) {
	$quando = date_create( $giorno );
	if ( ! $quando ) {
		return $giorno;
	}
	$giorni = array( 'domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato' );
	return $giorni[ (int) $quando->format( 'w' ) ] . ' ' . $quando->format( 'j' ) . ' ' . ffr_mesi()[ (int) $quando->format( 'n' ) - 1 ] . ' ' . $quando->format( 'Y' );
}

function ffr_mesi() {
	return array( 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre' );
}

/** [prossime_date] mostra tutte le date; [prossime_date massimo="3" titolo="Prossime date"] le più vicine, con il titolo. */
add_shortcode( 'prossime_date', function ( $opzioni ) {
	$opzioni = shortcode_atts( array( 'massimo' => -1, 'titolo' => '' ), $opzioni );
	$date    = get_posts( array(
		'post_type'      => 'ffr_data',
		'posts_per_page' => (int) $opzioni['massimo'],
		'meta_key'       => '_ffr_giorno',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => array(
			array(
				'key'     => '_ffr_giorno',
				'value'   => current_time( 'Y-m-d' ),
				'compare' => '>=',
			),
		),
	) );
	$livello = $opzioni['titolo'] ? 'h3' : 'h2';

	ob_start();
	echo '<div class="dates">';
	if ( $opzioni['titolo'] ) {
		$tutte = get_page_by_path( 'prossime-date' );
		echo '<div class="latest-head"><h2>' . esc_html( $opzioni['titolo'] ) . '</h2>';
		if ( $tutte ) {
			echo '<p class="card-link"><a href="' . esc_url( get_permalink( $tutte ) ) . '">Tutte le prossime date</a></p>';
		}
		echo '</div>';
	}
	if ( $date ) {
		echo '<ul class="dates-list">';
		foreach ( $date as $data ) {
			ffr_stampa_data( $data, $livello );
		}
		echo '</ul>';
	} else {
		echo '<p class="dates-empty">Nuove date in arrivo!</p>';
	}
	echo '</div>';
	return ob_get_clean();
} );

function ffr_stampa_data( $data, $livello ) {
	$valori = array();
	foreach ( array_keys( ffr_campi_data() ) as $campo ) {
		$valori[ $campo ] = get_post_meta( $data->ID, '_ffr_' . $campo, true );
	}
	$privata = ffr_data_privata( $data->ID );
	if ( $privata ) {
		// Fuori dal pannello non deve uscire altro, nemmeno nel codice della pagina.
		$valori = array_merge( array_fill_keys( array_keys( $valori ), '' ), array( 'giorno' => $valori['giorno'], 'etichetta' => 'Evento privato' ) );
	}
	$quando = date_create( $valori['giorno'] );
	if ( ! $quando ) {
		return;
	}
	$pagina = (int) get_post_meta( $data->ID, '_ffr_pagina', true );
	$titolo = esc_html( get_the_title( $data ) );
	if ( $pagina && 'publish' === get_post_status( $pagina ) ) {
		$titolo = '<a href="' . esc_url( get_permalink( $pagina ) ) . '">' . $titolo . '</a>';
	}
	$esteso = ffr_giorno_esteso( $valori['giorno'] );
	$righe  = array( '<time datetime="' . esc_attr( trim( $valori['giorno'] . 'T' . $valori['ora'], 'T' ) ) . '">' . esc_html( ucfirst( $esteso ) . ( $valori['ora'] ? ', ore ' . $valori['ora'] : '' ) ) . '</time>' );
	if ( $valori['luogo'] ) {
		$righe[] = '<strong>' . esc_html( $valori['luogo'] ) . '</strong>';
	}
	if ( $valori['note'] ) {
		$righe[] = esc_html( $valori['note'] );
	}
	?>
	<li class="date">
		<div class="date-day" aria-hidden="true"><span><?php echo esc_html( mb_substr( $esteso, 0, 3 ) ); ?></span><b><?php echo esc_html( $quando->format( 'j' ) ); ?></b><span><?php echo esc_html( mb_substr( ffr_mesi()[ (int) $quando->format( 'n' ) - 1 ], 0, 3 ) ); ?></span></div>
		<div class="date-info">
			<?php if ( $valori['etichetta'] ) : ?>
				<span class="pill"><?php echo esc_html( $valori['etichetta'] ); ?></span>
			<?php endif; ?>
			<<?php echo $livello; ?>><?php echo $titolo; ?></<?php echo $livello; ?>>
			<p><?php echo implode( '<br>', $righe ); ?></p>
		</div>
		<?php if ( ! $privata ) : ?>
		<a class="btn btn-ghost" href="<?php echo esc_url( add_query_arg( 'calendario', $data->ID, home_url( '/' ) ) ); ?>" aria-label="<?php echo esc_attr( 'Salva nel calendario: ' . get_the_title( $data ) . ', ' . $esteso ); ?>">Salva nel calendario</a>
		<?php endif; ?>
	</li>
	<?php
}

// Il pulsante "Salva nel calendario": file .ics creato al momento.
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['calendario'] ) ) {
		return;
	}
	$data   = get_post( absint( $_GET['calendario'] ) );
	$giorno = $data ? get_post_meta( $data->ID, '_ffr_giorno', true ) : '';
	if ( ! $giorno || 'ffr_data' !== $data->post_type || 'publish' !== $data->post_status || ffr_data_privata( $data->ID ) ) {
		return;
	}
	$ora   = get_post_meta( $data->ID, '_ffr_ora', true );
	$fine  = get_post_meta( $data->ID, '_ffr_fine', true );
	$testo = function ( $valore ) {
		return addcslashes( html_entity_decode( wp_strip_all_tags( $valore ), ENT_QUOTES, 'UTF-8' ), ',;\\' );
	};
	$righe = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//FFRadiologica//Prossime date//IT', 'BEGIN:VEVENT', 'UID:data-' . $data->ID . '@ffradiologica.it', 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) );
	if ( $ora ) {
		$inizio  = new DateTimeImmutable( "$giorno $ora", wp_timezone() );
		$termine = $fine ? new DateTimeImmutable( "$giorno $fine", wp_timezone() ) : $inizio->modify( '+1 hour' );
		if ( $termine <= $inizio ) {
			$termine = $termine->modify( '+1 day' );
		}
		$utc     = new DateTimeZone( 'UTC' );
		$righe[] = 'DTSTART:' . $inizio->setTimezone( $utc )->format( 'Ymd\THis\Z' );
		$righe[] = 'DTEND:' . $termine->setTimezone( $utc )->format( 'Ymd\THis\Z' );
	} else {
		$righe[] = 'DTSTART;VALUE=DATE:' . str_replace( '-', '', $giorno );
	}
	$righe[] = 'SUMMARY:' . $testo( $data->post_title . ' - FFRadiologica' );
	$righe[] = 'LOCATION:' . $testo( get_post_meta( $data->ID, '_ffr_luogo', true ) );
	$righe[] = 'DESCRIPTION:' . $testo( implode( ', ', array_filter( array( get_post_meta( $data->ID, '_ffr_etichetta', true ), get_post_meta( $data->ID, '_ffr_note', true ) ) ) ) );
	array_push( $righe, 'END:VEVENT', 'END:VCALENDAR' );

	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="ffradiologica-' . sanitize_file_name( $giorno ) . '.ics"' );
	echo implode( "\r\n", $righe ) . "\r\n";
	exit;
} );
