<?php
/** Homepage strip for the team: switch to a test player, then come back to this page. */
defined('ABSPATH') || exit;

// Administrators and organizers only, while the site is closed to players.
$test_players = function_exists('cat_user_can_use_test_players') && cat_user_can_use_test_players()
    ? cat_get_test_players()
    : [];
if ($test_players === []) {
    return;
}
?>
<section class="site-home__vision" aria-labelledby="site-home-vision-title">
    <div class="conteneur site-home__vision-row">
        <div>
            <h2 id="site-home-vision-title">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                <?php esc_html_e('Vision joueur', 'chassesautresor-com'); ?>
            </h2>
            <p>
                <?php esc_html_e(
                    'Jouez le prologue avec un compte de test. Un bandeau permet de revenir à votre compte.',
                    'chassesautresor-com'
                ); ?>
            </p>
        </div>
        <div class="site-home__vision-accounts">
            <?php foreach ($test_players as $test_player) : ?>
                <form method="post" action="<?php echo esc_url(home_url('/')); ?>">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo cat_test_player_form_fields('play', $test_player['id']);
                    ?>
                    <button type="submit" class="site-home__demo-button site-home__vision-button">
                        <?php echo esc_html($test_player['name']); ?>
                    </button>
                </form>
            <?php endforeach; ?>
        </div>
    </div>
</section>
