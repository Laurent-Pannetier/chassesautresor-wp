<?php
/**
 * Tools moved off the home pages for organizers and administrators.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$is_admin = function_exists('cta_shell_user_is_administrator') && cta_shell_user_is_administrator();
$is_organizer = function_exists('current_user_can') && (
    current_user_can('organisateur') || current_user_can('organisateur_creation')
);
$is_development = function_exists('cat_is_development_mode') && cat_is_development_mode();
$can_create_hunt = ($is_admin || $is_organizer)
    && function_exists('cat_allows_multiple_hunt_drafts')
    && cat_allows_multiple_hunt_drafts();
$can_compose_home = $can_create_hunt;
$composition = $can_compose_home && class_exists(ChassesAuTresor\Core\Site\SiteHomeCompositionService::class)
    ? new ChassesAuTresor\Core\Site\SiteHomeCompositionService()
    : null;
$managed_hunt_ids = $composition instanceof ChassesAuTresor\Core\Site\SiteHomeCompositionService
    ? $composition->manageableHuntIds((int) get_current_user_id())
    : [];
$editorial_text = $composition instanceof ChassesAuTresor\Core\Site\SiteHomeCompositionService
    ? $composition->editorialText()
    : '';
$organizer_id = function_exists('cta_shell_editable_organizer_id')
    ? cta_shell_editable_organizer_id()
    : 0;
$organizer_edit_url = $organizer_id > 0 && function_exists('cta_shell_edition_url')
    ? cta_shell_edition_url('organisateur', $organizer_id, 'parametres')
    : '';
$settings = function_exists('cat_get_site_experience_settings')
    ? cat_get_site_experience_settings()
    : [];
$can_reset = $is_development
    && class_exists(ChassesAuTresor\Core\Site\SiteExperienceService::class)
    && (new ChassesAuTresor\Core\Site\SiteExperienceService())->canResetStatistics(
        $is_admin,
        function_exists('is_user_logged_in') && is_user_logged_in(),
        is_array($settings) ? $settings : [],
        $is_organizer
    );
$riddle_reset_hunts = [];
$riddle_reset_catalogs = [];
$fixture_hunt_ids = [];
if ($is_development) {
    foreach ($managed_hunt_ids as $managed_hunt_id) {
        $managed_hunt_id = (int) $managed_hunt_id;
        if (
            $managed_hunt_id > 0
            && function_exists('cat_user_can_reset_riddle_statistics')
            && cat_user_can_reset_riddle_statistics($managed_hunt_id)
        ) {
            $riddle_reset_hunts[] = $managed_hunt_id;
            $riddle_reset_catalogs[$managed_hunt_id] = function_exists('cat_riddle_statistics_reset_catalog')
                ? cat_riddle_statistics_reset_catalog($managed_hunt_id)
                : [];
        }
        if (
            $managed_hunt_id > 0
            && function_exists('cat_user_can_seed_statistics')
            && cat_user_can_seed_statistics($managed_hunt_id)
        ) {
            $fixture_hunt_ids[] = $managed_hunt_id;
        }
    }
}
$can_reset_riddle = $riddle_reset_hunts !== [];
$can_seed = $fixture_hunt_ids !== [];
$fixture_total = class_exists(ChassesAuTresor\Core\Admin\StatisticsFixtureService::class)
    ? ChassesAuTresor\Core\Admin\StatisticsFixtureService::PLAYER_COUNT
    : 48;

$can_test_player = function_exists('cat_user_can_use_test_players') && cat_user_can_use_test_players();

$show_development = $is_development && ($can_reset || $can_reset_riddle || $can_seed || $can_test_player);
$show_disabled = $is_admin;
?>
<div class="myaccount-layout">
    <div class="myaccount-main">
        <div class="outils-page-header">
            <h1 class="app-placeholder__title"><?php esc_html_e('Outils', 'chassesautresor-com'); ?></h1>
            <div class="outils-page-header__actions">
                <?php if ($can_create_hunt) : ?>
                    <a class="bouton-primaire" href="<?php echo esc_url(home_url('/creer-chasse/')); ?>">
                        <i class="fas fa-plus" aria-hidden="true"></i>
                        <?php esc_html_e('Nouvelle chasse', 'chassesautresor-com'); ?>
                    </a>
                <?php endif; ?>
                <?php if ($organizer_edit_url !== '') : ?>
                    <a class="bouton-secondaire" href="<?php echo esc_url($organizer_edit_url); ?>">
                        <i class="fas fa-id-card" aria-hidden="true"></i>
                        <?php esc_html_e('Éditer l’organisateur', 'chassesautresor-com'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($show_development) : ?>
            <section class="outils-group" aria-labelledby="outils-group-development">
                <h2 id="outils-group-development" class="outils-group__title">
                    <?php esc_html_e('Développement', 'chassesautresor-com'); ?>
                </h2>
                <div class="dashboard-grid">
                    <?php
                    if ($can_test_player) {
                        get_template_part('template-parts/shell/outils-test-player');
                    }
                    ?>
                    <?php if ($can_reset_riddle) : ?>
                        <div class="dashboard-card" data-riddle-reset>
                            <div class="dashboard-card-header">
                                <i class="fas fa-undo" aria-hidden="true"></i>
                                <h3><?php esc_html_e('Réinitialisation', 'chassesautresor-com'); ?></h3>
                            </div>
                            <div class="dashboard-card-content">
                                    <p>
                                        <?php
                                        esc_html_e(
                                            'Choisissez une chasse, puis une énigme. '
                                            . 'Cela efface cette énigme, ses indices, '
                                            . 'et les énigmes qui en dépendent.',
                                            'chassesautresor-com'
                                        );
                                        echo ' ';
                                        esc_html_e(
                                            'Les joueurs restent engagés dans la chasse.',
                                            'chassesautresor-com'
                                        );
                                        ?>
                                    </p>
                                    <label for="cat-riddle-reset-hunt">
                                        <?php esc_html_e('Chasse', 'chassesautresor-com'); ?>
                                    </label>
                                    <select id="cat-riddle-reset-hunt" data-riddle-reset-hunt>
                                        <option value="">
                                            <?php esc_html_e('Choisir une chasse', 'chassesautresor-com'); ?>
                                        </option>
                                        <?php foreach ($riddle_reset_hunts as $reset_hunt_id) : ?>
                                            <option
                                                value="<?php echo esc_attr((string) $reset_hunt_id); ?>"
                                                <?php selected(count($riddle_reset_hunts) === 1); ?>
                                            >
                                                <?php echo esc_html(get_the_title($reset_hunt_id)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="cat-riddle-reset-select">
                                        <?php esc_html_e('Énigme', 'chassesautresor-com'); ?>
                                    </label>
                                    <select id="cat-riddle-reset-select" data-riddle-reset-select disabled>
                                        <option value="">
                                            <?php esc_html_e('Choisir une énigme', 'chassesautresor-com'); ?>
                                        </option>
                                    </select>
                                    <p data-riddle-reset-empty hidden>
                                        <?php esc_html_e(
                                            'Cette chasse n’a pas encore d’énigme.',
                                            'chassesautresor-com'
                                        ); ?>
                                    </p>
                                    <button type="button" class="btn-danger" data-riddle-reset-submit disabled>
                                        <?php esc_html_e('Réinitialiser', 'chassesautresor-com'); ?>
                                    </button>
                                    <script type="application/json" data-riddle-reset-catalogs>
                                        <?php
                                        echo wp_json_encode(
                                            $riddle_reset_catalogs,
                                            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                                        );
                                        ?>
                                    </script>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($can_reset) : ?>
                        <div class="dashboard-card outils-reset-all" data-reset-stats-card>
                            <div class="dashboard-card-header">
                                <i class="fas fa-undo" aria-hidden="true"></i>
                                <h3><?php esc_html_e('Tout réinitialiser', 'chassesautresor-com'); ?></h3>
                            </div>
                            <div class="dashboard-card-content">
                                <p>
                                    <?php
                                    esc_html_e(
                                        'Efface pour tous les joueurs et toutes les chasses : '
                                        . 'participations, progression, gagnants, trophées, points, '
                                        . 'notifications et avis. Cette action est définitive.',
                                        'chassesautresor-com'
                                    );
                                    ?>
                                </p>
                                <button type="button" class="btn-danger" data-reset-stats>
                                    <?php esc_html_e('Tout réinitialiser', 'chassesautresor-com'); ?>
                                </button>
                            </div>
                        </div>
                        <dialog
                            class="outils-reset-dialog"
                            id="outils-reset-dialog"
                            aria-labelledby="outils-reset-title"
                        >
                            <div class="outils-reset-dialog__panel">
                                <h3 id="outils-reset-title">
                                    <?php esc_html_e('Tout réinitialiser', 'chassesautresor-com'); ?>
                                </h3>
                                <p>
                                    <?php
                                    esc_html_e(
                                        'Efface pour tous les joueurs et toutes les chasses : '
                                        . 'participations, progression, gagnants, trophées, points, '
                                        . 'notifications et avis. Cette action est définitive.',
                                        'chassesautresor-com'
                                    );
                                    ?>
                                </p>
                                <label for="outils-reset-word">
                                    <?php esc_html_e('Tapez EFFACER pour confirmer.', 'chassesautresor-com'); ?>
                                </label>
                                <input id="outils-reset-word" type="text" data-reset-stats-word autocomplete="off">
                                <div class="outils-reset-dialog__actions">
                                    <button type="button" class="btn-danger" data-reset-stats-confirm disabled>
                                        <?php esc_html_e('Tout réinitialiser', 'chassesautresor-com'); ?>
                                    </button>
                                    <button type="button" class="bouton-texte" data-reset-stats-cancel>
                                        <?php esc_html_e('Annuler', 'chassesautresor-com'); ?>
                                    </button>
                                </div>
                            </div>
                        </dialog>
                    <?php endif; ?>
                    <?php if ($can_seed) : ?>
                        <?php
                        $fixture_present = function_exists('cat_count_statistics_fixtures')
                            ? cat_count_statistics_fixtures()
                            : 0;
                        ?>
                        <div
                            class="dashboard-card"
                            data-stats-fixtures
                            data-stats-fixtures-count="<?php echo esc_attr((string) $fixture_present); ?>"
                        >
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
                                <?php
                                $fixture_minutes = class_exists(
                                    ChassesAuTresor\Core\Admin\StatisticsFixtureLifetime::class
                                )
                                    ? (int) (
                                        ChassesAuTresor\Core\Admin\StatisticsFixtureLifetime::SECONDS / 60
                                    )
                                    : 30;
                                $fixture_expires = function_exists('cat_stats_fixtures_expires_at')
                                    ? cat_stats_fixtures_expires_at()
                                    : 0;
                                $fixture_clock = $fixture_expires > time() && function_exists('wp_date')
                                    ? wp_date('H:i', $fixture_expires)
                                    : '';
                                ?>
                                <p class="stats-fixtures-status" data-stats-fixtures-status>
                                    <?php
                                    if ($fixture_present > 0) {
                                        echo esc_html(sprintf(
                                            /* translators: %d: fixture players currently stored. */
                                            _n(
                                                '%d joueur de test est en place. Vous pouvez le retirer.',
                                                '%d joueurs de test sont en place. Vous pouvez les retirer.',
                                                $fixture_present,
                                                'chassesautresor-com'
                                            ),
                                            $fixture_present
                                        ));
                                    } else {
                                        esc_html_e(
                                            'Aucun joueur de test n’est en place. Vous pouvez en ajouter.',
                                            'chassesautresor-com'
                                        );
                                    }
                                    ?>
                                </p>
                                <p
                                    class="stats-fixtures-timer"
                                    data-stats-fixtures-timer
                                    data-expires="<?php echo esc_attr((string) max(0, $fixture_expires)); ?>"
                                    data-clock="<?php echo esc_attr($fixture_clock); ?>"
                                >
                                    <?php
                                    if ($fixture_present > 0 && $fixture_clock !== '') {
                                        $fixture_left = max(0, $fixture_expires - time());
                                        echo esc_html(sprintf(
                                            /* translators: 1: remaining minutes and seconds, 2: local removal time. */
                                            __('Retrait automatique dans %1$s, à %2$s.', 'chassesautresor-com'),
                                            sprintf('%d:%02d', intdiv($fixture_left, 60), $fixture_left % 60),
                                            $fixture_clock
                                        ));
                                    } elseif ($fixture_present > 0) {
                                        echo esc_html(sprintf(
                                            /* translators: %d: minutes before fixture players are removed. */
                                            __(
                                                'Ils seront retirés automatiquement au bout de %d minutes.',
                                                'chassesautresor-com'
                                            ),
                                            $fixture_minutes
                                        ));
                                    } else {
                                        echo esc_html(sprintf(
                                            /* translators: %d: minutes before fixture players are removed. */
                                            __(
                                                'Après création, ils sont retirés '
                                                . 'automatiquement au bout de %d minutes.',
                                                'chassesautresor-com'
                                            ),
                                            $fixture_minutes
                                        ));
                                    }
                                    ?>
                                </p>
                                <label for="cat-stats-fixtures-hunt">
                                    <?php esc_html_e('Chasse', 'chassesautresor-com'); ?>
                                </label>
                                <select id="cat-stats-fixtures-hunt" data-stats-fixtures-hunt>
                                    <option value="">
                                        <?php esc_html_e('Choisir une chasse', 'chassesautresor-com'); ?>
                                    </option>
                                    <?php foreach ($fixture_hunt_ids as $fixture_hunt_id) : ?>
                                        <option
                                            value="<?php echo esc_attr((string) $fixture_hunt_id); ?>"
                                            <?php selected(count($fixture_hunt_ids) === 1); ?>
                                        >
                                            <?php echo esc_html(get_the_title($fixture_hunt_id)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button
                                    type="button"
                                    class="bouton-primaire"
                                    data-stats-fixtures-action="seed"
                                    disabled
                                >
                                    <?php esc_html_e('Générer', 'chassesautresor-com'); ?>
                                </button>
                                <button
                                    type="button"
                                    class="bouton-secondaire"
                                    data-stats-fixtures-action="purge"
                                    disabled
                                >
                                    <?php esc_html_e('Retirer', 'chassesautresor-com'); ?>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
        <?php
        $home_notice = isset($_GET['accueil'])
            ? sanitize_key((string) wp_unslash($_GET['accueil']))
            : '';
        $home_reason = isset($_GET['motif'])
            ? sanitize_text_field((string) wp_unslash($_GET['motif']))
            : '';
        $home_refused = $home_notice === 'refuse' && $home_reason !== '';
        $displayed_hunt_id = function_exists('cat_get_displayed_home_hunt_id')
            ? cat_get_displayed_home_hunt_id()
            : 0;
        $displayed_hunt_title = $displayed_hunt_id > 0 ? (string) get_the_title($displayed_hunt_id) : '';
        $home_summary = function_exists('cta_outils_home_composition_summary')
            ? cta_outils_home_composition_summary($displayed_hunt_title, (string) $editorial_text)
            : '';
        ?>
        <?php if ($can_compose_home) : ?>
            <details
                class="site-home-composition"
                data-site-home-composition-panel
                <?php echo $home_refused ? 'open' : ''; ?>
            >
                <summary class="site-home-composition__summary">
                    <span class="site-home-composition__title" id="site-home-composition-title">
                        <?php esc_html_e('Accueil du site', 'chassesautresor-com'); ?>
                    </span>
                    <span class="site-home-composition__state">
                        <?php echo esc_html($home_summary); ?>
                    </span>
                    <?php if ($home_notice === 'enregistre') : ?>
                        <span class="site-home-composition__status" role="status">
                            <?php esc_html_e('Accueil enregistré.', 'chassesautresor-com'); ?>
                        </span>
                    <?php endif; ?>
                    <span class="site-home-composition__toggle">
                        <span class="site-home-composition__toggle-closed">
                            <?php esc_html_e('Modifier', 'chassesautresor-com'); ?>
                        </span>
                        <span class="site-home-composition__toggle-open">
                            <?php esc_html_e('Fermer', 'chassesautresor-com'); ?>
                        </span>
                    </span>
                </summary>
                <form
                    method="post"
                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                    class="site-home-composition-form"
                    data-site-home-composition
                >
                    <input type="hidden" name="action" value="cat_save_site_home_composition">
                    <?php wp_nonce_field('cat_save_site_home_composition'); ?>
                    <?php if ($home_refused) : ?>
                        <p class="site-home-composition__status" role="status">
                            <?php echo esc_html($home_reason); ?>
                        </p>
                    <?php endif; ?>
                    <label for="site-home-editorial">
                        <?php esc_html_e('Texte de présentation du site', 'chassesautresor-com'); ?>
                    </label>
                    <textarea
                        id="site-home-editorial"
                        name="editorial"
                        rows="3"
                        aria-describedby="site-home-editorial-help"
                    ><?php echo esc_textarea($editorial_text); ?></textarea>
                    <p id="site-home-editorial-help" class="site-home-composition__help">
                        <?php
                        esc_html_e(
                            'Affiché sur l’accueil, après la présentation du trésor. '
                            . 'Laissez vide pour reprendre le contenu de la page d’accueil.',
                            'chassesautresor-com'
                        );
                        ?>
                    </p>
                    <?php if ($managed_hunt_ids === []) : ?>
                        <p><?php esc_html_e('Aucune chasse à placer pour le moment.', 'chassesautresor-com'); ?></p>
                    <?php elseif (count($managed_hunt_ids) > 1) : ?>
                        <table class="site-home-composition-table">
                            <thead>
                                <tr>
                                    <th scope="col"><?php esc_html_e('Chasse', 'chassesautresor-com'); ?></th>
                                    <th scope="col"><?php esc_html_e('Mise en avant', 'chassesautresor-com'); ?></th>
                                    <th scope="col"><?php esc_html_e('En tête', 'chassesautresor-com'); ?></th>
                                    <th scope="col"><?php esc_html_e('Rang', 'chassesautresor-com'); ?></th>
                                    <th scope="col"><?php esc_html_e('Archive', 'chassesautresor-com'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($managed_hunt_ids as $managed_hunt_id) : ?>
                                    <?php
                                    $managed_hunt_id = (int) $managed_hunt_id;
                                    $is_featured = function_exists('cat_hunt_is_treated_as_featured')
                                        && cat_hunt_is_treated_as_featured($managed_hunt_id);
                                    $is_head = $is_featured
                                        || (
                                            function_exists('cat_hunt_is_head')
                                            && cat_hunt_is_head($managed_hunt_id)
                                        );
                                    $is_archived = function_exists('cat_hunt_is_archived')
                                        && cat_hunt_is_archived($managed_hunt_id);
                                    $head_order = function_exists('cat_hunt_head_order')
                                        ? cat_hunt_head_order($managed_hunt_id)
                                        : 0;
                                    $hunt_status = function_exists('get_post_status')
                                        ? (string) get_post_status($managed_hunt_id)
                                        : '';
                                    $is_draft = in_array($hunt_status, ['draft', 'private', 'pending'], true);
                                    $hunt_title = get_the_title($managed_hunt_id);
                                    ?>
                                    <tr>
                                        <th scope="row" class="site-home-composition-list__title">
                                            <?php echo esc_html($hunt_title); ?>
                                            <?php if ($is_draft) : ?>
                                                <span class="site-home-composition-list__draft">
                                                    <?php esc_html_e('Brouillon', 'chassesautresor-com'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </th>
                                        <td>
                                            <label>
                                                <input
                                                    type="radio"
                                                    name="featured_hunt_id"
                                                    value="<?php echo esc_attr((string) $managed_hunt_id); ?>"
                                                    <?php checked($is_featured); ?>
                                                >
                                                <span>
                                                    <?php esc_html_e('Mise en avant', 'chassesautresor-com'); ?>
                                                </span>
                                            </label>
                                        </td>
                                        <td>
                                            <label>
                                                <input
                                                    type="checkbox"
                                                    name="head[<?php echo esc_attr((string) $managed_hunt_id); ?>]"
                                                    value="1"
                                                    <?php checked($is_head); ?>
                                                    <?php disabled($is_featured); ?>
                                                >
                                                <span><?php esc_html_e('En tête', 'chassesautresor-com'); ?></span>
                                            </label>
                                        </td>
                                        <td>
                                            <label>
                                                <span><?php esc_html_e('Rang', 'chassesautresor-com'); ?></span>
                                                <input
                                                    type="number"
                                                    min="0"
                                                    step="1"
                                                    name="head_order[<?php
                                                    echo esc_attr((string) $managed_hunt_id);
                                                    ?>]"
                                                    value="<?php echo esc_attr((string) $head_order); ?>"
                                                >
                                            </label>
                                        </td>
                                        <td>
                                            <label>
                                                <input
                                                    type="checkbox"
                                                    name="archive[<?php echo esc_attr((string) $managed_hunt_id); ?>]"
                                                    value="1"
                                                    <?php checked($is_archived); ?>
                                                    <?php disabled($is_featured); ?>
                                                >
                                                <span><?php esc_html_e('Archive', 'chassesautresor-com'); ?></span>
                                            </label>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                    <button type="submit" class="bouton-primaire" data-site-home-composition-save disabled>
                        <?php esc_html_e('Enregistrer l’accueil', 'chassesautresor-com'); ?>
                    </button>
                </form>
            </details>
        <?php endif; ?>
        <?php if ($show_disabled) : ?>
            <section class="outils-group" aria-labelledby="outils-group-disabled">
                <h2 id="outils-group-disabled" class="outils-group__title">
                    <?php esc_html_e('Désactivées', 'chassesautresor-com'); ?>
                </h2>
                <div class="dashboard-grid">
                    <?php
                    myaccount_render_dashboard_placeholder(
                        __('Points', 'chassesautresor-com'),
                        __(
                            'Inactif pour le moment. Réactivable plus tard via Expérience du site.',
                            'chassesautresor-com'
                        )
                    );
                    ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>
