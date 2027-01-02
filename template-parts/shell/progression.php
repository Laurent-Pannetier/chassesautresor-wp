<?php
/**
 * Progression page: statistics moved off the home pages.
 *
 * Players see their own hunt progress. Organizers see participation,
 * attempt yield and the step drop-off. The figures stay in the Core renderer.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$logged_in = function_exists('is_user_logged_in') && is_user_logged_in();
if (!$logged_in) {
    echo '<p class="app-placeholder__note">';
    esc_html_e('Connectez-vous pour consulter votre progression.', 'chassesautresor-com');
    echo '</p>';
    return;
}

$is_player = function_exists('myaccount_user_is_player') && myaccount_user_is_player();
if ($is_player) {
    if (function_exists('cta_shell_render_team_stats')) {
        cta_shell_render_team_stats();
    }
    return;
}

$hunt_id = function_exists('cat_get_managed_hunt_id_for_user')
    ? (int) cat_get_managed_hunt_id_for_user()
    : 0;
$main_hunt_id = $hunt_id;
$demo_hunt_id = class_exists(\ChassesAuTresor\Core\Demo\DemoHunt::class)
    ? \ChassesAuTresor\Core\Demo\DemoHunt::id()
    : 0;
$requested_hunt = 0;
if (isset($_GET['chasse'])) {
    $requested_hunt = (int) wp_unslash($_GET['chasse']);
}
if ($requested_hunt > 0) {
    $viewer_id = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    $can_manage = isset($GLOBALS['wpdb'])
        && (new \ChassesAuTresor\Core\Progress\HuntStatisticsApplicationService(
            \ChassesAuTresor\Core\Support\CoreServiceFactory::huntStatistics($GLOBALS['wpdb']),
            \ChassesAuTresor\Core\Support\CoreServiceFactory::huntEngagement($GLOBALS['wpdb'])
        ))->canManage($viewer_id, $requested_hunt);
    if (!$can_manage) {
        echo '<p class="app-placeholder__note">';
        esc_html_e('Accès refusé.', 'chassesautresor-com');
        echo '</p>';
        return;
    }
    $hunt_id = $requested_hunt;
}
$is_admin = function_exists('cta_shell_user_is_administrator') && cta_shell_user_is_administrator();
$intro = $is_admin
    ? __('Indicateurs par énigme pour suivre la participation.', 'chassesautresor-com')
    : __('Vue détaillée de la participation à votre chasse.', 'chassesautresor-com');
$period = 'total';
if (isset($_GET['periode'])) {
    $requested_period = (string) $_GET['periode'];
    if (function_exists('wp_unslash')) {
        $requested_period = (string) wp_unslash($requested_period);
    }
    $requested_period = function_exists('sanitize_key')
        ? sanitize_key($requested_period)
        : strtolower($requested_period);
    if (in_array($requested_period, ['jour', 'semaine', 'mois', 'total'], true)) {
        $period = $requested_period;
    }
}
$page_url = function_exists('cta_shell_location_url') ? cta_shell_location_url('progression') : '';
if ($hunt_id > 0 && function_exists('add_query_arg')) {
    $page_url = (string) add_query_arg('chasse', $hunt_id, $page_url);
}
// The free prologue has its own figures, apart from those of the hunt.
$hunt_choices = [];
if ($main_hunt_id > 0 && $demo_hunt_id > 0 && $demo_hunt_id !== $main_hunt_id && utilisateur_peut_voir_panneau($demo_hunt_id)) {
    $hunt_choices = [
        $main_hunt_id => (string) get_the_title($main_hunt_id),
        $demo_hunt_id => __('Prologue', 'chassesautresor-com'),
    ];
}
?>
<?php if ($hunt_choices !== []) : ?>
    <nav class="progression-hunts" aria-label="<?php esc_attr_e('Chasse affichée', 'chassesautresor-com'); ?>">
        <?php foreach ($hunt_choices as $choice_id => $choice_title) : ?>
            <a
                class="progression-hunts__link"
                href="<?php echo esc_url(add_query_arg(['chasse' => $choice_id, 'periode' => $period], $page_url)); ?>"
                <?php echo $choice_id === $hunt_id ? 'aria-current="page"' : ''; ?>
            ><?php echo esc_html($choice_title); ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
<p class="progression-intro"><?php echo esc_html($intro); ?></p>
<?php
if ($demo_hunt_id > 0 && $hunt_id === $demo_hunt_id && class_exists(\ChassesAuTresor\Core\Demo\DemoGuestCounter::class)) :
    $guests = (new \ChassesAuTresor\Core\Demo\DemoGuestCounter(
        new \ChassesAuTresor\Core\Audience\AudienceRepository($GLOBALS['wpdb'])
    ))->totals($period);
    $guest_rows = [
        [$guests['started'], _n('a commencé', 'ont commencé', $guests['started'], 'chassesautresor-com')],
        [$guests['found'], _n('a trouvé la 1re énigme', 'ont trouvé la 1re énigme', $guests['found'], 'chassesautresor-com')],
        [$guests['joined'], _n('a ensuite créé un compte', 'ont ensuite créé un compte', $guests['joined'], 'chassesautresor-com')],
    ];
    ?>
    <section class="progression-guests" aria-labelledby="progression-guests-title">
        <h2 id="progression-guests-title"><?php esc_html_e('Visiteurs sans compte', 'chassesautresor-com'); ?></h2>
        <ul>
            <?php foreach ($guest_rows as [$guest_count, $guest_label]) : ?>
                <li><strong><?php echo esc_html(number_format_i18n($guest_count)); ?></strong> <?php echo esc_html($guest_label); ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="progression-note"><?php esc_html_e('Totaux approximatifs, comptés depuis l’ouverture du prologue à tous. Une même personne sur deux appareils compte deux fois.', 'chassesautresor-com'); ?></p>
    </section>
<?php endif; ?>
<?php
$dashboard_provider = static function (int $hunt_id, string $period): array {
    return (new ChassesAuTresor\Core\Progress\OrganizerProgressionApplicationService())
        ->build($hunt_id, $period);
};
$stats_renderer = new ChassesAuTresor\Core\Messages\AccountHuntRiddleStatisticsRenderer(
    null,
    $dashboard_provider
);
$activity_ajax = [
    'url' => function_exists('admin_url') ? admin_url('admin-ajax.php') : '',
    'nonce' => function_exists('wp_create_nonce')
        ? wp_create_nonce('cat_organizer_riddle_activity')
        : '',
];
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo $stats_renderer->render($hunt_id, $period, $page_url, $activity_ajax);
