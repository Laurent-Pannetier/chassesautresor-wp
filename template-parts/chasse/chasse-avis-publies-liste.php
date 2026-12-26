<?php
/**
 * Published reviews and pager for the hunt animation tab.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$published = isset($args['published']) && is_array($args['published']) ? $args['published'] : [];
$page = isset($args['page']) ? (int) $args['page'] : 1;
$pages = isset($args['pages']) ? (int) $args['pages'] : 1;
$reasons = isset($args['reasons']) && is_array($args['reasons']) ? $args['reasons'] : [];
$empty = !empty($args['empty']);
?>
<?php if ($empty) : ?>
    <p><?php esc_html_e('Aucun avis publié.', 'chassesautresor-com'); ?></p>
<?php endif; ?>
<?php foreach ($published as $row) : ?>
    <?php
    $text = (string) ($row['texte'] ?? '');
    $excerpt = function_exists('mb_substr') ? mb_substr($text, 0, 90) : substr($text, 0, 90);
    $onHome = (int) ($row['accueil_ordre'] ?? 0) > 0;
    ?>
    <details class="hunt-review-moderation__item hunt-review-moderation__published">
        <summary>
            <strong><?php echo esc_html(cta_hunt_review_author_name($row)); ?></strong>
            <?php echo esc_html(cta_hunt_review_readable_date((string) ($row['updated_at'] ?? ''))); ?>
            <?php echo cat_hunt_review_stars_html((int) ($row['note'] ?? 0)); // phpcs:ignore ?>
            <span><?php echo esc_html($excerpt); ?><?php echo strlen($text) > 90 ? '…' : ''; ?></span>
            <?php if ($onHome) : ?>
                <span class="hunt-review-moderation__home-tag">
                    <?php esc_html_e('Sur l’accueil', 'chassesautresor-com'); ?>
                </span>
            <?php endif; ?>
        </summary>
        <p><?php echo esc_html($text); ?></p>
        <p class="hunt-review-moderation__status" data-hunt-review-status role="status" aria-live="polite"></p>
        <p><?php echo esc_html(cta_hunt_review_status_label('publie')); ?></p>
        <?php if ((int) ($row['test'] ?? 0) === 1) : ?>
            <p><?php esc_html_e('Avis de test', 'chassesautresor-com'); ?></p>
        <?php endif; ?>
        <button type="button" class="bouton-texte" data-hunt-review-feature
            data-review-id="<?php echo esc_attr((string) (int) $row['id']); ?>"
            data-accueil="<?php echo $onHome ? '0' : '1'; ?>">
            <?php
            echo esc_html(
                $onHome
                    ? __('Retirer de l’accueil', 'chassesautresor-com')
                    : __('Mettre sur l’accueil', 'chassesautresor-com')
            );
            ?>
        </button>
        <button type="button" class="bouton-texte" data-hunt-review-remove-open>
            <?php esc_html_e('Retirer l’avis…', 'chassesautresor-com'); ?>
        </button>
        <form class="hunt-review-moderation__actions" data-hunt-review-remove hidden>
            <input type="hidden" name="avis_id" value="<?php echo esc_attr((string) (int) $row['id']); ?>">
            <p>
                <?php
                esc_html_e(
                    'Une mauvaise note ou une critique n’est pas un motif de retrait.',
                    'chassesautresor-com'
                );
                ?>
            </p>
            <label>
                <?php esc_html_e('Motif de retrait', 'chassesautresor-com'); ?>
                <select name="motif" required>
                    <?php echo cta_hunt_review_reason_options_html($reasons); // phpcs:ignore ?>
                </select>
            </label>
            <button type="submit" class="bouton-texte">
                <?php esc_html_e('Retirer l’avis', 'chassesautresor-com'); ?>
            </button>
            <button type="button" class="bouton-texte" data-hunt-review-remove-cancel>
                <?php esc_html_e('Annuler', 'chassesautresor-com'); ?>
            </button>
        </form>
    </details>
<?php endforeach; ?>
<?php
if ($pages > 1 && function_exists('cta_render_pager')) {
    echo cta_render_pager( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $page,
        $pages,
        'hunt-review-moderation__pager',
        ['aria-label' => __('Pages des avis publiés', 'chassesautresor-com')]
    );
}
?>
<p class="hunt-review-moderation__page-error" data-hunt-review-page-error role="status"></p>
<p class="screen-reader-text" data-hunt-review-page-announce aria-live="polite"></p>
