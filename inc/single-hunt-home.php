<?php

defined('ABSPATH') || exit;

/**
 * Audience of the single-hunt homepage.
 *
 * Priority: administrator, organizer linked to the hunt, engaged player, presentation.
 */
function cat_single_hunt_home_audience(): string
{
    static $audience = null;
    if (is_string($audience)) {
        return $audience;
    }

    $audience = 'presentation';
    if (!function_exists('cat_is_single_hunt_mode') || !cat_is_single_hunt_mode()) {
        return $audience;
    }
    if (function_exists('is_front_page') && is_front_page()) {
        return $audience;
    }
    if (!is_user_logged_in()) {
        return $audience;
    }

    $user = wp_get_current_user();
    $roles = (array) $user->roles;
    if (in_array('administrator', $roles, true)) {
        $audience = 'admin';

        return $audience;
    }

    $userId = (int) $user->ID;
    $huntId = function_exists('cat_current_public_hunt_id')
        ? cat_current_public_hunt_id()
        : (function_exists('cat_get_primary_hunt_id') ? (int) cat_get_primary_hunt_id() : 0);
    $managesHunt = $huntId > 0
        && function_exists('utilisateur_est_organisateur_associe_a_chasse')
        && utilisateur_est_organisateur_associe_a_chasse($userId, $huntId);

    $organizerRoles = ['organisateur', 'organisateur_creation'];
    if (defined('ROLE_ORGANISATEUR')) {
        $organizerRoles[] = ROLE_ORGANISATEUR;
    }
    if (defined('ROLE_ORGANISATEUR_CREATION')) {
        $organizerRoles[] = ROLE_ORGANISATEUR_CREATION;
    }

    if ($managesHunt && array_intersect($organizerRoles, $roles)) {
        $audience = 'organisateur';

        return $audience;
    }

    if (
        $huntId > 0
        && function_exists('utilisateur_est_engage_dans_chasse')
        && utilisateur_est_engage_dans_chasse($userId, $huntId)
    ) {
        $audience = 'joueur';

        return $audience;
    }

    return $audience;
}

/**
 * Whether the current front page renders a role cockpit instead of the presentation.
 */
function cat_single_hunt_front_is_cockpit(): bool
{
    return cat_single_hunt_page_is_cockpit();
}

/**
 * A hunt page renders a role cockpit instead of the presentation.
 */
function cat_single_hunt_page_is_cockpit(): bool
{
    if (!function_exists('is_singular') || !is_singular('chasse')) {
        return false;
    }

    return cat_single_hunt_home_audience() !== 'presentation';
}

/**
 * The cockpit embeds image URLs signed for one viewer. Sharing that HTML
 * makes every sommaire vignette fail for the next visitor.
 */
function cat_single_hunt_cockpit_must_not_be_shared(bool $isCockpit): bool
{
    return $isCockpit;
}

/**
 * Keep the single-hunt cockpit out of shared caches.
 */
function cat_prevent_shared_cache_of_single_hunt_cockpit(): void
{
    if (!cat_single_hunt_cockpit_must_not_be_shared(cat_single_hunt_front_is_cockpit())) {
        return;
    }

    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    nocache_headers();
    do_action('litespeed_control_set_nocache', 'single hunt cockpit');
}
add_action('wp', 'cat_prevent_shared_cache_of_single_hunt_cockpit', 0);

/**
 * Recalculate a hunt before it is shown, so a manual winner announcement
 * does not leave a stale "terminée" status on screen.
 */
function cat_refresh_hunt_status_if_stale(int $huntId): void
{
    if ($huntId <= 0 || !class_exists(\ChassesAuTresor\Core\Progress\HuntStatusUpdater::class)) {
        return;
    }

    (new \ChassesAuTresor\Core\Progress\HuntStatusUpdater())->refreshIfStale($huntId);
}

/**
 * Capitalize the first letter of a status label, including accented letters.
 */
function cat_homepage_capitalize_label(string $label): string
{
    $label = trim($label);
    if ($label === '') {
        return '';
    }

    if (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
        return mb_strtoupper(mb_substr($label, 0, 1, 'UTF-8'), 'UTF-8')
            . mb_substr($label, 1, null, 'UTF-8');
    }

    return strtoupper(substr($label, 0, 1)) . substr($label, 1);
}

/**
 * Read a hunt date from ACF, then from post meta.
 */
function cat_homepage_hunt_raw_date(int $huntId, string $field): string
{
    if ($huntId <= 0 || $field === '') {
        return '';
    }

    if (function_exists('get_field')) {
        $value = get_field($field, $huntId);
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_scalar($value) && trim((string) $value) !== '') {
            return trim((string) $value);
        }
    }

    if (function_exists('get_post_meta')) {
        return trim((string) get_post_meta($huntId, $field, true));
    }

    return '';
}

/**
 * Convert a stored hunt date to a timestamp.
 *
 * @return int|false
 */
function cat_homepage_hunt_timestamp(string $raw)
{
    if ($raw === '') {
        return false;
    }

    if (function_exists('convertir_en_timestamp')) {
        return convertir_en_timestamp($raw);
    }

    return strtotime(str_replace('/', '-', $raw));
}

/**
 * Format a hunt start date. Midnight stays a date; any other hour keeps the time.
 */
function cat_homepage_format_start_date(string $raw): string
{
    $clock = cat_homepage_start_clock($raw);
    if ($clock === '') {
        return '';
    }
    $formatted = '';
    if ($clock !== '00:00' && function_exists('formater_date_heure')) {
        $formatted = formater_date_heure($raw);
    } elseif (function_exists('formater_date')) {
        $formatted = formater_date($raw);
    } else {
        $formatted = $raw;
    }

    $unspecified = function_exists('__')
        ? __('Non spécifiée', 'chassesautresor-com')
        : 'Non spécifiée';
    if ($formatted === '' || $formatted === $unspecified) {
        return '';
    }

    return $formatted;
}

/**
 * Wall clock of a stored hunt start, in the site timezone.
 *
 * Midnight stays a date-only label. The stored value is already a Paris clock,
 * so the hour is read from that clock rather than from a UTC timestamp.
 */
function cat_homepage_start_clock(string $raw): string
{
    if ($raw === '') {
        return '';
    }

    if (function_exists('convertir_en_datetime')) {
        $parsed = convertir_en_datetime($raw);
        if ($parsed instanceof DateTimeInterface) {
            return $parsed->format('H:i');
        }
    }

    $timestamp = cat_homepage_hunt_timestamp($raw);
    if ($timestamp === false) {
        return '';
    }

    if (function_exists('cat_site_wall_clock_timestamp')) {
        $siteTimestamp = cat_site_wall_clock_timestamp($raw);
        if ($siteTimestamp !== false && function_exists('wp_date')) {
            return (string) wp_date('H:i', (int) $siteTimestamp);
        }
    }

    return function_exists('wp_date')
        ? (string) wp_date('H:i', (int) $timestamp)
        : date('H:i', (int) $timestamp);
}

/**
 * Public status a hunt would have if it were already activated.
 */
function cat_homepage_activated_hunt_status(int $huntId): string
{
    $startRaw = cat_homepage_hunt_raw_date($huntId, 'chasse_infos_date_debut');
    $endRaw = cat_homepage_hunt_raw_date($huntId, 'chasse_infos_date_fin');
    $discoveryRaw = cat_homepage_hunt_raw_date($huntId, 'chasse_cache_date_decouverte');
    $start = cat_homepage_hunt_timestamp($startRaw);
    $end = cat_homepage_hunt_timestamp($endRaw);
    $discovery = cat_homepage_hunt_timestamp($discoveryRaw);
    $unlimited = function_exists('get_field')
        && !empty(get_field('chasse_infos_duree_illimitee', $huntId));
    $pointCost = function_exists('get_field')
        ? (int) get_field('chasse_infos_cout_points', $huntId)
        : 0;
    $endMode = function_exists('get_field')
        ? (string) (get_field('chasse_mode_fin', $huntId) ?: 'automatique')
        : 'automatique';
    $now = function_exists('current_time') ? (int) current_time('timestamp') : time();

    if ($endMode !== 'manuelle' && $discovery !== false) {
        return 'termine';
    }
    if (!$unlimited && $end !== false && (int) $end < $now) {
        return 'termine';
    }
    if ($start !== false && (int) $start <= $now) {
        return $pointCost > 0 ? 'payante' : 'en_cours';
    }

    return 'a_venir';
}

/**
 * Staff-only validation label and edition URL. Empty for players.
 *
 * @return array{label:string,url:string}
 */
function cat_homepage_hunt_staff_action(int $huntId, string $validation): array
{
    $empty = ['label' => '', 'url' => ''];
    if ($huntId <= 0 || $validation === '' || $validation === 'valide') {
        return $empty;
    }

    $userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    $isStaff = function_exists('cta_is_primary_hunt_staff')
        && cta_is_primary_hunt_staff($huntId, $userId);
    if (!$isStaff) {
        return $empty;
    }

    $badge = function_exists('chasse_preparer_badge_statut')
        ? chasse_preparer_badge_statut('revision', $validation)
        : ['label' => $validation];
    $label = cat_homepage_capitalize_label((string) ($badge['label'] ?? $validation));
    $url = function_exists('home_url')
        ? (string) home_url('/outils/?chasse=' . $huntId . '&section=parametres')
        : '';

    return [
        'label' => $label,
        'url' => $url,
    ];
}

/**
 * Status badge for the homepage hero and hunt cards.
 *
 * Compact cards keep a short status, except while the hunt is in progress:
 * that is the normal state and needs no label. The hero shows the planned
 * start date while the hunt is upcoming, and the end date while it is in
 * progress.
 * A hunt still in edition is shown as if it were activated. Organizers and
 * administrators also receive the validation action, without replacing that
 * public status.
 *
 * @return array{label:string,status:string,end_line:string,staff_label:string,staff_url:string}
 */
function cat_homepage_hunt_status_badge(int $huntId, bool $compact = false): array
{
    $empty = [
        'label' => '',
        'status' => '',
        'end_line' => '',
        'staff_label' => '',
        'staff_url' => '',
    ];
    if ($huntId <= 0) {
        return $empty;
    }

    cat_refresh_hunt_status_if_stale($huntId);

    $status = 'revision';
    $validation = '';
    if (function_exists('get_field')) {
        $storedStatus = get_field('chasse_cache_statut', $huntId);
        $status = is_string($storedStatus) && $storedStatus !== '' ? $storedStatus : 'revision';
        $validation = (string) get_field('chasse_cache_statut_validation', $huntId);
    }

    if ($status === 'revision' || ($validation !== '' && $validation !== 'valide')) {
        $status = cat_homepage_activated_hunt_status($huntId);
    }

    $staff = cat_homepage_hunt_staff_action($huntId, $validation);
    $badge = function_exists('chasse_preparer_badge_statut')
        ? chasse_preparer_badge_statut($status, 'valide')
        : [
            'statut' => $status === 'payante' ? 'en_cours' : $status,
            'label' => $status,
        ];
    $normalized = (string) ($badge['statut'] ?? 'a_venir');
    $baseLabel = (string) ($badge['label'] ?? '');

    if ($normalized === 'en_cours') {
        $endLine = '';
        if (!$compact) {
            $unlimited = function_exists('get_field')
                && !empty(get_field('chasse_infos_duree_illimitee', $huntId));
            $endRaw = cat_homepage_hunt_raw_date($huntId, 'chasse_infos_date_fin');
            if (!$unlimited && $endRaw !== '' && function_exists('formater_date')) {
                $formattedEnd = formater_date($endRaw);
                $unspecified = __('Non spécifiée', 'chassesautresor-com');
                if ($formattedEnd !== '' && $formattedEnd !== $unspecified) {
                    $endLine = sprintf(
                        /* translators: %s: formatted hunt end date. */
                        __('Jusqu’au %s', 'chassesautresor-com'),
                        $formattedEnd
                    );
                }
            }
        }

        return [
            'label' => '',
            'status' => 'en_cours',
            'end_line' => $endLine,
            'staff_label' => $staff['label'],
            'staff_url' => $staff['url'],
        ];
    }

    if ($normalized === 'a_venir') {
        $label = cat_homepage_capitalize_label(__('à venir', 'chassesautresor-com'));
        if (!$compact) {
            $formattedStart = cat_homepage_format_start_date(
                cat_homepage_hunt_raw_date($huntId, 'chasse_infos_date_debut')
            );
            if ($formattedStart !== '') {
                $label = sprintf(
                    /* translators: %s: formatted hunt start date. */
                    __('À partir du %s', 'chassesautresor-com'),
                    $formattedStart
                );
            }
        }

        return [
            'label' => $label,
            'status' => 'a_venir',
            'end_line' => '',
            'staff_label' => $staff['label'],
            'staff_url' => $staff['url'],
        ];
    }

    if ($normalized === 'termine') {
        return [
            'label' => cat_homepage_capitalize_label(__('terminée', 'chassesautresor-com')),
            'status' => 'termine',
            'end_line' => '',
            'staff_label' => $staff['label'],
            'staff_url' => $staff['url'],
        ];
    }

    return [
        'label' => cat_homepage_capitalize_label($baseLabel),
        'status' => $normalized !== '' ? $normalized : 'a_venir',
        'end_line' => '',
        'staff_label' => $staff['label'],
        'staff_url' => $staff['url'],
    ];
}

/**
 * Sentence shown once a winner has been named.
 */
function cat_format_hunt_winner_notice(string $formattedDate, string $winners): string
{
    return sprintf(
        /* translators: 1: date and time, 2: winner names. */
        __('🏆 Chasse gagnée le %1$s par %2$s.', 'chassesautresor-com'),
        $formattedDate,
        $winners
    );
}

/**
 * Status line for a hunt that already has a winner. Empty when none was announced.
 */
function cat_hunt_winner_notice_html(int $huntId, string $className = 'hunt-winner-notice'): string
{
    if ($huntId <= 0 || !function_exists('get_field')) {
        return '';
    }

    $winners = trim((string) get_field('chasse_cache_gagnants', $huntId));
    $date = get_field('chasse_cache_date_decouverte', $huntId);
    if ($winners === '' || $date === null || $date === '' || $date === false) {
        return '';
    }

    $formatted = function_exists('formater_date_heure') ? formater_date_heure($date) : (string) $date;
    $text = cat_format_hunt_winner_notice($formatted, $winners);

    return '<p class="' . esc_attr($className) . '" role="status">' . esc_html($text) . '</p>';
}

/**
 * Hunt currently shown: the queried hunt, the hunt of an enigma, otherwise the featured hunt.
 */
function cat_current_public_hunt_id(): int
{
    if (function_exists('is_singular') && is_singular('chasse') && function_exists('get_queried_object_id')) {
        $huntId = (int) get_queried_object_id();
        if ($huntId > 0) {
            return $huntId;
        }
    }

    if (
        function_exists('is_singular')
        && is_singular('enigme')
        && function_exists('recuperer_id_chasse_associee')
        && function_exists('get_queried_object_id')
    ) {
        $huntId = (int) recuperer_id_chasse_associee((int) get_queried_object_id());
        if ($huntId > 0) {
            return $huntId;
        }
    }

    if (isset($_GET['chasse'])) {
        $requested = (int) $_GET['chasse'];
        // The prologue has no home of its own: its figures keep the header of the real hunt.
        $isDemo = class_exists(ChassesAuTresor\Core\Demo\DemoHunt::class)
            && ChassesAuTresor\Core\Demo\DemoHunt::isHunt($requested);
        if ($requested > 0 && !$isDemo) {
            return $requested;
        }
    }

    if (function_exists('is_front_page') && is_front_page()) {
        return 0;
    }

    return function_exists('cat_get_primary_hunt_id') ? (int) cat_get_primary_hunt_id() : 0;
}

/**
 * Hunt homepage URL. Arrival stays at the top so the animated banner stays visible.
 */
function cat_single_hunt_enigmas_url(int $huntId = 0): string
{
    if ($huntId <= 0) {
        $huntId = cat_current_public_hunt_id();
    }
    if ($huntId <= 0) {
        return home_url('/');
    }

    $base = '';
    if (function_exists('cta_get_hunt_page_url')) {
        $base = cta_get_hunt_page_url($huntId);
    } else {
        $permalink = function_exists('get_permalink') ? get_permalink($huntId) : '';
        $base = is_string($permalink) && $permalink !== '' ? $permalink : home_url('/');
    }
    if ($base === '') {
        $base = home_url('/');
    }

    return $base;
}

/**
 * Home link of an enigma returns to the linked hunt page.
 */
function cat_enigma_linked_hunt_url(int $enigmeId): string
{
    $huntId = 0;
    if ($enigmeId > 0 && function_exists('recuperer_id_chasse_associee')) {
        $huntId = (int) recuperer_id_chasse_associee($enigmeId);
    }
    if ($huntId <= 0) {
        return home_url('/');
    }

    $permalink = function_exists('get_permalink') ? get_permalink($huntId) : '';

    return is_string($permalink) && $permalink !== '' ? $permalink : home_url('/');
}

/**
 * Whether a sommaire row is shown.
 *
 * Players only see an enigma whose accessibility state, already resolved by
 * get_cta_enigme() from the prerequisites, is `accessible`.
 * Organizers and administrators keep the whole album on the same homepage.
 */
function cat_sommaire_enigme_est_visible(string $etatSysteme, bool $privileged): bool
{
    if ($privileged) {
        return true;
    }

    return $etatSysteme === 'accessible';
}

/**
 * Whether a player home should explain that the hunt is being edited.
 *
 * Organizers and administrators keep the album. A validated hunt that is not
 * in revision stays on the sommaire. Every other revision state (creation,
 * correction, waiting for validation) hides that empty canvas.
 */
function cat_player_should_see_hunt_edition_notice(
    bool $privileged,
    string $publicationStatus,
    string $validationStatus,
    string $businessStatus
): bool {
    if ($privileged || $validationStatus === 'banni') {
        return false;
    }

    if ($validationStatus === 'valide' && $businessStatus !== 'revision') {
        return false;
    }

    if ($businessStatus === 'revision') {
        return true;
    }

    if (in_array($validationStatus, ['creation', 'correction', 'en_attente'], true)) {
        return true;
    }

    return in_array($publicationStatus, ['pending', 'draft'], true)
        && $validationStatus !== 'valide';
}

/**
 * Dashboard card shown to a player while the hunt is being edited.
 */
function cat_render_hunt_edition_notice(): void
{
    $title = __('Chasse en cours d’édition', 'chassesautresor-com');
    $note = __(
        'Les énigmes seront de nouveau accessibles dès que l’édition sera terminée.',
        'chassesautresor-com'
    );
    $icon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">'
        . '<path d="M4.5 19.5h3.2L19 8.2a1.8 1.8 0 0 0-2.5-2.5L5.2 17v2.5z" '
        . 'stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>'
        . '<path d="M14.2 6.5l3.3 3.3" stroke="currentColor" stroke-width="1.6" '
        . 'stroke-linecap="round"/>'
        . '</svg>';

    echo '<section id="enigmes" class="hunt-edition-notice" role="status"';
    echo ' aria-labelledby="hunt-edition-notice-title">';
    echo '<div class="hunt-edition-notice__head">';
    echo '<h2 id="hunt-edition-notice-title" class="hunt-edition-notice__title">';
    echo esc_html($title);
    echo '</h2>';
    echo '<span class="hunt-edition-notice__icon" aria-hidden="true">' . $icon . '</span>';
    echo '</div>';
    echo '<p class="hunt-edition-notice__text">' . esc_html($note) . '</p>';
    echo '</section>';
}

/**
 * Whether a player home should replace the empty album with the opening date.
 *
 * Engagement before the start stays allowed. Organizers and administrators
 * keep the sommaire so they can prepare the enigmas.
 */
function cat_player_should_see_hunt_upcoming_notice(
    bool $privileged,
    string $validationStatus,
    string $businessStatus
): bool {
    return !$privileged
        && $validationStatus === 'valide'
        && $businessStatus === 'a_venir';
}

/**
 * Dashboard card shown to an engaged player before the enigmas open.
 */
function cat_render_hunt_upcoming_notice(int $huntId): void
{
    $raw = function_exists('cat_homepage_hunt_raw_date')
        ? cat_homepage_hunt_raw_date($huntId, 'chasse_infos_date_debut')
        : '';
    $when = ($raw !== '' && function_exists('cat_homepage_format_start_date'))
        ? cat_homepage_format_start_date($raw)
        : '';
    $title = __('Chasse à venir', 'chassesautresor-com');
    $note = $when !== ''
        ? sprintf(
            __('Les énigmes ouvriront le %s.', 'chassesautresor-com'),
            $when
        )
        : __('Les énigmes ouvriront à la date de début de la chasse.', 'chassesautresor-com');

    echo '<section id="enigmes" class="hunt-edition-notice hunt-upcoming-notice" role="status"';
    echo ' aria-labelledby="hunt-upcoming-notice-title">';
    echo '<div class="hunt-edition-notice__head">';
    echo '<h2 id="hunt-upcoming-notice-title" class="hunt-edition-notice__title">';
    echo esc_html($title);
    echo '</h2>';
    echo '</div>';
    echo '<p class="hunt-edition-notice__text">' . esc_html($note) . '</p>';
    echo '</section>';
}

/**
 * Demo strip under the home banner. The player's engagement stays in place.
 */
function cat_render_demo_player_progress_reset(): void
{
    if (!function_exists('cat_is_demo_mode') || !cat_is_demo_mode()) {
        return;
    }
    if (!function_exists('is_user_logged_in') || !is_user_logged_in()) {
        return;
    }

    $userId = (int) get_current_user_id();
    $huntId = cat_current_public_hunt_id();
    if (
        $userId <= 0
        || $huntId <= 0
        || !function_exists('utilisateur_est_engage_dans_chasse')
        || !utilisateur_est_engage_dans_chasse($userId, $huntId)
    ) {
        return;
    }

    cat_enqueue_demo_player_progress_reset();
    ?>
    <section class="player-progress-reset" aria-labelledby="player-progress-reset-title">
        <p id="player-progress-reset-title" class="player-progress-reset__text">
            <strong class="player-progress-reset__label">
                <?php esc_html_e('Mode développement.', 'chassesautresor-com'); ?>
            </strong>
            <?php
            esc_html_e(
                'Votre participation est conservée. Énigmes, indices, tentatives et trophées de jeu repartent de zéro.',
                'chassesautresor-com'
            );
            ?>
        </p>
        <button type="button" class="bouton-secondaire player-progress-reset__button" data-reset-my-progress>
            <?php esc_html_e('Recommencer', 'chassesautresor-com'); ?>
        </button>
    </section>
    <?php
}

/**
 * Load the confirmation script only when the demo restart strip is shown.
 */
function cat_enqueue_demo_player_progress_reset(): void
{
    if (
        !function_exists('wp_enqueue_script')
        || !function_exists('get_stylesheet_directory')
        || !function_exists('get_stylesheet_directory_uri')
    ) {
        return;
    }

    $relative = '/assets/js/player-progress-reset.js';
    $path = get_stylesheet_directory() . $relative;
    if (!is_readable($path)) {
        return;
    }

    wp_enqueue_script(
        'player-progress-reset',
        get_stylesheet_directory_uri() . $relative,
        [],
        (string) filemtime($path),
        true
    );
    wp_localize_script('player-progress-reset', 'playerProgressReset', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('cta_reset_my_progress'),
        'confirm' => __(
            'Confirmez-vous la remise à zéro ? Votre participation est conservée.',
            'chassesautresor-com'
        ),
        'error' => __('La réinitialisation a échoué.', 'chassesautresor-com'),
        'ajaxError' => __('Impossible de contacter le serveur.', 'chassesautresor-com'),
    ]);
}

/**
 * Album table of contents and hunt solutions at the top of engaged, organizer and admin homes.
 */
function cat_render_single_hunt_home_enigmas(): void
{
    if (!function_exists('cat_is_single_hunt_mode') || !cat_is_single_hunt_mode()) {
        return;
    }

    $huntId = cat_current_public_hunt_id();
    if ($huntId <= 0 || get_post_type($huntId) !== 'chasse') {
        return;
    }

    $userId = (int) get_current_user_id();
    if (function_exists('cat_refresh_hunt_status_if_stale')) {
        cat_refresh_hunt_status_if_stale($huntId);
    }
    if (function_exists('mettre_a_jour_statuts_enigmes_de_la_chasse')) {
        mettre_a_jour_statuts_enigmes_de_la_chasse($huntId);
    }
    $infos = function_exists('preparer_infos_affichage_chasse')
        ? preparer_infos_affichage_chasse($huntId, $userId)
        : [];
    $isOrganizer = function_exists('utilisateur_est_organisateur_associe_a_chasse')
        && utilisateur_est_organisateur_associe_a_chasse($userId, $huntId);
    $status = (string) ($infos['statut'] ?? '');
    $privileged = (function_exists('user_can') && user_can($userId, 'manage_options')) || $isOrganizer;
    $publication = function_exists('get_post_status') ? (string) get_post_status($huntId) : '';
    $validation = (string) ($infos['statut_validation'] ?? '');
    if (cat_player_should_see_hunt_edition_notice($privileged, $publication, $validation, $status)) {
        cat_render_hunt_edition_notice();
        return;
    }
    if (cat_player_should_see_hunt_upcoming_notice($privileged, $validation, $status)) {
        cat_render_hunt_upcoming_notice($huntId);
        return;
    }

    $showHelp = $isOrganizer
        && $status === 'revision'
        && function_exists('chasse_has_validatable_enigme')
        && !chasse_has_validatable_enigme($huntId);

    // Decorative old map behind the wheel and the puzzle, one image per theme.
    echo '<div class="home-enigmas-preserve">';
    echo '<section id="enigmes" class="home-enigmas" aria-labelledby="home-enigmas-title">';
    echo '<h2 id="home-enigmas-title" class="screen-reader-text">';
    echo esc_html__('Les énigmes', 'chassesautresor-com');
    echo '</h2>';
    if (function_exists('cat_hunt_winner_notice_html')) {
        echo cat_hunt_winner_notice_html($huntId);
    }
    if (function_exists('cat_render_engaged_hunt_hints')) {
        cat_render_engaged_hunt_hints($huntId, $userId);
    }
    echo '<div id="liste-enigmes" class="chasse-enigmes-liste">';
    get_template_part(
        'template-parts/enigme/chasse-partial-sommaire-enigmes',
        null,
        [
            'chasse_id' => $huntId,
            'est_orga_associe' => $isOrganizer,
            'infos_chasse' => $infos,
            'show_help_icon' => $showHelp,
        ]
    );
    echo '</div>';
    get_template_part(
        'template-parts/chasse/partials/chasse-partial-puzzle-jeu',
        null,
        ['chasse_id' => $huntId]
    );
    if (function_exists('render_chasse_solutions')) {
        render_chasse_solutions($huntId, $userId);
    }
    echo '</section>';
    echo '</div>';
}

/**
 * Whether a hunt URL is closed for this visitor.
 *
 * Drafts stay closed for players. The organizer and the admin can open a draft.
 * Edition stays open for an authorized editor.
 */
function cat_hunt_url_is_closed(int $huntId, int $userId, string $edition, bool $canEdit): bool
{
    if ($edition !== '' && $canEdit) {
        return false;
    }
    if ($huntId <= 0) {
        return true;
    }

    $status = function_exists('get_post_status') ? (string) get_post_status($huntId) : '';
    if (in_array($status, ['draft', 'private', 'pending', 'trash', 'auto-draft'], true)) {
        $staff = function_exists('cat_user_sees_hunt_draft')
            && cat_user_sees_hunt_draft($userId, $huntId);
        if ($staff && in_array($status, ['draft', 'private', 'pending'], true)) {
            return false;
        }

        return true;
    }

    return function_exists('chasse_est_visible_pour_utilisateur')
        && !chasse_est_visible_pour_utilisateur($huntId, $userId);
}

/**
 * Kept for older tests: a public hunt page no longer returns home.
 */
function cat_single_hunt_request_returns_home(string $edition, bool $canEdit): bool
{
    unset($edition, $canEdit);

    return false;
}

/**
 * Closed hunt URLs return to the site homepage. Public hunt pages stay open.
 */
function cat_redirect_public_single_hunt(): void
{
    if (!function_exists('cat_is_single_hunt_mode') || !cat_is_single_hunt_mode()) {
        return;
    }
    if (!is_singular('chasse')) {
        return;
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        return;
    }

    $edition = isset($_GET['edition']) ? (string) wp_unslash($_GET['edition']) : '';
    $huntId = function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0;
    $userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    $canEdit = $edition !== ''
        && $huntId > 0
        && function_exists('utilisateur_peut_modifier_post')
        && utilisateur_peut_modifier_post($huntId);
    if (!cat_hunt_url_is_closed($huntId, $userId, $edition, $canEdit)) {
        return;
    }

    wp_safe_redirect(home_url('/'));
    exit;
}
add_action('template_redirect', 'cat_redirect_public_single_hunt', 0);

/**
 * The former account-details endpoint now lives on the account root.
 */
function cat_redirect_edit_account_to_profile(): void
{
    if (!function_exists('cat_is_single_hunt_mode') || !cat_is_single_hunt_mode()) {
        return;
    }
    if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url('edit-account')) {
        return;
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        return;
    }

    $target = function_exists('wc_get_account_endpoint_url')
        ? wc_get_account_endpoint_url('dashboard')
        : home_url('/mon-compte/');
    wp_safe_redirect($target);
    exit;
}
add_action('template_redirect', 'cat_redirect_edit_account_to_profile', 20);

/**
 * Send a default account landing to the role homepage.
 */
function cat_single_hunt_prefer_home_over_account(string $redirect): string
{
    if (!function_exists('cat_is_single_hunt_mode') || !cat_is_single_hunt_mode()) {
        return $redirect;
    }
    // The player comes for the Discord block: an account to confirm, or the invitation of the pass email.
    $query = (string) wp_parse_url($redirect, PHP_URL_QUERY);
    if (in_array($query, ['discord=confirmer', 'discord=inviter'], true)) {
        return $redirect;
    }
    if (!function_exists('wc_get_page_permalink')) {
        return $redirect;
    }

    $account = (string) wc_get_page_permalink('myaccount');
    if ($account === '') {
        return $redirect;
    }

    $redirectPath = untrailingslashit((string) wp_parse_url($redirect, PHP_URL_PATH));
    $accountPath = untrailingslashit((string) wp_parse_url($account, PHP_URL_PATH));
    if ($redirectPath !== '' && $redirectPath === $accountPath) {
        return home_url('/');
    }

    return $redirect;
}

/**
 * @param string $redirect Destination proposed by WooCommerce.
 * @param mixed  $user     Logged-in user.
 */
function cat_single_hunt_woocommerce_login_redirect($redirect, $user): string
{
    unset($user);

    return cat_single_hunt_prefer_home_over_account(is_string($redirect) ? $redirect : '');
}
add_filter('woocommerce_login_redirect', 'cat_single_hunt_woocommerce_login_redirect', 30, 2);

/**
 * @param string $redirectTo Requested redirect.
 * @param string $requested  Original redirect_to.
 * @param mixed  $user       Logged-in user.
 */
function cat_single_hunt_wp_login_redirect($redirectTo, $requested, $user): string
{
    unset($requested, $user);
    $target = is_string($redirectTo) ? $redirectTo : '';

    return cat_single_hunt_prefer_home_over_account($target);
}
add_filter('login_redirect', 'cat_single_hunt_wp_login_redirect', 30, 3);

/**
 * Drop the marketing hero when the homepage is a cockpit.
 *
 * @param array<int, string> $classes Body classes.
 * @return array<int, string>
 */
function cat_single_hunt_cockpit_body_class(array $classes): array
{
    if (!cat_single_hunt_page_is_cockpit()) {
        return $classes;
    }

    $classes[] = 'cat-single-hunt-cockpit';
    $classes[] = 'cat-single-hunt-cockpit--' . cat_single_hunt_home_audience();
    $classes = array_values(array_diff($classes, ['has-hero']));

    return $classes;
}
add_filter('body_class', 'cat_single_hunt_cockpit_body_class', 20);

/**
 * Published and validated hunts shown on the site homepage.
 *
 * @return array<int, int>
 */
function cat_site_home_published_hunt_ids(): array
{
    if (!function_exists('get_posts')) {
        return [];
    }

    $ids = get_posts([
        'post_type' => 'chasse',
        'post_status' => ['publish'],
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
        'fields' => 'ids',
        'no_found_rows' => true,
        'meta_key' => 'chasse_cache_statut_validation',
        'meta_value' => 'valide',
    ]);

    $published = array_values(array_map('intval', $ids));
    if (!function_exists('cat_hunt_is_archived')) {
        return $published;
    }

    return array_values(array_filter(
        $published,
        static fn(int $huntId): bool => !cat_hunt_is_archived($huntId)
    ));
}

/**
 * Whether a hunt is still unpublished.
 */
function cat_site_home_hunt_is_unpublished(int $huntId): bool
{
    if ($huntId <= 0 || !function_exists('get_post_status')) {
        return false;
    }

    return in_array((string) get_post_status($huntId), ['draft', 'private', 'pending'], true);
}

/**
 * Keep a staff preview of a featured draft out of shared caches.
 */
function cat_prevent_shared_cache_of_site_home_draft(): void
{
    if (!function_exists('is_front_page') || !is_front_page()) {
        return;
    }
    if (!function_exists('cat_is_single_hunt_mode') || !cat_is_single_hunt_mode()) {
        return;
    }

    $designated = function_exists('cat_get_designated_featured_hunt_id')
        ? (int) cat_get_designated_featured_hunt_id()
        : 0;
    if (!cat_site_home_hunt_is_unpublished($designated)) {
        return;
    }

    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    nocache_headers();
    do_action('litespeed_control_set_nocache', 'site home featured draft');
}
add_action('wp', 'cat_prevent_shared_cache_of_site_home_draft', 0);

/**
 * Image of a hunt card: hunt picture first, then the icon.
 */
function cat_site_home_hunt_card_image_url(int $huntId): string
{
    if ($huntId <= 0) {
        return '';
    }

    if (function_exists('preparer_infos_affichage_carte_chasse')) {
        $infos = preparer_infos_affichage_carte_chasse($huntId, 40);
        $image = isset($infos['image']) ? (string) $infos['image'] : '';
        if ($image !== '') {
            return $image;
        }
    }

    if (function_exists('get_the_post_thumbnail_url')) {
        $thumbnail = get_the_post_thumbnail_url($huntId, 'medium_large');
        if (is_string($thumbnail) && $thumbnail !== '') {
            return $thumbnail;
        }
    }

    $iconId = function_exists('cat_hunt_icon_id') ? cat_hunt_icon_id($huntId) : 0;
    if ($iconId > 0 && function_exists('wp_get_attachment_image_url')) {
        $iconUrl = wp_get_attachment_image_url($iconId, 'medium_large');
        if (is_string($iconUrl) && $iconUrl !== '') {
            return $iconUrl;
        }
    }

    return '';
}

/**
 * Short summary shown on a hunt card of the site homepage.
 */
function cat_site_home_hunt_card_summary(int $huntId): string
{
    if ($huntId <= 0) {
        return '';
    }

    $description = '';
    if (function_exists('get_field')) {
        $description = (string) get_field('chasse_principale_description', $huntId);
    }
    $description = (string) preg_replace('/^\s*Présentation\s*2\.1\s*/i', '', $description);
    $text = trim(wp_strip_all_tags($description));
    if ($text === '' && function_exists('get_the_excerpt')) {
        $text = trim(wp_strip_all_tags((string) get_the_excerpt($huntId)));
    }
    if ($text === '') {
        return '';
    }

    return wp_trim_words($text, 20, '…');
}

/**
 * Featured hunt, head hunts, then relegated hunts.
 *
 * A featured draft is shown only to the organizer and the admin.
 * Players then see the empty homepage. Archives never appear here.
 *
 * @return array{featured:int,head:array<int,int>,others:array<int,int>}
 */
function cat_site_home_hunt_groups(): array
{
    $empty = ['featured' => 0, 'head' => [], 'others' => []];
    $ids = cat_site_home_published_hunt_ids();
    $designated = function_exists('cat_get_designated_featured_hunt_id')
        ? (int) cat_get_designated_featured_hunt_id()
        : (function_exists('cat_get_featured_hunt_id') ? (int) cat_get_featured_hunt_id() : 0);

    if (cat_site_home_hunt_is_unpublished($designated)) {
        $userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
        $staff = function_exists('cat_user_sees_hunt_draft')
            && cat_user_sees_hunt_draft($userId, $designated);
        if (!$staff) {
            return $empty;
        }
        $ids[] = $designated;
        $featured = $designated;
    } else {
        $featured = $designated > 0 && in_array($designated, $ids, true)
            ? $designated
            : (function_exists('cat_get_featured_hunt_id') ? (int) cat_get_featured_hunt_id() : 0);
        if ($featured <= 0 || !in_array($featured, $ids, true)) {
            $fallback = function_exists('cat_get_primary_hunt_id') ? (int) cat_get_primary_hunt_id() : 0;
            $featured = in_array($fallback, $ids, true) ? $fallback : 0;
        }
    }

    if (!class_exists(\ChassesAuTresor\Core\Site\HuntPlacementService::class)) {
        $others = array_values(array_filter(
            $ids,
            static fn(int $huntId): bool => $huntId !== $featured
        ));

        return [
            'featured' => $featured,
            'head' => [],
            'others' => $others,
        ];
    }

    return (new \ChassesAuTresor\Core\Site\HuntPlacementService())->homeGroups(
        $ids,
        $featured,
        static fn(int $huntId): bool => function_exists('cat_hunt_is_head') && cat_hunt_is_head($huntId),
        static fn(int $huntId): bool => function_exists('cat_hunt_is_archived') && cat_hunt_is_archived($huntId),
        static fn(int $huntId): int => function_exists('cat_hunt_head_order') ? cat_hunt_head_order($huntId) : 0
    );
}

/**
 * Presentation or cockpit of one hunt, reused from the former single-hunt homepage.
 */
function cat_render_hunt_home(): void
{
    $audience = cat_single_hunt_home_audience();
    if ($audience === 'presentation') {
        get_template_part('template-parts/home/single-hunt');
        return;
    }

    $cockpitTemplates = [
        'admin' => 'content-dashboard-admin.php',
        'organisateur' => 'content-dashboard-organisateur.php',
        'joueur' => 'content-dashboard-joueur.php',
    ];
    $cockpitFile = $cockpitTemplates[$audience] ?? 'content-dashboard-joueur.php';
    $GLOBALS['myaccount_content_template'] = get_stylesheet_directory() . '/templates/myaccount/' . $cockpitFile;
    $GLOBALS['cat_account_home_on_front'] = true;

    include get_stylesheet_directory() . '/templates/myaccount/layout.php';
}

/**
 * Hero-only labels and arrow. Links, forms and disabled buttons stay unchanged.
 */
function cat_prepare_homepage_hero_cta(string $html): string
{
    if ($html === '') {
        return $html;
    }

    $arrow = ' <span class="hero-cta__arrow" aria-hidden="true">→</span>';
    $visitor = esc_html__('Entrer dans la chasse', 'chassesautresor-com');
    $join = esc_html__('Rejoindre la chasse', 'chassesautresor-com');
    $continue = esc_html__('Continuer la chasse', 'chassesautresor-com');
    $staff = esc_html__('Voir la chasse', 'chassesautresor-com');

    $prepared = preg_replace_callback(
        '/<(a|button)\b([^>]*)>(.*?)<\/\1>/is',
        static function (array $match) use ($arrow, $visitor, $join, $continue, $staff): string {
            $tag = $match[1];
            $attrs = $match[2];
            $inner = $match[3];
            if (!preg_match('/\bbouton-cta\b/', $attrs) || preg_match('/\bdisabled\b/', $attrs)) {
                return $match[0];
            }

            $label = trim(html_entity_decode(wp_strip_all_tags($inner), ENT_QUOTES, 'UTF-8'));
            $next = $label;
            $identify = __('S\'identifier', 'chassesautresor-com');
            $participate = __('Participer', 'chassesautresor-com');
            $continueLabels = [
                __('Énigmes', 'chassesautresor-com'),
                __('Voir mes énigmes', 'chassesautresor-com'),
                __('Reprendre ma progression', 'chassesautresor-com'),
            ];
            $see = __('Voir', 'chassesautresor-com');
            if ($label === $identify || $label === 'S’identifier') {
                $next = $visitor;
            } elseif ($label === $participate && strtolower($tag) === 'a') {
                $next = $visitor;
            } elseif ($label === $participate) {
                $next = $join;
            } elseif (in_array($label, $continueLabels, true)) {
                $next = $continue;
            } elseif ($label === $see) {
                $next = $staff;
            }

            return '<' . $tag . $attrs . '>' . $next . $arrow . '</' . $tag . '>';
        },
        $html
    );

    return is_string($prepared) ? $prepared : $html;
}

/**
 * Short hero text: the accroche when it is filled, otherwise the start of the description.
 */
function cat_hunt_hero_text(int $huntId): string
{
    if ($huntId <= 0) {
        return '';
    }

    $accroche = '';
    if (function_exists('get_field')) {
        $accroche = trim(wp_strip_all_tags((string) get_field('chasse_principale_accroche', $huntId)));
    }
    $accroche = trim((string) preg_replace('/\s+/', ' ', $accroche));
    if ($accroche !== '') {
        return $accroche;
    }

    $raw = function_exists('get_field')
        ? get_field('chasse_principale_description', $huntId)
        : '';
    if (!$raw && function_exists('get_the_excerpt')) {
        $raw = get_the_excerpt($huntId);
    }
    if (!$raw) {
        return '';
    }

    return wp_trim_words(wp_strip_all_tags((string) $raw), 45, '…');
}
