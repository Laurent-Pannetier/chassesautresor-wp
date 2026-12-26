<?php
/**
 * Helper functions for "Mon Compte" area.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

/**
 * Whether the user is treated as a player for account navigation.
 *
 * Organizers and administrators use their own cockpit menus; Tentatives stays
 * under the player menu for now.
 */
function myaccount_user_is_player(?WP_User $user = null): bool
{
    $user = $user instanceof WP_User ? $user : wp_get_current_user();
    if (!$user instanceof WP_User || (int) $user->ID <= 0) {
        return false;
    }

    $roles = (array) $user->roles;
    if (in_array('administrator', $roles, true)) {
        return false;
    }

    $organizer_roles = ['organisateur', 'organisateur_creation'];
    if (defined('ROLE_ORGANISATEUR')) {
        $organizer_roles[] = ROLE_ORGANISATEUR;
    }
    if (defined('ROLE_ORGANISATEUR_CREATION')) {
        $organizer_roles[] = ROLE_ORGANISATEUR_CREATION;
    }

    return !array_intersect($organizer_roles, $roles);
}

/**
 * Organizers and administrators get the Outils entry. Players do not.
 */
function cta_shell_user_sees_outils(?WP_User $user = null): bool
{
    $user = $user instanceof WP_User ? $user : wp_get_current_user();

    return $user instanceof WP_User
        && (int) $user->ID > 0
        && !myaccount_user_is_player($user);
}

/**
 * Classement stays in the sidebar, and on its URL, for organizers and administrators.
 */
function cta_shell_user_sees_classement(?WP_User $user = null): bool
{
    if (function_exists('cat_user_may_view_classement')) {
        return cat_user_may_view_classement($user);
    }

    return cta_shell_user_sees_outils($user);
}

/**
 * Whether the current account user is an administrator.
 */
function cta_shell_user_is_administrator(?WP_User $user = null): bool
{
    $user = $user instanceof WP_User ? $user : wp_get_current_user();
    if (!$user instanceof WP_User || (int) $user->ID <= 0) {
        return false;
    }

    return in_array('administrator', (array) $user->roles, true);
}

/**
 * Keep Tentatives off the Accueil dashboard; they live on their own page.
 *
 * The endpoint itself is registered by AccountTentativesEndpoint in Core.
 */
function myaccount_unhook_dashboard_attempts(): void
{
    remove_action(
        'woocommerce_account_dashboard',
        [ChassesAuTresor\Core\Users\AccountDashboardHookHandler::class, 'renderAttempts'],
        20
    );
}
add_action('init', 'myaccount_unhook_dashboard_attempts', 20);

/**
 * Slug of a shell page requested by its public path.
 */
function cta_shell_request_slug(): string
{
    if (!isset($_SERVER['REQUEST_URI']) || !function_exists('wp_parse_url')) {
        return '';
    }

    $request = (string) $_SERVER['REQUEST_URI'];
    if (function_exists('wp_unslash')) {
        $request = (string) wp_unslash($request);
    }

    $path = wp_parse_url($request, PHP_URL_PATH);
    $path = is_string($path) ? strtolower(trim($path, '/')) : '';
    if (function_exists('home_url')) {
        $homePath = wp_parse_url(home_url('/'), PHP_URL_PATH);
        $homePath = is_string($homePath) ? strtolower(trim($homePath, '/')) : '';
        if ($homePath !== '' && ($path === $homePath || strpos($path, $homePath . '/') === 0)) {
            $path = trim(substr($path, strlen($homePath)), '/');
        }
    }
    $allowed = [
        'progression',
        'reglement',
        'trophees',
        'outils',
        'points',
        'equipe',
        'classement',
        'notifications',
        'archives',
        'avis',
    ];

    return in_array($path, $allowed, true) ? $path : '';
}

/**
 * Permalink of a published page, when that page already exists.
 */
function cta_shell_published_page_url(string $slug): string
{
    if ($slug === '' || !function_exists('get_page_by_path') || !function_exists('get_permalink')) {
        return '';
    }

    $page = get_page_by_path($slug);
    if (!$page instanceof WP_Post) {
        return '';
    }
    if (function_exists('get_post_status') && get_post_status($page) !== 'publish') {
        return '';
    }

    $link = get_permalink($page);

    return is_string($link) ? $link : '';
}

/**
 * Public URL of a shell destination.
 *
 * Progression reuses a published page when one exists.
 * Règlement always stays on the shell location, bound to a hunt.
 * Otherwise they stay on an empty location, like the requested placeholders.
 */
function cta_shell_location_url(string $slug): string
{
    if ($slug === 'progression') {
        $existing = cta_shell_published_page_url($slug);
        if ($existing !== '') {
            return $existing;
        }
    }

    if (function_exists('home_url')) {
        return home_url('/' . $slug . '/');
    }

    return '/' . $slug . '/';
}

/**
 * Whether the current request matches a shell destination.
 */
function cta_shell_location_is_current(string $slug): bool
{
    if (cta_shell_request_slug() === $slug) {
        return true;
    }

    return function_exists('is_page') && is_page($slug);
}

/**
 * @return array<string, mixed>
 */
function cta_shell_nav_item(
    string $key,
    string $label,
    string $icon,
    string $url,
    bool $active,
    string $group,
    bool $section = false
): array {
    return [
        'key'      => $key,
        'endpoint' => $key,
        'label'    => $label,
        'icon'     => $icon,
        'url'      => $url,
        'active'   => $active,
        'current'  => $active,
        'section'  => $section,
        'group'    => $group,
    ];
}

/**
 * Build the primary sidebar navigation items for the current user.
 *
 * @param WP_User|null $user Current user.
 * @return array<int, array<string, mixed>>
 */
function myaccount_get_sidebar_nav_items(?WP_User $user = null): array
{
    $user = $user instanceof WP_User ? $user : wp_get_current_user();
    if (!$user instanceof WP_User) {
        return [];
    }
    $inHunt = true;
    if (function_exists('cta_shell_is_hunt_context')) {
        $inHunt = cta_shell_is_hunt_context();
    } elseif (
        (function_exists('is_user_account_area') && is_user_account_area())
        || (function_exists('is_account_page') && is_account_page())
    ) {
        $inHunt = false;
    }
    $singleHunt = function_exists('cat_is_single_hunt_mode') && cat_is_single_hunt_mode();
    $slug = cta_shell_request_slug();
    $is_settings = function_exists('is_wc_endpoint_url')
        && (
            is_wc_endpoint_url('edit-account')
            || is_wc_endpoint_url('orders')
            || is_wc_endpoint_url('edit-address')
        );
    $isAccountRoot = function_exists('is_account_page')
        && is_account_page()
        && function_exists('is_wc_endpoint_url')
        && !is_wc_endpoint_url()
        && empty($_GET['section']);
    if ($singleHunt && $isAccountRoot && $slug === '') {
        $is_settings = true;
    }
    $is_home = $slug === '' && (
        $singleHunt
            ? (function_exists('is_singular') && is_singular('chasse'))
            : $isAccountRoot
    );
    $homeUrl = $singleHunt && function_exists('cat_current_public_hunt_id')
        ? (string) get_permalink(cat_current_public_hunt_id())
        : ($singleHunt && function_exists('home_url')
            ? home_url('/')
            : wc_get_account_endpoint_url('dashboard'));
    if ($homeUrl === '') {
        $homeUrl = function_exists('home_url') ? home_url('/') : '/';
    }
    $profileUrl = $singleHunt
        ? wc_get_account_endpoint_url('dashboard')
        : wc_get_account_endpoint_url('edit-account');

    $items = [];
    $siteHomeUrl = function_exists('home_url') ? home_url('/') : '/';
    $onSiteHome = function_exists('is_front_page') && is_front_page();
    $items[] = cta_shell_nav_item(
        'accueil-site',
        __('Accueil du site', 'chassesautresor-com'),
        'site',
        $siteHomeUrl,
        $onSiteHome,
        'primary'
    );
    if ($inHunt) {
        $items[] = cta_shell_nav_item(
            'accueil',
            __('Accueil', 'chassesautresor-com'),
            'home',
            $homeUrl,
            $is_home,
            'primary'
        );
        $items[] = cta_shell_nav_item(
            'progression',
            __('Progression', 'chassesautresor-com'),
            'progression',
            cta_shell_location_url('progression'),
            cta_shell_location_is_current('progression'),
            'primary'
        );
    }
    $trophyHuntId = 0;
    if ($inHunt && function_exists('cta_shell_current_hunt_id')) {
        $trophyHuntId = (int) cta_shell_current_hunt_id();
    }
    $trophyUrl = function_exists('cat_trophy_page_url')
        ? cat_trophy_page_url($trophyHuntId)
        : cta_shell_location_url('trophees');
    $items[] = cta_shell_nav_item(
        'trophees',
        __('Trophées', 'chassesautresor-com'),
        'trophy',
        $trophyUrl,
        cta_shell_location_is_current('trophees'),
        'primary'
    );
    $items[] = cta_shell_nav_item(
        'equipe',
        __('Équipe', 'chassesautresor-com'),
        'team',
        cta_shell_location_url('equipe'),
        cta_shell_location_is_current('equipe'),
        'primary'
    );

    if ($inHunt && cta_shell_user_sees_classement($user)) {
        $items[] = cta_shell_nav_item(
            'classement',
            __('Classement', 'chassesautresor-com'),
            'ranking',
            cta_shell_location_url('classement'),
            cta_shell_location_is_current('classement'),
            'primary'
        );
    }

    $reviewHuntId = 0;
    if ($inHunt && function_exists('cta_shell_current_hunt_id')) {
        $reviewHuntId = (int) cta_shell_current_hunt_id();
    }
    if ($reviewHuntId <= 0 && function_exists('cta_hunt_review_context_id')) {
        $reviewHuntId = cta_hunt_review_context_id();
    }
    $reviewLabel = ($reviewHuntId > 0 && function_exists('cat_hunt_review_menu_label'))
        ? cat_hunt_review_menu_label((int) $user->ID, $reviewHuntId)
        : '';
    if ($reviewLabel !== '') {
        $reviewUrl = function_exists('get_permalink') ? (string) get_permalink($reviewHuntId) : '';
        if ($reviewUrl !== '' && function_exists('add_query_arg')) {
            $reviewUrl = (string) add_query_arg('avis', '1', $reviewUrl);
        }
        $reviewIcon = in_array($reviewLabel, ['Modifier mon avis', 'Corriger mon avis'], true)
            ? 'review-edit'
            : 'review';
        $reviewItem = cta_shell_nav_item(
            'avis-joueur',
            $reviewLabel,
            $reviewIcon,
            $reviewUrl !== '' ? $reviewUrl : home_url('/'),
            false,
            'primary'
        );
        $items[] = $reviewItem;
    }

    if (cta_shell_user_sees_outils($user)) {
        $outilsOpen = cta_shell_location_is_current('outils');
        $editing = function_exists('cta_shell_edition_target') && cta_shell_edition_target() !== null;
        $items[] = cta_shell_nav_item(
            'outils',
            __('Outils', 'chassesautresor-com'),
            'tools',
            cta_shell_location_url('outils'),
            $outilsOpen && !$editing,
            'primary',
            $outilsOpen && $editing
        );
    }

    $items[] = cta_shell_nav_item(
        'profil',
        __('Profil', 'chassesautresor-com'),
        'profile',
        $profileUrl,
        $is_settings,
        'personal'
    );
    $onHuntPage = function_exists('is_singular') && is_singular('chasse');
    $onRulesPage = cta_shell_location_is_current('reglement');
    if ($onHuntPage || $onRulesPage) {
        $rulesHuntId = function_exists('cat_rules_hunt_id') ? (int) cat_rules_hunt_id() : 0;
        if ($rulesHuntId <= 0 && function_exists('cta_shell_current_hunt_id')) {
            $rulesHuntId = (int) cta_shell_current_hunt_id();
        }
        if ($rulesHuntId <= 0 && function_exists('cat_get_primary_hunt_id')) {
            $rulesHuntId = (int) cat_get_primary_hunt_id();
        }
        $rulesUrl = function_exists('cat_hunt_rules_page_url')
            ? cat_hunt_rules_page_url($rulesHuntId)
            : cta_shell_location_url('reglement');
        $items[] = cta_shell_nav_item(
            'reglement',
            __('Règlement', 'chassesautresor-com'),
            'rules',
            $rulesUrl,
            $onRulesPage,
            'personal'
        );
    }
    $items[] = cta_shell_nav_item(
        'notifications',
        __('Notifications', 'chassesautresor-com'),
        'notifications',
        cta_shell_location_url('notifications'),
        cta_shell_location_is_current('notifications'),
        'personal'
    );
    if (function_exists('cat_notification_unread_count')) {
        $items[array_key_last($items)]['badge'] = cat_notification_unread_count((int) $user->ID);
    }

    if (
        function_exists('cat_user_trophy_count')
        && cta_shell_location_is_current('trophees')
    ) {
        foreach ($items as $index => $item) {
            if (($item['key'] ?? '') !== 'trophees') {
                continue;
            }
            $count = cat_user_trophy_count((int) $user->ID, $trophyHuntId);
            $items[$index]['badge'] = $count;
            $items[$index]['badge_label'] = sprintf(
                _n('%d trophée', '%d trophées', $count, 'chassesautresor-com'),
                $count
            );
        }
    }

    return $items;
}

/**
 * Plain single-line address, so billing and shipping can be compared.
 */
function myaccount_plain_address(string $address): string
{
    $text = preg_replace('/<br\s*\/?>/i', ' ', $address);
    $text = function_exists('wp_strip_all_tags') ? wp_strip_all_tags((string) $text) : strip_tags((string) $text);
    $text = html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', (string) $text);

    return trim((string) $text);
}

/**
 * True when both formatted addresses describe the same place, including both empty.
 */
function myaccount_addresses_match(string $billing, string $shipping): bool
{
    return myaccount_plain_address($billing) === myaccount_plain_address($shipping);
}

/**
 * Last WooCommerce activity date for the account caption, or an empty string.
 */
function myaccount_format_last_active(int $user_id): string
{
    if ($user_id <= 0 || !function_exists('get_user_meta')) {
        return '';
    }

    $last_active_raw = get_user_meta($user_id, 'wc_last_active', true);
    if (!$last_active_raw) {
        return '';
    }

    $last_active_timestamp = is_numeric($last_active_raw)
        ? absint($last_active_raw)
        : strtotime((string) $last_active_raw);
    if (empty($last_active_timestamp)) {
        return '';
    }

    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    $date_format = strpos((string) $locale, 'fr_') === 0 ? 'd/m/Y' : 'n/j/Y';

    if (function_exists('wp_date')) {
        return (string) wp_date($date_format, $last_active_timestamp);
    }

    return (string) date_i18n($date_format, $last_active_timestamp);
}

/**
 * Render a dashboard section shell.
 *
 * @param string $title   Section title.
 * @param string $intro   Short supporting sentence.
 * @param string $content Inner HTML.
 */
function myaccount_render_dashboard_section(string $title, string $intro = '', string $content = ''): void
{
    echo '<section class="dashboard-section">';
    echo '<header class="dashboard-section-header">';
    echo '<h2 class="dashboard-section-title">' . esc_html($title) . '</h2>';
    if ($intro !== '') {
        echo '<p class="dashboard-section-intro">' . esc_html($intro) . '</p>';
    }
    echo '</header>';
    if ($content !== '') {
        echo '<div class="dashboard-section-body">' . $content . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    echo '</section>';
}

/**
 * Render a non-interactive placeholder card.
 */
function myaccount_render_dashboard_placeholder(string $title, string $message): void
{
    echo '<div class="dashboard-card dashboard-placeholder" aria-disabled="true">';
    echo '<div class="dashboard-card-header">';
    echo '<h3>' . esc_html($title) . '</h3>';
    echo '</div>';
    echo '<div class="dashboard-card-content">';
    echo '<p>' . esc_html($message) . '</p>';
    echo '</div>';
    echo '</div>';
}

/**
 * The Edit / Activate switch lives on the hunt edition header.
 */
function myaccount_hunt_lifecycle_switch_is_needed(): bool
{
    if (!is_user_logged_in()) {
        return false;
    }

    return function_exists('cta_shell_edition_post_id')
        && cta_shell_edition_post_id('chasse') > 0;
}

/**
 * Enqueue account-home lifecycle switch assets.
 */
function myaccount_enqueue_hunt_lifecycle_switch(): void
{
    if (!myaccount_hunt_lifecycle_switch_is_needed()) {
        return;
    }

    $path = get_stylesheet_directory() . '/assets/js/hunt-lifecycle-switch.js';
    if (!file_exists($path)) {
        return;
    }

    $hunt_id = function_exists('cta_shell_edition_post_id')
        ? cta_shell_edition_post_id('chasse')
        : 0;
    if ($hunt_id <= 0) {
        return;
    }

    wp_enqueue_script(
        'hunt-lifecycle-switch',
        get_stylesheet_directory_uri() . '/assets/js/hunt-lifecycle-switch.js',
        [],
        filemtime($path),
        true
    );

    wp_localize_script(
        'hunt-lifecycle-switch',
        'ctaHuntLifecycle',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonces' => [
                (string) $hunt_id => wp_create_nonce('cta_toggle_hunt_lifecycle_' . $hunt_id),
            ],
            'errorMessage' => __('Impossible de mettre à jour l’état de la chasse.', 'chassesautresor-com'),
            'activateLabel' => __('Activer la chasse', 'chassesautresor-com'),
            'reopenLabel' => __('Rouvrir pour modifier', 'chassesautresor-com'),
            'activateWarning' => __(
                'Activer cette chasse la rend visible aux joueurs et verrouille ces réglages. Continuer ?',
                'chassesautresor-com'
            ),
            'reopenWarning' => __(
                'Rouvrir cette chasse la retire de l’accueil public jusqu’à une nouvelle activation. Continuer ?',
                'chassesautresor-com'
            ),
        ]
    );
}
add_action('wp_enqueue_scripts', 'myaccount_enqueue_hunt_lifecycle_switch');

/**
 * Enqueue the top-bar account menu (hover + touch).
 */
function myaccount_enqueue_header_account_menu(): void
{
    if (!is_user_logged_in()) {
        return;
    }

    $path = get_stylesheet_directory() . '/assets/js/header-account-menu.js';
    if (!file_exists($path)) {
        return;
    }

    wp_enqueue_script(
        'header-account-menu',
        get_stylesheet_directory_uri() . '/assets/js/header-account-menu.js',
        [],
        filemtime($path),
        true
    );

    wp_localize_script(
        'header-account-menu',
        'ctaHeaderAccountMenu',
        [
            'accountUrl'  => (function_exists('cat_is_single_hunt_mode') && cat_is_single_hunt_mode())
                ? home_url('/')
                : wc_get_account_endpoint_url('dashboard'),
            'settingsUrl' => (function_exists('cat_is_single_hunt_mode') && cat_is_single_hunt_mode())
                ? wc_get_account_endpoint_url('dashboard')
                : wc_get_account_endpoint_url('edit-account'),
            'logoutUrl'   => wc_logout_url(),
            'labels'      => [
                'menu'     => __('Menu du compte', 'chassesautresor-com'),
                'account'  => (function_exists('cat_is_single_hunt_mode') && cat_is_single_hunt_mode())
                    ? __('Accueil', 'chassesautresor-com')
                    : __('Mon compte', 'chassesautresor-com'),
                'settings' => __('Profil', 'chassesautresor-com'),
                'logout'   => __('Déconnexion', 'chassesautresor-com'),
            ],
        ]
    );
}
add_action('wp_enqueue_scripts', 'myaccount_enqueue_header_account_menu');

/**
 * Retrieve organizer navigation data for the sidebar.
 *
 * @param int $user_id User ID.
 * @return array|null Navigation data or null if no organizer.
 */
function myaccount_get_organizer_nav(int $user_id): ?array
{
    $organizer_id = get_organisateur_from_user($user_id);
    if (!$organizer_id) {
        return null;
    }

    $organizer_post_status = get_post_status($organizer_id);
    $organizer_complete    = (bool) get_field('organisateur_cache_complet', $organizer_id);
    $navigationService = new ChassesAuTresor\Core\Content\OrganizerNavigationService();
    $queryService = new ChassesAuTresor\Core\Relationships\OrganizerHuntQueryService();
    $organizer_classes = $navigationService->getOrganizerClasses(
        $organizer_complete,
        (string) $organizer_post_status
    );
    $chasses = get_posts($queryService->getNavigationHuntsQueryArgs((int) $organizer_id));

    $pending_enigmes = recuperer_enigmes_tentatives_en_attente($organizer_id);

    $show_organizer = !function_exists('cat_is_platform_mode') || cat_is_platform_mode();

    $data = [
        'show_organizer' => $show_organizer,
        'organizer' => [
            'url'     => get_permalink($organizer_id),
            'title'   => get_the_title($organizer_id),
            'classes' => $organizer_classes,
        ],
        'chasses' => [],
    ];

    foreach ($chasses as $chasse) {
        $status_validation = get_field('chasse_cache_statut_validation', $chasse->ID);
        $complet           = get_field('chasse_cache_complet', $chasse->ID);
        $post_status       = get_post_status($chasse->ID);
        $presentation = $navigationService->getHuntPresentation(
            (bool) $complet,
            (string) $post_status,
            (string) $status_validation,
            function_exists('peut_valider_chasse') && peut_valider_chasse($chasse->ID, $user_id)
        );
        if ($presentation === null) {
            continue;
        }

        $huntUrl = get_permalink($chasse->ID);
        if (function_exists('cat_is_single_hunt_mode') && cat_is_single_hunt_mode()) {
            $huntUrl = function_exists('cat_single_hunt_enigmas_url')
                ? cat_single_hunt_enigmas_url((int) $chasse->ID)
                : (string) get_permalink($chasse->ID);
        }

        $chasse_item = [
            'title'        => get_the_title($chasse->ID),
            'url'          => $huntUrl,
            'classes'      => $presentation['classes'],
            'pending_icon' => $presentation['pending_icon'],
            'enigmes'      => [],
        ];

        $enigme_ids = recuperer_ids_enigmes_pour_chasse($chasse->ID);
        foreach ($enigme_ids as $enigme_id) {
            $url              = get_permalink($enigme_id);
            $enigme_complete  = get_field('enigme_cache_complet', $enigme_id);
            $post_status      = get_post_status($enigme_id);
            $etat_enigme      = get_field('enigme_cache_etat_systeme', $enigme_id);

            $sub_classes = $navigationService->getRiddleClasses(
                (bool) $enigme_complete,
                (string) $post_status,
                (string) $etat_enigme,
                in_array($enigme_id, $pending_enigmes, true)
            );
            if ($sub_classes === null) {
                continue;
            }

            $chasse_item['enigmes'][] = [
                'title'   => get_the_title($enigme_id),
                'url'     => $url,
                'classes' => $sub_classes,
            ];
        }

        $data['chasses'][] = $chasse_item;
    }

    return $data;
}

/**
 * Render organizer navigation HTML for the sidebar.
 *
 * @param array $data Navigation data from myaccount_get_organizer_nav().
 * @return string HTML output.
 */
function myaccount_render_organizer_nav(array $data): string
{
    $show_organizer = !empty($data['show_organizer']);
    ob_start();
    ?>
    <nav
        class="dashboard-nav organizer-nav<?php echo $show_organizer ? '' : ' organizer-nav--hunt-first'; ?>"
        aria-label="<?php esc_attr_e('Organisation', 'chassesautresor-com'); ?>"
    >
        <?php if ($show_organizer) : ?>
            <a href="<?php echo esc_url($data['organizer']['url']); ?>" class="<?php echo esc_attr($data['organizer']['classes']); ?>">
                <i class="fas fa-landmark" aria-hidden="true"></i>
                <span class="nav-title"><?php echo esc_html($data['organizer']['title']); ?></span>
            </a>
        <?php endif; ?>
        <?php foreach ($data['chasses'] as $chasse) : ?>
            <?php
            $tag  = $chasse['url'] ? 'a' : 'span';
            $attr = $chasse['url'] ? ' href="' . esc_url($chasse['url']) . '"' : '';
            ?>
            <<?php echo $tag . $attr; ?> class="<?php echo esc_attr($chasse['classes']); ?>">
                <span class="nav-title"><?php echo esc_html($chasse['title']); ?></span>
                <?php if ($chasse['pending_icon']) : ?>
                    <i class="fas fa-hourglass-half" aria-hidden="true"></i>
                <?php endif; ?>
            </<?php echo $tag; ?>>
            <?php foreach ($chasse['enigmes'] as $enigme) : ?>
                <?php
                $sub_tag  = $enigme['url'] ? 'a' : 'span';
                $sub_attr = $enigme['url'] ? ' href="' . esc_url($enigme['url']) . '"' : '';
                ?>
                <<?php echo $sub_tag . $sub_attr; ?> class="<?php echo esc_attr($enigme['classes']); ?>">
                    <span class="nav-title"><?php echo esc_html($enigme['title']); ?></span>
                </<?php echo $sub_tag; ?>>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <?php
    return ob_get_clean();
}
