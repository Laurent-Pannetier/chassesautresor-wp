<?php
/**
 * Identité visuelle balezes.com : fichiers du thème, icône du site.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

/**
 * URL d'un fichier de la charte, dans assets/images/balezes/.
 */
function cta_brand_asset_url(string $file): string
{
    return get_stylesheet_directory_uri() . '/assets/images/balezes/' . ltrim($file, '/');
}

/**
 * Icône du site, choisie selon la taille demandée par WordPress.
 *
 * @param string $url     URL fournie par WordPress, ignorée.
 * @param int    $size    Taille demandée, en pixels.
 * @param int    $blog_id Identifiant du site, inutilisé.
 */
function cta_filter_site_icon_url($url, $size = 512, $blog_id = 0): string
{
    unset($url, $blog_id);

    $size = (int) $size;
    if ($size <= 32) {
        $file = 'icon-32.png';
    } elseif ($size <= 180) {
        $file = 'icon-180.png';
    } elseif ($size <= 192) {
        $file = 'icon-192.png';
    } else {
        $file = 'icon-512.png';
    }

    return cta_brand_asset_url($file);
}
add_filter('get_site_icon_url', 'cta_filter_site_icon_url', 10, 3);
