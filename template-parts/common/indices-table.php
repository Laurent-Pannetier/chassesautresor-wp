<?php
/**
 * Display a table of indices for a hunt or riddle.
 *
 * Variables:
 * - $indices    (array WP_Post)
 * - $page       (int)
 * - $pages      (int)
 * - $objet_type ('chasse'|'enigme')
 * - $objet_id   (int)
 */

defined('ABSPATH') || exit;

$args         = $args ?? [];
$indices      = $args['indices'] ?? $indices ?? [];
$page         = $args['page'] ?? $page ?? 1;
$pages        = $args['pages'] ?? $pages ?? 1;
$objet_type   = $args['objet_type'] ?? $objet_type ?? 'chasse';
$objet_id     = $args['objet_id'] ?? $objet_id ?? 0;
$objet_titre  = get_the_title($objet_id);
$count_total  = isset($args['count_total']) ? (int) $args['count_total'] : 0;
$count_chasse = isset($args['count_chasse']) ? (int) $args['count_chasse'] : 0;
$count_enigme = isset($args['count_enigme']) ? (int) $args['count_enigme'] : 0;
$toggle       = $args['toggle'] ?? null;
$order_ids    = isset($args['order_ids']) && is_array($args['order_ids'])
    ? array_values(array_filter(array_map('intval', $args['order_ids'])))
    : [];

if (empty($indices)) {
    $titre = get_the_title($objet_id);
    if ($titre === TITRE_DEFAUT_ENIGME) {
        $titre = __('en création', 'chassesautresor-com');
    } elseif ($titre === TITRE_DEFAUT_CHASSE) {
        $titre = __('Nouvelle chasse', 'chassesautresor-com');
    }
    echo '<p data-count-total="' . esc_attr((string) $count_total) . '">'
        . esc_html(sprintf(__('Vous n\'avez publié aucun indice attaché à %s', 'chassesautresor-com'), $titre))
        . '</p>';
    return;
}
?>

<?php if ($toggle) : ?>
<div class="indices-table-header">
    <span class="etiquette">
        <button type="button" class="indices-toggle champ-modifier" data-chasse-id="<?= esc_attr($toggle['chasse_id']); ?>" data-enigme-id="<?= esc_attr($toggle['enigme_id']); ?>">
            <?= esc_html($toggle['label']); ?>
        </button>
    </span>
</div>
<?php endif; ?>

<table class="stats-table indices-table" data-order-ids="<?= esc_attr(implode(',', $order_ids)); ?>" data-count-total="<?= esc_attr((string) $count_total); ?>">
    <thead>
        <tr>
            <th class="indice-title"><?= esc_html__('Indice', 'chassesautresor-com'); ?></th>
            <th class="indice-text"><?= esc_html__('Texte', 'chassesautresor-com'); ?></th>
            <th class="indice-state"><?= esc_html__('État', 'chassesautresor-com'); ?></th>
            <th class="indice-date"><?= esc_html__('Date', 'chassesautresor-com'); ?></th>
            <th class="indice-actions"><?= esc_html__('Action', 'chassesautresor-com'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php
        $previous_group = null;
        foreach ($indices as $indice) :
            $indice_rank = (int) get_post_meta($indice->ID, 'indice_rank', true);
            $timestamp   = function_exists('cta_post_local_timestamp')
                ? cta_post_local_timestamp($indice)
                : strtotime($indice->post_date);
            $locale      = function_exists('determine_locale')
                ? determine_locale()
                : (function_exists('get_locale') ? get_locale() : 'fr_FR');
            $date_format = str_starts_with($locale, 'en') ? 'm/d/y' : 'd/m/y';
            $date_value  = function_exists('wp_date')
                ? wp_date($date_format, $timestamp)
                : date($date_format, $timestamp);
            $time_value  = function_exists('wp_date')
                ? wp_date('H:i', $timestamp)
                : date('H:i', $timestamp);
            $img_id  = get_field('indice_image', $indice->ID);
            $img_url = '';
            if ($img_id) {
                $img_url = wp_get_attachment_image_url($img_id, 'thumbnail') ?: '';
            }

            $indice_title = get_indice_title($indice);
            $contenu      = wp_strip_all_tags(get_field('indice_contenu', $indice->ID) ?: '');
            $dispo   = get_field('indice_disponibilite', $indice->ID) ?: 'immediate';

            $date_raw   = get_field('indice_date_disponibilite', $indice->ID) ?: '';
            $dt         = null;
            $date_dispo = '';
            if ($date_raw) {
                $dt = convertir_en_datetime($date_raw);
                if ($dt) {
                    $date_dispo = $dt->format('Y-m-d\\TH:i');
                }
            }

            $etat       = get_field('indice_cache_etat_systeme', $indice->ID) ?: '';
            $prereq_ids = [];
            $prereq_raw = get_field('indice_acces_pre_requis', $indice->ID);
            if (is_array($prereq_raw)) {
                foreach ($prereq_raw as $prereq_item) {
                    if (is_object($prereq_item)) {
                        $prereq_ids[] = (int) ($prereq_item->ID ?? 0);
                    } elseif (is_array($prereq_item)) {
                        $prereq_ids[] = (int) ($prereq_item['ID'] ?? 0);
                    } else {
                        $prereq_ids[] = (int) $prereq_item;
                    }
                }
            }
            $prereq_ids = array_values(array_filter($prereq_ids));
            $effect = class_exists(ChassesAuTresor\Core\Content\HintEffectService::class)
                ? (new ChassesAuTresor\Core\Content\HintEffectService())->find((int) $indice->ID)
                : null;
            $delay_minutes = (int) (get_field('indice_delai_minutes', $indice->ID) ?: 0);
            $delay_anchor = (string) (get_field('indice_delai_ancrage', $indice->ID) ?: 'aucun');
            $etat_class = 'etiquette-error';
            $etat_label = __($etat, 'chassesautresor-com');
            if ($etat === 'accessible') {
                $etat_class = 'etiquette-success';
            } elseif ($etat === 'programme' || $etat === 'programmé') {
                $etat_class = 'etiquette-pending';
                if ($dt instanceof DateTimeInterface) {
                    $format     = get_option('date_format') . ' ' . get_option('time_format');
                    $date_label = function_exists('wp_date')
                        ? wp_date($format, $dt->getTimestamp())
                        : date($format, $dt->getTimestamp());
                    $etat_label = sprintf(
                        /* translators: %s: scheduled date */
                        __('programmé le %s', 'chassesautresor-com'),
                        $date_label
                    );
                } else {
                    $etat_label = __('programmé', 'chassesautresor-com');
                }
            }

            $cible_type  = get_field('indice_cible_type', $indice->ID) === 'enigme' ? 'enigme' : 'chasse';
            $linked_id   = 0;
            $cible_label = $cible_type === 'enigme'
                ? __('Énigme', 'chassesautresor-com')
                : __('Chasse', 'chassesautresor-com');
            $linked_html = '';
            $enigme_id = 0;
            $step_id = $cible_type === 'enigme' ? (int) get_field('indice_etape_linked', $indice->ID) : 0;
            $linked      = $cible_type === 'enigme'
                ? get_field('indice_enigme_linked', $indice->ID)
                : get_field('indice_chasse_linked', $indice->ID);
            if ($linked) {
                if (is_array($linked)) {
                    $first     = $linked[0] ?? null;
                    $linked_id = is_array($first) ? ($first['ID'] ?? 0) : $first;
                } else {
                    $linked_id = $linked;
                }
                if (!empty($linked_id)) {
                    if ($cible_type === 'enigme') {
                        $enigme_id = (int) $linked_id;
                    }
                    $linked_title = get_the_title($linked_id);
                    $linked_html  = '<a href="' . esc_url(get_permalink($linked_id)) . '">' .
                        esc_html($linked_title) . '</a>';
                }
            }
            if ($step_id > 0) {
                $cible_label = __('Étape', 'chassesautresor-com');
                $linked_html = '<span>' . esc_html(
                    html_entity_decode((string) get_the_title($step_id), ENT_QUOTES, 'UTF-8')
                ) . '</span>';
            }
            $group_id = $enigme_id;
            if ($cible_type !== 'enigme') {
                if (is_object($linked_id) && isset($linked_id->ID)) {
                    $group_id = (int) $linked_id->ID;
                } elseif (is_numeric($linked_id)) {
                    $group_id = (int) $linked_id;
                } else {
                    $group_id = 0;
                }
            }
            $order_group = ($cible_type === 'enigme' ? 'enigme:' : 'chasse:') . $group_id;
            if ($objet_type !== 'enigme' && $previous_group !== $order_group) {
                $group_title = __('Toute la chasse', 'chassesautresor-com');
                if ($cible_type === 'enigme' && $enigme_id > 0) {
                    $group_title = html_entity_decode((string) get_the_title($enigme_id), ENT_QUOTES, 'UTF-8');
                }
                echo '<tr class="indice-group-row"><th colspan="5">' . esc_html($group_title) . '</th></tr>';
                $previous_group = $order_group;
            }
            $empty_label = '';
            if (trim($contenu) === '') {
                $empty_label = $img_id
                    ? __('Image seule', 'chassesautresor-com')
                    : __('Sans contenu', 'chassesautresor-com');
            }
            $step_label = $step_id > 0
                ? html_entity_decode((string) get_the_title($step_id), ENT_QUOTES, 'UTF-8')
                : '';
        ?>
        <tr data-indice-id="<?= esc_attr((string) $indice->ID); ?>" data-order-group="<?= esc_attr($order_group); ?>">
            <td class="indice-title">
                <a href="<?= esc_url(get_permalink($indice)); ?>"><?= esc_html($indice_title); ?></a>
                <?php if ($step_label !== '') : ?>
                    <span class="indice-step" title="<?= esc_attr($step_label); ?>"><?= esc_html($step_label); ?></span>
                <?php endif; ?>
            </td>
            <?php if ($empty_label !== '') : ?>
                <td class="indice-text"><strong class="indice-empty-label"><?= esc_html($empty_label); ?></strong></td>
            <?php else : ?>
                <?php echo cta_render_proposition_cell($contenu, false, 90); ?>
            <?php endif; ?>
            <td class="indice-state">
                <span class="etiquette <?= esc_attr($etat_class); ?>"><?= esc_html($etat_label); ?></span>
            </td>
            <td class="indice-date" title="<?= esc_attr($date_value . ' ' . sprintf(__('à %s', 'chassesautresor-com'), $time_value)); ?>">
                <?= esc_html($date_value); ?>
            </td>
            <td class="indice-actions">
                <div class="indice-action-buttons">
                    <button
                        type="button"
                        class="indice-reorder-handle"
                        draggable="true"
                        title="<?= esc_attr__('Glisser pour changer l’ordre', 'chassesautresor-com'); ?>"
                        aria-label="<?= esc_attr__('Glisser pour changer l’ordre', 'chassesautresor-com'); ?>"
                    >
                        <span aria-hidden="true">⋮⋮</span>
                    </button>
                    <button
                        type="button"
                        class="indice-move-up"
                        aria-label="<?= esc_attr(sprintf(__('Monter %s', 'chassesautresor-com'), $indice_title)); ?>"
                        title="<?= esc_attr(sprintf(__('Monter %s', 'chassesautresor-com'), $indice_title)); ?>"
                    >
                        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="indice-move-down"
                        aria-label="<?= esc_attr(sprintf(__('Descendre %s', 'chassesautresor-com'), $indice_title)); ?>"
                        title="<?= esc_attr(sprintf(__('Descendre %s', 'chassesautresor-com'), $indice_title)); ?>"
                    >
                        <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="badge-action edit"
                        data-objet-type="<?= esc_attr($objet_type); ?>"
                        data-objet-id="<?= esc_attr($objet_id); ?>"
                        data-objet-titre="<?= esc_attr($objet_titre); ?>"
                        data-indice-id="<?= esc_attr($indice->ID); ?>"
                        data-indice-rang="<?= esc_attr($indice_rank); ?>"
                        data-indice-image="<?= esc_attr($img_id); ?>"
                        data-indice-image-url="<?= esc_attr($img_url); ?>"
                        data-indice-contenu="<?= esc_attr($contenu); ?>"
                        data-indice-disponibilite="<?= esc_attr($dispo); ?>"
                        data-indice-date="<?= esc_attr($date_dispo); ?>"
                        data-indice-prerequis="<?= esc_attr(implode(',', $prereq_ids)); ?>"
                        data-indice-delai="<?= esc_attr((string) $delay_minutes); ?>"
                        data-indice-delai-ancrage="<?= esc_attr($delay_anchor); ?>"
                        data-indice-effet="<?= esc_attr($effect === null ? '' : (string) wp_json_encode($effect)); ?>"
                        data-indice-cible="<?= esc_attr($cible_type); ?>"
                        data-enigme-id="<?= esc_attr((string) $enigme_id); ?>"
                        data-indice-etape="<?= esc_attr((string) $step_id); ?>"
                        title="<?= esc_attr__('Éditer', 'chassesautresor-com'); ?>"
                        aria-label="<?= esc_attr(sprintf(__('Éditer %s', 'chassesautresor-com'), $indice_title)); ?>"
                    >
                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="badge-action delete"
                        data-indice-id="<?= esc_attr($indice->ID); ?>"
                        data-confirm="<?= esc_attr__('Supprimer cet indice ?', 'chassesautresor-com'); ?>"
                        title="<?= esc_attr__('Supprimer', 'chassesautresor-com'); ?>"
                        aria-label="<?= esc_attr(sprintf(__('Supprimer %s', 'chassesautresor-com'), $indice_title)); ?>"
                    >
                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<p class="indice-order-status" role="status" aria-live="polite"></p>
<?php echo cta_render_pager($page, $pages, 'indices-pager'); ?>
