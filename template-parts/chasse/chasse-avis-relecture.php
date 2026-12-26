<?php
/**
 * Hunt review moderation, hunt animation tab only.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$huntId = isset($args['chasse_id']) ? (int) $args['chasse_id'] : 0;
$partie = isset($args['partie']) ? (string) $args['partie'] : 'tout';
if ($huntId <= 0 || !function_exists('cat_hunt_review_repository')) {
    return;
}

$repository = cat_hunt_review_repository();
$service = cat_hunt_review_service();
$pending = $repository->listByStatus($huntId, 'en_attente');
$treated = $repository->treated($huntId);
$reasons = \ChassesAuTresor\Core\Reviews\HuntReviewReasons::labels();
$featuredCount = $service->featuredCount($huntId);
$publishedCount = $service->summary($huntId)['count'];
$showPending = $partie === 'tout' || $partie === 'relire';
$showTreated = $partie === 'tout' || $partie === 'traites';

if ($showPending && $partie === 'relire' && $pending === []) {
    return;
}

$closed = [];
foreach ($treated as $row) {
    if ((string) ($row['statut'] ?? '') !== 'publie') {
        $closed[] = $row;
    }
}

$page = isset($_GET['avis_page']) ? max(1, (int) $_GET['avis_page']) : 1;
$publishedPage = cta_hunt_review_published_page_data($huntId, $page);
?>
<?php if ($showPending) : ?>
<section class="hunt-review-moderation edition-animation-section" aria-labelledby="hunt-review-moderation-title">
    <h3 id="hunt-review-moderation-title"><?php esc_html_e('Avis à relire', 'chassesautresor-com'); ?></h3>
    <?php foreach ($pending as $row) : ?>
        <article class="hunt-review-moderation__item">
            <p>
                <strong><?php echo esc_html(cta_hunt_review_author_name($row)); ?></strong>
                <?php echo esc_html(cta_hunt_review_readable_date((string) ($row['updated_at'] ?? ''))); ?>
                <?php echo cat_hunt_review_stars_html((int) ($row['note'] ?? 0)); // phpcs:ignore ?>
                <?php if ((int) ($row['test'] ?? 0) === 1) : ?>
                    <span><?php esc_html_e('Avis de test', 'chassesautresor-com'); ?></span>
                <?php endif; ?>
            </p>
            <p><?php echo esc_html((string) ($row['texte'] ?? '')); ?></p>
            <p class="hunt-review-moderation__status" data-hunt-review-status role="status" aria-live="polite"></p>
            <?php if ($service->hintFor((string) ($row['texte'] ?? ''), $huntId)) : ?>
                <p class="hunt-review-moderation__hint">
                    <?php esc_html_e('Ce texte contient une réponse attendue de la chasse.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
            <form class="hunt-review-moderation__actions" data-hunt-review-moderate>
                <input type="hidden" name="avis_id" value="<?php echo esc_attr((string) (int) $row['id']); ?>">
                <input type="hidden" name="version" value="<?php echo esc_attr((string) (int) $row['version']); ?>">
                <div class="hunt-review-moderation__reason" data-hunt-review-reason hidden>
                    <p><?php esc_html_e('Une mauvaise note ou une critique n’est pas un motif de refus.', 'chassesautresor-com'); ?></p>
                    <label>
                        <?php esc_html_e('Motif de refus', 'chassesautresor-com'); ?>
                        <select name="motif">
                            <?php echo cta_hunt_review_reason_options_html($reasons); // phpcs:ignore ?>
                        </select>
                    </label>
                </div>
                <button type="submit" class="bouton-cta" name="decision" value="publie">
                    <?php esc_html_e('Publier', 'chassesautresor-com'); ?>
                </button>
                <button type="button" class="bouton-texte" data-hunt-review-refuse>
                    <?php esc_html_e('Refuser', 'chassesautresor-com'); ?>
                </button>
                <button type="submit" class="bouton-texte" name="decision" value="refuse" data-hunt-review-refuse-confirm hidden>
                    <?php esc_html_e('Confirmer le refus', 'chassesautresor-com'); ?>
                </button>
                <button type="button" class="bouton-texte" data-hunt-review-refuse-cancel hidden>
                    <?php esc_html_e('Annuler', 'chassesautresor-com'); ?>
                </button>
            </form>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($showTreated) : ?>
<section class="hunt-review-moderation edition-animation-section progression-table-card" aria-labelledby="hunt-review-treated-title"
    data-hunt-id="<?php echo esc_attr((string) $huntId); ?>">
    <h3 id="hunt-review-treated-title" tabindex="-1"><?php esc_html_e('Avis publiés', 'chassesautresor-com'); ?></h3>
    <p class="hunt-review-moderation__home-count">
        <?php echo esc_html(cta_hunt_review_home_status_text($featuredCount, $publishedCount)); ?>
    </p>
    <div data-hunt-review-published-list
        data-hunt-id="<?php echo esc_attr((string) $huntId); ?>"
        data-page="<?php echo esc_attr((string) $publishedPage['page']); ?>"
        data-pages="<?php echo esc_attr((string) $publishedPage['pages']); ?>">
        <?php
        get_template_part(
            'template-parts/chasse/chasse-avis-publies-liste',
            null,
            $publishedPage
        );
        ?>
    </div>

    <div data-hunt-review-closed>
        <?php get_template_part('template-parts/chasse/chasse-avis-fermes', null, ['closed' => $closed]); ?>
    </div>
</section>
<?php endif; ?>
