<?php
/**
 * Affiche le tableau des joueurs d'une énigme.
 */
defined('ABSPATH') || exit;

$args = $args ?? [];
$participants = $args['participants'] ?? $participants ?? [];
$page = $args['page'] ?? $page ?? 1;
$par_page = $args['par_page'] ?? $par_page ?? 25;
$total = $args['total'] ?? $total ?? 0;
$pages = $args['pages'] ?? $pages ?? (int) ceil($total / max(1, (int) $par_page));
$orderby = $args['orderby'] ?? $orderby ?? 'activite';
$order = $args['order'] ?? $order ?? 'DESC';
$stats_locked = $args['stats_locked'] ?? $stats_locked ?? false;
$enigme_id = (int) ($args['enigme_id'] ?? $enigme_id ?? 0);

if ($stats_locked) {
    echo '<p class="edition-placeholder" style="text-align:center;">'
        . esc_html__('Les statistiques seront disponibles une fois la chasse activée.', 'chassesautresor-com')
        . '</p>';
    return;
}

echo (new ChassesAuTresor\Core\Progress\RiddleStatisticsParticipantRenderer())->render(
    $enigme_id,
    $participants,
    [
        'page' => (int) $page,
        'limit' => (int) $par_page,
        'order' => (string) $order,
    ],
    (int) $total,
    (int) $pages,
    (string) $orderby,
    (string) ($args['search'] ?? ''),
    !empty($args['failed']) || !empty($GLOBALS['enigme_participants_load_failed'])
);
