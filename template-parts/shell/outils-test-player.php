<?php
/**
 * Tools tile: play as a test player, or restart their progress.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$test_players = function_exists('cat_get_test_players') ? cat_get_test_players() : [];
$test_notice = function_exists('cat_test_player_notice') ? cat_test_player_notice() : '';
?>
<div class="dashboard-card" id="outils-joueur-test">
    <div class="dashboard-card-header">
        <i class="fas fa-user-check" aria-hidden="true"></i>
        <h3><?php esc_html_e('Tester comme un joueur', 'chassesautresor-com'); ?></h3>
    </div>
    <div class="dashboard-card-content">
        <?php if ($test_notice !== '') : ?>
            <p class="stats-fixtures-status" role="status"><?php echo esc_html($test_notice); ?></p>
        <?php endif; ?>
        <p>
            <?php
            esc_html_e(
                'Vous voyez le site avec un compte de joueur, sans mot de passe. '
                . 'Un bandeau permet de revenir à votre compte.',
                'chassesautresor-com'
            );
            ?>
        </p>
        <?php if ($test_players === []) : ?>
            <p><?php esc_html_e('Aucun compte de test n’est disponible.', 'chassesautresor-com'); ?></p>
        <?php endif; ?>
        <?php foreach ($test_players as $test_player) : ?>
            <?php $test_reset = cat_test_player_reset_texts($test_player['name'], $test_player['buyer']); ?>
            <div class="test-player-row">
                <strong class="test-player-row__name"><?php echo esc_html($test_player['name']); ?></strong>
                <form method="post" action="<?php echo esc_url(home_url('/')); ?>" data-test-player-form>
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo cat_test_player_form_fields('play', $test_player['id']);
                    ?>
                    <button type="submit" class="bouton-primaire">
                        <?php esc_html_e('Jouer', 'chassesautresor-com'); ?>
                    </button>
                </form>
                <form
                    method="post"
                    action="<?php echo esc_url(home_url('/')); ?>"
                    data-test-player-form
                    data-confirm="<?php echo esc_attr($test_reset['confirm']); ?>"
                >
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo cat_test_player_form_fields('reset', $test_player['id']);
                    ?>
                    <button type="submit" class="bouton-secondaire">
                        <?php echo esc_html($test_reset['button']); ?>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
