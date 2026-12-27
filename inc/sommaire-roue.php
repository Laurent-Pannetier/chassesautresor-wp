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
    $class = 'roue__objet' . ($object['ready'] ? '' : ' roue__objet--reserve');
    $letter = '';
    if (($object['letter'] ?? '') !== '') {
        $letter = '<g transform="translate(' . cat_roue_point(434, $angle) . ')" class="' . $class . '">'
            . '<image href="' . esc_attr($object['letter']) . '" x="-38" y="-38" width="76" height="76"/></g>';
    }

    return $letter . '<g transform="translate(' . cat_roue_point(325, $angle) . ') translate('
        . (float) $object['dx'] . ' ' . (float) $object['dy'] . ')"'
        . ' class="' . $class . '">'
        . '<image href="' . esc_attr($object['src']) . '" x="' . (-$object['width'] / 2) . '" y="'
        . (-$object['height'] / 2) . '" width="' . (float) $object['width'] . '" height="'
        . (float) $object['height'] . '"/></g>';
}

/**
 * The wheel itself, reduced to a rim, thirteen spokes and its moon: the mark of the final riddles.
 */
function cat_roue_wheel_mark(): string
{
    $spokes = '';
    for ($i = 0; $i < 13; $i++) {
        $angle = ($i + .5) * 360 / 13;
        $spokes .= 'M' . cat_roue_point(19, $angle) . 'L' . cat_roue_point(40, $angle);
    }
    $html = '';
    foreach (['creux' => 1.8, 'arete' => -1.2, 'fer' => 0] as $layer => $offset) {
        $html .= '<g class="roue__embleme roue__embleme--' . $layer . '" transform="translate(' . $offset . ' ' . $offset
            . ')"><path d="' . $spokes . '"/><circle r="41"/><circle class="roue__moyeu" r="20"/></g>';
    }

    return $html . '<path class="roue__lune" d="M5-13.500A14.400 14.400 0 1 0 13.500 5A12 12 0 0 1 5-13.500Z"/>';
}

/**
 * Path of a riddle not solved yet: raised date, or marks. Iron here, gold is kept for what is found.
 *
 * @param array<string, mixed> $cell
 */
function cat_roue_symbol(array $cell, float $angle): string
{
    $marks = $cell['marks'] ?? [];
    $html = '';
    if (isset($cell['date'])) {
        $small = $marks !== [];
        $depth = $small ? .5 : 1;
        foreach (['creux' => 2.5, 'arete' => -1.4, 'fer' => 0] as $layer => $offset) {
            $html .= '<text class="roue__date roue__date--' . $layer . ($small ? ' roue__date--petite' : '')
                . '" x="' . $offset * $depth . '" y="' . (($small ? 42 : 14) + $offset * $depth)
                . '" text-anchor="middle">' . esc_html($cell['date']) . '</text>';
        }
    }

    foreach ($marks as $mark) {
        // Two marks sit side by side: crossed, neither can be read.
        $pair = $mark === 'baton' ? ' translate(-31 -6) scale(.8)' : ' translate(27 12) scale(.7)';
        $html .= '<use class="roue__marque" href="#roue-' . $mark . '" transform="'
            . (count($marks) > 1 ? trim($pair) : (isset($cell['date']) ? 'translate(0 -16)' : '')) . '"/>';
    }

    // Drawings stay upright in a tilted cell: a little smaller, none of them reaches the riveted frame.
    $scale = $marks === [] || $marks === ['roue'] ? '' : ' scale(.86)';

    return '<g transform="translate(' . cat_roue_point(325, $angle) . ')' . $scale . '">' . $html . '</g>';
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
            $grounds .= '<path class="roue__vide" d="' . $outline . '"/>'
                . ($object === '' ? '<use href="#roue-volet" transform="rotate(' . round($angle, 2) . ')"/>' : '');
            $drawings .= $object;
            if ($object === '') {
                $title = __('Fermée', 'chassesautresor-com');
                $status = ($cell['wait'] ?? '') === 'riddles'
                    ? __('Trouve d’autres énigmes pour l’ouvrir', 'chassesautresor-com')
                    : __('Bientôt', 'chassesautresor-com');
                $links .= '<g class="roue__case roue__case--fermee" tabindex="0" role="img"'
                    . ' data-titre="' . esc_attr($title) . '" data-etat="' . esc_attr($status) . '"'
                    . ' aria-label="' . esc_attr($title . ', ' . $status) . '">'
                    . '<path class="roue__contour" d="' . $outline . '"/></g>';
            }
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

        $path = [
            2 => __('Capucine', 'chassesautresor-com'),
            3 => __('Van Baten', 'chassesautresor-com'),
            4 => __('Sorcière', 'chassesautresor-com'),
            5 => __('Van Baten · Sorcière', 'chassesautresor-com'),
        ][(int) $cell['path']] ?? '';
        $label = $row['titre'] . ', ' . ($path !== '' ? $path . ', ' : '') . $status;
        $sign = $cell['sign'] ?? null;
        if (is_array($sign)) {
            $label .= ', ' . $sign['label'];
        }

        // Organizers keep the colours, they are checking the settings.
        $isNew = !$isSolved && empty($row['commencee']) && empty($row['verrouillee']) && $sign === null;
        $isStarted = !$isSolved && !empty($row['commencee']) && empty($row['verrouillee']) && $sign === null;
        $state = 'roue__case--' . $cell['state'] . ($isNew ? ' roue__case--neuve' : '')
            . ($isStarted ? ' roue__case--engagee' : '')
            . ' roue__case--voie-' . (int) $cell['path']
            . (!empty($row['verrouillee']) ? ' roue__case--verrouillee' : '');
        $ring = cat_roue_sector(257, 393, $from, $to);
        $grounds .= '<path class="roue__email ' . esc_attr($state) . '" d="' . $ring . '"/>';
        if ($isNew) {
            $grounds .= '<use href="#roue-volet" transform="rotate(' . round($angle, 2) . ')"/>';
        }

        if ($isStarted) {
            // An ember behind the drawing. The shutter only shows while the script slides it away, once.
            $riddleId = (int) $cell['id'];
            [$x, $y] = explode(' ', cat_roue_point(325, $angle));
            $defs .= '<radialGradient id="roue-braise-' . $riddleId . '" gradientUnits="userSpaceOnUse" cx="' . $x
                . '" cy="' . $y . '" r="78"><stop offset="0" stop-color="#ffd07a"/>'
                . '<stop offset=".3" stop-color="#ff9a35" stop-opacity=".9"/>'
                . '<stop offset=".62" stop-color="#d9480f" stop-opacity=".4"/>'
                . '<stop offset="1" stop-color="#a02a08" stop-opacity="0"/></radialGradient>'
                . '<clipPath id="roue-cadre-' . $riddleId . '"><path d="' . $ring . '"/></clipPath>';
            $grounds .= '<path class="roue__braise" data-roue-braise="' . $riddleId
                . '" fill="url(#roue-braise-' . $riddleId . ')" d="' . $ring . '"/>'
                . '<g clip-path="url(#roue-cadre-' . $riddleId . ')"><g class="roue__volet" data-roue-volet="'
                . $riddleId . '"><path d="' . $ring . '"/><use href="#roue-volet" transform="rotate(' . round($angle, 2) . ')"/></g></g>';
        }

        $drawings .= '<g class="' . esc_attr($state) . '">';
        if ($object !== '') {
            $drawings .= $object;
        } else {
            $drawings .= cat_roue_symbol($cell, $angle);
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
                . cat_roue_point(434, $angle + $shift) . ') scale(.67) translate(-50 -50)"/>';
        }
        $drawings .= '</g>';

        $links .= '<a class="roue__case" href="' . esc_url($row['url']) . '"'
            . ($isNew ? ' data-roue-neuve="' . (int) $cell['id'] . '"' : '')
            . ' data-titre="' . esc_attr($row['titre']) . '" data-etat="' . esc_attr($status) . '"'
            . ' data-voie="' . esc_attr($path) . '" data-teinte="' . (int) $cell['path'] . '"'
            . ' aria-label="' . esc_attr($label) . '">'
            . '<path class="roue__contour" d="' . $outline . '"/></a>';
    }

    // Nothing found yet: no hint, players discover how the wheel works.
    $summary = '';
    if ($solved > 0) {
        $title = sprintf(
            /* translators: %d: number of solved enigmas. */
            _n('%d trouvée', '%d trouvées', $solved, 'chassesautresor-com'),
            $solved
        );
        $note = $solved === $count
            ? __('La roue est complète.', 'chassesautresor-com')
            : '';
        $summary = '<p class="roue__bilan"><strong>' . esc_html($title) . '</strong>'
            . ($note !== '' ? '<span>' . esc_html($note) . '</span>' : '') . '</p>';
    }

    $image = static function (string $name): string {
        $file = '/assets/images/' . $name . '.webp';

        return esc_url(
            get_stylesheet_directory_uri() . $file . '?v=' . filemtime(get_stylesheet_directory() . $file)
        );
    };

    // The shutter is drawn for the top cell, around the centre of the wheel. Marks are centred on 0 0.
    $defs .= '<image id="roue-volet" href="' . $image('roue-volet')
        . '" x="-101.15" y="-422.4" width="202.3" height="202.3"/>'
        . '<image id="roue-baton" href="' . $image('roue-baton-fer') . '" x="-48" y="-48" width="96" height="96"/>'
        . '<image id="roue-capucine" href="' . $image('roue-capucine-fer') . '" x="-36" y="-36" width="72" height="72"/>'
        . '<image id="roue-arbre" href="' . $image('roue-arbre-fer') . '" x="-45" y="-45" width="90" height="90"/>'
        . '<image id="roue-pelle" href="' . $image('roue-pelle-fer') . '" x="-54" y="-54" width="108" height="108"/>'
        . '<image id="roue-eventail" href="' . $image('roue-eventail-fer') . '" x="-50" y="-50" width="100" height="100"/>'
        . '<g id="roue-roue">' . cat_roue_wheel_mark() . '</g>'
        . '<linearGradient id="roue-fer" x1="0" y1="0" x2=".5" y2="1"><stop offset="0" stop-color="#c6ccd3"/>'
        . '<stop offset=".55" stop-color="#a0a7b0"/><stop offset="1" stop-color="#7d858e"/></linearGradient>';

    return '<div class="roue" data-roue="' . (int) get_current_user_id() . '">'
        . '<svg viewBox="-500 -500 1000 1000" role="group" aria-label="'
        . esc_attr__('Roue des énigmes', 'chassesautresor-com') . '">'
        . '<defs>' . $defs . '</defs>'
        . '<image href="' . $image('roue-vide') . '" x="-500" y="-500" width="1000" height="1000"/>'
        . $grounds
        . '<path class="roue__rainure" d="' . $grooves . '"/><path class="roue__filet" d="' . $grooves . '"/>'
        . '<g class="roue__dessins" aria-hidden="true">' . $drawings . '</g>'
        . $links . '</svg>'
        // A coin: the medallion on one side, the name of the cell on the other.
        . '<div class="roue__centre" data-roue-centre aria-hidden="true"><div class="roue__piece">'
        . '<img class="roue__pile" src="' . $image('roue-centre') . '" alt="" width="560" height="560">'
        . '<p class="roue__face" style="--piece: url(\'' . $image('roue-centre') . '\')">'
        . '<span class="roue__voie" data-roue-voie></span>'
        . '<strong data-roue-titre></strong>'
        . '<span data-roue-etat></span><span class="roue__ouvrir" data-roue-ouvrir hidden>'
        . esc_html__('Ouvrir', 'chassesautresor-com') . '</span></p></div></div>'
        . $summary . '</div>';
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
