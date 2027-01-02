<?php
/**
 * Teilen-Bilder im Look „Hauseingang“: ergänzt die Anfrage an den Bilddienst (api.parkiwissen.de, Aufbau „haus“)
 * um Farben, Logo und Bild und erneuert alle Bilder, sobald sich Palette oder Logo ändern.
 * Schalter: Option ps_teilenbild_haus = live | aus (Standard aus: alles wie bisher).
 * Das vorige Bild eines Beitrags bleibt erhalten (Meta ps_teilenbild_alt), pstb_zurueck() stellt es wieder her.
 * Version: 0.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const PSTB_FASSUNG = '1';

function pstb_aktiv() { return 'live' === get_option( 'ps_teilenbild_haus', 'aus' ); }

/** Farben aus der Blocksy-Palette; fehlt ein Platz, gilt der Wert aus dem DesignSet. */
function pstb_farben() {
	$p   = get_theme_mod( 'colorPalette' );
	$aus = array();
	foreach ( array( 'titel' => array( 4, '#2B3240' ), 'art' => array( 10, '#7A4A2E' ), 'flaeche' => array( 6, '#DDECF2' ), 'leiste' => array( 2, '#006878' ), 'grund' => array( 8, '#FFFFFF' ) ) as $k => $v ) {
		$c         = is_array( $p ) ? (string) ( $p[ 'color' . $v[0] ]['color'] ?? '' ) : '';
		$aus[ $k ] = preg_match( '/^#[0-9A-Fa-f]{6}$/', $c ) ? strtoupper( $c ) : $v[1];
	}
	return $aus;
}

/** Kennung des aktuellen Looks. Ändert sie sich, werden alle Teilen-Bilder erneuert. */
function pstb_stand() {
	return substr( md5( PSTB_FASSUNG . wp_json_encode( pstb_farben() ) . @md5_file( __DIR__ . '/logo/logo-farbe.png' ) ), 0, 12 );
}

function pstb_uri( $daten, $typ ) { return 'data:image/' . $typ . ';base64,' . base64_encode( $daten ); }

/** Beitragsbild als Hochformat-Ausschnitt (JPEG). Waagerechte Lage 0 bis 1, wo die Mitte das Motiv abschneidet. */
function pstb_beitragsbild( $id ) {
	$lage = array( 8342 => 0.39, 8382 => 0.15, 8389 => 0.15, 8442 => 0.1 );
	$f    = get_attached_file( (int) get_post_thumbnail_id( $id ) );
	$e    = $f && is_readable( $f ) ? wp_get_image_editor( $f ) : null;
	if ( ! $e || is_wp_error( $e ) ) { return ''; }
	$g = $e->get_size();
	$w = (int) min( $g['width'], round( $g['height'] * 520 / 608 ) );
	$h = (int) min( $g['height'], round( $w * 608 / 520 ) );
	if ( is_wp_error( $e->crop( (int) ( ( $g['width'] - $w ) * ( $lage[ $id ] ?? 0.5 ) ), (int) ( ( $g['height'] - $h ) / 2 ), $w, $h, 520, 608 ) ) ) { return ''; }
	$e->set_quality( 84 );
	$t = wp_tempnam( 'pstb' ) . '.jpg';
	$s = $e->save( $t, 'image/jpeg' );
	$b = is_wp_error( $s ) ? '' : (string) file_get_contents( $s['path'] );
	foreach ( array( $t, substr( $t, 0, -4 ), is_wp_error( $s ) ? '' : $s['path'] ) as $weg ) { if ( $weg && file_exists( $weg ) ) { unlink( $weg ); } }
	return $b ? pstb_uri( $b, 'jpeg' ) : '';
}

add_filter( 'psa_teilenbild_daten', function ( $d, $p ) {
	if ( ! pstb_aktiv() ) { return $d; }
	$f = pstb_farben();
	$grund = $f['grund'];
	unset( $f['grund'] );
	$video     = 'ps_video' === $p->post_type;
	$forschung = has_category( 'research-news', $p ) || in_array( $p->post_name, array( 'research', 'publications', 'trials', 'milestones', 'sources' ), true );
	if ( $video ) { $d['art'] = rtrim( (string) $d['art'], ' ·' ); }
	elseif ( has_category( 'everyday-life', $p ) ) { $d['art'] = 'Everyday life'; }
	elseif ( has_category( 'research-news', $p ) ) { $d['art'] = 'Research explained'; }
	elseif ( 'ParkinSocial' === $d['art'] ) { $d['art'] = ''; }
	$bild = $video ? '' : pstb_beitragsbild( $p->ID );
	if ( ! $bild ) {
		$bild = pstb_uri( (string) file_get_contents( __DIR__ . '/teilenbild/' . ( $video ? 'video' : ( $forschung ? 'forschung' : 'seite' ) ) . '.jpg' ), 'jpeg' );
	}
	return array_merge( $d, array( 'layout' => 'haus', 'satz' => '', 'grund' => $grund, 'farben' => $f, 'bild' => $bild, 'logo' => pstb_uri( (string) file_get_contents( __DIR__ . '/logo/logo-farbe.png' ), 'png' ) ) );
}, 20, 2 );

// Jedes neu erzeugte Bild merkt sich, zu welchem Look es gehört.
foreach ( array( 'added_post_meta', 'updated_post_meta' ) as $pstb_h ) {
	add_action( $pstb_h, function ( $mid, $id, $key ) {
		if ( 'ps_teilenbild_id' === $key && pstb_aktiv() && empty( $GLOBALS['pstb_zurueck'] ) ) { update_post_meta( $id, 'ps_teilenbild_stand', pstb_stand() ); }
	}, 10, 3 );
}
unset( $pstb_h );

/** Ein Bild erneuern. Das bisherige bleibt als ps_teilenbild_alt erhalten, wenn es einen anderen Look hat. */
function pstb_erneuern( $id ) {
	if ( ! pstb_aktiv() || ! function_exists( 'psa_teilenbild_fuer' ) ) { return new WP_Error( 'pstb', 'aus' ); }
	$alt = (int) get_post_meta( $id, 'ps_teilenbild_id', true );
	$url = (string) get_post_meta( $id, '_yoast_wpseo_opengraph-image', true );
	$neu = $alt && get_post_meta( $id, 'ps_teilenbild_stand', true ) !== pstb_stand();
	if ( $neu ) { delete_post_meta( $id, 'ps_teilenbild_id' ); }   // sonst löscht psa_teilenbild_fuer() das alte Bild
	$r = psa_teilenbild_fuer( $id );
	if ( $neu && is_wp_error( $r ) ) {
		$GLOBALS['pstb_zurueck'] = true;
		update_post_meta( $id, 'ps_teilenbild_id', $alt );
		unset( $GLOBALS['pstb_zurueck'] );
	} elseif ( $neu ) {
		$vorher = get_post_meta( $id, 'ps_teilenbild_alt', true );
		update_post_meta( $id, 'ps_teilenbild_alt', array( 'id' => $alt, 'url' => $url, 'am' => time() ) );
		if ( is_array( $vorher ) && (int) $vorher['id'] !== $alt ) { wp_delete_attachment( (int) $vorher['id'], true ); }
	}
	return $r;
}

/** Voriges Bild wiederherstellen. */
function pstb_zurueck( $id ) {
	$a = get_post_meta( $id, 'ps_teilenbild_alt', true );
	if ( ! is_array( $a ) || ! get_post( (int) $a['id'] ) ) { return false; }
	$GLOBALS['pstb_zurueck'] = true;
	foreach ( array( 'ps_teilenbild_id' => $a['id'], '_yoast_wpseo_opengraph-image' => $a['url'], '_yoast_wpseo_opengraph-image-id' => $a['id'], '_yoast_wpseo_twitter-image' => $a['url'] ) as $k => $v ) { update_post_meta( $id, $k, $v ); }
	delete_post_meta( $id, 'ps_teilenbild_stand' );
	delete_post_meta( $id, 'ps_teilenbild_alt' );
	unset( $GLOBALS['pstb_zurueck'] );
	return true;
}

/** Veröffentlichte Inhalte, deren Bild nicht zum aktuellen Look passt. */
function pstb_offen( $n = -1 ) {
	return get_posts( array(
		'post_type'   => array( 'ps_video', 'post', 'page' ),
		'post_status' => 'publish',
		'numberposts' => $n,
		'fields'      => 'ids',
		'meta_query'  => array(
			'relation' => 'AND',
			array( 'key' => 'ps_teilenbild_id', 'compare' => 'EXISTS' ),
			array( 'relation' => 'OR', array( 'key' => 'ps_teilenbild_stand', 'compare' => 'NOT EXISTS' ), array( 'key' => 'ps_teilenbild_stand', 'value' => pstb_stand(), 'compare' => '!=' ) ),
		),
	) );
}

// Alle 10 Minuten höchstens 8 Bilder. Ist nichts offen, endet der Lauf nach einer Abfrage. Nach 3 Fehlern in Folge Pause bis zum nächsten Lauf.
add_action( 'init', function () {
	if ( pstb_aktiv() && ! wp_next_scheduled( 'pstb_takt' ) ) { wp_schedule_event( time() + 120, 'pst_10min', 'pstb_takt' ); }
	if ( ! pstb_aktiv() && wp_next_scheduled( 'pstb_takt' ) ) { wp_clear_scheduled_hook( 'pstb_takt' ); }
}, 20 );
add_action( 'pstb_takt', function () {
	if ( ! pstb_aktiv() || get_transient( 'pstb_laeuft' ) ) { return; }
	set_transient( 'pstb_laeuft', 1, 5 * MINUTE_IN_SECONDS );
	$fehler = 0;
	foreach ( pstb_offen( 8 ) as $id ) {
		if ( is_wp_error( pstb_erneuern( $id ) ) ) { if ( ++$fehler >= 3 ) { break; } } else { $fehler = 0; }
	}
	delete_transient( 'pstb_laeuft' );
} );

// Für den Design-Worker der Console: Zahl der offenen Bilder, ohne Inhalte.
add_action( 'rest_api_init', function () {
	register_rest_route( 'parkinsocial/v1', '/teilenbilder-stand', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$r = get_transient( 'pstb_zahl' );
			if ( ! is_array( $r ) ) {
				$r = array( 'aktiv' => pstb_aktiv(), 'offen' => count( pstb_offen() ), 'stand' => pstb_stand() );
				set_transient( 'pstb_zahl', $r, 5 * MINUTE_IN_SECONDS );
			}
			return $r;
		},
	) );
} );
