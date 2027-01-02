<?php
/** Seitenvorlage für CalmPark. Wird über template_include geladen (parkin-social-calmpark.php). */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
echo pscn_seite(); // fester Inhalt aus calmpark/seite.html
get_footer();
