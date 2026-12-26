<?php
/**
 * Template Name: Créer mon profil
 * Description: Démarre ou renvoie la demande de création d'un profil organisateur.
 */

defined('ABSPATH') || exit;

// 1. Redirection login si non connecté
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

$current_user_id = get_current_user_id();
$current_user = wp_get_current_user();
$names_error = '';

if (
    isset($_POST['cat_organizer_names_nonce'])
    && wp_verify_nonce(
        sanitize_text_field(wp_unslash($_POST['cat_organizer_names_nonce'])),
        'cat_organizer_names'
    )
) {
    $first_name = sanitize_text_field((string) wp_unslash($_POST['first_name'] ?? ''));
    $last_name = sanitize_text_field((string) wp_unslash($_POST['last_name'] ?? ''));
    if ($first_name === '' || $last_name === '') {
        $names_error = __('Indiquez votre prénom et votre nom.', 'chassesautresor-com');
    } else {
        wp_update_user([
            'ID' => $current_user_id,
            'first_name' => $first_name,
            'last_name' => $last_name,
        ]);
        $current_user = wp_get_current_user();
    }
}

$needs_account = trim((string) $current_user->display_name) === ''
    || trim((string) $current_user->user_email) === '';
if ($needs_account) {
    $profile_state = cat_is_user_profile_complete($current_user_id);
    $message = cat_get_missing_profile_fields_message($profile_state['missing']);

    myaccount_add_persistent_message(
        $current_user_id,
        'profil_incomplet',
        $message,
        'error',
        false,
        0,
        false,
        null,
        get_user_locale($current_user_id)
    );

    $redirect_url = function_exists('wc_get_account_endpoint_url')
        ? wc_get_account_endpoint_url('edit-account')
        : home_url('/mon-compte/edit-account/');

    wp_safe_redirect($redirect_url);
    exit;
}

$needs_names = trim((string) $current_user->first_name) === ''
    || trim((string) $current_user->last_name) === '';
if ($needs_names) {
    get_header();
    $posted_first = isset($_POST['first_name'])
        ? sanitize_text_field((string) wp_unslash($_POST['first_name']))
        : (string) $current_user->first_name;
    $posted_last = isset($_POST['last_name'])
        ? sanitize_text_field((string) wp_unslash($_POST['last_name']))
        : (string) $current_user->last_name;
    ?>
    <div class="account-profile account-profile--organizer">
        <section class="account-panel">
            <h1 class="account-panel__title">
                <?php esc_html_e('Créer mon profil organisateur', 'chassesautresor-com'); ?>
            </h1>
            <p class="account-field__hint">
                <?php
                esc_html_e(
                    'Le prénom et le nom servent uniquement à créer le profil organisateur.',
                    'chassesautresor-com'
                );
                ?>
            </p>
            <form method="post" action="">
                <p class="woocommerce-form-row form-row form-row-wide">
                    <label for="organizer_first_name">
                        <?php esc_html_e('Prénom', 'chassesautresor-com'); ?>
                    </label>
                    <input
                        type="text"
                        class="woocommerce-Input input-text"
                        name="first_name"
                        id="organizer_first_name"
                        autocomplete="given-name"
                        value="<?php echo esc_attr($posted_first); ?>"
                        required
                    />
                </p>
                <p class="woocommerce-form-row form-row form-row-wide">
                    <label for="organizer_last_name">
                        <?php esc_html_e('Nom', 'chassesautresor-com'); ?>
                    </label>
                    <input
                        type="text"
                        class="woocommerce-Input input-text"
                        name="last_name"
                        id="organizer_last_name"
                        autocomplete="family-name"
                        value="<?php echo esc_attr($posted_last); ?>"
                        required
                    />
                </p>
                <?php if ($names_error !== '') : ?>
                    <p class="account-field__error" role="alert">
                        <?php echo esc_html($names_error); ?>
                    </p>
                <?php endif; ?>
                <?php wp_nonce_field('cat_organizer_names', 'cat_organizer_names_nonce'); ?>
                <div class="account-panel__actions">
                    <button type="submit" class="account-button">
                        <?php esc_html_e('Continuer', 'chassesautresor-com'); ?>
                    </button>
                </div>
            </form>
        </section>
    </div>
    <?php
    get_footer();
    exit;
}

$profile_state = cat_is_user_profile_complete($current_user_id);
if (!$profile_state['complete']) {
    $message = cat_get_missing_profile_fields_message($profile_state['missing']);
    myaccount_add_persistent_message(
        $current_user_id,
        'profil_incomplet',
        $message,
        'error',
        false,
        0,
        false,
        null,
        get_user_locale($current_user_id)
    );
    get_header();
    echo '<p>' . esc_html($message) . '</p>';
    get_footer();
    exit;
}

myaccount_remove_persistent_message($current_user_id, 'profil_incomplet');
$request_status = cat_get_organisateur_request_status($current_user_id);
$verification_message = __(
    'Un email de confirmation vous a été envoyé. '
    . "Cliquez sur le lien qu'il contient pour valider la création de votre profil organisateur.",
    'chassesautresor-com'
);

if ($request_status['expired']) {
    $verification_message = sprintf(
        '%s %s',
        __('Votre précédente demande avait expiré.', 'chassesautresor-com'),
        $verification_message
    );
}

// 2. Si un profil existe déjà, on n'effectue plus de redirection automatique
// vers l'espace organisateur. Le bouton principal se charge de guider
// l'utilisateur selon l'état de son profil.

// 3. Gestion de la demande en cours
if (isset($_GET['resend'])) {
    renvoyer_email_confirmation_organisateur($current_user_id);
    myaccount_add_persistent_message(
        $current_user_id,
        'profil_verification',
        $verification_message,
        'info',
        true,
        0,
        false,
        null,
        get_user_locale($current_user_id),
        2 * DAY_IN_SECONDS
    );
    $redirect_url = add_query_arg('nocache', (string) time(), home_url('/devenir-organisateur/'));
    wp_redirect($redirect_url);
    exit;
}

if (!empty($request_status['token'])) {
    myaccount_add_persistent_message(
        $current_user_id,
        'profil_verification',
        $verification_message,
        'info',
        true,
        0,
        false,
        'profil_verification',
        get_user_locale($current_user_id),
        2 * DAY_IN_SECONDS
    );
    get_header();
    echo '<p>'
        . esc_html__(
            '⚠️ Une demande de création de profil organisateur est déjà en cours pour ce compte.',
            'chassesautresor-com'
        )
        . '</p>';
    echo '<p><a href="?resend=1">'
        . esc_html__(
            "Renvoyer l'email de confirmation",
            'chassesautresor-com'
        )
        . '</a></p>';
    get_footer();
    exit;
}

// 4. Nouvelle demande
lancer_demande_organisateur($current_user_id);
myaccount_add_persistent_message(
    $current_user_id,
    'profil_verification',
    $verification_message,
    'info',
    true,
    0,
    false,
    null,
    get_user_locale($current_user_id),
    2 * DAY_IN_SECONDS
);
$redirect_url = add_query_arg('nocache', (string) time(), home_url('/devenir-organisateur/'));
wp_redirect($redirect_url);
exit;
