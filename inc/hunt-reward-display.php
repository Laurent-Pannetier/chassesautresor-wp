<?php
/**
 * Homepage reward copy for the hero and the treasure section.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

/**
 * Format a reward amount with a euro sign, or an empty string.
 *
 * @param mixed $raw
 */
function cat_hunt_reward_amount_label($raw): string
{
    if (!is_numeric($raw) || (float) $raw <= 0) {
        return '';
    }

    $rounded = (float) round((float) $raw);
    $formatted = function_exists('number_format_i18n')
        ? number_format_i18n($rounded, 0)
        : number_format($rounded, 0, ',', ' ');
    $formatted = str_replace(["\u{202F}", ' '], "\u{00A0}", $formatted);

    return $formatted . "\u{00A0}€";
}

/**
 * Hero reward lines. An empty title lets the amount take the name line.
 *
 * @param mixed $value
 * @return array{name:string,detail:string,value:string}
 */
function cat_hunt_hero_reward_copy(string $title, string $detail, $value): array
{
    $title = trim($title);
    $detail = trim($detail);
    $amount = cat_hunt_reward_amount_label($value);

    if ($title === '' && $amount === '') {
        return [
            'name' => '',
            'detail' => '',
            'value' => '',
        ];
    }

    if ($title === '') {
        return [
            'name' => $amount,
            'detail' => $detail,
            'value' => '',
        ];
    }

    return [
        'name' => $title,
        'detail' => $detail,
        'value' => $amount,
    ];
}

/**
 * Attachment id from an ACF image value.
 *
 * @param mixed $raw
 */
function cat_hunt_reward_image_id($raw): int
{
    if (is_array($raw)) {
        return (int) ($raw['ID'] ?? $raw['id'] ?? 0);
    }

    return (int) $raw;
}
