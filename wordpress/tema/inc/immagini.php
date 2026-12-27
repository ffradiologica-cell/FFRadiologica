<?php
/**
 * Immagini degli articoli: il bordo c'è di norma, ma si può togliere una per una.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_meta( 'post', 'ffr_copertina_senza_bordo', array(
		'type'          => 'boolean',
		'single'        => true,
		'default'       => false,
		'show_in_rest'  => true,
		'auth_callback' => function ( $permesso, $chiave, $id ) {
			return current_user_can( 'edit_post', $id );
		},
	) );
} );

/** Classi dell'immagine in evidenza in cima all'articolo corrente. */
function ffr_classi_copertina() {
	return 'post-img' . ( get_post_meta( get_the_ID(), 'ffr_copertina_senza_bordo', true ) ? ' senza-bordo' : '' );
}

// Le due scelte compaiono solo mentre si scrive un articolo: nelle pagine le immagini non hanno questo bordo.
add_action( 'enqueue_block_editor_assets', function () {
	if ( 'post' !== get_current_screen()->post_type ) {
		return;
	}
	wp_enqueue_script(
		'ffr-immagini-articolo',
		get_template_directory_uri() . '/js/immagini-articolo.js',
		array( 'wp-blocks', 'wp-components', 'wp-core-data', 'wp-data', 'wp-dom-ready', 'wp-editor', 'wp-element', 'wp-hooks' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
} );

// Il bordo si vede anche mentre si scrive, così la scelta è chiara.
add_filter( 'block_editor_settings_all', function ( $impostazioni, $contesto ) {
	if ( ! empty( $contesto->post ) && 'post' === $contesto->post->post_type ) {
		$impostazioni['styles'][] = array(
			'css' => '.wp-block-image:not(.is-style-senza-bordo) img{border:1.5px solid var(--ink);border-radius:var(--radius)}',
		);
	}
	return $impostazioni;
}, 10, 2 );
