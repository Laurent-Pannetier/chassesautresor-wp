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
$average = round((float) ($summary['average'] ?? 0), 1);
$score = number_format($average, 1, ',', '');
$percent = function_exists('cat_hunt_review_note_percent')
    ? cat_hunt_review_note_percent($average)
    : 0;
?>
<section class="home-hunt-reviews" aria-labelledby="home-hunt-reviews-title">
    <div class="conteneur home-hunt-reviews__inner">
        <header class="home-hunt-reviews__head">
            <div>
                <p class="single-hunt-home__eyebrow"><?php esc_html_e('Ils ont joué', 'chassesautresor-com'); ?></p>
                <h2 id="home-hunt-reviews-title">
                    <?php esc_html_e('Ce qu’en disent les joueurs', 'chassesautresor-com'); ?>
                </h2>
            </div>
            <p class="home-hunt-reviews__average">
                <strong aria-hidden="true"><?php echo esc_html($score); ?></strong>
                <span aria-hidden="true">
                    <span class="home-hunt-reviews__gauge" style="--note:<?php echo esc_attr((string) $percent); ?>%">
                        ★★★★★
                    </span>
                    <span>
                        <?php
                        echo esc_html(
                            sprintf(
                                /* translators: %d: number of published reviews */
                                _n('%d avis', '%d avis', $count, 'chassesautresor-com'),
                                $count
                            )
                        );
                        ?>
                    </span>
                </span>
                <span class="screen-reader-text">
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: 1: average score, 2: review count */
                            __('Note moyenne : %1$s sur 5, %2$d avis', 'chassesautresor-com'),
                            $score,
                            $count
                        )
                    );
                    ?>
                </span>
            </p>
        </header>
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
                    <div class="home-hunt-reviews__meta">
                        <strong><?php echo esc_html(cat_hunt_review_public_name($author)); ?></strong>
                        <?php if ($written !== '') : ?>
                            <span><?php echo esc_html(mysql2date(get_option('date_format'), $written)); ?></span>
                        <?php endif; ?>
                        <?php if ((int) ($row['test'] ?? 0) === 1) : ?>
                            <span class="home-hunt-reviews__test">
                                <?php esc_html_e('Avis de test', 'chassesautresor-com'); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <footer class="home-hunt-reviews__foot">
            <span><?php esc_html_e('Avis choisis par l’organisateur', 'chassesautresor-com'); ?></span>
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
                <span aria-hidden="true">→</span>
            </a>
        </footer>
    </div>
</section>
