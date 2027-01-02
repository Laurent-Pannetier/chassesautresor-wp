<?php

defined('ABSPATH') || exit;

$riddleId = isset($args['enigme_id']) ? (int) $args['enigme_id'] : 0;
$editable = !empty($args['editable']);
$stepIds = $riddleId > 0
    ? (new ChassesAuTresor\Core\Content\RiddleStepQueryService())->findOrderedIds($riddleId)
    : [];
$structureLocked = false;
if ($riddleId > 0 && !ChassesAuTresor\Core\Demo\DemoHunt::isRiddle($riddleId)) {
    global $wpdb;
    $structureLocked = (new ChassesAuTresor\Core\Content\RiddleStepStructureLockService())->isLocked(
        $riddleId,
        static fn (string $field, int $postId) => get_field($field, $postId),
        static fn (int $id): bool => ChassesAuTresor\Core\Support\CoreServiceFactory::riddleStepProgress($wpdb)
            ->hasProgressForRiddle($id)
    );
}
$widgetDefinitions = (new ChassesAuTresor\Core\Progress\AnswerWidgetEditorViewService())->widgets();
$widgetLabels = array_column($widgetDefinitions, 'label', 'type');
$widgetReadonly = $structureLocked ? 'disabled' : '';
?>
<section
  class="riddle-steps-editor"
  data-riddle-id="<?= esc_attr($riddleId); ?>"
  data-structure-locked="<?= $structureLocked ? '1' : '0'; ?>"
>
  <div class="riddle-steps-editor__overview">
  <div class="riddle-steps-editor__header">
    <div>
      <h3><?= esc_html__('Étapes intermédiaires', 'chassesautresor-com'); ?></h3>
      <p class="txt-small">
        <?= esc_html__(
            'Dans l’ordre du parcours. Une bonne réponse révèle les pages de l’étape, puis ouvre la suivante.',
            'chassesautresor-com'
        ); ?>
      </p>
    </div>
    <?php if ($editable && !$structureLocked) : ?>
      <button type="button" class="bouton-cta riddle-step-add">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <?= esc_html__('Ajouter une étape', 'chassesautresor-com'); ?>
      </button>
    <?php endif; ?>
  </div>

  <?php if ($structureLocked) : ?>
    <p class="riddle-steps-editor__lock-notice">
      <i class="fa-solid fa-lock" aria-hidden="true"></i>
      <?= esc_html__(
          'Le parcours a commencé : les étapes sont figées, mais leur contenu reste modifiable.',
          'chassesautresor-com'
      ); ?>
    </p>
  <?php endif; ?>

  <ol
    class="riddle-steps-editor__list"
    data-empty="<?= esc_attr__('Aucune étape intermédiaire.', 'chassesautresor-com'); ?>"
  >
    <?php foreach ($stepIds as $index => $stepId) : ?>
      <?php
      $stepWidget = (string) (get_field('etape_reponse_widget', $stepId) ?: 'click');
      $stepPages = count(ChassesAuTresor\Core\Content\RiddleStepGallery::idsForStep((int) $stepId));
      $stepMeta = [
          $widgetLabels[$stepWidget] ?? $stepWidget,
          $stepPages > 0
              ? sprintf(
                  /* translators: %d: number of comic pages of the step */
                  _n('%d page', '%d pages', $stepPages, 'chassesautresor-com'),
                  $stepPages
              )
              : __('aucune page', 'chassesautresor-com'),
      ];
      $label = html_entity_decode((string) get_the_title($stepId), ENT_QUOTES, 'UTF-8');
      $stepIssue = (new ChassesAuTresor\Core\Content\RiddleStepCompletenessService())->issueMessage(
          (int) $stepId,
          'get_the_title',
          'get_field'
      );
      ?>
      <li
        class="riddle-step-card<?= $stepIssue !== '' ? ' is-incomplete' : ''; ?>"
        data-step-id="<?= esc_attr($stepId); ?>"
        draggable="<?= $editable && !$structureLocked ? 'true' : 'false'; ?>"
      >
        <?php if ($editable && !$structureLocked) : ?>
          <span class="riddle-step-card__handle" aria-hidden="true">
            <i class="fa-solid fa-grip-vertical"></i>
          </span>
        <?php endif; ?>
        <span class="riddle-step-card__rank"><?= esc_html((string) ($index + 1)); ?></span>
        <span class="riddle-step-card__content">
          <strong><?= esc_html($label); ?></strong>
          <span class="riddle-step-card__meta"><?= esc_html(implode(' · ', $stepMeta)); ?></span>
          <?php if ($stepIssue !== '') : ?>
            <?php
            get_template_part(
                'template-parts/enigme/partials/enigme-partial-answer-gap',
                null,
                [
                    'message' => $stepIssue,
                    'id' => 'answer-gap-step-' . (int) $stepId,
                ]
            );
            ?>
          <?php endif; ?>
        </span>
        <?php if ($editable) : ?>
          <span class="riddle-step-card__actions">
            <button type="button" class="bouton-tertiaire riddle-step-edit">
              <?= esc_html__('Modifier', 'chassesautresor-com'); ?>
            </button>
            <?php if (!$structureLocked) : ?>
              <button type="button" class="bouton-texte secondaire riddle-step-delete">
                <?= esc_html__('Supprimer', 'chassesautresor-com'); ?>
              </button>
            <?php endif; ?>
          </span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>
  <p class="riddle-steps-editor__feedback" role="status" aria-live="polite"></p>
  </div>

  <?php if ($editable) : ?>
    <form class="riddle-step-form" hidden>
      <div class="riddle-step-form__header">
        <button type="button" class="riddle-step-form__pill riddle-step-back">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
          <?= esc_html__('Retour aux étapes', 'chassesautresor-com'); ?>
        </button>
        <h3 class="riddle-step-form__heading" tabindex="-1"><?= esc_html__('Nouvelle étape', 'chassesautresor-com'); ?></h3>
        <div class="riddle-step-form__nav">
          <button type="button" class="riddle-step-form__pill riddle-step-previous">
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
            <?= esc_html__('Précédente', 'chassesautresor-com'); ?>
          </button>
          <button type="button" class="riddle-step-form__pill riddle-step-next">
            <?= esc_html__('Suivante', 'chassesautresor-com'); ?>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
          </button>
        </div>
      </div>
      <input type="hidden" name="etape_id" value="">
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-title"><?= esc_html__('Nom interne', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <input id="riddle-step-title" name="titre" type="text" maxlength="120" required>
          <p class="txt-small"><?= esc_html__('Ce nom n’est jamais affiché aux joueurs.', 'chassesautresor-com'); ?></p>
        </div>
      </div>
      <fieldset class="riddle-step-form__block riddle-step-form__answer" data-widget-readonly="<?= $structureLocked ? '1' : '0'; ?>">
        <legend>
          <?= esc_html__('Réponse de l’étape', 'chassesautresor-com'); ?>
          <?php
          get_template_part(
              'template-parts/enigme/partials/enigme-partial-answer-gap',
              null,
              [
                  'compact' => true,
                  'hidden' => true,
                  'id' => 'answer-gap-step-legend-' . $riddleId,
              ]
          );
          ?>
        </legend>
        <?php if ($structureLocked) : ?>
          <p class="txt-small">
            <?= esc_html__(
                'Le parcours a commencé : le type de widget et ses réponses sont en lecture seule. '
                . 'Vous pouvez encore modifier le texte, les pages et la présentation ci-dessous.',
                'chassesautresor-com'
            ); ?>
          </p>
        <?php endif; ?>
        <div class="riddle-step-form__row">
        <label for="riddle-step-widget"><?= esc_html__('Mode de réponse', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
        <select id="riddle-step-widget" name="widget" <?= esc_attr($widgetReadonly); ?>>
          <?php foreach ($widgetDefinitions as $widgetDefinition) : ?>
            <option value="<?= esc_attr($widgetDefinition['type']); ?>">
              <?= esc_html($widgetDefinition['label']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        </div>
        </div>
        <?php foreach ($widgetDefinitions as $widgetIndex => $widgetDefinition) : ?>
          <div
            class="riddle-step-widget-config"
            data-widget="<?= esc_attr($widgetDefinition['type']); ?>"
            <?= $widgetIndex === 0 ? '' : 'hidden'; ?>
          >
            <?php foreach ($widgetDefinition['fields'] as $field) : ?>
              <?php $fieldId = 'riddle-step-' . str_replace('_', '-', $field['name']); ?>
              <div class="riddle-step-form__row">
              <?php if ($field['control'] === 'checkbox') : ?>
                <div class="riddle-step-form__control">
                <label class="riddle-step-form__check">
                  <input
                    type="checkbox"
                    name="<?= esc_attr($field['name']); ?>"
                    value="1"
                    <?= !empty($field['checked']) ? 'checked' : ''; ?>
                    <?= esc_attr($widgetReadonly); ?>
                  >
                  <?= esc_html($field['label']); ?>
                </label>
              <?php else : ?>
                <label for="<?= esc_attr($fieldId); ?>"><?= esc_html($field['label']); ?></label>
                <div class="riddle-step-form__control">
                <?php if ($field['control'] === 'textarea') : ?>
                  <textarea
                    id="<?= esc_attr($fieldId); ?>"
                    name="<?= esc_attr($field['name']); ?>"
                    rows="<?= esc_attr($field['rows'] ?? 4); ?>"
                    <?= esc_attr($widgetReadonly); ?>
                  ></textarea>
                <?php else : ?>
                  <input
                    id="<?= esc_attr($fieldId); ?>"
                    name="<?= esc_attr($field['name']); ?>"
                    type="text"
                    maxlength="<?= esc_attr($field['maxlength'] ?? 120); ?>"
                    value="<?= esc_attr($field['default'] ?? ''); ?>"
                    <?= esc_attr($widgetReadonly); ?>
                  >
                <?php endif; ?>
              <?php endif; ?>
              <?php if (!empty($field['help'])) : ?>
                <p class="txt-small"><?= esc_html($field['help']); ?></p>
              <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </fieldset>
      <div class="riddle-step-form__block">
        <h4><?= esc_html__('Pages révélées après la bonne réponse', 'chassesautresor-com'); ?></h4>
        <p class="txt-small">
          <?= esc_html__(
              'Elles prolongent la BD, sans joint. Largeur 1380 px, hauteur libre.',
              'chassesautresor-com'
          ); ?>
        </p>
        <div class="riddle-step-form__pages">
          <div class="riddle-step-form__image-preview"></div>
          <button type="button" class="riddle-step-image-select">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <?= esc_html__('Ajouter des pages', 'chassesautresor-com'); ?>
          </button>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-phrase"><?= esc_html__('Phrase de réussite', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <input id="riddle-step-phrase" name="phrase_reussite" type="text" maxlength="140">
          <p class="txt-small">
            <?= esc_html__('Affichée sous « Bien vu ! » après la bonne réponse. Facultative.', 'chassesautresor-com'); ?>
          </p>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-revele"><?= esc_html__('Texte affiché à la place de la réponse', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <input id="riddle-step-revele" name="texte_reussite" type="text" maxlength="60">
          <p class="txt-small"><?= esc_html__('En lettres de feu dans la fenêtre de réussite. Vide : la réponse du joueur.', 'chassesautresor-com'); ?></p>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-precision"><?= esc_html__('Précision sous la phrase de réussite', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <input id="riddle-step-precision" name="precision_reussite" type="text" maxlength="200">
          <p class="txt-small"><?= esc_html__('Petite ligne, affichée seulement avec un texte à la place de la réponse.', 'chassesautresor-com'); ?></p>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-bouton"><?= esc_html__('Bouton de la fenêtre de réussite', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <input id="riddle-step-bouton" name="bouton_reussite" type="text" maxlength="40">
          <p class="txt-small"><?= esc_html__('Vide : « Continuer ».', 'chassesautresor-com'); ?></p>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-delai"><?= esc_html__('Délai après une mauvaise réponse (minutes)', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <input id="riddle-step-delai" name="delai_minutes" type="number" min="0" max="10080" step="1">
          <p class="txt-small"><?= esc_html__('Vide : le délai de l’énigme. 0 : aucun délai.', 'chassesautresor-com'); ?></p>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-fond"><?= esc_html__('Fond du formulaire', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <select id="riddle-step-fond" name="fond">
            <option value=""><?= esc_html__('Normal', 'chassesautresor-com'); ?></option>
            <?php foreach (ChassesAuTresor\Core\Content\RiddleStepLook::COLORS as $formColor) : ?>
              <option value="<?= esc_attr($formColor); ?>"><?= esc_html(ucfirst($formColor)); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-geante"><?= esc_html__('Taille de la phrase de réussite', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <select id="riddle-step-geante" name="phrase_geante">
            <option value="0"><?= esc_html__('Normale', 'chassesautresor-com'); ?></option>
            <option value="1"><?= esc_html__('Très grande', 'chassesautresor-com'); ?></option>
          </select>
          <p class="txt-small"><?= esc_html__('Pour un mot ou deux.', 'chassesautresor-com'); ?></p>
        </div>
      </div>
      <div class="riddle-step-form__block riddle-step-form__row">
        <label for="riddle-step-renverse"><?= esc_html__('Sens du formulaire', 'chassesautresor-com'); ?></label>
        <div class="riddle-step-form__control">
          <select id="riddle-step-renverse" name="renverse">
            <option value="0"><?= esc_html__('À l’endroit', 'chassesautresor-com'); ?></option>
            <option value="1"><?= esc_html__('À l’envers', 'chassesautresor-com'); ?></option>
          </select>
          <p class="txt-small"><?= esc_html__('La réponse déjà saisie et les messages restent à l’endroit. Sans effet sur une calculette.', 'chassesautresor-com'); ?></p>
        </div>
      </div>
      <fieldset class="riddle-step-form__block indice-effet" data-step-effect="etape_effet"></fieldset>
      <fieldset class="riddle-step-form__block indice-effet" data-step-effect="etape_effet_second"></fieldset>
      <details class="riddle-step-form__block riddle-step-form__text edition-optional">
        <summary class="edition-optional__summary">
          <span class="edition-optional__title" id="riddle-step-content-label">
            <?= esc_html__('Texte de l’étape', 'chassesautresor-com'); ?>
          </span>
          <span class="edition-optional__hint"><?= esc_html__('optionnel', 'chassesautresor-com'); ?></span>
        </summary>
        <p class="txt-small">
          <?= esc_html__(
              'Affiché avec la question. Un texte ou une page est obligatoire pour Simple clic et Réponse texte.',
              'chassesautresor-com'
          ); ?>
        </p>
        <div
          class="riddle-step-form__content-editor"
          contenteditable="true"
          role="textbox"
          aria-labelledby="riddle-step-content-label"
          aria-multiline="true"
        ></div>
        <textarea id="riddle-step-content" name="contenu" hidden></textarea>
      </details>
      <p class="riddle-step-form__feedback" role="alert" aria-live="assertive"></p>
      <div class="riddle-step-form__actions">
        <button type="button" class="riddle-step-form__pill riddle-step-back">
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
          <?= esc_html__('Retour aux étapes', 'chassesautresor-com'); ?>
        </button>
        <button type="submit" class="bouton-principal">
          <?= esc_html__('Enregistrer l’étape', 'chassesautresor-com'); ?>
        </button>
      </div>
    </form>
  <?php endif; ?>
</section>
