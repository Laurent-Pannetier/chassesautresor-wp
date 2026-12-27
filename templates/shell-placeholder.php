<?php
/**
 * Shell destination: real content for Outils and Progression, placeholder otherwise.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

get_header();

$slug = isset($GLOBALS['cta_shell_page']) ? (string) $GLOBALS['cta_shell_page'] : '';
$titles = function_exists('cta_shell_page_titles') ? cta_shell_page_titles() : [];
$title = $titles[$slug] ?? '';
$show_outils = $slug === 'outils'
    && function_exists('cta_shell_user_sees_outils')
    && cta_shell_user_sees_outils();
$show_classement = $slug === 'classement'
    && function_exists('cta_shell_user_sees_classement')
    && cta_shell_user_sees_classement();
$edition = function_exists('cta_shell_edition_target') ? cta_shell_edition_target() : null;
if ($show_outils && is_array($edition) && function_exists('cta_shell_render_edition')) :
    ?>
    <main class="app-page app-outils app-outils--edition" id="app-outils">
        <?php cta_shell_render_edition($edition); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($show_outils) :
    ?>
    <main class="app-page app-outils" id="app-outils">
        <?php get_template_part('template-parts/shell/outils'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($slug === 'equipe') :
    if (isset($_GET['rejoindre'])) {
        $title = __('Invitation', 'chassesautresor-com');
    }
    ?>
    <main class="app-page app-equipe" id="app-equipe">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/equipe'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($show_classement) :
    ?>
    <main class="app-page app-classement" id="app-classement">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/classement'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($slug === 'progression') :
    ?>
    <main class="app-page app-progression" id="app-progression">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/progression'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($slug === 'trophees') :
    ?>
    <main class="app-page app-trophies" id="app-trophies">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/trophees'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($slug === 'archives') :
    ?>
    <main class="app-page app-archives" id="app-archives">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/archives'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($slug === 'avis') :
    ?>
    <main class="app-page app-avis" id="app-avis">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/avis'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($slug === 'reglement') :
    ?>
    <main class="app-page app-reglement" id="app-reglement">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/reglement'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
if ($slug === 'notifications') :
    ?>
    <main class="app-page app-notifications" id="app-notifications">
        <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
        <?php get_template_part('template-parts/shell/notifications'); ?>
    </main>
    <?php
    get_footer();
    return;
endif;
?>
<main class="app-page app-placeholder" id="app-placeholder">
    <h1 class="app-placeholder__title"><?php echo esc_html($title); ?></h1>
    <p class="app-placeholder__note">
        <?php esc_html_e('Cette page est un emplacement. Son contenu n’est pas défini.', 'chassesautresor-com'); ?>
    </p>
</main>
<?php
get_footer();
