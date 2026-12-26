<?php
/**
 * Displays hunt participants table.
 *
 * Variables:
 * - $participants (array)
 * - $page (int)
 * - $par_page (int)
 * - $total (int)
 * - $pages (int)
 * - $orderby (string)
 * - $order (string)
 * - $chasse_id (int)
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
$huntId = (int) ($args['chasse_id'] ?? $chasse_id ?? 0);

echo (new ChassesAuTresor\Core\Progress\HuntStatisticsParticipantRenderer())->render(
    $huntId,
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
    !empty($args['failed']) || !empty($GLOBALS['chasse_participants_load_failed'])
);
