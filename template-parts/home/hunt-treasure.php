<?php
/**
 * Homepage treasure section for the featured hunt.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$huntId = isset($args['chasse_id']) ? (int) $args['chasse_id'] : 0;
if ($huntId <= 0 || !function_exists('get_field')) {
    return;
}

$text = trim((string) get_field('chasse_infos_recompense_texte', $huntId, false));
if ($text === '') {
    return;
}

$title = trim((string) get_field('chasse_infos_recompense_titre', $huntId));
$value = get_field('chasse_infos_recompense_valeur', $huntId);
$amount = function_exists('cat_hunt_reward_amount_label')
    ? cat_hunt_reward_amount_label($value)
    : '';
$valueLabel = trim((string) get_field('chasse_infos_recompense_valeur_libelle', $huntId));
if ($valueLabel === '') {
    $valueLabel = __('Valeur estimée', 'chassesautresor-com');
}
$imageId = function_exists('cat_hunt_reward_image_id')
    ? cat_hunt_reward_image_id(get_field('chasse_infos_recompense_image', $huntId))
    : 0;
$imageHtml = $imageId > 0
    ? wp_get_attachment_image($imageId, 'large', false, ['class' => 'single-hunt-home__treasure-image'])
    : '';
$caption = $imageId > 0 ? trim((string) wp_get_attachment_caption($imageId)) : '';
$headingId = 'single-hunt-treasure-title';
?>
<section
    class="single-hunt-home__treasure<?php echo $imageHtml !== '' ? '' : ' single-hunt-home__treasure--text'; ?>"
    aria-labelledby="<?php echo esc_attr($title !== '' ? $headingId : 'single-hunt-treasure-eyebrow'); ?>"
>
    <div class="conteneur single-hunt-home__treasure-grid">
        <?php if ($imageHtml !== '') : ?>
            <figure class="single-hunt-home__treasure-figure">
                <?php echo $imageHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php if ($caption !== '') : ?>
                    <figcaption><?php echo esc_html($caption); ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endif; ?>
        <div class="single-hunt-home__treasure-copy">
            <p class="single-hunt-home__eyebrow" id="single-hunt-treasure-eyebrow">
                <?php esc_html_e('Le trésor', 'chassesautresor-com'); ?>
            </p>
            <?php if ($title !== '') : ?>
                <h2 id="<?php echo esc_attr($headingId); ?>"><?php echo esc_html($title); ?></h2>
            <?php endif; ?>
            <div class="single-hunt-home__description single-hunt-home__treasure-text">
                <?php echo wp_kses_post(wpautop(esc_html($text))); ?>
            </div>
            <?php if ($amount !== '') : ?>
                <dl class="single-hunt-home__treasure-value">
                    <div>
                        <dt><?php echo esc_html($valueLabel); ?></dt>
                        <dd><?php echo esc_html($amount); ?></dd>
                    </div>
                </dl>
            <?php endif; ?>
        </div>
    </div>
</section>
