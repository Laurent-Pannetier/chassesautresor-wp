<?php
/**
 * Hunt review dialog, public list assets and fallback link.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

/**
 * Current hunt for the review entry.
 */
function cta_hunt_review_context_id(): int
{
    if (function_exists('cta_shell_current_hunt_id')) {
        $huntId = (int) cta_shell_current_hunt_id();
        if ($huntId > 0) {
            return $huntId;
        }
    }
    if (function_exists('cat_current_public_hunt_id')) {
        return (int) cat_current_public_hunt_id();
    }

    return 0;
}

/**
 * Fallback link on the hunt page. The dialog opens from this link.
 */
function cta_hunt_review_fallback_html(int $huntId): string
{
    $userId = function_exists('get_current_user_id') ? (int) get_current_user_id() : 0;
    if (
        $huntId <= 0
        || $userId <= 0
        || !function_exists('cat_hunt_review_menu_label')
    ) {
        return '';
    }
    $label = cat_hunt_review_menu_label($userId, $huntId);
    if ($label === '') {
        return '';
    }
    $url = function_exists('get_permalink') ? (string) get_permalink($huntId) : '';
    if ($url === '') {
        return '';
    }
    $url = add_query_arg('avis', '1', $url);

    return '<p class="hunt-review-fallback"><a href="' . esc_url($url) . '" data-hunt-review-open>'
        . esc_html($label) . '</a></p>';
}

/**
 * Print the review dialog once, for a player who may compose one.
 */
function cta_hunt_review_render_dialog(): void
{
    if (!function_exists('is_user_logged_in') || !is_user_logged_in()) {
        return;
    }
    $huntId = cta_hunt_review_context_id();
    $userId = (int) get_current_user_id();
    $onRiddle = function_exists('is_singular') && is_singular('enigme');
    $service = function_exists('cat_hunt_review_service') ? cat_hunt_review_service() : null;
    $allowed = $service && ($onRiddle
        ? $service->canPrepareDialog($userId, $huntId)
        : $service->canCompose($userId, $huntId));
    if ($huntId <= 0 || !$allowed) {
        return;
    }

    $review = cat_hunt_review_repository()->findForPlayer($huntId, $userId);
    $note = is_array($review) ? (int) ($review['note'] ?? 0) : 0;
    $text = is_array($review) ? (string) ($review['texte'] ?? '') : '';
    $reason = is_array($review) && (string) ($review['statut'] ?? '') === 'refuse'
        ? \ChassesAuTresor\Core\Reviews\HuntReviewReasons::label((string) ($review['motif'] ?? ''))
        : '';
    ?>
    <button type="button" class="screen-reader-text" data-hunt-review-open hidden>
        <?php esc_html_e('Donner mon avis sur la chasse', 'chassesautresor-com'); ?>
    </button>
    <div class="hunt-review-dialog" id="hunt-review-dialog" hidden>
        <div class="hunt-review-dialog__panel" role="dialog" aria-modal="true" aria-labelledby="hunt-review-title">
            <button type="button" class="hunt-review-dialog__close" data-hunt-review-close>
                <span aria-hidden="true">&times;</span>
                <span class="screen-reader-text"><?php esc_html_e('Fermer', 'chassesautresor-com'); ?></span>
            </button>
            <h2 id="hunt-review-title"><?php esc_html_e('Votre avis sur la chasse', 'chassesautresor-com'); ?></h2>
            <?php if ($reason !== '') : ?>
                <p class="hunt-review-dialog__reason"><?php echo esc_html($reason); ?></p>
            <?php endif; ?>
            <form id="hunt-review-form" data-hunt-id="<?php echo esc_attr((string) $huntId); ?>">
                <fieldset class="hunt-review-stars">
                    <legend><?php esc_html_e('Note de 1 à 5 étoiles', 'chassesautresor-com'); ?></legend>
                    <?php for ($star = 5; $star >= 1; $star--) : ?>
                        <input type="radio" name="note" id="hunt-review-star-<?php echo esc_attr((string) $star); ?>"
                            value="<?php echo esc_attr((string) $star); ?>"
                            <?php checked($note, $star); ?>>
                        <label for="hunt-review-star-<?php echo esc_attr((string) $star); ?>"
                            title="<?php echo esc_attr(sprintf(
                                /* translators: %d: star count */
                                _n('%d étoile', '%d étoiles', $star, 'chassesautresor-com'),
                                $star
                            )); ?>">★</label>
                    <?php endfor; ?>
                </fieldset>
                <label class="screen-reader-text" for="hunt-review-text">
                    <?php esc_html_e('Votre avis', 'chassesautresor-com'); ?>
                </label>
                <textarea id="hunt-review-text" name="texte" rows="6"
                    placeholder="<?php esc_attr_e('Ce qui vous a plu, ce qui vous a manqué…', 'chassesautresor-com'); ?>"
                ><?php echo esc_textarea($text); ?></textarea>
                <p class="hunt-review-dialog__help">
                    <?php
                    esc_html_e(
                        'Ne citez aucune réponse ni aucune piste, même si vous pensez qu’elle est fausse.',
                        'chassesautresor-com'
                    );
                    ?>
                </p>
                <p class="hunt-review-dialog__count" id="hunt-review-count" role="status"></p>
                <p class="hunt-review-dialog__status" id="hunt-review-status" role="status"></p>
                <div class="hunt-review-dialog__actions">
                    <button type="submit" class="bouton-cta" id="hunt-review-send" disabled>
                        <?php esc_html_e('Envoyer mon avis', 'chassesautresor-com'); ?>
                    </button>
                    <button type="button" class="bouton-texte" data-hunt-review-close>
                        <?php esc_html_e('Retour', 'chassesautresor-com'); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <p class="hunt-review-sent" id="hunt-review-sent" role="status" hidden></p>
    <template id="hunt-review-revision-icon">
        <?php
        if (function_exists('cta_shell_icon')) {
            echo cta_shell_icon('review-edit'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        ?>
    </template>
    <?php
}
add_action('wp_footer', 'cta_hunt_review_render_dialog');

/**
 * Readable moderation date.
 */
function cta_hunt_review_readable_date(string $raw): string
{
    $zone = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('Europe/Paris');
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $raw, $zone);
    if (!$date instanceof DateTimeImmutable) {
        return $raw;
    }

    $months = [
        1 => 'janvier',
        2 => 'février',
        3 => 'mars',
        4 => 'avril',
        5 => 'mai',
        6 => 'juin',
        7 => 'juillet',
        8 => 'août',
        9 => 'septembre',
        10 => 'octobre',
        11 => 'novembre',
        12 => 'décembre',
    ];
    $month = $months[(int) $date->format('n')] ?? $date->format('m');

    return sprintf(
        '%d %s %d à %s h %s',
        (int) $date->format('j'),
        $month,
        (int) $date->format('Y'),
        $date->format('G'),
        $date->format('i')
    );
}

/**
 * French status label for a stored review status.
 */
function cta_hunt_review_status_label(string $status): string
{
    return match ($status) {
        'publie' => __('Publié', 'chassesautresor-com'),
        'refuse' => __('Refusé', 'chassesautresor-com'),
        'retire' => __('Retiré', 'chassesautresor-com'),
        default => $status,
    };
}

/**
 * Homepage review block status for the animation tab.
 */
function cta_hunt_review_home_status_text(int $featuredCount, int $publishedCount): string
{
    $featuredLimit = \ChassesAuTresor\Core\Reviews\HuntReviewService::FEATURED_LIMIT;
    $homeMinimum = \ChassesAuTresor\Core\Reviews\HuntReviewService::HOME_MINIMUM;
    if ($featuredCount >= $featuredLimit && $publishedCount >= $homeMinimum) {
        return __('Le bloc des avis est affiché sur l’accueil.', 'chassesautresor-com');
    }

    $chosen = sprintf(
        $featuredCount > 1
            ? __('%d avis choisis', 'chassesautresor-com')
            : __('%d avis choisi', 'chassesautresor-com'),
        $featuredCount
    );
    $published = sprintf(
        $publishedCount > 1
            ? __('%d avis publiés', 'chassesautresor-com')
            : __('%d avis publié', 'chassesautresor-com'),
        $publishedCount
    );

    return sprintf(
        /* translators: 1: chosen reviews phrase, 2: featured limit, 3: published reviews phrase, 4: published minimum */
        __('Sur l’accueil : %1$s sur %2$d · %3$s sur %4$d nécessaires.', 'chassesautresor-com'),
        $chosen,
        $featuredLimit,
        $published,
        $homeMinimum
    );
}

/**
 * Display name of the player who wrote a review.
 *
 * @param array<string, mixed> $row Review row.
 */
function cta_hunt_review_author_name(array $row): string
{
    $author = function_exists('get_userdata') ? get_userdata((int) ($row['user_id'] ?? 0)) : false;
    if (!$author) {
        return '';
    }
    $name = trim((string) $author->display_name);

    return $name !== '' ? $name : (string) $author->user_login;
}

/**
 * Refusal or withdrawal reason options.
 *
 * @param array<string, string> $reasons Reason key to label.
 */
function cta_hunt_review_reason_options_html(array $reasons): string
{
    $html = '<option value="">' . esc_html__('Choisir un motif', 'chassesautresor-com') . '</option>';
    foreach ($reasons as $key => $label) {
        $html .= '<option value="' . esc_attr((string) $key) . '">' . esc_html((string) $label) . '</option>';
    }

    return $html;
}

/**
 * Published reviews for one moderation page, clamped to the last page.
 *
 * @return array{
 *   hunt_id:int,
 *   published:array<int, array<string, mixed>>,
 *   page:int,
 *   pages:int,
 *   reasons:array<string, string>,
 *   empty:bool
 * }
 */
function cta_hunt_review_published_page_data(int $huntId, int $page): array
{
    $published = [];
    if ($huntId > 0 && function_exists('cat_hunt_review_repository')) {
        foreach (cat_hunt_review_repository()->treated($huntId) as $row) {
            if ((string) ($row['statut'] ?? '') === 'publie') {
                $published[] = $row;
            }
        }
    }
    $perPage = 10;
    $pages = max(1, (int) ceil(count($published) / $perPage));
    $page = max(1, $page);
    if ($page > $pages) {
        $page = $pages;
    }

    return [
        'hunt_id' => $huntId,
        'published' => array_slice($published, ($page - 1) * $perPage, $perPage),
        'page' => $page,
        'pages' => $pages,
        'reasons' => \ChassesAuTresor\Core\Reviews\HuntReviewReasons::labels(),
        'empty' => $published === [],
    ];
}

/**
 * Inner HTML of the published-review list and its pager.
 *
 * @return array{html:string,page:int,pages:int}
 */
function cta_hunt_review_published_list_html(int $huntId, int $page): array
{
    $data = cta_hunt_review_published_page_data($huntId, $page);
    ob_start();
    get_template_part('template-parts/chasse/chasse-avis-publies-liste', null, $data);

    return [
        'html' => (string) ob_get_clean(),
        'page' => (int) $data['page'],
        'pages' => (int) $data['pages'],
    ];
}

/**
 * Pending-review section HTML, or an empty string when nothing is waiting.
 */
function cta_hunt_review_pending_html(int $huntId): string
{
    ob_start();
    get_template_part(
        'template-parts/chasse/chasse-avis-relecture',
        null,
        ['chasse_id' => $huntId, 'partie' => 'relire']
    );

    return (string) ob_get_clean();
}

/**
 * Refused and withdrawn reviews HTML.
 */
function cta_hunt_review_closed_html(int $huntId): string
{
    $closed = [];
    if ($huntId > 0 && function_exists('cat_hunt_review_repository')) {
        foreach (cat_hunt_review_repository()->treated($huntId) as $row) {
            if ((string) ($row['statut'] ?? '') !== 'publie') {
                $closed[] = $row;
            }
        }
    }
    ob_start();
    get_template_part('template-parts/chasse/chasse-avis-fermes', null, ['closed' => $closed]);

    return (string) ob_get_clean();
}

/**
 * Moderation lists after a review action, staying on the requested page when it still exists.
 *
 * @return array{
 *   pendingHtml:string,
 *   publishedHtml:string,
 *   closedHtml:string,
 *   homeStatus:string,
 *   pendingCount:int,
 *   page:int,
 *   pages:int
 * }
 */
function cta_hunt_review_moderation_state(int $huntId, int $page): array
{
    $published = cta_hunt_review_published_list_html($huntId, $page);
    $service = function_exists('cat_hunt_review_service') ? cat_hunt_review_service() : null;
    $featured = $service ? $service->featuredCount($huntId) : 0;
    $publishedCount = $service ? (int) ($service->summary($huntId)['count'] ?? 0) : 0;
    $pendingCount = 0;
    if ($huntId > 0 && function_exists('cat_hunt_review_repository')) {
        $pendingCount = cat_hunt_review_repository()->pendingCount($huntId);
    }

    return [
        'pendingHtml' => cta_hunt_review_pending_html($huntId),
        'publishedHtml' => $published['html'],
        'closedHtml' => cta_hunt_review_closed_html($huntId),
        'homeStatus' => cta_hunt_review_home_status_text($featured, $publishedCount),
        'pendingCount' => $pendingCount,
        'page' => $published['page'],
        'pages' => $published['pages'],
    ];
}

/**
 * Load the review script where a player can open the dialog or withdraw a review.
 */
function cta_hunt_review_enqueue(): void
{
    $path = get_stylesheet_directory() . '/assets/js/hunt-reviews.js';
    if (!file_exists($path)) {
        return;
    }
    $onList = function_exists('cta_shell_request_slug') && cta_shell_request_slug() === 'avis';
    $loggedIn = function_exists('is_user_logged_in') && is_user_logged_in();
    if (!$onList && !$loggedIn) {
        return;
    }

    wp_enqueue_script(
        'cta-hunt-reviews',
        get_stylesheet_directory_uri() . '/assets/js/hunt-reviews.js',
        [],
        (string) filemtime($path),
        true
    );
    wp_localize_script(
        'cta-hunt-reviews',
        'ctaHuntReviews',
        [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cat_hunt_review'),
            'open' => isset($_GET['avis']) && (string) $_GET['avis'] === '1',
        ]
    );
}
add_action('wp_enqueue_scripts', 'cta_hunt_review_enqueue');

/**
 * Keep the public review list out of shared caches: the withdraw button depends on the viewer.
 */
function cta_hunt_review_nocache_list(mixed $unused = null): void
{
    unset($unused);
    $onList = function_exists('cta_shell_request_slug') && cta_shell_request_slug() === 'avis';
    $workshopSeesTests = function_exists('cat_hunt_review_service')
        && cat_hunt_review_service()->includeTestReviews();
    $onReviewedPage = $onList
        || (function_exists('is_front_page') && is_front_page())
        || (function_exists('is_singular') && is_singular('chasse'));
    if (!$onList && !($workshopSeesTests && $onReviewedPage)) {
        return;
    }
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    nocache_headers();
    do_action('litespeed_control_set_nocache', 'hunt reviews');
}
add_action('template_redirect', 'cta_hunt_review_nocache_list', 0);
