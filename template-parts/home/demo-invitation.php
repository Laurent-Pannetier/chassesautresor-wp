<?php
/** Homepage strip inviting visitors to play the free prologue. */
defined('ABSPATH') || exit;

$invitation = is_array($args['invitation'] ?? null) ? $args['invitation'] : null;
if ($invitation === null) {
    return;
}
?>
<section class="site-home__demo" aria-labelledby="site-home-demo-title">
    <div class="conteneur site-home__demo-grid">
        <img
            class="site-home__demo-image"
            src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/prologue-porte.webp'); ?>"
            alt="<?php esc_attr_e(
                'Un petit homme en robe de bure, de dos, devant une porte géante couverte de cadenas.',
                'chassesautresor-com'
            ); ?>"
            width="900"
            height="675"
            loading="lazy"
            decoding="async"
        >
        <div>
            <p class="single-hunt-home__eyebrow"><?php esc_html_e('Le prologue', 'chassesautresor-com'); ?></p>
            <h2 id="site-home-demo-title">
                <?php esc_html_e('Jamais lu un webtoon ? Jamais ouvert un cadenas ?', 'chassesautresor-com'); ?>
            </h2>
            <p class="site-home__demo-text">
                <?php esc_html_e(
                    'Essayez le prologue. Gratuit, et sans compte pour commencer.',
                    'chassesautresor-com'
                ); ?>
            </p>
            <a class="site-home__demo-button" href="<?php echo esc_url($invitation['url']); ?>">
                <?php echo esc_html($invitation['label']); ?>
            </a>
            <?php if (!empty($invitation['team_only'])) : ?>
                <p class="site-home__demo-team">
                    <?php esc_html_e('Pour l’instant, seule l’équipe voit ce bloc.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>
