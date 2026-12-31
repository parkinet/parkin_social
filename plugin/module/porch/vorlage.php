<?php
/** Seitenvorlage im Stil „Hauseingang“. Wird über template_include geladen (parkin-social-porch-seiten.php). */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
echo pspt_seite(); // bereits maskiert
get_footer();
