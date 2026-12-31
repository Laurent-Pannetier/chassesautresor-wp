<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="legal contact-page">
    <header class="legal__panel contact-page__panel">
        <p class="legal__line"><?php esc_html_e('Un message ? Je m’en charge.', 'chassesautresor-com'); ?></p>
        <img class="contact-page__image" src="<?php echo esc_url(get_theme_file_uri('assets/images/contact-aigle.webp')); ?>" alt="" width="575" height="1000">
        <h1 class="legal__title"><?php esc_html_e('Contact', 'chassesautresor-com'); ?></h1>
    </header>

    <div class="contact-page__body">
        <div class="contact-page__notes">
            <section>
                <h2><?php esc_html_e('Votre pass', 'chassesautresor-com'); ?></h2>
                <p><?php esc_html_e('Un souci de commande ? Donnez son numéro, il est dans l’e-mail de confirmation.', 'chassesautresor-com'); ?></p>
            </section>
            <section>
                <h2><?php esc_html_e('Une piste à vérifier', 'chassesautresor-com'); ?></h2>
                <p><?php esc_html_e('Bec cousu : nous ne confirmons aucune piste, à personne. C’est la même règle pour tous.', 'chassesautresor-com'); ?></p>
            </section>
            <?php
            /* translators: %s: link to Discord. */
            $discord_line = cta_discord_sentence_html(__('Posez-la sur %s : la réponse servira à tout le monde.', 'chassesautresor-com'));
            if ($discord_line !== '') :
                ?>
                <section>
                    <h2><?php esc_html_e('Une question sur la chasse', 'chassesautresor-com'); ?></h2>
                    <p><?php echo $discord_line; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
                </section>
            <?php endif; ?>
        </div>
        <div class="contact-page__form">
            <?php the_content(); ?>
        </div>
    </div>
</div>
