<?php
/** Baut die Startseite aus dem Modul ohne WordPress (Attrappen, Zahlen vom 31.12.2026). php tests/porch-vorschau.php [gast] > seite.html */
define( 'ABSPATH', '/' );
$GLOBALS['gast'] = in_array( 'gast', $argv, true );
$GLOBALS['muster'] = array(); $GLOBALS['bl'] = array(); $GLOBALS['ab'] = array();
function add_action( $h, $f ) { $GLOBALS['ab'][ $h ][] = $f; } function add_filter( $h, $f ) { $GLOBALS['ab'][ $h ][] = $f; }
function plugins_url( $p, $f ) { return 'file://' . dirname( $f ) . '/' . $p; }
function wp_register_style() {} function register_block_type( $n, $a ) { $GLOBALS['bl'][ $n ] = $a; } function register_block_pattern( $n, $a ) { $GLOBALS['muster'][ $n ] = $a; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return esc_html( $s ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function home_url( $p = '' ) { return 'https://parkin.social' . $p; }
function current_user_can() { return ! $GLOBALS['gast']; } function is_admin() { return false; }
function get_block_wrapper_attributes( $a ) { return 'class="' . $a['class'] . '"'; }
$P = array(
	1 => array( 'ps_study', 'A long official title', array( 'ps_reg_id' => 'NCT07174310', 'ps_phase' => 'Phase 3', 'ps_enrollment' => '900' ) ),
	2 => array( 'ps_study', 'A long official title', array( 'ps_reg_id' => 'NCT06944522', 'ps_phase' => 'Phase 3', 'ps_enrollment' => '102' ) ),
	3 => array( 'ps_study', 'Not in the short list: A Trial of Something in Adults With Parkinson&#8217;s Disease', array( 'ps_reg_id' => 'NCT00000000', 'ps_phase' => '', 'ps_enrollment' => '' ) ),
	11 => array( 'ps_video', 'ALZHEIMER', array( 'ps_youtube_id' => 'CtVaAzKh6-o', 'ps_duration' => '699', 'ps_evidence_label' => 'Published studies', 'ps_channel' => 'Susan Brian MD' ) ),
	12 => array( 'ps_video', 'How', array( 'ps_youtube_id' => 'q7HRFhNdrgU', 'ps_duration' => '233', 'ps_evidence_label' => 'Published studies', 'ps_channel' => 'JMIR Publications' ) ),
	13 => array( 'ps_video', 'DBS', array( 'ps_youtube_id' => 'Hng99DwdGnI', 'ps_duration' => '3548', 'ps_evidence_label' => 'Expert opinion', 'ps_channel' => "Neuro Challenge Foundation for Parkinson's" ) ),
);
function get_posts( $a ) {
	if ( 'post' === $a['post_type'] ) { return array(); }
	if ( 'ps_study' === $a['post_type'] ) { return array_merge( array( 3 ), array( 1, 2 ), range( 100, 128 ) ); }
	$o = array(); foreach ( $GLOBALS['P'] as $i => $p ) { if ( 'ps_video' === $p[0] && ( $p[2]['ps_youtube_id'] === ( $a['meta_value'] ?? '' ) ) ) { $o[] = $i; } } return $o;
}
function get_post_meta( $id, $k ) { return $GLOBALS['P'][ $id ][2][ $k ] ?? ( 'ps_url' === $k ? 'https://clinicaltrials.gov/study/' . ( $GLOBALS['P'][ $id ][2]['ps_reg_id'] ?? '' ) : ( 'ps_reg_id' === $k ? 'NCT' . $id : '' ) ); }
function get_the_title( $id ) { return $GLOBALS['P'][ $id ][1] ?? 'x'; } function get_permalink( $id ) { return 'https://parkin.social/?p=' . $id; }
function get_post_status() { return 'publish'; } function get_post_field() { return '2026-12-16 18:00:00'; } function get_post_type_archive_link() { return 'https://parkin.social/videos/'; }
function wp_count_posts() { return (object) array( 'publish' => 132 ); }
class DB { public $posts = 'p'; public $postmeta = 'm'; public $f;
	function prepare( $s, ...$a ) { $this->f = $a[0]; return $s; }
	function get_results() { $d = array( 'ps_evidence' => $GLOBALS['ev'], 'ps_evidence_label' => array( 'Expert opinion' => 99, 'Personal story' => 18, 'Published studies' => 12, 'Unclear' => 3 ), 'ps_synced' => array( '2026-12-21' => 4, '2026-12-28' => 190 ) );
		$o = array(); foreach ( $d[ $this->f ] as $k => $v ) { $o[] = (object) array( 'wert' => $k, 'n' => $v ); } return $o; } }
$GLOBALS['wpdb'] = new DB();
$GLOBALS['ev'] = in_array( 'schief', $argv, true ) ? array( 1 => 140, 2 => 60, 3 => 12, 4 => 2 ) : array( 1 => 52, 2 => 56, 3 => 39, 4 => 25 );
if ( ! in_array( 'schief', $argv, true ) ) { $P[3] = array( 'ps_study', 'A long official title', array( 'ps_reg_id' => 'NCT06680830', 'ps_phase' => 'Phase 2', 'ps_enrollment' => '150' ) ); }
$modul = dirname( __DIR__ ) . '/plugin/module/';
require $modul . 'parkin-social-porch.php';
foreach ( $GLOBALS['ab']['init'] as $f ) { $f(); }
$html = '';
preg_match_all( '~wp:(parkinsocial/\S+) /~', $GLOBALS['muster']['parkinsocial/porch-startseite']['content'], $m );
foreach ( $m[1] as $n ) { $html .= ( $GLOBALS['bl'][ $n ]['render_callback'] )(); }
if ( strpos( $html, '{{' ) !== false ) { fwrite( STDERR, "Offener Platzhalter\n" ); exit( 1 ); }
// Grobe Nachbildung störender Theme-Regeln.
echo '<!DOCTYPE html><html lang="en-US"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vorschau</title><style>body{margin:0;font:16px/1.65 sans-serif}h1,h2,h3{font-family:serif;margin:0 0 20px}p{margin:0 0 1.5em}ul,ol{margin:0 0 1.5em;padding-left:40px}a{color:#0af}input[type=search]{height:40px;border:1px solid #ccc;width:100%}.entry-content{max-width:1290px;width:90vw;margin:0 auto}.entry-content>*{margin-bottom:28px}img{max-width:100%;height:auto}</style><link rel="stylesheet" href="file://' . $modul . 'porch/css/porch.css"></head><body><div class="entry-content">' . $html . '</div></body></html>';
