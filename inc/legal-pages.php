<?php
defined( 'ABSPATH' ) || exit;

/**
 * Legal pages: one shared layout, one comic panel per page.
 * The legal texts stay in the WordPress editor.
 *
 * @return array<string, array{label:string, image:string, line:string}>
 */
function cta_legal_pages(): array
{
    return [
        'privacy-policy' => [
            'label' => __('Confidentialité', 'chassesautresor-com'),
            'image' => 'legal-dragon.webp',
            'line'  => __('Des cookies ? Juste quelques miettes.', 'chassesautresor-com'),
        ],
        'mentions-legales' => [
            'label' => __('Mentions légales', 'chassesautresor-com'),
            'image' => 'legal-seigneur.webp',
            'line'  => __('Sur mes terres, on se présente d’abord.', 'chassesautresor-com'),
        ],
        'conditions-generales-de-vente' => [
            'label' => __('Conditions de vente', 'chassesautresor-com'),
            'image' => 'legal-sorciere.webp',
            'line'  => __('Un pacte se lit avant de se signer.', 'chassesautresor-com'),
        ],
        'reglement' => [
            'label' => __('Règlement', 'chassesautresor-com'),
            'image' => '',
            'line'  => '',
        ],
    ];
}

/** Slug of the legal page on screen, or an empty string. */
function cta_current_legal_page(): string
{
    if (!function_exists('is_page') || !is_page()) {
        return '';
    }

    $slug = (string) get_post_field('post_name', (int) get_queried_object_id());

    return array_key_exists($slug, cta_legal_pages()) ? $slug : '';
}

/**
 * Tabs for the legal pages the visitor can really open.
 *
 * @return array<int, array{slug:string, label:string, url:string}>
 */
function cta_legal_tabs(): array
{
    $tabs = [];
    foreach (cta_legal_pages() as $slug => $page) {
        if ($slug === 'conditions-generales-de-vente' && !cta_visitor_reads_sale_terms()) {
            continue;
        }

        $url = cta_get_footer_page_url($slug);
        if ($url !== '') {
            $tabs[] = ['slug' => $slug, 'label' => $page['label'], 'url' => $url];
        }
    }

    return $tabs;
}

/** While the showcase is closed, the terms of sale open together with the sales. */
function cta_visitor_reads_sale_terms(): bool
{
    if (!function_exists('cat_is_development_mode') || !cat_is_development_mode()) {
        return true;
    }

    return (function_exists('cat_user_can_access_workshop') && cat_user_can_access_workshop())
        || (function_exists('cat_pass_sales_are_open') && cat_pass_sales_are_open());
}

/**
 * Give each section title an anchor and list them for the summary.
 *
 * @return array{html:string, sections:array<int, array{id:string, title:string}>}
 */
function cta_legal_sections(string $html): array
{
    $sections = [];
    $html = (string) preg_replace_callback(
        '#<h2(?![^>]*\sid=)([^>]*)>(.*?)</h2>#is',
        static function (array $match) use (&$sections): string {
            $id = 'section-' . (count($sections) + 1);
            $sections[] = ['id' => $id, 'title' => trim(wp_strip_all_tags($match[2]))];

            return '<h2 id="' . $id . '"' . $match[1] . '>' . $match[2] . '</h2>';
        },
        $html
    );

    return ['html' => $html, 'sections' => $sections];
}
