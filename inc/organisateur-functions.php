<?php
defined( 'ABSPATH' ) || exit;

// ==================================================
// 📚 SOMMAIRE DU FICHIER : organisateur-functions.php
// ==================================================
//
//  📦 CHARGEMENT DES DONNEES
//  📦 GESTION DEMANDES DE CONVERSION
//  📩 FORMULAIRE DE CONTACT ORGANISATEUR (WPForms)
//


// ==================================================
// 📦 CHARGEMENT DES DONNEES
// ==================================================
/**
 * 🔹 enqueue_script_header_organisateur_ui
 */
 
/**
 * 🧭 Enfile le script UI de navigation pour le header organisateur.
 *
 * Ce script gère :
 * – l’affichage dynamique de la section #presentation
 * – l’activation du lien actif dans le menu nav
 *
 * Chargé uniquement sur les CPT `organisateur` et `chasse`, quel que soit l’utilisateur.
 *
 * @hook wp_enqueue_scripts
 * @return void
 */
function enqueue_script_header_organisateur_ui() {
    if (is_singular(['organisateur', 'chasse', 'enigme'])) {
        $path = '/assets/js/header-organisateur-ui.js';
        wp_enqueue_script(
            'header-organisateur-ui',
            get_stylesheet_directory_uri() . $path,
            [],
            filemtime(get_stylesheet_directory() . $path),
            true
        );
    }
}
add_action('wp_enqueue_scripts', 'enqueue_script_header_organisateur_ui');




// ==================================================
// 📩 FORMULAIRE DE CONTACT ORGANISATEUR (WPForms)
// ==================================================
/**
 * 🔹 get_organisateur_id_by_contact_email → retrouve l’ID organisateur à partir de l’email de contact.
 * 🔹 filtrer_destinataire_contact_organisateur → modifie le destinataire du mail via WPForms (email ACF ou auteur, BCC admin)
 */

/**
 * Récupère l'ID d'un organisateur à partir de son email de contact public.
 *
 * Cette fonction recherche d'abord un CPT "organisateur" dont le champ ACF
 * `profil_public_email_contact` correspond à l'email fourni. Si rien n'est trouvé,
 * on tente une correspondance avec l'email de l'auteur du CPT.
 *
 * @param string|null $email Email de contact fourni dans l'URL.
 *
 * @return int|null ID du CPT organisateur correspondant ou null si introuvable.
 */
function get_organisateur_id_by_contact_email(?string $email): ?int
{
    $sanitized = sanitize_email((string) $email);

    if ($sanitized === '') {
        return null;
    }

    static $cache = [];
    $cache_key = strtolower($sanitized);

    if (array_key_exists($cache_key, $cache)) {
        return $cache[$cache_key];
    }

    $query = get_posts([
        'post_type'      => 'organisateur',
        'post_status'    => ['publish', 'pending', 'draft'],
        'meta_key'       => 'profil_public_email_contact',
        'meta_value'     => $sanitized,
        'meta_compare'   => '=',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'suppress_filters' => false,
    ]);

    if (!empty($query)) {
        $organisateur_id = (int) $query[0];
        $cache[$cache_key] = $organisateur_id;

        return $organisateur_id;
    }

    $user = get_user_by('email', $sanitized);

    if ($user) {
        $organisateur_id = get_organisateur_from_user((int) $user->ID);

        if ($organisateur_id) {
            $cache[$cache_key] = (int) $organisateur_id;

            return (int) $organisateur_id;
        }
    }

    $cache[$cache_key] = null;

    return null;
}

/**
 * Génére une liste hiérarchique des chasses d'un organisateur.
 *
 * Exemple de sortie :
 * - Organisateur (3 chasses)
 *   - Chasse 1 (4 énigmes)
 *   - Chasse 2 (2 énigmes)
 *
 * @param int $organisateur_id ID de l'organisateur.
 * @return string HTML contenant la liste ou chaîne vide si non valide.
 */
function generer_liste_chasses_hierarchique($organisateur_id) {
    if (!$organisateur_id || get_post_type($organisateur_id) !== 'organisateur') {
        return '';
    }

    $query = get_chasses_de_organisateur($organisateur_id);
    $nombre_chasses = $query->found_posts ?? 0;

    $out  = '<ul class="liste-chasses-hierarchique">';
    $out .= '<li>';
    $out .= 'Organisateur : <a href="' . esc_url(get_permalink($organisateur_id)) . '">' . esc_html(get_the_title($organisateur_id)) . '</a> ';
    $out .= '(' . sprintf(_n('%d chasse', '%d chasses', $nombre_chasses, 'text-domain'), $nombre_chasses) . ')';

    if ($nombre_chasses > 0) {
        $out .= '<ul>';
        foreach ($query->posts as $chasse_id) {
            $chasse_id    = (int) $chasse_id;
            $chasse_titre = get_the_title($chasse_id);
            $nb_enigmes   = count(recuperer_enigmes_associees($chasse_id));
            $out         .= '<li>';
            $out         .= 'Chasse : <a href="' . esc_url(get_permalink($chasse_id)) . '">' . esc_html($chasse_titre) . '</a> ';
            $out         .= '(' . sprintf(_n('%d énigme', '%d énigmes', $nb_enigmes, 'text-domain'), $nb_enigmes) . ')';
            $out         .= '</li>';
        }
        $out .= '</ul>';
    }

    $out .= '</li></ul>';

    return $out;
}
