<?php

defined('ABSPATH') || exit;

function cat_enigme_est_dedale(int $enigme_id): bool
{
    return (string) get_post_meta($enigme_id, 'enigme_livre', true) === 'dedale';
}

function cat_enigme_afficher_dedale(int $enigme_id): void
{
    $css = get_theme_file_uri('assets/css/dedale.css');
    $img = get_theme_file_uri('assets/js/dedale-img.js');
    $engine = get_theme_file_uri('assets/js/dedale-engine.js');
    wp_enqueue_script('dedale-img', $img, [], null, true);
    wp_register_script('dedale-engine', $engine, ['dedale-img', 'cta-success-overlay'], null, true);
    wp_localize_script('dedale-engine', 'DEDALE', [
        'rest' => esc_url_raw(rest_url('chassesautresor/v1/dedale/' . $enigme_id)),
        'nonce' => wp_create_nonce('wp_rest'),
        'enigmeId' => $enigme_id,
    ]);
    wp_enqueue_script('dedale-engine');

    $home = function_exists('cat_enigma_linked_hunt_url')
        ? cat_enigma_linked_hunt_url($enigme_id)
        : (function_exists('home_url') ? home_url('/') : '/');
    echo '<div class="page-enigme page-enigme--reader">';
    echo '<a class="galerie-enigme__home" href="' . esc_url($home) . '">';
    echo '<span class="galerie-enigme__home-icon" aria-hidden="true">&larr;</span>';
    echo '<span class="galerie-enigme__home-label">'
        . esc_html__('Accueil', 'chassesautresor-com') . '</span></a>';
    if (function_exists('utilisateur_peut_modifier_enigme') && utilisateur_peut_modifier_enigme($enigme_id)) {
        $url = function_exists('cta_shell_edition_url')
            ? cta_shell_edition_url('enigme', $enigme_id, 'parametres')
            : home_url('/outils/?enigme=' . $enigme_id . '&section=parametres');
        $icon = cat_enigme_dedale_icone_reglages();
        echo '<header class="enigme-mobile-header enigme-mobile-header--no-back">';
        echo '<div class="enigme-mobile-actions">';
        echo '<a class="enigme-mobile-edit" href="' . esc_url($url) . '" aria-label="'
            . esc_attr__('Paramètres', 'chassesautresor-com') . '">';
        echo '<span class="screen-reader-text">' . esc_html__('Paramètres', 'chassesautresor-com') . '</span>';
        echo $icon;
        echo '</a></div></header>';
        echo '<a class="bouton-edition-toggle enigme-edit-toggle--desktop" href="'
            . esc_url($url) . '" aria-label="' . esc_attr__('Paramètres', 'chassesautresor-com') . '">';
        echo '<span class="screen-reader-text">' . esc_html__('Paramètres', 'chassesautresor-com') . '</span>';
        echo $icon;
        echo '</a>';
    }

    echo '<link rel="stylesheet" href="' . esc_url($css) . '">';
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IM+Fell+English+SC'
        . '&family=IM+Fell+English:ital@0;1&family=Spectral:ital,wght@0,400;0,600;1,400&display=swap">';
    echo '<div id="dedale" class="dedale-root" data-era="1860">';
    echo '<header>';
    echo '<h1>' . esc_html__('Le Dédale des Trois Âges', 'chassesautresor-com') . '</h1>';
    echo '<div class="dial" id="dial" aria-label="' . esc_attr__('Époque', 'chassesautresor-com') . '">';
    echo '<span>1860</span><span>1890</span><span>1920</span></div>';
    echo '<div class="para" title="'
        . esc_attr__('Paradoxe : à 10, le temps vous efface', 'chassesautresor-com') . '">';
    echo esc_html__('Paradoxe', 'chassesautresor-com')
        . ' <div class="bar" id="parabar"></div> <b id="paranum">0</b></div>';
    echo '<div class="mini" id="mini"></div>';
    echo '<button id="fullend" class="ng cheat" hidden>'
        . esc_html__('Endurance au max', 'chassesautresor-com') . '</button>';
    echo '<button id="theme" class="ng" aria-label="'
        . esc_attr__('Basculer entre mode clair et mode sombre', 'chassesautresor-com') . '"></button>';
    echo '<button id="newg" class="ng">' . esc_html__('Nouvelle partie', 'chassesautresor-com') . '</button>';
    echo '</header>';
    echo '<div class="ov" id="confirm" role="dialog" aria-modal="true" aria-labelledby="cft">';
    echo '<div class="in"><h2 class="fell" id="cft">'
        . esc_html__('Démarrer une nouvelle partie ?', 'chassesautresor-com') . '</h2>';
    echo '<p>' . esc_html__(
        'L’aventure en cours sera perdue : caractéristiques, inventaire, objets cachés, Paradoxe.',
        'chassesautresor-com'
    ) . '</p>';
    echo '<div class="row"><button class="big" id="cfyes">'
        . esc_html__('Oui, recommencer', 'chassesautresor-com') . '</button>';
    echo '<button id="cfno">' . esc_html__('Annuler', 'chassesautresor-com') . '</button></div></div></div>';
    echo '<main><section class="page" id="page" aria-live="polite"><div class="body"><p>'
        . esc_html__('Ouverture du livre…', 'chassesautresor-com') . '</p></div></section>';
    echo '<aside><div class="tabs" role="tablist">';
    echo '<button class="on" data-t="fiche">' . esc_html__('Fiche', 'chassesautresor-com') . '</button>';
    echo '<button data-t="bestiaire">' . esc_html__('Bestiaire', 'chassesautresor-com') . '</button>';
    echo '<button data-t="carnet">' . esc_html__('Carnet', 'chassesautresor-com') . '</button>';
    echo '<button data-t="regles">' . esc_html__('Règles', 'chassesautresor-com') . '</button>';
    echo '</div><div class="panel" id="side"></div></aside></main>';
    echo '<div class="ov" id="ov"><div class="in" id="ovin"></div></div>';
    echo '<script>window.PIC = (k) => (k && k.startsWith("file:"))'
        . ' ? \'<img class="photo" src="\' + k.slice(5) + \'" alt=""'
        . ' onerror="this.parentNode.style.display=\\\'none\\\'">\''
        . ' : IMG(k);</script>';
    echo '</div></div>';
}

function cat_enigme_dedale_icone_reglages(): string
{
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none"'
        . ' stroke="currentColor" stroke-width="2" stroke-linecap="round"'
        . ' stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path'
        . ' d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83'
        . ' 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1'
        . ' 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65'
        . ' 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65'
        . ' 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09'
        . ' a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2'
        . ' 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65'
        . ' 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1'
        . ' 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06'
        . ' a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2'
        . ' 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>';
}
