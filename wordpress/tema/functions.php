<?php
/**
 * Tema FFRadiologica.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require get_template_directory() . '/inc/date.php';
require get_template_directory() . '/inc/spettacoli.php';
require get_template_directory() . '/inc/parti.php';
require get_template_directory() . '/inc/semina.php';
require get_template_directory() . '/inc/ufficiale.php';
require get_template_directory() . '/inc/mailpoet.php';
require get_template_directory() . '/inc/statistiche.php';
require get_template_directory() . '/inc/immagini.php';
require get_template_directory() . '/inc/editor.php';
require get_template_directory() . '/inc/colonna.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'sito/fonts.css', 'sito/style.css', 'wp.css', 'editor.css' ) );
	add_post_type_support( 'page', 'excerpt' );
	register_nav_menus( array(
		'principale' => 'Menu in alto',
		'piede'      => 'Menu in fondo alla pagina',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$base = get_template_directory_uri();
	$ver  = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'ffr-font', $base . '/sito/fonts.css', array(), $ver );
	wp_enqueue_style( 'ffr-sito', $base . '/sito/style.css', array( 'ffr-font' ), $ver );
	wp_enqueue_style( 'ffr-wp', $base . '/wp.css', array( 'ffr-sito' ), $ver );
	wp_enqueue_script( 'ffr-prepara', $base . '/js/prepara.js', array(), $ver, true );
	wp_enqueue_script( 'ffr-sito', $base . '/sito/script.js', array( 'ffr-prepara' ), $ver, true );
	if ( is_singular( 'post' ) && comments_open() ) {
		wp_enqueue_script( 'comment-reply' );
	}
}, 20 );

// Niente richieste a servizi esterni: via le emoji di WordPress.org.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'emoji_svg_url', '__return_false' );

/**
 * Finché il sito non sta sull'indirizzo definitivo è una prova:
 * i motori di ricerca non devono salvarla, qualunque sia l'impostazione in "Lettura".
 */
function ffr_in_prova() {
	return ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'www.ffradiologica.it', 'ffradiologica.it' ), true );
}
add_filter( 'wp_headers', function ( $headers ) {
	if ( ffr_in_prova() ) {
		$headers['X-Robots-Tag'] = 'noindex, nofollow';
	}
	return $headers;
} );
add_filter( 'wp_robots', function ( $robots ) {
	return ffr_in_prova() ? wp_robots_no_robots( $robots ) : $robots;
} );

// Descrizione e scheda per i social, prese dal riassunto della pagina o dell'articolo.
add_action( 'wp_head', function () {
	$id = is_home() ? (int) get_option( 'page_for_posts' ) : ( is_singular() ? get_queried_object_id() : 0 );

	$descrizione = $id && has_excerpt( $id )
		? get_the_excerpt( $id )
		: 'FFRadiologica: divulgazione della medicina e della scienza con spettacoli dal vivo e video.';
	$immagine    = $id && has_post_thumbnail( $id )
		? get_the_post_thumbnail_url( $id, 'large' )
		: get_template_directory_uri() . '/sito/image/og-image.jpg';
	$scheda      = array(
		'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
		'og:site_name'   => 'FFRadiologica',
		'og:locale'      => 'it_IT',
		'og:title'       => wp_get_document_title(),
		'og:description' => $descrizione,
		'og:image'       => $immagine,
	);

	printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $descrizione ) );
	foreach ( $scheda as $nome => $valore ) {
		printf( "<meta property=\"%s\" content=\"%s\">\n", esc_attr( $nome ), esc_attr( $valore ) );
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	if ( ! has_site_icon() ) {
		printf( "<link rel=\"icon\" href=\"%s\">\n", esc_url( get_template_directory_uri() . '/sito/image/logo.png' ) );
	}
}, 5 );

// I testi restano come sono scritti (niente trattini o apostrofi cambiati da soli).
add_filter( 'run_wptexturize', '__return_false' );

// Le pagine create prima del certificato hanno indirizzi http: con il certificato attivo diventano https.
add_filter( 'the_content', function ( $testo ) {
	$http = set_url_scheme( home_url(), 'http' );
	return is_ssl() ? str_replace( $http, set_url_scheme( $http, 'https' ), $testo ) : $testo;
}, 20 );

// Commenti: bastano nome ed email.
add_filter( 'comment_form_default_fields', function ( $campi ) {
	unset( $campi['url'] );
	return $campi;
} );

add_filter( 'excerpt_length', function () {
	return 32;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );
