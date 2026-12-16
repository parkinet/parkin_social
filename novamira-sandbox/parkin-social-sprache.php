<?php
/**
 * ParkinSocial Sprache: Die Seite ist englisch, WordPress läuft aber auf de_DE.
 * Im Frontend gilt deshalb en_US (Suchfeld, Archivtitel, "Keine Ergebnisse", Sprunglink, Monatsnamen).
 * Der Adminbereich bleibt deutsch.
 * Version: 0.1.0
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'locale', function ( $locale ) {
	if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return $locale;
	}
	return 'en_US';
} );
