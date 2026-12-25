<?php
defined( 'ABSPATH' ) || exit;

// ==================================================
// 📚 SOMMAIRE DU FICHIER
// ==================================================
//
// 1. 📦 FONCTIONNALITÉS ADMINISTRATEUR
// 3. 📦 RÉINITIALISATION
//


// ==================================================
// 📦 FONCTIONNALITÉS ADMINISTRATEUR
// ==================================================
/**
 * 🔹 rechercher_utilisateur_ajax → Rechercher des utilisateurs en AJAX pour l’autocomplétion.
 * 🔹 charger_script_autocomplete_utilisateurs → Charger la gestion des points dans "Mon Compte".
 */

 
/**
 * Enregistre et charge le script de gestion des points pour les administrateurs sur la page "Mon Compte".
 *
 * Cette fonction :
 * - Charge le script `gestion-points.js` uniquement sur la page "Mon Compte".
 * - S'assure que l'utilisateur est un administrateur avant d'ajouter le script.
 * - Utilise `wp_localize_script()` pour rendre l'URL d'AJAX accessible au script JS.
 *
 * @return void
 */
function charger_script_autocomplete_utilisateurs() {
    // Vérifier si l'on est sur la page Mon Compte (y compris ses sous-pages) et que l'utilisateur est administrateur
    if (function_exists('is_account_page') && is_account_page() && current_user_can('administrator')) {
        wp_enqueue_script(
            'autocomplete-utilisateurs', // Nouveau nom du script
            get_stylesheet_directory_uri() . '/assets/js/autocomplete-utilisateurs.js',
            [], // Pas de dépendances spécifiques
            filemtime(get_stylesheet_directory() . '/assets/js/autocomplete-utilisateurs.js'),
            true // Chargement en footer
        );

        // Rendre l'URL AJAX disponible pour le script
        wp_localize_script('autocomplete-utilisateurs', 'ajax_object', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cta_admin_tools'),
        ]);
    }
}
add_action('wp_enqueue_scripts', 'charger_script_autocomplete_utilisateurs');

function charger_script_reset_stats_card() {
    $is_account_area = preg_match('#^/mon-compte(?:/|$|\\?)#', $_SERVER['REQUEST_URI'] ?? '');
    $on_outils = function_exists('cta_shell_request_slug') && cta_shell_request_slug() === 'outils';
    $settings = function_exists('cat_get_site_experience_settings')
        ? cat_get_site_experience_settings()
        : [];
    $is_admin = function_exists('current_user_can') && current_user_can('administrator');
    $is_organizer = function_exists('current_user_can')
        && (current_user_can('organisateur') || current_user_can('organisateur_creation'));
    $development = function_exists('cat_is_development_mode') && cat_is_development_mode();
    $can_reset = $development
        && class_exists(ChassesAuTresor\Core\Site\SiteExperienceService::class)
        && (new ChassesAuTresor\Core\Site\SiteExperienceService())->canResetStatistics(
            $is_admin,
            function_exists('is_user_logged_in') && is_user_logged_in(),
            is_array($settings) ? $settings : [],
            $is_organizer
        );

    if (($is_account_area || $on_outils) && $can_reset) {
        wp_enqueue_script(
            'reset-stats-card',
            get_stylesheet_directory_uri() . '/assets/js/reset-stats-card.js',
            [],
            filemtime(get_stylesheet_directory() . '/assets/js/reset-stats-card.js'),
            true
        );
        wp_localize_script('reset-stats-card', 'resetStatsCard', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('cta_reset_stats'),
            'success'  => __('Réinitialisation terminée.', 'chassesautresor-com'),
            'error'    => __('La réinitialisation a échoué.', 'chassesautresor-com'),
            'ajaxError' => __('Impossible de contacter le serveur.', 'chassesautresor-com'),
        ]);
    }
}
add_action('wp_enqueue_scripts', 'charger_script_reset_stats_card');

function charger_script_riddle_reset_stats_card(): void
{
    $is_account_area = preg_match('#^/mon-compte(?:/|$|\\?)#', $_SERVER['REQUEST_URI'] ?? '');
    $on_outils = function_exists('cta_shell_request_slug') && cta_shell_request_slug() === 'outils';
    if ((!$is_account_area && !$on_outils) || !function_exists('cat_user_can_reset_riddle_statistics')) {
        return;
    }
    if (!cta_outils_user_can_reset_any_riddle()) {
        return;
    }

    wp_enqueue_script(
        'riddle-reset-stats-card',
        get_stylesheet_directory_uri() . '/assets/js/riddle-reset-stats-card.js',
        [],
        filemtime(get_stylesheet_directory() . '/assets/js/riddle-reset-stats-card.js'),
        true
    );
    wp_localize_script('riddle-reset-stats-card', 'riddleResetStatsCard', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('cta_reset_riddle_stats'),
        'chooseRiddle' => __('Choisir une énigme', 'chassesautresor-com'),
        'confirm' => __(
            'Réinitialiser « %s » et ses indices ? Les joueurs restent engagés dans la chasse.',
            'chassesautresor-com'
        ),
        'confirmDependents' => __(
            'Réinitialiser « %s » et ses indices ? Les énigmes qui en dépendent seront aussi vidées : %s.',
            'chassesautresor-com'
        ),
        'success' => __('Énigme réinitialisée.', 'chassesautresor-com'),
        'error' => __('La réinitialisation a échoué.', 'chassesautresor-com'),
        'ajaxError' => __('Impossible de contacter le serveur.', 'chassesautresor-com'),
    ]);
}
add_action('wp_enqueue_scripts', 'charger_script_riddle_reset_stats_card');

function charger_script_stats_fixtures_card(): void
{
    $on_outils = function_exists('cta_shell_request_slug') && cta_shell_request_slug() === 'outils';
    $on_account = preg_match('#^/mon-compte(?:/|$|\\?)#', $_SERVER['REQUEST_URI'] ?? '');
    if ((!$on_outils && !$on_account) || !function_exists('cat_user_can_seed_statistics')) {
        return;
    }
    if (!cta_outils_user_can_seed_any_hunt()) {
        return;
    }

    $count = class_exists(ChassesAuTresor\Core\Admin\StatisticsFixtureService::class)
        ? ChassesAuTresor\Core\Admin\StatisticsFixtureService::PLAYER_COUNT
        : 48;
    wp_enqueue_script(
        'stats-fixtures-card',
        get_stylesheet_directory_uri() . '/assets/js/stats-fixtures-card.js',
        [],
        filemtime(get_stylesheet_directory() . '/assets/js/stats-fixtures-card.js'),
        true
    );
    wp_localize_script('stats-fixtures-card', 'statsFixturesCard', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('cta_stats_fixtures'),
        'confirmSeed' => sprintf(
            /* translators: %d: number of fixture players created at once. */
            __(
                'Créer %d joueurs de test sur cette chasse ? Ceux déjà présents seront remplacés.',
                'chassesautresor-com'
            ),
            $count
        ),
        'confirmPurge' => __(
            'Retirer tous les joueurs de test et leurs statistiques ?',
            'chassesautresor-com'
        ),
        'error' => __('La mise à jour des joueurs de test a échoué.', 'chassesautresor-com'),
        'ajaxError' => __('Impossible de contacter le serveur.', 'chassesautresor-com'),
        'timerLabel' => __(
            'Retrait automatique dans %1$s, à %2$s.',
            'chassesautresor-com'
        ),
        'expired' => __('Les joueurs de test ont expiré.', 'chassesautresor-com'),
    ]);
}
add_action('wp_enqueue_scripts', 'charger_script_stats_fixtures_card');

/**
 * Enables the homepage save button only after a composition field changes.
 */
function charger_script_site_home_composition_form(): void
{
    $on_outils = function_exists('cta_shell_request_slug') && cta_shell_request_slug() === 'outils';
    $editing = function_exists('cta_shell_edition_target') && cta_shell_edition_target() !== null;
    if (!$on_outils || $editing) {
        return;
    }

    $path = get_stylesheet_directory() . '/assets/js/site-home-composition-form.js';
    if (!file_exists($path)) {
        return;
    }

    wp_enqueue_script(
        'site-home-composition-form',
        get_stylesheet_directory_uri() . '/assets/js/site-home-composition-form.js',
        [],
        filemtime($path),
        true
    );
}
add_action('wp_enqueue_scripts', 'charger_script_site_home_composition_form');

/**
 * Whether the current user may reset a riddle on at least one manageable hunt.
 */
function cta_outils_user_can_reset_any_riddle(): bool
{
    if (!function_exists('cat_user_can_reset_riddle_statistics')) {
        return false;
    }

    foreach (cta_outils_manageable_hunt_ids() as $hunt_id) {
        if (cat_user_can_reset_riddle_statistics($hunt_id)) {
            return true;
        }
    }

    return false;
}

/**
 * Whether the current user may seed fixtures on at least one manageable hunt.
 */
function cta_outils_user_can_seed_any_hunt(): bool
{
    if (!function_exists('cat_user_can_seed_statistics')) {
        return false;
    }

    foreach (cta_outils_manageable_hunt_ids() as $hunt_id) {
        if (cat_user_can_seed_statistics($hunt_id)) {
            return true;
        }
    }

    return false;
}

/**
 * @return array<int, int>
 */
function cta_outils_manageable_hunt_ids(): array
{
    if (!class_exists(ChassesAuTresor\Core\Site\SiteHomeCompositionService::class)) {
        $fallback = function_exists('cat_get_managed_hunt_id_for_user')
            ? (int) cat_get_managed_hunt_id_for_user()
            : 0;

        return $fallback > 0 ? [$fallback] : [];
    }

    $user_id = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;

    return (new ChassesAuTresor\Core\Site\SiteHomeCompositionService())->manageableHuntIds($user_id);
}

/**
 * Floating demo reset pastille removed: reset lives on Mon compte Accueil.
 */
function cta_render_demo_reset_stats_button(): void
{
    // Intentionally empty — kept for backward-compatible hook removal sites.
}

/**
 * Build the folded homepage summary shown on the tools page.
 */
function cta_outils_home_composition_summary(string $huntTitle, string $editorial): string
{
    $huntTitle = trim($huntTitle);
    if ($huntTitle === '') {
        $state = __('Aucune chasse affichée', 'chassesautresor-com');
    } else {
        $state = sprintf(
            /* translators: %s: hunt title displayed on the homepage. */
            __('%s est affichée', 'chassesautresor-com'),
            $huntTitle
        );
    }

    $collapsed = preg_replace('/\s+/u', ' ', $editorial);
    $text = trim(is_string($collapsed) ? $collapsed : $editorial);
    if ($text === '') {
        $detail = __('Aucun texte ajouté', 'chassesautresor-com');
    } else {
        $limit = 60;
        $length = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
        if ($length > $limit) {
            $detail = (function_exists('mb_substr') ? mb_substr($text, 0, $limit) : substr($text, 0, $limit))
                . '…';
        } else {
            $detail = $text;
        }
    }

    return $state . '. ' . $detail;
}
