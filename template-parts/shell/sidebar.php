<?php
/**
 * Left navigation of the shell.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$items = function_exists('myaccount_get_sidebar_nav_items')
    ? myaccount_get_sidebar_nav_items(wp_get_current_user())
    : [];
$primary = [];
$personal = [];

foreach ($items as $item) {
    if (($item['group'] ?? '') === 'personal') {
        $personal[] = $item;
        continue;
    }
    $primary[] = $item;
}

$render_link = static function (array $item): void {
    $classes = 'app-nav__link';
    if (!empty($item['active'])) {
        $classes .= ' is-active';
    }
    if (!empty($item['section'])) {
        $classes .= ' is-section';
    }
    $iconName = (string) ($item['icon'] ?? '');
    $icon = function_exists('cta_shell_icon') ? cta_shell_icon($iconName) : '';
    echo '<a class="' . esc_attr($classes) . '" href="' . esc_url((string) $item['url']) . '"';
    if (!empty($item['current'])) {
        echo ' aria-current="page"';
    }
    if (($item['key'] ?? '') === 'avis-joueur') {
        echo ' data-hunt-review-open';
    }
    echo '>';
    echo '<span class="app-nav__icon app-nav__icon--' . esc_attr($iconName) . '" aria-hidden="true">';
    if ($iconName === 'site' && function_exists('get_stylesheet_directory_uri')) {
        echo '<img src="' . esc_url(get_stylesheet_directory_uri() . '/assets/images/balezes/icon-192.png') . '" alt="">';
    } else {
        echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    echo '</span>';
    echo '<span class="app-nav__label">' . esc_html((string) $item['label']) . '</span>';
    $badge = (int) ($item['badge'] ?? 0);
    if ($badge > 0) {
        $badgeLabel = (string) ($item['badge_label'] ?? '');
        if ($badgeLabel === '') {
            $badgeLabel = sprintf(
                _n('%d notification non lue', '%d notifications non lues', $badge, 'chassesautresor-com'),
                $badge
            );
        }
        echo '<span class="app-nav__badge" aria-label="' . esc_attr($badgeLabel) . '">';
        echo esc_html($badge > 99 ? '99+' : (string) $badge) . '</span>';
    }
    echo '</a>';
};
?>
<aside id="app-sidebar" class="app-sidebar" aria-label="<?php esc_attr_e('Navigation', 'chassesautresor-com'); ?>">
    <nav class="app-nav" aria-label="<?php esc_attr_e('Navigation principale', 'chassesautresor-com'); ?>">
        <?php foreach ($primary as $item) : ?>
            <?php $render_link($item); ?>
            <?php
            if (($item['key'] ?? '') === 'outils' && function_exists('cta_shell_render_outils_submenu')) {
                cta_shell_render_outils_submenu();
            }
            ?>
        <?php endforeach; ?>
    </nav>
    <div class="app-sidebar__foot">
        <?php
        if (function_exists('cta_shell_render_theme_switch')) {
            cta_shell_render_theme_switch();
        }
        ?>
        <?php if ($personal !== []) : ?>
            <nav class="app-personal" aria-label="<?php esc_attr_e('Espace personnel', 'chassesautresor-com'); ?>">
                <?php foreach ($personal as $item) : ?>
                    <?php $render_link($item); ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</aside>
