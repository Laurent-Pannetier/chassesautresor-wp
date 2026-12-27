<?php

/**
 * Template Part: Édition d'une énigme dans le dashboard
 * Requiert : $args['enigme_id']
 */

defined('ABSPATH') || exit;

$enigme_id = $args['enigme_id'] ?? null;
if (!$enigme_id || get_post_type($enigme_id) !== 'enigme') {
  return;
}

$peut_modifier = utilisateur_peut_voir_panneau($enigme_id);
$peut_editer   = utilisateur_peut_editer_champs($enigme_id);
$peut_editer_titre = champ_est_editable('post_title', $enigme_id);

$titre = get_the_title($enigme_id);
$titre_defaut = TITRE_DEFAUT_ENIGME;
$isTitreParDefaut = strtolower(trim($titre)) === strtolower($titre_defaut);

$visuel = get_field('enigme_visuel_image', $enigme_id); // champ "gallery" → tableau d’IDs
$has_images = is_array($visuel) && count($visuel) > 0;
$legende = (string) get_field('enigme_visuel_legende', $enigme_id);
$texte_enigme = (string) get_field('enigme_visuel_texte', $enigme_id);
$retry_delay = max(0, (int) get_field('enigme_tentative_delai_secondes', $enigme_id));
$cout = get_field('enigme_tentative_cout_points', $enigme_id);
$mode_validation = get_field('enigme_mode_validation', $enigme_id) ?? 'aucune';
$has_answer_steps = function_exists('cat_riddle_has_answer_step')
    && cat_riddle_has_answer_step((int) $enigme_id);
$show_attempt_tools = function_exists('cat_riddle_records_answer_attempts')
    ? cat_riddle_records_answer_attempts((int) $enigme_id)
    : $mode_validation !== 'aucune';
$date_raw = get_field('enigme_acces_date', $enigme_id);
$date_obj = convertir_en_datetime($date_raw);
$date_deblocage = $date_obj ? $date_obj->format('Y-m-d\TH:i') : '';

$finalAnswerPersistence = new ChassesAuTresor\Core\Progress\RiddleFinalAnswerWidgetPersistenceService();
$finalAnswerValues = $finalAnswerPersistence->loadEditorValues((int) $enigme_id);
$finalAnswerIssue = '';
if ($mode_validation === 'automatique') {
    $finalAnswerIssue = $finalAnswerPersistence->issueMessage((int) $enigme_id);
}
$finalAnswerComplete = $mode_validation !== 'automatique' || $finalAnswerIssue === '';
$finalAnswerWidgets = (new ChassesAuTresor\Core\Progress\AnswerWidgetEditorViewService())
    ->widgetsForTarget('enigme');
$finalAnswerWidgetLabel = __('Réponse texte', 'chassesautresor-com');
foreach ($finalAnswerWidgets as $finalAnswerWidget) {
    if (($finalAnswerWidget['type'] ?? '') === ($finalAnswerValues['widget'] ?? 'text')) {
        $finalAnswerWidgetLabel = (string) $finalAnswerWidget['label'];
        break;
    }
}

$chasse = get_field('enigme_chasse_associee', $enigme_id);
$chasse_id = is_array($chasse) ? $chasse[0] : null;
$chasse_title = $chasse_id ? get_the_title($chasse_id) : '';
$enigme_status = get_post_status($enigme_id);
$chasse_validation = $chasse_id ? get_field('chasse_cache_statut_validation', $chasse_id) : '';
$stats_locked = in_array($chasse_validation, ['creation', 'en_attente', 'correction'], true)
    || $enigme_status !== 'publish';


?>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['uid'], $_POST['action_traitement'])) {
    $uid_post = sanitize_text_field($_POST['uid']);
    check_admin_referer('traiter_tentative_' . $uid_post);
    $action = sanitize_text_field($_POST['action_traitement']);
    if (in_array($action, ['valider', 'invalider'], true)) {
        $resultat = $action === 'valider' ? 'bon' : 'faux';
        $effectue = ChassesAuTresor\Core\Progress\ManualAttemptReviewHandler::process($uid_post, $resultat);
        wp_safe_redirect(add_query_arg('done', $effectue ? '1' : '0'));
        exit;
    }
}
?>
<?php if ($peut_modifier) : ?>
  <section
    class="edition-panel edition-panel-enigme"
    data-cpt="enigme"
    data-post-id="<?= esc_attr($enigme_id); ?>"
    data-step-answers="<?= $has_answer_steps ? '1' : '0'; ?>"
  >
    <div id="erreur-global"
      style="display:none; background:red; color:white; padding:5px; text-align:center; font-size:0.9em;"></div>

      <div class="edition-panel-chrome">
      <div class="edition-panel-header">
        <div class="edition-panel-header-top">
          <h1>
            <i class="fa-solid fa-gear"></i>
            <?= esc_html__('Édition énigme', 'chassesautresor-com'); ?> :
            <span class="titre-objet" data-cpt="enigme"><?= esc_html($titre); ?></span>
          </h1>
        </div>
      </div>
      <div class="edition-tabs-bar">
      <div class="edition-tabs" role="tablist" aria-label="<?= esc_attr__('Onglets de l’énigme', 'chassesautresor-com'); ?>">
        <button <?= cta_shell_edition_tab_button_attr('enigme', 'enigme-tab-param'); ?>>
          <?= esc_html__('Paramètres', 'chassesautresor-com'); ?>
        </button>
        <button <?= cta_shell_edition_tab_button_attr('enigme', 'enigme-tab-stats'); ?>>
          <?= esc_html__('Statistiques', 'chassesautresor-com'); ?>
        </button>
        <button <?= cta_shell_edition_tab_button_attr('enigme', 'enigme-tab-animation'); ?>>
          <?= esc_html__('Animation', 'chassesautresor-com'); ?>
        </button>
        <button
          <?= cta_shell_edition_tab_button_attr('enigme', 'enigme-tab-soumission'); ?>
          <?= $show_attempt_tools ? '' : 'style="display:none;"'; ?>
        >
          <?= esc_html__('Tentatives', 'chassesautresor-com'); ?>
        </button>
      </div>
      </div>
    </div>

<div <?= cta_shell_edition_tab_panel_attr('enigme', 'enigme-tab-param'); ?>>
      <i class="fa-solid fa-sliders tab-watermark" aria-hidden="true"></i>
      <div class="edition-panel-header">
        <h2><i class="fa-solid fa-sliders"></i> <?= esc_html__('Paramètres', 'chassesautresor-com'); ?></h2>
      </div>
      <div class="edition-panel-body">
        <?php if (!$peut_editer && $chasse_id && function_exists('cat_hunt_settings_lock_message')) : ?>
          <p class="edition-lock-notice"><?= esc_html(cat_hunt_settings_lock_message((int) $chasse_id)); ?></p>
        <?php endif; ?>
        <div class="edition-panel-section edition-panel-section-ligne">
          <div class="section-content">
            <div class="resume-blocs-grid">
              <div class="resume-bloc resume-obligatoire">

                <h3><?= esc_html__('Contenu', 'chassesautresor-com'); ?></h3>
                <ul class="resume-infos">
                  <?php
                  get_template_part(
                      'template-parts/common/edition-row',
                      null,
                      [
                          'class' => 'champ-enigme champ-titre ' . ($isTitreParDefaut ? 'champ-vide' : 'champ-rempli') . ($peut_editer_titre ? '' : ' champ-desactive'),
                          'attributes' => [
                              'data-champ'   => 'post_title',
                              'data-cpt'     => 'enigme',
                              'data-post-id' => $enigme_id,
                              'data-no-edit' => '1',
                          ],
                          'label' => function () {
                              ?>
                              <label for="champ-titre-enigme"><?= esc_html__('Titre', 'chassesautresor-com'); ?> <span class="champ-obligatoire">*</span></label>
                              <?php
                          },
                          'content' => function () use ($titre, $peut_editer_titre) {
                              ?>
                              <input type="text"
                                class="champ-input champ-texte-edit"
                                maxlength="80"
                                value="<?= esc_attr($titre); ?>"
                                id="champ-titre-enigme" <?= $peut_editer_titre ? '' : 'disabled'; ?>
                                placeholder="<?= esc_attr__('renseigner le titre de l’énigme', 'chassesautresor-com'); ?>" />
                              <div class="champ-feedback"></div>
                              <?php
                          },
                      ]
                  );
                  ?>

                  <?php
                  $has_images_utiles = enigme_a_une_image($enigme_id);
                  $images_ids       = get_field('enigme_visuel_image', $enigme_id, false);
                  get_template_part(
                      'template-parts/common/edition-row',
                      null,
                      [
                          'class'      => 'champ-enigme champ-img ' . ($has_images_utiles ? 'champ-rempli' : 'champ-vide') . ($peut_editer ? '' : ' champ-desactive'),
                          'attributes' => [
                              'data-champ'   => 'enigme_visuel_image',
                              'data-cpt'     => 'enigme',
                              'data-post-id' => $enigme_id,
                              'data-rempli'  => $has_images_utiles ? '1' : '0',
                          ],
                          'label' => function () {
                              ?>
                              <label><?= esc_html__('Illustrations', 'chassesautresor-com'); ?> <span class="champ-obligatoire">*</span></label>
                              <?php
                          },
                          'content' => function () use ($has_images_utiles, $images_ids, $peut_editer, $enigme_id) {
                              $inlineImages = $peut_editer
                                  && function_exists('cta_shell_edition_target')
                                  && cta_shell_edition_target() !== null
                                  && function_exists('acf_form');
                              ?>
                              <div class="champ-affichage">
                                <?php if ($peut_editer) : ?>
                                  <button type="button"
                                    class="champ-modifier ouvrir-panneau-images"
                                    data-champ="enigme_visuel_image"
                                    data-cpt="enigme"
                                    data-post-id="<?= esc_attr($enigme_id); ?>"
                                    <?php if ($inlineImages) : ?>
                                      aria-expanded="false"
                                    <?php endif; ?>>
                                    <?php if ($has_images_utiles && is_array($images_ids)) : ?>
                                      <?php foreach ($images_ids as $img_id) : ?>
                                        <?php $thumb_url = function_exists('enigme_direct_image_url')
                                          ? enigme_direct_image_url((int) $img_id, 'thumbnail')
                                          : ''; ?>
                                        <?php if ($thumb_url !== '') : ?>
                                        <img src="<?= esc_url($thumb_url); ?>" alt="" class="vignette-enigme" />
                                        <?php endif; ?>
                                      <?php endforeach; ?>
                                      <span class="champ-images-action"><?= esc_html__('modifier', 'chassesautresor-com'); ?></span>
                                    <?php else : ?>
                                      <span class="champ-ajout-image"><?= esc_html__('ajouter', 'chassesautresor-com'); ?></span>
                                    <?php endif; ?>
                                  </button>
                                <?php else : ?>
                                  <?php if ($has_images_utiles && is_array($images_ids)) : ?>
                                    <?php foreach ($images_ids as $img_id) : ?>
                                      <?php $thumb_url = function_exists('enigme_direct_image_url')
                                        ? enigme_direct_image_url((int) $img_id, 'thumbnail')
                                        : ''; ?>
                                      <?php if ($thumb_url !== '') : ?>
                                      <img src="<?= esc_url($thumb_url); ?>" alt="" class="vignette-enigme" />
                                      <?php endif; ?>
                                    <?php endforeach; ?>
                                  <?php else : ?>
                                    <span class="champ-ajout-image"><?= esc_html__('ajouter', 'chassesautresor-com'); ?></span>
                                  <?php endif; ?>
                                <?php endif; ?>
                              </div>
                              <p class="edition-format-hint"><?= esc_html__(
                                  'Format BD : 1380 × 4000 px, largeur fixe, hauteur 4000, lecture en défilement.',
                                  'chassesautresor-com'
                              ); ?></p>
                              <?php if ($inlineImages) : ?>
                                <div class="champ-images-editeur" hidden>
                                  <?php
                                    $prepareImages = static function (array $field): array {
                                        $class = trim(($field['wrapper']['class'] ?? '') . ' acf-hide-label');
                                        $field['wrapper']['class'] = $class;

                                        return $field;
                                    };
                                    add_filter('acf/prepare_field/name=enigme_visuel_image', $prepareImages);
                                    acf_form([
                                        'post_id' => $enigme_id,
                                        'fields' => ['enigme_visuel_image'],
                                        'form' => false,
                                        'honeypot' => false,
                                        'uploader' => 'wp',
                                        'html_before_fields' => '',
                                        'html_after_fields' => '',
                                        'updated_message' => false,
                                    ]);
                                    remove_filter('acf/prepare_field/name=enigme_visuel_image', $prepareImages);
                                    ?>
                                </div>
                              <?php endif; ?>
                              <div class="champ-feedback"></div>
                              <?php
                          },
                      ]
                  );
                  ?>

                  <?php
                  $texte_brut = trim(wp_strip_all_tags($texte_enigme));
                  $legende_brut = trim($legende);
                  $apercu_optionnel = $legende_brut !== '' ? $legende_brut : $texte_brut;
                  if ($apercu_optionnel !== '') {
                      $apercu_optionnel = wp_html_excerpt($apercu_optionnel, 60, '…');
                  }
                  ?>
                  <li class="edition-optional-fold<?= $apercu_optionnel !== '' ? ' is-filled' : ''; ?>">
                    <details class="edition-optional">
                      <summary class="edition-optional__summary">
                        <span class="edition-optional__marker" aria-hidden="true"></span>
                        <span class="edition-optional__title">
                          <?= esc_html__('Texte et sous-titre', 'chassesautresor-com'); ?>
                        </span>
                        <span
                          class="edition-optional__hint"
                          data-empty-label="<?= esc_attr__('optionnel', 'chassesautresor-com'); ?>"
                        >
                          <?= esc_html($apercu_optionnel !== '' ? $apercu_optionnel : __('optionnel', 'chassesautresor-com')); ?>
                        </span>
                      </summary>
                      <ul class="resume-infos edition-optional__fields">
                  <?php
                  $texte_classes = 'champ-enigme champ-wysiwyg champ-optionnel'
                      . (empty(trim($texte_enigme)) ? ' champ-vide' : ' champ-rempli')
                      . ($peut_editer ? '' : ' champ-desactive');
                  get_template_part(
                      'template-parts/common/edition-row',
                      null,
                      [
                          'class'      => $texte_classes,
                          'attributes' => [
                              'data-champ'   => 'enigme_visuel_texte',
                              'data-cpt'     => 'enigme',
                              'data-post-id' => $enigme_id,
                          ],
                          'label' => function () {
                              ?>
                              <label><?= esc_html__('Texte', 'chassesautresor-com'); ?></label>
                              <?php
                          },
                          'content' => function () use ($texte_enigme, $peut_editer, $enigme_id) {
                              $inlineTexte = $peut_editer
                                  && function_exists('cta_shell_edition_target')
                                  && cta_shell_edition_target() !== null
                                  && function_exists('acf_form');
                              ?>
                              <div class="champ-texte">
                                <?php if (empty(trim($texte_enigme))) : ?>
                                  <?php if ($peut_editer) : ?>
                                    <?php if ($inlineTexte) : ?>
                                      <button type="button"
                                        class="champ-ajouter ouvrir-panneau-description"
                                        data-champ="enigme_visuel_texte"
                                        data-cpt="enigme"
                                        data-post-id="<?= esc_attr($enigme_id); ?>"
                                        aria-expanded="false">
                                        <?= esc_html__('ajouter', 'chassesautresor-com'); ?>
                                      </button>
                                    <?php else : ?>
                                      <a href="#" class="champ-ajouter ouvrir-panneau-description"
                                        data-champ="enigme_visuel_texte"
                                        data-cpt="enigme"
                                        data-post-id="<?= esc_attr($enigme_id); ?>">
                                        <?= esc_html__('ajouter', 'chassesautresor-com'); ?>
                                      </a>
                                    <?php endif; ?>
                                  <?php endif; ?>
                                <?php else : ?>
                                  <span class="champ-texte-contenu">
                                    <?= esc_html(wp_trim_words(wp_strip_all_tags($texte_enigme), 25)); ?>
                                  </span>
                                  <?php if ($peut_editer) : ?>
                                    <button type="button" class="champ-modifier ouvrir-panneau-description"
                                      data-champ="enigme_visuel_texte"
                                      data-cpt="enigme"
                                      data-post-id="<?= esc_attr($enigme_id); ?>"
                                      <?php if ($inlineTexte) : ?>
                                        aria-expanded="false"
                                      <?php endif; ?>
                                      aria-label="<?= esc_attr__('Modifier le texte', 'chassesautresor-com'); ?>">
                                      <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                    </button>
                                  <?php endif; ?>
                                <?php endif; ?>
                              </div>
                              <?php if ($inlineTexte) : ?>
                                <div class="champ-texte-editeur" hidden>
                                  <?php
                                    $prepareTexte = static function (array $field): array {
                                        $class = trim(($field['wrapper']['class'] ?? '') . ' acf-hide-label');
                                        $field['wrapper']['class'] = $class;
                                        $field['delay'] = 1;

                                        return $field;
                                    };
                                    add_filter('acf/prepare_field/name=enigme_visuel_texte', $prepareTexte);
                                    acf_form([
                                        'post_id' => $enigme_id,
                                        'fields' => ['enigme_visuel_texte'],
                                        'form' => false,
                                        'honeypot' => false,
                                        'uploader' => 'wp',
                                        'html_before_fields' => '',
                                        'html_after_fields' => '',
                                        'updated_message' => false,
                                    ]);
                                    remove_filter('acf/prepare_field/name=enigme_visuel_texte', $prepareTexte);
                                    ?>
                                </div>
                              <?php endif; ?>
                              <div class="champ-feedback"></div>
                              <?php
                          },
                      ]
                  );
                  ?>

                  <?php
                  $legende_classes = 'champ-enigme champ-texte champ-soustitre champ-optionnel'
                      . (empty(trim($legende)) ? ' champ-vide' : ' champ-rempli')
                      . ($peut_editer ? '' : ' champ-desactive');
                  get_template_part(
                      'template-parts/common/edition-row',
                      null,
                      [
                          'class'      => $legende_classes,
                          'attributes' => [
                              'data-champ'   => 'enigme_visuel_legende',
                              'data-cpt'     => 'enigme',
                              'data-post-id' => $enigme_id,
                              'data-no-edit' => '1',
                          ],
                          'label' => function () {
                              ?>
                              <label for="champ-soustitre-enigme"><?= esc_html__('Sous-titre', 'chassesautresor-com'); ?></label>
                              <?php
                          },
                          'content' => function () use ($legende, $peut_editer) {
                              ?>
                              <input type="text" class="champ-input champ-texte-edit" maxlength="100" value="<?= esc_attr($legende); ?>" id="champ-soustitre-enigme"
                                placeholder="<?= esc_attr__('Ajouter un sous-titre (max 100 caractères)', 'chassesautresor-com'); ?>" <?= $peut_editer ? '' : 'disabled'; ?> />
                              <div class="champ-feedback"></div>
                              <?php
                          },
                      ]
                  );
                  ?>
                      </ul>
                    </details>
                  </li>
                </ul>
              </div>

              <!-- Réponse -->
              <div class="resume-bloc resume-reglages">
                <h3><?= esc_html__('Réponse', 'chassesautresor-com'); ?></h3>
                <ul class="resume-infos">

            <!-- Mode de validation -->
            <?php
            get_template_part(
                'template-parts/common/edition-row',
                null,
                [
                    'class'      => 'champ-enigme champ-mode-validation champ-mode-fin' . ($peut_editer ? '' : ' champ-desactive'),
                    'attributes' => [
                        'data-champ'   => 'enigme_mode_validation',
                        'data-cpt'     => 'enigme',
                        'data-post-id' => $enigme_id,
                        'data-no-edit' => '1',
                        'data-no-icon' => '1',
                    ],
                    'label' => function () {
                        ?>
                        <label for="enigme_mode_validation"><?= esc_html__('Validation', 'chassesautresor-com'); ?></label>
                        <?php
                    },
                    'content' => function () use ($mode_validation, $peut_editer, $enigme_id) {
                        ?>
                        <div class="champ-mode-options segmented-control">
                            <input id="enigme_mode_validation_auto" type="radio" name="acf[enigme_mode_validation]" value="automatique" <?= $mode_validation === 'automatique' ? 'checked' : ''; ?> <?= $peut_editer ? '' : 'disabled'; ?>>
                            <label for="enigme_mode_validation_auto">
                                <?= esc_html__('Automatique', 'chassesautresor-com'); ?>
                                <?php
                                get_template_part(
                                    'template-parts/common/help-icon',
                                    null,
                                    [
                                        'aria_label' => __('Explication du mode automatique', 'chassesautresor-com'),
                                        'classes'    => 'validation-aide',
                                        'variant'    => 'aide',
                                        'title'      => __('Validation automatique', 'chassesautresor-com'),
                                        'message'    => __('Le joueur soumet une tentative de réponse. Celle-ci est automatiquement vérifiée selon les critères définis (réponse attendue, respect de la casse, variantes), et le résultat est immédiatement communiqué au joueur.', 'chassesautresor-com'),
                                    ]
                                );
                                ?>
                            </label>

                            <input id="enigme_mode_validation_manuelle" type="radio" name="acf[enigme_mode_validation]" value="manuelle" <?= $mode_validation === 'manuelle' ? 'checked' : ''; ?> <?= $peut_editer ? '' : 'disabled'; ?>>
                            <label for="enigme_mode_validation_manuelle">
                                <?= esc_html__('Manuelle', 'chassesautresor-com'); ?>
                                <?php
                                get_template_part(
                                    'template-parts/common/help-icon',
                                    null,
                                    [
                                        'aria_label' => __('Explication du mode manuel', 'chassesautresor-com'),
                                        'classes'    => 'validation-aide',
                                        'variant'    => 'aide',
                                        'title'      => __('Validation manuelle', 'chassesautresor-com'),
                                        'message'    => __('Le joueur rédige une réponse libre. Vous validez ou refusez ensuite sa tentative depuis votre espace personnel. À chaque nouvelle soumission, vous recevez une notification par email ainsi qu’un message d’alerte.', 'chassesautresor-com'),
                                    ]
                                );
                                ?>
                            </label>

                            <input id="enigme_mode_validation_aucune" type="radio" name="acf[enigme_mode_validation]" value="aucune" <?= $mode_validation === 'aucune' ? 'checked' : ''; ?> <?= $peut_editer ? '' : 'disabled'; ?>>
                            <label for="enigme_mode_validation_aucune">
                                <?= esc_html__('Aucune', 'chassesautresor-com'); ?>
                            </label>
                        </div>
                        <?php
                    },
                ]
            );
            ?>

            <?php
            $est_dedale = (string) get_post_meta($enigme_id, 'enigme_livre', true) === 'dedale';
            $univers_antre = class_exists(\ChassesAuTresor\Core\Content\HuntUniverse::class)
                && (new \ChassesAuTresor\Core\Content\HuntUniverse())->of((int) $chasse_id)
                    === \ChassesAuTresor\Core\Content\HuntUniverse::ANTRE_DE_FEU;
            if (($peut_editer && $univers_antre) || $est_dedale) :
            ?>
            <li class="univers-fold">
              <details class="edition-optional" <?= $est_dedale ? 'open' : ''; ?>>
                <summary class="edition-optional__summary">
                  <span class="edition-optional__title">
                    <?= esc_html__('Univers Antre de feu', 'chassesautresor-com'); ?>
                  </span>
                </summary>
                <ul class="resume-infos edition-optional__fields">
            <?php
            get_template_part(
                'template-parts/common/edition-row',
                null,
                [
                    'class'      => 'champ-enigme champ-dedale' . ($peut_editer ? '' : ' champ-desactive'),
                    'attributes' => [
                        'data-champ'   => 'enigme_livre',
                        'data-cpt'     => 'enigme',
                        'data-post-id' => $enigme_id,
                        'data-no-icon' => '1',
                    ],
                    'label' => function () {
                        ?>
                        <label for="enigme_livre"><?= esc_html__('Livre-jeu', 'chassesautresor-com'); ?></label>
                        <?php
                    },
                    'content' => function () use ($est_dedale, $peut_editer) {
                        ?>
                        <label class="dedale-switch">
                            <input id="enigme_livre" type="checkbox" <?= $est_dedale ? 'checked' : ''; ?> <?= $peut_editer ? '' : 'disabled'; ?>>
                            <?= esc_html__('Cette énigme est le Dédale des trois âges', 'chassesautresor-com'); ?>
                        </label>
                        <?php
                    },
                ]
            );

            $deathDelay = max(0, (int) get_post_meta($enigme_id, 'enigme_dedale_delai_mort', true));
            get_template_part(
                'template-parts/common/edition-row',
                null,
                [
                    'class'      => 'champ-enigme champ-dedale-delai'
                        . ($est_dedale ? '' : ' cache')
                        . ($peut_editer ? '' : ' champ-desactive'),
                    'attributes' => [
                        'data-champ'   => 'enigme_dedale_delai_mort',
                        'data-cpt'     => 'enigme',
                        'data-post-id' => $enigme_id,
                    ],
                    'label' => function () {
                        ?>
                        <label for="enigme-dedale-delai-mort">
                            <?= esc_html__('Délai avant de rejouer après une mort (minutes)', 'chassesautresor-com'); ?>
                        </label>
                        <?php
                    },
                    'content' => function () use ($deathDelay, $peut_editer) {
                        ?>
                        <input
                            type="number"
                            id="enigme-dedale-delai-mort"
                            class="champ-input champ-number"
                            min="0"
                            max="1440"
                            step="1"
                            value="<?= esc_attr((string) $deathDelay); ?>"
                            <?= $peut_editer ? '' : 'disabled'; ?>
                        >
                        <div class="champ-feedback"></div>
                        <?php
                    },
                ]
            );
            ?>
                </ul>
              </details>
            </li>
            <?php endif; ?>

            <?php
            get_template_part(
                'template-parts/common/edition-row',
                null,
                [
                    'class'      => 'champ-enigme champ-reponse-finale-widget champ-groupe-reponse-automatique cache'
                        . ($finalAnswerComplete ? ' champ-rempli' : ' champ-vide champ-attention')
                        . ($peut_editer ? '' : ' champ-desactive'),
                    'attributes' => [
                        'data-champ'   => 'enigme_reponse_widget',
                        'data-cpt'     => 'enigme',
                        'data-post-id' => $enigme_id,
                        'data-no-edit' => '1',
                        'data-no-icon' => '1',
                    ],
                    'label' => function () {
                        ?>
                        <label>
                            <?= esc_html__('Réponse automatique', 'chassesautresor-com'); ?> <span class="champ-obligatoire">*</span>
                            <?php
                            get_template_part(
                                'template-parts/common/help-icon',
                                null,
                                [
                                    'aria_label' => __('Aide sur la réponse automatique', 'chassesautresor-com'),
                                    'title'   => __('Mode de réponse automatique', 'chassesautresor-com'),
                                    'message' => __('Choisissez le même type de widget que pour les étapes intermédiaires. Le joueur devra résoudre ce défi pour valider l’énigme.', 'chassesautresor-com'),
                                    'variant' => 'info',
                                    'classes' => 'bonne-reponse-aide',
                                ]
                            );
                            ?>
                        </label>
                        <?php
                    },
                    'content' => function () use (
                        $finalAnswerValues,
                        $finalAnswerWidgets,
                        $finalAnswerWidgetLabel,
                        $finalAnswerComplete,
                        $finalAnswerIssue,
                        $peut_editer,
                        $enigme_id
                    ) {
                        ?>
                        <div
                          class="riddle-final-answer-editor"
                          data-riddle-id="<?= esc_attr($enigme_id); ?>"
                          data-editable="<?= $peut_editer ? '1' : '0'; ?>"
                          data-issue="<?= esc_attr($finalAnswerIssue); ?>"
                        >
                          <div class="riddle-final-answer-editor__summary">
                            <strong class="riddle-final-answer-editor__label"><?= esc_html($finalAnswerWidgetLabel); ?></strong>
                            <?php if (!$finalAnswerComplete) : ?>
                              <?php
                                get_template_part(
                                    'template-parts/enigme/partials/enigme-partial-answer-gap',
                                    null,
                                    [
                                        'message' => $finalAnswerIssue !== ''
                                            ? $finalAnswerIssue
                                            : __(
                                                'La configuration de la réponse automatique est incomplète.',
                                                'chassesautresor-com'
                                            ),
                                        'class' => 'riddle-final-answer-editor__notice',
                                        'id' => 'answer-gap-final-' . (int) $enigme_id,
                                    ]
                                );
                              ?>
                            <?php endif; ?>
                            <?php if ($peut_editer) : ?>
                              <button type="button" class="riddle-final-answer-edit">
                                <?= esc_html__('Configurer', 'chassesautresor-com'); ?>
                              </button>
                            <?php endif; ?>
                          </div>
                          <form class="riddle-final-answer-form" hidden>
                            <fieldset class="riddle-step-form__field<?= $finalAnswerComplete ? '' : ' is-invalid'; ?>">
                              <legend>
                                <?= esc_html__('Mode de réponse', 'chassesautresor-com'); ?>
                                <?php
                                get_template_part(
                                    'template-parts/enigme/partials/enigme-partial-answer-gap',
                                    null,
                                    [
                                        'message' => $finalAnswerIssue,
                                        'compact' => true,
                                        'hidden' => $finalAnswerComplete,
                                        'id' => 'answer-gap-final-legend-' . (int) $enigme_id,
                                    ]
                                );
                                ?>
                              </legend>
                              <label for="riddle-final-answer-widget"><?= esc_html__('Type de widget', 'chassesautresor-com'); ?></label>
                              <select id="riddle-final-answer-widget" name="widget">
                                <?php foreach ($finalAnswerWidgets as $widgetDefinition) : ?>
                                  <option
                                    value="<?= esc_attr($widgetDefinition['type']); ?>"
                                    <?= ($finalAnswerValues['widget'] ?? 'text') === $widgetDefinition['type'] ? 'selected' : ''; ?>
                                  >
                                    <?= esc_html($widgetDefinition['label']); ?>
                                  </option>
                                <?php endforeach; ?>
                              </select>
                              <?php foreach ($finalAnswerWidgets as $widgetIndex => $widgetDefinition) : ?>
                                <div
                                  class="riddle-step-widget-config riddle-final-answer-widget-config"
                                  data-widget="<?= esc_attr($widgetDefinition['type']); ?>"
                                  <?= ($finalAnswerValues['widget'] ?? 'text') === $widgetDefinition['type'] ? '' : 'hidden'; ?>
                                >
                                  <?php foreach ($widgetDefinition['fields'] as $field) : ?>
                                    <?php $fieldId = 'riddle-final-' . str_replace('_', '-', $field['name']); ?>
                                    <?php
                                    $fieldValue = $finalAnswerValues[$field['name']] ?? ($field['default'] ?? '');
                                    if (array_key_exists($field['name'], $finalAnswerValues)) {
                                        $fieldChecked = !empty($finalAnswerValues[$field['name']]);
                                    } else {
                                        $fieldChecked = !empty($field['checked']);
                                    }
                                    ?>
                                    <?php if ($field['control'] === 'checkbox') : ?>
                                      <label>
                                        <input
                                          type="checkbox"
                                          name="<?= esc_attr($field['name']); ?>"
                                          value="1"
                                          <?= !empty($fieldChecked) ? 'checked' : ''; ?>
                                        >
                                        <?= esc_html($field['label']); ?>
                                      </label>
                                    <?php else : ?>
                                      <label for="<?= esc_attr($fieldId); ?>"><?= esc_html($field['label']); ?></label>
                                      <?php if ($field['control'] === 'textarea') : ?>
                                        <textarea
                                          id="<?= esc_attr($fieldId); ?>"
                                          name="<?= esc_attr($field['name']); ?>"
                                          rows="<?= esc_attr($field['rows'] ?? 4); ?>"
                                        ><?= esc_textarea((string) $fieldValue); ?></textarea>
                                      <?php else : ?>
                                        <input
                                          id="<?= esc_attr($fieldId); ?>"
                                          name="<?= esc_attr($field['name']); ?>"
                                          type="text"
                                          maxlength="<?= esc_attr($field['maxlength'] ?? 120); ?>"
                                          value="<?= esc_attr((string) $fieldValue); ?>"
                                        >
                                      <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if (!empty($field['help'])) : ?>
                                      <p class="txt-small"><?= esc_html($field['help']); ?></p>
                                    <?php endif; ?>
                                  <?php endforeach; ?>
                                </div>
                              <?php endforeach; ?>
                            </fieldset>
                            <p class="riddle-final-answer-form__feedback" role="alert" aria-live="assertive"></p>
                            <div class="riddle-step-form__actions">
                              <button type="button" class="bouton-secondaire riddle-final-answer-cancel">
                                <?= esc_html__('Annuler', 'chassesautresor-com'); ?>
                              </button>
                              <button type="submit" class="bouton-principal">
                                <?= esc_html__('Enregistrer', 'chassesautresor-com'); ?>
                              </button>
                            </div>
                          </form>
                          <div class="champ-feedback"></div>
                        </div>
                        <?php
                    },
                ]
            );
            ?>

            <!-- Tentatives -->
            <?php
            get_template_part(
                'template-parts/common/edition-row',
                null,
                [
                    'class'      => 'champ-enigme champ-delai-tentative ' . (empty($retry_delay) ? 'champ-vide' : 'champ-rempli') . ($peut_editer ? '' : ' champ-desactive') . ($mode_validation === 'automatique' ? '' : ' cache'),
                    'attributes' => [
                        'data-champ'   => 'enigme_tentative.enigme_tentative_delai_secondes',
                        'data-cpt'     => 'enigme',
                        'data-post-id' => $enigme_id,
                        'data-no-edit' => '1',
                        'data-no-icon' => '1',
                    ],
                    'label' => function () {
                        ?>
                        <label for="enigme-delai-tentative"><?= esc_html__('Délai avant nouvel essai', 'chassesautresor-com'); ?>
                            <?php
                            get_template_part(
                                'template-parts/common/help-icon',
                                null,
                                [
                                    'aria_label' => __('Explication du délai entre deux essais', 'chassesautresor-com'),
                                    'classes'    => 'tentatives-aide',
                                    'variant'    => 'info',
                                    'title'      => __('Délai après une mauvaise réponse', 'chassesautresor-com'),
                                    'message'    => __('Durée en secondes avant une nouvelle soumission. Saisissez 0 pour désactiver le délai.', 'chassesautresor-com'),
                                ]
                            );
                            ?>
                        </label>
                        <?php
                    },
                    'content' => function () use ($retry_delay, $peut_editer) {
                        ?>
                        <div class="champ-edition">
                            <input type="number" id="enigme-delai-tentative" class="champ-input champ-delai-tentative champ-number" min="0" max="86400" step="1" value="<?= esc_attr($retry_delay); ?>" placeholder="0" <?= $peut_editer ? '' : 'disabled'; ?> />
                            <span class="champ-status"></span>
                            <span class="txt-small"><?= esc_html__('secondes', 'chassesautresor-com'); ?></span>
                        </div>
                        <div class="champ-feedback"></div>
                        <?php
                    },
                ]
            );
            ?>

            <?php
            $cout_attrs = [
                'data-champ'   => 'enigme_tentative.enigme_tentative_cout_points',
                'data-cpt'     => 'enigme',
                'data-post-id' => $enigme_id,
                'data-no-edit' => '1',
                'data-no-icon' => '1',
            ];
            if ($mode_validation === 'aucune') {
                $cout_attrs['style'] = 'display:none;';
            }
            $cout_normalise = trim((string) $cout);
            $is_payant = $cout_normalise !== '' && $cout_normalise !== '0' && (int) $cout !== 0;
            get_template_part(
                'template-parts/common/edition-row',
                null,
                [
                    'class'      => 'champ-enigme champ-cout-points champ-mode-fin ' . ($is_payant ? 'champ-rempli' : 'champ-vide') . ($peut_editer ? '' : ' champ-desactive') . ($mode_validation === 'aucune' ? ' cache' : ''),
                    'attributes' => $cout_attrs,
                    'label' => function () {
                        ?>
                        <label for="enigme-cout-toggle"><?= esc_html__('Coût d’une tentative', 'chassesautresor-com'); ?>
                            <?php
                            get_template_part(
                                'template-parts/common/help-icon',
                                null,
                                [
                                    'aria_label' => __('Informations sur le coût des tentatives', 'chassesautresor-com'),
                                    'classes'    => 'open-points-modal',
                                    'variant'    => 'info',
                                    'title'      => __('Tentative gratuite ou payante ?', 'chassesautresor-com'),
                                    'message'    => __('Vous êtes libre de définir le coût d’une tentative pour votre énigme : gratuite ou payante en points. Lorsqu’un joueur dépense des points pour soumettre une réponse, ceux-ci sont immédiatement crédités sur votre compte.', 'chassesautresor-com'),
                                ]
                            );
                            ?>
                        </label>
                        <?php
                    },
                    'content' => function () use ($cout, $peut_editer, $is_payant, $enigme_id) {
                        ?>
                        <div class="champ-mode-options">
                            <?php
                            get_template_part('template-parts/common/choice-bar', null, [
                                'id' => 'enigme-cout-toggle',
                                'aria_label' => __('Rendre la tentative payante', 'chassesautresor-com'),
                                'checked' => $is_payant,
                                'disabled' => !$peut_editer,
                                'off' => __('Gratuit', 'chassesautresor-com'),
                                'on' => __('Points', 'chassesautresor-com'),
                            ]);
                            ?>
                            <div id="champ-enigme-cout" class="champ-edition<?= $is_payant ? '' : ' cache'; ?>">
                                <input type="number" id="enigme-tentative-cout" class="champ-input champ-cout champ-number" min="0" max="999999" step="1" value="<?= esc_attr($is_payant ? $cout : '0'); ?>" placeholder="0" <?= $peut_editer ? '' : 'disabled'; ?> />
                                <span class="champ-status"></span>
                                <span class="txt-small"><?= esc_html__('points', 'chassesautresor-com'); ?></span>
                            </div>
                        </div>
                        <div class="champ-feedback"></div>
                        <?php
                    },
                ]
            );
            ?>

                </ul>
              </div>

              <!-- Accès -->
              <div class="resume-bloc resume-reglages">
                <h3><?= esc_html__('Accès', 'chassesautresor-com'); ?></h3>
                <ul class="resume-infos">

            <?php
            if (!function_exists('enigme_get_liste_prerequis_possibles')) {
                require_once get_stylesheet_directory() . '/inc/enigme/cta.php';
            }

            $condition           = get_field('enigme_acces_condition', $enigme_id) ?? 'immediat';
            $pre_requis_selected = get_field('enigme_acces_pre_requis', $enigme_id) ?: [];
            $prerequis_possibles = enigme_get_liste_prerequis_possibles($enigme_id);
            $has_prerequis       = !empty($prerequis_possibles);
            ?>
            <?php
            get_template_part(
                'template-parts/common/edition-row',
                null,
                [
                    'class'      => 'champ-enigme champ-acces champ-mode-fin' . ($peut_editer ? '' : ' champ-desactive'),
                    'attributes' => [
                        'data-champ'   => 'enigme_acces_condition',
                        'data-cpt'     => 'enigme',
                        'data-post-id' => $enigme_id,
                        'data-no-edit' => '1',
                        'data-no-icon' => '1',
                    ],
                    'label' => function () {
                        ?>
                        <label for="enigme_acces_libre"><?= esc_html__('Ouverture', 'chassesautresor-com'); ?></label>
                        <?php
                    },
                    'content' => function () use ($condition, $peut_editer, $date_deblocage, $enigme_id, $prerequis_possibles, $pre_requis_selected, $has_prerequis) {
                        ?>
                        <div class="champ-mode-options segmented-control">
                            <input id="enigme_acces_libre" type="radio" name="acf[enigme_acces_condition]" value="immediat" <?= $condition === 'immediat' ? 'checked' : ''; ?> <?= $peut_editer ? '' : 'disabled'; ?>>
                            <label for="enigme_acces_libre"><?= esc_html__('Libre', 'chassesautresor-com'); ?></label>

                            <input id="enigme_acces_date" type="radio" name="acf[enigme_acces_condition]" value="date_programmee" <?= $condition === 'date_programmee' ? 'checked' : ''; ?> <?= $peut_editer ? '' : 'disabled'; ?>>
                            <label for="enigme_acces_date"><?= esc_html__('Date programmée', 'chassesautresor-com'); ?></label>

                            <input id="enigme_acces_prerequis" type="radio" name="acf[enigme_acces_condition]" value="pre_requis" <?= $condition === 'pre_requis' ? 'checked' : ''; ?> <?= $peut_editer && $has_prerequis ? '' : 'disabled'; ?>>
                            <label for="enigme_acces_prerequis">
                                <?= esc_html__('Pré-requis', 'chassesautresor-com'); ?>
                                <?php
                                $message = $has_prerequis
                                    ? __('Sélectionnez les énigmes à résoudre avant celle-ci.', 'chassesautresor-com')
                                    : __('Aucune autre énigme disponible comme pré-requis.', 'chassesautresor-com');
                                get_template_part(
                                    'template-parts/common/help-icon',
                                    null,
                                    [
                                        'aria_label' => $message,
                                        'message'    => $message,
                                        'variant'    => 'info',
                                        'classes'    => 'validation-aide',
                                    ]
                                );
                                ?>
                            </label>
                        </div>

                        <div id="champ-enigme-date" class="champ-enigme champ-date<?= $condition === 'date_programmee' ? '' : ' cache'; ?><?= $peut_editer ? '' : ' champ-desactive'; ?>" data-champ="enigme_acces_date" data-cpt="enigme" data-post-id="<?= esc_attr($enigme_id); ?>" data-no-edit="1">
                            <input type="datetime-local" id="enigme-date-deblocage" name="enigme-date-deblocage" aria-label="<?= esc_attr__('Date de déblocage', 'chassesautresor-com'); ?>" value="<?= esc_attr($date_deblocage); ?>" data-previous="<?= esc_attr($date_deblocage); ?>" class="champ-inline-date champ-date-edit" <?= $peut_editer ? '' : 'disabled'; ?> />
                            <span class="champ-status"></span>
                            <div class="champ-feedback champ-date-feedback" style="display:none;"></div>
                        </div>

                        <div id="champ-enigme-pre-requis" class="champ-enigme champ-pre-requis<?= $condition === 'pre_requis' && $has_prerequis ? '' : ' cache'; ?><?= $peut_editer ? '' : ' champ-desactive'; ?><?= empty($pre_requis_selected) ? ' champ-vide' : ''; ?>" data-champ="enigme_acces_pre_requis" data-cpt="enigme" data-post-id="<?= esc_attr($enigme_id); ?>" data-no-edit="1">
                            <?php if ($has_prerequis) : ?>
                                <div class="liste-pre-requis">
                                    <?php foreach ($prerequis_possibles as $id => $titre) : ?>
                                        <?php
                                        $checked = in_array($id, $pre_requis_selected, true) ? 'checked' : '';
                                        ?>
                                        <label class="prerequis-item">
                                            <input type="checkbox" value="<?= esc_attr($id); ?>" <?= $checked; ?> <?= $peut_editer ? '' : 'disabled'; ?>>
                                            <span class="prerequis-mini">
                                                <span class="prerequis-titre"><?= esc_html($titre); ?></span>
                                                <span class="prerequis-check"><i class="fa-solid fa-check"></i></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <span class="champ-status"></span>
                                <div class="champ-feedback"></div>
                            <?php endif; ?>
                        </div>
                        <div class="champ-feedback"></div>
                        <?php
                    },
                ]
            );
            ?>


        </ul>
        </div>
      </div>
      </div>
      </div>

        <?php
        get_template_part(
            'template-parts/enigme/partials/enigme-partial-etapes-edition',
            null,
            [
                'enigme_id' => $enigme_id,
                'editable' => $peut_modifier,
            ]
        );
        ?>
      </div> <!-- .edition-panel-body -->
    </div> <!-- #enigme-tab-param -->

    <div <?= cta_shell_edition_tab_panel_attr('enigme', 'enigme-tab-stats'); ?>>
      <i class="fa-solid fa-chart-column tab-watermark" aria-hidden="true"></i>
      <div class="edition-panel-header">
        <h2><i class="fa-solid fa-chart-column"></i> <?= esc_html__('Statistiques', 'chassesautresor-com'); ?></h2>
      </div>
      <?php
      if (!function_exists('enigme_compter_joueurs_engages')) {
          require_once get_stylesheet_directory() . '/inc/enigme/stats.php';
      }
        $points_ui_enabled = !function_exists('cat_is_points_ui_enabled') || cat_is_points_ui_enabled();
        $periode = 'total';
        if ($stats_locked) {
            $nb_participants = $nb_tentatives = $nb_points = $nb_resolveurs = $nb_pending = 0;
            $solved_rate = 0.0;
        } else {
            $nb_participants = enigme_compter_joueurs_engages($enigme_id, $periode);
            $nb_tentatives   = enigme_compter_tentatives($enigme_id, $mode_validation, $periode);
            $nb_points       = $points_ui_enabled
                ? enigme_compter_points_depenses($enigme_id, $mode_validation, $periode)
                : 0;
            $excluded_stats = enigme_stats_excluded_user_ids((int) $enigme_id);
            $nb_resolveurs = cat_get_riddle_statistics_service()->countSolvedPlayers(
                (int) $enigme_id,
                $excluded_stats
            );
            $solved_rate = cat_get_riddle_statistics_service()->calculateResolutionRate(
                (int) $enigme_id,
                $excluded_stats
            );
            $nb_pending = cat_get_riddle_statistics_service()->countPendingReviews(
                (int) $enigme_id,
                $excluded_stats
            );
        }
      ?>
      <div class="edition-panel-body">
        <div class="stats-header">
            <p
              class="stats-updated"
              id="enigme-stats-status"
              role="status"
              data-loading="<?= esc_attr__('Chargement des statistiques…', 'chassesautresor-com'); ?>"
              data-error="<?= esc_attr__('Les statistiques n’ont pas pu être actualisées.', 'chassesautresor-com'); ?>"
              data-updated="<?= esc_attr__('Mis à jour à %s', 'chassesautresor-com'); ?>"
            >
              <?php
                $statsUpdatedAt = function_exists('wp_date') ? (string) wp_date('H:i') : '';
                echo esc_html(sprintf(__('Mis à jour à %s', 'chassesautresor-com'), $statsUpdatedAt));
              ?>
            </p>
            <button type="button" class="stats-reset" id="enigme-stats-refresh">
              <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
              <?= esc_html__('Actualiser', 'chassesautresor-com'); ?>
            </button>
            <nav
              class="progression-period"
              id="enigme-periode"
              aria-label="<?= esc_attr__('Période', 'chassesautresor-com'); ?>"
            >
              <?php
                $period_labels = [
                    'jour' => __('Aujourd’hui', 'chassesautresor-com'),
                    'semaine' => __('Cette semaine', 'chassesautresor-com'),
                    'mois' => __('Ce mois', 'chassesautresor-com'),
                    'total' => __('Total', 'chassesautresor-com'),
                ];
                foreach ($period_labels as $period_key => $period_label) :
                    ?>
                <button
                  type="button"
                  data-period="<?= esc_attr($period_key); ?>"
                  aria-pressed="<?= $period_key === 'total' ? 'true' : 'false'; ?>"
                >
                  <?= esc_html($period_label); ?>
                </button>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="dashboard-grid stats-cards" id="enigme-stats">
          <?php
          $card_class = $stats_locked ? 'disabled' : '';
          get_template_part('template-parts/common/stat-card', null, [
              'icon'  => 'fa-solid fa-users',
              'label' => esc_html__('Joueurs', 'chassesautresor-com'),
              'value' => $nb_participants,
              'stat'  => 'participants',
              'class' => $card_class,
          ]);
          get_template_part('template-parts/common/stat-card', null, [
              'icon'  => 'fa-solid fa-user-check',
              'label' => esc_html__('Résolue par', 'chassesautresor-com'),
              'value' => $nb_resolveurs,
              'detail' => sprintf(
                  /* translators: %s: percentage of players who started the riddle */
                  __('%s %% de ceux qui l’ont commencée', 'chassesautresor-com'),
                  number_format_i18n($solved_rate, 0)
              ),
              'note' => __('État actuel, indépendant de la période.', 'chassesautresor-com'),
              'stat'  => 'solved',
              'class' => $card_class,
          ]);
          get_template_part('template-parts/common/stat-card', null, [
              'icon'  => 'fa-solid fa-arrow-rotate-right',
              'label' => esc_html__('Tentatives', 'chassesautresor-com'),
              'value' => $nb_tentatives,
              'detail' => function_exists('cat_riddle_attempts_card_detail')
                  ? cat_riddle_attempts_card_detail(
                      (bool) $has_answer_steps,
                      $mode_validation !== 'aucune'
                  )
                  : '',
              'stat'  => 'tentatives',
              'style' => $show_attempt_tools ? '' : 'display:none;',
              'class' => $card_class,
          ]);
          if ($points_ui_enabled) {
              get_template_part('template-parts/common/stat-card', null, [
                  'icon'  => 'fa-solid fa-coins',
                  'label' => esc_html__('Points collectés', 'chassesautresor-com'),
                  'value' => $nb_points,
                  'stat'  => 'points',
                  'style' => ($mode_validation === 'aucune' || (int) $cout <= 0) ? 'display:none;' : '',
                  'class' => $card_class,
              ]);
          }
          $pending_url = function_exists('cta_shell_edition_url')
              ? cta_shell_edition_url('enigme', (int) $enigme_id, 'tentatives')
              : home_url('/outils/?enigme=' . (int) $enigme_id . '&section=tentatives');
          get_template_part('template-parts/common/stat-card', null, [
              'icon'  => 'fa-solid fa-hourglass-half',
              'label' => esc_html__('À valider', 'chassesautresor-com'),
              'value' => $nb_pending,
              'stat'  => 'pending',
              'style' => $nb_pending > 0 ? '' : 'display:none;',
              'url' => $pending_url,
              'url_label' => __('Voir les tentatives', 'chassesautresor-com'),
              'class' => $card_class,
          ]);
          ?>
        </div>
        <?php
        $par_page_participants = 25;
        $GLOBALS['enigme_participants_load_failed'] = false;
        $total_listed = $stats_locked ? 0 : enigme_compter_joueurs_liste((int) $enigme_id);
        $pages_participants = $stats_locked ? 0 : (int) ceil($total_listed / $par_page_participants);
        $participants = $stats_locked ? [] : enigme_lister_participants(
            $enigme_id,
            $mode_validation,
            $par_page_participants,
            0,
            'activite',
            'DESC'
        );
        ?>
        <?php if (!$stats_locked) : ?>
          <p class="stats-players-scope">
            <?php esc_html_e('Liste des joueurs depuis le début.', 'chassesautresor-com'); ?>
          </p>
          <p class="stats-player-search">
            <label for="enigme-player-search">
              <?php esc_html_e('Rechercher un joueur', 'chassesautresor-com'); ?>
            </label>
            <input
              type="search"
              id="enigme-player-search"
              name="enigme-player-search"
              autocomplete="off"
            >
          </p>
          <p
            class="stats-players-status"
            id="enigme-players-status"
            role="status"
            data-loading="<?php esc_attr_e('Chargement de la liste des joueurs…', 'chassesautresor-com'); ?>"
            data-error="<?php esc_attr_e('La liste des joueurs n’a pas pu être chargée.', 'chassesautresor-com'); ?>"
          ></p>
        <?php endif; ?>
        <div
          class="liste-participants"
          data-page="1"
          data-pages="<?= esc_attr($pages_participants); ?>"
          data-order="desc"
          data-orderby="activite"
          data-search=""
        >
          <?php get_template_part('template-parts/enigme/partials/enigme-partial-participants', null, [
              'participants'  => $participants,
              'page'          => 1,
              'par_page'      => $par_page_participants,
              'total'         => $total_listed,
              'pages'         => $pages_participants,
              'orderby'       => 'activite',
              'order'         => 'DESC',
              'stats_locked'  => $stats_locked,
              'enigme_id'     => (int) $enigme_id,
              'failed'        => !empty($GLOBALS['enigme_participants_load_failed']),
          ]); ?>
        </div>
      </div>
    </div>

<div <?= cta_shell_edition_tab_panel_attr('enigme', 'enigme-tab-soumission'); ?>>
  <i class="fa-solid fa-paper-plane tab-watermark" aria-hidden="true"></i>
  <div class="edition-panel-header">
      <h2><i class="fa-solid fa-paper-plane"></i> <?= esc_html__('Tentatives', 'chassesautresor-com'); ?> <span class="total-tentatives">(<?= intval(compter_tentatives_enigme($enigme_id)); ?>)</span></h2>
  </div>
<?php
  if (!function_exists('recuperer_tentatives_enigme')) {
    require_once get_stylesheet_directory() . '/inc/enigme/tentatives.php';
  }

  $par_page = 20;
  $focus_uid = isset($_GET['uid']) ? sanitize_text_field(wp_unslash((string) $_GET['uid'])) : '';
  $jumpToAttempt = $focus_uid !== ''
      && !isset($_GET['page_tentatives'])
      && function_exists('page_tentatives_pour_uid');
  if ($jumpToAttempt) {
      $page_tentatives = page_tentatives_pour_uid($enigme_id, $focus_uid, $par_page);
  } else {
      $page_tentatives = max(1, intval($_GET['page_tentatives'] ?? 1));
  }
  $offset = ($page_tentatives - 1) * $par_page;
  $tentatives = recuperer_tentatives_enigme($enigme_id, $par_page, $offset);
  $total_tentatives = compter_tentatives_enigme($enigme_id);
  $pages_tentatives = (int) ceil($total_tentatives / $par_page);
  ?>
  <div
    class="liste-tentatives"
    data-page="<?= esc_attr($page_tentatives); ?>"
    data-total="<?= esc_attr($total_tentatives); ?>"
    data-pages="<?= esc_attr($pages_tentatives); ?>"
    data-focus-uid="<?= esc_attr($focus_uid); ?>"
  >
    <?php get_template_part('template-parts/enigme/partials/enigme-partial-tentatives', null, [
      'tentatives' => $tentatives,
      'page'       => $page_tentatives,
      'par_page'   => $par_page,
      'total'      => $total_tentatives,
      'pages'      => $pages_tentatives,
      'focus_uid'  => $focus_uid,
    ]); ?>
  </div>
</div>

<?php
get_template_part(
    'template-parts/common/edition-animation',
    null,
    [
        'objet_type' => 'enigme',
        'objet_id'   => $enigme_id,
    ]
);
if (utilisateur_peut_supprimer_enigme($enigme_id)) :
    ?>
  <div class="edition-panel-footer edition-delete">
    <button type="button" id="bouton-supprimer-enigme" class="edition-delete__button">
      <i class="fa-solid fa-trash" aria-hidden="true"></i>
      <?= esc_html__('Supprimer l’énigme', 'chassesautresor-com'); ?>
    </button>
  </div>
    <?php
endif;
?>
  </section>
<?php endif; ?>
