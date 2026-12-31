<?php
/**
 * Unterseiten im Stil „Hauseingang“ (Redesign B): Research, Videos, Stories und alle übrigen Seiten.
 * Greift nur, wenn pspr_aktiv() zustimmt (Schalter in parkin-social-porch-rahmen.php). Inhalte bleiben unverändert,
 * nur Vorlage und Gestaltung wechseln. Bühnenbilder liegen in porch/teile/.
 * Version: 0.1.1
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'template_include', function ( $t ) {
	return function_exists( 'pspr_aktiv' ) && pspr_aktiv() ? __DIR__ . '/porch/vorlage.php' : $t;
}, 99 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'pspr_aktiv' ) || ! pspr_aktiv() ) { return; }
	$css = __DIR__ . '/porch/css/seiten.css';
	wp_enqueue_style( 'ps-porch-seiten', plugins_url( 'porch/css/seiten.css', __FILE__ ), array( 'ps-porch' ), file_exists( $css ) ? (string) filemtime( $css ) : '0.1.0' );
}, 20 );

/* ------------------------------------------------------------ Videos: Filter nach Quelle (?source=) */

function pspt_quellen() {
	return array( 'expert' => 'Expert opinion', 'personal' => 'Personal story', 'studies' => 'Published studies', 'unclear' => 'Unclear' );
}
function pspt_quelle() {
	$q = isset( $_GET['source'] ) && is_string( $_GET['source'] ) ? sanitize_key( $_GET['source'] ) : '';
	return isset( pspt_quellen()[ $q ] ) ? $q : '';
}
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'ps_video' ) || ! pspt_quelle() ) { return; }
	$mq   = (array) ( $q->get( 'meta_query' ) ?: array() );
	$mq[] = array( 'key' => 'ps_evidence_label', 'value' => pspt_quellen()[ pspt_quelle() ] );
	$q->set( 'meta_query', $mq );
} );

/* ------------------------------------------------------------ Bausteine */

/** Teil aus porch/teile/ mit Werten füllen. Werte sind bereits maskiert. */
function pspt_teil( $name, $werte = array() ) {
	$ers = array();
	foreach ( $werte as $k => $v ) { $ers[ '{{' . $k . '}}' ] = (string) $v; }
	return strtr( (string) file_get_contents( __DIR__ . '/porch/teile/' . $name . '.html' ), $ers );
}
function pspt_rahmen( $html, $klasse = '' ) { return '<div class="psp ' . esc_attr( trim( 'pspt ' . $klasse ) ) . '">' . $html . '</div>'; }

function pspt_kopf( $titel, $zusatz = '' ) { return pspt_teil( 'seite-kopf', array( 'titel' => esc_html( $titel ), 'zusatz' => $zusatz ) ); }
function pspt_ende( $frage = 'Have a question?', $etikett = 'Search the whole site' ) {
	return pspt_teil( 'seite-ende', array( 'frage' => esc_html( $frage ), 'etikett' => esc_html( $etikett ), 'url_suche' => esc_url( home_url( '/search/' ) ) ) );
}
function pspt_ungeprueft() {
	return '<p class="who">Not yet medically reviewed. We link our sources so you can check them. <a href="' . esc_url( home_url( '/sources/' ) ) . '">How we work</a></p>';
}

/** Inhaltsabschnitt mit Handlauf links. $seite: Sprungliste, $klasse: weit für Listen und Werkzeuge. */
function pspt_inhalt( $html, $klasse = '', $seite = '' ) {
	return '<section class="sec ' . ( $seite ? 'art-b' : 'pspt-b' ) . '"><div class="fr"><div class="r v d" aria-hidden="true" style="left:calc(53 * var(--u));width:var(--rw);top:0;bottom:0"></div><div class="mr m" aria-hidden="true"></div>'
		. $seite . '<div class="bd ' . esc_attr( $klasse ) . '">' . $html . '</div></div></section>';
}

function pspt_blaettern() {
	$l = paginate_links( array( 'type' => 'array', 'mid_size' => 1, 'prev_text' => 'Previous', 'next_text' => 'Next' ) );
	return $l ? '<nav class="pspt-blaettern" aria-label="Pages"><ul><li>' . implode( '</li><li>', $l ) . '</li></ul></nav>' : '';
}

/* ------------------------------------------------------------ Research */

function pspt_research() {
	$ev  = psp_werte( 'evidence' );
	$tr  = psp_werte( 'trials' );
	$r   = get_option( 'ps_research_review' );
	if ( ! is_array( $ev ) || ! is_array( $tr ) || ! is_array( $r ) || empty( $r['gebiete'] ) || ! function_exists( 'psr_gebiete' ) ) { return ''; }
	$alle = count( get_posts( array( 'post_type' => 'ps_study', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => array( psp_us() ) ) ) );
	$geb  = psr_gebiete();
	$max  = max( 1, max( array_column( $r['gebiete'], 'n' ) ) );
	$f    = '<ul>';
	foreach ( $r['gebiete'] as $k => $v ) {
		if ( ! $v['n'] || ! isset( $geb[ $k ] ) ) { continue; }
		$f .= '<li class="fb"><span>' . esc_html( $geb[ $k ][0] ) . '</span><div class="ln"><div class="tot" style="width:calc(' . round( $v['n'] / $max, 5 ) . ' * var(--bw))"><b style="width:' . round( 100 * $v['offen'] / $v['n'], 2 ) . '%"></b></div><span class="v">' . (int) $v['offen'] . ' of ' . (int) $v['n'] . '</span></div></li>';
	}
	$f .= '</ul>';
	$d  = '';
	if ( ! empty( $r['bald'] ) ) {
		$d = '<h3 class="h3 pspt-bald">Due to finish in the next 6 months</h3><p>' . (int) $r['bald_n'] . ' trials are due to finish, according to the registers. Results usually follow months later, and planned dates often move.</p><ul class="two">';
		foreach ( $r['bald'] as $b ) {
			if ( 'publish' !== get_post_status( $b['id'] ) ) { continue; }
			$nr = (string) get_post_meta( $b['id'], 'ps_reg_id', true );
			$d .= '<li class="trow"><p class="vt"><a href="' . esc_url( get_permalink( $b['id'] ) ) . '">' . esc_html( psp_titel( $b['id'], $nr ) ) . '</a></p><p>' . esc_html( implode( ', ', array_filter( array( (string) $b['phase'], 'due ' . gmdate( 'F Y', $b['ende'] ) ) ) ) ) . '</p></li>';
		}
		$d .= '</ul>';
	}
	return pspt_teil( 'research', $ev + array( 'studien' => psp_studien( psp_us_studien(), 6, 'two' ) ) + $tr + array(
		'n_us_alle'        => $alle,
		'n_gesamt'         => (int) $r['gesamt'],
		'felder'           => $f,
		'demnaechst'       => $d,
		'url_arbeit'       => esc_url( home_url( '/sources/' ) ),
		'url_us_alle'      => esc_url( home_url( '/research/trials/?country=us' ) ),
		'url_meilensteine' => esc_url( home_url( '/research/milestones/' ) ),
	) );
}

/* ------------------------------------------------------------ Videos */

function pspt_videozeile( $id ) {
	$yt  = (string) get_post_meta( $id, 'ps_youtube_id', true );
	$min = (int) round( (int) get_post_meta( $id, 'ps_duration', true ) / 60 );
	return '<li class="vp"><p class="pn">' . ( $min ? '<span class="x">' . $min . '</span> min' : 'Video' ) . '</p><div><p class="src">' . esc_html( get_post_meta( $id, 'ps_evidence_label', true ) ?: 'Unclear' ) . '</p><h3 class="h3"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( psp_titel( $id, $yt ) ) . '</a></h3><p>' . esc_html( get_post_meta( $id, 'ps_channel', true ) ) . '</p>'
		. ( psp_sponsor( $yt ) ? '<p class="b">' . esc_html( psp_sponsor( $yt ) ) . '</p>' : '' ) . '</div></li>';
}

function pspt_videos() {
	global $wp_query;
	$archiv = get_post_type_archive_link( 'ps_video' );
	$thema  = is_tax( 'video_topic' ) ? single_term_title( '', false ) : '';
	$quelle = $thema ? '' : pspt_quelle();
	$h      = $thema ? pspt_kopf( $thema, '<p class="big">Videos on this topic, with a source label on every one.</p>' ) : pspt_teil( 'videos-kopf' );
	if ( ! $thema ) {
		$z   = psp_zaehlen( 'ps_video', 'ps_evidence_label' );
		$n   = (int) wp_count_posts( 'ps_video' )->publish;
		$z   = array_filter( array_intersect_key( $z, array_flip( pspt_quellen() ) ) );
		arsort( $z );
		$b   = '<ul class="pspt-balken">';
		foreach ( $z as $name => $k ) {
			$s  = array_search( $name, pspt_quellen(), true );
			$b .= '<li class="sb"><p class="src"><a href="' . esc_url( add_query_arg( 'source', $s, $archiv ) . '#list' ) . '"' . ( $s === $quelle ? ' aria-current="true"' : '' ) . '>' . esc_html( $name ) . '</a></p><div class="ln"><b style="width:' . round( 86 * $k / max( $z ), 3 ) . '%"></b><span class="n">' . (int) $k . '</span></div></li>';
		}
		$worte = array( 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four' );
		if ( $z ) { $h .= pspt_teil( 'videos-balken', array( 'n_videos' => $n, 'n_arten' => $worte[ count( $z ) ], 'balken' => $b . '</ul>' ) ); }
	}
	$l = '<ul>';
	while ( have_posts() ) { the_post(); $l .= pspt_videozeile( get_the_ID() ); }
	$l .= '</ul>';
	$seite = max( 1, (int) get_query_var( 'paged' ) );
	$zeile = 'Every video carries its source label above the title.' . ( $wp_query->max_num_pages > 1 ? ' Page ' . $seite . ' of ' . (int) $wp_query->max_num_pages . '.' : '' );
	if ( $quelle ) { $zeile = esc_html( $wp_query->found_posts ) . ' videos with this label. <a href="' . esc_url( $archiv . '#list' ) . '">Show all videos</a>'; }
	$h .= '<div id="list"></div>' . pspt_teil( 'videos-liste', array( 'titel' => $quelle ? esc_html( pspt_quellen()[ $quelle ] ) : ( $thema ? 'Videos' : 'All videos, newest first' ), 'zeile' => $zeile, 'liste' => $l . pspt_blaettern() ) );
	return $h . pspt_ende( 'Heard something in a video?', 'Look up what the research says' );
}

/* ------------------------------------------------------------ Einzelne Seiten und Beiträge */

/** Überschriften bekommen Anker und eine Schelle am Handlauf. Liefert Inhalt und Sprungliste. */
function pspt_gliedern( $html ) {
	$nav  = '';
	$nr   = 0;
	$html = preg_replace_callback( '~<h2([^>]*)>(.*?)</h2>~s', function ( $m ) use ( &$nav, &$nr ) {
		$nr++;
		$id   = 'part-' . $nr;
		$nav .= '<a href="#' . $id . '">' . esc_html( html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES, 'UTF-8' ) ) . '</a>';
		return '<h2 class="h2 pspt-h" id="' . $id . '"><span class="k ks" aria-hidden="true"></span>' . $m[2] . '</h2>';
	}, $html );
	return array( $html, $nr > 2 ? '<nav class="side" aria-label="On this page"><p class="b">On this page</p>' . $nav . '</nav>' : '' );
}

function pspt_einzeln() {
	the_post();
	$id  = get_the_ID();
	$typ = get_post_type();
	if ( 'page' === $typ && has_block( 'parkinsocial/porch-hero' ) ) { return apply_filters( 'the_content', get_the_content() ); }
	// Die Vorlesen-Leiste ist deutsch beschriftet und liest mit deutscher Stimme. Auf der englischen Seite bleibt sie weg.
	remove_filter( 'the_content', 'parkin_vorlesen_inhalt', 5 );
	$html  = apply_filters( 'the_content', get_the_content() );
	$titel = html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' );
	if ( 'post' === $typ ) {
		list( $html, $nav ) = pspt_gliedern( $html );
		$kat = get_the_category();
		$html = preg_replace( '~(<h2[^>]*><span[^>]*></span>What this means for you</h2>.*?)(?=<p[^>]*>\s*(?:<strong>)?Sources|$)~s', '<div class="pspt-fazit">$1</div>', $html, 1 );
		if ( 8268 === $id ) {
			// Text und Zeichnung gehören zu genau dieser Story, wie auf der Startseite.
			$html = preg_replace( '~(id="part-1">.*?</h2>\s*<p.*?</p>)~s', '$1' . str_replace( '$', '\$', pspt_teil( 'story-bild' ) ), $html, 1 );
			$html = '<div class="short"><h2 class="h3">The short answer</h2><p>There is no approved medicine that targets alpha-synuclein yet.</p></div>' . $html;
		}
		return pspt_kopf( $titel, '<p class="big">' . esc_html( psp_datum( get_post_field( 'post_date', $id ) ) . ( $kat ? '. ' . html_entity_decode( $kat[0]->name ) : '' ) ) . '</p>' . pspt_ungeprueft() ) . pspt_inhalt( $html, '', $nav ) . pspt_ende();
	}
	if ( 'ps_video' === $typ ) {
		$titel = psp_titel( $id, (string) get_post_meta( $id, 'ps_youtube_id', true ) );
		$sp    = psp_sponsor( (string) get_post_meta( $id, 'ps_youtube_id', true ) );
		return pspt_kopf( $titel, '<p class="big">' . esc_html( ( get_post_meta( $id, 'ps_evidence_label', true ) ?: 'Unclear' ) . '. ' . get_post_meta( $id, 'ps_channel', true ) ) . '</p><p class="who">' . ( $sp ? '<span class="b">' . esc_html( $sp ) . '</span> ' : '' ) . 'The label names the source. It does not mean the video is right.</p>' ) . pspt_inhalt( $html, 'pspt-weit' ) . pspt_ende( 'Heard something in a video?', 'Look up what the research says' );
	}
	$zusatz = in_array( $typ, array( 'ps_study', 'ps_paper' ), true ) || is_page( array( 'milestones', 'key-facts' ) ) ? pspt_ungeprueft() : '';
	$weit   = in_array( $typ, array( 'ps_study', 'ps_paper' ), true ) || preg_match( '~<!-- wp:(parkinsocial|calmpark)/~', get_the_content() );
	return pspt_kopf( $titel, $zusatz ) . pspt_inhalt( $html, $weit ? 'pspt-weit' : '' ) . ( is_page( 'search' ) ? pspt_schluss() : pspt_ende() );
}

/** Schluss ohne zweites Suchfeld, für die Suchseite. */
function pspt_schluss() {
	return preg_replace( '~<form.*?</form>~s', '<p class="pspt-arzt">For anything about your own treatment, ask your neurologist or movement disorder specialist.</p>', pspt_ende( 'About your own treatment' ), 1 );
}

/* ------------------------------------------------------------ Listen, leere Seiten */

function pspt_liste() {
	$titel = is_home() ? get_the_title( (int) get_option( 'page_for_posts' ) ) : ( is_404() ? 'Page not found' : html_entity_decode( wp_strip_all_tags( is_category() || is_tag() || is_tax() ? single_term_title( '', false ) : get_the_archive_title() ), ENT_QUOTES, 'UTF-8' ) );
	$l     = '';
	while ( have_posts() ) {
		the_post();
		$bild = has_post_thumbnail() ? get_the_post_thumbnail( null, 'medium_large', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 600px) 90vw, 240px' ) ) : '';
		$l .= '<li class="trow' . ( $bild ? ' mit-bild' : '' ) . '">' . $bild . '<div><h2 class="h3"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ) ) . '</a></h2><p class="sm">' . esc_html( psp_datum( get_the_date( 'Y-m-d' ) ) ) . '</p><p>' . esc_html( html_entity_decode( wp_strip_all_tags( get_the_excerpt() ), ENT_QUOTES, 'UTF-8' ) ) . '</p></div></li>';
	}
	$leer = is_404() ? 'This page does not exist, or it has moved. The search below covers the whole site.' : 'There are no articles here yet.';
	return pspt_kopf( $titel ) . pspt_inhalt( $l ? '<ul class="pspt-artikel">' . $l . '</ul>' . pspt_blaettern() : '<p class="big">' . $leer . '</p>', 'pspt-weit' ) . pspt_ende();
}

/** Inhalt der aufgerufenen Seite. */
function pspt_seite() {
	if ( is_front_page() ) {
		the_post();
		$muster = WP_Block_Patterns_Registry::get_instance()->get_registered( 'parkinsocial/porch-startseite' );
		return do_blocks( has_block( 'parkinsocial/porch-hero' ) ? get_the_content() : (string) ( $muster['content'] ?? '' ) );
	}
	if ( is_page( 'research' ) ) {
		$h = pspt_research();
		if ( '' !== $h ) { return pspt_rahmen( $h ); }
	}
	if ( is_post_type_archive( 'ps_video' ) || is_tax( 'video_topic' ) ) { return pspt_rahmen( pspt_videos() ); }
	if ( is_singular() ) {
		$h = pspt_einzeln();
		return has_block( 'parkinsocial/porch-hero' ) ? $h : pspt_rahmen( $h );
	}
	return pspt_rahmen( pspt_liste() );
}
