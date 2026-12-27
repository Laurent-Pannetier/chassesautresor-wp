<?php

/**
 * Puzzle settings of a hunt: who gives how many pieces, and in which order.
 * Args : chasse_id.
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Content\HuntPuzzleAjaxHandler;
use ChassesAuTresor\Core\Content\HuntPuzzleAllocation;
use ChassesAuTresor\Core\Content\HuntPuzzleLibrary;
use ChassesAuTresor\Core\Content\HuntPuzzleService;
use ChassesAuTresor\Core\Content\HuntPuzzleSettings;

$chasse_id = (int) ($args['chasse_id'] ?? 0);
if ($chasse_id <= 0 || !class_exists(HuntPuzzleSettings::class)) {
    return;
}

$puzzle_settings = new HuntPuzzleSettings();
if (!$puzzle_settings->isOffered($chasse_id)) {
    return;
}

$puzzle_library = new HuntPuzzleLibrary();
$puzzle_allocation = new HuntPuzzleAllocation($puzzle_settings, $puzzle_library);
$puzzle_verrouille = $puzzle_allocation->isLocked($chasse_id);
if (!$puzzle_verrouille) {
    // Images may have been installed after the settings were saved.
    $puzzle_allocation->sync($chasse_id);
}
$peut_editer = $puzzle_settings->canEdit($chasse_id) && !$puzzle_verrouille;
$puzzle = $puzzle_settings->load($chasse_id);
$sources = $puzzle_settings->rows($chasse_id);
$total = (new HuntPuzzleService())->total($puzzle);
$rangs = [
    HuntPuzzleService::RANK_NORMAL => __('Normal', 'chassesautresor-com'),
    HuntPuzzleService::RANK_LATE => __('Avant-dernier', 'chassesautresor-com'),
    HuntPuzzleService::RANK_LAST => __('Dernier', 'chassesautresor-com'),
];
?>
<div class="resume-bloc puzzle-reglages" id="puzzle-reglages"
    data-chasse-id="<?= esc_attr((string) $chasse_id); ?>"
    data-action="<?= esc_attr(HuntPuzzleAjaxHandler::ACTION); ?>"
    data-nonce="<?= esc_attr(wp_create_nonce(HuntPuzzleAjaxHandler::ACTION)); ?>"
    data-url="<?= esc_url(wp_make_link_relative(admin_url('admin-ajax.php'))); ?>"
    data-total="<?= esc_attr((string) HuntPuzzleService::TOTAL); ?>"
    data-ok="<?= esc_attr__('%1$d / %2$d : toutes les pièces sont attribuées', 'chassesautresor-com'); ?>"
    data-manque="<?= esc_attr__('%1$d / %2$d : %3$d à attribuer', 'chassesautresor-com'); ?>"
    data-trop="<?= esc_attr__('%1$d / %2$d : %3$d en trop', 'chassesautresor-com'); ?>"
    data-envoi="<?= esc_attr__('Enregistrement…', 'chassesautresor-com'); ?>"
    data-fait="<?= esc_attr__('Enregistré', 'chassesautresor-com'); ?>"
    data-erreur="<?= esc_attr__('Non enregistré. Recharge la page et recommence.', 'chassesautresor-com'); ?>">
    <h3><?= esc_html__('Puzzle', 'chassesautresor-com'); ?></h3>
    <div class="puzzle-reglages__actif">
        <label class="switch-control">
            <input type="checkbox" id="puzzle-actif" <?php checked($puzzle['active']); ?>
                <?php disabled(!$peut_editer); ?>>
            <span class="switch-slider"></span>
        </label>
        <label for="puzzle-actif">
            <?= esc_html__('Donner des pièces de puzzle aux joueurs', 'chassesautresor-com'); ?>
            <span class="edition-row-hint">
                <?= esc_html__(
                    'La chasse n’est valide que si les 80 pièces sont attribuées.',
                    'chassesautresor-com'
                ); ?>
            </span>
        </label>
    </div>
    <div class="puzzle-reglages__liste" <?= $puzzle['active'] ? '' : 'hidden'; ?>>
        <p class="puzzle-reglages__total" role="status"></p>
        <?php if ($puzzle_library->pieces() === []) : ?>
            <p class="puzzle-reglages__alerte">
                <?= esc_html__(
                    'Les images du puzzle ne sont pas installées sur ce site : aucune pièce ne sera donnée.',
                    'chassesautresor-com'
                ); ?>
            </p>
        <?php elseif ($puzzle_verrouille) : ?>
            <p>
                <?= esc_html__(
                    'La chasse a commencé : les pièces ne changent plus, pour ne rien retirer aux joueurs.',
                    'chassesautresor-com'
                ); ?>
            </p>
        <?php else : ?>
            <p class="edition-row-hint">
                <?= esc_html__(
                    'Le site choisit lui-même les pièces de chacun. Elles ne changent plus après le départ.',
                    'chassesautresor-com'
                ); ?>
            </p>
        <?php endif; ?>
        <?php if ($sources === []) : ?>
            <p><?= esc_html__('Ajoute d’abord une énigme à la chasse.', 'chassesautresor-com'); ?></p>
        <?php else : ?>
            <?php if ($peut_editer && in_array(true, array_column($sources, 'usable'), true)) : ?>
                <button type="button" class="puzzle-reglages__repartir"
                    data-confirmer="<?= esc_attr__(
                        'Remplacer les nombres de pièces actuels par une répartition automatique ?',
                        'chassesautresor-com'
                    ); ?>">
                    <?= esc_html__('Répartir automatiquement', 'chassesautresor-com'); ?>
                </button>
            <?php endif; ?>
            <table>
                <thead>
                    <tr>
                        <th scope="col"><?= esc_html__('Énigme ou étape', 'chassesautresor-com'); ?></th>
                        <th scope="col"><?= esc_html__('Pièces', 'chassesautresor-com'); ?></th>
                        <th scope="col"><?= esc_html__('Rang', 'chassesautresor-com'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sources as $source) :
                        $valeur = $puzzle['sources'][$source['id']]
                            ?? ['pieces' => 0, 'rank' => HuntPuzzleService::RANK_NORMAL];
                        $bloque = !$peut_editer || !$source['usable'];
                        ?>
                        <tr class="<?= $source['step'] ? 'puzzle-reglages__etape' : ''; ?>"
                            data-source="<?= esc_attr((string) $source['id']); ?>">
                            <th scope="row">
                                <?= esc_html($source['title']); ?>
                                <?php if (!$source['usable']) : ?>
                                    <span class="edition-row-hint">
                                        <?= esc_html__(
                                            'Sans validation, personne ne peut gagner ses pièces.',
                                            'chassesautresor-com'
                                        ); ?>
                                    </span>
                                <?php endif; ?>
                            </th>
                            <td>
                                <input type="number" inputmode="numeric" min="0"
                                    max="<?= esc_attr((string) HuntPuzzleService::TOTAL); ?>"
                                    value="<?= esc_attr((string) $valeur['pieces']); ?>"
                                    aria-label="<?= esc_attr(sprintf(
                                        /* translators: %s: riddle or step title. */
                                        __('Pièces données par %s', 'chassesautresor-com'),
                                        $source['title']
                                    )); ?>" <?php disabled($bloque); ?>>
                            </td>
                            <td>
                                <select aria-label="<?= esc_attr(sprintf(
                                    /* translators: %s: riddle or step title. */
                                    __('Rang de %s', 'chassesautresor-com'),
                                    $source['title']
                                )); ?>" <?php disabled($bloque); ?>>
                                    <?php foreach ($rangs as $rang => $nom) : ?>
                                        <option value="<?= esc_attr((string) $rang); ?>"
                                            <?php selected($valeur['rank'], $rang); ?>>
                                            <?= esc_html($nom); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="edition-row-hint">
                <?= esc_html__(
                    'Les pièces les plus parlantes vont aux énigmes de dernier rang.',
                    'chassesautresor-com'
                ); ?>
            </p>
        <?php endif; ?>
    </div>
    <p class="puzzle-reglages__etat" role="status"></p>
</div>
