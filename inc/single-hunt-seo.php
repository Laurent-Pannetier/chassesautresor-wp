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
    $page_url = $seo['url'] !== '' ? $seo['url'] : home_url('/');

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
 * What the homepage says about the featured hunt, from the values edited on the site.
 *
 * @return array<string, mixed>|null Null while no hunt is featured.
 */
function cta_front_page_hunt_facts(): ?array
{
    $hunt_id = function_exists('cat_get_primary_hunt_id') ? (int) cat_get_primary_hunt_id() : 0;
    if ($hunt_id <= 0 || !function_exists('get_field') || get_post_status($hunt_id) !== 'publish') {
        return null;
    }

    $start = function_exists('wp_timezone') ? DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        (string) get_post_meta($hunt_id, 'chasse_infos_date_debut', true),
        wp_timezone()
    ) : false;
    $prices = ['single' => null, 'team' => null];
    if (class_exists(ChassesAuTresor\Core\Passes\PassSettings::class)
        && function_exists('cat_hunt_requires_pass')
        && cat_hunt_requires_pass($hunt_id)
    ) {
        $settings = ChassesAuTresor\Core\Passes\PassSettings::get();
        $prices['single'] = ChassesAuTresor\Core\Passes\PassProduct::find($settings['product_id']);
        $prices['team'] = cat_team_pass_is_sold()
            ? ChassesAuTresor\Core\Passes\PassProduct::find($settings['team_product_id'])
            : null;
    }

    return [
        'id' => $hunt_id,
        'title' => html_entity_decode((string) get_the_title($hunt_id), ENT_QUOTES, 'UTF-8'),
        'start' => $start instanceof DateTimeImmutable ? $start : null,
        'amount' => cat_hunt_reward_amount_label(get_field('chasse_infos_recompense_valeur', $hunt_id)),
        'reward' => trim((string) get_field('chasse_infos_recompense_titre', $hunt_id)),
        'reward_detail' => trim((string) get_field('chasse_infos_recompense_detail', $hunt_id)),
        'single' => $prices['single'],
        'team' => $prices['team'],
    ];
}

/** Gives the site homepage a title that names the hunt. */
function cta_filter_front_page_document_title(string $title): string
{
    $facts = is_front_page() ? cta_front_page_hunt_facts() : null;
    if ($facts === null) {
        return $title;
    }

    return $facts['amount'] === ''
        ? sprintf(
            /* translators: 1: hunt title, 2: website name. */
            __('%1$s : chasse au trésor en BD | %2$s', 'chassesautresor-com'),
            $facts['title'],
            get_bloginfo('name')
        )
        : sprintf(
            /* translators: 1: hunt title, 2: value of the treasure, 3: website name. */
            __('%1$s : chasse au trésor en BD, %2$s à gagner | %3$s', 'chassesautresor-com'),
            $facts['title'],
            $facts['amount'],
            get_bloginfo('name')
        );
}
add_filter('pre_get_document_title', 'cta_filter_front_page_document_title', 21);

/** @param array<string, mixed> $facts */
function cta_front_page_description(array $facts): string
{
    $text = sprintf(
        /* translators: %s: hunt title. */
        __('%s, chasse au trésor en ligne dans une BD : énigmes à résoudre de chez vous, coffre enterré en France.', 'chassesautresor-com'),
        $facts['title']
    );
    if ($facts['start'] instanceof DateTimeImmutable) {
        $text .= ' ' . sprintf(
            /* translators: %s: opening date. */
            __('Départ le %s.', 'chassesautresor-com'),
            wp_date('j F Y', $facts['start']->getTimestamp())
        );
    }

    return $text;
}

/**
 * Questions shown on the homepage, and repeated word for word in the structured data.
 *
 * @return array<int, array{question:string,answer:string}>
 */
function cta_front_page_faq(): array
{
    $facts = cta_front_page_hunt_facts();
    if ($facts === null) {
        return [];
    }

    $faq = [[
        'question' => __('Faut-il se déplacer ?', 'chassesautresor-com'),
        'answer' => __(
            'Non, pas avant la toute fin : les énigmes se résolvent depuis chez vous. '
            . 'Un seul déplacement est nécessaire, pour déterrer le coffre, caché quelque part en France métropolitaine.',
            'chassesautresor-com'
        ),
    ]];

    $product = ChassesAuTresor\Core\Passes\PassProduct::class;
    $team = __('Oui : seul ou en équipe, jusqu’à 6 joueurs.', 'chassesautresor-com');
    if ($facts['team'] !== null) {
        $team .= ' ' . sprintf(
            /* translators: 1: number of passes, 2: price. */
            __('Le pass capitaine réunit %1$d pass pour %2$s.', 'chassesautresor-com'),
            $product::seats($facts['team']),
            $product::priceLabel($facts['team'])
        );
    }
    $faq[] = ['question' => __('Peut-on jouer en équipe ?', 'chassesautresor-com'), 'answer' => $team];

    if ($facts['single'] !== null) {
        $faq[] = [
            'question' => __('Combien ça coûte ?', 'chassesautresor-com'),
            'answer' => sprintf(
                /* translators: %s: price of the pass. */
                __(
                    'Le pass coûte %s par joueur. C’est le seul paiement : ni indice ni essai n’est vendu ensuite.',
                    'chassesautresor-com'
                ),
                $product::priceLabel($facts['single'])
            ),
        ];
    }
    if ($facts['start'] instanceof DateTimeImmutable) {
        $faq[] = [
            'question' => __('Quand la chasse commence-t-elle ?', 'chassesautresor-com'),
            'answer' => sprintf(
                /* translators: 1: date, 2: time. */
                __(
                    'Le %1$s à %2$s, heure de Paris. Elle dure jusqu’à la découverte du coffre, sans date limite.',
                    'chassesautresor-com'
                ),
                wp_date('j F Y', $facts['start']->getTimestamp()),
                $facts['start']->format('i') === '00'
                    ? $facts['start']->format('G') . ' h'
                    : $facts['start']->format('G \h i')
            ),
        ];
    }
    if ($facts['amount'] !== '') {
        $detail = $facts['reward_detail'] === '' ? '' : ' : ' . $facts['reward_detail'];
        $faq[] = [
            'question' => __('Que gagne-t-on ?', 'chassesautresor-com'),
            'answer' => sprintf(
                /* translators: 1: value of the treasure, 2: what it is made of, starting with a colon, or nothing. */
                __('Un lot de %1$s%2$s.', 'chassesautresor-com'),
                $facts['amount'],
                $detail
            ),
        ];
    }
    $faq[] = [
        'question' => __('Les enfants peuvent-ils jouer ?', 'chassesautresor-com'),
        'answer' => __(
            'Oui, avec l’accord de leurs parents. Un adulte achète leur pass et les accompagne pour le déplacement final.',
            'chassesautresor-com'
        ),
    ];

    return $faq;
}

/**
 * Prints the description, share and structured data of the site homepage.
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

    $facts       = cta_front_page_hunt_facts();
    $title       = $facts === null
        ? (string) get_bloginfo('name')
        : cta_filter_front_page_document_title((string) get_bloginfo('name'));
    $description = $facts === null
        ? trim((string) get_bloginfo('description'))
        : cta_front_page_description($facts);
    $page_url    = home_url('/');
    $image       = get_stylesheet_directory_uri() . '/assets/images/balezes/partage-antre-de-feu-1200x630.jpg';

    if ($facts !== null) {
        printf('<link rel="canonical" href="%s">' . "\n", esc_url($page_url));
        printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
    }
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

    if ($facts !== null) {
        printf(
            '<script type="application/ld+json">%s</script>' . "\n",
            wp_json_encode(
                cta_front_page_structured_data($facts, $description, $image),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
            )
        );
    }
}
add_action('wp_head', 'cta_render_front_page_metadata', 2);

/**
 * @param array<string, mixed> $facts
 * @return array<string, mixed>
 */
function cta_front_page_structured_data(array $facts, string $description, string $image): array
{
    $url = home_url('/');
    $organization = [
        '@type' => 'Organization',
        '@id' => $url . '#organisateur',
        'name' => get_bloginfo('name'),
        'url' => $url,
        'logo' => get_stylesheet_directory_uri() . '/assets/images/balezes/icon-512.png',
    ];
    $pages = function_exists('cta_social_links') ? array_column(cta_social_links(false), 'url') : [];
    if ($pages !== []) {
        $organization['sameAs'] = $pages;
    }
    $graph = [
        $organization,
        [
            '@type' => 'WebSite',
            '@id' => $url . '#site',
            'name' => get_bloginfo('name'),
            'url' => $url,
            'inLanguage' => 'fr-FR',
            'publisher' => ['@id' => $organization['@id']],
        ],
    ];

    if ($facts['start'] instanceof DateTimeImmutable) {
        $event = [
            '@type' => 'Event',
            'name' => sprintf(
                /* translators: %s: hunt title. */
                __('%s, chasse au trésor', 'chassesautresor-com'),
                $facts['title']
            ),
            'description' => $description,
            'startDate' => $facts['start']->format(DATE_ATOM),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
            'location' => ['@type' => 'VirtualLocation', 'url' => $url],
            'image' => $image,
            'url' => $url,
            'inLanguage' => 'fr-FR',
            'organizer' => ['@id' => $organization['@id']],
        ];
        // An offer is announced only while anyone can buy it.
        $on_sale = function_exists('cat_pass_sales_are_open') && cat_pass_sales_are_open();
        foreach ($on_sale ? array_filter([$facts['single'], $facts['team']]) : [] as $pass) {
            $event['offers'][] = [
                '@type' => 'Offer',
                'name' => $pass->get_name(),
                'price' => number_format((float) $pass->get_price(), 2, '.', ''),
                'priceCurrency' => 'EUR',
                'availability' => 'https://schema.org/InStock',
                'url' => $url,
            ];
        }
        $graph[] = $event;
    }

    $graph[] = [
        '@type' => 'FAQPage',
        'mainEntity' => array_map(
            static fn(array $entry): array => [
                '@type' => 'Question',
                'name' => $entry['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $entry['answer']],
            ],
            cta_front_page_faq()
        ),
    ];

    return ['@context' => 'https://schema.org', '@graph' => $graph];
}

/** Whether the current request is the free prologue. */
function cta_is_prologue_page(): bool
{
    return is_singular('enigme')
        && class_exists(ChassesAuTresor\Core\Demo\DemoHunt::class)
        && ChassesAuTresor\Core\Demo\DemoHunt::isRiddle((int) get_queried_object_id());
}

/** Prints the share tags of the prologue: fixed words and picture, whatever the player has found. */
function cta_render_prologue_metadata(): void
{
    if (!cta_is_prologue_page()) {
        return;
    }

    $title = __('Antre de Feu : le prologue gratuit', 'chassesautresor-com');
    $description = __(
        'Prologue gratuit : quatre énigmes en BD. Sauras-tu ouvrir la grande porte ?',
        'chassesautresor-com'
    );
    $image = get_stylesheet_directory_uri() . '/assets/images/balezes/partage-prologue-1200x630.jpg';

    printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
    printf('<meta property="og:type" content="website">' . "\n");
    printf('<meta property="og:title" content="%s">' . "\n", esc_attr($title));
    printf('<meta property="og:url" content="%s">' . "\n", esc_url(ChassesAuTresor\Core\Demo\DemoHunt::url()));
    printf('<meta property="og:description" content="%s">' . "\n", esc_attr($description));
    printf('<meta property="og:image" content="%s">' . "\n", esc_url($image));
    printf('<meta property="og:image:width" content="1200">' . "\n");
    printf('<meta property="og:image:height" content="630">' . "\n");
    printf('<meta name="twitter:card" content="summary_large_image">' . "\n");
    printf('<meta name="twitter:title" content="%s">' . "\n", esc_attr($title));
    printf('<meta name="twitter:description" content="%s">' . "\n", esc_attr($description));
    printf('<meta name="twitter:image" content="%s">' . "\n", esc_url($image));
}
add_action('wp_head', 'cta_render_prologue_metadata', 2);

/** The public rules have no post of their own, so WordPress prints no canonical address. */
function cta_render_rules_metadata(): void
{
    if (!function_exists('cta_shell_location_is_current') || !cta_shell_location_is_current('reglement')) {
        return;
    }

    printf('<link rel="canonical" href="%s">' . "\n", esc_url(home_url('/reglement/')));
    printf(
        '<meta name="description" content="%s">' . "\n",
        esc_attr__(
            'Le règlement de la chasse au trésor : pass, équipes, déroulement, lot et conditions pour gagner.',
            'chassesautresor-com'
        )
    );
}
add_action('wp_head', 'cta_render_rules_metadata', 2);

/**
 * Whether search engines may keep this page.
 *
 * Only a short list is public. Riddles, steps, hints and accounts are refused by
 * default, in every mode, so a new kind of page never reaches a search engine by accident.
 * One exception: the free prologue, while it is open to everyone.
 */
function cta_page_is_indexable(): bool
{
    if (!class_exists(ChassesAuTresor\Core\Site\PublicSitemap::class)) {
        return false;
    }
    if (is_404() || is_search() || is_feed() || is_attachment() || is_archive() || is_singular(['indice', 'solution'])) {
        return false;
    }
    if (is_singular('enigme')
        && !(cta_is_prologue_page() && ChassesAuTresor\Core\Demo\DemoHunt::isPublic())
    ) {
        return false;
    }

    $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $home = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
    if ($home !== '' && str_starts_with($path, $home)) {
        $path = substr($path, strlen($home));
    }

    return ChassesAuTresor\Core\Site\PublicSitemap::isIndexable($path);
}

/**
 * @param array<string, mixed> $robots
 * @return array<string, mixed>
 */
function cta_development_robots(array $robots): array
{
    if (cta_page_is_indexable()) {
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
    if (headers_sent() || is_robots() || (string) get_query_var('sitemap') !== '' || cta_page_is_indexable()) {
        return;
    }

    header('X-Robots-Tag: noindex, nofollow, noarchive');
}
// Before every redirect, so that even a refused address carries the instruction.
add_action('template_redirect', 'cta_development_robots_header', -10);
