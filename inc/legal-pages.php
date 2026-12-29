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

/** The contact page of the site itself, not the one opened for an organizer. */
function cta_is_site_contact_page(): bool
{
    return function_exists('is_page') && is_page('contact') && empty($_GET['email_organisateur']);
}

/**
 * Tabs for the legal pages that are published.
 *
 * @return array<int, array{slug:string, label:string, url:string}>
 */
function cta_legal_tabs(): array
{
    $tabs = [];
    foreach (cta_legal_pages() as $slug => $page) {
        $url = cta_get_footer_page_url($slug);
        if ($url !== '') {
            $tabs[] = ['slug' => $slug, 'label' => $page['label'], 'url' => $url];
        }
    }

    return $tabs;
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

/**
 * Write e-mail addresses as HTML codes: same text and link for a reader, harder to collect for a simple robot.
 */
function cta_mask_emails(string $html): string
{
    return (string) preg_replace_callback(
        '/[a-z0-9._%+-]+@[a-z0-9-]+(?:\.[a-z0-9-]+)+/i',
        static fn (array $match): string => implode('', array_map(
            static fn (string $char): string => '&#' . ord($char) . ';',
            str_split($match[0])
        )),
        $html
    );
}
