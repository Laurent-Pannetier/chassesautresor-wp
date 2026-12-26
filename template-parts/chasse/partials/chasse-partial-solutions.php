<?php
/**
 * Add-solution menu for a hunt or riddle animation header.
 *
 * Variables:
 * - $objet_id   (int)
 * - $objet_type ('chasse'|'enigme')
 */

defined('ABSPATH') || exit;

$args = $args ?? [];
$objet_id = $args['objet_id'] ?? $chasse_id ?? 0;
$objet_type = $args['objet_type'] ?? 'chasse';
$default_enigme = $args['default_enigme'] ?? null;

$peut_ajouter = solution_action_autorisee('create', $objet_type, $objet_id);

if ($objet_type === 'enigme') {
    $chasse_id            = (int) recuperer_id_chasse_associee($objet_id);
    $chasse_titre         = get_the_title($chasse_id);
    $has_solution_enigme  = solution_existe_pour_objet($objet_id, 'enigme');
    $has_solution_chasse  = solution_existe_pour_objet($chasse_id, 'chasse');
} else {
    $has_solution_chasse = solution_existe_pour_objet($objet_id, 'chasse');
    $toutes_enigmes      = recuperer_enigmes_pour_chasse($objet_id);
    $enigmes_disponibles = array_filter(
        $toutes_enigmes,
        static fn($e) => !solution_existe_pour_objet($e->ID, 'enigme')
    );
    $has_enigmes         = !empty($enigmes_disponibles);
}
?>
<div class="champ-<?= esc_attr($objet_type); ?> champ-solutions edition-animation-add<?= $peut_ajouter ? '' : ' disabled'; ?>">
<?php if ($peut_ajouter) : ?>
    <button
        type="button"
        class="bouton-cta cta-solution-pour"
        aria-expanded="false"
        aria-haspopup="true"
    >
        <?= esc_html__('Ajouter une solution', 'chassesautresor-com'); ?>
    </button>
    <div class="cta-solution-options">
        <?php if ($objet_type === 'enigme') : ?>
            <button
                type="button"
                class="bouton-cta cta-solution-chasse ajouter-solution<?= $has_solution_chasse ? ' disabled' : ''; ?>"
                data-objet-type="chasse"
                data-objet-id="<?= esc_attr($chasse_id); ?>"
                data-objet-titre="<?= esc_attr($chasse_titre); ?>"
                <?php if ($has_solution_chasse) : ?>
                    aria-disabled="true"
                <?php endif; ?>
            >
                <?= esc_html__('Pour toute la chasse', 'chassesautresor-com'); ?>
            </button>
            <?php if ($has_solution_chasse) : ?>
                <p class="edition-animation-add__why">
                    <?= esc_html__('Il existe déjà une solution pour cette chasse.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
            <button
                type="button"
                class="bouton-cta cta-solution-enigme ajouter-solution<?= $has_solution_enigme ? ' disabled' : ''; ?>"
                data-objet-type="enigme"
                data-objet-id="<?= esc_attr($objet_id); ?>"
                data-objet-titre="<?= esc_attr(get_the_title($objet_id)); ?>"
                data-chasse-id="<?= esc_attr($chasse_id); ?>"
                <?php if ($has_solution_enigme) : ?>
                    aria-disabled="true"
                <?php endif; ?>
            >
                <?= esc_html__('Pour une énigme', 'chassesautresor-com'); ?>
            </button>
            <?php if ($has_solution_enigme) : ?>
                <p class="edition-animation-add__why">
                    <?= esc_html__('Il existe déjà une solution pour cette énigme.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
        <?php else : ?>
            <button
                type="button"
                class="bouton-cta cta-solution-chasse ajouter-solution<?= $has_solution_chasse ? ' disabled' : ''; ?>"
                data-objet-type="chasse"
                data-objet-id="<?= esc_attr($objet_id); ?>"
                data-objet-titre="<?= esc_attr(get_the_title($objet_id)); ?>"
                <?php if ($has_solution_chasse) : ?>
                    aria-disabled="true"
                <?php endif; ?>
            >
                <?= esc_html__('Pour toute la chasse', 'chassesautresor-com'); ?>
            </button>
            <?php if ($has_solution_chasse) : ?>
                <p class="edition-animation-add__why">
                    <?= esc_html__('Il existe déjà une solution pour cette chasse.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
            <button
                type="button"
                class="bouton-cta cta-solution-enigme ajouter-solution<?= $has_enigmes ? '' : ' disabled'; ?>"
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
                    <?= empty($toutes_enigmes)
                        ? esc_html__('Ajoutez d’abord une énigme pour y attacher une solution.', 'chassesautresor-com')
                        : esc_html__('Toutes les énigmes de la chasse ont déjà une solution.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>
