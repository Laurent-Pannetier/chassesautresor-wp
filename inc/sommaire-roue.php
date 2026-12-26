<?php

/**
 * Summary wheel: one cell per enigma, drawn as inline SVG.
 *
 * The cells come from the Core plugin, already limited to what this visitor may see.
 */

defined('ABSPATH') || exit;

/**
 * One point on a circle, angle in degrees, clockwise from the top.
 */
function cat_roue_point(float $radius, float $angle): string
{
    $rad = deg2rad($angle);

    return round($radius * sin($rad), 1) . ' ' . round(-$radius * cos($rad), 1);
}

/**
 * Outline of a ring sector.
 */
function cat_roue_sector(float $inner, float $outer, float $from, float $to): string
{
    return 'M' . cat_roue_point($outer, $from)
        . 'A' . $outer . ' ' . $outer . ' 0 0 1 ' . cat_roue_point($outer, $to)
        . 'L' . cat_roue_point($inner, $to)
        . 'A' . $inner . ' ' . $inner . ' 0 0 0 ' . cat_roue_point($inner, $from) . 'Z';
}

/**
 * Small line drawing in a 24 x 24 box, for the list.
 */
function cat_roue_icon(string $path, string $class, string $label = ''): string
{
    $access = $label !== '' ? 'role="img" aria-label="' . esc_attr($label) . '"' : 'aria-hidden="true"';

    return '<svg class="' . esc_attr($class) . '" viewBox="0 0 24 24" focusable="false" ' . $access . '>'
        . '<path d="' . esc_attr($path) . '"/></svg>';
}

/**
 * Glyph already defined by the wheel, repeated in the list.
 */
function cat_roue_glyph_icon(int $riddleId, int $place): string
{
    return '<svg class="sommaire-bd__glyphe" viewBox="0 0 100 100" focusable="false" aria-hidden="true">'
        . '<use href="#roue-glyphe-' . $riddleId . '-' . $place . '"/></svg>';
}

/**
 * Golden object of one cell, sent as inline data by the Core plugin.
 *
 * @param array<string, mixed> $object
 */
function cat_roue_object(array $object, float $angle): string
{
    $turn = $object['outward'] ? ' rotate(' . round($angle - 180, 1) . ')' : '';

    return '<g transform="translate(' . cat_roue_point(325, $angle) . ')' . $turn . ' translate('
        . (float) $object['dx'] . ' ' . (float) $object['dy'] . ')"'
        . ' class="roue__objet' . ($object['ready'] ? '' : ' roue__objet--reserve') . '">'
        . '<image href="' . esc_attr($object['src']) . '" x="' . (-$object['width'] / 2) . '" y="'
        . (-$object['height'] / 2) . '" width="' . (float) $object['width'] . '" height="'
        . (float) $object['height'] . '"/></g>';
}

/**
 * @param array<int, array<string, mixed>> $cells Cells from cat_summary_wheel().
 * @param array<int, array<string, mixed>> $rows Summary rows keyed by enigma id.
 */
function cat_roue_html(array $cells, array $rows): string
{
    $count = count($cells);
    if ($count === 0) {
        return '';
    }

    $step = 360 / $count;
    $solved = 0;
    // Objects may overflow their cell: backgrounds first, then drawings, then the links on top.
    $defs = '';
    $shuttered = false;
    $grounds = '';
    $grooves = '';
    $drawings = '';
    $links = '';
    foreach (array_values($cells) as $index => $cell) {
        $angle = $index * $step;
        $from = $angle - $step / 2;
        $to = $angle + $step / 2;
        $outline = cat_roue_sector(178, 480, $from, $to);
        foreach ([[184, 250], [258, 392], [400, 478]] as [$inner, $outer]) {
            $grooves .= 'M' . cat_roue_point($inner, $to) . 'L' . cat_roue_point($outer, $to);
        }
        $object = isset($cell['object']) ? cat_roue_object($cell['object'], $angle) : '';
        $row = $rows[(int) ($cell['id'] ?? 0)] ?? null;
        if ($cell['state'] === 'closed' || $row === null) {
            $grounds .= '<path class="roue__vide" d="' . $outline . '"/>';
            $drawings .= $object;
            continue;
        }

        $isSolved = $cell['state'] === 'solved';
        $solved += $isSolved ? 1 : 0;
        if ($isSolved) {
            $status = __('Trouvée', 'chassesautresor-com');
        } elseif (!empty($row['verrouillee'])) {
            $status = __('Verrouillée', 'chassesautresor-com');
        } elseif (empty($row['commencee'])) {
            $status = __('Pas commencée', 'chassesautresor-com');
        } else {
            $status = __('À résoudre', 'chassesautresor-com');
        }

        $label = $row['titre'] . ', ' . $status;
        $sign = $cell['sign'] ?? null;
        if (is_array($sign)) {
            $label .= ', ' . $sign['label'];
        }

        // Organizers keep the colours, they are checking the settings.
        $isNew = !$isSolved && empty($row['commencee']) && empty($row['verrouillee']) && $sign === null;
        $state = 'roue__case--' . $cell['state'] . ($isNew ? ' roue__case--neuve' : '')
            . ' roue__case--voie-' . (int) $cell['path']
            . (!empty($row['verrouillee']) ? ' roue__case--verrouillee' : '');
        $grounds .= '<path class="roue__email ' . esc_attr($state) . '" d="'
            . cat_roue_sector(257, 393, $from, $to) . '"/>';
        if ($isNew) {
            $shuttered = true;
            $grounds .= '<use href="#roue-volet" transform="rotate(' . round($angle, 2) . ')"/>';
        }

        $drawings .= '<g class="' . esc_attr($state) . '">';
        if ($object !== '') {
            $drawings .= $object;
        } else {
            [$x, $y] = array_map('floatval', explode(' ', cat_roue_point(325, $angle)));
            // On the shutter the number is raised in the iron: hollow, lit edge, then face.
            $layers = $isNew ? ['creux' => 3, 'arete' => -1.8, 'fer' => 0] : ['' => 0];
            foreach ($layers as $layer => $offset) {
                $drawings .= '<text class="roue__numero' . ($layer !== '' ? ' roue__numero--' . $layer : '')
                    . '" x="' . ($x + $offset) . '" y="' . ($y + 24 + $offset) . '" text-anchor="middle">'
                    . (int) $row['numero'] . '</text>';
            }
        }
        if (is_array($sign)) {
            $drawings .= '<path class="roue__signe" transform="translate(' . cat_roue_point(213, $angle)
                . ') scale(1.6) translate(-12 -12)" d="' . esc_attr($sign['path']) . '"/>';
        }
        $below = $angle > 90 && $angle < 270;
        foreach (array_values($cell['glyphs'] ?? []) as $place => $glyph) {
            $id = 'roue-glyphe-' . (int) $cell['id'] . '-' . $place;
            $defs .= '<image id="' . $id . '" width="100" height="100" href="' . esc_attr($glyph) . '"/>';
            // Both halves read from left to right.
            $shift = ($place === 0) === $below ? 5.6 : -5.6;
            $drawings .= '<use class="roue__glyphe" href="#' . $id . '" transform="translate('
                . cat_roue_point(439, $angle + $shift) . ') scale(.7) translate(-50 -50)"/>';
        }
        $drawings .= '</g>';

        $links .= '<a class="roue__case" href="' . esc_url($row['url']) . '"'
            . ' data-titre="' . esc_attr($row['titre']) . '" data-etat="' . esc_attr($status) . '"'
            . ' aria-label="' . esc_attr($label) . '">'
            . '<path class="roue__contour" d="' . $outline . '"/></a>';
    }

    if ($solved === 0) {
        $title = __('À vous', 'chassesautresor-com');
        $note = __('La roue s’éclaire à chaque énigme trouvée.', 'chassesautresor-com');
    } else {
        $title = sprintf(
            /* translators: %d: number of solved enigmas. */
            _n('%d trouvée', '%d trouvées', $solved, 'chassesautresor-com'),
            $solved
        );
        $note = $solved === $count
            ? __('La roue est complète.', 'chassesautresor-com')
            : '';
    }

    $image = static function (string $name): string {
        $file = '/assets/images/' . $name . '.webp';

        return esc_url(
            get_stylesheet_directory_uri() . $file . '?v=' . filemtime(get_stylesheet_directory() . $file)
        );
    };

    if ($shuttered) {
        // The shutter is drawn for the top cell, around the centre of the wheel.
        $defs .= '<image id="roue-volet" href="' . $image('roue-volet')
            . '" x="-101.15" y="-422.4" width="202.3" height="202.3"/>'
            . '<linearGradient id="roue-fer" x1="0" y1="0" x2=".5" y2="1"><stop offset="0" stop-color="#c6ccd3"/>'
            . '<stop offset=".55" stop-color="#a0a7b0"/><stop offset="1" stop-color="#7d858e"/></linearGradient>';
    }

    return '<div class="roue" data-roue>'
        . '<svg viewBox="-500 -500 1000 1000" role="group" aria-label="'
        . esc_attr__('Roue des énigmes', 'chassesautresor-com') . '">'
        . '<defs>' . $defs . '</defs>'
        . '<image href="' . $image('roue-vide') . '" x="-500" y="-500" width="1000" height="1000"/>'
        . '<image href="' . $image('roue-centre') . '" x="-166" y="-166" width="332" height="332"/>'
        . $grounds
        . '<path class="roue__rainure" d="' . $grooves . '"/><path class="roue__filet" d="' . $grooves . '"/>'
        . '<g class="roue__dessins" aria-hidden="true">' . $drawings . '</g>'
        . $links . '</svg>'
        . '<p class="roue__centre" data-roue-centre aria-hidden="true"><strong data-roue-titre></strong>'
        . '<span data-roue-etat></span></p>'
        . '<p class="roue__bilan"><strong>' . esc_html($title) . '</strong>'
        . ($note !== '' ? '<span>' . esc_html($note) . '</span>' : '') . '</p></div>';
}

/**
 * The centre of the wheel names the cell under the pointer or the focus.
 */
function cat_roue_enqueue_script(): void
{
    $file = '/assets/js/sommaire-roue.js';
    wp_enqueue_script(
        'sommaire-roue',
        get_stylesheet_directory_uri() . $file,
        [],
        (string) filemtime(get_stylesheet_directory() . $file),
        true
    );
}
