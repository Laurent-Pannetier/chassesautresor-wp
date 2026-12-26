<?php
/**
 * Add-hint menu for a hunt or riddle animation header.
 *
 * Variables:
 * - $objet_id   (int)
 * - $objet_type ('chasse'|'enigme')
 */

defined('ABSPATH') || exit;

$args       = $args ?? [];
$objet_id   = $args['objet_id'] ?? $chasse_id ?? 0;
$objet_type = $args['objet_type'] ?? 'chasse';
$default_enigme = $args['default_enigme'] ?? null;

$objet_titre = get_the_title($objet_id);
$indice_rang = prochain_rang_indice($objet_id, $objet_type);

$peut_ajouter = indice_action_autorisee('create', $objet_type, $objet_id);
$enigmes_disponibles = $objet_type === 'chasse' ? recuperer_enigmes_pour_chasse($objet_id) : [];
$has_enigmes = !empty($enigmes_disponibles);

if ($objet_type === 'enigme') {
    $chasse_id           = (int) recuperer_id_chasse_associee($objet_id);
    $chasse_titre        = get_the_title($chasse_id);
    $chasse_indice_rang  = prochain_rang_indice($chasse_id, 'chasse');
}
?>
<div class="champ-<?= esc_attr($objet_type); ?> champ-indices edition-animation-add<?= $peut_ajouter ? '' : ' disabled'; ?>">
<?php if ($peut_ajouter) : ?>
    <button
        type="button"
        class="bouton-cta cta-indice-pour"
        aria-expanded="false"
        aria-haspopup="menu"
    >
        <?= esc_html__('Ajouter un indice', 'chassesautresor-com'); ?>
    </button>
    <div class="cta-indice-options">
        <?php if ($objet_type === 'enigme') : ?>
            <button
                type="button"
                class="bouton-cta cta-creer-indice cta-indice-chasse"
                data-objet-type="chasse"
                data-objet-id="<?= esc_attr($chasse_id); ?>"
                data-objet-titre="<?= esc_attr($chasse_titre); ?>"
                data-indice-rang="<?= esc_attr($chasse_indice_rang); ?>"
            >
                <?= esc_html__('Pour toute la chasse', 'chassesautresor-com'); ?>
            </button>
            <button
                type="button"
                class="bouton-cta cta-indice-enigme"
                data-objet-type="enigme"
                data-objet-id="<?= esc_attr($objet_id); ?>"
                data-objet-titre="<?= esc_attr($objet_titre); ?>"
                data-chasse-id="<?= esc_attr($chasse_id); ?>"
                data-default-enigme="<?= esc_attr($objet_id); ?>"
                data-indice-rang="<?= esc_attr($indice_rang); ?>"
            >
                <?= esc_html__('Pour une énigme', 'chassesautresor-com'); ?>
            </button>
        <?php else : ?>
            <button
                type="button"
                class="bouton-cta cta-creer-indice cta-indice-chasse"
                data-objet-type="<?= esc_attr($objet_type); ?>"
                data-objet-id="<?= esc_attr($objet_id); ?>"
                data-objet-titre="<?= esc_attr($objet_titre); ?>"
                data-indice-rang="<?= esc_attr($indice_rang); ?>"
            >
                <?= esc_html__('Pour toute la chasse', 'chassesautresor-com'); ?>
            </button>
            <button
                type="button"
                class="bouton-cta cta-indice-enigme<?= $has_enigmes ? '' : ' disabled'; ?>"
                data-objet-type="enigme"
                data-chasse-id="<?= esc_attr($objet_id); ?>"
                <?php if ($default_enigme) : ?>
                    data-default-enigme="<?= esc_attr($default_enigme); ?>"
                <?php endif; ?>
                <?php if (!$has_enigmes) : ?>
                    aria-disabled="true"
                <?php endif; ?>
            >
                <?= esc_html__('Pour une énigme', 'chassesautresor-com'); ?>
            </button>
            <?php if (!$has_enigmes) : ?>
                <p class="edition-animation-add__why">
                    <?= esc_html__('Ajoutez d’abord une énigme pour y attacher un indice.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>
