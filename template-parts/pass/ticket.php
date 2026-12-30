<?php
/**
 * The pass, drawn as a ticket. Used before and after the purchase.
 *
 * Args: hunt_id, holder, price, stamp (empty before the purchase),
 * saving (price per player of a captain pass, when it is cheaper),
 * seats (more than 1 for a captain pass), team (its name, once known).
 */

defined('ABSPATH') || exit;

$hunt_id = (int) ($args['hunt_id'] ?? 0);
if ($hunt_id <= 0) {
    return;
}

$holder  = trim((string) ($args['holder'] ?? ''));
$price   = trim((string) ($args['price'] ?? ''));
$saving  = trim((string) ($args['saving'] ?? ''));
$stamp   = trim((string) ($args['stamp'] ?? ''));
$seats   = max(1, (int) ($args['seats'] ?? 1));
$team    = trim((string) ($args['team'] ?? ''));
$opening = function_exists('cat_hunt_opening_label') ? cat_hunt_opening_label($hunt_id) : '';
$titled  = \ChassesAuTresor\Core\Site\HuntTitledImage::id($hunt_id) > 0;
$image   = \ChassesAuTresor\Core\Site\HuntTitledImage::idOrHuntImage($hunt_id);
$art     = $image > 0 ? (string) wp_get_attachment_image_url($image, 'large') : '';
?>
<article class="pass-ticket" aria-label="<?php esc_attr_e('Votre pass', 'chassesautresor-com'); ?>">
    <div class="pass-ticket__art<?php echo $titled ? ' pass-ticket__art--titled' : ''; ?>">
        <?php if ($art !== '') : ?>
            <img src="<?php echo esc_url($art); ?>" alt="" decoding="async">
        <?php endif; ?>
        <?php if ($stamp !== '') : ?>
            <p class="pass-ticket__stamp"><?php echo esc_html($stamp); ?></p>
        <?php endif; ?>
    </div>
    <div class="pass-ticket__body">
        <p class="pass-ticket__kind"><?php
            $seats > 1
                ? esc_html_e('Pass capitaine', 'chassesautresor-com')
                : esc_html_e('Pass joueur', 'chassesautresor-com');
        ?></p>
        <h2 class="pass-ticket__title"><?php echo esc_html(get_the_title($hunt_id)); ?></h2>
        <?php if ($holder !== '') : ?>
            <p class="pass-ticket__holder">
                <?php
                printf(
                    /* translators: %s: name of the player. */
                    esc_html__('Au nom de %s', 'chassesautresor-com'),
                    '<strong>' . esc_html($holder) . '</strong>'
                );
                ?>
            </p>
        <?php endif; ?>
        <?php if ($team !== '') : ?>
            <p class="pass-ticket__holder">
                <?php
                printf(
                    /* translators: %s: name of the team. */
                    esc_html__('Équipe %s', 'chassesautresor-com'),
                    '<strong>' . esc_html($team) . '</strong>'
                );
                ?>
            </p>
        <?php endif; ?>
        <ul class="pass-ticket__list">
            <?php if ($seats > 1) : ?>
                <li>
                    <?php
                    echo esc_html(sprintf(
                        /* translators: %d: number of players. */
                        __('%d joueurs, chacun sur son compte', 'chassesautresor-com'),
                        $seats
                    ));
                    ?>
                </li>
            <?php endif; ?>
            <li><?php esc_html_e('Le webtoon complet', 'chassesautresor-com'); ?></li>
            <li><?php esc_html_e('Toutes les énigmes', 'chassesautresor-com'); ?></li>
            <li><?php esc_html_e('La validation de vos réponses', 'chassesautresor-com'); ?></li>
        </ul>
    </div>
    <dl class="pass-ticket__stub">
        <div>
            <dt><?php esc_html_e('Ouverture', 'chassesautresor-com'); ?></dt>
            <dd>
                <?php echo esc_html($opening !== '' ? $opening : __('Accès immédiat', 'chassesautresor-com')); ?>
            </dd>
        </div>
        <?php if ($price !== '') : ?>
            <div class="pass-ticket__price">
                <dt><?php esc_html_e('Prix total', 'chassesautresor-com'); ?></dt>
                <dd><?php echo esc_html($price); ?></dd>
            </div>
        <?php endif; ?>
        <?php if ($price !== '' && $saving !== '') : ?>
            <div class="pass-ticket__saving">
                <dt class="screen-reader-text"><?php esc_html_e('Prix par joueur', 'chassesautresor-com'); ?></dt>
                <dd><?php echo esc_html($saving); ?></dd>
            </div>
        <?php endif; ?>
    </dl>
</article>
