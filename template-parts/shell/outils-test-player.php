<?php
/**
 * Tools tile: play as a test player, or restart their progress.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$test_players = function_exists('cat_get_test_players') ? cat_get_test_players() : [];
$test_notice = isset($_GET['joueur_test']) && is_string($_GET['joueur_test'])
    ? sanitize_key(wp_unslash($_GET['joueur_test']))
    : '';
?>
<div class="dashboard-card" id="outils-joueur-test">
    <div class="dashboard-card-header">
        <i class="fas fa-user-check" aria-hidden="true"></i>
        <h3><?php esc_html_e('Tester comme un joueur', 'chassesautresor-com'); ?></h3>
    </div>
    <div class="dashboard-card-content">
        <?php if ($test_notice === 'remis') : ?>
            <p class="stats-fixtures-status" role="status">
                <?php esc_html_e('Le compte de test repart de zéro.', 'chassesautresor-com'); ?>
            </p>
        <?php elseif ($test_notice === 'erreur') : ?>
            <p class="stats-fixtures-status" role="alert">
                <?php esc_html_e('L’opération a échoué. Réessayez.', 'chassesautresor-com'); ?>
            </p>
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
                    data-confirm="<?php
                    echo esc_attr(sprintf(
                        /* translators: %s: test player name. */
                        __(
                            'Remettre « %s » à zéro ? Ses énigmes, indices, tentatives et trophées seront effacés.',
                            'chassesautresor-com'
                        ),
                        $test_player['name']
                    ));
                    ?>"
                >
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo cat_test_player_form_fields('reset', $test_player['id']);
                    ?>
                    <button type="submit" class="bouton-secondaire">
                        <?php esc_html_e('Repartir de zéro', 'chassesautresor-com'); ?>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
