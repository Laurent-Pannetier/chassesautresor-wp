<?php

/**
 * Universe of a hunt and its special options, folded.
 * Args : chasse_id.
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Content\HuntPuzzleService;
use ChassesAuTresor\Core\Content\HuntPuzzleSettings;
use ChassesAuTresor\Core\Content\HuntUniverse;
use ChassesAuTresor\Core\Content\HuntUniverseAjaxHandler;

$chasse_id = (int) ($args['chasse_id'] ?? 0);
if ($chasse_id <= 0 || !class_exists(HuntUniverse::class)) {
    return;
}

$puzzle_settings = new HuntPuzzleSettings();
$peut_choisir = current_user_can('manage_options');
$montrer_puzzle = $puzzle_settings->isOffered($chasse_id);
if (!$peut_choisir && !$montrer_puzzle) {
    return;
}

$univers = (new HuntUniverse())->of($chasse_id);
$puzzle = $puzzle_settings->load($chasse_id);
$puzzle_total = (new HuntPuzzleService())->total($puzzle);
$puzzle_complet = $puzzle['active'] && $puzzle_total === HuntPuzzleService::TOTAL;
?>
<div class="resume-bloc univers">
    <h3><?php
        echo esc_html($peut_choisir
            ? __('Univers', 'chassesautresor-com')
            : __('Univers Antre de feu', 'chassesautresor-com'));
    ?></h3>
    <?php if ($peut_choisir) : ?>
        <div class="univers__choix" data-univers
            data-chasse-id="<?= esc_attr((string) $chasse_id); ?>"
            data-action="<?= esc_attr(HuntUniverseAjaxHandler::ACTION); ?>"
            data-nonce="<?= esc_attr(wp_create_nonce(HuntUniverseAjaxHandler::ACTION)); ?>"
            data-url="<?= esc_url(wp_make_link_relative(admin_url('admin-ajax.php'))); ?>"
            data-erreur="<?= esc_attr__('Non enregistré. Recharge la page et recommence.', 'chassesautresor-com'); ?>">
            <label for="chasse-univers">
                <?= esc_html__('Options propres à une chasse', 'chassesautresor-com'); ?>
                <span class="edition-row-hint">
                    <?= esc_html__(
                        'Montre ou cache ces réglages. Rien n’est effacé ni changé pour les joueurs.',
                        'chassesautresor-com'
                    ); ?>
                </span>
            </label>
            <select id="chasse-univers">
                <?php foreach (HuntUniverse::choices() as $valeur => $nom) : ?>
                    <option value="<?= esc_attr($valeur); ?>" <?php selected($univers, $valeur); ?>>
                        <?= esc_html($nom); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="univers__etat" role="status"></p>
        </div>
    <?php endif; ?>
    <?php if ($montrer_puzzle) : ?>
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
    <?php endif; ?>
</div>
