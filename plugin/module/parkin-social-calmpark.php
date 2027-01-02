<?php
/**
 * CalmPark neu (Treppe mit Handlauf): eigene Seite und Fenster über der aktuellen Seite.
 * Schalter: Option ps_calmpark_modus = vorschau (Standard) | live | aus.
 *   vorschau: Besucher sehen die bisherige Fassung. Angemeldete mit Bearbeitungsrecht sehen nach /?calmpark=1 die neue,
 *             bis sie /?calmpark=0 aufrufen. Eine Seite mit dem Block parkinsocial/calmpark zeigt sich immer neu.
 *   live:     /breathing-exercises/ zeigt die neue Fassung, Links dorthin öffnen das Fenster.
 * Der Inhalt der bisherigen Seite bleibt unverändert, die alte Ausgabe steckt in parkin-social-calmpark-en.php.
 * Das Fenster braucht keine Änderung an anderen Modulen: Es greift bei jedem Link auf /breathing-exercises/.
 * Version: 0.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const PSCN_SEITE = 'breathing-exercises';

function pscn_modus() { return (string) get_option( 'ps_calmpark_modus', 'vorschau' ); }

/** Hat eine angemeldete Person mit Bearbeitungsrecht die Vorschau eingeschaltet? */
function pscn_vorschau() {
	if ( 'vorschau' !== pscn_modus() || ! current_user_can( 'edit_pages' ) ) { return false; }
	if ( isset( $_GET['calmpark'] ) ) { return '1' === $_GET['calmpark']; }
	return isset( $_COOKIE['ps_calmpark'] ) && '1' === $_COOKIE['ps_calmpark'];
}

/** Gilt die neue Fassung für diesen Aufruf? */
function pscn_aktiv() {
	return ! is_admin() && ! is_feed() && ! is_embed() && ! is_robots() && ( 'live' === pscn_modus() || pscn_vorschau() );
}

/** Ist die aufgerufene Seite selbst CalmPark? */
function pscn_ist_seite() {
	if ( 'aus' === pscn_modus() || ! is_singular( 'page' ) ) { return false; }
	return has_block( 'parkinsocial/calmpark', get_queried_object() ) || ( pscn_aktiv() && is_page( PSCN_SEITE ) );
}

function pscn_seite() { return (string) file_get_contents( __DIR__ . '/calmpark/seite.html' ); }

/** Adresse einer Datei aus calmpark/ mit Änderungszeit, damit Browser neue Fassungen holen. */
function pscn_url( $datei ) {
	$f = __DIR__ . '/calmpark/' . $datei;
	return add_query_arg( 'ver', file_exists( $f ) ? (string) filemtime( $f ) : '0', plugins_url( 'calmpark/' . $datei, __FILE__ ) );
}

add_action( 'init', function () {
	wp_register_style( 'ps-calmpark', pscn_url( 'calmpark.css' ), array(), null );
	wp_register_script( 'ps-calmpark', pscn_url( 'calmpark.js' ), array(), null, array( 'in_footer' => true ) );
	register_block_type( 'parkinsocial/calmpark', array(
		'api_version'     => 3,
		'title'           => 'CalmPark: Treppe',
		'category'        => 'widgets',
		'style'           => 'ps-calmpark',
		'view_script'     => 'ps-calmpark',
		'supports'        => array( 'html' => false, 'multiple' => false, 'autoRegister' => true ),
		'render_callback' => 'pscn_seite',
	) );
} );

add_action( 'template_redirect', function () {
	if ( isset( $_GET['calmpark'] ) && current_user_can( 'edit_pages' ) ) {
		setcookie( 'ps_calmpark', '1' === $_GET['calmpark'] ? '1' : '0', array( 'expires' => time() + WEEK_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
	if ( pscn_vorschau() && ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
}, 0 );

add_filter( 'template_include', function ( $t ) { return pscn_ist_seite() ? __DIR__ . '/calmpark/vorlage.php' : $t; }, 100 );

add_action( 'wp_enqueue_scripts', function () {
	$seite = pscn_ist_seite();
	if ( ! $seite && ! pscn_aktiv() ) { return; }
	// Die bisherigen Dateien des Plugins calmpark-breathing werden hier nicht gebraucht.
	wp_dequeue_style( 'calmpark-breathing-css' );
	wp_dequeue_script( 'calmpark-breathing-js' );
	if ( $seite ) {
		wp_enqueue_style( 'ps-calmpark' );
		wp_enqueue_script( 'ps-calmpark' );
		return;
	}
	wp_enqueue_script( 'ps-calmpark-oeffnen', pscn_url( 'oeffnen.js' ), array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'ps-calmpark-oeffnen', 'window.CalmParkFenster=' . wp_json_encode( array(
		'pfad'   => (string) wp_parse_url( home_url( '/' . PSCN_SEITE . '/' ), PHP_URL_PATH ),
		'inhalt' => pscn_url( 'fenster.html' ),
		'css'    => pscn_url( 'calmpark.css' ),
		'js'     => pscn_url( 'calmpark.js' ),
	) ) . ';', 'before' );
}, 100 );
