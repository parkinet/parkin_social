<?php
/**
 * ParkinSocial – Research & Studies.
 * Klinische Studien (ps_study) und Publikationen (ps_paper), übernommen aus parkiwissen.de,
 * nur englische Originaltexte der Register und von PubMed. Liste mit Filtern und Suche als Block.
 * Suchanfragen werden nicht gespeichert oder protokolliert.
 *
 * Version 2 (11.12.2026, Zweig claude/project-thread-y583m8):
 * - Wöchentlicher Abgleich mit parkiwissen.de (/wp-json/pw/v1/forschung-export), Nachholen bei Ausfall.
 * - Neue Einträge werden veröffentlicht, vorhandene behalten ihren Status (Knuts Handarbeit bleibt).
 * - Was in der Quelle fehlt, wird Entwurf, nie gelöscht; Schutz gegen leere oder halbe Antworten.
 * - Belegstärke der Publikationen (Stufe 1–5) wird übernommen und auf der Karte gezeigt.
 * - Datenstand der Register unter jeder Liste.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'ps_study', array(
		'label'        => 'Clinical trials',
		'public'       => true,
		'show_in_rest' => false,
		'has_archive'  => false,
		'rewrite'      => array( 'slug' => 'research/trials', 'with_front' => false ),
		'supports'     => array( 'title' ),
		'menu_icon'    => 'dashicons-clipboard',
	) );
	register_post_type( 'ps_paper', array(
		'label'        => 'Publications',
		'public'       => true,
		'show_in_rest' => false,
		'has_archive'  => false,
		'rewrite'      => array( 'slug' => 'research/publications', 'with_front' => false ),
		'supports'     => array( 'title' ),
		'menu_icon'    => 'dashicons-book-alt',
	) );
	register_block_type( 'parkinsocial/studien', array(
		'api_version'     => 3,
		'attributes'      => array( 'typ' => array( 'type' => 'string', 'default' => 'trials' ) ),
		'render_callback' => 'psf_block',
	) );
} );

/* ------------------------------------------------------------ Wörterbücher */

function psf_art( $a ) {
	$m = array(
		'Medikament' => 'Drug', 'Geraet' => 'Device', 'Eingriff' => 'Procedure', 'Nahrungsergaenzung' => 'Dietary supplement',
		'Bewegung, Training, Verhalten' => 'Exercise and behavior', 'Diagnostik' => 'Diagnostic',
		'Gentherapie oder Gendiagnostik' => 'Gene therapy or genetic testing', 'Kombination' => 'Combination',
	);
	return $m[ $a ] ?? '';
}

function psf_ptyp( $t ) {
	$m = array(
		'Randomisierte kontrollierte Studie' => 'Randomized controlled trial', 'Originalarbeit' => 'Original research',
		'Vergleichsstudie' => 'Comparative study', 'Übersichtsarbeit' => 'Review', 'Metaanalyse' => 'Meta-analysis',
		'Klinische Studie' => 'Clinical trial', 'Systematische Übersicht' => 'Systematic review',
		'Beobachtungsstudie' => 'Observational study', 'Fallbericht' => 'Case report', 'Klinische Studie, Phase 1' => 'Clinical trial, phase 1',
	);
	return $m[ $t ] ?? $t;
}

/** Belegstärke wie auf parkiwissen.de: Stufe 1 ist die stärkste. */
function psf_beleg( $stufe ) {
	$m = array(
		1 => array( 'Strong evidence', 'Large randomized trials or systematic reviews.' ),
		2 => array( 'Moderate evidence', 'Controlled studies of medium size.' ),
		3 => array( 'Limited evidence', 'Observational data or smaller studies.' ),
		4 => array( 'Very limited evidence', 'Single cases, early-stage or registry data.' ),
		5 => array( 'No verifiable source', 'Reports without a primary source we could check.' ),
	);
	return $m[ (int) $stufe ] ?? null;
}

function psf_status( $id ) {
	$c = (string) get_post_meta( $id, 'ps_status', true );
	$m = array(
		'RECRUITING' => 'Recruiting', 'NOT_YET_RECRUITING' => 'Not yet recruiting', 'ACTIVE_NOT_RECRUITING' => 'Active, not recruiting',
		'ENROLLING_BY_INVITATION' => 'Enrolling by invitation', 'COMPLETED' => 'Completed', 'SUSPENDED' => 'Suspended',
		'WITHDRAWN' => 'Withdrawn', 'TERMINATED' => 'Terminated', 'UNKNOWN' => 'Status unknown',
	);
	if ( isset( $m[ $c ] ) ) {
		return $m[ $c ];
	}
	return get_post_meta( $id, 'ps_recruiting', true ) ? 'Recruiting' : 'Not recruiting';
}

/* ------------------------------------------------------------ Übernahme */

/** Standardquelle; mit update_option( 'psf_quelle', … ) änderbar (z. B. später api.parkiwissen.de). */
function psf_quelle() {
	return (string) get_option( 'psf_quelle', 'https://parkiwissen.de/wp-json/pw/v1/forschung-export' );
}

function psf_import( $url ) {
	$r = wp_remote_get( $url, array( 'timeout' => 30, 'headers' => array( 'Accept' => 'application/json' ) ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) {
		return 'Abruf fehlgeschlagen';
	}
	$d = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $d ) || ! isset( $d['studien'], $d['publikationen'] ) ) {
		return 'Kein JSON';
	}
	$n     = array( 'studien' => 0, 'publikationen' => 0, 'neu' => 0, 'entwurf' => 0 );
	$heute = current_time( 'Y-m-d' );
	$da    = array( 'ps_study' => array(), 'ps_paper' => array() );

	foreach ( (array) $d['studien'] as $s ) {
		$reg = sanitize_text_field( $s['pw_reg_id'] ?? '' );
		if ( '' === $reg ) {
			continue;
		}
		$titel = trim( (string) ( $s['pw_kurztitel'] ?? '' ) ) !== '' ? $s['pw_kurztitel'] : ( $s['titel'] ?? $reg );
		$id    = psf_speichern( 'ps_study', 'ps_reg_id', $reg, wp_strip_all_tags( $titel ), sanitize_title( $reg ), $n );
		if ( ! $id ) {
			continue;
		}
		$status = (string) ( $s['pw_status'] ?? '' );
		$meta   = array(
			'ps_reg_id' => $reg, 'ps_register' => $s['pw_register'] ?? '', 'ps_url' => esc_url_raw( $s['pw_url'] ?? '' ), 'ps_acronym' => $s['pw_akronym'] ?? '',
			'ps_sponsor' => $s['pw_sponsor'] ?? '', 'ps_type' => psf_art( $s['pw_art'] ?? '' ), 'ps_phase' => $s['pw_phase'] ?? '',
			// EU CTIS liefert Zahlencodes; die bleiben leer, dann gilt ps_recruiting.
			'ps_status' => ctype_digit( $status ) ? '' : $status, 'ps_recruiting' => (int) ( $s['pw_nimmt_auf'] ?? 0 ),
			'ps_enrollment' => $s['pw_fallzahl'] ?? '', 'ps_countries' => $s['pw_laender'] ?? '', 'ps_start' => $s['pw_start'] ?? '',
			'ps_end' => $s['pw_ende'] ?? '', 'ps_results' => (int) ( $s['pw_ergebnisse'] ?? 0 ), 'ps_pmids' => $s['pw_pmids'] ?? '',
			'ps_topics' => implode( ',', (array) ( $s['themen'] ?? array() ) ), 'ps_checked' => $s['pw_gesehen'] ?? '', 'ps_synced' => $heute,
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, is_string( $v ) ? sanitize_text_field( $v ) : $v );
		}
		$da['ps_study'][] = $id;
		$n['studien']++;
	}

	foreach ( (array) $d['publikationen'] as $p ) {
		$pmid    = sanitize_text_field( $p['pw_pmid'] ?? '' );
		$zitat   = (string) ( $p['titel'] ?? '' );
		$schluss = '' !== $pmid ? $pmid : $zitat;
		if ( '' === $schluss ) {
			continue;
		}
		$titel = trim( (string) ( $p['pw_titel'] ?? '' ) ) !== '' ? $p['pw_titel'] : $zitat;
		$id    = psf_speichern( 'ps_paper', 'ps_pmid', $schluss, wp_strip_all_tags( rtrim( $titel, '.' ) ), sanitize_title( $zitat ), $n );
		if ( ! $id ) {
			continue;
		}
		$meta = array(
			'ps_pmid' => $schluss, 'ps_doi' => $p['pw_doi'] ?? '', 'ps_journal' => $p['pw_zeitschrift'] ?? '', 'ps_year' => $p['pw_jahr'] ?? '',
			'ps_kind' => psf_ptyp( $p['pw_studientyp'] ?? '' ), 'ps_author' => $p['pw_erstautor'] ?? '', 'ps_mesh' => $p['pw_mesh'] ?? '',
			'ps_cite' => $zitat, 'ps_topics' => implode( ',', (array) ( $p['themen'] ?? array() ) ),
			'ps_evidence' => (string) (int) ( $p['pw_belegstaerke'] ?? 0 ), 'ps_checked' => $p['pw_gesehen'] ?? '', 'ps_synced' => $heute,
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, sanitize_text_field( (string) $v ) );
		}
		$da['ps_paper'][] = $id;
		$n['publikationen']++;
	}

	// Was die Quelle nicht mehr liefert, wird Entwurf. Nie löschen.
	// Schutz: nur wenn die Quelle mindestens 80 % des Bestands geliefert hat.
	foreach ( $da as $typ => $gesehen ) {
		$alle = get_posts( array( 'post_type' => $typ, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
		if ( ! $gesehen || count( $gesehen ) < 0.8 * count( $alle ) ) {
			continue;
		}
		foreach ( array_diff( $alle, $gesehen ) as $weg ) {
			wp_update_post( array( 'ID' => $weg, 'post_status' => 'draft' ) );
			update_post_meta( $weg, 'ps_removed', $heute );
			$n['entwurf']++;
		}
	}

	if ( ! empty( $d['datenstand'] ) && is_array( $d['datenstand'] ) ) {
		update_option( 'psf_datenstand', array_map( 'sanitize_text_field', $d['datenstand'] ), false );
	}
	return $n;
}

/** Sucht den Eintrag über das Schlüsselfeld, legt ihn sonst veröffentlicht an. Vorhandene behalten ihren Status. */
function psf_speichern( $typ, $key, $wert, $titel, $slug, &$n ) {
	$id = psf_finde( $typ, $key, $wert );
	if ( $id ) {
		$post = get_post( $id );
		if ( $post && $post->post_title !== $titel ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => $titel ) );
		}
		// Früher vom Abgleich zurückgezogen und jetzt wieder in der Quelle: wieder veröffentlichen.
		if ( $post && 'draft' === $post->post_status && get_post_meta( $id, 'ps_removed', true ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			delete_post_meta( $id, 'ps_removed' );
		}
		return $id;
	}
	$id = wp_insert_post( array( 'post_type' => $typ, 'post_status' => 'publish', 'post_title' => $titel, 'post_name' => $slug ), true );
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, $key, $wert );
	$n['neu']++;
	return (int) $id;
}

function psf_finde( $typ, $key, $wert ) {
	$q = get_posts( array( 'post_type' => $typ, 'post_status' => 'any', 'meta_key' => $key, 'meta_value' => $wert, 'fields' => 'ids', 'numberposts' => 1 ) );
	return $q ? (int) $q[0] : 0;
}

/* ------------------------------------------------------------ Wöchentlicher Abgleich */

function psf_abgleich() {
	if ( get_transient( 'psf_abgleich_sperre' ) ) {
		return array( 'gesperrt' => true );
	}
	set_transient( 'psf_abgleich_sperre', 1, 15 * MINUTE_IN_SECONDS );
	$log = array( 'start' => gmdate( 'c' ), 'quelle' => psf_quelle() );
	$erg = psf_import( psf_quelle() );
	$log['ergebnis'] = $erg;
	$log['ok']       = is_array( $erg ) && $erg['studien'] > 0;
	if ( $log['ok'] ) {
		update_option( 'psf_abgleich_letzter', current_time( 'Y-m-d' ), false );
		psr_berechnen();
	}
	$log['ende'] = gmdate( 'c' );
	update_option( 'psf_abgleich_log', $log, false );
	delete_transient( 'psf_abgleich_sperre' );
	return $log;
}

add_action( 'psf_woechentlich', 'psf_abgleich' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'psf_woechentlich' ) ) {
		// Montags vor der Research Review (06:10), damit die Übersicht frische Daten hat.
		wp_schedule_event( strtotime( 'next monday 05:40' ), 'weekly', 'psf_woechentlich' );
	}
} );

// Nachholen: letzter erfolgreicher Abgleich älter als 9 Tage, dann beim nächsten Aufruf im Hintergrund.
add_action( 'shutdown', function () {
	if ( wp_doing_cron() || is_admin() || wp_doing_ajax() ) {
		return;
	}
	$l = (string) get_option( 'psf_abgleich_letzter', '' );
	if ( $l && strtotime( $l ) > time() - 9 * DAY_IN_SECONDS ) {
		return;
	}
	if ( get_transient( 'psf_abgleich_versuch' ) ) {
		return;
	}
	set_transient( 'psf_abgleich_versuch', 1, 6 * HOUR_IN_SECONDS );
	wp_schedule_single_event( time() + 30, 'psf_woechentlich' );
} );

/* ------------------------------------------------------------ Einzelseiten */

add_filter( 'wp_robots', function ( $r ) {
	if ( is_singular( array( 'ps_study', 'ps_paper' ) ) ) {
		$r['noindex'] = true;
	}
	return $r;
} );

add_filter( 'the_content', function ( $c ) {
	if ( ! is_singular( array( 'ps_study', 'ps_paper' ) ) || ! in_the_loop() ) {
		return $c;
	}
	$id = get_the_ID();
	return psf_karte( $id, true ) . '<p><a href="' . esc_url( home_url( 'ps_study' === get_post_type( $id ) ? '/research/trials/' : '/research/publications/' ) ) . '">&larr; Back to the list</a></p>';
} );

function psf_m( $id, $k ) {
	return (string) get_post_meta( $id, $k, true );
}

function psf_karte( $id, $lang = false ) {
	$h = '<article class="psf-karte">';
	if ( 'ps_study' === get_post_type( $id ) ) {
		$st   = psf_status( $id );
		$rec  = 0 === strpos( $st, 'Recruiting' ) || 'Enrolling by invitation' === $st;
		$teil = array_filter( array( psf_m( $id, 'ps_phase' ), psf_m( $id, 'ps_type' ), psf_m( $id, 'ps_enrollment' ) ? psf_m( $id, 'ps_enrollment' ) . ' participants' : '' ) );
		$h   .= '<p class="psf-kopf"><span class="psf-status' . ( $rec ? ' psf-offen' : '' ) . '">' . esc_html( $st ) . '</span> ' . esc_html( implode( ' · ', $teil ) ) . '</p>';
		$h   .= '<h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>';
		$h   .= '<p class="psf-meta">' . esc_html( trim( psf_m( $id, 'ps_sponsor' ) . ( psf_m( $id, 'ps_acronym' ) ? ' · ' . psf_m( $id, 'ps_acronym' ) : '' ), ' ·' ) ) . '</p>';
		if ( $lang && psf_m( $id, 'ps_start' ) ) {
			$h .= '<p class="psf-meta">Start: ' . esc_html( psf_m( $id, 'ps_start' ) ) . ( psf_m( $id, 'ps_end' ) ? ' · End: ' . esc_html( psf_m( $id, 'ps_end' ) ) : '' ) . '</p>';
		}
		if ( $lang && psf_m( $id, 'ps_countries' ) ) {
			$h .= '<p class="psf-meta">Countries: ' . esc_html( psf_m( $id, 'ps_countries' ) ) . '</p>';
		}
		if ( $lang && psf_m( $id, 'ps_checked' ) ) {
			$h .= '<p class="psf-meta">Registry entry last checked: ' . esc_html( psf_m( $id, 'ps_checked' ) ) . '</p>';
		}
		$h .= '<p class="psf-quelle"><a href="' . esc_url( psf_m( $id, 'ps_url' ) ) . '" rel="noopener" target="_blank">' . esc_html( psf_m( $id, 'ps_register' ) . ' ' . psf_m( $id, 'ps_reg_id' ) ) . ' &#8599;</a></p>';
	} else {
		$beleg = psf_beleg( psf_m( $id, 'ps_evidence' ) );
		$h    .= '<p class="psf-kopf">' . ( $beleg ? '<span class="psf-beleg psf-beleg-' . (int) psf_m( $id, 'ps_evidence' ) . '" title="' . esc_attr( $beleg[1] ) . '">' . esc_html( $beleg[0] ) . '</span> ' : '' ) . esc_html( implode( ' · ', array_filter( array( psf_m( $id, 'ps_kind' ), psf_m( $id, 'ps_year' ) ) ) ) ) . '</p>';
		$h    .= '<h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>';
		$h    .= '<p class="psf-meta">' . esc_html( trim( psf_m( $id, 'ps_author' ) . ' et al. · ' . psf_m( $id, 'ps_journal' ) . ' ' . psf_m( $id, 'ps_year' ) ) ) . '</p>';
		if ( $lang && $beleg ) {
			$h .= '<p class="psf-meta">' . esc_html( $beleg[0] . ': ' . $beleg[1] ) . '</p>';
		}
		if ( $lang && psf_m( $id, 'ps_mesh' ) ) {
			$h .= '<p class="psf-meta">Keywords: ' . esc_html( psf_m( $id, 'ps_mesh' ) ) . '</p>';
		}
		$l = array();
		if ( ctype_digit( psf_m( $id, 'ps_pmid' ) ) ) {
			$l[] = '<a href="https://pubmed.ncbi.nlm.nih.gov/' . esc_attr( psf_m( $id, 'ps_pmid' ) ) . '/" rel="noopener" target="_blank">PubMed &#8599;</a>';
		}
		if ( psf_m( $id, 'ps_doi' ) ) {
			$l[] = '<a href="https://doi.org/' . esc_attr( psf_m( $id, 'ps_doi' ) ) . '" rel="noopener" target="_blank">Full text (DOI) &#8599;</a>';
		}
		$h .= '<p class="psf-quelle">' . implode( ' · ', $l ) . '</p>';
	}
	return $h . '</article>';
}

/* ------------------------------------------------------------ Liste mit Filtern */

function psf_themen() {
	return array(
		'behandlung' => 'Treatment', 'diagnose' => 'Diagnosis', 'symptome' => 'Symptoms', 'ursachen-und-risiko' => 'Causes and risk',
		'bewegung-und-sport' => 'Exercise', 'alltag-und-ernaehrung' => 'Daily life and diet', 'atypische-parkinson-syndrome' => 'Atypical parkinsonism',
		'grundlagen' => 'Biology basics',
	);
}

function psf_block( $att ) {
	$studien = 'publications' !== ( $att['typ'] ?? 'trials' );
	$g       = function ( $k ) {
		return isset( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : '';
	};
	$q     = mb_substr( $g( 'q' ), 0, 120 );
	$art   = $g( 'type' );
	$thema = $g( 'topic' );
	$stat  = $g( 'status' );
	$phase = $g( 'phase' );
	$beleg = $g( 'evidence' );
	$seite = max( 1, (int) $g( 'pg' ) );

	$mq = array();
	if ( $art ) {
		$mq[] = array( 'key' => $studien ? 'ps_type' : 'ps_kind', 'value' => $art );
	}
	if ( $thema && isset( psf_themen()[ $thema ] ) ) {
		$mq[] = array( 'key' => 'ps_topics', 'value' => $thema, 'compare' => 'LIKE' );
	}
	if ( $studien && 'open' === $stat ) {
		$mq[] = array( 'relation' => 'OR', array( 'key' => 'ps_status', 'value' => array( 'RECRUITING', 'NOT_YET_RECRUITING', 'ENROLLING_BY_INVITATION' ), 'compare' => 'IN' ), array( 'key' => 'ps_recruiting', 'value' => '1' ) );
	}
	if ( $studien && $phase ) {
		$mq[] = array( 'key' => 'ps_phase', 'value' => $phase, 'compare' => 'LIKE' );
	}
	if ( ! $studien && in_array( $beleg, array( '1', '2', '3', '4' ), true ) ) {
		$mq[] = array( 'key' => 'ps_evidence', 'value' => (int) $beleg, 'compare' => '<=', 'type' => 'NUMERIC' );
		$mq[] = array( 'key' => 'ps_evidence', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' );
	}
	$args = array(
		'post_type' => $studien ? 'ps_study' : 'ps_paper', 'post_status' => 'publish', 'posts_per_page' => 20, 'paged' => $seite,
		'meta_query' => $mq, 'orderby' => $studien ? 'title' : 'meta_value_num', 'order' => $studien ? 'ASC' : 'DESC',
	);
	if ( ! $studien ) {
		$args['meta_key'] = 'ps_year';
	}
	if ( mb_strlen( $q ) >= 2 ) {
		// Wörter in Titel und Feldern; die Eingabe wird nicht gespeichert.
		global $wpdb;
		$like = '%' . $wpdb->esc_like( $q ) . '%';
		$ids  = $wpdb->get_col( $wpdb->prepare(
			"SELECT DISTINCT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ('ps_sponsor','ps_acronym','ps_reg_id','ps_mesh','ps_journal','ps_author','ps_cite')
			 WHERE p.post_type = %s AND p.post_status = 'publish' AND ( p.post_title LIKE %s OR m.meta_value LIKE %s )",
			$args['post_type'], $like, $like
		) );
		$args['post__in'] = $ids ? array_map( 'intval', $ids ) : array( 0 );
	}
	$w = new WP_Query( $args );

	$sel = function ( $name, $opts, $wert, $label ) {
		$h = '<label><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '"><option value="">All</option>';
		foreach ( $opts as $k => $v ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $wert, (string) $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		return $h . '</select></label>';
	};
	$arten = $studien
		? array_combine( $x = array( 'Drug', 'Device', 'Dietary supplement', 'Exercise and behavior', 'Procedure', 'Diagnostic', 'Gene therapy or genetic testing', 'Combination' ), $x )
		: array_combine( $x = array( 'Randomized controlled trial', 'Meta-analysis', 'Systematic review', 'Review', 'Original research', 'Clinical trial', 'Observational study', 'Case report' ), $x );

	$h  = '<div class="psf">';
	$h .= '<form class="psf-filter" method="get" role="search" aria-label="' . ( $studien ? 'Search clinical trials' : 'Search publications' ) . '">';
	$h .= '<label class="psf-q"><span>' . ( $studien ? 'Search trials' : 'Search publications' ) . '</span><input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="' . ( $studien ? 'Drug, sponsor or NCT number' : 'Title, author, journal or keyword' ) . '"></label>';
	if ( $studien ) {
		$h .= $sel( 'status', array( 'open' => 'Recruiting or opening soon' ), $stat, 'Status' );
		$h .= $sel( 'phase', array( 'Phase 1' => 'Phase 1', 'Phase 2' => 'Phase 2', 'Phase 3' => 'Phase 3' ), $phase, 'Phase' );
	} else {
		$h .= $sel( 'evidence', array( '1' => 'Strong only', '2' => 'Moderate or stronger', '3' => 'Limited or stronger' ), $beleg, 'Evidence' );
	}
	$h .= $sel( 'type', $arten, $art, $studien ? 'What is tested' : 'Study type' );
	$h .= $sel( 'topic', psf_themen(), $thema, 'Topic' );
	$h .= '<button type="submit">Show</button></form>';
	$h .= '<p class="psf-zahl" aria-live="polite">' . (int) $w->found_posts . ( $studien ? ' trials' : ' publications' ) . '</p>';
	foreach ( $w->posts as $p ) {
		$h .= psf_karte( $p->ID );
	}
	if ( $w->max_num_pages > 1 ) {
		$h .= '<nav class="psf-seiten" aria-label="Pages">';
		for ( $i = 1; $i <= $w->max_num_pages; $i++ ) {
			$h .= $i === $seite ? '<span aria-current="page">' . $i . '</span>' : '<a href="' . esc_url( add_query_arg( 'pg', $i ) ) . '">' . $i . '</a>';
		}
		$h .= '</nav>';
	}
	$h .= '<p class="psf-hinweis">' . ( $studien
		? 'Titles and details come unchanged from ClinicalTrials.gov and the EU Clinical Trials Information System (CTIS). Always check the registry and talk to your doctor before joining a trial.'
		: 'Titles come unchanged from PubMed. The evidence level describes the type of study, not whether a treatment works for you. A listing is not a recommendation; ask your doctor what a study means for you.' ) . '</p>';
	$h .= psf_stand_zeile( $studien );
	return $h . '</div>';
}

/** Eine Zeile zum Datenstand: wann zuletzt abgeglichen, wann die Register zuletzt geprüft wurden. */
function psf_stand_zeile( $studien ) {
	$teile = array();
	$sync  = (string) get_option( 'psf_abgleich_letzter', '' );
	$ds    = (array) get_option( 'psf_datenstand', array() );
	if ( $studien && ! empty( $ds['ctgov'] ) ) {
		$teile[] = 'ClinicalTrials.gov status checked ' . wp_date( 'F j, Y', strtotime( $ds['ctgov'] ) );
	}
	if ( $studien && ! empty( $ds['ctis'] ) ) {
		$teile[] = 'EU CTIS checked ' . wp_date( 'F j, Y', strtotime( $ds['ctis'] ) );
	}
	if ( $sync ) {
		$teile[] = 'list updated ' . wp_date( 'F j, Y', strtotime( $sync ) );
	}
	return $teile ? '<p class="psf-hinweis">Data as of: ' . esc_html( implode( ' · ', $teile ) ) . '.</p>' : '';
}

add_action( 'wp_head', function () {
	if ( ! has_block( 'parkinsocial/studien' ) && ! is_singular( array( 'ps_study', 'ps_paper' ) ) ) {
		return;
	}
	echo '<style>.psf-filter{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin:0 0 16px}.psf-filter label{display:flex;flex-direction:column;font-size:.85rem;gap:4px}.psf-filter .psf-q{flex:1 1 260px}.psf-filter input,.psf-filter select{min-height:48px;padding:0 12px;border:1px solid #c9ced8;border-radius:10px;font:inherit}.psf-filter button{min-height:48px;padding:0 20px;border:0;border-radius:10px;background:#D9505A;color:white;font-weight:600;cursor:pointer}.psf-filter :focus-visible{outline:3px solid #2B3240;outline-offset:2px}.psf-karte{border-top:1px solid #e3e6ec;padding:14px 0}.psf-karte h3{margin:4px 0;font-size:1.05rem;line-height:1.35}.psf-karte h3 a{color:#2B3240;text-decoration:none}.psf-karte h3 a:hover{text-decoration:underline}.psf-kopf,.psf-meta,.psf-quelle{margin:2px 0;font-size:.88rem;color:#4a5263}.psf-status,.psf-beleg{display:inline-block;padding:1px 8px;border-radius:999px;background:#eef0f4;font-weight:600}.psf-offen{background:#d9f3ee;color:#0d5c4f}.psf-beleg-1,.psf-beleg-2{background:#e8e0f6;color:#4b2390}.psf-seiten{display:flex;flex-wrap:wrap;gap:6px;margin:16px 0}.psf-seiten a,.psf-seiten span{min-width:48px;min-height:48px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border:1px solid #c9ced8;text-decoration:none}.psf-seiten span{background:#2B3240;color:white}.psf-hinweis{font-size:.85rem;color:#4a5263;margin-top:16px}</style>';
} );

/* ------------------------------------------------------------ Research Review (wöchentlich, aus den Registerdaten) */

function psr_gebiete() {
	return array(
		'synuclein' => array( 'Alpha-synuclein and disease-modifying antibodies', '/synuclein|prasinezumab|buntanetap|ACI-7104|minzasolmin|TB006|NEU-411/i' ),
		'genetik'   => array( 'Genetic forms (LRRK2, GBA)', '/LRRK2|GBA|BIA 28|glucocerebrosid|ambroxol|BIIB122/i' ),
		'zellgen'   => array( 'Gene and cell therapy', '/AAV|gene therap|GDNF|AB-1005|stem cell|RNDP|bemdaneprocel|cell therap|exosome|transplant/i' ),
		'dopamin'   => array( 'Levodopa and dopamine treatments', '/levodopa|ND0612|infusion|subcutaneous|carbidopa|dopamin|tavapadon|apomorphin|agonist|IPX203|opicapone|safinamide/i' ),
		'motorik'   => array( 'Motor fluctuations, tremor and dyskinesia', '/fluctuation|tremor|dyskinesia|OFF episode|wearing.off|freezing/i' ),
		'stimulation' => array( 'Brain stimulation, ultrasound and devices', '/stimulation|DBS|ultrasound|neuromodulation|implant(?!.*cell)|wearable|digital|app\b/i' ),
		'bildgebung' => array( 'Imaging, biomarkers and diagnosis', '/PET|MRI|biomarker|imaging|tau|18F|scan|diagnos|skin biops|seed amplification|prodromal/i' ),
		'stoffwechsel' => array( 'Metabolism and repurposed drugs', '/GLP|exenatide|lixisenatide|semaglutide|NLY01|diabet|insulin|mitochond|energy|SUL-238|ENERGI|hydroxychloroquine|metformin|statin/i' ),
		'nichtmotorisch' => array( 'Non-motor symptoms (thinking, mood, sleep, gut)', '/cognit|dementia|hallucin|psychos|sleep|constipat|swallow|drool|orthostatic|depress|anxiety|pain|apathy|bladder/i' ),
		'bewegung'  => array( 'Exercise and rehabilitation', '/exercise|training|rehabilit|physio|gait|balance|dance|walking|speech therap/i' ),
	);
}

function psr_datum( $s ) {
	if ( preg_match( '/(\d{4})-(\d{2})(?:-(\d{2}))?/', (string) $s, $m ) ) {
		return strtotime( $m[1] . '-' . $m[2] . '-' . ( $m[3] ?? '28' ) );
	}
	if ( preg_match( '/(\d{2})\/(\d{2})\/(\d{4})/', (string) $s, $m ) ) {
		return strtotime( $m[3] . '-' . $m[2] . '-' . $m[1] );
	}
	return 0;
}

function psr_berechnen() {
	$ids    = get_posts( array( 'post_type' => 'ps_study', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
	$jetzt  = time();
	$geb    = psr_gebiete();
	$z      = array();
	foreach ( $geb as $k => $g ) {
		$z[ $k ] = array( 'n' => 0, 'offen' => 0, 'neu' => 0, 'p3' => 0 );
	}
	$offen = 0;
	$p3    = 0;
	$bald  = array();
	$drei  = array( 'n' => 0, 'p3' => 0, 'gebiete' => array() );
	foreach ( $ids as $id ) {
		$text  = html_entity_decode( get_the_title( $id ) ) . ' ' . psf_m( $id, 'ps_acronym' ) . ' ' . psf_m( $id, 'ps_sponsor' );
		$st    = psf_status( $id );
		$auf   = in_array( $st, array( 'Recruiting', 'Not yet recruiting', 'Enrolling by invitation' ), true );
		$ph3   = false !== strpos( psf_m( $id, 'ps_phase' ), '3' );
		$start = psr_datum( psf_m( $id, 'ps_start' ) );
		$ende  = psr_datum( psf_m( $id, 'ps_end' ) );
		$offen += $auf ? 1 : 0;
		$p3    += $ph3 ? 1 : 0;
		$treffer = array();
		foreach ( $geb as $k => $g ) {
			if ( preg_match( $g[1], $text ) || ( 'stimulation' === $k && 'Device' === psf_m( $id, 'ps_type' ) ) || ( 'bewegung' === $k && 'Exercise and behavior' === psf_m( $id, 'ps_type' ) ) ) {
				$treffer[] = $k;
				$z[ $k ]['n']++;
				$z[ $k ]['offen'] += $auf ? 1 : 0;
				$z[ $k ]['p3']    += $ph3 ? 1 : 0;
				$z[ $k ]['neu']   += ( $start && $start > $jetzt - YEAR_IN_SECONDS ) ? 1 : 0;
			}
		}
		if ( $ende && $ende >= $jetzt && ! in_array( $st, array( 'Completed', 'Withdrawn', 'Terminated', 'Suspended' ), true ) ) {
			if ( $ende <= $jetzt + 183 * DAY_IN_SECONDS ) {
				$bald[] = array( 'id' => $id, 'ende' => $ende, 'p3' => $ph3, 'phase' => psf_m( $id, 'ps_phase' ) );
			} elseif ( $ende <= $jetzt + 3 * YEAR_IN_SECONDS ) {
				$drei['n']++;
				$drei['p3'] += $ph3 ? 1 : 0;
				foreach ( $treffer as $k ) {
					$drei['gebiete'][ $k ] = ( $drei['gebiete'][ $k ] ?? 0 ) + 1;
				}
			}
		}
	}
	uasort( $z, function ( $a, $b ) {
		return $b['n'] <=> $a['n'];
	} );
	usort( $bald, function ( $a, $b ) {
		return ( $b['p3'] <=> $a['p3'] ) ?: ( $a['ende'] <=> $b['ende'] );
	} );
	arsort( $drei['gebiete'] );
	$r = array( 'am' => $jetzt, 'gesamt' => count( $ids ), 'offen' => $offen, 'p3' => $p3, 'gebiete' => $z, 'bald' => array_slice( $bald, 0, 6 ), 'bald_n' => count( $bald ), 'drei' => $drei );
	update_option( 'ps_research_review', $r, false );
	return $r;
}

add_action( 'psr_woechentlich', 'psr_berechnen' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'psr_woechentlich' ) ) {
		wp_schedule_event( strtotime( 'next monday 06:10' ), 'weekly', 'psr_woechentlich' );
	}
	register_block_type( 'parkinsocial/research-review', array( 'api_version' => 3, 'attributes' => array( 'kurz' => array( 'type' => 'boolean', 'default' => false ) ), 'render_callback' => 'psr_block' ) );
} );

function psr_block( $att = array() ) {
	$kurz = ! empty( $att['kurz'] );
	$r = get_option( 'ps_research_review' );
	if ( ! is_array( $r ) || empty( $r['gebiete'] ) ) {
		$r = psr_berechnen();
	}
	$geb  = psr_gebiete();
	$top  = array_slice( $r['gebiete'], 0, 3, true );
	$neu = $r['gebiete'];
	uasort( $neu, function ( $a, $b ) {
		return $b['neu'] <=> $a['neu'];
	} );
	$neu_k = array_key_first( $neu );
	$max   = max( 1, reset( $r['gebiete'] )['n'] );

	$h  = '<section class="psr" aria-labelledby="psr-t"><p class="psr-kick">Research Review · updated ' . esc_html( wp_date( 'F j, Y', $r['am'] ) ) . '</p>';
	$h .= '<h2 id="psr-t">What Parkinson’s research is working on right now</h2>';
	$h .= '<p class="psr-lede">Of ' . (int) $r['gesamt'] . ' clinical trials we follow, ' . (int) $r['offen'] . ' are recruiting or about to start and ' . (int) $r['p3'] . ' are in phase 3, the last step before approval. The most active fields are ' . esc_html( $geb[ array_keys( $top )[0] ][0] ) . ', ' . esc_html( $geb[ array_keys( $top )[1] ][0] ) . ' and ' . esc_html( $geb[ array_keys( $top )[2] ][0] ) . '.' . ( $neu_k && $neu[ $neu_k ]['neu'] > 1 ? ' The most new trials in the past year started in ' . esc_html( $geb[ $neu_k ][0] ) . '.' : '' ) . '</p>';
	$h .= '<div class="psr-zahlen"><p><b>' . (int) $r['gesamt'] . '</b> trials followed</p><p><b>' . (int) $r['offen'] . '</b> recruiting or opening soon</p><p><b>' . (int) $r['p3'] . '</b> in phase 3</p></div>';
	$h .= '<h3>Research fields</h3><ul class="psr-balken">';
	$zeilen = 0;
	foreach ( $r['gebiete'] as $k => $v ) {
		if ( ! $v['n'] || ( $kurz && ++$zeilen > 5 ) ) {
			continue;
		}
		$h .= '<li><span class="psr-name">' . esc_html( $geb[ $k ][0] ) . '</span><span class="psr-bar" style="--w:' . round( 100 * $v['n'] / $max ) . '%"></span><span class="psr-n">' . (int) $v['n'] . ( $v['offen'] ? ' · ' . (int) $v['offen'] . ' recruiting' : '' ) . '</span></li>';
	}
	$h .= '</ul><p class="psr-klein">A trial can belong to more than one field.</p>';
	if ( $kurz ) {
		return $h . '<p><a class="psr-mehr" href="' . esc_url( home_url( '/research/' ) ) . '">See the full Research Review: what comes in the next 6 months and 3 years &rarr;</a></p></section>' . psr_css();
	}
	$h .= '<div class="psr-zukunft"><div><h3>Next 6 months</h3><p>' . (int) $r['bald_n'] . ' trials are due to finish, according to the registries. Results usually follow months later.</p><ul>';
	foreach ( $r['bald'] as $b ) {
		$h .= '<li><a href="' . esc_url( get_permalink( $b['id'] ) ) . '">' . esc_html( get_the_title( $b['id'] ) ) . '</a> <span class="psr-klein">' . esc_html( trim( $b['phase'] . ' · due ' . wp_date( 'M Y', $b['ende'] ), ' ·' ) ) . '</span></li>';
	}
	$h .= '</ul></div><div><h3>Next 3 years</h3><p>' . (int) $r['drei']['n'] . ' more trials are planned to finish, ' . (int) $r['drei']['p3'] . ' of them in phase 3.';
	if ( $r['drei']['gebiete'] ) {
		$f = array_slice( array_keys( $r['drei']['gebiete'] ), 0, 3 );
		$h .= ' Most of them test ' . esc_html( implode( ', ', array_map( function ( $k ) use ( $geb ) {
			return lcfirst( $geb[ $k ][0] );
		}, $f ) ) ) . '.';
	}
	$h .= '</p><p class="psr-klein">Planned dates often move. A finished trial does not mean a new treatment.</p></div></div>';
	$h .= '<p class="psr-klein">Compiled automatically every week from ClinicalTrials.gov and EU CTIS. Not medical advice. <a href="' . esc_url( home_url( '/research/trials/' ) ) . '">Browse all trials</a></p></section>';
	return $h . psr_css();
}

function psr_css() {
	return '<style>.psr-mehr{font-weight:600;color:#D9505A}.psr{margin:0 0 32px}.psr-kick{color:#D9505A;font-weight:700;font-size:.85rem;margin:0}.psr h2{margin:4px 0 8px}.psr-lede{font-size:1.1rem;max-width:68ch}.psr-zahlen{display:flex;flex-wrap:wrap;gap:12px;margin:16px 0}.psr-zahlen p{margin:0;padding:12px 16px;border-radius:12px;background:#f2f3f7;min-width:150px}.psr-zahlen b{display:block;font-size:1.6rem;color:#2B3240}.psr-balken{list-style:none;margin:0;padding:0}.psr-balken li{display:grid;grid-template-columns:minmax(180px,2fr) 3fr auto;gap:10px;align-items:center;padding:5px 0;font-size:.92rem}.psr-bar{height:10px;border-radius:5px;background:linear-gradient(90deg,#8A63D2 var(--w),#eceef3 var(--w))}.psr-n{color:#4a5263;white-space:nowrap}.psr-klein{font-size:.82rem;color:#4a5263}.psr-zukunft{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;margin-top:20px}.psr-zukunft ul{padding-left:18px}.psr-zukunft li{margin:4px 0}@media(max-width:600px){.psr-balken li{grid-template-columns:1fr auto}.psr-bar{grid-column:1/-1}}</style>';
}
