<?php
defined( 'ABSPATH' ) || exit;

$slug = cta_current_legal_page();
$page = cta_legal_pages()[$slug] ?? null;
if ($page === null) {
    return;
}

$text = cta_legal_sections(cta_mask_emails((string) apply_filters('the_content', get_the_content())));
?>
<div class="legal">
    <nav class="legal__tabs" aria-label="<?php esc_attr_e('Pages légales', 'chassesautresor-com'); ?>">
        <?php foreach (cta_legal_tabs() as $tab) : ?>
            <a href="<?php echo esc_url($tab['url']); ?>"<?php echo $tab['slug'] === $slug ? ' aria-current="page"' : ''; ?>>
                <?php echo esc_html($tab['label']); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <header class="legal__panel<?php echo $page['image'] === '' ? ' legal__panel--plain' : ''; ?>">
        <?php if ($page['line'] !== '') : ?>
            <p class="legal__line"><?php echo esc_html($page['line']); ?></p>
        <?php endif; ?>
        <?php if ($page['image'] !== '') : ?>
            <img class="legal__image" src="<?php echo esc_url(get_theme_file_uri('assets/images/' . $page['image'])); ?>" alt="" width="1148" height="857">
        <?php endif; ?>
        <h1 class="legal__title"><?php echo esc_html($page['label']); ?></h1>
    </header>

    <?php
    if ($slug === 'privacy-policy') {
        get_template_part('template-parts/legal/privacy-summary');
    }
    ?>

    <div class="legal__body">
        <?php if (count($text['sections']) > 2) : ?>
            <nav class="legal__summary" aria-label="<?php esc_attr_e('Sommaire', 'chassesautresor-com'); ?>">
                <?php foreach ($text['sections'] as $section) : ?>
                    <a href="#<?php echo esc_attr($section['id']); ?>"><?php echo esc_html($section['title']); ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <div class="legal__text">
            <?php echo $text['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        </div>
    </div>
</div>
