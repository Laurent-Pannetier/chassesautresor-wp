<?php
/**
 * Hunt rules for the current or featured hunt.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$hunt_id = function_exists('cat_rules_hunt_id') ? (int) cat_rules_hunt_id() : 0;
$hunt_title = $hunt_id > 0 && function_exists('get_the_title')
    ? trim((string) get_the_title($hunt_id))
    : '';
$html = $hunt_id > 0 && function_exists('cat_hunt_rules_html')
    ? cat_hunt_rules_html($hunt_id)
    : '';

if ($hunt_title !== '') {
    echo '<p class="app-reglement__hunt">' . esc_html($hunt_title) . '</p>';
}

if ($html === '') {
    echo '<p class="app-placeholder__note">';
    esc_html_e('Le règlement de cette chasse n’est pas encore publié.', 'chassesautresor-com');
    echo '</p>';
    return;
}

echo '<div class="app-reglement__content">';
echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo '</div>';
