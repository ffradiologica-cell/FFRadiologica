<?php
/**
 * Correzioni per l'editor di WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Da Safari 27.3 una vecchia regola di WordPress rende invisibile il testo selezionato.
// Si può togliere quando WordPress avrà la correzione: https://github.com/WordPress/gutenberg/pull/88574
add_filter( 'block_editor_settings_all', function ( $impostazioni ) {
	$impostazioni['styles'][] = array(
		'css' => '@supports (font:-apple-system-body){.block-editor-block-list__layout.block-editor-block-list__layout::selection{background-color:Highlight}}',
	);
	return $impostazioni;
} );
