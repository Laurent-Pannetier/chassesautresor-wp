<?php
/**
 * Three featured reviews on the homepage, for the featured hunt only.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$huntId = isset($args['chasse_id']) ? (int) $args['chasse_id'] : 0;
if (
    $huntId <= 0
    || (function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor())
    || !function_exists('cat_hunt_review_service')
) {
    return;
}

$service = cat_hunt_review_service();
$block = $service->homeBlock($huntId);
if (empty($block['visible'])) {
    return;
}

$summary = is_array($block['summary'] ?? null) ? $block['summary'] : [];
$count = (int) ($summary['count'] ?? 0);
?>
<section class="home-hunt-reviews conteneur" aria-labelledby="home-hunt-reviews-title">
    <h2 id="home-hunt-reviews-title"><?php esc_html_e('Ce qu’en disent les joueurs', 'chassesautresor-com'); ?></h2>
    <ul class="home-hunt-reviews__list">
        <?php foreach ($block['reviews'] as $row) : ?>
            <?php
            $authorId = (int) ($row['user_id'] ?? 0);
            $author = $authorId > 0 ? get_userdata($authorId) : false;
            $text = (string) ($row['texte'] ?? '');
            $excerpt = $service->excerpt($text);
            $written = (string) ($row['published_at'] ?? $row['created_at'] ?? '');
            ?>
            <li class="home-hunt-reviews__item">
                <p class="home-hunt-reviews__stars">
                    <?php echo cat_hunt_review_stars_html((int) ($row['note'] ?? 0)); // phpcs:ignore ?>
                </p>
                <?php if (!empty($excerpt['cut'])) : ?>
                    <details class="home-hunt-reviews__more">
                        <summary>
                            <span class="home-hunt-reviews__excerpt">
                                <?php echo esc_html((string) $excerpt['short']); ?>
                            </span>
                            <span class="home-hunt-reviews__toggle">
                                <?php esc_html_e('Lire la suite', 'chassesautresor-com'); ?>
                            </span>
                        </summary>
                        <p class="home-hunt-reviews__text"><?php echo esc_html($text); ?></p>
                    </details>
                <?php else : ?>
                    <p class="home-hunt-reviews__text"><?php echo esc_html($text); ?></p>
                <?php endif; ?>
                <p class="home-hunt-reviews__meta">
                    <strong><?php echo esc_html(cat_hunt_review_public_name($author)); ?></strong>
                    <?php if ($written !== '') : ?>
                        <span><?php echo esc_html(mysql2date(get_option('date_format'), $written)); ?></span>
                    <?php endif; ?>
                </p>
                <?php if ((int) ($row['test'] ?? 0) === 1) : ?>
                    <p><?php esc_html_e('Avis de test', 'chassesautresor-com'); ?></p>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="home-hunt-reviews__choice">
        <?php esc_html_e('Avis choisis par l’organisateur', 'chassesautresor-com'); ?>
    </p>
    <?php if (($summary['label'] ?? '') !== '') : ?>
        <p class="home-hunt-reviews__average"><?php echo esc_html((string) $summary['label']); ?></p>
    <?php endif; ?>
    <p>
        <a href="<?php echo esc_url(cat_hunt_review_page_url($huntId)); ?>">
            <?php
            echo esc_html(
                sprintf(
                    /* translators: %d: number of published reviews */
                    __('Lire les %d avis', 'chassesautresor-com'),
                    $count
                )
            );
            ?>
        </a>
    </p>
</section>
