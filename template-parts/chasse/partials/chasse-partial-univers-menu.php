<?php

/**
 * Choice of the universe of a hunt, next to the settings title. Administrators only.
 * Args : chasse_id.
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Content\HuntUniverse;
use ChassesAuTresor\Core\Content\HuntUniverseAjaxHandler;

$chasse_id = (int) ($args['chasse_id'] ?? 0);
if ($chasse_id <= 0 || !class_exists(HuntUniverse::class) || !current_user_can('manage_options')) {
    return;
}

$univers = (new HuntUniverse())->of($chasse_id);
$choix = HuntUniverse::choices();
$intitule = $univers === HuntUniverse::STANDARD ? __('Univers', 'chassesautresor-com') : $choix[$univers];
/* translators: %s: name of the universe of the hunt. */
$description = sprintf(__('Univers de la chasse : %s', 'chassesautresor-com'), $choix[$univers]);
?>
<details class="univers-menu" data-univers
    data-chasse-id="<?= esc_attr((string) $chasse_id); ?>"
    data-action="<?= esc_attr(HuntUniverseAjaxHandler::ACTION); ?>"
    data-nonce="<?= esc_attr(wp_create_nonce(HuntUniverseAjaxHandler::ACTION)); ?>"
    data-url="<?= esc_url(wp_make_link_relative(admin_url('admin-ajax.php'))); ?>"
    data-erreur="<?= esc_attr__('Non enregistré. Recharge la page et recommence.', 'chassesautresor-com'); ?>">
    <summary aria-label="<?= esc_attr($description); ?>"><?= esc_html($intitule); ?></summary>
    <div class="univers-menu__choix">
        <?php foreach ($choix as $valeur => $nom) : ?>
            <button type="button" data-valeur="<?= esc_attr($valeur); ?>"
                aria-pressed="<?= $valeur === $univers ? 'true' : 'false'; ?>">
                <?= esc_html($nom); ?>
            </button>
        <?php endforeach; ?>
        <p class="univers-menu__etat" role="status"></p>
    </div>
</details>
