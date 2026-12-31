<?php
/**
 * Icons leading to the official social pages. Plain links: no script, no cookie.
 *
 * @package chassesautresor
 *
 * @var array $args {
 *     @type array<int, array{label:string,url:string,icon:string}> $links Links to show.
 * }
 */

defined('ABSPATH') || exit;

$links = is_array($args['links'] ?? null) ? $args['links'] : [];
if ($links === []) {
    return;
}
?>
<ul class="social-icons">
    <?php foreach ($links as $link) : ?>
        <li>
            <a
                href="<?php echo esc_url($link['url']); ?>"
                target="_blank"
                rel="noopener"
                title="<?php echo esc_attr($link['label']); ?>"
                aria-label="<?php
                    /* translators: %s: name of the network. */
                    echo esc_attr(sprintf(__('%s (nouvel onglet)', 'chassesautresor-com'), $link['label']));
                ?>"
            ><i class="<?php echo esc_attr($link['icon']); ?>" aria-hidden="true"></i></a>
        </li>
    <?php endforeach; ?>
</ul>
