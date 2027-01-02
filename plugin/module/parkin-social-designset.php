<?php
/**
 * DesignSet „Hauseingang“ in Blocksy und im Block-Editor.
 * Macht die beiden Hausschriften im Customizer (Typografie) und im Editor wählbar. Beide kommen vom eigenen Server
 * (Ordner porch/fonts, SIL OFL). Die Kennungen ps-aleo und ps-atkinson stehen absichtlich nicht in der Google-Liste
 * von Blocksy, sonst würde das Theme die Schriften bei Google laden.
 * Farben, Größen und Knöpfe stehen als normale Blocksy-Einstellungen in den Theme-Mods.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function psds_schriften() {
	return array(
		'ps-aleo'     => array( 'Aleo (eigener Server)', 'Aleo, Georgia, serif', 'Aleo', 'aleo-latin.woff2', '700 800', array( 'n7', 'n8' ) ),
		'ps-atkinson' => array( 'Atkinson Hyperlegible Next (eigener Server)', '"Atkinson Hyperlegible Next", Arial, sans-serif', 'Atkinson Hyperlegible Next', 'atkinson-next-latin.woff2', '400 700', array( 'n4', 'n5', 'n6', 'n7' ) ),
	);
}

function psds_url( $datei ) {
	return plugins_url( 'porch/fonts/' . $datei, __FILE__ );
}

// Auswahl im Customizer, mit Vorschau der Schrift.
add_filter( 'blocksy_typography_font_sources', function ( $quellen ) {
	$familien = array();
	$css      = '';
	foreach ( psds_schriften() as $id => $s ) {
		$familien[] = array( 'family' => $id, 'display' => $s[0], 'source' => 'file', 'variations' => array(), 'all_variations' => $s[5] );
		$css       .= '@font-face{font-family:"' . $id . '";font-weight:' . $s[4] . ';font-display:swap;src:url(' . esc_url_raw( psds_url( $s[3] ) ) . ') format("woff2")}';
	}
	return array( 'hauseingang' => array( 'type' => 'file', 'families' => $familien, 'css' => $css ) ) + (array) $quellen;
} );

// Im ausgelieferten CSS stehen die echten Namen mit Ersatzschrift.
add_filter( 'blocksy:css:typography:output:family', function ( $familie, $wert = array() ) {
	foreach ( psds_schriften() as $id => $s ) {
		if ( is_string( $familie ) && false !== strpos( $familie, $id ) ) {
			return $s[1];
		}
	}
	return $familie;
}, 10, 2 );

// Auswahl im Block-Editor. WordPress gibt dazu selbst die @font-face-Regeln aus.
add_filter( 'blocksy:typography:theme-json-font-families', function ( $liste ) {
	foreach ( psds_schriften() as $id => $s ) {
		$liste[] = array(
			'fontFamily' => $s[1],
			'name'       => $s[2],
			'slug'       => $id,
			'fontFace'   => array( array( 'fontFamily' => $s[2], 'fontStyle' => 'normal', 'fontWeight' => $s[4], 'fontDisplay' => 'swap', 'src' => array( psds_url( $s[3] ) ) ) ),
		);
	}
	return $liste;
} );

// Übergang: Solange die Grundschrift in Blocksy nicht umgestellt ist (Option ps_designset_grundschrift ungleich „an“),
// behält Code im Text seine bisherige Hinterlegung. So ändert die neue Palette nichts Sichtbares.
add_action( 'wp_head', function () {
	$p = is_singular() ? get_post() : null;
	if ( $p && 'an' !== get_option( 'ps_designset_grundschrift' ) && false !== strpos( $p->post_content, '<code' ) ) {
		echo '<style id="psds-uebergang">code{background:#D6E4FB}</style>' . "\n";
	}
}, 99 );
