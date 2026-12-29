<?php
/**
 * The template for displaying all pages.
 *
 * This is the template that displays all pages by default.
 * Please note that this is the WordPress construct of pages
 * and that other 'pages' on your WordPress site may use a
 * different template.
 *
 * @link https://codex.wordpress.org/Template_Hierarchy
 *
 * @package Astra
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

get_header(); ?>

<?php if ( astra_page_layout() == 'left-sidebar' ) { ?>
	<?php get_sidebar(); ?>
<?php } ?>

<div id="primary" <?php astra_primary_class(); ?>>

	<?php astra_primary_content_top(); ?>

	<?php
	if ( is_page() && has_post_thumbnail() ) {
		add_filter('the_content', 'filtrer_content_sans_titre');
	}

	$is_site_contact   = cta_is_site_contact_page();
	$wrap_contact_form = is_page( 'contact' ) && ! $is_site_contact;
	if ( $wrap_contact_form ) {
		echo '<div id="formulaire-contact" class="formulaire-contact-wrapper">';
	}

	while ( have_posts() ) :
		the_post();
		if ( function_exists( 'cat_pass_screen' ) && cat_pass_screen() === 'commande' ) {
			get_template_part( 'template-parts/pass/checkout' );
		} elseif ( $is_site_contact ) {
			get_template_part( 'template-parts/contact/page' );
		} elseif ( cta_current_legal_page() !== '' ) {
			get_template_part( 'template-parts/legal/page' );
		} else {
			the_content();
		}
	endwhile;

	if ( $wrap_contact_form ) {
		echo '</div>';
	}

	remove_filter('the_content', 'filtrer_content_sans_titre');
	?>

	<?php astra_primary_content_bottom(); ?>

</div><!-- #primary -->

<?php if ( astra_page_layout() == 'right-sidebar' ) { ?>
	<?php get_sidebar(); ?>
<?php } ?>

<?php get_footer(); ?>
