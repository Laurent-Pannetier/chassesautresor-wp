<?php
defined('ABSPATH') || exit;

/**
 * ==================================================
 * 🧱 Fichier : edition-core.php
 * Description : Initialisation globale, réglages admin, formatage et outils ACF partagés.
 * ==================================================
 */
defined('ABSPATH') || exit;

//
// 🧭 SOMMAIRE
// --------------------------------------------------
// 🧱 CHARGEMENT GLOBAL & INIT ÉDITION
// 🎨 APPARENCE & RÉGLAGES ADMIN (NON-ADMIN)
// 🧮 OUTILS DE FORMATAGE GÉNÉRIQUES
// 🔧 OUTILS ACF (RELATIONS & CHAMPS GROUPE)
//


// ==================================================
// 🧱 CHARGEMENT GLOBAL & INIT ÉDITION
// ==================================================
// 🔹 forcer_chargement_acf_scripts_chasse() → Force le chargement ACF en front
// 🔹 personnaliser_acf_wysiwyg_toolbars() → Barre WYSIWYG personnalisée
// 🔹 enqueue_core_edit_scripts() → Enfile les JS mutualisés

/**
 * Charge les scripts ACF sur la page d’édition Outils (chasse, énigme ou organisateur).
 *
 * Les formulaires ACF (description, galerie) ne sont plus rendus sur la fiche publique.
 *
 * @hook wp_enqueue_scripts
 */
add_action('wp_enqueue_scripts', 'forcer_chargement_acf_scripts_chasse');
function forcer_chargement_acf_scripts_chasse()
{
  $shellId = 0;
  if (function_exists('cta_shell_edition_post_id')) {
      $shellId = cta_shell_edition_post_id('chasse');
      if ($shellId <= 0) {
          $shellId = cta_shell_edition_post_id('enigme');
      }
      if ($shellId <= 0) {
          $shellId = cta_shell_edition_post_id('organisateur');
      }
  }
  if ($shellId <= 0) {
    return;
  }
  if (!function_exists('acf_enqueue_scripts')) {
    return;
  }

  $postId = $shellId;
  if (!current_user_can('edit_post', $postId) && !(
      function_exists('utilisateur_peut_voir_panneau') && utilisateur_peut_voir_panneau($postId)
  )) {
    return;
  }

  acf_enqueue_scripts();
}

/**
 * 🎛️ Personnalise la barre d'outils ACF WYSIWYG.
 *
 * Ajoute un menu "Format" avec uniquement le choix de "Titre 3",
 * en plus des options de base : gras, souligné, liste à puces, lien.
 *
 * @param array $toolbars Les barres d'outils WYSIWYG existantes.
 * @return array Les barres d'outils modifiées.
 */
function personnaliser_acf_wysiwyg_toolbars($toolbars)
{
  $toolbars['Basic'] = array();
  $toolbars['Basic'][1] = array('formatselect', 'bold', 'underline', 'bullist', 'link', 'unlink');
  return $toolbars;
}
add_filter('acf/fields/wysiwyg/toolbars', 'personnaliser_acf_wysiwyg_toolbars');

add_filter('tiny_mce_before_init', function ($init) {
  $init['block_formats'] = 'Paragraphe=p;Titre 3=h3';
  return $init;
});


/**
 * Charge les scripts JS partagés pour l’édition frontale (texte, image, liens, etc.).
 *
 * @return void
 */
function enqueue_core_edit_scripts(array $additional = [])
{
    static $versions = [];

    $theme_uri = get_stylesheet_directory_uri();
    $theme_dir = get_stylesheet_directory();
    $lang_dir  = get_template_directory() . '/languages';

    $uses_i18n = static function ($file) {
        return file_exists($file) && strpos(file_get_contents($file), 'wp.i18n') !== false;
    };

    // Déclare les fichiers dans l’ordre des dépendances internes
    $core_scripts = [
        'helpers'          => 'helpers.js',
        'ajax'             => 'ajax.js',
        'resume'           => 'resume.js',
        'image-utils'      => 'image-utils.js',
        'date-fields'      => 'date-fields.js',
        'champ-init'       => 'champ-init.js',
        'champ-date-hooks' => 'champ-date-hooks.js',
        'modal-tabs'       => 'modal-tabs.js',
        'pager'            => 'pager.js',
    ];

    $previous_handle = null;

    foreach ($core_scripts as $handle => $filename) {
        $path = "/assets/js/core/{$filename}";
        $file = $theme_dir . $path;

        if (!isset($versions[$handle])) {
            $versions[$handle] = file_exists($file) ? filemtime($file) : null;
        }

        $deps = $previous_handle ? [$previous_handle] : [];
        if ($uses_i18n($file)) {
            $deps[] = 'wp-i18n';
        }

        wp_enqueue_script(
            $handle,
            $theme_uri . $path,
            $deps, // le script dépend du précédent
            $versions[$handle],
            true
        );
        wp_set_script_translations($handle, 'chassesautresor-com', $lang_dir);

        $previous_handle = $handle; // pour chaîner la dépendance
    }

  // Expose locale and common texts to JS (for date formatting, etc.).
  // Use WordPress current locale and convert underscore to hyphen for Intl APIs.
  $locale = function_exists('get_locale') ? get_locale() : 'fr_FR';
  $locale = str_replace('_', '-', $locale);

  if (wp_script_is('date-fields', 'enqueued')) {
      wp_localize_script(
          'date-fields',
          'catI18n',
          [
              'locale' => $locale,
              'texts'  => [
                  'unlimited' => __('Illimitée', 'chassesautresor-com'),
              ],
          ]
      );
  }

  foreach ($additional as $handle) {
    $path = "/assets/js/{$handle}.js";
    $file = $theme_dir . $path;

    if (!isset($versions[$handle])) {
      $versions[$handle] = file_exists($file) ? filemtime($file) : null;
    }

    $deps = ['helpers', 'ajax', 'champ-init'];
    if ($uses_i18n($file)) {
      $deps[] = 'wp-i18n';
    }
    if ($handle === 'indices-create' && function_exists('cat_register_planche_effects_script')) {
      cat_register_planche_effects_script();
      $effect_path = '/assets/js/indice-effet.js';
      wp_register_script(
        'indice-effet',
        $theme_uri . $effect_path,
        ['planche-effects'],
        filemtime($theme_dir . $effect_path),
        true
      );
      $deps[] = 'indice-effet';
    }

    wp_enqueue_script(
      $handle,
      $theme_uri . $path,
      $deps,
      $versions[$handle],
      true
    );
    wp_set_script_translations($handle, 'chassesautresor-com', $lang_dir);
    if ($handle === 'indices-create') {
      wp_localize_script(
        'indices-create',
        'indicesCreate',
        [
          'ajaxUrl' => admin_url('admin-ajax.php'),
          'nonce'   => wp_create_nonce('hint_management'),
          'texts'   => [
            'close'     => __('Fermer', 'chassesautresor-com'),
            'image'     => __('Choisir une image', 'chassesautresor-com'),
            'edit'      => __('Modifier', 'chassesautresor-com'),
            'remove'    => __('Supprimer', 'chassesautresor-com'),
            'contenu'   => __('Texte de l’indice', 'chassesautresor-com'),
            'immediate' => __('Immédiate', 'chassesautresor-com'),
            'differe'   => __('Différée', 'chassesautresor-com'),
            'valider'   => __('Valider', 'chassesautresor-com'),
            'mediaTitle'=> __('Sélectionner une image', 'chassesautresor-com'),
            'indiceTitre' => __('Indice #%d', 'chassesautresor-com'),
            'lieeA'            => __('liée à', 'chassesautresor-com'),
            'laChasse'         => __('la chasse', 'chassesautresor-com'),
            'lenigme'          => __('l’énigme', 'chassesautresor-com'),
            'enigmeLabel'      => __('Énigme', 'chassesautresor-com'),
            'stepLabel'        => __('Étape', 'chassesautresor-com'),
            'stepWhole'        => __('Énigme entière, après les étapes', 'chassesautresor-com'),
            'stepOption'       => __('Étape %1$d — %2$s', 'chassesautresor-com'),
            'stepLocked'       => __(
                'Le parcours est figé : l’étape de cet indice ne peut plus changer.',
                'chassesautresor-com'
            ),
            'stepInvalid'      => __('Cette étape n’appartient pas à l’énigme.', 'chassesautresor-com'),
            'stepFrozen'       => __('Le rattachement à une étape est figé.', 'chassesautresor-com'),
            'enigmePlaceholder'=> __('Sélectionner une énigme', 'chassesautresor-com'),
            'needEnigme'       => __('Sélectionnez une énigme', 'chassesautresor-com'),
            'loading'          => __('Chargement…', 'chassesautresor-com'),
            'needContent' => __('Au moins une image ou un texte nécessaire', 'chassesautresor-com'),
            'effect' => __('Effet sur la planche', 'chassesautresor-com'),
            'effectHelp' => __(
                'Une image transparente, posée sur la planche quand le joueur ouvre l’indice. '
                . 'PNG ou WebP de 1380 px de large. Si elle a la même hauteur que la planche, elle se place toute seule.',
                'chassesautresor-com'
            ),
            'effectChoose' => __('Choisir l’image de l’effet', 'chassesautresor-com'),
            'effectRemove' => __('Retirer l’effet', 'chassesautresor-com'),
            'effectPage' => __('Planche', 'chassesautresor-com'),
            'effectTop' => __('Distance depuis le haut, en pixels', 'chassesautresor-com'),
            'effectAnimation' => __('Animation', 'chassesautresor-com'),
            'effectFade' => __('Apparition douce', 'chassesautresor-com'),
            'effectSweep' => __('Allumage de haut en bas', 'chassesautresor-com'),
            'effectFlash' => __('Éclat de lumière', 'chassesautresor-com'),
            'effectParts' => __('Morceaux allumés un par un', 'chassesautresor-com'),
            'effectStep' => __('Effet après la bonne réponse', 'chassesautresor-com'),
            'effectStepHelp' => __(
                'Une image transparente, posée sur une planche quand l’étape est réussie. '
                . 'Elle se joue quand le joueur remonte la voir. PNG ou WebP de 1380 px de large.',
                'chassesautresor-com'
            ),
            'effectStepSecond' => __('Second effet, joué après le premier', 'chassesautresor-com'),
            'effectDuration' => __('Durée, en secondes', 'chassesautresor-com'),
            'effectPlay' => __('Voir l’effet', 'chassesautresor-com'),
            'effectNoPage' => __('Ajoutez d’abord une planche à l’énigme.', 'chassesautresor-com'),
            'effectErrors' => [
                'format' => __('Image refusée : il faut un PNG ou un WebP.', 'chassesautresor-com'),
                'dimensions' => __('Image trop grande ou trop petite.', 'chassesautresor-com'),
                'vide' => __('Cette image est entièrement transparente.', 'chassesautresor-com'),
                'autre' => __('L’image n’a pas pu être envoyée.', 'chassesautresor-com'),
            ],
            'needDate'    => __('Date et heure requises', 'chassesautresor-com'),
            'invalidDate' => __('Date invalide', 'chassesautresor-com'),
            'ajaxError'   => __('Erreur réseau', 'chassesautresor-com'),
            'playerAccess' => __('Accès du joueur', 'chassesautresor-com'),
            'playerAccessHelp' => __(
                'La date ci-dessus publie l’indice pour tout le monde.',
                'chassesautresor-com'
            ) . ' ' . __(
                'Le délai retarde l’ouverture pour chaque joueur.',
                'chassesautresor-com'
            ),
            'prerequisites' => __('Prérequis', 'chassesautresor-com'),
            'prerequisitesHelp' => __(
                'Comme pour une énigme : le joueur doit avoir consulté chacun des indices cochés.',
                'chassesautresor-com'
            ),
            'noPrereq' => __('Aucun autre indice disponible comme prérequis.', 'chassesautresor-com'),
            'delay' => __('Délai', 'chassesautresor-com'),
            'minutes' => __('minutes', 'chassesautresor-com'),
            'delayHelp' => __('60 minutes = 1 heure. 0 n’ajoute aucune attente.', 'chassesautresor-com'),
            'delayAfterRiddle' => __('Après le premier engagement dans l’énigme', 'chassesautresor-com'),
            'delayAfterHunt' => __('Après le premier engagement dans la chasse', 'chassesautresor-com'),
            'delayAfterStep' => __('Après l’arrivée du joueur sur l’étape', 'chassesautresor-com'),
            'delayAfterPrerequisite' => __('Après le dernier prérequis consulté', 'chassesautresor-com'),
            'delayAfterPrerequisiteHelp' => __(
                'S’il y a plusieurs prérequis, le délai commence quand le joueur a consulté le dernier.',
                'chassesautresor-com'
            ),
            'needPrereq' => __('Sélectionnez au moins un prérequis pour ce délai.', 'chassesautresor-com'),
            'cycle' => __(
                'Ce prérequis créerait une boucle entre des indices.',
                'chassesautresor-com'
            ),
          ],
        ]
      );
    }
    if ($handle === 'solutions-create') {
      wp_localize_script(
        'solutions-create',
        'solutionsCreate',
        [
          'ajaxUrl' => admin_url('admin-ajax.php'),
          'nonce'   => wp_create_nonce('solution_management'),
          'hintNonce' => wp_create_nonce('hint_management'),
          'texts'   => [
            'close'      => __('Fermer', 'chassesautresor-com'),
            'contenu'    => __('Texte de la solution', 'chassesautresor-com'),
            'fichier'    => __('Fichier', 'chassesautresor-com'),
            'disponibilite' => __('Disponibilité', 'chassesautresor-com'),
            'finChasse'  => __('Fin de la chasse', 'chassesautresor-com'),
            'differee'   => __('Différée', 'chassesautresor-com'),
            'days'       => __('jours', 'chassesautresor-com'),
            'valider'    => __('Valider', 'chassesautresor-com'),
            'addTitre'   => __('Ajouter une solution', 'chassesautresor-com'),
            'editTitre'  => __('Modifier', 'chassesautresor-com'),
            'success'    => __('Solution enregistrée.', 'chassesautresor-com'),
            'ajaxError'  => __('Erreur réseau', 'chassesautresor-com'),
            'enigmeLabel'       => __('Énigme', 'chassesautresor-com'),
            'enigmePlaceholder' => __('Sélectionner une énigme', 'chassesautresor-com'),
            'needEnigme'        => __('Sélectionnez une énigme', 'chassesautresor-com'),
            'loading'           => __('Chargement…', 'chassesautresor-com'),
            'needContent'      => __('Ajoutez un fichier ou un texte', 'chassesautresor-com'),
            'lieeA'            => __('liée à', 'chassesautresor-com'),
            'laChasse'         => __('la chasse', 'chassesautresor-com'),
            'lenigme'          => __('l’énigme', 'chassesautresor-com'),
            'chooseFile'       => __('Choisir un fichier', 'chassesautresor-com'),
            'noFile'           => __('Aucun fichier choisi', 'chassesautresor-com'),
            'removeFile'       => __('Supprimer le fichier', 'chassesautresor-com'),
            'needDate'         => __('Date et heure requises', 'chassesautresor-com'),
          ],
        ]
      );
    }
  }
}



// ==================================================
// 🎨 APPARENCE & RÉGLAGES ADMIN (NON-ADMIN)
// ==================================================
// 🔹 masquer_widgets_footer() → Masque certains widgets selon le rôle
// 🔹 ajouter_classe_post_edit_non_admin() → Classe <body> personnalisée en admin
// 🔹 ajouter_barre_progression_top() → Affiche une barre d’étapes dans le back

/**
 * 🚫 Masque certains widgets du footer selon le rôle de l'utilisateur connecté.
 *
 * Cette fonction filtre les paramètres des widgets dynamiques pour empêcher
 * l'affichage de certains blocs de navigation selon le rôle du visiteur :
 *
 * - Si l'utilisateur n'est pas **administrateur**, le widget `nav_menu-5` est masqué
 * - Si l'utilisateur n'est pas **organisateur**, le widget `nav_menu-3` est masqué
 *
 * Le masquage se fait en remplaçant `before_widget`/`after_widget` par une balise
 * `<div style="display:none">`, ce qui évite d'altérer la structure HTML globale.
 *
 * @param array $params Paramètres du widget en cours d'affichage (contenu, ID, balises...).
 * @return array Les paramètres éventuellement modifiés si le widget doit être masqué.
 *
 * @hook dynamic_sidebar_params
 */
function masquer_widgets_footer($params)
{
  if (is_admin()) {
    return $params; // Ne rien filtrer dans l'admin WP
  }

  $user = wp_get_current_user();
  $roles = (array) $user->roles;

  // Liste des IDs des widgets à masquer
  $widgets_a_masquer = [];

  if (!in_array('administrator', $roles)) {
    $widgets_a_masquer[] = 'nav_menu-5';
  }

  if (!in_array(ROLE_ORGANISATEUR, $roles)) {
    $widgets_a_masquer[] = 'nav_menu-3';
  }

  if (isset($params[0]['widget_id']) && in_array($params[0]['widget_id'], $widgets_a_masquer)) {
    $params[0]['before_widget'] = '<div style="display:none">';
    $params[0]['after_widget'] = '</div>';
  }

  return $params;
}
add_filter('dynamic_sidebar_params', 'masquer_widgets_footer');


/**
 * 🏷️ Ajoute une classe CSS personnalisée dans le <body> de l'admin pour les non-admins.
 *
 * Cette fonction ajoute la classe `cat-post-edit-custom` uniquement :
 * - si l'utilisateur n'est pas administrateur
 * - ET si l'on se trouve sur une page d'édition ou de création de contenu (`post.php`, `post-new.php`)
 *
 * Utile pour cibler des styles spécifiques via CSS dans l'administration.
 *
 * @param string $classes Les classes CSS actuelles du <body> dans l'administration.
 * @return string Les classes CSS modifiées.
 *
 * @hook admin_body_class
 */
function ajouter_classe_post_edit_non_admin($classes)
{
  $user = wp_get_current_user();

  if (in_array('administrator', (array) $user->roles)) {
    return $classes;
  }

  global $pagenow;

  if ($pagenow === 'post.php' || $pagenow === 'post-new.php') {
    $classes .= ' cat-post-edit-custom';
  }

  return $classes;
}
add_filter('admin_body_class', 'ajouter_classe_post_edit_non_admin');

/**
 * Ajoute une barre de progression en haut des pages d'édition des CPTs "organisateur", "chasse" et "énigme",
 * sauf pour les administrateurs.
 *
 * @return void
 */
function ajouter_barre_progression_top()
{
  global $post;

  // Récupérer l'utilisateur actuel
  $user = wp_get_current_user();

  // Vérifier si l'utilisateur est administrateur, et ne pas afficher la barre si c'est le cas
  if (in_array('administrator', (array) $user->roles)) {
    return;
  }

  // Vérifier si le CPT est "organisateur", "chasse" ou "enigme"
  if ($post && in_array(get_post_type($post), ['organisateur', 'chasse', 'enigme'])) {
?>
    <script>
      document.addEventListener("DOMContentLoaded", function() {
        let cpt = "<?php echo get_post_type($post); ?>";
        let barreProgression = `
                    <div class="barre-progression">
                        <div class="etape etape-1 ${cpt === 'organisateur' ? 'active-etape' : ''}">
                            ${cpt === 'organisateur' ? '<span class="rond-vert"></span>' : ''} Création Organisateur
                        </div>
                        <div class="etape etape-2 ${cpt === 'chasse' ? 'active-etape' : ''}">
                            ${cpt === 'chasse' ? '<span class="rond-vert"></span>' : ''} Création Chasse
                        </div>
                        <div class="etape etape-3 ${cpt === 'enigme' ? 'active-etape' : ''}">
                            ${cpt === 'enigme' ? '<span class="rond-vert"></span>' : ''} Création Énigme
                        </div>
                        <div class="etape etape-4">Validation</div>
                    </div>
                `;

        let adminPage = document.getElementById("wpbody-content");
        if (adminPage && barreProgression) {
          adminPage.insertAdjacentHTML("afterbegin", barreProgression);
        }
      });
    </script>
<?php
  }
}
add_action('admin_head', 'ajouter_barre_progression_top');


// ==================================================
// 🧮 OUTILS DE FORMATAGE GÉNÉRIQUES
// ==================================================
// 🔹 injection_classe_edition_active() → Ajoute la classe "mode-edition" sur /mon-compte
// 🔹 formater_date() → Formate une date (ou retourne "Non spécifiée")
// 🔹 convertir_en_datetime() → Convertit une string en DateTime
// 🔹 convertir_en_timestamp() → Date au format d/m/Y → timestamp

/**
 * Ajoute la classe CSS "mode-edition" sur le tableau de bord /mon-compte.
 *
 * L'édition des fiches vit sur la page Outils, qui pose ses propres classes.
 *
 * @hook body_class
 * @param array $classes Liste actuelle des classes du <body>
 * @return array Liste modifiée
 */
add_filter( 'body_class', 'injection_classe_edition_active' );
function injection_classe_edition_active( array $classes ): array
{
    if ( ! is_user_logged_in() ) {
        return $classes;
    }

    $uri = $_SERVER['REQUEST_URI'] ?? '';
    if ( preg_match( '#^/mon-compte(?:/|$|\?)#', $uri ) ) {
        $classes[] = 'mode-edition';
    }

    return $classes;
}


/**
 * 📅 Formate une date au format `d/m/Y` ou retourne "Non spécifiée".
 *
 * @param mixed $date La date à formater.
 * @return string La date formatée ou "Non spécifiée" si invalide.
 */
function formater_date($date): string
{
    if (empty($date)) {
        return __('Non spécifiée', 'chassesautresor-com');
    }

    $timestamp = cat_site_wall_clock_timestamp($date);
    if ($timestamp === false) {
        return __('Non spécifiée', 'chassesautresor-com');
    }

    $format = _x('j F Y', 'formatting for dates', 'chassesautresor-com');

    return wp_date($format, $timestamp);
}


/**
 * 📅⏰ Formate une date avec l'heure ou retourne "Non spécifiée".
 *
 * @param mixed $date La date à formater.
 * @return string La date/heure formatée ou "Non spécifiée" si invalide.
 */
function formater_date_heure($date): string
{
    if (empty($date)) {
        return __('Non spécifiée', 'chassesautresor-com');
    }

    $original = '';
    if ($date instanceof DateTimeInterface) {
        $original = $date->format('Y-m-d H:i:s');
    } elseif (is_array($date) && isset($date['date'])) {
        $original = (string) $date['date'];
    } else {
        $original = (string) $date;
    }

    $timestamp = cat_site_wall_clock_timestamp($date);
    if ($timestamp === false) {
        return __('Non spécifiée', 'chassesautresor-com');
    }

    if (!preg_match('/\d{1,2}:\d{2}/', $original)) {
        return formater_date($date);
    }

    $format = _x('j F Y à H:i', 'formatting for datetime', 'chassesautresor-com');

    return wp_date($format, $timestamp);
}


/**
 * 🗓️ Convertit une date string en objet DateTime en testant plusieurs formats.
 *
 * @param string|null $date_string La date à convertir.
 * @param array $formats Liste des formats à tester.
 * @return DateTime|null Objet DateTime si conversion réussie, sinon null.
 */
function convertir_en_datetime(?string $date_string, array $formats = [
  'd/m/Y H:i:s',    // ✅ Correction : Ajout du format avec les secondes
  'd/m/Y H:i',
  'd/m/Y h:i a',
  'd/m/Y',
  'Y-m-d H:i:s',
  'Y-m-d H:i',
  'Y-m-d\TH:i',
  'Y-m-d',
  'Ymd',
  'YmdHis'
]): ?DateTime
{
  if (empty($date_string)) {
    cat_debug("🚫 Date vide ou non fournie.");
    return null;
  }

  if (preg_match('/^\d{9,10}$/', $date_string)) {
    $timezone = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('UTC');
    $dt = new DateTime('@' . $date_string);
    $dt->setTimezone($timezone);
    return $dt;
  }

  $timezone = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('UTC');

  foreach ($formats as $format) {
    $date_obj = DateTime::createFromFormat($format, $date_string, $timezone);
    if ($date_obj) {
      cat_debug("✅ Date '{$date_string}' convertie avec le format : {$format}");
      return $date_obj;
    }
  }

  // 🚨 Ajout d'un fallback pour éviter le crash
  cat_debug("⚠️ Échec de conversion pour la date : '{$date_string}'. Formats testés : " . implode(', ', $formats));
  return null;
}

/**
 * Convertit une date au format d/m/Y en timestamp.
 *
 * @param string|null $date Date au format 'd/m/Y' ou null.
 * @return int|false Timestamp ou false si invalide.
 */
function convertir_en_timestamp(?string $date)
{
  if (!$date) {
    return false;
  }

  $date = (string) $date;

  if (preg_match('/^\d{9,10}$/', $date)) {
    return (int) $date;
  }

  if (preg_match('/^\d{8}$/', $date)) {
    $dt = DateTime::createFromFormat('Ymd', $date);
    if ($dt) {
      return $dt->getTimestamp();
    }
  }

  return strtotime(str_replace('/', '-', $date));
}

/**
 * Unix timestamp of a stored wall clock, read in the site timezone.
 *
 * Hunt dates are saved as local Paris times without an offset. Reading them
 * with strtotime() treats that clock as UTC, then wp_date() adds the Paris
 * offset and shows 20:00 as 22:00 in summer.
 *
 * Status comparisons keep convertir_en_timestamp(): they pair that UTC
 * reading with current_time('timestamp'), which already includes the offset.
 *
 * @param mixed $date Stored date, DateTime, or ACF array with a date key.
 * @return int|false
 */
/**
 * Unix timestamp of a post's local publication clock.
 *
 * post_date is stored in the site timezone. strtotime() reads it as UTC,
 * then wp_date() adds the Paris offset.
 *
 * @param object|int|null $post Post object or ID.
 * @return int|false
 */
function cta_post_local_timestamp($post)
{
    if (function_exists('get_post_datetime')) {
        $datetime = get_post_datetime($post);
        if ($datetime instanceof DateTimeInterface) {
            return $datetime->getTimestamp();
        }
    }

    $raw = '';
    if (is_object($post) && isset($post->post_date)) {
        $raw = (string) $post->post_date;
    } elseif (is_numeric($post) && function_exists('get_post')) {
        $loaded = get_post((int) $post);
        $raw = is_object($loaded) ? (string) ($loaded->post_date ?? '') : '';
    }
    if ($raw === '') {
        return false;
    }

    $zone = function_exists('wp_timezone') ? wp_timezone() : new DateTimeZone('UTC');
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $raw, $zone);
    if ($parsed instanceof DateTimeImmutable) {
        return $parsed->getTimestamp();
    }

    return false;
}

function cat_site_wall_clock_timestamp($date)
{
    if ($date instanceof DateTimeInterface) {
        return $date->getTimestamp();
    }

    if (is_array($date) && isset($date['date'])) {
        $date = $date['date'];
    }

    if ($date === null || $date === false || $date === '') {
        return false;
    }

    $raw = trim((string) $date);
    if ($raw === '') {
        return false;
    }

    $parsed = convertir_en_datetime($raw);
    if ($parsed instanceof DateTimeInterface) {
        return $parsed->getTimestamp();
    }

    return convertir_en_timestamp($raw);
}
