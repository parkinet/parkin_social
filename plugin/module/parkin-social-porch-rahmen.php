<?php
/**
 * Kopf und Fuß zur Startseite „Hauseingang“ (Redesign B).
 * Erscheinen nur auf Seiten, deren Inhalt den Block parkinsocial/porch-hero enthält. Alle anderen Seiten behalten
 * den Kopf aus parkin-social-kopf.php und den Fuß aus parkin-social-basis.php.
 * Version: 0.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Ist die aufgerufene Seite eine „Hauseingang“-Seite? */
function pspr_aktiv() {
	if ( is_admin() || ! is_singular( 'page' ) ) { return false; }
	$p = get_queried_object();
	return $p instanceof WP_Post && has_block( 'parkinsocial/porch-hero', $p );
}

/** Bereiche der Hauptnavigation. „Everyday life“ erscheint erst, wenn es dort Artikel gibt. */
function pspr_bereiche() {
	$l = array();
	$t = get_term_by( 'slug', 'everyday-life', 'category' );
	if ( $t && $t->count > 0 ) { $l['Everyday life'] = '/category/everyday-life/'; }
	return $l + array( 'Research & Studies' => '/research/', 'Videos' => '/videos/', 'This week' => '/this-week/' );
}

function pspr_links( $l, $liste = false ) {
	$o = '';
	foreach ( $l as $name => $pfad ) {
		$a  = '<a href="' . esc_url( home_url( $pfad ) ) . '">' . esc_html( $name ) . '</a>';
		$o .= $liste ? '<li>' . $a . '</li>' : $a;
	}
	return $o;
}

function pspr_logo() {
	return '<a class="pspr-logo" href="' . esc_url( home_url( '/' ) ) . '"><svg viewBox="0 0 44 44" aria-hidden="true" focusable="false"><path fill="#0093AD" fill-rule="evenodd" d="M4 42 V20 a18 18 0 1 1 18 18 q-4 0 -7 -1 q-4 4 -11 5 Z M22 12 a8 8 0 1 0 0 16 a8 8 0 0 0 0 -16 Z"></path><path fill="#6A33B0" d="M34 6 a8.5 7 0 1 1 -3 13.5 l-4 2.5 l1 -5 a7 7 0 0 1 6 -11 Z"></path></svg>ParkinSocial</a>';
}

function pspr_kopf() {
	$l = pspr_links( pspr_bereiche() + array( 'Search' => '/search/' ) );
	return '<a class="pspr-skip" href="#main">Skip to content</a><header class="pspr-kopf"><div class="pspr-in">' . pspr_logo()
		. '<nav class="pspr-nav" aria-label="Main">' . $l . '</nav>'
		. '<details class="pspr-menu"><summary><span aria-hidden="true"></span>Menu</summary><nav aria-label="Menu">' . $l . '</nav></details></div></header>';
}

function pspr_fuss() {
	$l = pspr_bereiche() + array(
		'How we work'  => '/sources/',
		'CalmPark'     => '/breathing-exercises/',
		'About us'     => '/about/',
		'Contact'      => '/contact/',
		'Privacy'      => '/privacy-policy/',
		'Legal notice' => '/legal-notice/',
	);
	return '<footer class="pspr-fuss"><div class="pspr-in"><div>' . pspr_logo()
		. '<p class="pspr-satz">Our content does not replace advice from your doctor. Never change your medication on your own.</p>'
		. '<p>Independent. No industry sponsors. Grew out of a Parkinson&#8217;s self-help group. Not yet medically reviewed.</p>'
		. '<p>The English edition of <a href="https://parkiwissen.de">ParkiWissen</a>. &copy; ' . esc_html( gmdate( 'Y' ) ) . ' ParkinSocial</p></div>'
		. '<nav aria-label="Footer"><ul>' . pspr_links( $l, true ) . '</ul></nav></div></footer>';
}

// Der bisherige Kopf schaltet sich auf diesen Seiten ab, die gespeicherte Einstellung bleibt unberührt.
add_filter( 'option_ps_kopf_modus', function ( $w ) { return did_action( 'wp' ) && pspr_aktiv() ? 'aus' : $w; } );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! pspr_aktiv() ) { return; }
	$css = __DIR__ . '/porch/css/rahmen.css';
	wp_enqueue_style( 'ps-porch-rahmen', plugins_url( 'porch/css/rahmen.css', __FILE__ ), array(), file_exists( $css ) ? (string) filemtime( $css ) : '0.1.0' );
} );
add_action( 'wp_body_open', function () { if ( pspr_aktiv() ) { echo pspr_kopf(); } }, 5 );
add_action( 'wp_footer', function () { if ( pspr_aktiv() ) { echo pspr_fuss(); } }, 4 );
