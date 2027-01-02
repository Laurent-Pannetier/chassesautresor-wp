<?php
defined('ABSPATH') || exit;

$post_id = $args['post_id'] ?? null;
$user_id = $args['user_id'] ?? get_current_user_id();

$is_demo_guest = !$user_id && $post_id
    && ChassesAuTresor\Core\Demo\GuestDemoGame::isPlaying((int) $post_id);
if (!$post_id || (!$user_id && !$is_demo_guest)) {
    return;
}

if (!function_exists('est_enigme_resolue_par_utilisateur')) {
    require_once get_theme_file_path('inc/statut-functions.php');
}

// 🛡️ Organisateur / admin : on n'affiche rien
$chasse_id = recuperer_id_chasse_associee($post_id);
if (
  current_user_can('manage_options') ||
  utilisateur_est_organisateur_associe_a_chasse($user_id, $chasse_id)
  ) {
    return;
  }

$stepIds = (new ChassesAuTresor\Core\Content\RiddleStepQueryService())->findOrderedIds((int) $post_id);
$stepState = null;
if ($stepIds !== []) {
    global $wpdb;
    $stepState = ChassesAuTresor\Core\Support\CoreServiceFactory::riddleStepProgress($wpdb)->getState(
        (int) $user_id,
        (int) $post_id,
        $stepIds
    );
    if (
        !empty($stepState['final_answer_unlocked'])
        && class_exists(ChassesAuTresor\Core\Progress\RiddleStepPathCompletion::class)
    ) {
        (new ChassesAuTresor\Core\Progress\RiddleStepPathCompletion())->close(
            (int) $user_id,
            (int) $post_id,
            $stepState
        );
    }
}

$closesOnPath = function_exists('cat_riddle_closes_on_step_path')
    && cat_riddle_closes_on_step_path((int) $post_id);
$solved = est_enigme_resolue_par_utilisateur((int) $user_id, (int) $post_id);
if ($solved) {
    $resolution_date = cat_get_hunt_progress_service()->getRiddleResolutionDate(
        (int) $user_id,
        (int) $post_id
    );
    if ($resolution_date) {
        $formatted_date = wp_date('d/m/y \\à H:i', strtotime($resolution_date));
        $message        = sprintf(
            __('Vous avez résolu cette énigme le %s.', 'chassesautresor-com'),
            $formatted_date
        );
    } else {
        $message = __('Énigme résolue', 'chassesautresor-com');
    }
    // The prologue has its own words for its end, right under the last page.
    if (!ChassesAuTresor\Core\Demo\DemoHunt::isRiddle((int) $post_id)) {
        echo '<p class="message-joueur-statut">✅ ' . esc_html($message) . '</p>';
    }
    if (!$closesOnPath) {
        return;
    }
}

if ($stepIds !== [] && is_array($stepState)) {
    get_template_part(
        'template-parts/enigme/partials/enigme-partial-etapes-joueur',
        null,
        [
            'riddle_id' => (int) $post_id,
            'state' => $stepState,
        ]
    );
    if (!$stepState['final_answer_unlocked']) {
        return;
    }
    if ($solved && ChassesAuTresor\Core\Demo\DemoHunt::isRiddle((int) $post_id)) {
        get_template_part('template-parts/enigme/partials/enigme-partial-demo-fin');
        return;
    }
}

// Récupération du mode de validation
$mode_validation = get_field('enigme_mode_validation', $post_id);
if (!in_array($mode_validation, ['automatique', 'manuelle'])) {
    return;
}

if ($is_demo_guest) {
    get_template_part('template-parts/enigme/partials/enigme-partial-connexion', null, ['post_id' => (int) $post_id]);
    return;
}

$cout = (int) get_field('enigme_tentative_cout_points', $post_id);
$solde_avant = get_user_points($user_id);
$solde_apres = $solde_avant - $cout;
$seuil_cout_eleve = (int) get_option('enigme_cout_eleve', 300);

if ($mode_validation === 'manuelle') {
    if (!utilisateur_peut_repondre_manuelle($user_id, $post_id)) {
        $statut = enigme_get_statut_utilisateur($post_id, $user_id);
        if ($statut === 'soumis') {
            $tentative = cat_get_riddle_attempt_service()->findLatestPendingForUserAndRiddle(
                (int) $user_id,
                (int) $post_id
            );
            if ($tentative) {
                $timestamp   = strtotime($tentative->date_tentative);
                $date        = wp_date('d/m/Y', $timestamp);
                $time        = wp_date('H:i', $timestamp);
                $account_url = home_url('/mon-compte/');
                $message     = sprintf(
                    __(
                        '⏳ Votre tentative %1$s a été soumise le %2$s à %3$s.<br>' .
                        'Vous serez immédiatement averti de son traitement par l\'organisateur par email ' .
                        'et sur votre <a href="%4$s">espace personnel</a>.',
                        'chassesautresor-com'
                    ),
                    '#' . $tentative->id,
                    $date,
                    $time,
                    $account_url
                );
                echo '<p class="message-joueur-statut">' . wp_kses_post($message) . '</p>';
            } else {
                echo '<p class="message-joueur-statut">' . esc_html__('⏳ Votre tentative est en cours de traitement.', 'chassesautresor-com') . '</p>';
            }
        } else {
            $resolution_date = cat_get_hunt_progress_service()->getRiddleResolutionDate(
                (int) $user_id,
                (int) $post_id
            );
            if ($resolution_date) {
                $formatted_date = wp_date('d/m/y \\à H:i', strtotime($resolution_date));
                $message        = sprintf(
                    __('Vous avez résolu cette énigme le %s.', 'chassesautresor-com'),
                    $formatted_date
                );
            } else {
                $message = __('Énigme résolue', 'chassesautresor-com');
            }
            echo '<p class="message-joueur-statut">✅ ' . esc_html($message) . '</p>';
        }
        return;
    }
    echo do_shortcode('[formulaire_reponse_manuelle id="' . esc_attr($post_id) . '"]');
    return;
}

global $wpdb;
$retry_state = ChassesAuTresor\Core\Support\CoreServiceFactory::riddleRetry($wpdb)->getState(
    (int) $user_id,
    (int) $post_id
);
$boutique_url = esc_url(home_url('/boutique/'));
$disabled = '';
$label_btn = esc_html__('Valider', 'chassesautresor-com');
$points_manquants = 0;

if ($cout > $solde_avant) {
    $disabled = 'disabled';
    $points_manquants = $cout - $solde_avant;
}

if ($points_manquants <= 0 && $cout > 0) {
    $label_btn = sprintf(
        esc_html__('Valider — %d pts', 'chassesautresor-com'),
        $cout
    );
}

$badge_html = '';
if ($mode_validation !== 'aucune') {
    if ($mode_validation === 'automatique') {
        $icon_html = trim(get_svg_icon('automatic'));
        $message   = __("Mode de validation de l'énigme automatique. Vous connaîtrez le résultat de votre tentative immédiatement après l'avoir soumise.", 'chassesautresor-com');
    } else {
        $icon_html         = '<i class="fa-solid fa-envelope" aria-hidden="true"></i>';
        $organisateur_id   = get_organisateur_from_chasse($chasse_id);
        $organisateur_nom  = $organisateur_id ? get_the_title($organisateur_id) : '';
        $organisateur_lien = $organisateur_id ? get_permalink($organisateur_id) : '#';
        $message           = sprintf(
            __("Mode de validation de l'énigme manuelle. Vous connaîtrez le résultat de votre tentative après son traitement par %s.", 'chassesautresor-com'),
            '<a href="' . esc_url($organisateur_lien) . '">' . esc_html($organisateur_nom) . '</a>'
        );
    }
    $badge_html = '<button type="button" class="badge-validation" data-tooltip="'
        . esc_attr($message)
        . '">' . $icon_html . '</button>';
}

$configuration = (new ChassesAuTresor\Core\Progress\AnswerWidgetConfigurationService())
    ->forRiddle((int) $post_id);
$widget_view = (new ChassesAuTresor\Core\Progress\AnswerWidgetPlayerViewService())->build(
    $configuration
);
$nonce = wp_create_nonce($widget_view['nonce_action']);
$is_text_widget = ($widget_view['type'] ?? 'text') === 'text';
$reply_key = 'final-' . (int) $post_id;
echo cat_reponse_launcher_open($reply_key);
?>

<form
    class="<?= esc_attr($widget_view['form_class']); ?> is-reply-widget"
    data-riddle-reply-key="<?= esc_attr($reply_key); ?>"
    data-widget-action="<?= esc_attr($widget_view['action']); ?>"
    data-cout="<?= esc_attr($cout); ?>"
    data-solde-avant="<?= esc_attr($solde_avant); ?>"
    data-solde-apres="<?= esc_attr($solde_apres); ?>"
    data-seuil="<?= esc_attr($seuil_cout_eleve); ?>"
    data-retry-state="<?= esc_attr(wp_json_encode($retry_state)); ?>"
    data-submit-disabled="<?= $disabled !== '' ? '1' : '0'; ?>"
    aria-busy="false"
>
    <h3><?= $badge_html . esc_html__('Votre réponse', 'chassesautresor-com'); ?></h3>

    <div class="reponse-feedback" style="display:none"></div>
  <?php if ($points_manquants > 0) : ?>
    <p class="message-limite" data-points="manquants">
      <?= esc_html(
          sprintf(
              __('Il vous manque %d points pour soumettre votre réponse.', 'chassesautresor-com'),
              $points_manquants
          )
      ); ?>
    </p>
  <?php elseif ($is_text_widget) : ?>
    <input
      type="text"
      name="reponse"
      id="reponse_auto_<?= esc_attr($post_id); ?>"
      aria-describedby="reponse_note_<?= esc_attr($post_id); ?>"
      required
    >
    <p class="riddle-answer-note" id="reponse_note_<?= esc_attr($post_id); ?>">
      <?= esc_html($widget_view['input_note']); ?>
    </p>
  <?php else : ?>
    <?php
    get_template_part(
        'template-parts/enigme/partials/enigme-partial-answer-widget-controls',
        null,
        [
            'widget_view' => $widget_view,
            'field_suffix' => 'final-' . (int) $post_id,
            'submit_label' => $label_btn,
        ]
    );
    ?>
  <?php endif; ?>
  <input type="hidden" name="enigme_id" value="<?= esc_attr($post_id); ?>">
  <input type="hidden" name="nonce" value="<?= esc_attr($nonce); ?>">
  <?php if ($points_manquants > 0 || $is_text_widget) : ?>
  <div class="reponse-cta-row">
    <?php if ($points_manquants > 0) : ?>
      <a href="<?= esc_url($boutique_url); ?>" class="bouton-cta points-manquants" title="<?= esc_attr__('Accéder à la boutique', 'chassesautresor-com'); ?>">
        <span class="points-plus-circle">+</span>
        <?= esc_html__('Ajouter des points', 'chassesautresor-com'); ?>
      </a>
    <?php else : ?>
      <button type="submit" class="bouton-cta bouton-cta--color" <?= $disabled; ?>><?= $label_btn; ?></button>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($points_manquants <= 0 && $cout > 0) : ?>
    <p class="points-sousligne txt-small">
      <?= esc_html(
          sprintf(
              __('Solde : %1$d → %2$d pts', 'chassesautresor-com'),
              $solde_avant,
              $solde_apres
          )
      ); ?>
    </p>
  <?php endif; ?>
</form>
<?php echo cat_reponse_launcher_close(); ?>
