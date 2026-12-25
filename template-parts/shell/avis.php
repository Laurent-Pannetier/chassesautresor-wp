<?php
/**
 * Public list of published hunt reviews.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$huntId = isset($_GET['chasse']) ? (int) $_GET['chasse'] : 0;
if ($huntId <= 0 && function_exists('cat_get_primary_hunt_id')) {
    $huntId = (int) cat_get_primary_hunt_id();
}
if ($huntId <= 0 || get_post_type($huntId) !== 'chasse' || !function_exists('cat_hunt_review_service')) {
    echo '<p>' . esc_html__('Aucun avis à afficher.', 'chassesautresor-com') . '</p>';
    return;
}

$service = cat_hunt_review_service();
$repository = cat_hunt_review_repository();
$summary = $service->summary($huntId);
$page = isset($_GET['avis_page']) ? max(1, (int) $_GET['avis_page']) : 1;
$size = \ChassesAuTresor\Core\Reviews\HuntReviewService::PAGE_SIZE;
$totalPages = max(1, (int) ceil($summary['count'] / $size));
$page = min($page, $totalPages);
$rows = $repository->publishedPage($huntId, $size, ($page - 1) * $size);
$userId = (int) get_current_user_id();
$huntTitle = (string) get_the_title($huntId);
?>
<p class="hunt-review-list__hunt"><?php echo esc_html($huntTitle); ?></p>
<?php if ($summary['label'] !== '') : ?>
    <p class="hunt-review-list__summary"><?php echo esc_html($summary['label']); ?></p>
<?php endif; ?>
<p class="hunt-review-list__notice">
    <?php
    esc_html_e(
        'Avis relus avant publication. Une mauvaise note n’est jamais un motif de refus.',
        'chassesautresor-com'
    );
    ?>
</p>
<p class="hunt-review-list__order"><?php esc_html_e('Du plus récent au plus ancien.', 'chassesautresor-com'); ?></p>
<?php if ($rows === []) : ?>
    <p><?php esc_html_e('Aucun avis publié pour le moment.', 'chassesautresor-com'); ?></p>
<?php else : ?>
    <ol class="hunt-review-list">
        <?php foreach ($rows as $row) : ?>
            <?php
            $authorId = (int) ($row['user_id'] ?? 0);
            $author = $authorId > 0 ? get_userdata($authorId) : false;
            $name = '';
            if ($author) {
                $name = trim((string) $author->display_name);
                if ($name === '') {
                    $name = (string) $author->user_login;
                }
            }
            $written = (string) ($row['created_at'] ?? '');
            $published = (string) ($row['published_at'] ?? '');
            ?>
            <li class="hunt-review-list__item">
                <p class="hunt-review-list__meta">
                    <strong><?php echo esc_html($name); ?></strong>
                    <span><?php echo esc_html(str_repeat('★', (int) ($row['note'] ?? 0))); ?></span>
                </p>
                <p class="hunt-review-list__text"><?php echo esc_html((string) ($row['texte'] ?? '')); ?></p>
                <p class="hunt-review-list__dates">
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: 1: review date, 2: publication date */
                            __('Avis du %1$s, publié le %2$s', 'chassesautresor-com'),
                            $written !== '' ? mysql2date(get_option('date_format'), $written) : '',
                            $published !== '' ? mysql2date(get_option('date_format'), $published) : ''
                        )
                    );
                    ?>
                </p>
                <?php if ($userId > 0 && $userId === $authorId) : ?>
                    <button type="button" class="bouton-texte" data-hunt-review-withdraw
                        data-hunt-id="<?php echo esc_attr((string) $huntId); ?>">
                        <?php esc_html_e('Retirer mon avis', 'chassesautresor-com'); ?>
                    </button>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
<?php if ($totalPages > 1) : ?>
    <nav class="hunt-review-list__pager" aria-label="<?php esc_attr_e('Pages des avis', 'chassesautresor-com'); ?>">
        <?php if ($page > 1) : ?>
            <a href="<?php echo esc_url(add_query_arg(['chasse' => $huntId, 'avis_page' => $page - 1], home_url('/avis/'))); ?>">
                <?php esc_html_e('Précédents', 'chassesautresor-com'); ?>
            </a>
        <?php endif; ?>
        <?php if ($page < $totalPages) : ?>
            <a href="<?php echo esc_url(add_query_arg(['chasse' => $huntId, 'avis_page' => $page + 1], home_url('/avis/'))); ?>">
                <?php esc_html_e('Suivants', 'chassesautresor-com'); ?>
            </a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
