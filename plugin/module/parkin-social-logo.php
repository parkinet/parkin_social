<?php
/**
 * Logo „Das p am Handlauf“: Kopf und Fuß, Website-Icon, Browserfarbe, Teilen-Bild der Startseite.
 * Schalter: Option ps_logo_modus = vorschau (Standard) | live | aus.
 *   vorschau: Besucher sehen das bisherige Logo. Angemeldete mit Bearbeitungsrecht sehen nach /?logo=1 das neue,
 *             bis sie /?logo=0 aufrufen.
 *   live:     neues Logo für alle. aus: überall das bisherige.
 * Gespeicherte Einstellungen (Website-Icon, Markenfarben, Yoast) bleiben unverändert, die Ausgabe wird nur gefiltert.
 * Version: 0.1.2
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function pslg_modus() { return (string) get_option( 'ps_logo_modus', 'vorschau' ); }

/** Hat eine angemeldete Person mit Bearbeitungsrecht die Vorschau eingeschaltet? */
function pslg_vorschau() {
	if ( is_admin() || ! did_action( 'init' ) || 'vorschau' !== pslg_modus() || ! current_user_can( 'edit_pages' ) ) { return false; }
	if ( isset( $_GET['logo'] ) ) { return '1' === $_GET['logo']; }
	return isset( $_COOKIE['ps_logo'] ) && '1' === $_COOKIE['ps_logo'];
}

function pslg_aktiv() { return 'live' === pslg_modus() || pslg_vorschau(); }

/** Adresse einer Datei aus logo/ mit Änderungszeit, damit Browser neue Fassungen holen. */
function pslg_url( $datei ) {
	$f = __DIR__ . '/logo/' . $datei;
	return plugins_url( 'logo/' . $datei, __FILE__ ) . '?ver=' . ( file_exists( $f ) ? filemtime( $f ) : '0' );
}

add_action( 'template_redirect', function () {
	if ( isset( $_GET['logo'] ) && current_user_can( 'edit_pages' ) ) {
		setcookie( 'ps_logo', '1' === $_GET['logo'] ? '1' : '0', array( 'expires' => time() + WEEK_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
	}
	if ( pslg_vorschau() && ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
}, -1 );

// Kopf und Fuß. Fehlt die Datei, bleibt das bisherige Logo stehen.
add_filter( 'pspr_logo', function ( $html, $ort = 'kopf' ) {
	if ( ! pslg_aktiv() ) { return $html; }
	$svg = @file_get_contents( __DIR__ . '/logo/' . ( 'fuss' === $ort ? 'logo-auf-dunkel.svg' : 'logo-farbe.svg' ) );
	if ( ! $svg ) { return $html; }
	return '<a class="pspr-logo pslg" href="' . esc_url( home_url( '/' ) ) . '" aria-label="parkin.social, home">' . str_replace( '<svg ', '<svg aria-hidden="true" focusable="false" ', $svg ) . '</a>';
}, 10, 2 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! pslg_aktiv() ) { return; }
	wp_add_inline_style( 'ps-porch-rahmen', '.pspr-logo.pslg{flex:none}.pspr-kopf .pslg.pslg svg{width:218px;height:auto}.pspr-fuss .pslg.pslg svg{width:260px;height:auto}'
		. '@media (max-width:1179px){.pspr-kopf .pslg.pslg svg{width:196px}}@media (max-width:360px){.pspr-kopf .pslg.pslg svg{width:158px}}' );
}, 20 );

// Website-Icon: kleine Größen mit der auf Pixel gezeichneten Fassung, sonst die Kachel. Gilt nur für diese Website des Netzwerks.
add_filter( 'get_site_icon_url', function ( $url, $groesse = 512, $blog = 0 ) {
	if ( ( $blog && (int) $blog !== get_current_blog_id() ) || ! pslg_aktiv() ) { return $url; }
	foreach ( array( 32 => 'favicon-32.png', 180 => 'app-symbol-180.png', 192 => 'app-symbol-192.png' ) as $bis => $datei ) {
		if ( (int) $groesse <= $bis ) { return pslg_url( $datei ); }
	}
	return pslg_url( 'app-symbol-512.png' );
}, 20, 3 );
add_filter( 'site_icon_meta_tags', function ( $tags ) {
	if ( pslg_aktiv() ) { $tags[] = '<link rel="icon" href="' . esc_url( pslg_url( 'favicon.svg' ) ) . '" type="image/svg+xml" sizes="any" />'; }
	return $tags;
} );

// Browserfarbe und App-Hintergrund (Plugin netzstandard-leistung) passend zum neuen Kopf statt des bisherigen Rots.
add_filter( 'option_ntz_marke', function ( $o ) {
	if ( is_admin() || ! is_array( $o ) || ! pslg_aktiv() ) { return $o; }
	if ( ! empty( $o['theme_color'] ) ) { $o['theme_color'] = '#FFFFFF'; }
	if ( ! empty( $o['hintergrund'] ) ) { $o['hintergrund'] = '#2B3240'; }
	return $o;
} );

// Teilen-Bild der Startseite. Beiträge und Videos behalten ihre eigenen Bilder.
foreach ( array( 'wpseo_opengraph_image', 'wpseo_twitter_image' ) as $pslg_h ) {
	add_filter( $pslg_h, function ( $url ) { return is_front_page() && pslg_aktiv() ? pslg_url( 'teilen-1200x630.png' ) : $url; }, 20 );
}
unset( $pslg_h );

// Der ausgeblendete Blocksy-Kopf enthält noch das bisherige Logo. Die Console liest es dort täglich aus (Klasse default-logo).
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $bild = null ) {
	if ( is_admin() || ! $bild || (int) $bild->ID !== (int) get_theme_mod( 'custom_logo' ) || false === strpos( $attr['class'] ?? '', 'default-logo' ) || ! pslg_aktiv() ) { return $attr; }
	$attr['src'] = pslg_url( 'logo-farbe.png' );
	unset( $attr['srcset'], $attr['sizes'] );
	return $attr;
}, 20, 2 );

// Logo der Organisation in den strukturierten Daten (Yoast), das Suchmaschinen lesen.
add_filter( 'wpseo_schema_organization', function ( $d ) {
	if ( ! pslg_aktiv() || ! is_array( $d ) || ! is_array( $d['logo'] ?? null ) || ! file_exists( __DIR__ . '/logo/logo-farbe.png' ) ) { return $d; }
	$d['logo']['url'] = $d['logo']['contentUrl'] = pslg_url( 'logo-farbe.png' );
	$d['logo']['width'] = 1200;
	$d['logo']['height'] = 215;
	$d['logo']['caption'] = 'parkin.social';
	return $d;
}, 20 );

add_action( 'wp_footer', function () {
	if ( pslg_vorschau() ) { echo '<p class="pspr-hinweis">Vorschau des neuen Logos, nur für Angemeldete. <a href="' . esc_url( home_url( '/?logo=0' ) ) . '">Bisheriges Logo zeigen</a></p>'; }
}, 91 );
