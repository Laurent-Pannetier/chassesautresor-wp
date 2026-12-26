<?php
/**
 * Banner and script of the "play as a test player" tool.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

/**
 * Keep the way back visible on every page while playing as a test player.
 */
function cta_render_test_player_banner(): void
{
    $name = function_exists('cat_current_test_player_name') ? cat_current_test_player_name() : '';
    if ($name === '') {
        return;
    }
    ?>
    <div class="test-player-banner" role="region"
        aria-label="<?php esc_attr_e('Compte de test', 'chassesautresor-com'); ?>">
        <p class="test-player-banner__text">
            <?php
            echo esc_html(sprintf(
                /* translators: %s: test player name. */
                __('Vous jouez en tant que %s', 'chassesautresor-com'),
                $name
            ));
            ?>
        </p>
        <form method="post" action="<?php echo esc_url(home_url('/')); ?>">
            <?php
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo cat_test_player_form_fields('return');
            ?>
            <button type="submit" class="test-player-banner__button">
                <?php esc_html_e('Revenir à mon compte', 'chassesautresor-com'); ?>
            </button>
        </form>
    </div>
    <?php
}
add_action('wp_footer', 'cta_render_test_player_banner', 5);

/**
 * Load the confirmation script on the tools page only.
 */
function cta_enqueue_test_player_script(): void
{
    if (
        !function_exists('cta_shell_request_slug')
        || cta_shell_request_slug() !== 'outils'
        || !function_exists('cat_user_can_use_test_players')
        || !cat_user_can_use_test_players()
    ) {
        return;
    }

    $path = get_stylesheet_directory() . '/assets/js/test-player-card.js';
    wp_enqueue_script(
        'test-player-card',
        get_stylesheet_directory_uri() . '/assets/js/test-player-card.js',
        [],
        (string) filemtime($path),
        true
    );
}
add_action('wp_enqueue_scripts', 'cta_enqueue_test_player_script');
