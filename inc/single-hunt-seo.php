<?php

/**
 * SEO metadata for the single-hunt homepage.
 *
 * @package chassesautresor.com
 */

defined('ABSPATH') || exit;

/**
 * Whether the current request is a hunt homepage.
 */
function cta_is_single_hunt_homepage(): bool
{
    return function_exists('is_singular')
        && is_singular('chasse')
        && function_exists('cat_is_single_hunt_mode')
        && cat_is_single_hunt_mode();
}

/**
 * Returns the main hunt metadata used by the document head.
 *
 * @return array{id: int, title: string, description: string, url: string, image: string}
 */
function cta_get_single_hunt_seo_data(): array
{
    $hunt_id = function_exists('cat_current_public_hunt_id')
        ? cat_current_public_hunt_id()
        : (function_exists('cat_get_primary_hunt_id') ? cat_get_primary_hunt_id() : 0);

    if ($hunt_id <= 0) {
        return [
            'id'          => 0,
            'title'       => get_bloginfo('name'),
            'description' => get_bloginfo('description'),
            'url'         => home_url('/'),
            'image'       => '',
        ];
    }

    $raw_description = function_exists('get_field')
        ? get_field('chasse_principale_description', $hunt_id)
        : '';

    if (!$raw_description) {
        $raw_description = get_the_excerpt($hunt_id);
    }

    $description = wp_trim_words(wp_strip_all_tags((string) $raw_description), 32, '…');
    $image       = get_the_post_thumbnail_url($hunt_id, 'full');

    if (!$image && function_exists('get_field')) {
        $image_data = get_field('chasse_principale_image', $hunt_id);

        if (is_array($image_data)) {
            $image = (string) ($image_data['url'] ?? '');
        } elseif ($image_data) {
            $image = (string) wp_get_attachment_image_url((int) $image_data, 'full');
        }
    }

    return [
        'id'          => $hunt_id,
        'title'       => get_the_title($hunt_id),
        'description' => $description,
        'url'         => $hunt_id > 0 && function_exists('get_permalink')
            ? (string) get_permalink($hunt_id)
            : home_url('/'),
        'image'       => (string) $image,
    ];
}

/**
 * Gives the homepage a title centered on the primary hunt.
 */
function cta_filter_single_hunt_document_title(string $title): string
{
    if (!cta_is_single_hunt_homepage()) {
        return $title;
    }

    $seo = cta_get_single_hunt_seo_data();

    return sprintf(
        /* translators: 1: hunt title, 2: website name. */
        __('%1$s — Chasse au trésor | %2$s', 'chassesautresor-com'),
        $seo['title'],
        get_bloginfo('name')
    );
}
add_filter('pre_get_document_title', 'cta_filter_single_hunt_document_title', 20);

/**
 * Prints social, indexing and structured metadata for the single-hunt homepage.
 */
function cta_render_single_hunt_metadata(): void
{
    if (!cta_is_single_hunt_homepage()) {
        return;
    }

    $seo      = cta_get_single_hunt_seo_data();
    $is_demo  = function_exists('cat_is_demo_mode') && cat_is_demo_mode();
    $page_url = $seo['url'] !== '' ? $seo['url'] : home_url('/');

    if ($is_demo) {
        echo '<meta name="robots" content="noindex,nofollow,noarchive">' . "\n";
    }

    if ($seo['description']) {
        printf('<meta name="description" content="%s">' . "\n", esc_attr($seo['description']));
    }

    printf('<meta property="og:type" content="website">' . "\n");
    printf('<meta property="og:title" content="%s">' . "\n", esc_attr($seo['title']));
    printf('<meta property="og:url" content="%s">' . "\n", esc_url($page_url));

    if ($seo['description']) {
        printf('<meta property="og:description" content="%s">' . "\n", esc_attr($seo['description']));
    }

    if ($seo['image']) {
        printf('<meta property="og:image" content="%s">' . "\n", esc_url($seo['image']));
    }

    $structured_data = [
        '@context'   => 'https://schema.org',
        '@type'      => 'WebPage',
        'name'       => $seo['title'],
        'description' => $seo['description'],
        'url'        => $page_url,
        'mainEntity' => [
            '@type' => 'CreativeWork',
            'name'  => $seo['title'],
            'url'   => $seo['id'] > 0 ? get_permalink($seo['id']) : $page_url,
        ],
    ];

    if ($seo['image']) {
        $structured_data['image'] = $seo['image'];
        $structured_data['mainEntity']['image'] = $seo['image'];
    }

    printf(
        '<script type="application/ld+json">%s</script>' . "\n",
        wp_json_encode($structured_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    );
}
add_action('wp_head', 'cta_render_single_hunt_metadata', 2);

/**
 * Prints Open Graph tags for the site homepage.
 *
 * A hunt homepage keeps its own tags, so this returns before printing a second set.
 */
function cta_render_front_page_metadata(): void
{
    if (!function_exists('is_front_page') || !is_front_page()) {
        return;
    }

    if (cta_is_single_hunt_homepage()) {
        return;
    }

    $title       = (string) get_bloginfo('name');
    $description = trim((string) get_bloginfo('description'));
    $page_url    = home_url('/');
    $image       = get_stylesheet_directory_uri() . '/assets/images/balezes/partage-1200x630.png';

    printf('<meta property="og:type" content="website">' . "\n");
    printf('<meta property="og:title" content="%s">' . "\n", esc_attr($title));
    printf('<meta property="og:url" content="%s">' . "\n", esc_url($page_url));

    if ($description !== '') {
        printf('<meta property="og:description" content="%s">' . "\n", esc_attr($description));
    }

    printf('<meta property="og:image" content="%s">' . "\n", esc_url($image));
    printf('<meta property="og:image:width" content="1200">' . "\n");
    printf('<meta property="og:image:height" content="630">' . "\n");
    printf('<meta name="twitter:card" content="summary_large_image">' . "\n");
}
add_action('wp_head', 'cta_render_front_page_metadata', 2);

/**
 * Development mode keeps the whole site out of search indexes.
 *
 * @param array<string, mixed> $robots
 * @return array<string, mixed>
 */
function cta_development_robots(array $robots): array
{
    if (!function_exists('cat_is_development_mode') || !cat_is_development_mode()) {
        return $robots;
    }

    $robots['noindex'] = true;
    $robots['nofollow'] = true;
    $robots['noarchive'] = true;

    return $robots;
}
add_filter('wp_robots', 'cta_development_robots');

function cta_development_robots_header(): void
{
    if (!function_exists('cat_is_development_mode') || !cat_is_development_mode()) {
        return;
    }
    if (headers_sent()) {
        return;
    }

    header('X-Robots-Tag: noindex, nofollow, noarchive');
}
add_action('template_redirect', 'cta_development_robots_header', 0);
