<?php
/**
 * Archives table: archived hunts the current player can still open.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

if (!function_exists('is_user_logged_in') || !is_user_logged_in()) {
    return;
}

$userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
$page = function_exists('cat_archives_requested_page') ? cat_archives_requested_page() : 1;
$view = function_exists('cat_archives_page_view')
    ? cat_archives_page_view($userId, $page)
    : ['items' => [], 'page' => 1, 'pages' => 1, 'total' => 0];
$items = $view['items'] ?? [];
?>
<?php if ($items === []) : ?>
    <p class="app-placeholder__note">
        <?php esc_html_e('Aucune chasse archivée.', 'chassesautresor-com'); ?>
    </p>
<?php else : ?>
    <div class="stats-table-wrapper">
        <table class="stats-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Chasse', 'chassesautresor-com'); ?></th>
                    <th><?php esc_html_e('Accès', 'chassesautresor-com'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $hunt) : ?>
                    <?php
                    $url = (string) ($hunt['url'] ?? '');
                    $title = (string) ($hunt['title'] ?? '');
                    ?>
                    <tr>
                        <td>
                            <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a>
                        </td>
                        <td>
                            <a href="<?php echo esc_url($url); ?>">
                                <?php esc_html_e('Accéder', 'chassesautresor-com'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    if (function_exists('cta_render_pager')) {
        echo cta_render_pager(
            (int) ($view['page'] ?? 1),
            (int) ($view['pages'] ?? 1),
            'archives-pager'
        );
    }
    ?>
<?php endif; ?>
