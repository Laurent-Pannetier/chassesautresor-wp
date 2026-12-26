<?php
/**
 * The template for displaying the footer.
 *
 * Contains the closing of the #content div and all content after.
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package Astra
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<?php astra_content_bottom(); ?>
	</div> <!-- ast-container -->
	</div><!-- #content -->
<?php
	astra_content_after();

	astra_footer_before();

	if ( function_exists( 'cta_render_site_footer' ) ) {
		cta_render_site_footer();
	}

	astra_footer_after();
?>
	</div><!-- #page -->
<?php
	if ( function_exists( 'cta_shell_close' ) ) {
		cta_shell_close();
	}

	astra_body_bottom();
	wp_footer();
?>
	</body>
</html>
