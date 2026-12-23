<?php
/**
 * Page introuvable du thème enfant.
 *
 * @package chassesautresor
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<div id="primary" <?php astra_primary_class(); ?>>
    <section class="page-introuvable">
        <h1><?php esc_html_e('Cette page n\'existe pas.', 'chassesautresor-com'); ?></h1>
        <p><?php esc_html_e('Le lien est incomplet ou la page a été déplacée.', 'chassesautresor-com'); ?></p>
        <a class="bouton-cta bouton-cta--color" href="<?php echo esc_url(home_url('/')); ?>">
            <?php esc_html_e('Retour à l\'accueil', 'chassesautresor-com'); ?>
        </a>
    </section>
</div><!-- #primary -->

<?php
get_footer();
