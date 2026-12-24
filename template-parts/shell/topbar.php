<?php
/**
 * Top bar of the shell.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$current_user = wp_get_current_user();
$logged_in = $current_user instanceof WP_User && (int) $current_user->ID > 0;
$items = function_exists('myaccount_get_sidebar_nav_items')
    ? myaccount_get_sidebar_nav_items($current_user)
    : [];
$profile_url = '';
foreach ($items as $item) {
    if (($item['key'] ?? '') === 'profil') {
        $profile_url = (string) $item['url'];
    }
}

$display_name = '';
if ($logged_in) {
    $display_name = trim((string) $current_user->display_name);
    if ($display_name === '') {
        $display_name = (string) $current_user->user_login;
    }
}

$home = function_exists('home_url') ? home_url('/') : '/';
$login_url = function_exists('wp_login_url') ? wp_login_url($home) : $home;
$in_hunt = function_exists('cta_shell_is_hunt_context') && cta_shell_is_hunt_context();
$hunt_id = function_exists('cta_shell_header_hunt_id')
    ? cta_shell_header_hunt_id()
    : ($in_hunt && function_exists('cta_shell_current_hunt_id') ? cta_shell_current_hunt_id() : 0);
$on_archives = function_exists('cta_shell_is_archives_page') && cta_shell_is_archives_page();
$hunt_title = $hunt_id > 0 && function_exists('get_the_title')
    ? (string) get_the_title($hunt_id)
    : '';
$hunt_url = '';
if ($hunt_id > 0 && function_exists('cta_get_hunt_page_url')) {
    $hunt_url = cta_get_hunt_page_url($hunt_id);
} elseif ($hunt_id > 0 && function_exists('get_permalink')) {
    $permalink = get_permalink($hunt_id);
    $hunt_url = is_string($permalink) ? $permalink : '';
}
$switcher = [
    'visible' => false,
    'hunts' => [],
    'archives' => false,
];
if (
    $logged_in
    && $hunt_id > 0
    && !$on_archives
    && function_exists('cat_hunt_switcher_state')
) {
    $switcher = cat_hunt_switcher_state((int) $current_user->ID, $hunt_id);
}
$icon_markup = $hunt_id > 0 && function_exists('cta_shell_hunt_icon_markup')
    ? cta_shell_hunt_icon_markup($hunt_id)
    : (function_exists('cta_shell_icon') ? cta_shell_icon('hunt') : '');
$hide_hunt_identity = function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor();
if ($hide_hunt_identity) {
    $hunt_id = 0;
    $hunt_title = '';
    $hunt_url = '';
}
?>
<header class="app-topbar">
    <div class="app-topbar__lead">
        <?php if (!function_exists('cta_shell_shows_sidebar') || cta_shell_shows_sidebar()) : ?>
            <button
                type="button"
                class="app-nav-toggle"
                data-app-nav-toggle
                aria-controls="app-sidebar"
                aria-expanded="false"
            >
                <span class="app-nav-toggle__icon" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
                <span class="screen-reader-text"><?php esc_html_e('Menu', 'chassesautresor-com'); ?></span>
            </button>
        <?php endif; ?>
        <div class="app-topbar__brand">
            <a class="app-topbar__brand-link" href="<?php echo esc_url($home); ?>">
                <img
                    class="app-topbar__logo app-topbar__logo--night"
                    src="<?php echo esc_url(
                        get_stylesheet_directory_uri() . '/assets/images/balezes/logo-petit-fond-sombre.svg'
                    ); ?>"
                    alt="Balezes"
                >
                <img
                    class="app-topbar__logo app-topbar__logo--day"
                    src="<?php echo esc_url(
                        get_stylesheet_directory_uri() . '/assets/images/balezes/logo-petit-fond-clair.svg'
                    ); ?>"
                    alt="Balezes"
                >
            </a>
        </div>
    </div>
    <div class="app-topbar__hunt">
        <?php if ($hunt_id > 0) : ?>
            <?php if (!empty($switcher['visible'])) : ?>
                <button
                    type="button"
                    class="app-topbar__hunt-icon"
                    data-hunt-switcher-toggle
                    aria-expanded="false"
                    aria-controls="app-hunt-switcher"
                    aria-label="<?php esc_attr_e('Changer de chasse', 'chassesautresor-com'); ?>"
                >
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo $icon_markup;
                    ?>
                </button>
                <div
                    id="app-hunt-switcher"
                    class="app-hunt-switcher"
                    data-hunt-switcher
                    hidden
                >
                    <?php foreach ($switcher['hunts'] as $hunt) : ?>
                        <a
                            class="app-hunt-switcher__link<?php
                            echo (int) $hunt['id'] === $hunt_id ? ' is-current' : '';
                            ?>"
                            href="<?php echo esc_url((string) $hunt['url']); ?>"
                        >
                            <?php echo esc_html((string) $hunt['title']); ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if (!empty($switcher['archives'])) : ?>
                        <?php
                        $archives_url = function_exists('cat_archives_page_url')
                            ? cat_archives_page_url()
                            : (function_exists('home_url') ? home_url('/archives/') : '/archives/');
                        ?>
                        <a class="app-hunt-switcher__archives" href="<?php echo esc_url($archives_url); ?>">
                            <?php esc_html_e('Archives', 'chassesautresor-com'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else : ?>
                <span class="app-topbar__hunt-icon" aria-hidden="true">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo $icon_markup;
                    ?>
                </span>
            <?php endif; ?>
            <?php if ($hunt_title !== '' && $hunt_url !== '') : ?>
                <a class="app-topbar__hunt-title" href="<?php echo esc_url($hunt_url); ?>">
                    <?php echo esc_html($hunt_title); ?>
                </a>
            <?php elseif ($hunt_title !== '') : ?>
                <span class="app-topbar__hunt-title"><?php echo esc_html($hunt_title); ?></span>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php if ($logged_in) : ?>
        <div class="app-topbar__meta">
            <?php
            if (function_exists('cta_shell_render_visitor_tools')) {
                cta_shell_render_visitor_tools();
            }
            ?>
            <?php if ($display_name !== '') : ?>
                <span class="app-topbar__player"><?php echo esc_html($display_name); ?></span>
            <?php endif; ?>
            <?php if ($profile_url !== '') : ?>
                <a class="app-topbar__profile" href="<?php echo esc_url($profile_url); ?>">
                    <span class="screen-reader-text"><?php esc_html_e('Profil', 'chassesautresor-com'); ?></span>
                    <?php
                    if (function_exists('get_avatar')) {
                        echo get_avatar(
                            (int) $current_user->ID,
                            64,
                            '',
                            $display_name
                        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    ?>
                </a>
            <?php endif; ?>
        </div>
    <?php else : ?>
        <div class="app-topbar__meta">
            <?php
            if (function_exists('cta_shell_render_visitor_tools')) {
                cta_shell_render_visitor_tools();
            }
            ?>
            <a class="app-topbar__login" href="<?php echo esc_url($login_url); ?>">
                <?php esc_html_e('Connexion', 'chassesautresor-com'); ?>
            </a>
        </div>
    <?php endif; ?>
</header>
