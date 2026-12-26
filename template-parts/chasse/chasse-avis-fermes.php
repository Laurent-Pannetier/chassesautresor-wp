<?php
/**
 * Refused and withdrawn reviews for the hunt animation tab.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$closed = isset($args['closed']) && is_array($args['closed']) ? $args['closed'] : [];
if ($closed === []) {
    return;
}
?>
<details class="hunt-review-moderation__closed">
    <summary><?php esc_html_e('Avis refusés et retirés', 'chassesautresor-com'); ?></summary>
    <?php foreach ($closed as $row) : ?>
        <article class="hunt-review-moderation__item">
            <p>
                <strong><?php echo esc_html(cta_hunt_review_author_name($row)); ?></strong>
                <?php echo esc_html(cta_hunt_review_readable_date((string) ($row['updated_at'] ?? ''))); ?>
                <?php echo esc_html(cta_hunt_review_status_label((string) ($row['statut'] ?? ''))); ?>
            </p>
            <p><?php echo esc_html((string) ($row['texte'] ?? '')); ?></p>
            <p class="hunt-review-moderation__status" data-hunt-review-status role="status" aria-live="polite"></p>
            <?php
            $reason = \ChassesAuTresor\Core\Reviews\HuntReviewReasons::label((string) ($row['motif'] ?? ''));
            if ($reason !== '') :
                ?>
                <p><?php echo esc_html($reason); ?></p>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</details>
