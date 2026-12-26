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

$published = [];
$closed = [];
foreach ($treated as $row) {
    if ((string) ($row['statut'] ?? '') === 'publie') {
        $published[] = $row;
    } else {
        $closed[] = $row;
    }
}

$perPage = 10;
$page = isset($_GET['avis_page']) ? max(1, (int) $_GET['avis_page']) : 1;
$pages = max(1, (int) ceil(count($published) / $perPage));
if ($page > $pages) {
    $page = $pages;
}
$pagePublished = array_slice($published, ($page - 1) * $perPage, $perPage);

$renderAuthor = static function (array $row): string {
    $author = get_userdata((int) ($row['user_id'] ?? 0));
    if (!$author) {
        return '';
    }
    $name = trim((string) $author->display_name);

    return $name !== '' ? $name : (string) $author->user_login;
};

$renderReasonOptions = static function (array $reasons): void {
    echo '<option value="">' . esc_html__('Choisir un motif', 'chassesautresor-com') . '</option>';
    foreach ($reasons as $key => $label) {
        echo '<option value="' . esc_attr($key) . '">' . esc_html($label) . '</option>';
    }
};
?>
<?php if ($showPending) : ?>
<section class="hunt-review-moderation edition-animation-section" aria-labelledby="hunt-review-moderation-title">
    <h3 id="hunt-review-moderation-title"><?php esc_html_e('Avis à relire', 'chassesautresor-com'); ?></h3>
    <?php foreach ($pending as $row) : ?>
        <article class="hunt-review-moderation__item">
            <p>
                <strong><?php echo esc_html($renderAuthor($row)); ?></strong>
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
                            <?php $renderReasonOptions($reasons); ?>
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
<section class="hunt-review-moderation edition-animation-section" aria-labelledby="hunt-review-treated-title">
    <h3 id="hunt-review-treated-title"><?php esc_html_e('Avis publiés', 'chassesautresor-com'); ?></h3>
    <p class="hunt-review-moderation__home-count">
        <?php echo esc_html(cta_hunt_review_home_status_text($featuredCount, $publishedCount)); ?>
    </p>
    <?php if ($published === []) : ?>
        <p><?php esc_html_e('Aucun avis publié.', 'chassesautresor-com'); ?></p>
    <?php endif; ?>
    <?php foreach ($pagePublished as $row) : ?>
        <?php
        $text = (string) ($row['texte'] ?? '');
        $excerpt = function_exists('mb_substr') ? mb_substr($text, 0, 90) : substr($text, 0, 90);
        $onHome = (int) ($row['accueil_ordre'] ?? 0) > 0;
        ?>
        <details class="hunt-review-moderation__item hunt-review-moderation__published">
            <summary>
                <strong><?php echo esc_html($renderAuthor($row)); ?></strong>
                <?php echo esc_html(cta_hunt_review_readable_date((string) ($row['updated_at'] ?? ''))); ?>
                <?php echo cat_hunt_review_stars_html((int) ($row['note'] ?? 0)); // phpcs:ignore ?>
                <span><?php echo esc_html($excerpt); ?><?php echo strlen($text) > 90 ? '…' : ''; ?></span>
                <?php if ($onHome) : ?>
                    <span class="hunt-review-moderation__home-tag"><?php esc_html_e('Sur l’accueil', 'chassesautresor-com'); ?></span>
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
                <p><?php esc_html_e('Une mauvaise note ou une critique n’est pas un motif de retrait.', 'chassesautresor-com'); ?></p>
                <label>
                    <?php esc_html_e('Motif de retrait', 'chassesautresor-com'); ?>
                    <select name="motif" required>
                        <?php $renderReasonOptions($reasons); ?>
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
    <?php if ($pages > 1) : ?>
        <nav class="hunt-review-moderation__pager" aria-label="<?php esc_attr_e('Pages des avis publiés', 'chassesautresor-com'); ?>">
            <?php for ($i = 1; $i <= $pages; $i++) : ?>
                <?php
                $url = add_query_arg('avis_page', (string) $i);
                ?>
                <a href="<?php echo esc_url($url); ?>"<?php echo $i === $page ? ' aria-current="page"' : ''; ?>>
                    <?php echo esc_html((string) $i); ?>
                </a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>

    <?php if ($closed !== []) : ?>
        <details class="hunt-review-moderation__closed">
            <summary><?php esc_html_e('Avis refusés et retirés', 'chassesautresor-com'); ?></summary>
            <?php foreach ($closed as $row) : ?>
                <article class="hunt-review-moderation__item">
                    <p>
                        <strong><?php echo esc_html($renderAuthor($row)); ?></strong>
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
    <?php endif; ?>
</section>
<?php endif; ?>
