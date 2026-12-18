<?php
/**
 * Tools moved off the home pages for organizers and administrators.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$is_admin = function_exists('cta_shell_user_is_administrator') && cta_shell_user_is_administrator();
$hunt_id = function_exists('cat_get_managed_hunt_id_for_user')
    ? (int) cat_get_managed_hunt_id_for_user()
    : 0;
$is_organizer = function_exists('current_user_can') && (
    current_user_can('organisateur') || current_user_can('organisateur_creation')
);
$can_reset = $is_admin || (
    $is_organizer
    && function_exists('cat_is_demo_mode')
    && cat_is_demo_mode()
    && function_exists('is_user_logged_in')
    && is_user_logged_in()
);
$can_seed = function_exists('cat_user_can_seed_statistics') && cat_user_can_seed_statistics($hunt_id);
$can_reset_riddle = function_exists('cat_user_can_reset_riddle_statistics')
    && cat_user_can_reset_riddle_statistics($hunt_id);
$riddle_reset_catalog = $can_reset_riddle && function_exists('cat_riddle_statistics_reset_catalog')
    ? cat_riddle_statistics_reset_catalog($hunt_id)
    : [];
$fixture_total = class_exists(ChassesAuTresor\Core\Admin\StatisticsFixtureService::class)
    ? ChassesAuTresor\Core\Admin\StatisticsFixtureService::PLAYER_COUNT
    : 48;

$protection = '';
if ($is_admin && class_exists(ChassesAuTresor\Core\Messages\AccountToolsRenderer::class)) {
    $tools_renderer = new ChassesAuTresor\Core\Messages\AccountToolsRenderer();
    $protection = $tools_renderer->renderProtectionCard();
}
?>
<div class="myaccount-layout">
    <div class="myaccount-main">
        <div class="dashboard-grid">
            <?php
            if (function_exists('cat_render_hunt_lifecycle_switch')) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo cat_render_hunt_lifecycle_switch($hunt_id);
            }
            if (function_exists('cta_shell_render_organizer_edit_card')) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo cta_shell_render_organizer_edit_card();
            }
            if ($can_reset) :
                ?>
                <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <i class="fas fa-undo" aria-hidden="true"></i>
                        <h3><?php esc_html_e('Reset stats', 'chassesautresor-com'); ?></h3>
                    </div>
                    <div class="dashboard-card-content">
                        <button type="button" class="btn-danger" data-reset-stats>
                            <?php esc_html_e('Effacer', 'chassesautresor-com'); ?>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($can_reset_riddle) : ?>
                <div class="dashboard-card" data-riddle-reset>
                    <div class="dashboard-card-header">
                        <i class="fas fa-undo" aria-hidden="true"></i>
                        <h3><?php esc_html_e('Réinitialiser une énigme', 'chassesautresor-com'); ?></h3>
                    </div>
                    <div class="dashboard-card-content">
                        <p>
                            <?php
                            esc_html_e(
                                'Efface cette énigme, ses indices, et les énigmes qui en dépendent.',
                                'chassesautresor-com'
                            );
                            echo ' ';
                            esc_html_e(
                                'Les joueurs restent engagés dans la chasse.',
                                'chassesautresor-com'
                            );
                            ?>
                        </p>
                        <?php if ($riddle_reset_catalog === []) : ?>
                            <p><?php esc_html_e('Cette chasse n’a pas encore d’énigme.', 'chassesautresor-com'); ?></p>
                        <?php else : ?>
                            <label for="cat-riddle-reset-select">
                                <?php esc_html_e('Énigme', 'chassesautresor-com'); ?>
                            </label>
                            <select id="cat-riddle-reset-select" data-riddle-reset-select>
                                <option value="">
                                    <?php esc_html_e('Choisir une énigme', 'chassesautresor-com'); ?>
                                </option>
                                <?php foreach ($riddle_reset_catalog as $riddle) : ?>
                                    <option
                                        value="<?php echo esc_attr((string) $riddle['id']); ?>"
                                        data-title="<?php echo esc_attr($riddle['title']); ?>"
                                        data-dependents="<?php echo esc_attr(implode('|', $riddle['dependents'])); ?>"
                                    >
                                        <?php echo esc_html($riddle['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn-danger" data-riddle-reset-submit disabled>
                                <?php esc_html_e('Réinitialiser', 'chassesautresor-com'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($can_seed) : ?>
                <div class="dashboard-card" data-stats-fixtures>
                    <div class="dashboard-card-header">
                        <i class="fas fa-users" aria-hidden="true"></i>
                        <h3><?php esc_html_e('Joueurs de test', 'chassesautresor-com'); ?></h3>
                    </div>
                    <div class="dashboard-card-content">
                        <p>
                            <?php
                            echo esc_html(sprintf(
                                /* translators: %d: player count. */
                                __(
                                    'Crée %d comptes fictifs et remplit les statistiques.',
                                    'chassesautresor-com'
                                ),
                                $fixture_total
                            ));
                            ?>
                        </p>
                        <button type="button" class="bouton-primaire" data-stats-fixtures-action="seed">
                            <?php esc_html_e('Générer', 'chassesautresor-com'); ?>
                        </button>
                        <button type="button" class="bouton-secondaire" data-stats-fixtures-action="purge">
                            <?php esc_html_e('Retirer', 'chassesautresor-com'); ?>
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($protection !== '') : ?>
                <?php echo $protection; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endif; ?>
            <?php
            if ($is_admin && function_exists('cta_shell_render_hunt_sphere_switch')) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo cta_shell_render_hunt_sphere_switch();
            }
            if ($is_admin) {
                myaccount_render_dashboard_placeholder(
                    __('Points', 'chassesautresor-com'),
                    __(
                        'Inactif pour le moment. Réactivable plus tard via Expérience du site.',
                        'chassesautresor-com'
                    )
                );
                myaccount_render_dashboard_placeholder(
                    __('Taux de conversion', 'chassesautresor-com'),
                    __('Inactif pour le moment.', 'chassesautresor-com')
                );
                myaccount_render_dashboard_placeholder(
                    __('ACF', 'chassesautresor-com'),
                    __('Inactif pour le moment.', 'chassesautresor-com')
                );
            }
            ?>
        </div>
    </div>
</div>
