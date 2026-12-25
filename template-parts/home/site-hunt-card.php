<?php
/**
 * Hunt card on the site homepage.
 */

defined('ABSPATH') || exit;

$huntId = isset($args['chasse_id']) ? (int) $args['chasse_id'] : 0;
if ($huntId <= 0) {
    return;
}

$isHead = !empty($args['head']);
$title = get_the_title($huntId);
$url = function_exists('cta_get_hunt_page_url')
    ? cta_get_hunt_page_url($huntId)
    : (string) get_permalink($huntId);
$image = function_exists('cat_site_home_hunt_card_image_url')
    ? cat_site_home_hunt_card_image_url($huntId)
    : '';
$summary = function_exists('cat_site_home_hunt_card_summary')
    ? cat_site_home_hunt_card_summary($huntId)
    : '';
$badge = function_exists('cat_homepage_hunt_status_badge')
    ? cat_homepage_hunt_status_badge($huntId, true)
    : ['label' => '', 'status' => '', 'end_line' => '', 'staff_label' => '', 'staff_url' => ''];
$badgeLabel = trim((string) ($badge['label'] ?? ''));
$badgeStatus = sanitize_html_class((string) ($badge['status'] ?? ''));
$staffLabel = trim((string) ($badge['staff_label'] ?? ''));
$cardClass = 'site-home-card' . ($isHead ? ' site-home-card--head' : '');
$cardLinked = !(function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor());
$cardTag = $cardLinked ? 'a' : 'div';
?>
<li class="<?php echo esc_attr($cardClass); ?>">
    <<?php echo $cardTag; ?>
        class="site-home-card__link"
        <?php if ($cardLinked) : ?>
            href="<?php echo esc_url($url !== '' ? $url : home_url('/')); ?>"
        <?php endif; ?>
    >
        <?php if ($isHead) : ?>
            <span class="site-home-card__head-mark" aria-hidden="true">★</span>
            <span class="screen-reader-text"><?php esc_html_e('En tête', 'chassesautresor-com'); ?></span>
        <?php endif; ?>
        <span class="site-home-card__media">
            <?php if ($image !== '') : ?>
                <img
                    class="site-home-card__image"
                    src="<?php echo esc_url($image); ?>"
                    alt=""
                >
            <?php else : ?>
                <span class="site-home-card__image site-home-card__image--empty" aria-hidden="true"></span>
            <?php endif; ?>
            <?php if ($badgeLabel !== '' && $badgeStatus !== '') : ?>
                <span class="badge-statut statut-<?php echo esc_attr($badgeStatus); ?> site-home-card__status">
                    <?php echo esc_html($badgeLabel); ?>
                </span>
            <?php endif; ?>
            <?php if ($staffLabel !== '') : ?>
                <span class="badge-statut statut-revision site-home-card__staff">
                    <?php echo esc_html($staffLabel); ?>
                </span>
            <?php endif; ?>
            <span class="site-home-card__title"><?php echo esc_html($title); ?></span>
            <?php if ($summary !== '') : ?>
                <span class="site-home-card__summary"><?php echo esc_html($summary); ?></span>
            <?php endif; ?>
            <?php
            $reviewMention = function_exists('cat_hunt_review_card_mention')
                ? cat_hunt_review_card_mention($huntId)
                : '';
            ?>
            <?php if ($reviewMention !== '') : ?>
                <span class="site-home-card__reviews"><?php echo esc_html($reviewMention); ?></span>
            <?php endif; ?>
        </span>
    </<?php echo $cardTag; ?>>
</li>
