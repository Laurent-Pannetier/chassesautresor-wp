<?php
defined('ABSPATH') || exit;


// ==================================================
// 🧩 CRÉATION & ÉDITION D’UNE ÉNIGME
// ==================================================
// 🔹 enqueue_script_enigme_edit() → Charge JS sur single énigme
// 🔹 creer_enigme_pour_chasse() → Crée une énigme liée à une chasse
// 🔹 register_endpoint_creer_enigme() → Enregistre /creer-enigme
// 🔹 creer_enigme_et_rediriger_si_appel() → Crée une énigme et redirige
// 🔹 modifier_champ_enigme() (AJAX) → Mise à jour champs ACF ou natifs


/**
 * Charge les scripts JS de l’édition d’une énigme sur la page Outils.
 *
 * @hook wp_enqueue_scripts
 * @return void
 */
function enqueue_script_enigme_edit()
{
  $enigme_id = function_exists('cta_shell_edition_post_id') ? cta_shell_edition_post_id('enigme') : 0;
  if ($enigme_id <= 0) {
      return;
  }
  if (!utilisateur_peut_modifier_post($enigme_id)) return;

  enqueue_core_edit_scripts([
    'edition-animation-options',
    'enigme-edit',
    'gps-variants-edit',
    'enigme-final-answer-edit',
    'enigme-stats',
    'table-etiquette',
    'tentatives-toggle',
    'solutions-pager',
    'solutions-create',
    'indices-pager',
    'indices-create',
    'riddle-steps-edit',
  ]);

  wp_localize_script(
    'enigme-stats',
    'EnigmeStats',
    [
      'ajaxUrl'   => admin_url('admin-ajax.php'),
      'enigmeId'  => $enigme_id,
      'nonce'     => wp_create_nonce('statistics_management'),
      'texts'     => [
          'error' => __('Impossible de charger ces indices.', 'chassesautresor-com'),
      ],
    ]
  );

  wp_localize_script(
    'enigme-edit',
    'ChasseSolutions',
    [
      'scrollTarget'  => '#enigme-section-solutions',
      'tooltipChasse' => __('Il existe déjà une solution pour cette chasse', 'chassesautresor-com'),
      'tooltipEnigme' => __('Il existe déjà une solution pour cette énigme', 'chassesautresor-com'),
      'toggleChasse'  => __('Voir toutes les solutions de la chasse', 'chassesautresor-com'),
      'toggleEnigme'  => __('Voir la solution de cette énigme', 'chassesautresor-com'),
    ]
  );

  // Localisation JS si besoin (ex : valeurs par défaut)
  wp_localize_script('champ-init', 'CHP_ENIGME_DEFAUT', [
    'titre' => strtolower(TITRE_DEFAUT_ENIGME),
    'image_slug' => 'defaut-enigme',
    'nonce' => wp_create_nonce('modifier_champ_enigme'),
    'deleteNonce' => wp_create_nonce('supprimer_enigme'),
  ]);

  wp_localize_script('riddle-steps-edit', 'RiddleStepsEdit', [
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'riddleId' => $enigme_id,
    'nonce' => wp_create_nonce('riddle_step_management'),
    'texts' => [
      'newTitle' => __('Nouvelle étape', 'chassesautresor-com'),
      'editTitle' => __('Modifier l’étape', 'chassesautresor-com'),
      'imageTitle' => __('Ajouter des pages à l’étape', 'chassesautresor-com'),
      /* translators: 1: rank of the step, 2: number of steps */
      'stepOf' => __('Étape %1$d sur %2$d', 'chassesautresor-com'),
      'optional' => __('optionnel', 'chassesautresor-com'),
      'noPage' => __('aucune page', 'chassesautresor-com'),
      'onePage' => __('1 page', 'chassesautresor-com'),
      /* translators: %d: number of comic pages of the step */
      'manyPages' => __('%d pages', 'chassesautresor-com'),
      'moveUp' => __('Monter', 'chassesautresor-com'),
      'moveDown' => __('Descendre', 'chassesautresor-com'),
      'removePage' => __('Retirer', 'chassesautresor-com'),
      'edit' => __('Modifier', 'chassesautresor-com'),
      'delete' => __('Supprimer', 'chassesautresor-com'),
      'confirmDelete' => __('Supprimer définitivement cette étape ?', 'chassesautresor-com'),
      'abandon' => __(
        'Des modifications de cette étape ne sont pas enregistrées. Les abandonner ?',
        'chassesautresor-com'
      ),
      'error' => __('Une erreur est survenue. Rechargez la page et réessayez.', 'chassesautresor-com'),
    ],
  ]);

  wp_localize_script('gps-variants-edit', 'GpsVariantsEdit', [
    'texts' => [
      'center' => __('Centre (latitude longitude)', 'chassesautresor-com'),
      'radius' => __('Rayon en mètres', 'chassesautresor-com'),
      'message' => __('Message affiché au joueur', 'chassesautresor-com'),
      'delay' => __('Relancer le délai entre deux essais, comme une mauvaise réponse', 'chassesautresor-com'),
      'add' => __('Ajouter une variante', 'chassesautresor-com'),
      'remove' => __('Retirer la variante', 'chassesautresor-com'),
    ],
  ]);

  wp_localize_script('enigme-final-answer-edit', 'RiddleFinalAnswerEdit', [
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'riddleId' => $enigme_id,
    'nonce' => wp_create_nonce('riddle_final_answer_widget'),
    'texts' => [
      'error' => __('Une erreur est survenue. Rechargez la page et réessayez.', 'chassesautresor-com'),
      'incomplete' => __('configuration incomplète', 'chassesautresor-com'),
    ],
  ]);

  wp_enqueue_media();
}
add_action('wp_enqueue_scripts', 'enqueue_script_enigme_edit');


/**
 * 🔹 creer_enigme_pour_chasse() → Crée une énigme liée à une chasse, avec champs ACF par défaut.
 *
 * @param int $chasse_id
 * @param int|null $user_id
 * @return int|WP_Error
 */
function creer_enigme_pour_chasse($chasse_id, $user_id = null)
{
    return ChassesAuTresor\Core\Content\RiddleCreationRouteHandler::create(
        (int) $chasse_id,
        $user_id === null ? null : (int) $user_id,
        static fn (int $huntId): ?int => get_organisateur_from_chasse($huntId)
    );
}
