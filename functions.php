<?php
/**
 * chassesautresor.com Theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package chassesautresor.com
 * @since 1.0.0
 */
defined( 'ABSPATH' ) || exit;

$autoloader = __DIR__ . '/../../../vendor/autoload.php';
if ( file_exists( $autoloader ) ) {
    require_once $autoloader;
}

/**
 * Define Constants
 */
define( 'CHILD_THEME_CHASSESAUTRESOR_COM_VERSION', '1.0.0' );

/**
 * Charge le domaine de traduction du thème enfant.
 */
function cta_load_textdomain() {
    load_child_theme_textdomain( 'chassesautresor-com', get_stylesheet_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'cta_load_textdomain' );

/**
 * Adds custom image sizes.
 *
 * @return void
 */
function cta_register_image_sizes() {
    // Allow taller hunt visuals so CSS can scale up to 800px height
    add_image_size( 'chasse-fiche', 1024, 800, false );
    // Webtoon strip: cap the width, leave the height free, never crop.
    add_image_size( 'enigme-720', 720, 0, false );
    add_image_size( 'enigme-1000', 1000, 0, false );
    add_image_size( 'enigme-1380', 1380, 0, false );
}
add_action( 'after_setup_theme', 'cta_register_image_sizes' );

/**
 * Retrieves the locale from the cookie.
 *
 * @return string
 */
function cta_get_locale_from_cookie() {
    $locale = isset( $_COOKIE['cta_lang'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['cta_lang'] ) ) : '';

    return apply_filters( 'locale', $locale );
}

/**
 * Handles language switching via query parameter and cookie.
 *
 * @return void
 */
function cta_handle_language() {
    $locale = '';

    if ( isset( $_GET['lang'] ) ) {
        $lang   = sanitize_text_field( wp_unslash( $_GET['lang'] ) );
        $locale = 'fr' === $lang ? 'fr_FR' : ( 'en' === $lang ? 'en_US' : '' );

        if ( $locale ) {
            setcookie( 'cta_lang', $locale, time() + MONTH_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
        }
    } else {
        $locale = cta_get_locale_from_cookie();

        if ( ! $locale ) {
            $accept       = sanitize_text_field( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '' );
            $browser_lang = substr( $accept, 0, 2 );
            $locale       = 'fr' === $browser_lang ? 'fr_FR' : ( 'en' === $browser_lang ? 'en_US' : '' );

            if ( $locale ) {
                setcookie( 'cta_lang', $locale, time() + MONTH_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
            }
        }
    }

    if ( $locale ) {
        switch_to_locale( $locale );
    }
}
add_action( 'init', 'cta_handle_language' );

/**
 * Registers the search context used on the homepage hunts listing.
 *
 * @return void
 */
function ca_register_home_hunts_search_context(): void {
    if (function_exists('cat_is_single_hunt_mode') && cat_is_single_hunt_mode()) {
        return;
    }

    ca_register_search_context('home-hunts', [
        'fields' => [
            'sql' => [
                'p.post_title',
                'pm_short_description.meta_value',
                'organisateur.post_title',
            ],
        ],
        'ui' => [
            'label'             => __('Rechercher une chasse', 'chassesautresor-com'),
            'placeholder'       => __('Rechercher une chasse', 'chassesautresor-com'),
            'submit_icon'       => 'search',
            'submit_icon_only'  => true,
            'show_reset_button' => true,
            'no_results_message' => __('Aucune chasse trouvée', 'chassesautresor-com'),
        ],
    ]);
}
add_action('init', 'ca_register_home_hunts_search_context');

/**
 * Redirects non-logged-in users requesting `/mon-compte` to the login page.
 *
 * @return void
 */
function cta_redirect_account_page_for_guests() {
    if ( is_user_logged_in() ) {
        return;
    }

    $request_path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );

    if ( 0 === strpos( $request_path, '/mon-compte' ) ) {
        $current_url = home_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) );
        wp_safe_redirect( wp_login_url( $current_url ) );
        exit;
    }
}
add_action( 'init', 'cta_redirect_account_page_for_guests' );

/**
 * Language selector removed from the shell. Locale handling stays in cta_handle_language().
 *
 * @param string $row    Header builder row.
 * @param string $column Header builder column.
 *
 * @return void
 */
function cta_render_lang_switcher( $row, $column ) {
    unset( $row, $column );
}
add_action( 'astra_render_header_column', 'cta_render_lang_switcher', 999, 2 );

/**
 * Loads custom account state SVG icons for Astra.
 *
 * @return array<string, string>
 */
function cta_get_account_state_icons() {
    static $icons = null;

    if ( null !== $icons ) {
        return $icons;
    }

    $icons     = [];
    $base_path = trailingslashit( get_stylesheet_directory() ) . 'assets/svg/';
    $files     = [
        'cta-account-guest' => 'user-anonyme.svg',
        'cta-account-user'  => 'user-connecte.svg',
    ];

    foreach ( $files as $key => $file ) {
        $path = $base_path . $file;

        if ( ! file_exists( $path ) || ! is_readable( $path ) ) {
            continue;
        }

        $content = file_get_contents( $path );

        if ( false !== $content ) {
            $icons[ $key ] = $content;
        }
    }

    return $icons;
}

/**
 * Registers custom account icons with Astra.
 *
 * @param array<string, string> $icons Default Astra icons.
 *
 * @return array<string, string>
 */
function cta_register_account_state_icons( $icons ) {
    $custom_icons = cta_get_account_state_icons();

    if ( empty( $custom_icons ) ) {
        return $icons;
    }

    return array_merge( $icons, $custom_icons );
}
add_filter( 'astra_svg_icons', 'cta_register_account_state_icons' );

/**
 * Determines the account icon key to use depending on the user state.
 *
 * @param string $default Default Astra icon key.
 *
 * @return string
 */
function cta_account_icon_by_state( $default ) {
    $icons = cta_get_account_state_icons();

    if ( is_user_logged_in() ) {
        return isset( $icons['cta-account-user'] ) ? 'cta-account-user' : $default;
    }

    return isset( $icons['cta-account-guest'] ) ? 'cta-account-guest' : $default;
}
add_filter( 'astra_get_option_header-account-icon-type', 'cta_account_icon_by_state' );

/**
 * Removes Astra's scroll-to-top control on the whole site.
 * It stacks on the edition save bar.
 */
add_filter( 'astra_get_option_scroll-to-top-enable', '__return_false' );

/**
 * Removes the "Continue Shopping" button from Astra's flyout cart when empty.
 *
 * @return void
 */
add_action(
    'wp',
    static function (): void {
        if ( ! class_exists( 'Astra_Woocommerce' ) || ! function_exists( 'WC' ) ) {
            return;
        }

        remove_action(
            'woocommerce_after_mini_cart',
            [ Astra_Woocommerce::get_instance(), 'astra_update_flyout_cart_layout' ]
        );

        add_action(
            'woocommerce_after_mini_cart',
            static function (): void {
                if ( ! function_exists( 'WC' ) ) {
                    return;
                }

                $cart = WC()->cart;

                if ( ! $cart || ! $cart->is_empty() ) {
                    return;
                }

                /**
                 * Preserve Astra's extensibility hooks around the empty mini-cart.
                 */
                do_action( 'astra_empty_cart_before' );

                $message = apply_filters(
                    'astra_mini_cart_empty_msg',
                    __( 'No products in the cart.', 'chassesautresor-com' )
                );
                ?>
                <div class="ast-mini-cart-empty">
                    <div class="ast-mini-cart-message">
                        <p class="woocommerce-mini-cart__empty-message">
                            <?php echo esc_html( $message ); ?>
                        </p>
                    </div>
                    <?php do_action( 'astra_empty_cart_content' ); ?>
                </div>
                <?php
                do_action( 'astra_empty_cart_after' );
            }
        );
    },
    5
);

/**
 * Enqueues Poppins, the theme body font.
 *
 * @return void
 */
function cta_enqueue_poppins(): void
{
    wp_enqueue_style(
        'chassesautresor-poppins',
        'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
        [],
        null
    );
}

/**
 * Preconnects the Google Fonts hosts used by the theme.
 *
 * @param array<int, string|array<string, string>> $urls          Resource hint URLs.
 * @param string                                    $relation_type Hint relation.
 * @return array<int, string|array<string, string>>
 */
function cta_font_resource_hints(array $urls, string $relation_type): array
{
    if ('preconnect' !== $relation_type) {
        return $urls;
    }

    $urls[] = [
        'href' => 'https://fonts.googleapis.com',
    ];
    $urls[] = [
        'href'        => 'https://fonts.gstatic.com',
        'crossorigin' => 'anonymous',
    ];

    return $urls;
}
add_filter('wp_resource_hints', 'cta_font_resource_hints', 10, 2);

/**
 * Chargement des styles du thème parent et enfant avec prise en charge d'Astra.
 */
add_action('wp_enqueue_scripts', function () {
    $theme_uri  = get_stylesheet_directory_uri();
    $theme_path = get_stylesheet_directory();

    // 🎨 Chargement du style du thème parent (Astra)
    wp_enqueue_style('astra-style', get_template_directory_uri() . '/style.css');

    wp_enqueue_style(
        'chassesautresor-style',
        $theme_uri . '/dist/style.css',
        ['astra-style'],
        filemtime($theme_path . '/dist/style.css')
    );

    cta_enqueue_poppins();

    wp_enqueue_style(
        'chassesautresor-cinzel',
        'https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&display=swap',
        [],
        null
    );

    wp_enqueue_style(
        'chassesautresor-skranji',
        'https://fonts.googleapis.com/css2?family=Skranji:wght@700&display=swap',
        [],
        null
    );

    $script_dir = $theme_uri . '/assets/js/';

    if (is_user_logged_in() && function_exists('cat_notification_unread_count')) {
        wp_enqueue_script(
            'cat-notifications',
            $script_dir . 'notifications.js',
            [],
            filemtime($theme_path . '/assets/js/notifications.js'),
            true
        );
        wp_localize_script(
            'cat-notifications',
            'catNotifications',
            [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('cat_notifications'),
                'labels' => [
                    'trophy' => __('Nouveau trophée', 'chassesautresor-com'),
                    'notification' => __('Nouvelle notification', 'chassesautresor-com'),
                    'close' => __('Continuer', 'chassesautresor-com'),
                ],
            ]
        );
    }

    wp_enqueue_script(
        'lang-switcher',
        $script_dir . 'lang-switcher.js',
        [],
        filemtime($theme_path . '/assets/js/lang-switcher.js'),
        true
    );

    wp_enqueue_script(
        'help-modal',
        $script_dir . 'help-modal.js',
        ['wp-i18n'],
        filemtime($theme_path . '/assets/js/help-modal.js'),
        true
    );
    wp_set_script_translations('help-modal', 'chassesautresor-com');

    $is_single_hunt_site = function_exists('cat_is_single_hunt_mode') && cat_is_single_hunt_mode();
    if ($is_single_hunt_site && is_singular('chasse')) {
        wp_enqueue_script(
            'single-hunt-analytics',
            $script_dir . 'single-hunt-analytics.js',
            [],
            filemtime($theme_path . '/assets/js/single-hunt-analytics.js'),
            true
        );
    }

    if (is_front_page()) {
        if (!$is_single_hunt_site) {
            wp_enqueue_script(
                'home-hero',
                $script_dir . 'home-hero.js',
                [],
                filemtime($theme_path . '/assets/js/home-hero.js'),
                true
            );

            wp_enqueue_script(
                'home-hunts-filters',
                $script_dir . 'home-hunts-filters.js',
                [],
                filemtime($theme_path . '/assets/js/home-hunts-filters.js'),
                true
            );
            $home_hunts_context = ca_resolve_search_context('home-hunts');
            $home_hunts_ui = is_array($home_hunts_context['ui'] ?? null) ? $home_hunts_context['ui'] : [];
            $no_results_label = isset($home_hunts_ui['no_results_message'])
                && $home_hunts_ui['no_results_message'] !== ''
                ? (string) $home_hunts_ui['no_results_message']
                : __('Aucune chasse trouvée', 'chassesautresor-com');
            wp_localize_script(
                'home-hunts-filters',
                'homeHuntsFilters',
                [
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('ca-filter-chasses'),
                    'labels' => [
                        'error' => __('Impossible de charger les chasses.', 'chassesautresor-com'),
                        'reset' => __('Réinitialiser', 'chassesautresor-com'),
                        'empty' => $no_results_label,
                    ],
                ]
            );
        }
    }

    if (is_account_page() && is_user_logged_in()) {
        wp_enqueue_script(
            'recommended-hunts-slider',
            $script_dir . 'recommended-hunts-slider.js',
            [],
            filemtime($theme_path . '/assets/js/recommended-hunts-slider.js'),
            true
        );

        wp_enqueue_script(
            'myaccount',
            $script_dir . 'myaccount.js',
            ['recommended-hunts-slider'],
            filemtime($theme_path . '/assets/js/myaccount.js'),
            true
        );
        wp_localize_script('myaccount', 'ctaMyAccount', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'dismissNonce' => wp_create_nonce('cta_dismiss_message'),
            'sectionNonce' => wp_create_nonce('cta_load_admin_section'),
        ]);
        wp_enqueue_script(
            'tentatives-toggle',
            $script_dir . 'tentatives-toggle.js',
            [],
            filemtime($theme_path . '/assets/js/tentatives-toggle.js'),
            true
        );
    }

    if (
        is_singular('enigme')
        && function_exists('cat_is_single_hunt_mode')
        && cat_is_single_hunt_mode()
    ) {
        wp_enqueue_script(
            'single-hunt-analytics',
            $script_dir . 'single-hunt-analytics.js',
            [],
            filemtime($theme_path . '/assets/js/single-hunt-analytics.js'),
            true
        );
    }

    if (is_singular('enigme')) {
        $bandPrepareAction = class_exists(\ChassesAuTresor\Core\Media\RiddleReadingBandPreparation::class)
            ? \ChassesAuTresor\Core\Media\RiddleReadingBandPreparation::ACTION
            : 'cta_prepare_riddle_bands';
        $detailCropAction = class_exists(\ChassesAuTresor\Core\Media\RiddleDetailCrop::class)
            ? \ChassesAuTresor\Core\Media\RiddleDetailCrop::ACTION
            : 'cta_riddle_detail_crop';
        wp_enqueue_script(
            'enigme-image-viewer',
            $script_dir . 'enigme-image-viewer.js',
            [],
            filemtime($theme_path . '/assets/js/enigme-image-viewer.js'),
            true
        );
        wp_localize_script('enigme-image-viewer', 'EnigmeImageViewer', [
            'closeLabel' => __('Fermer', 'chassesautresor-com'),
            'nativeSizeLabel' => __('Image en taille originale', 'chassesautresor-com'),
            'wrongEyebrow' => __('Accès refusé', 'chassesautresor-com'),
            'hintEyebrow' => __('Piste', 'chassesautresor-com'),
            'pageLabel' => __('Page %1$d / %2$d', 'chassesautresor-com'),
            'prevPageLabel' => __('Page précédente', 'chassesautresor-com'),
            'nextPageLabel' => __('Page suivante', 'chassesautresor-com'),
            'pagesListLabel' => __('Pages de l’énigme', 'chassesautresor-com'),
            'showPageLabel' => __('Afficher la page %d', 'chassesautresor-com'),
            'showControlsLabel' => __('Afficher les commandes, page %1$d / %2$d', 'chassesautresor-com'),
            'zoomHint' => __('Agrandir', 'chassesautresor-com'),
            'homeLabel' => __('Accueil', 'chassesautresor-com'),
            'homeUrl' => function_exists('cat_enigma_linked_hunt_url')
                ? cat_enigma_linked_hunt_url((int) get_queried_object_id())
                : home_url('/'),
            'bandPrepareUrl' => admin_url('admin-ajax.php'),
            'bandPrepareAction' => $bandPrepareAction,
            'bandPrepareNonce' => wp_create_nonce($bandPrepareAction),
            'detailCropUrl' => admin_url('admin-ajax.php'),
            'detailCropAction' => $detailCropAction,
            'detailCropNonce' => wp_create_nonce($detailCropAction),
        ]);
    }
    if (
        is_singular('chasse')
        || (function_exists('is_front_page') && is_front_page())
    ) {
        wp_enqueue_script(
            'chasse-engagement',
            $script_dir . 'chasse-engagement.js',
            [],
            filemtime($theme_path . '/assets/js/chasse-engagement.js'),
            true
        );
    }
});

/**
 * Disables the language dropdown on the login page.
 *
 * @return bool
 */
function cta_disable_login_language_dropdown(): bool
{
    return false;
}
add_filter('login_display_language_dropdown', 'cta_disable_login_language_dropdown');

/**
 * Enqueues custom styles for the login page.
 *
 * @return void
 */
function cta_enqueue_login_styles(): void
{
    $theme_uri  = get_stylesheet_directory_uri();
    $theme_path = get_stylesheet_directory();
    $css_rel    = '/assets/css/login.css';

    cta_enqueue_poppins();

    wp_enqueue_style(
        'cta-login',
        $theme_uri . $css_rel,
        ['chassesautresor-poppins'],
        filemtime($theme_path . $css_rel)
    );

    $logo_id = get_theme_mod('custom_logo');

    if ($logo_id) {
        $logo_data = wp_get_attachment_image_src($logo_id, 'full');

        if (is_array($logo_data)) {
            $logo_url   = $logo_data[0];
            $logo_width = (int) $logo_data[1];
            $logo_height = (int) $logo_data[2];
            $max_width  = 320;

            if ($logo_width > $max_width) {
                $ratio       = $max_width / $logo_width;
                $logo_width  = (int) $max_width;
                $logo_height = (int) floor($logo_height * $ratio);
            }

            $custom_css = sprintf(
                '#login h1 a {' .
                'background-image:url(%1$s);' .
                'background-size:contain;' .
                'background-repeat:no-repeat;' .
                'width:%2$spx;' .
                'height:%3$spx;' .
                '}',
                esc_url($logo_url),
                $logo_width,
                $logo_height
            );

            wp_add_inline_style('cta-login', $custom_css);
        }
    }

}
add_action( 'login_enqueue_scripts', 'cta_enqueue_login_styles' );

/**
 * Adds custom logo and title on the login page.
 *
 * @param string $message Existing login message.
 * @return string
 */
function cta_login_branding( string $message ): string
{
    $action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';

    if ( 'confirm_admin_email' === $action ) {
        return $message;
    }

    $custom_logo_id = get_theme_mod( 'custom_logo' );
    $logo           = $custom_logo_id
        ? wp_get_attachment_image( $custom_logo_id, 'full', false, [ 'alt' => get_bloginfo( 'name' ) ] )
        : '';
    $title          = get_bloginfo( 'name' );

    $html  = '<div class="wp-login-logo"><a href="' . esc_url( home_url( '/' ) ) . '">';
    $html .= $logo ? $logo : '<span class="screen-reader-text">' . esc_html( $title ) . '</span>';
    $html .= '</a></div>';
    $html .= '<h1 class="login-title">' . esc_html( $title ) . '</h1>';

    return $html . $message;
}
add_filter( 'login_message', 'cta_login_branding' );

// ----------------------------------------------------------
// 📂 Chargement des fichiers fonctionnels organisés
// ----------------------------------------------------------

$inc_path = get_stylesheet_directory() . '/inc/';

require_once $inc_path . 'constants.php';
require_once $inc_path . 'utils.php';
require_once $inc_path . 'messages.php';

require_once $inc_path . 'shortcodes-init.php';
require_once $inc_path . 'enigme-functions.php';
require_once $inc_path . 'user-functions.php';
require_once $inc_path . 'myaccount-functions.php';
require_once $inc_path . 'chasse-functions.php';
require_once $inc_path . 'gamify-functions.php';
require_once $inc_path . 'utils/titres.php';
require_once $inc_path . 'statut-functions.php';
require_once $inc_path . 'admin-functions.php';
require_once $inc_path . 'organisateur-functions.php';
//require_once $inc_path . 'stat-functions.php';
require_once $inc_path . 'access-functions.php';
require_once $inc_path . 'relations-functions.php';
require_once $inc_path . 'script-loading.php';
cta_register_script_loading_hooks();
require_once $inc_path . 'layout-functions.php';
require_once $inc_path . 'utils/liens.php';
require_once $inc_path . 'chasse/stats.php';
require_once $inc_path . 'organisateur/stats.php';
require_once $inc_path . 'pager.php';
require_once $inc_path . 'table.php';
require_once $inc_path . 'search/registry.php';
require_once $inc_path . 'search/helpers.php';
require_once $inc_path . 'search/form.php';
require_once $inc_path . 'homepage-filters.php';
require_once $inc_path . 'single-hunt-navigation.php';
require_once $inc_path . 'single-hunt-home.php';
require_once $inc_path . 'single-hunt-seo.php';
require_once $inc_path . 'footer-functions.php';
require_once $inc_path . 'app-shell.php';
require_once $inc_path . 'auth-screen.php';

require_once $inc_path . 'edition/edition-core.php';
require_once $inc_path . 'edition/edition-organisateur.php';
require_once $inc_path . 'edition/edition-chasse.php';
require_once $inc_path . 'edition/edition-enigme.php';
require_once $inc_path . 'edition/edition-indice.php';
require_once $inc_path . 'edition/edition-solution.php';
require_once $inc_path . 'edition/edition-securite.php';
require_once $inc_path . 'shell-edition.php';

/**
 * Injecte `acf_form_head()` sur la page d’édition Outils.
 *
 * Les champs ACF (description, galerie) ne sont rendus que sur cet écran.
 * L'appel doit précéder toute sortie HTML.
 *
 * @hook wp_head
 */
add_action('wp_head', 'forcer_acf_form_head_chasse', 0);
function forcer_acf_form_head_chasse()
{
    $shellTarget = function_exists('cta_shell_edition_target') ? cta_shell_edition_target() : null;
    if ($shellTarget === null) {
        return;
    }
    if (!function_exists('acf_form_head')) {
        return;
    }

    $post_id = is_array($shellTarget) ? (int) $shellTarget['id'] : (int) get_queried_object_id();
    $canEdit = current_user_can('edit_post', $post_id)
        || (function_exists('utilisateur_peut_voir_panneau') && utilisateur_peut_voir_panneau($post_id));
    if (!$canEdit) {
        return;
    }

    acf_form_head();
}

/**
 * 🔁 TÂCHES QUOTIDIENNES INTERNES – SYNCHRONISATION DU CACHE DES ÉNIGMES
 *
 * Cette fonction est appelée par le cron quotidien global du site pour assurer la cohérence
 * entre les chasses et les énigmes qui leur sont réellement associées.
 *
 * Le traitement par lots est assuré par chassesautresor-core.
 *
 * @return void
 */
function tache_cron_synchroniser_cache_enigmes(): void {
    cat_get_hunt_riddle_cache_synchronizer()->synchronizeAll();
}
