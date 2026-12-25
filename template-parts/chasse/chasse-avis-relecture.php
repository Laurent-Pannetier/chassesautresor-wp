<?php
/**
 * Hunt review moderation, hunt animation tab only.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$huntId = isset($args['chasse_id']) ? (int) $args['chasse_id'] : 0;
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
$homeMinimum = \ChassesAuTresor\Core\Reviews\HuntReviewService::HOME_MINIMUM;
$featuredLimit = \ChassesAuTresor\Core\Reviews\HuntReviewService::FEATURED_LIMIT;

$renderAuthor = static function (array $row): string {
    $author = get_userdata((int) ($row['user_id'] ?? 0));
    if (!$author) {
        return '';
    }
    $name = trim((string) $author->display_name);

    return $name !== '' ? $name : (string) $author->user_login;
};
?>
<section class="hunt-review-moderation" aria-labelledby="hunt-review-moderation-title">
    <h3 id="hunt-review-moderation-title"><?php esc_html_e('Avis à relire', 'chassesautresor-com'); ?></h3>
    <?php if ($pending === []) : ?>
        <p><?php esc_html_e('Aucun avis à relire.', 'chassesautresor-com'); ?></p>
    <?php endif; ?>
    <?php foreach ($pending as $row) : ?>
        <article class="hunt-review-moderation__item">
            <p>
                <strong><?php echo esc_html($renderAuthor($row)); ?></strong>
                <?php echo esc_html((string) ($row['updated_at'] ?? '')); ?>
                <?php echo cat_hunt_review_stars_html((int) ($row['note'] ?? 0)); // phpcs:ignore ?>
                <?php if ((int) ($row['test'] ?? 0) === 1) : ?>
                    <span><?php esc_html_e('Avis de test', 'chassesautresor-com'); ?></span>
                <?php endif; ?>
            </p>
            <p><?php echo esc_html((string) ($row['texte'] ?? '')); ?></p>
            <?php if ($service->hintFor((string) ($row['texte'] ?? ''), $huntId)) : ?>
                <p class="hunt-review-moderation__hint">
                    <?php esc_html_e('Ce texte contient une réponse attendue de la chasse.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
            <p><?php esc_html_e('Une mauvaise note ou une critique n’est pas un motif de refus.', 'chassesautresor-com'); ?></p>
            <form class="hunt-review-moderation__actions" data-hunt-review-moderate>
                <input type="hidden" name="avis_id" value="<?php echo esc_attr((string) (int) $row['id']); ?>">
                <input type="hidden" name="version" value="<?php echo esc_attr((string) (int) $row['version']); ?>">
                <label>
                    <?php esc_html_e('Motif de refus', 'chassesautresor-com'); ?>
                    <select name="motif">
                        <option value=""><?php esc_html_e('Choisir un motif', 'chassesautresor-com'); ?></option>
                        <?php foreach ($reasons as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="bouton-cta" name="decision" value="publie">
                    <?php esc_html_e('Publier', 'chassesautresor-com'); ?>
                </button>
                <button type="submit" class="bouton-texte" name="decision" value="refuse">
                    <?php esc_html_e('Refuser', 'chassesautresor-com'); ?>
                </button>
            </form>
        </article>
    <?php endforeach; ?>

    <p class="hunt-review-moderation__home-count">
        <?php
        echo esc_html(
            sprintf(
                /* translators: 1: chosen reviews, 2: maximum reviews on the homepage */
                __('%1$d avis sur %2$d choisis. Le bloc apparaît à partir de %2$d.', 'chassesautresor-com'),
                $featuredCount,
                $featuredLimit
            )
        );
        if ($publishedCount < $homeMinimum) {
            echo ' ';
            echo esc_html(
                sprintf(
                    /* translators: %d: minimum number of published reviews */
                    __('et de %d avis publiés', 'chassesautresor-com'),
                    $homeMinimum
                )
            );
        }
        ?>
    </p>
    <p><?php esc_html_e('Un avis retiré quitte l’accueil aussitôt.', 'chassesautresor-com'); ?></p>

    <h3><?php esc_html_e('Avis déjà traités', 'chassesautresor-com'); ?></h3>
    <?php if ($treated === []) : ?>
        <p><?php esc_html_e('Aucun avis traité.', 'chassesautresor-com'); ?></p>
    <?php endif; ?>
    <?php foreach ($treated as $row) : ?>
        <article class="hunt-review-moderation__item">
            <p>
                <strong><?php echo esc_html($renderAuthor($row)); ?></strong>
                <?php echo esc_html((string) ($row['statut'] ?? '')); ?>
                <?php echo cat_hunt_review_stars_html((int) ($row['note'] ?? 0)); // phpcs:ignore ?>
                <?php if ((int) ($row['test'] ?? 0) === 1) : ?>
                    <span><?php esc_html_e('Avis de test', 'chassesautresor-com'); ?></span>
                <?php endif; ?>
            </p>
            <p><?php echo esc_html((string) ($row['texte'] ?? '')); ?></p>
            <?php if ((string) ($row['statut'] ?? '') === 'publie') : ?>
                <?php $onHome = (int) ($row['accueil_ordre'] ?? 0) > 0; ?>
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
                <p>
                    <?php
                    esc_html_e(
                        'Une mauvaise note ou une critique n’est pas un motif de retrait.',
                        'chassesautresor-com'
                    );
                    ?>
                </p>
                <form class="hunt-review-moderation__actions" data-hunt-review-remove>
                    <input type="hidden" name="avis_id" value="<?php echo esc_attr((string) (int) $row['id']); ?>">
                    <label>
                        <?php esc_html_e('Motif de retrait', 'chassesautresor-com'); ?>
                        <select name="motif" required>
                            <option value=""><?php esc_html_e('Choisir un motif', 'chassesautresor-com'); ?></option>
                            <?php foreach ($reasons as $key => $label) : ?>
                                <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit" class="bouton-texte">
                        <?php esc_html_e('Retirer de la liste', 'chassesautresor-com'); ?>
                    </button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
