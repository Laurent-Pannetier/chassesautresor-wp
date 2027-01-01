<?php
defined('ABSPATH') || exit;

if (!function_exists('cat_get_hint_unlock_service')) {
    function cat_get_hint_unlock_service(): ChassesAuTresor\Core\Progress\HintUnlockService
    {
        global $wpdb;
        return ChassesAuTresor\Core\Support\CoreServiceFactory::hintUnlock($wpdb);
    }
}

/**
 * Retrieve the display title for an indice.
 *
 * @param int|WP_Post $post Indice object or ID.
 * @return string
 */
function get_indice_title($post): string
{
    $post        = get_post($post);
    if (!$post) {
        return '';
    }

    $title   = (string) $post->post_title;
    $rank    = (int) get_post_meta($post->ID, 'indice_rank', true);
    $default = defined('TITRE_DEFAUT_INDICE') ? TITRE_DEFAUT_INDICE : '';
    $prefix  = defined('INDICE_DEFAULT_PREFIX') ? INDICE_DEFAULT_PREFIX : '';

    if (
        $title === ''
        || $title === $default
        || ($prefix !== '' && strpos($title, $prefix) === 0)
    ) {
        return sprintf(__('Indice #%d', 'chassesautresor-com'), $rank);
    }

    return $title;
}

/**
 * Check if a hint has been unlocked by a user.
 *
 * @param int $user_id   User identifier.
 * @param int $indice_id Hint identifier.
 * @return bool
 */
function indice_est_debloque(int $user_id, int $indice_id): bool
{
    return cat_get_hint_unlock_service()->isUnlocked($user_id, $indice_id);
}

function debloquer_indice(): void
{
    ChassesAuTresor\Core\Progress\HintUnlockAjaxHandler::handle();
}

/** Script laying the effect of a hint over a comic page, for the player and the editing window. */
function cat_register_planche_effects_script(): void
{
    if (!function_exists('wp_register_script')) {
        return;
    }
    $path = '/assets/js/planche-effects.js';
    wp_register_script(
        'planche-effects',
        get_stylesheet_directory_uri() . $path,
        [],
        filemtime(get_stylesheet_directory() . $path),
        true
    );
}

/** Effects this player already won, by opening a hint or answering a step: shown again. */
function cat_print_opened_hint_effects(): void
{
    global $wpdb;

    if (!is_singular('enigme') || !class_exists(ChassesAuTresor\Core\Content\HintEffectService::class)) {
        return;
    }
    $riddle_id = (int) get_queried_object_id();
    $hint_ids = (new ChassesAuTresor\Core\Progress\RiddleParticipationService())->hintIds($riddle_id)['riddle'];
    $opened = (new ChassesAuTresor\Core\Progress\HintUnlockRepository($wpdb))
        ->findUnlockedHintIds((int) get_current_user_id(), $hint_ids);
    $step_ids = (new ChassesAuTresor\Core\Content\RiddleStepQueryService())->findOrderedIds($riddle_id);
    $answered = $step_ids === [] ? [] : ChassesAuTresor\Core\Support\CoreServiceFactory::riddleStepProgress($wpdb)
        ->getState((int) get_current_user_id(), $riddle_id, $step_ids)['completed_step_ids'];
    // Une planche qui sert à deux étapes se présente sans les lumières de la première.
    $opened = array_diff($opened, ChassesAuTresor\Core\Content\RiddleStepLook::hintsPutOut($answered));
    $service = new ChassesAuTresor\Core\Content\HintEffectService();
    $effects = array_merge($service->forSteps($answered), $service->findMany($opened));
    if ($effects !== []) {
        echo '<script type="application/json" id="planche-effects-opened">'
            . wp_json_encode($effects, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    }
}
add_action('wp_footer', 'cat_print_opened_hint_effects', 5);

/**
 * Enqueue script for hint unlocking on enigma pages.
 */
function cat_enqueue_hint_unlock_script(): void
{
    if (!function_exists('wp_enqueue_script') || wp_script_is('indices-deblocage', 'enqueued')) {
        return;
    }

    cat_register_planche_effects_script();
    $path = '/assets/js/indices-deblocage.js';
    wp_enqueue_script(
        'indices-deblocage',
        get_stylesheet_directory_uri() . $path,
        ['planche-effects'],
        filemtime(get_stylesheet_directory() . $path),
        true
    );

    wp_localize_script('indices-deblocage', 'indicesUnlock', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('unlock_hint'),
        'texts'   => [
            'solde' => __('Solde', 'chassesautresor-com'),
            'pts'   => __('pts', 'chassesautresor-com'),
            'unlock'=> __('Débloquer l\'indice', 'chassesautresor-com'),
            'close' => __('Fermer', 'chassesautresor-com'),
            'consulted' => __('Consulté', 'chassesautresor-com'),
            'unavailable' => __('Cet indice n’est pas encore disponible.', 'chassesautresor-com'),
        ],
    ]);
}
add_action('wp_enqueue_scripts', 'charger_script_deblocage_indice');

function charger_script_deblocage_indice(): void
{
    if (!is_singular('enigme')) {
        return;
    }

    cat_enqueue_hint_unlock_script();
}

/**
 * Hunt hints for a player who has joined the hunt.
 */
function cat_render_engaged_hunt_hints(int $huntId, int $userId): void
{
    if ($huntId <= 0 || $userId <= 0 || !is_user_logged_in()) {
        return;
    }
    if (
        !function_exists('utilisateur_est_engage_dans_chasse')
        || !utilisateur_est_engage_dans_chasse($userId, $huntId)
    ) {
        return;
    }

    cat_enqueue_hint_unlock_script();
    echo (new ChassesAuTresor\Core\Progress\RiddlePlayerPanelRenderer())->renderHuntHints($huntId, $userId);
}
