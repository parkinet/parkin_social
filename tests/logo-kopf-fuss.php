<?php
/** Prüft Schalter und Ausgabe des Logo-Moduls ohne WordPress. php tests/logo-kopf-fuss.php [json] */
define( 'ABSPATH', '/' ); define( 'WEEK_IN_SECONDS', 604800 );
$F = array(); $G = array( 'modus' => 'vorschau', 'darf' => false, 'front' => true, 'admin' => false );
function add_filter( $h, $f, $p = 10, $n = 1 ) { $GLOBALS['F'][ $h ][] = $f; } function add_action( $h, $f, $p = 10, $n = 1 ) { add_filter( $h, $f ); }
function apply_filters( $h, $w, ...$a ) { foreach ( $GLOBALS['F'][ $h ] ?? array() as $f ) { $w = $f( $w, ...$a ); } return $w; }
function get_option( $k, $d = false ) { return 'ps_logo_modus' === $k ? $GLOBALS['G']['modus'] : $d; }
function current_user_can() { return $GLOBALS['G']['darf']; } function is_admin() { return $GLOBALS['G']['admin']; } function is_front_page() { return $GLOBALS['G']['front']; }
function did_action() { return 1; } function get_theme_mod() { return 7166; } function is_ssl() { return true; } function get_current_blog_id() { return 1; }
function plugins_url( $p ) { return 'https://parkin.social/wp-content/plugins/parkin-social-funktionen/module/' . $p; }
function home_url( $p = '' ) { return 'https://parkin.social' . $p; } function esc_url( $s ) { return $s; } function esc_html( $s ) { return $s; }
function get_term_by() { return false; } function is_post_type_archive() { return false; } function is_singular() { return false; } function is_tax() { return false; } function is_page() { return false; } function is_category() { return false; }
function wp_add_inline_style( $h, $c ) { $GLOBALS['css'] = $c; }
$m = dirname( __DIR__ ) . '/plugin/module/';
require $m . 'parkin-social-porch-rahmen.php';
$ohne = array( pspr_logo(), pspr_logo( 'fuss' ) );
require $m . 'parkin-social-logo.php';
function soll( $ok, $t ) { if ( ! $ok ) { fwrite( STDERR, "FEHLER: $t\n" ); exit( 1 ); } }
$neu = fn() => str_contains( pspr_logo(), 'pslg' );
$icon = fn( $g, $b = 0 ) => apply_filters( 'get_site_icon_url', 'alt.png', $g, $b );
$_GET['logo'] = '1';
soll( ! $neu() && array( pspr_logo(), pspr_logo( 'fuss' ) ) === $ohne && 'alt.png' === $icon( 32 ), 'Besucher sehen in der Vorschau das bisherige Logo, auch mit ?logo=1' );
$G['darf'] = true;  soll( $neu(), 'Angemeldete sehen mit ?logo=1 das neue Logo' );
$_GET['logo'] = '0'; $_COOKIE['ps_logo'] = '1'; soll( ! $neu(), '?logo=0 schlägt den Cookie' );
unset( $_GET['logo'] ); soll( $neu(), 'Der Cookie hält die Vorschau' );
$G['modus'] = 'aus'; soll( ! $neu(), 'aus' );
$G['modus'] = 'live'; $G['darf'] = false; $_COOKIE = array(); soll( $neu(), 'live gilt für Besucher' );
soll( str_contains( pspr_logo(), '#2B3240' ) && str_contains( pspr_logo( 'fuss' ), '#6CC3CF' ), 'Farbe im Kopf, helle Fassung im Fuß' );
soll( str_contains( $icon( 32 ), 'favicon-32' ) && str_contains( $icon( 180 ), 'app-symbol-180' ) && str_contains( $icon( 512 ), 'app-symbol-512' ) && 'alt.png' === $icon( 32, 4 ), 'Icon-Größen, andere Websites unberührt' );
$bild = fn( $id, $k = 'default-logo' ) => apply_filters( 'wp_get_attachment_image_attributes', array( 'src' => 'alt.png', 'srcset' => 'x', 'class' => $k ), (object) array( 'ID' => $id ) );
soll( str_contains( $bild( 7166 )['src'], 'logo-farbe.png' ) && ! isset( $bild( 7166 )['srcset'] ) && 'alt.png' === $bild( 1 )['src'] && 'alt.png' === $bild( 7166, 'wp-image' )['src'], 'Logo im ausgeblendeten Blocksy-Kopf, andere Bilder unberührt' );
$org = apply_filters( 'wpseo_schema_organization', array( 'name' => 'x', 'logo' => array( '@id' => 'y', 'url' => 'alt.png', 'contentUrl' => 'alt.png' ) ) );
soll( str_contains( $org['logo']['url'], 'logo-farbe.png' ) && $org['logo']['url'] === $org['logo']['contentUrl'] && 'y' === $org['logo']['@id'] && 'x' === $org['name'], 'Logo in den strukturierten Daten' );
soll( array( 'name' => 'x' ) === apply_filters( 'wpseo_schema_organization', array( 'name' => 'x' ) ), 'ohne Logo bleibt die Organisation unverändert' );
soll( '#FFFFFF' === apply_filters( 'option_ntz_marke', array( 'theme_color' => '#E84855' ) )['theme_color'], 'Browserfarbe' );
$G['front'] = false; soll( 'x' === apply_filters( 'wpseo_opengraph_image', 'x' ), 'Teilen-Bild nur auf der Startseite' );
foreach ( $F['wp_enqueue_scripts'] as $i => $f ) { if ( $i > 0 ) { $f(); } }
if ( in_array( 'json', $argv, true ) ) { echo json_encode( array( 'kopf' => pspr_logo(), 'fuss' => pspr_logo( 'fuss' ), 'css' => $css ) ); } else { echo "ok\n"; }
