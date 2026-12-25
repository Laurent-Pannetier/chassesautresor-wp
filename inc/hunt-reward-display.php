<?php
/**
 * Homepage reward copy for the hero and the treasure section.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

/**
 * Lowercase the first letter of a reward title.
 */
function cat_hunt_reward_lower_first(string $title): string
{
    $title = trim($title);
    if ($title === '') {
        return '';
    }

    $first = function_exists('mb_substr') ? mb_substr($title, 0, 1) : substr($title, 0, 1);
    $rest = function_exists('mb_substr') ? mb_substr($title, 1) : substr($title, 1);
    $lower = function_exists('mb_strtolower') ? mb_strtolower($first) : strtolower($first);

    return $lower . $rest;
}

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
 * Hero reward lines. The detailed form is used only when title and detail are both filled.
 *
 * @param mixed $value
 * @return array{lead:string,detail:string}
 */
function cat_hunt_hero_reward_copy(string $title, string $detail, $value): array
{
    $title = trim($title);
    $detail = trim($detail);
    $amount = cat_hunt_reward_amount_label($value);

    if ($detail !== '' && $title !== '') {
        $line = $detail;
        if ($amount !== '') {
            $line .= ', ' . $amount;
        }

        return [
            'lead' => sprintf(
                /* translators: %s: reward title, first letter in lowercase. */
                __('À gagner : %s', 'chassesautresor-com'),
                cat_hunt_reward_lower_first($title)
            ),
            'detail' => $line,
        ];
    }

    if ($amount !== '') {
        return [
            'lead' => sprintf(
                /* translators: %s: prize amount, without the euro sign. */
                __('À gagner : %s', 'chassesautresor-com'),
                preg_replace('/\x{00A0}€$/u', '', $amount) ?? $amount
            ) . "\u{00A0}€",
            'detail' => $title,
        ];
    }

    return [
        'lead' => $title,
        'detail' => '',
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
