<?php
/**
 * Kopf und Fuß zur Startseite „Hauseingang“ (Redesign B).
 * Schalter: Option ps_porch_modus = vorschau (Standard) | live | aus.
 *   vorschau: Besucher sehen die bisherige Seite. Angemeldete mit Bearbeitungsrecht sehen nach /?porch=1 alles im neuen
 *             Stil, bis sie /?porch=0 aufrufen. Der Entwurf mit dem Block parkinsocial/porch-hero zeigt sich immer neu.
 *   live:     alle Seiten im neuen Stil. aus: überall die bisherige Seite.
 * Version: 0.2.1
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function pspr_modus() { return (string) get_option( 'ps_porch_modus', 'vorschau' ); }

/** Hat eine angemeldete Person mit Bearbeitungsrecht die Vorschau eingeschaltet? */
function pspr_vorschau() {
	if ( 'vorschau' !== pspr_modus() || ! current_user_can( 'edit_pages' ) ) { return false; }
	if ( isset( $_GET['porch'] ) ) { return '1' === $_GET['porch']; }
	return isset( $_COOKIE['ps_porch'] ) && '1' === $_COOKIE['ps_porch'];
}

/** Zeigt dieser Aufruf den neuen Stil? */
function pspr_aktiv() {
	if ( is_admin() || is_feed() || is_embed() || is_robots() || 'aus' === pspr_modus() ) { return false; }
	if ( 'live' === pspr_modus() || pspr_vorschau() ) { return true; }
	$p = is_singular( 'page' ) ? get_queried_object() : null;
	return $p instanceof WP_Post && has_block( 'parkinsocial/porch-hero', $p );
}

add_action( 'template_redirect', function () {
	if ( isset( $_GET['porch'] ) && current_user_can( 'edit_pages' ) ) {
		setcookie( 'ps_porch', '1' === $_GET['porch'] ? '1' : '0', array( 'expires' => time() + WEEK_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
	if ( pspr_vorschau() && ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
}, 0 );

/** Bereiche der Hauptnavigation. „Everyday life“ erscheint erst, wenn es dort Artikel gibt. */
function pspr_bereiche() {
	$l = array();
	$t = get_term_by( 'slug', 'everyday-life', 'category' );
	if ( $t && $t->count > 0 ) { $l['Everyday life'] = '/category/everyday-life/'; }
	return $l + array( 'Research & Studies' => '/research/', 'Videos' => '/videos/', 'This week' => '/this-week/' );
}

/** Pfad des Bereichs, zu dem die aufgerufene Seite gehört. */
function pspr_bereich() {
	if ( is_post_type_archive( 'ps_video' ) || is_singular( 'ps_video' ) || is_tax( 'video_topic' ) ) { return '/videos/'; }
	if ( is_page( array( 'research', 'trials', 'publications', 'milestones' ) ) || is_singular( array( 'ps_study', 'ps_paper' ) ) || ( is_singular( 'post' ) && has_category( 'research-news' ) ) ) { return '/research/'; }
	if ( is_page( 'this-week' ) ) { return '/this-week/'; }
	if ( is_page( 'search' ) ) { return '/search/'; }
	if ( is_category( 'everyday-life' ) || ( is_singular( 'post' ) && has_category( 'everyday-life' ) ) ) { return '/category/everyday-life/'; }
	return '';
}

function pspr_links( $l, $liste = false ) {
	$o   = '';
	$akt = $liste ? '' : pspr_bereich();
	foreach ( $l as $name => $pfad ) {
		$a  = '<a href="' . esc_url( home_url( $pfad ) ) . '"' . ( $akt === $pfad ? ' aria-current="true"' : '' ) . '>' . esc_html( $name ) . '</a>';
		$o .= $liste ? '<li>' . $a . '</li>' : $a;
	}
	return $o;
}

/** Logo mit Link zur Startseite. $ort: kopf oder fuss. Andere Module tauschen es über den Filter pspr_logo. */
function pspr_logo( $ort = 'kopf' ) {
	$logo = '<a class="pspr-logo" href="' . esc_url( home_url( '/' ) ) . '"><svg viewBox="0 0 44 44" aria-hidden="true" focusable="false"><path fill="#0093AD" fill-rule="evenodd" d="M4 42 V20 a18 18 0 1 1 18 18 q-4 0 -7 -1 q-4 4 -11 5 Z M22 12 a8 8 0 1 0 0 16 a8 8 0 0 0 0 -16 Z"></path><path fill="#6A33B0" d="M34 6 a8.5 7 0 1 1 -3 13.5 l-4 2.5 l1 -5 a7 7 0 0 1 6 -11 Z"></path></svg>ParkinSocial</a>';
	return (string) apply_filters( 'pspr_logo', $logo, $ort );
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
	return '<footer class="pspr-fuss"><div class="pspr-in"><div>' . pspr_logo( 'fuss' )
		. '<p class="pspr-satz">Our content does not replace advice from your doctor. Never change your medication on your own.</p>'
		. '<p>Independent. No industry sponsors. Grew out of a Parkinson&#8217;s self-help group. Not yet medically reviewed.</p>'
		. '<p>The English edition of <a href="https://parkiwissen.de">ParkiWissen</a>. &copy; ' . esc_html( gmdate( 'Y' ) ) . ' ParkinSocial</p></div>'
		. '<nav aria-label="Footer"><ul>' . pspr_links( $l, true ) . '</ul></nav></div></footer>';
}

// Der bisherige Kopf schaltet sich auf diesen Seiten ab, die gespeicherte Einstellung bleibt unberührt.
add_filter( 'option_ps_kopf_modus', function ( $w ) { return did_action( 'wp' ) && pspr_aktiv() ? 'aus' : $w; } );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! pspr_aktiv() ) { return; }
	wp_enqueue_style( 'ps-porch' );
	$css = __DIR__ . '/porch/css/rahmen.css';
	wp_enqueue_style( 'ps-porch-rahmen', plugins_url( 'porch/css/rahmen.css', __FILE__ ), array( 'ps-porch' ), file_exists( $css ) ? (string) filemtime( $css ) : '0.1.0' );
} );
add_action( 'wp_body_open', function () { if ( pspr_aktiv() ) { echo pspr_kopf(); } }, 5 );
add_action( 'wp_footer', function () { if ( pspr_aktiv() ) { echo pspr_fuss(); } }, 3 );

// Der dunkle Seitenkopf (parkin-social-hero.php) und der bisherige Fuß (parkin-social-basis.php) werden aus der Ausgabe genommen.
foreach ( array( 'wp_body_open' => array( 50, '~<section class="psh .*?</section>~s' ), 'wp_footer' => array( 5, '~<footer class="psb-foot".*?</footer>~s' ) ) as $pspr_h => $pspr_w ) {
	add_action( $pspr_h, function () { if ( pspr_aktiv() ) { ob_start(); } }, $pspr_w[0] - 1 );
	add_action( $pspr_h, function () use ( $pspr_w ) { if ( pspr_aktiv() ) { echo preg_replace( $pspr_w[1], '', (string) ob_get_clean(), 1 ); } }, $pspr_w[0] + 1 );
}
unset( $pspr_h, $pspr_w );

add_action( 'wp_footer', function () {
	if ( pspr_vorschau() ) { echo '<p class="pspr-hinweis">Vorschau, nur für Angemeldete. <a href="' . esc_url( home_url( '/?porch=0' ) ) . '">Zur bisherigen Seite</a></p>'; }
}, 90 );
