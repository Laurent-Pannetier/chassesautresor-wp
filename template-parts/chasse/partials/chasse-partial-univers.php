<?php

/**
 * Special options of the universe of a hunt, folded.
 * Args : chasse_id.
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Content\HuntPuzzleService;
use ChassesAuTresor\Core\Content\HuntPuzzleSettings;
use ChassesAuTresor\Core\Content\HuntUniverse;

$chasse_id = (int) ($args['chasse_id'] ?? 0);
if ($chasse_id <= 0 || !class_exists(HuntUniverse::class)) {
    return;
}

$puzzle_settings = new HuntPuzzleSettings();
if (!$puzzle_settings->isOffered($chasse_id)) {
    return;
}

$puzzle = $puzzle_settings->load($chasse_id);
$puzzle_total = (new HuntPuzzleService())->total($puzzle);
$puzzle_complet = $puzzle['active'] && $puzzle_total === HuntPuzzleService::TOTAL;
?>
<div class="resume-bloc univers">
    <details class="univers__option">
        <summary class="univers__entete">
            <span class="univers__nom"><?= esc_html__('Puzzle', 'chassesautresor-com'); ?></span>
            <span class="univers__resume<?= $puzzle_complet ? ' est-complet' : ''; ?>" data-puzzle-resume
                data-actif="<?= esc_attr__('%1$d / %2$d pièces', 'chassesautresor-com'); ?>"
                data-eteint="<?= esc_attr__('Éteint', 'chassesautresor-com'); ?>"><?=
                esc_html($puzzle['active']
                    ? sprintf(
                        /* translators: 1: pieces handed out, 2: pieces of the puzzle. */
                        __('%1$d / %2$d pièces', 'chassesautresor-com'),
                        $puzzle_total,
                        HuntPuzzleService::TOTAL
                    )
                    : __('Éteint', 'chassesautresor-com'));
            ?></span>
        </summary>
        <?php
        get_template_part(
            'template-parts/chasse/partials/chasse-partial-puzzle',
            null,
            ['chasse_id' => $chasse_id]
        );
        ?>
    </details>
</div>
