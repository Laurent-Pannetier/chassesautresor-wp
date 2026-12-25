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
                <?php echo esc_html(str_repeat('★', (int) ($row['note'] ?? 0))); ?>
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

    <h3><?php esc_html_e('Avis déjà traités', 'chassesautresor-com'); ?></h3>
    <?php if ($treated === []) : ?>
        <p><?php esc_html_e('Aucun avis traité.', 'chassesautresor-com'); ?></p>
    <?php endif; ?>
    <?php foreach ($treated as $row) : ?>
        <article class="hunt-review-moderation__item">
            <p>
                <strong><?php echo esc_html($renderAuthor($row)); ?></strong>
                <?php echo esc_html((string) ($row['statut'] ?? '')); ?>
                <?php echo esc_html(str_repeat('★', (int) ($row['note'] ?? 0))); ?>
            </p>
            <p><?php echo esc_html((string) ($row['texte'] ?? '')); ?></p>
            <?php if ((string) ($row['statut'] ?? '') === 'publie') : ?>
                <button type="button" class="bouton-texte" data-hunt-review-remove
                    data-review-id="<?php echo esc_attr((string) (int) $row['id']); ?>">
                    <?php esc_html_e('Retirer de la liste', 'chassesautresor-com'); ?>
                </button>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
