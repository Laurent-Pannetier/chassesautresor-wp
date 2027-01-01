<?php
/**
 * Site homepage, independent of any hunt.
 *
 * The featured hunt reuses the former non-engaged presentation.
 * Head hunts and relegated hunts follow as cards.
 */

defined('ABSPATH') || exit;

get_header();

$groups = function_exists('cat_site_home_hunt_groups')
    ? cat_site_home_hunt_groups()
    : ['featured' => 0, 'head' => [], 'others' => []];
$featuredId = (int) ($groups['featured'] ?? 0);
$headIds = is_array($groups['head'] ?? null) ? $groups['head'] : [];
$otherIds = is_array($groups['others'] ?? null) ? $groups['others'] : [];
$frontPage = get_queried_object();
$editorialContent = '';
$editorialFromPage = false;
if (class_exists(\ChassesAuTresor\Core\Site\SiteHomeCompositionService::class)) {
    $editorialContent = (new \ChassesAuTresor\Core\Site\SiteHomeCompositionService())->editorialText();
}
if ($editorialContent === '' && $frontPage instanceof WP_Post) {
    $editorialContent = trim((string) apply_filters('the_content', $frontPage->post_content));
    $editorialFromPage = $editorialContent !== '';
} elseif ($editorialContent !== '') {
    $editorialContent = wpautop(esc_html($editorialContent));
}

if ($featuredId <= 0 || get_post_type($featuredId) !== 'chasse') {
    ?>
    <main id="home-page" class="site-home site-home--empty single-hunt-home single-hunt-home--empty">
        <section class="site-home__empty single-hunt-home__empty conteneur" aria-labelledby="site-home-empty-title">
            <p class="site-home__eyebrow"><?php esc_html_e('Prochainement', 'chassesautresor-com'); ?></p>
            <h1 id="site-home-empty-title">
                <?php esc_html_e('Une nouvelle chasse au trésor se prépare.', 'chassesautresor-com'); ?>
            </h1>
            <p>
                <?php esc_html_e(
                    'Revenez bientôt pour découvrir l’aventure et ses premières énigmes.',
                    'chassesautresor-com'
                ); ?>
            </p>
            <?php if (function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor()) : ?>
                <?php
                if (function_exists('cat_render_showcase_countdown')) {
                    cat_render_showcase_countdown('empty');
                }
                if (function_exists('cat_render_registration_notify_form')) {
                    cat_render_registration_notify_form();
                }
                ?>
            <?php endif; ?>
        </section>
    </main>
    <?php
    get_footer();
    return;
}

$userId = get_current_user_id();
if (function_exists('cat_refresh_hunt_status_if_stale')) {
    cat_refresh_hunt_status_if_stale($featuredId);
}
$huntInfo = function_exists('preparer_infos_affichage_chasse')
    ? preparer_infos_affichage_chasse($featuredId, $userId)
    : [];
$description = (string) ($huntInfo['description'] ?? '');
$cta = function_exists('cta_get_primary_hunt_cta')
    ? cta_get_primary_hunt_cta($featuredId, $userId)
    : ['cta_html' => '', 'cta_message' => '', 'type' => ''];
$finalCtaHtml = (string) ($cta['cta_html'] ?? '');
if ($finalCtaHtml !== '' && function_exists('cat_prepare_homepage_hero_cta')) {
    $finalCtaHtml = cat_prepare_homepage_hero_cta($finalCtaHtml);
}
$engagementError = isset($_GET['erreur'])
    ? sanitize_text_field(wp_unslash((string) $_GET['erreur']))
    : '';
$featuredIsDraft = function_exists('cat_site_home_hunt_is_unpublished')
    && cat_site_home_hunt_is_unpublished($featuredId);
$isDemoMode = function_exists('cat_is_demo_mode') && cat_is_demo_mode();
$isShowcaseVisitor = function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor();
?>
<main id="home-page" class="site-home single-hunt-home">
    <?php
    if (function_exists('cat_hunt_winner_notice_html')) {
        echo cat_hunt_winner_notice_html($featuredId, 'single-hunt-home__winner-notice');
    }
    ?>
    <?php if ($featuredIsDraft) : ?>
        <div class="single-hunt-home__demo-notice" role="status">
            <div class="conteneur">
                <?php
                esc_html_e(
                    'Cette chasse est encore en brouillon. Les joueurs ne la voient pas.',
                    'chassesautresor-com'
                );
                ?>
            </div>
        </div>
    <?php elseif ($isDemoMode && !$isShowcaseVisitor) : ?>
        <div class="single-hunt-home__demo-notice" role="status">
            <div class="conteneur">
                <?php
                echo esc_html(
                    function_exists('cat_is_presale_mode') && cat_is_presale_mode()
                        ? __('Prévente : vous voyez la chasse avant son ouverture, les joueurs non.', 'chassesautresor-com')
                        : __('Site fermé : seule l’équipe voit la chasse.', 'chassesautresor-com')
                );
                ?>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($engagementError === 'points_insuffisants') : ?>
        <div class="single-hunt-home__access-error" role="alert">
            <div class="conteneur">
                <?php
                esc_html_e(
                    'Vous n’avez pas les points nécessaires pour participer à cette chasse.',
                    'chassesautresor-com'
                );
                ?>
            </div>
        </div>
    <?php elseif ($engagementError === 'engagement') : ?>
        <div class="single-hunt-home__access-error" role="alert">
            <div class="conteneur">
                <?php
                esc_html_e(
                    'L’engagement n’a pas pu être enregistré.',
                    'chassesautresor-com'
                );
                ?>
            </div>
        </div>
    <?php endif; ?>
    <?php
    get_template_part('template-parts/home/test-player-vision');
    if (class_exists(\ChassesAuTresor\Core\Demo\DemoInvitation::class)) {
        get_template_part(
            'template-parts/home/demo-invitation',
            null,
            ['invitation' => \ChassesAuTresor\Core\Demo\DemoInvitation::forUser((int) $userId)]
        );
    }
    ?>
    <section class="single-hunt-home__story" aria-labelledby="single-hunt-story-title">
        <div class="conteneur single-hunt-home__story-grid">
            <div>
                <p class="single-hunt-home__eyebrow"><?php esc_html_e('Votre mission', 'chassesautresor-com'); ?></p>
                <h2 id="single-hunt-story-title">
                    <?php esc_html_e('Une histoire à lire, un trésor à trouver', 'chassesautresor-com'); ?>
                </h2>
                <?php if ($description !== '') : ?>
                    <div class="single-hunt-home__description">
                        <?php echo wp_kses_post(apply_filters('the_content', $description)); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($cta['cta_message'])) : ?>
                    <div class="single-hunt-home__cta-message">
                        <?php echo wp_kses_post($cta['cta_message']); ?>
                    </div>
                <?php endif; ?>
            </div>
            <ol
                class="single-hunt-steps"
                aria-label="<?php esc_attr_e('Comment participer', 'chassesautresor-com'); ?>"
            >
                <li>
                    <span>1</span>
                    <div>
                        <h3><?php esc_html_e('Rejoignez la chasse', 'chassesautresor-com'); ?></h3>
                        <p>
                            <?php
                            esc_html_e(
                                'Connectez-vous puis confirmez votre participation.',
                                'chassesautresor-com'
                            );
                            ?>
                        </p>
                    </div>
                </li>
                <li>
                    <span>2</span>
                    <div>
                        <h3><?php esc_html_e('Explorez les énigmes', 'chassesautresor-com'); ?></h3>
                        <p>
                            <?php
                            esc_html_e(
                                'Progressez à votre rythme et débloquez la suite du parcours.',
                                'chassesautresor-com'
                            );
                            ?>
                        </p>
                    </div>
                </li>
                <li>
                    <span>3</span>
                    <div>
                        <h3><?php esc_html_e('Trouvez le trésor', 'chassesautresor-com'); ?></h3>
                        <p>
                            <?php
                            esc_html_e(
                                'Rassemblez vos découvertes pour aller au bout de l’aventure.',
                                'chassesautresor-com'
                            );
                            ?>
                        </p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <?php
    get_template_part(
        'template-parts/home/hunt-treasure',
        null,
        ['chasse_id' => (int) $featuredId]
    );
    ?>

    <?php if ($editorialContent !== '') : ?>
        <section
            class="single-hunt-home__editorial"
            aria-label="<?php esc_attr_e('À propos du site', 'chassesautresor-com'); ?>"
        >
            <div class="conteneur entry-content">
                <?php
                if (!empty($editorialFromPage)) {
                    echo $editorialContent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                } else {
                    echo wp_kses_post($editorialContent);
                }
                ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($headIds !== []) : ?>
        <section class="site-home__head conteneur" aria-labelledby="site-home-head-title">
            <h2 id="site-home-head-title" class="screen-reader-text">
                <?php esc_html_e('En tête', 'chassesautresor-com'); ?>
            </h2>
            <ul class="site-home__cards">
                <?php foreach ($headIds as $huntId) : ?>
                    <?php
                    get_template_part(
                        'template-parts/home/site-hunt-card',
                        null,
                        ['chasse_id' => (int) $huntId, 'head' => true]
                    );
                    ?>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($otherIds !== []) : ?>
        <section class="site-home__others conteneur" aria-labelledby="site-home-others-title">
            <h2 id="site-home-others-title" class="screen-reader-text">
                <?php esc_html_e('Autres chasses', 'chassesautresor-com'); ?>
            </h2>
            <ul class="site-home__cards">
                <?php foreach ($otherIds as $huntId) : ?>
                    <?php
                    get_template_part(
                        'template-parts/home/site-hunt-card',
                        null,
                        ['chasse_id' => (int) $huntId]
                    );
                    ?>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php
    get_template_part(
        'template-parts/home/hunt-reviews',
        null,
        ['chasse_id' => (int) $featuredId]
    );
    ?>

    <?php get_template_part('template-parts/home/faq'); ?>

    <section class="single-hunt-home__final-cta" aria-labelledby="single-hunt-final-title">
        <div class="conteneur">
            <p class="single-hunt-home__eyebrow"><?php esc_html_e('Prêt à partir ?', 'chassesautresor-com'); ?></p>
            <h2 id="single-hunt-final-title">
                <?php esc_html_e('Votre prochaine découverte commence ici.', 'chassesautresor-com'); ?>
            </h2>
            <?php
            $rulesUrl = function_exists('cat_hunt_rules_public_url') ? cat_hunt_rules_public_url() : '';
            $rulesLink = $rulesUrl === '' ? '' : sprintf(
                '<p class="showcase-rules"><a href="%s">%s</a></p>',
                esc_url($rulesUrl),
                esc_html__('Lire le règlement', 'chassesautresor-com')
            );
            ?>
            <div class="single-hunt-home__actions single-hunt-home__actions--centered">
                <?php if ($isShowcaseVisitor) : ?>
                    <?php
                    $showcasePass = function_exists('cat_render_showcase_pass') && cat_render_showcase_pass();
                    $priceLine = !$showcasePass && function_exists('cat_pass_upcoming_price_line')
                        ? cat_pass_upcoming_price_line()
                        : '';
                    if ($priceLine !== '') {
                        printf('<p class="showcase-price">%s</p>', esc_html($priceLine));
                    }
                    echo $rulesLink; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    if (!$showcasePass && function_exists('cat_render_registration_notify_form')) {
                        cat_render_registration_notify_form();
                    }
                    ?>
                <?php else : ?>
                    <?php echo $finalCtaHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php echo $rulesLink; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php endif; ?>
                <?php
                $isRegistered = $userId > 0
                    && function_exists('utilisateur_est_engage_dans_chasse')
                    && utilisateur_est_engage_dans_chasse($userId, (int) $featuredId);
                $wantsNotice = $isShowcaseVisitor
                    && function_exists('cat_registration_notice_is_wanted')
                    && cat_registration_notice_is_wanted();
                $discordLine = $isRegistered ? '' : cta_discord_sentence_html(
                    $wantsNotice
                        /* translators: %s: link to Discord. */
                        ? __('En attendant le départ, venez discuter sur %s.', 'chassesautresor-com')
                        /* translators: %s: link to Discord. */
                        : __('Envie d’en parler avant de vous lancer ? Rejoignez les joueurs sur %s.', 'chassesautresor-com')
                );
                if ($discordLine !== '') {
                    echo '<p class="showcase-rules">' . $discordLine . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                $newsLinks = cta_social_links(false);
                if ($newsLinks !== []) :
                    ?>
                    <div class="site-home__social">
                        <p><?php esc_html_e('Suivez les nouvelles', 'chassesautresor-com'); ?></p>
                        <?php get_template_part('template-parts/common/social-icons', null, ['links' => $newsLinks]); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php
get_footer();
