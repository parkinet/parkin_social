<?php
/**
 * Startseite „Hauseingang“ (Redesign B, von Knut gewählt am 31.12.2026).
 * Neun dynamische Blöcke parkinsocial/porch-*, die zusammen die Startseite ergeben. Der Handlauf verbindet
 * die Abschnitte, deshalb gilt die Reihenfolge aus dem Muster parkinsocial/porch-startseite.
 * Bühnenbilder und Text liegen in porch/teile/, Zahlen und Listen kommen bei jedem Aufruf aus der Datenbank.
 * Version: 0.2.1
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Block => Titel im Editor, in der Reihenfolge der Seite. */
function psp_bloecke() {
	return array(
		'hero'       => 'Porch 1: Hauseingang mit Suche',
		'topics'     => 'Porch 2: Alltagsthemen',
		'care'       => 'Porch 3: Bank für Angehörige und CalmPark',
		'videos'     => 'Porch 4: Videos nach Quelle',
		'story'      => 'Porch 5: Story',
		'evidence'   => 'Porch 6: Pfeiler zur Belegstärke',
		'trials'     => 'Porch 7: Studien mit US-Standort',
		'milestones' => 'Porch 8: Meilensteine',
		'end'        => 'Porch 9: Suche am Ende',
	);
}

add_action( 'init', function () {
	$css = __DIR__ . '/porch/css/porch.css';
	wp_register_style( 'ps-porch', plugins_url( 'porch/css/porch.css', __FILE__ ), array(), file_exists( $css ) ? (string) filemtime( $css ) : '0.1.0' );
	$muster = '';
	foreach ( psp_bloecke() as $name => $titel ) {
		register_block_type( 'parkinsocial/porch-' . $name, array(
			'api_version'     => 3,
			'title'           => $titel,
			'category'        => 'widgets',
			'style'           => 'ps-porch',
			'supports'        => array( 'html' => false, 'multiple' => false, 'autoRegister' => true ), // autoRegister: im Editor nutzbar ohne eigenes Skript (ab WordPress 7.0)
			'render_callback' => function () use ( $name ) { return psp_render( $name ); },
		) );
		$muster .= '<!-- wp:parkinsocial/porch-' . $name . ' /-->';
	}
	register_block_pattern( 'parkinsocial/porch-startseite', array(
		'title'      => 'Startseite Hauseingang',
		'categories' => array( 'featured' ),
		'content'    => $muster,
	) );
} );

/* ------------------------------------------------------------ Daten */

/** Anzahl veröffentlichter Beiträge je Wert eines Feldes, auf einen Inhaltstyp begrenzt. */
function psp_zaehlen( $typ, $feld ) {
	global $wpdb;
	$out = array();
	$z   = $wpdb->get_results( $wpdb->prepare(
		"SELECT m.meta_value AS wert, COUNT(DISTINCT p.ID) AS n FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_type = %s AND p.post_status = 'publish' GROUP BY m.meta_value",
		$feld, $typ
	) );
	foreach ( (array) $z as $r ) { $out[ (string) $r->wert ] = (int) $r->n; }
	return $out;
}

/** Bedingung „mindestens ein Standort in den USA“. */
function psp_us() { return array( 'key' => 'ps_countries', 'value' => 'United States', 'compare' => 'LIKE' ); }

/** IDs aller Studien mit US-Standort, die gerade Teilnehmende suchen (ohne „öffnet bald“). */
function psp_us_studien() {
	return get_posts( array(
		'post_type' => 'ps_study', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC',
		'meta_query' => array( psp_us(), array( 'key' => 'ps_status', 'value' => array( 'RECRUITING', 'ENROLLING_BY_INVITATION' ), 'compare' => 'IN' ) ),
	) );
}

/** Kurze, von Hand geschriebene Titel. Fehlt einer, steht der Titel aus der Datenbank. */
function psp_kurztitel( $schluessel ) {
	$t = array(
		'NCT07174310' => "Prasinezumab in early-stage Parkinson's (PARAISO)",
		'NCT06944522' => 'Bemdaneprocel (exPDite-2)',
		'NCT07804615' => 'Vista PD: VIM0423 for tremor',
		'NCT07514858' => 'DARE2: Lu AF28996 for motor fluctuations',
		'NCT05266417' => 'NOSE-PD: intranasal insulin and glutathione',
		'NCT06680830' => "NEU-411 in early Parkinson's (NEULARK)",
		'CtVaAzKh6-o' => "Alzheimer's. Parkinson's. Dementia. What the GLP-1 research actually shows",
		'q7HRFhNdrgU' => 'Is Voice AI Really Detecting Parkinson Disease? The Age Bias Problem',
		'Hng99DwdGnI' => "Deep Brain Stimulation (DBS) for Parkinson's Disease: Continuous vs. Adaptive",
	);
	return $t[ $schluessel ] ?? '';
}
function psp_titel( $id, $schluessel ) {
	$k = psp_kurztitel( $schluessel );
	return '' !== $k ? $k : html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' );
}

/** „2026-12-28“ wird „December 28, 2026“, unabhängig von der Seitensprache. */
function psp_datum( $iso ) {
	$z = strtotime( (string) $iso . ' UTC' );
	return $z ? gmdate( 'F j, Y', $z ) : '';
}

/* ------------------------------------------------------------ Bausteine */

/** Bezahlte Beiträge werden benannt. */
function psp_sponsor( $yt ) { return 'Hng99DwdGnI' === $yt ? 'Webinar sponsored by Medtronic.' : ''; }

function psp_videos() {
	// Zuerst die ausgesuchten, dann mit den neuesten auffüllen.
	$ids = array();
	foreach ( array( 'CtVaAzKh6-o', 'q7HRFhNdrgU', 'Hng99DwdGnI' ) as $yt ) {
		$ids = array_merge( $ids, get_posts( array( 'post_type' => 'ps_video', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'ps_youtube_id', 'meta_value' => $yt ) ) );
	}
	if ( count( $ids ) < 3 ) {
		$ids = array_merge( $ids, get_posts( array( 'post_type' => 'ps_video', 'post_status' => 'publish', 'numberposts' => 3, 'fields' => 'ids', 'post__not_in' => $ids ) ) );
	}
	$h       = '<ul>';
	foreach ( array_slice( $ids, 0, 3 ) as $id ) {
		$yt  = (string) get_post_meta( $id, 'ps_youtube_id', true );
		$min = (int) round( (int) get_post_meta( $id, 'ps_duration', true ) / 60 );
		$h  .= '<li class="vr"><p class="src">' . esc_html( get_post_meta( $id, 'ps_evidence_label', true ) ?: 'Unclear' ) . '</p><div><p class="vt"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( psp_titel( $id, $yt ) ) . '</a></p><p>'
			. esc_html( get_post_meta( $id, 'ps_channel', true ) . ( psp_sponsor( $yt ) ? '. ' . psp_sponsor( $yt ) : '' ) ) . '</p></div><p class="dur">' . ( $min ? $min . ' min' : '' ) . '</p></li>';
	}
	return $h . '</ul>';
}

function psp_studien( $ids, $anzahl = 3, $klasse = '' ) {
	$wahl = array();
	foreach ( $ids as $id ) { $wahl[ (string) get_post_meta( $id, 'ps_reg_id', true ) ] = $id; }
	// Ausgesuchte nur zeigen, solange sie wirklich rekrutieren. Sonst rücken andere nach.
	$fest = array_intersect_key( $wahl, array_flip( array( 'NCT07174310', 'NCT06944522', 'NCT06680830', 'NCT07804615', 'NCT07514858', 'NCT05266417' ) ) );
	$h    = $klasse ? '<ul class="' . esc_attr( $klasse ) . '">' : '<ul>';
	foreach ( array_slice( $fest + $wahl, 0, $anzahl, true ) as $nr => $id ) {
		$n     = (int) get_post_meta( $id, 'ps_enrollment', true );
		$zeile = implode( ', ', array_filter( array( (string) get_post_meta( $id, 'ps_phase', true ), $n ? number_format( $n ) . ' planned participants' : '' ) ) );
		$h    .= '<li class="trow"><p class="vt"><a href="' . esc_url( get_post_meta( $id, 'ps_url', true ) ) . '">' . esc_html( psp_titel( $id, $nr ) ) . '</a></p>' . ( $zeile ? '<p>' . esc_html( $zeile ) . '</p>' : '' ) . '<p class="sm">Register number ' . esc_html( $nr ) . '</p></li>';
	}
	return $h . '</ul>';
}

function psp_bild( $datei, $alt ) {
	if ( ! file_exists( __DIR__ . '/porch/img/' . $datei ) ) { return ''; }
	return '<img src="' . esc_url( plugins_url( 'porch/img/' . $datei, __FILE__ ) ) . '" alt="' . esc_attr( $alt ) . '" width="1216" height="832" loading="lazy" decoding="async">';
}

/** Artikel aus „Everyday life“. Ohne Artikel sehen nur Redakteure Musterthemen, Besucher nichts. */
function psp_themen() {
	$p = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'category_name' => 'everyday-life', 'numberposts' => 4 ) );
	$h = '';
	if ( $p ) {
		foreach ( $p as $i => $b ) {
			$bild = get_the_post_thumbnail( $b, 'large', array( 'alt' => '', 'loading' => 'lazy' ) );
			$h   .= '<li class="g' . ( $i + 1 ) . '">' . $bild . '<h3 class="w"><a href="' . esc_url( get_permalink( $b ) ) . '">' . esc_html( get_the_title( $b ) ) . '</a></h3><p>' . esc_html( wp_trim_words( get_the_excerpt( $b ), 14 ) ) . '</p></li>';
		}
		return '<ul class="g">' . $h . '</ul>';
	}
	if ( ! current_user_can( 'edit_posts' ) ) { return ''; }
	$muster = array(
		array( 'b-move.jpg', 'Move every day', 'Tai chi, walking, strength', 'Walking shoes by the door' ),
		array( 'b-sleep.jpg', 'Sleep better', 'Common problems, what helps', 'A made bed in morning light' ),
		array( 'b-digest.jpg', 'Keep things moving', 'Practical ways to relieve constipation', 'Breakfast with fruit and water' ),
		array( 'b-talk.jpg', 'Talking about changes', '', 'Two cups on a kitchen table' ),
	);
	foreach ( $muster as $i => $m ) {
		$bild = psp_bild( $m[0], $m[3] );
		$h   .= '<li class="g' . ( $i + 1 ) . '">' . $bild . ( 0 === $i && $bild ? '<p class="ai">Pictures made with AI.</p>' : '' ) . '<h3 class="w">' . esc_html( $m[1] ) . '</h3>' . ( $m[2] ? '<p>' . esc_html( $m[2] ) . '</p>' : '' ) . '</li>';
	}
	return '<ul class="g">' . $h . '</ul>';
}

/** Pfeiler: Höhe entspricht der Anzahl, alle auf einer Skala ab null. $klein = Fassung fürs Handy. */
function psp_pfeiler( $n, $klein ) {
	$stil = array(
		1 => array( '#2B3240', '', '#FFFFFF', 'Strong' ),
		2 => array( '#3B6A78', '', '#FFFFFF', 'Moderate' ),
		3 => array( '#CFE0E6', '#2B3240', '#20242A', 'Limited' ),
		4 => array( '#FFFFFF', '#2B3240', '#20242A', 'Very limited' ),
	);
	$r = function ( $x, $y, $w, $h, $f, $mehr = '' ) {
		return '<rect x="' . round( $x, 1 ) . '" y="' . round( $y, 1 ) . '" width="' . round( $w, 1 ) . '" height="' . round( $h, 1 ) . '" fill="' . $f . '"' . $mehr . '></rect>';
	};
	$t = function ( $x, $y, $s, $txt, $f, $mehr ) {
		return '<text x="' . round( $x, 1 ) . '" y="' . round( $y, 1 ) . '" font-size="' . $s . '" fill="' . $f . '" ' . $mehr . '>' . esc_html( $txt ) . '</text>';
	};
	$zahl = 'font-weight="800" font-family="Aleo, Georgia, serif"';
	$wort = 'font-weight="700" font-family="\'Atkinson Hyperlegible Next\', Arial, sans-serif"';
	$max  = max( 1, max( $n ) );
	$lab  = 'The height of each pier shows the number of publications on one scale from zero. Strong evidence ' . $n[1] . ', moderate evidence ' . $n[2] . ', limited evidence ' . $n[3] . ', very limited evidence ' . $n[4] . '. Total ' . array_sum( $n ) . '.';
	// Maße: Abstand, Breite, Boden, Höhe des Handlaufs, Pfosten, größte Höhe, kleinste Höhe (Platz für die Zahl).
	list( $dx, $x0, $b, $boden, $lauf, $pf, $hmax ) = $klein ? array( 80, 0, 70, 322, 20, 15, 201.6 ) : array( 266, 136, 226, 730, 300, 28, 280 );
	$vorn = '';
	$hint = '';
	foreach ( array( 1, 2, 3, 4 ) as $i => $k ) {
		list( $fl, $ra, $tc, $name ) = $stil[ $k ];
		$x  = $x0 + $dx * $i;
		$h  = $n[ $k ] * $hmax / $max;
		$y  = $boden - $h;
		$m  = $x + $b / 2;
		$tx = $h < ( $klein ? 52 : 80 ) ? array( '#20242A', -( $klein ? 64 : 94 ) ) : array( $tc, 0 );
		$hint .= $r( $m - $pf / 2, $lauf, $pf, $y - $lauf, '#7A4A2E' ) . $r( $m - $pf / 2, $lauf, $pf * .27, $y - $lauf, '#96603D' ) . $r( $m - $pf / 2 - 6, $y - 9, $pf + 12, 9, '#5B6A80' );
		if ( $tx[1] ) { // niedriger Pfeiler: Beschriftung als Schild darüber
			$sh    = $klein ? 40 : 62;
			$vorn .= $r( $x + 1.5, $y - 12 - $sh, $b - 3, $sh, '#FFFFFF', ' stroke="#2B3240" stroke-width="3"' );
		}
		$hint .= $r( $x, $y, $b, $h, $fl ) . ( $ra ? $r( $x + 1.5, $y + 1.5, $b - 3, max( 0, $h - 3 ), 'none', ' stroke="' . $ra . '" stroke-width="3"' ) : '' );
		if ( $klein ) {
			$hint .= $r( $m - 12, 7, 24, 26, '#2B3240', ' rx="4"' );
			$vorn .= $r( $m - 12, 13, 24, 14, '#006878' ) . $t( $m, $y + 44 + $tx[1], 36, $n[ $k ], $tx[0], $zahl . ' text-anchor="middle"' );
		} else {
			$hint .= $r( $m - 19, $lauf - 17, 38, 34, '#2B3240', ' rx="4"' );
			foreach ( array( -14, 14 ) as $dy ) { foreach ( array( -13, 13 ) as $qx ) { $hint .= '<circle cx="' . ( $m + $qx ) . '" cy="' . ( $lauf + $dy ) . '" r="2.6" fill="#DDECF2"></circle>'; } }
			$bw    = strlen( (string) $n[ $k ] ) > 2 ? 124 : 92;
			$vorn .= $t( $x + 14, $y + 72 + $tx[1], 60, $n[ $k ], $tx[0], $zahl ) . $t( $x + $bw, $y + 45 + $tx[1], 21, $name, $tx[0], $wort ) . $t( $x + $bw, $y + 71 + $tx[1], 21, 'evidence', $tx[0], $wort );
		}
	}
	if ( $klein ) {
		return '<svg class="art m piers-m" viewBox="0 0 316 328" role="img" aria-label="' . esc_attr( $lab ) . '">' . $hint . $r( -24, 322, 360, 6, '#2B3240' ) . $r( -38, 13, 346, 14, '#006878' ) . '<circle cx="308" cy="20" r="7" fill="#006878"></circle>' . $vorn . '</svg>';
	}
	return '<svg class="art d" viewBox="0 0 1280 740" role="img" aria-label="' . esc_attr( $lab ) . '">' . $hint . $vorn . $r( -900, 730, 3100, 10, '#94AFB8' ) . $r( -900, 730, 3100, 3, '#2B3240' ) . '</svg>';
}

/* ------------------------------------------------------------ Ausgabe */

function psp_werte( $name ) {
	$seite = function ( $pfad ) { return esc_url( home_url( $pfad ) ); };
	switch ( $name ) {
		case 'hero':
			return array( 'url_suche' => $seite( '/search/' ), 'url_arbeit' => $seite( '/sources/' ) );
		case 'topics':
			$t = psp_themen();
			if ( '' === $t ) { return null; }
			$k    = get_term_by( 'slug', 'everyday-life', 'category' );
			$n    = $k ? (int) $k->count : 0;
			return array( 'themen' => $t, 'hinweis' => $n ? ( $n > 4 ? '<p><a class="lk" href="' . esc_url( get_term_link( $k ) ) . '">See all ' . $n . ' everyday articles</a></p>' : '' ) : '<p class="sample">Sample topics, only visible to editors. These articles are not written yet.</p>' );
		case 'care':
			$b = get_page_by_path( 'care-partners-pull-up-a-seat', OBJECT, 'post' );
			return array( 'hinweis' => $b && 'publish' === $b->post_status ? '<p><a class="lk" href="' . esc_url( get_permalink( $b ) ) . '">Read the article for care partners</a></p>' : '<p class="sample">These articles are on the way.</p>', 'url_calmpark' => $seite( '/breathing-exercises/' ) );
		case 'videos':
			$z = psp_zaehlen( 'ps_video', 'ps_evidence_label' );
			$n = (int) wp_count_posts( 'ps_video' )->publish;
			if ( ! $n ) { return null; }
			return array( 'n_videos' => $n, 'n_experten' => $z['Expert opinion'] ?? 0, 'n_studien' => $z['Published studies'] ?? 0, 'videos' => psp_videos(), 'url_videos' => esc_url( (string) get_post_type_archive_link( 'ps_video' ) ) );
		case 'story':
			// Text und Zeichnung gehören zu genau dieser Story.
			if ( 'publish' !== get_post_status( 8268 ) ) { return null; }
			return array( 'url_story' => esc_url( get_permalink( 8268 ) ), 'datum_story' => esc_html( psp_datum( get_post_field( 'post_date', 8268 ) ) ) );
		case 'evidence':
			$z = psp_zaehlen( 'ps_paper', 'ps_evidence' );
			$n = array();
			foreach ( array( 1, 2, 3, 4 ) as $k ) { $n[ $k ] = $z[ (string) $k ] ?? 0; }
			if ( ! array_sum( $n ) ) { return null; }
			return array( 'pfeiler_gross' => psp_pfeiler( $n, false ), 'pfeiler_klein' => psp_pfeiler( $n, true ), 'n_paper' => array_sum( $n ), 'url_paper' => $seite( '/research/publications/' ) );
		case 'trials':
			$ids = psp_us_studien();
			$ab  = array_filter( array_keys( psp_zaehlen( 'ps_study', 'ps_synced' ) ) );
			if ( ! $ids || ! $ab ) { return null; }
			return array( 'n_us' => count( $ids ), 'studien' => psp_studien( $ids ), 'datum_abgleich' => esc_html( psp_datum( max( $ab ) ) ), 'url_us' => esc_url( home_url( '/research/trials/?status=open&country=us' ) ) );
		case 'end':
			return array( 'url_suche' => $seite( '/search/' ) );
	}
	return array();
}

function psp_render( $name ) {
	$datei = __DIR__ . '/porch/teile/' . $name . '.html';
	$werte = psp_werte( $name );
	if ( null === $werte || ! is_readable( $datei ) ) { return ''; }
	$ers = array();
	foreach ( $werte as $k => $v ) { $ers[ '{{' . $k . '}}' ] = (string) $v; }
	return '<div ' . get_block_wrapper_attributes( array( 'class' => 'psp alignfull psp-' . $name ) ) . '>' . strtr( (string) file_get_contents( $datei ), $ers ) . '</div>';
}

/* ------------------------------------------------------------ Studienliste: Filter „US-Standort“ (?country=us) */

function psp_us_filter() { return isset( $_GET['country'] ) && 'us' === $_GET['country']; }

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || 'ps_study' !== $q->get( 'post_type' ) || ! psp_us_filter() || $q->get( 'fields' ) ) { return; }
	$mq   = (array) ( $q->get( 'meta_query' ) ?: array() );
	$mq[] = psp_us();
	$q->set( 'meta_query', $mq );
} );

add_filter( 'render_block_parkinsocial/studien', function ( $html, $block ) {
	if ( ! psp_us_filter() || 'publications' === ( $block['attrs']['typ'] ?? 'trials' ) ) { return $html; }
	// Der Filter bleibt beim Absenden des Formulars erhalten.
	$html = preg_replace( '/(<form class="psf-filter"[^>]*>)/', '$1<input type="hidden" name="country" value="us">', $html, 1 );
	return '<p>Showing trials with at least one site in the United States. <a href="' . esc_url( home_url( '/research/trials/' ) ) . '">Show all trials</a></p>' . $html;
}, 10, 2 );
