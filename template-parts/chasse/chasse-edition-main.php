<?php

/**
 * Template Part: Édition d'une chasse dans le dashboard
 * Requiert : $args['chasse_id']
 */

defined('ABSPATH') || exit;

$chasse_id = $args['chasse_id'] ?? null;
if (!$chasse_id || get_post_type($chasse_id) !== 'chasse') {
  return;
}

if (function_exists('cat_refresh_hunt_status_if_stale')) {
    cat_refresh_hunt_status_if_stale((int) $chasse_id);
}

$peut_modifier = utilisateur_peut_voir_panneau($chasse_id);
$peut_editer   = utilisateur_peut_editer_champs($chasse_id);
$peut_editer_titre = champ_est_editable('post_title', $chasse_id);
$peut_editer_cout  = champ_est_editable('caracteristiques.chasse_infos_cout_points', $chasse_id);

$infos_chasse = $args['infos_chasse'] ?? preparer_infos_affichage_chasse($chasse_id);

$enigme_ids = recuperer_ids_enigmes_pour_chasse($chasse_id);
$nombre_enigmes = count($enigme_ids);
$nombre_joueurs = 0;
if (class_exists(\ChassesAuTresor\Core\Progress\HuntEngagementRepository::class)) {
    global $wpdb;
    $nombre_joueurs = (new \ChassesAuTresor\Core\Progress\HuntEngagementRepository($wpdb))
        ->countByHunt((int) $chasse_id);
}

$image_id   = $infos_chasse['image_id'] ?? null;
$image_url  = $image_id ? wp_get_attachment_image_src($image_id, 'thumbnail')[0] : null;
$titled_image_id  = \ChassesAuTresor\Core\Site\HuntTitledImage::id((int) $chasse_id);
$titled_image_url = $titled_image_id > 0 ? (string) wp_get_attachment_image_url($titled_image_id, 'thumbnail') : '';
$banner_raw = function_exists('get_field') ? get_field('chasse_bandeau_accueil', $chasse_id) : null;
$banner_id  = 0;
if (is_array($banner_raw)) {
    $banner_id = (int) ($banner_raw['ID'] ?? $banner_raw['id'] ?? 0);
} elseif (is_numeric($banner_raw)) {
    $banner_id = (int) $banner_raw;
}
$banner_mime = '';
if (is_array($banner_raw) && !empty($banner_raw['mime_type']) && is_string($banner_raw['mime_type'])) {
    $banner_mime = $banner_raw['mime_type'];
}
if ($banner_mime === '' && $banner_id > 0 && function_exists('get_post_mime_type')) {
    $detected_mime = get_post_mime_type($banner_id);
    $banner_mime = is_string($detected_mime) ? $detected_mime : '';
}
$banner_is_video = strncmp($banner_mime, 'video/', 6) === 0;
$banner_url = '';
if ($banner_is_video) {
    if (is_array($banner_raw) && !empty($banner_raw['url']) && is_string($banner_raw['url'])) {
        $banner_url = $banner_raw['url'];
    } elseif ($banner_id > 0 && function_exists('wp_get_attachment_url')) {
        $resolved_banner = wp_get_attachment_url($banner_id);
        $banner_url = is_string($resolved_banner) ? $resolved_banner : '';
    }
} elseif ($banner_id > 0) {
    $banner_src = wp_get_attachment_image_src($banner_id, 'medium');
    $banner_url = is_array($banner_src) ? (string) $banner_src[0] : '';
}
$description = $infos_chasse['description'];
$accroche = function_exists('get_field') ? (string) get_field('chasse_principale_accroche', $chasse_id) : '';
$reglement = function_exists('get_field') ? (string) get_field('chasse_reglement', $chasse_id) : '';
$titre = get_the_title($chasse_id);
$liens = $infos_chasse['liens'];
$recompense = $infos_chasse['champs']['lot'];
$valeur     = $infos_chasse['champs']['valeur_recompense'];
$titre_recompense = $infos_chasse['champs']['titre_recompense'];
$detail_recompense = function_exists('get_field')
    ? trim((string) get_field('chasse_infos_recompense_detail', $chasse_id))
    : '';
$libelle_recompense = function_exists('get_field')
    ? trim((string) get_field('chasse_infos_recompense_valeur_libelle', $chasse_id))
    : '';
$image_recompense = function_exists('get_field') && function_exists('cat_hunt_reward_image_id')
    ? cat_hunt_reward_image_id(get_field('chasse_infos_recompense_image', $chasse_id))
    : 0;
$image_recompense_url = $image_recompense > 0
    ? (string) (wp_get_attachment_image_url($image_recompense, 'thumbnail') ?: '')
    : '';
$cout       = $infos_chasse['champs']['cout_points'];
$date_debut = $infos_chasse['champs']['date_debut'];
$date_fin   = $infos_chasse['champs']['date_fin'];
$date_decouverte = $infos_chasse['champs']['date_decouverte'];
$date_decouverte_formatee = $date_decouverte ? formater_date_heure($date_decouverte) : '';
$gagnants = $infos_chasse['champs']['gagnants'];

// 🎯 Conversion des dates pour les champs <input>
$date_debut_obj = convertir_en_datetime($date_debut);
$date_debut_iso = $date_debut_obj ? $date_debut_obj->format('Y-m-d\TH:i') : '';

$date_fin_obj = convertir_en_datetime($date_fin);
$date_fin_iso = $date_fin_obj ? $date_fin_obj->format('Y-m-d') : '';
$debut_differe = (bool) get_post_meta($chasse_id, 'chasse_infos_date_debut_differee', true);
$illimitee  = $infos_chasse['champs']['illimitee'];
$nb_max     = $infos_chasse['champs']['nb_max'] ?? 1;
$mode_fin   = $infos_chasse['champs']['mode_fin'] ?? 'automatique';
$statut_metier = $infos_chasse['statut'] ?? 'revision';
$icone_id = function_exists('cat_hunt_icon_id') ? cat_hunt_icon_id((int) $chasse_id) : 0;
$icone_url = '';
if ($icone_id > 0) {
    $icone_src = wp_get_attachment_image_src($icone_id, 'thumbnail');
    $icone_url = is_array($icone_src) ? (string) $icone_src[0] : '';
}
$mise_en_avant = function_exists('cat_hunt_is_treated_as_featured')
    && cat_hunt_is_treated_as_featured((int) $chasse_id);
$en_tete = $mise_en_avant
    || (function_exists('cat_hunt_is_head') && cat_hunt_is_head((int) $chasse_id));
$archivee = function_exists('cat_hunt_is_archived') && cat_hunt_is_archived((int) $chasse_id);

$statut_wp     = get_post_status($chasse_id);
$statut_cache  = get_post_meta($chasse_id, 'chasse_cache_statut', true);
$current_user  = wp_get_current_user();
$current_roles = (array) $current_user->roles;
$roles_autorises = [];
if (defined('ROLE_ORGANISATEUR')) {
    $roles_autorises[] = ROLE_ORGANISATEUR;
} else {
    $roles_autorises[] = 'organisateur';
}
if (defined('ROLE_ORGANISATEUR_CREATION')) {
    $roles_autorises[] = ROLE_ORGANISATEUR_CREATION;
} else {
    $roles_autorises[] = 'organisateur_creation';
}

$utilisateur_associe = utilisateur_est_organisateur_associe_a_chasse(get_current_user_id(), $chasse_id);
$peut_supprimer_chasse = $utilisateur_associe
    && !empty(array_intersect($current_roles, $roles_autorises))
    && $statut_metier === 'revision'
    && $statut_cache === 'revision'
    && $statut_wp === 'pending';

$champTitreParDefaut = 'nouvelle chasse'; // À adapter si besoin
$isTitreParDefaut = strtolower(trim($titre)) === strtolower($champTitreParDefaut);

?>

<?php if ($peut_modifier) : ?>
  <section class="edition-panel edition-panel-chasse" data-cpt="chasse" data-post-id="<?= esc_attr($chasse_id); ?>">
    <div id="erreur-global" style="display:none; background:red; color:white; padding:5px; text-align:center; font-size:0.9em;"></div>

    <div class="edition-panel-chrome">
    <div class="edition-panel-header">
        <div class="edition-panel-header-top">
            <h1>
                <i class="fa-solid fa-gear"></i>
                <?= esc_html__('Édition chasse', 'chassesautresor-com'); ?> :
                <span class="titre-objet" data-cpt="chasse"><?= esc_html($titre); ?></span>
            </h1>
            <?php
            if (function_exists('cat_render_hunt_lifecycle_switch')) {
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo cat_render_hunt_lifecycle_switch((int) $chasse_id);
            }
            ?>
        </div>
    </div>
        <div class="edition-tabs-bar">
        <div class="edition-tabs" role="tablist" aria-label="<?= esc_attr__('Onglets de la chasse', 'chassesautresor-com'); ?>">
          <button <?= cta_shell_edition_tab_button_attr('chasse', 'chasse-tab-param'); ?>>
            <?= esc_html__('Paramètres', 'chassesautresor-com'); ?>
          </button>
          <button <?= cta_shell_edition_tab_button_attr('chasse', 'chasse-tab-stats'); ?>>
            <?= esc_html__('Statistiques', 'chassesautresor-com'); ?>
          </button>
          <button <?= cta_shell_edition_tab_button_attr('chasse', 'chasse-tab-animation'); ?>>
            <?= esc_html__('Animation', 'chassesautresor-com'); ?>
            <?php
            $pendingReviews = function_exists('cat_hunt_review_repository')
                ? cat_hunt_review_repository()->pendingCount((int) $chasse_id)
                : 0;
            if ($pendingReviews > 0) {
                echo ' <span class="hunt-review-tab-count">' . esc_html((string) $pendingReviews) . '</span>';
            }
            ?>
          </button>
        </div>
        </div>
    </div>

    <div <?= cta_shell_edition_tab_panel_attr('chasse', 'chasse-tab-param'); ?>>
      <i class="fa-solid fa-sliders tab-watermark" aria-hidden="true"></i>
      <div class="edition-panel-header">
        <h2><i class="fa-solid fa-sliders"></i> <?= esc_html__('Paramètres', 'chassesautresor-com'); ?></h2>
        <?php
        get_template_part(
            'template-parts/chasse/partials/chasse-partial-univers-menu',
            null,
            ['chasse_id' => $chasse_id]
        );
        ?>
      </div>
      <div class="edition-panel-body">
      <?php if (!$peut_editer && function_exists('cat_hunt_settings_lock_message')) : ?>
        <p class="edition-lock-notice"><?= esc_html(cat_hunt_settings_lock_message((int) $chasse_id)); ?></p>
      <?php endif; ?>

      <div class="edition-panel-section edition-panel-section-ligne">
        <div class="section-content">
          <div class="resume-blocs-grid">

            <!-- Présentation -->
            <div class="resume-bloc resume-obligatoire">
              <h3><?= esc_html__('Présentation', 'chassesautresor-com'); ?></h3>
              <ul class="resume-infos">

                <!-- Titre -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class' => 'champ-chasse champ-titre ' . ($isTitreParDefaut ? 'champ-vide' : 'champ-rempli') . ($peut_editer_titre ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'post_title',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                            'data-no-edit' => '1',
                        ],
                        'label' => function () {
                            ?>
                            <label for="champ-titre-chasse"><?php esc_html_e('Titre', 'chassesautresor-com'); ?> <span class="champ-obligatoire">*</span></label>
                            <?php
                        },
                        'content' => function () use ($titre, $peut_editer_titre) {
                            ?>
                            <input type="text" class="champ-input champ-texte-edit" maxlength="70"
                                value="<?= esc_attr($titre); ?>"
                                id="champ-titre-chasse" <?= $peut_editer_titre ? '' : 'disabled'; ?>
                                placeholder="<?= esc_attr__('renseigner le titre de la chasse', 'chassesautresor-com'); ?>" />
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>
                

                <!-- Accroche -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-description '
                            . (trim($accroche) === '' ? 'champ-vide' : 'champ-rempli')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_principale_accroche',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'label' => function () {
                            ?>
                            <label>
                                <?= esc_html__('Accroche', 'chassesautresor-com'); ?>
                            </label>
                            <?php
                        },
                        'content' => function () use ($accroche, $peut_editer, $chasse_id) {
                            $inlineAccroche = $peut_editer
                                && function_exists('cta_shell_edition_target')
                                && cta_shell_edition_target() !== null
                                && function_exists('acf_form');
                            ?>
                            <div class="champ-texte">
                                <?php if (trim($accroche) === '') : ?>
                                    <?php if ($peut_editer) : ?>
                                        <button type="button" class="champ-ajouter ouvrir-panneau-description"
                                            data-cpt="chasse"
                                            data-champ="chasse_principale_accroche"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            <?php if ($inlineAccroche) : ?>
                                                aria-expanded="false"
                                            <?php endif; ?>>
                                            <?= esc_html__('ajouter', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span class="champ-texte-contenu">
                                        <?= esc_html(wp_trim_words(wp_strip_all_tags($accroche), 25)); ?>
                                    </span>
                                    <?php if ($peut_editer) : ?>
                                        <button type="button"
                                            class="champ-modifier ouvrir-panneau-description"
                                            data-cpt="chasse"
                                            data-champ="chasse_principale_accroche"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            <?php if ($inlineAccroche) : ?>
                                                aria-expanded="false"
                                            <?php endif; ?>
                                            aria-label="<?= esc_attr__(
                                                'Modifier l’accroche',
                                                'chassesautresor-com'
                                            ); ?>"
                                        >
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($inlineAccroche) : ?>
                                <div class="champ-texte-editeur" hidden>
                                    <?php
                                    $prepareAccroche = static function (array $field): array {
                                        $class = trim(($field['wrapper']['class'] ?? '') . ' acf-hide-label');
                                        $field['wrapper']['class'] = $class;

                                        return $field;
                                    };
                                    add_filter(
                                        'acf/prepare_field/name=chasse_principale_accroche',
                                        $prepareAccroche
                                    );
                                    acf_form([
                                        'post_id' => $chasse_id,
                                        'fields' => ['chasse_principale_accroche'],
                                        'form' => false,
                                        'honeypot' => false,
                                        'uploader' => 'wp',
                                        'html_before_fields' => '',
                                        'html_after_fields' => '',
                                        'updated_message' => false,
                                    ]);
                                    remove_filter(
                                        'acf/prepare_field/name=chasse_principale_accroche',
                                        $prepareAccroche
                                    );
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

                <!-- Description -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-description '
                            . (empty($description) ? 'champ-vide' : 'champ-rempli')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_principale_description',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'label' => function () {
                            ?>
                            <label>
                                <?= esc_html__('Description', 'chassesautresor-com'); ?>
                                <span class="champ-obligatoire">*</span>
                            </label>
                            <?php
                        },
                        'content' => function () use ($description, $peut_editer, $chasse_id) {
                            $inlineDescription = $peut_editer
                                && function_exists('cta_shell_edition_target')
                                && cta_shell_edition_target() !== null
                                && function_exists('acf_form');
                            ?>
                            <div class="champ-texte">
                                <?php if (empty(trim($description))) : ?>
                                    <?php if ($peut_editer) : ?>
                                        <button type="button" class="champ-ajouter ouvrir-panneau-description"
                                            data-cpt="chasse"
                                            data-champ="chasse_principale_description"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            <?php if ($inlineDescription) : ?>
                                                aria-expanded="false"
                                            <?php endif; ?>>
                                            <?= esc_html__('ajouter', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span class="champ-texte-contenu">
                                        <?= esc_html(wp_trim_words(wp_strip_all_tags($description), 25)); ?>
                                    </span>
                                    <?php if ($peut_editer) : ?>
                                        <button type="button"
                                            class="champ-modifier ouvrir-panneau-description"
                                            data-cpt="chasse"
                                            data-champ="chasse_principale_description"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            <?php if ($inlineDescription) : ?>
                                                aria-expanded="false"
                                            <?php endif; ?>
                                            aria-label="<?= esc_attr__(
                                                'Modifier la description',
                                                'chassesautresor-com'
                                            ); ?>"
                                        >
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($inlineDescription) : ?>
                                <div class="champ-texte-editeur" hidden>
                                    <?php
                                    $prepareDescription = static function (array $field): array {
                                        $class = trim(($field['wrapper']['class'] ?? '') . ' acf-hide-label');
                                        $field['wrapper']['class'] = $class;
                                        $field['delay'] = 1;

                                        return $field;
                                    };
                                    add_filter(
                                        'acf/prepare_field/name=chasse_principale_description',
                                        $prepareDescription
                                    );
                                    acf_form([
                                        'post_id' => $chasse_id,
                                        'fields' => ['chasse_principale_description'],
                                        'form' => false,
                                        'honeypot' => false,
                                        'uploader' => 'wp',
                                        'html_before_fields' => '',
                                        'html_after_fields' => '',
                                        'updated_message' => false,
                                    ]);
                                    remove_filter(
                                        'acf/prepare_field/name=chasse_principale_description',
                                        $prepareDescription
                                    );
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

              </ul>
            </div>

            <!-- Images -->
            <div class="resume-bloc resume-obligatoire">
              <h3><?= esc_html__('Images', 'chassesautresor-com'); ?></h3>
              <ul class="resume-infos">

                <!-- Image -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-img '
                            . (empty($image_id) ? 'champ-vide' : 'champ-rempli')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_principale_image',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'label' => function () {
                            ?>
                            <label>
                                <?= esc_html__('Image', 'chassesautresor-com'); ?>
                                <span class="champ-obligatoire">*</span>
                            </label>
                            <?php
                        },
                        'content' => function () use ($image_url, $image_id, $peut_editer, $chasse_id) {
                            $transparent = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
                            ?>
                            <div class="champ-affichage">
                                <?php if ($peut_editer) : ?>
                                    <?php if ($image_url) : ?>
                                        <img
                                            src="<?= esc_url($image_url); ?>"
                                            alt="<?= esc_attr__('Image de la chasse', 'chassesautresor-com'); ?>"
                                        />
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Modifier l’image', 'chassesautresor-com'); ?>">
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php else : ?>
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Ajouter une image', 'chassesautresor-com'); ?>">
                                            <img
                                                src="<?= esc_url($transparent); ?>"
                                                alt="<?= esc_attr__('Image de la chasse', 'chassesautresor-com'); ?>"
                                            />
                                            <span class="champ-ajout-image">
                                                <?= esc_html__('ajouter une image', 'chassesautresor-com'); ?>
                                            </span>
                                        </button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <?php if ($image_url) : ?>
                                        <img
                                            src="<?= esc_url($image_url); ?>"
                                            alt="<?= esc_attr__('Image de la chasse', 'chassesautresor-com'); ?>"
                                        />
                                    <?php else : ?>
                                        <span class="champ-ajout-image">
                                            <?= esc_html__('ajouter une image', 'chassesautresor-com'); ?>
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" class="champ-input" value="<?= esc_attr($image_id ?? '') ?>">
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-img champ-img--bandeau '
                            . ($banner_id > 0 ? 'champ-rempli' : 'champ-vide')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_bandeau_accueil',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'label' => function () {
                            ?>
                            <label>
                                <?= esc_html__('Bandeau d’accueil', 'chassesautresor-com'); ?>
                                <span class="edition-row-hint">
                                    <?= esc_html__(
                                        'Image fixe ou vidéo MP4. Vide : l’image de la chasse est reprise.',
                                        'chassesautresor-com'
                                    ); ?>
                                </span>
                            </label>
                            <?php
                        },
                        'content' => function () use ($banner_url, $banner_id, $banner_is_video, $peut_editer, $chasse_id) {
                            $transparent = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
                            ?>
                            <div class="champ-affichage">
                                <?php if ($peut_editer) : ?>
                                    <?php if ($banner_is_video && $banner_url !== '') : ?>
                                        <video
                                            class="champ-bandeau-preview"
                                            src="<?= esc_url($banner_url); ?>"
                                            muted
                                            playsinline
                                            preload="metadata"
                                            aria-hidden="true"
                                        ></video>
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Modifier le bandeau', 'chassesautresor-com'); ?>">
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php elseif ($banner_url !== '') : ?>
                                        <img
                                            src="<?= esc_url($banner_url); ?>"
                                            alt="<?= esc_attr__('Bandeau d’accueil', 'chassesautresor-com'); ?>"
                                        />
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Modifier le bandeau', 'chassesautresor-com'); ?>">
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php else : ?>
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Ajouter un bandeau', 'chassesautresor-com'); ?>">
                                            <img
                                                src="<?= esc_url($transparent); ?>"
                                                alt="<?= esc_attr__('Bandeau d’accueil', 'chassesautresor-com'); ?>"
                                            />
                                            <span class="champ-ajout-image">
                                                <?= esc_html__('ajouter un bandeau', 'chassesautresor-com'); ?>
                                            </span>
                                        </button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <?php if ($banner_is_video && $banner_url !== '') : ?>
                                        <video
                                            class="champ-bandeau-preview"
                                            src="<?= esc_url($banner_url); ?>"
                                            muted
                                            playsinline
                                            preload="metadata"
                                            aria-hidden="true"
                                        ></video>
                                    <?php elseif ($banner_url !== '') : ?>
                                        <img
                                            src="<?= esc_url($banner_url); ?>"
                                            alt="<?= esc_attr__('Bandeau d’accueil', 'chassesautresor-com'); ?>"
                                        />
                                    <?php else : ?>
                                        <span class="champ-ajout-image">
                                            <?= esc_html__('ajouter un bandeau', 'chassesautresor-com'); ?>
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" class="champ-input"
                                value="<?= esc_attr($banner_id > 0 ? (string) $banner_id : ''); ?>">
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

                <!-- Image avec le titre -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-img '
                            . ($titled_image_id > 0 ? 'champ-rempli' : 'champ-vide')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_image_titre',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'label' => function () {
                            ?>
                            <label>
                                <?= esc_html__('Image avec le titre', 'chassesautresor-com'); ?>
                                <span class="edition-row-hint">
                                    <?= esc_html__(
                                        'Pour la connexion et le pass, où l’image est seule. Le titre doit y être dessiné. '
                                        . 'Vide : l’image de la chasse est reprise.',
                                        'chassesautresor-com'
                                    ); ?>
                                </span>
                            </label>
                            <?php
                        },
                        'content' => function () use ($titled_image_url, $titled_image_id, $peut_editer, $chasse_id) {
                            $transparent = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
                            ?>
                            <div class="champ-affichage">
                                <?php if ($titled_image_url !== '') : ?>
                                    <img
                                        src="<?= esc_url($titled_image_url); ?>"
                                        alt="<?= esc_attr__('Image avec le titre', 'chassesautresor-com'); ?>"
                                    />
                                    <?php if ($peut_editer) : ?>
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Modifier l’image avec le titre', 'chassesautresor-com'); ?>">
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php elseif ($peut_editer) : ?>
                                    <button type="button"
                                        class="champ-modifier"
                                        data-cpt="chasse"
                                        data-post-id="<?= esc_attr($chasse_id); ?>"
                                        aria-label="<?= esc_attr__('Ajouter une image avec le titre', 'chassesautresor-com'); ?>">
                                        <img
                                            src="<?= esc_url($transparent); ?>"
                                            alt="<?= esc_attr__('Image avec le titre', 'chassesautresor-com'); ?>"
                                        />
                                        <span class="champ-ajout-image">
                                            <?= esc_html__('ajouter une image', 'chassesautresor-com'); ?>
                                        </span>
                                    </button>
                                <?php else : ?>
                                    <span class="champ-ajout-image">
                                        <?= esc_html__('ajouter une image', 'chassesautresor-com'); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" class="champ-input"
                                value="<?= esc_attr($titled_image_id > 0 ? (string) $titled_image_id : ''); ?>">
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

                <!-- Icône -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-img '
                            . ($icone_id > 0 ? 'champ-rempli' : 'champ-vide')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_icone',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'label' => function () {
                            ?>
                            <label>
                                <?= esc_html__('Icône', 'chassesautresor-com'); ?>
                                <span class="edition-row-hint">
                                    <?= esc_html__(
                                        'Pastille du sélecteur. L’image de la chasse reste l’affiche.',
                                        'chassesautresor-com'
                                    ); ?>
                                </span>
                            </label>
                            <?php
                        },
                        'content' => function () use ($icone_url, $icone_id, $peut_editer, $chasse_id) {
                            $transparent = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==';
                            ?>
                            <div class="champ-affichage">
                                <?php if ($peut_editer) : ?>
                                    <?php if ($icone_url !== '') : ?>
                                        <img
                                            src="<?= esc_url($icone_url); ?>"
                                            alt="<?= esc_attr__('Icône de la chasse', 'chassesautresor-com'); ?>"
                                        />
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Modifier l’icône', 'chassesautresor-com'); ?>">
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php else : ?>
                                        <button type="button"
                                            class="champ-modifier"
                                            data-cpt="chasse"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            aria-label="<?= esc_attr__('Ajouter une icône', 'chassesautresor-com'); ?>">
                                            <img
                                                src="<?= esc_url($transparent); ?>"
                                                alt="<?= esc_attr__('Icône de la chasse', 'chassesautresor-com'); ?>"
                                            />
                                            <span class="champ-ajout-image">
                                                <?= esc_html__('ajouter une icône', 'chassesautresor-com'); ?>
                                            </span>
                                        </button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <?php if ($icone_url !== '') : ?>
                                        <img
                                            src="<?= esc_url($icone_url); ?>"
                                            alt="<?= esc_attr__('Icône de la chasse', 'chassesautresor-com'); ?>"
                                        />
                                    <?php else : ?>
                                        <span class="champ-ajout-image">
                                            <?= esc_html__('ajouter une icône', 'chassesautresor-com'); ?>
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" class="champ-input"
                                value="<?= esc_attr($icone_id > 0 ? (string) $icone_id : ''); ?>">
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

              </ul>
            </div>

            <!-- Récompense -->
            <div class="resume-bloc resume-obligatoire">
              <h3><?= esc_html__('Récompense', 'chassesautresor-com'); ?></h3>
              <ul class="resume-infos">

                <!-- Récompense -->
                <?php
                $recompense_remplie = !empty($titre_recompense) && !empty($recompense) && (float) $valeur > 0;
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-recompense '
                            . ($recompense_remplie ? 'champ-rempli' : 'champ-vide')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_infos_recompense_valeur',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'label' => function () {
                            ?>
                            <label><?= esc_html__('Lot', 'chassesautresor-com'); ?></label>
                            <?php
                        },
                        'content' => function () use (
                            $recompense_remplie,
                            $recompense,
                            $valeur,
                            $titre_recompense,
                            $detail_recompense,
                            $libelle_recompense,
                            $image_recompense,
                            $image_recompense_url,
                            $peut_editer,
                            $chasse_id
                        ) {
                            $desc_brut  = wp_strip_all_tags($recompense);
                            $desc_court = mb_substr($desc_brut, 0, 200);
                            if (mb_strlen($desc_brut) > 200) {
                                $desc_court .= '…';
                            }
                            ?>
                            <?php
                            $inlineRecompense = $peut_editer
                                && function_exists('cta_shell_edition_target')
                                && cta_shell_edition_target() !== null;
                            $valeurSaisie = ($valeur !== '' && $valeur !== null)
                                ? (string) (0 + $valeur)
                                : '';
                            ?>
                            <div class="champ-texte">
                                <?php if ($recompense_remplie) : ?>
                                    <span class="champ-texte-contenu">
                                        <span class="recompense-valeur">
                                            <span class="recompense-valeur__label">
                                                <?= esc_html__('Valeur estimée', 'chassesautresor-com'); ?>
                                            </span>
                                            <?= esc_html(number_format_i18n(round((float) $valeur), 0)); ?>
                                            <span class="recompense-valeur__devise">€</span>
                                        </span>
                                        &nbsp;–&nbsp;
                                        <span class="recompense-titre"><?= esc_html($titre_recompense); ?></span>
                                        &nbsp;–&nbsp;
                                        <span class="recompense-description"><?= esc_html($desc_court); ?></span>
                                    </span>
                                <?php endif; ?>
                                <?php if ($peut_editer) : ?>
                                    <button type="button"
                                        class="champ-modifier ouvrir-panneau-recompense"
                                        data-champ="chasse_infos_recompense_valeur"
                                        data-cpt="chasse"
                                        data-post-id="<?= esc_attr($chasse_id); ?>"
                                        <?php if ($inlineRecompense) : ?>
                                            aria-expanded="false"
                                        <?php endif; ?>
                                        aria-label="<?= esc_attr__(
                                            $recompense_remplie ? 'Modifier la récompense' : 'Ajouter la récompense',
                                            'chassesautresor-com'
                                        ); ?>"
                                    >
                                        <?= esc_html__(
                                            $recompense_remplie ? 'modifier' : 'ajouter',
                                            'chassesautresor-com'
                                        ); ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <?php if ($inlineRecompense) : ?>
                                <div class="champ-recompense-editeur" hidden>
                                    <label for="champ-recompense-titre">
                                        <?= esc_html__('Titre de la récompense', 'chassesautresor-com'); ?>
                                    </label>
                                    <input id="champ-recompense-titre" type="text" maxlength="40"
                                        value="<?= esc_attr($titre_recompense); ?>">
                                    <label for="champ-recompense-detail">
                                        <?= esc_html__('Détail de la récompense', 'chassesautresor-com'); ?>
                                    </label>
                                    <input id="champ-recompense-detail" type="text" maxlength="120"
                                        value="<?= esc_attr($detail_recompense); ?>">
                                    <label for="champ-recompense-texte">
                                        <?= esc_html__('Description de la récompense', 'chassesautresor-com'); ?>
                                    </label>
                                    <textarea id="champ-recompense-texte" rows="4"><?php
                                        echo esc_textarea(wp_strip_all_tags((string) $recompense));
                                    ?></textarea>
                                    <label for="champ-recompense-valeur">
                                        <?= esc_html__('Valeur en euros (€)', 'chassesautresor-com'); ?>
                                    </label>
                                    <input id="champ-recompense-valeur" type="number" min="0" max="5000000"
                                        step="0.01" inputmode="decimal" value="<?= esc_attr($valeurSaisie); ?>">
                                    <label for="champ-recompense-valeur-libelle">
                                        <?= esc_html__('Libellé de la valeur', 'chassesautresor-com'); ?>
                                    </label>
                                    <input id="champ-recompense-valeur-libelle" type="text" maxlength="160"
                                        value="<?= esc_attr($libelle_recompense); ?>">
                                    <p class="champ-recompense-image-label">
                                        <?= esc_html__('Image de la récompense', 'chassesautresor-com'); ?>
                                    </p>
                                    <input type="hidden" id="champ-recompense-image"
                                        value="<?= esc_attr((string) $image_recompense); ?>">
                                    <img id="champ-recompense-image-preview"
                                        src="<?= esc_url($image_recompense_url); ?>"
                                        data-initial-src="<?= esc_url($image_recompense_url); ?>"
                                        alt=""
                                        <?php if ($image_recompense_url === '') : ?>hidden<?php endif; ?>>
                                    <button type="button" id="bouton-choisir-recompense-image"
                                        class="bouton-texte secondaire">
                                        <?= esc_html__(
                                            $image_recompense > 0 ? 'Changer l’image' : 'Choisir une image',
                                            'chassesautresor-com'
                                        ); ?>
                                    </button>
                                    <button type="button" id="bouton-retirer-recompense-image"
                                        class="bouton-texte secondaire"
                                        <?php if ($image_recompense <= 0) : ?>hidden<?php endif; ?>>
                                        <?= esc_html__('Retirer l’image', 'chassesautresor-com'); ?>
                                    </button>
                                    <button type="button" id="bouton-supprimer-recompense"
                                        class="bouton-texte secondaire">
                                        <?= esc_html__('Supprimer la récompense', 'chassesautresor-com'); ?>
                                    </button>
                                </div>
                            <?php endif; ?>
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

              </ul>
            </div>

            <!-- Dates et accès -->
            <div class="resume-bloc resume-reglages">
              <h3><?= esc_html__('Dates et accès', 'chassesautresor-com'); ?></h3>
              <ul class="resume-infos">

                <!-- Date de début (édition inline) -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-date-debut' . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_infos_date_debut',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'no_icon'   => true,
                        'label'    => function () {
                            ?>
                            <label for="chasse-date-debut"><?= esc_html__('Début', 'chassesautresor-com'); ?></label>
                            <?php
                        },
                        'content'  => function () use ($date_debut_iso, $peut_editer, $debut_differe) {
                            ?>
                            <div class="champ-mode-options">
                                <?php
                                get_template_part('template-parts/common/choice-bar', null, [
                                    'id' => 'date-debut-differee',
                                    'aria_label' => __('Choisir une autre date de début', 'chassesautresor-com'),
                                    'checked' => $debut_differe,
                                    'disabled' => !$peut_editer,
                                    'off' => __('Maintenant', 'chassesautresor-com'),
                                    'on' => __('Autre date', 'chassesautresor-com'),
                                ]);
                                ?>
                                <div class="date-debut-actions" style="<?= $debut_differe ? '' : 'display:none;'; ?>">
                                    <input type="datetime-local"
                                        id="chasse-date-debut"
                                        name="chasse-date-debut"
                                        value="<?= esc_attr($date_debut_iso); ?>"
                                        class="champ-inline-date champ-date-edit" <?= ($peut_editer && $debut_differe) ? '' : 'disabled'; ?> required />
                                    <div id="erreur-date-debut" class="message-erreur" role="alert" aria-live="assertive" style="display:none;"></div>
                                </div>
                            </div>
                            <?php
                        },
                    ]
                );
                ?>

                <!-- Date de fin -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-date-fin' . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_infos_date_fin',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'no_icon'   => true,
                        'label'    => function () {
                            ?>
                            <label for="chasse-date-fin"><?= esc_html__('Fin', 'chassesautresor-com'); ?></label>
                            <?php
                        },
                        'content'  => function () use ($date_fin_iso, $peut_editer, $illimitee) {
                            ?>
                            <div class="champ-mode-options">
                                <?php
                                get_template_part('template-parts/common/choice-bar', null, [
                                    'id' => 'date-fin-limitee',
                                    'aria_label' => __('Limiter la date de fin', 'chassesautresor-com'),
                                    'attributes' => ['name' => 'date-fin-limitee', 'data-champ' => 'chasse_infos_duree_illimitee'],
                                    'checked' => !$illimitee,
                                    'disabled' => !$peut_editer,
                                    'off' => __('Illimitée', 'chassesautresor-com'),
                                    'on' => __('Limitée', 'chassesautresor-com'),
                                ]);
                                ?>
                                <div class="date-fin-actions" style="<?= $illimitee ? 'display:none;' : ''; ?>">
                                    <input type="date"
                                        id="chasse-date-fin"
                                        name="chasse-date-fin"
                                        value="<?= esc_attr($date_fin_iso); ?>"
                                        class="champ-inline-date champ-date-edit" <?= $peut_editer ? '' : 'disabled'; ?> />
                                    <div id="erreur-date-fin" class="message-erreur" role="alert" aria-live="assertive" style="display:none;"></div>
                                </div>
                            </div>
                            <?php
                        },
                    ]
                );
                ?>

                <!-- Mode de fin de chasse -->
                <?php ob_start(); ?>
                <?php
                $gagnant_annonce = trim((string) $gagnants) !== '' && $date_decouverte_formatee !== '';
                ?>
                <?php if (!$gagnant_annonce && in_array($statut_metier, ['payante', 'en_cours', 'revision'], true)) : ?>
                  <button
                    type="button"
                    class="terminer-chasse-btn bouton-secondaire"
                    data-post-id="<?= esc_attr($chasse_id); ?>"
                    data-cpt="chasse"
                    <?= ($statut_metier === 'revision') ? 'disabled' : ''; ?>
                  ><?= esc_html__('Annoncer un gagnant', 'chassesautresor-com'); ?></button>
                  <div class="zone-validation-fin" style="display:none;">
                    <label for="chasse-gagnants"><?= esc_html__('Gagnants', 'chassesautresor-com'); ?></label>
                    <textarea id="chasse-gagnants" required></textarea>
                    <button
                      type="button"
                      class="valider-fin-chasse-btn bouton-cta"
                      data-post-id="<?= esc_attr($chasse_id); ?>"
                      data-cpt="chasse"
                      disabled
                    ><?= esc_html__('Valider l’annonce', 'chassesautresor-com'); ?></button>
                    <button
                      type="button"
                      class="annuler-fin-chasse-btn bouton-secondaire"
                    ><?= esc_html__('Annuler', 'chassesautresor-com'); ?></button>
                  </div>
                <?php endif; ?>
                <?php $bloc_fin_chasse = trim(ob_get_clean()); ?>

                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-mode-fin' . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_mode_fin',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                            'data-no-edit' => '1',
                        ],
                        'no_icon'   => true,
                        'label'    => function () {
                            ?>
                            <label for="chasse_mode_fin"><?= esc_html__('Mode de fin', 'chassesautresor-com'); ?></label>
                            <?php
                        },
                        'content'  => function () use (
                            $mode_fin,
                            $peut_editer,
                            $statut_metier,
                            $date_decouverte_formatee,
                            $gagnants,
                            $gagnant_annonce
                        ) {
                            ?>
                            <div class="champ-mode-options">
                                <?php
                                get_template_part('template-parts/common/choice-bar', null, [
                                    'id' => 'chasse_mode_fin',
                                    'aria_label' => __('Annoncer le gagnant soi-même', 'chassesautresor-com'),
                                    'attributes' => ['name' => 'acf[chasse_mode_fin]', 'value' => 'manuelle'],
                                    'off' => __('Automatique', 'chassesautresor-com'),
                                    'off_help' => [
                                        'aria_label' => __('Explication du mode automatique', 'chassesautresor-com'),
                                        'variant' => 'aide',
                                        'title' => __('Fin de chasse automatique', 'chassesautresor-com'),
                                        'message' => __('Un joueur est déclaré gagnant lorsqu’il a résolu toutes les énigmes. En mode automatique, la chasse se termine dès que le nombre de gagnants prévu est atteint.', 'chassesautresor-com'),
                                    ],
                                    'on' => __('Manuelle', 'chassesautresor-com'),
                                    'on_help' => [
                                        'aria_label' => __('Explication du mode manuel', 'chassesautresor-com'),
                                        'variant' => 'aide',
                                        'title' => __('Annonce du gagnant', 'chassesautresor-com'),
                                        'message' => __(
                                            'Vous annoncez le gagnant quand vous le décidez. La chasse reste ouverte, et les solutions s’affichent si vous les avez prévues à la fin de la chasse.',
                                            'chassesautresor-com'
                                        ),
                                    ],
                                    'checked' => $mode_fin === 'manuelle',
                                    'disabled' => !$peut_editer,
                                ]);
                                ?>
                                <div class="fin-chasse-actions">
                                    <?php if ($gagnant_annonce && function_exists('cat_format_hunt_winner_notice')) : ?>
                                        <p class="message-chasse-terminee">
                                            <?= esc_html(cat_format_hunt_winner_notice(
                                                $date_decouverte_formatee,
                                                (string) $gagnants
                                            )); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php
                        },
                    ]
                );
                ?>
                <?php ob_start(); ?>
                <!-- Nombre de gagnants -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-nb-gagnants ' . (empty($nb_max) ? 'champ-vide' : 'champ-rempli') . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_infos_nb_max_gagants',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'no_icon'   => true,
                        'label'    => function () {
                            ?>
                            <label for="chasse-nb-gagnants"><?= esc_html__('Nombre de gagnants', 'chassesautresor-com'); ?></label>
                            <?php
                        },
                        'content'  => function () use ($nb_max, $peut_editer) {
                            ?>
                            <div class="champ-mode-options">
                                <?php
                                get_template_part('template-parts/common/choice-bar', null, [
                                    'id' => 'nb-gagnants-limite',
                                    'aria_label' => __('Limiter le nombre de gagnants', 'chassesautresor-com'),
                                    'checked' => $nb_max != 0,
                                    'disabled' => !$peut_editer,
                                    'off' => __('Illimité', 'chassesautresor-com'),
                                    'on' => __('Limité', 'chassesautresor-com'),
                                ]);
                                ?>
                                <div class="nb-gagnants-actions" style="<?= $nb_max != 0 ? '' : 'display:none;'; ?>">
                                    <input type="number"
                                        id="chasse-nb-gagnants"
                                        name="chasse-nb-gagnants"
                                        value="<?= esc_attr($nb_max); ?>"
                                        min="1"
                                        class="champ-inline-nb champ-nb-edit champ-input champ-number"
                                        <?= ($peut_editer && $nb_max != 0) ? '' : 'disabled'; ?> />

                                    <div id="erreur-nb-gagnants" class="message-erreur" role="alert" aria-live="assertive" style="display:none;"></div>
                                </div>
                            </div>
                            <?php
                        },
                    ]
                );
                ?>
                <?php $bloc_nb_gagnants = ob_get_clean(); ?>

                <?php if ($mode_fin === 'automatique') : ?>
                  <?= $bloc_nb_gagnants; ?>
                <?php endif; ?>

                <template id="template-nb-gagnants">
                  <?= $bloc_nb_gagnants; ?>
                </template>

                <!-- Accès -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-cout-points ' . ((int) $cout === 0 ? 'champ-vide' : 'champ-rempli') . ($peut_editer_cout ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_infos_cout_points',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'no_icon'   => true,
                        'label'    => function () {
                            ?>
                            <label>
                                <?= esc_html__('Accès', 'chassesautresor-com'); ?>
                                <?php
                                get_template_part(
                                    'template-parts/common/help-icon',
                                    null,
                                    [
                                        'aria_label' => __('En savoir plus sur les points', 'chassesautresor-com'),
                                        'classes'    => 'open-points-modal',
                                        'variant'    => 'info',
                                        'title'      => __('Coût d’accès à une chasse', 'chassesautresor-com'),
                                        'message'    => __('Vous êtes libre de définir le coût d’accès à votre chasse : gratuit ou payant. Cet accès est indispensable pour consulter les énigmes, qui restent invisibles tant qu’il n’a pas été débloqué.', 'chassesautresor-com'),
                                    ]
                                );
                                ?>
                            </label>
                            <?php
                        },
                        'content'  => function () use ($cout, $peut_editer_cout) {
                            ?>
                            <div class="champ-mode-options">
                                <?php
                                get_template_part('template-parts/common/choice-bar', null, [
                                    'id' => 'cout-payant',
                                    'aria_label' => __('Rendre l’accès payant', 'chassesautresor-com'),
                                    'attributes' => ['name' => 'cout-payant'],
                                    'checked' => (int) $cout > 0,
                                    'disabled' => !$peut_editer_cout,
                                    'off' => __('Gratuit', 'chassesautresor-com'),
                                    'on' => __('Points', 'chassesautresor-com'),
                                ]);
                                ?>
                                <div class="cout-points-actions" style="<?= ((int) $cout > 0) ? '' : 'display:none;'; ?>">
                                    <input type="number"
                                        class="champ-input champ-cout champ-number"
                                        min="1"
                                        step="1"
                                        value="<?= esc_attr($cout); ?>"
                                        placeholder="10" <?= $peut_editer_cout ? '' : 'disabled'; ?> />
                                </div>
                            </div>
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

                <!-- Règlement -->
                <?php
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class'      => 'champ-chasse champ-description '
                            . (trim(wp_strip_all_tags($reglement)) === '' ? 'champ-vide' : 'champ-rempli')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ'   => 'chasse_reglement',
                            'data-cpt'     => 'chasse',
                            'data-post-id' => $chasse_id,
                        ],
                        'no_icon'    => true,
                        'label' => function () {
                            ?>
                            <label>
                                <?= esc_html__('Règlement', 'chassesautresor-com'); ?>
                            </label>
                            <?php
                        },
                        'content' => function () use ($reglement, $peut_editer, $chasse_id) {
                            $inlineRules = $peut_editer
                                && function_exists('cta_shell_edition_target')
                                && cta_shell_edition_target() !== null
                                && function_exists('acf_form');
                            ?>
                            <div class="champ-texte">
                                <?php if (trim(wp_strip_all_tags($reglement)) === '') : ?>
                                    <?php if ($peut_editer) : ?>
                                        <button type="button" class="champ-ajouter ouvrir-panneau-description"
                                            data-cpt="chasse"
                                            data-champ="chasse_reglement"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            <?php if ($inlineRules) : ?>
                                                aria-expanded="false"
                                            <?php endif; ?>>
                                            <?= esc_html__('ajouter', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span class="champ-texte-contenu">
                                        <?= esc_html(wp_trim_words(wp_strip_all_tags($reglement), 25)); ?>
                                    </span>
                                    <?php if ($peut_editer) : ?>
                                        <button type="button"
                                            class="champ-modifier ouvrir-panneau-description"
                                            data-cpt="chasse"
                                            data-champ="chasse_reglement"
                                            data-post-id="<?= esc_attr($chasse_id); ?>"
                                            <?php if ($inlineRules) : ?>
                                                aria-expanded="false"
                                            <?php endif; ?>
                                            aria-label="<?= esc_attr__(
                                                'Modifier le règlement',
                                                'chassesautresor-com'
                                            ); ?>"
                                        >
                                            <?= esc_html__('modifier', 'chassesautresor-com'); ?>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php if ($inlineRules) : ?>
                                <div class="champ-texte-editeur" hidden>
                                    <?php
                                    $prepareRules = static function (array $field): array {
                                        $class = trim(($field['wrapper']['class'] ?? '') . ' acf-hide-label');
                                        $field['wrapper']['class'] = $class;
                                        $field['delay'] = 1;

                                        return $field;
                                    };
                                    add_filter(
                                        'acf/prepare_field/name=chasse_reglement',
                                        $prepareRules
                                    );
                                    acf_form([
                                        'post_id' => $chasse_id,
                                        'fields' => ['chasse_reglement'],
                                        'form' => false,
                                        'honeypot' => false,
                                        'uploader' => 'wp',
                                        'html_before_fields' => '',
                                        'html_after_fields' => '',
                                        'updated_message' => false,
                                    ]);
                                    remove_filter(
                                        'acf/prepare_field/name=chasse_reglement',
                                        $prepareRules
                                    );
                                    ?>
                                </div>
                            <?php endif; ?>
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

              </ul>
            </div>

            <!-- Visibilité -->
            <div class="resume-bloc resume-reglages">
              <h3><?= esc_html__('Visibilité', 'chassesautresor-com'); ?></h3>
              <ul class="resume-infos">

                <!-- Mise en avant -->
                <?php
                $placement_switches = [
                    [
                        'field' => 'chasse_mise_en_avant',
                        'label' => __('Mise en avant', 'chassesautresor-com'),
                        'hint' => __(
                            'Une seule chasse est mise en avant. Elle apparaît aussi en tête de l’accueil.',
                            'chassesautresor-com'
                        ),
                        'checked' => $mise_en_avant,
                        'disabled' => !$peut_editer || $mise_en_avant,
                    ],
                    [
                        'field' => 'chasse_en_tete',
                        'label' => __('En tête', 'chassesautresor-com'),
                        'hint' => __(
                            'Montrée en haut de l’accueil du site, hors mise en avant.',
                            'chassesautresor-com'
                        ),
                        'checked' => $en_tete,
                        'disabled' => !$peut_editer || $mise_en_avant,
                    ],
                    [
                        'field' => 'chasse_archive',
                        'label' => __('Archivée', 'chassesautresor-com'),
                        'hint' => __(
                            'Retirée de l’accueil du site, encore joignable par adresse.',
                            'chassesautresor-com'
                        ),
                        'checked' => $archivee,
                        'disabled' => !$peut_editer || $mise_en_avant,
                    ],
                ];
                foreach ($placement_switches as $switch) :
                    $switch_disabled = (bool) $switch['disabled'];
                    get_template_part(
                        'template-parts/common/edition-row',
                        null,
                        [
                            'class'      => 'champ-chasse champ-booleen '
                                . ($switch['checked'] ? 'champ-rempli' : 'champ-vide')
                                . ($switch_disabled ? ' champ-desactive' : ''),
                            'attributes' => [
                                'data-champ'   => $switch['field'],
                                'data-cpt'     => 'chasse',
                                'data-post-id' => $chasse_id,
                            ],
                            'no_icon'   => true,
                            'label'    => function () use ($switch) {
                                ?>
                                <label>
                                    <?= esc_html($switch['label']); ?>
                                    <span class="edition-row-hint">
                                        <?= esc_html($switch['hint']); ?>
                                    </span>
                                </label>
                                <?php
                            },
                            'content'  => function () use ($switch, $switch_disabled) {
                                ?>
                                <div class="champ-mode-options">
                                    <label class="switch-control">
                                        <input type="checkbox"
                                            aria-label="<?= esc_attr($switch['label']); ?>"
                                            <?= $switch['checked'] ? 'checked' : ''; ?>
                                            <?= $switch_disabled ? 'disabled' : ''; ?>>
                                        <span class="switch-slider"></span>
                                    </label>
                                </div>
                                <div class="champ-feedback"></div>
                                <?php
                            },
                        ]
                    );
                endforeach;
                ?>

                <!-- Avis des joueurs -->
                <?php
                $reviewsOpen = function_exists('get_post_meta')
                    && (string) get_post_meta((int) $chasse_id, 'chasse_avis_joueurs', true) === '1';
                get_template_part(
                    'template-parts/common/edition-row',
                    null,
                    [
                        'class' => 'champ-chasse champ-booleen '
                            . ($reviewsOpen ? 'champ-rempli' : 'champ-vide')
                            . ($peut_editer ? '' : ' champ-desactive'),
                        'attributes' => [
                            'data-champ' => 'chasse_avis_joueurs',
                            'data-cpt' => 'chasse',
                            'data-post-id' => $chasse_id,
                            'data-no-edit' => '1',
                        ],
                        'no_icon' => true,
                        'label' => function () {
                            ?>
                            <label for="chasse-avis-joueurs">
                                <?= esc_html__('Avis des joueurs', 'chassesautresor-com'); ?>
                            </label>
                            <?php
                        },
                        'content' => function () use ($reviewsOpen, $peut_editer) {
                            ?>
                            <div class="champ-mode-options">
                                <label class="switch-control">
                                    <input
                                        id="chasse-avis-joueurs"
                                        type="checkbox"
                                        value="1"
                                        <?= $reviewsOpen ? 'checked' : ''; ?>
                                        <?= $peut_editer ? '' : 'disabled'; ?>
                                    >
                                    <span class="switch-slider"></span>
                                </label>
                            </div>
                            <div class="champ-feedback"></div>
                            <?php
                        },
                    ]
                );
                ?>

              </ul>
            </div>

            <!-- Univers -->
            <?php
            get_template_part(
                'template-parts/chasse/partials/chasse-partial-univers',
                null,
                ['chasse_id' => $chasse_id]
            );
            ?>

          </div>
        </div>
      </div>


    </div> <!-- .edition-panel-body -->
    </div> <!-- #chasse-tab-param -->

    <div <?= cta_shell_edition_tab_panel_attr('chasse', 'chasse-tab-stats'); ?>>
      <i class="fa-solid fa-chart-column tab-watermark" aria-hidden="true"></i>
      <div class="edition-panel-header">
        <h2><i class="fa-solid fa-chart-column"></i> <?= esc_html__('Statistiques', 'chassesautresor-com'); ?></h2>
      </div>
      <?php if (!utilisateur_peut_voir_statistiques_chasse((int) $chasse_id)) : ?>
        <p class="edition-placeholder"><?php esc_html_e('Accès refusé.', 'chassesautresor-com'); ?></p>
      <?php else :
        if (!function_exists('chasse_compter_participants')) {
            require_once get_stylesheet_directory() . '/inc/chasse/stats.php';
        }
        $validation = get_field('chasse_cache_statut_validation', $chasse_id);
        $stats_locked = in_array($validation, ['creation', 'en_attente', 'correction'], true);
        $periode = 'total';
        if (isset($_GET['periode'])) {
            $requested_period = sanitize_key(wp_unslash((string) $_GET['periode']));
            $periode = (new ChassesAuTresor\Core\Progress\StatisticsPeriodService())->normalize($requested_period);
        }
        $stats_summary = [
            'inscrits' => 0,
            'actifs' => 0,
            'visites_chasse' => 0,
            'visiteurs_chasse' => 0,
            'visiteurs_accueil' => 0,
        ];
        if ($stats_locked) {
            $par_page_participants = 25;
            $total_participants = 0;
            $pages_participants = 0;
            $total_enigmes = 0;
            $participants = [];
        } else {
            $stats_summary = (new ChassesAuTresor\Core\Progress\HuntStatisticsApplicationService(
                cat_get_hunt_statistics_service(),
                ChassesAuTresor\Core\Support\CoreServiceFactory::huntEngagement($GLOBALS['wpdb'])
            ))->summary((int) $chasse_id, $periode, false);
            $par_page_participants = 25;
            $total_participants = cat_get_hunt_statistics_service()->countListedParticipants(
                (int) $chasse_id,
                chasse_stats_excluded_user_ids((int) $chasse_id)
            );
            $pages_participants = (int) ceil($total_participants / $par_page_participants);
            $total_enigmes = count(recuperer_ids_enigmes_pour_chasse($chasse_id));
            $GLOBALS['chasse_participants_load_failed'] = false;
            $participants = chasse_lister_participants(
                $chasse_id,
                $par_page_participants,
                0,
                'activite',
                'DESC'
            );
        }
      ?>
        <div class="edition-panel-body">
          <div class="stats-header">
            <p
              class="stats-updated"
              id="chasse-stats-status"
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
            <button type="button" class="stats-reset" id="chasse-stats-refresh">
              <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
              <?= esc_html__('Actualiser', 'chassesautresor-com'); ?>
            </button>
            <nav
              class="progression-period"
              id="chasse-periode"
              data-inscrits-label="<?= esc_attr__('Inscrits', 'chassesautresor-com'); ?>"
              data-nouveaux-label="<?= esc_attr__('Nouveaux inscrits', 'chassesautresor-com'); ?>"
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
                  aria-pressed="<?= $period_key === $periode ? 'true' : 'false'; ?>"
                >
                  <?= esc_html($period_label); ?>
                </button>
                <?php endforeach; ?>
            </nav>
          </div>
          <?php
          $visitor_notes = [
              'jour' => __('Chaque visiteur est compté une fois.', 'chassesautresor-com'),
              'semaine' => __(
                  'Somme des visiteurs de chaque jour : une personne venue trois jours compte trois fois.',
                  'chassesautresor-com'
              ),
              'total' => __(
                  'Depuis le 26/12/2026. Somme des visiteurs de chaque jour : une personne venue trois jours compte trois fois.',
                  'chassesautresor-com'
              ),
          ];
          $home_notes = array_map(
              static fn (string $note): string => __('Page d’accueil publique du site.', 'chassesautresor-com') . ' ' . $note,
              $visitor_notes
          );
          ?>
          <?php
          $sales_report = function_exists('cat_sales_report') ? cat_sales_report((int) $chasse_id) : null;
          if ($sales_report !== null) :
              get_template_part('template-parts/chasse/partials/ventes-tuiles', null, [
                  'tiles'  => cat_sales_tiles($sales_report),
                  'period' => $periode,
              ]);
              ?>
            <div id="chasse-ventes-detail" hidden>
              <p class="ventes-message" id="chasse-ventes-message" role="status"></p>
              <div id="chasse-ventes-comptes"><?php echo cat_sales_accounts_html($sales_report); ?></div>
            </div>
            <h3 class="ventes-titre"><?php esc_html_e('Visites et joueurs', 'chassesautresor-com'); ?></h3>
          <?php endif; ?>
          <div
            class="dashboard-grid stats-cards"
            id="chasse-stats"
            data-visitors-day-note="<?= esc_attr($visitor_notes['jour']); ?>"
            data-visitors-period-note="<?= esc_attr($visitor_notes['semaine']); ?>"
            data-visitors-total-note="<?= esc_attr($visitor_notes['total']); ?>"
            data-home-day-note="<?= esc_attr($home_notes['jour']); ?>"
            data-home-period-note="<?= esc_attr($home_notes['semaine']); ?>"
            data-home-total-note="<?= esc_attr($home_notes['total']); ?>"
            data-audience-total-note="<?= esc_attr__('Depuis le 26/12/2026. Sans cookie et sans identifier le visiteur.', 'chassesautresor-com'); ?>"
            data-audience-period-note="<?= esc_attr__('Sans cookie et sans identifier le visiteur.', 'chassesautresor-com'); ?>"
          >
            <?php
            $card_class = $stats_locked ? 'disabled' : '';
            get_template_part('template-parts/common/stat-card', null, [
                'icon'  => 'fa-solid fa-users',
                'label' => $periode === 'total'
                    ? esc_html__('Inscrits', 'chassesautresor-com')
                    : esc_html__('Nouveaux inscrits', 'chassesautresor-com'),
                'value' => (int) ($stats_summary['inscrits'] ?? 0),
                'stat'  => 'inscrits',
                'class' => $card_class,
            ]);
            get_template_part('template-parts/common/stat-card', null, [
                'icon'  => 'fa-solid fa-user-check',
                'label' => esc_html__('Joueurs actifs', 'chassesautresor-com'),
                'value' => (int) ($stats_summary['actifs'] ?? 0),
                'stat'  => 'actifs',
                'class' => $card_class,
                'note'  => esc_html__(
                    'Inscrit à la chasse, ou réponse prise en compte sur une de ses énigmes, pendant la période. Les validations par simple clic ne comptent pas.',
                    'chassesautresor-com'
                ),
            ]);
            get_template_part('template-parts/common/stat-card', null, [
                'icon'  => 'fa-solid fa-eye',
                'label' => esc_html__('Pages vues de la chasse', 'chassesautresor-com'),
                'value' => (int) ($stats_summary['visites_chasse'] ?? 0),
                'stat'  => 'visites_chasse',
                'class' => $card_class,
                'note'  => $periode === 'total'
                    ? esc_html__('Depuis le 26/12/2026. Sans cookie et sans identifier le visiteur.', 'chassesautresor-com')
                    : esc_html__(
                        'Pages vues de la chasse et de ses énigmes, sans cookie et sans identifier le visiteur.',
                        'chassesautresor-com'
                    ),
            ]);
            get_template_part('template-parts/common/stat-card', null, [
                'icon'  => 'fa-solid fa-globe',
                'label' => esc_html__('Visiteurs uniques de la chasse', 'chassesautresor-com'),
                'value' => (int) ($stats_summary['visiteurs_chasse'] ?? 0),
                'stat'  => 'visiteurs_chasse',
                'class' => $card_class,
                'note'  => esc_html($visitor_notes[$periode] ?? $visitor_notes['semaine']),
            ]);
            get_template_part('template-parts/common/stat-card', null, [
                'icon'  => 'fa-solid fa-bullhorn',
                'label' => esc_html__('Visiteurs de l’accueil', 'chassesautresor-com'),
                'value' => (int) ($stats_summary['visiteurs_accueil'] ?? 0),
                'stat'  => 'visiteurs_accueil',
                'class' => $card_class,
                'note'  => esc_html($home_notes[$periode] ?? $home_notes['semaine']),
            ]);
            ?>
          </div>
          <?php if (current_user_can('manage_options')) : ?>
            <p class="audience-reset">
              <button type="button" class="bouton-secondaire" id="audience-reset">
                <?php esc_html_e('Remettre les compteurs à zéro', 'chassesautresor-com'); ?>
              </button>
            </p>
          <?php endif; ?>
          <?php if ($stats_locked) : ?>
            <p class="edition-placeholder" style="text-align:center;">
              <?php esc_html_e('Les statistiques seront disponibles une fois la chasse activée.', 'chassesautresor-com'); ?>
            </p>
          <?php else :
              $progression_url = function_exists('cta_shell_location_url')
                  ? cta_shell_location_url('progression')
                  : home_url('/progression/');
              if (function_exists('add_query_arg')) {
                  $progression_url = (string) add_query_arg(
                      [
                          'chasse' => (int) $chasse_id,
                          'periode' => $periode,
                      ],
                      $progression_url
                  );
              }
              ?>
            <p class="stats-progression-link">
              <a id="chasse-stats-progression" href="<?= esc_url($progression_url); ?>">
                <?= esc_html__('Voir où en sont les joueurs', 'chassesautresor-com'); ?>
              </a>
            </p>
          <?php endif; ?>
          <?php if (!$stats_locked) : ?>
          <p class="stats-players-scope">
            <?php esc_html_e('Liste des joueurs depuis le début.', 'chassesautresor-com'); ?>
          </p>
            <p class="stats-player-search">
              <label for="chasse-player-search">
                <?php esc_html_e('Rechercher un joueur', 'chassesautresor-com'); ?>
              </label>
              <input
                type="search"
                id="chasse-player-search"
                name="chasse-player-search"
                autocomplete="off"
              >
            </p>
            <p
              class="stats-players-status"
              id="chasse-players-status"
              role="status"
              data-loading="<?php esc_attr_e('Chargement de la liste des joueurs…', 'chassesautresor-com'); ?>"
              data-error="<?php esc_attr_e('La liste des joueurs n’a pas pu être chargée.', 'chassesautresor-com'); ?>"
            ></p>
          <div
            class="liste-participants"
            data-page="1"
            data-pages="<?= esc_attr($pages_participants); ?>"
            data-order="desc"
            data-orderby="activite"
            data-search=""
          >
            <?php get_template_part('template-parts/chasse/partials/chasse-partial-participants', null, [
              'participants'   => $participants,
              'page'           => 1,
              'par_page'       => $par_page_participants,
              'total'          => $total_participants,
              'pages'          => $pages_participants,
              'total_enigmes'  => $total_enigmes,
              'orderby'        => 'activite',
              'order'          => 'DESC',
              'chasse_id'      => (int) $chasse_id,
            ]); ?>
          </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php
    $afficher_qr_code = est_organisateur()
        && ($infos_chasse['statut'] ?? '') !== 'revision'
        && ($infos_chasse['statut_validation'] ?? '') === 'valide';

    if ($afficher_qr_code) {
        $format            = isset($_GET['format']) ? sanitize_key($_GET['format']) : 'png';
        $formats_autorises = ['png', 'svg', 'eps'];
        if (!in_array($format, $formats_autorises, true)) {
            $format = 'png';
        }
        $url       = get_permalink($chasse_id);
        $url_qr_code = 'https://api.qrserver.com/v1/create-qr-code/?size=400x400&data='
            . rawurlencode($url)
            . '&format=' . $format;
    }

    get_template_part(
        'template-parts/common/edition-animation',
        null,
        [
            'objet_type'               => 'chasse',
            'objet_id'                 => $chasse_id,
            'liens'                    => $liens,
            'peut_modifier'            => $peut_modifier,
            'statut_metier'            => $statut_metier,
            'mode_fin'                 => $mode_fin,
            'bloc_fin_chasse'          => $bloc_fin_chasse,
            'date_decouverte_formatee' => $date_decouverte_formatee,
            'gagnants'                 => $gagnants,
            'afficher_qr_code'         => $afficher_qr_code,
            'url'                      => $url ?? '',
            'url_qr_code'              => $url_qr_code ?? '',
        ]
    );
    ?>

      <div class="edition-panel-footer">
        <?php if ($peut_supprimer_chasse || current_user_can('administrator')) : ?>
          <button
            type="button"
            id="bouton-supprimer-chasse"
            class="bouton-secondaire"
            data-chasse-id="<?= esc_attr($chasse_id); ?>"
            data-chasse-nom="<?= esc_attr(html_entity_decode((string) $titre, ENT_QUOTES, 'UTF-8')); ?>"
            data-enigmes-count="<?= esc_attr((string) $nombre_enigmes); ?>"
            data-joueurs-count="<?= esc_attr((string) $nombre_joueurs); ?>"
          >
            <?= esc_html__('Supprimer la chasse', 'chassesautresor-com'); ?>
          </button>
        <?php endif; ?>
      </div>
  </section>
<?php endif; ?>

