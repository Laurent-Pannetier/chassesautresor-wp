<?php
/**
 * Player profile: photo, pseudo, login, purchases and registration notice.
 *
 * Each form posts only the fields it shows. Absent identity keys are restored
 * by AccountDetailsSaveGuard before WooCommerce reads the request.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

do_action('woocommerce_before_edit_account_form');

$user_id = (int) $user->ID;
$nonce = isset($_POST['save-account-details-nonce'])
    ? sanitize_text_field(wp_unslash($_POST['save-account-details-nonce']))
    : '';
$posted_block = '';
$has_save_error = false;
if ($nonce !== '' && wp_verify_nonce($nonce, 'save_account_details')) {
    $posted_block = sanitize_key((string) wp_unslash($_POST['cat_profile_block'] ?? ''));
    $has_save_error = function_exists('wc_notice_count') && wc_notice_count('error') > 0;
}

$pseudo_open = $has_save_error && $posted_block === 'pseudo';
$email_open = $has_save_error && $posted_block === 'email';
$password_open = $has_save_error && $posted_block === 'password';

$pseudo_value = $pseudo_open
    ? sanitize_text_field((string) wp_unslash($_POST['account_display_name'] ?? $user->display_name))
    : (string) $user->display_name;
$email_value = $email_open
    ? sanitize_email((string) wp_unslash($_POST['account_email'] ?? $user->user_email))
    : (string) $user->user_email;

$password_unset = (string) get_user_meta($user_id, 'cat_social_password_unset', true) === '1';

$orders_output = function_exists('afficher_commandes_utilisateur')
    ? afficher_commandes_utilisateur($user_id, 3)
    : '';
$orders_count = function_exists('cat_count_acces_utilisateur')
    ? cat_count_acces_utilisateur($user_id)
    : 0;
$orders_url = function_exists('wc_get_account_endpoint_url')
    ? wc_get_account_endpoint_url('orders')
    : home_url('/mon-compte/orders/');

$custom_avatar = (string) get_user_meta($user_id, 'user_avatar', true);
$has_custom_avatar = $custom_avatar !== '';

$team_name = '';
$team_url = home_url('/equipe/');
if (function_exists('cat_team_service') && function_exists('cat_team_actor')) {
    $team_view = cat_team_service()->describe(cat_team_actor());
    $team_name = is_array($team_view['team'] ?? null)
        ? trim((string) ($team_view['team']['name'] ?? ''))
        : '';
}
$trophy_count = function_exists('cat_user_trophy_count')
    ? (int) cat_user_trophy_count($user_id)
    : 0;
// The trophy page stays closed: the profile is where a player finds them.
$trophies = class_exists(\ChassesAuTresor\Core\Demo\DemoTrophy::class)
    ? \ChassesAuTresor\Core\Demo\DemoTrophy::profileShelf($user_id)
    : [];
$member_since = '';
if (!empty($user->user_registered)) {
    $member_since = date_i18n('F Y', strtotime((string) $user->user_registered));
}

$show_notify = function_exists('cat_is_development_mode') && cat_is_development_mode();
$wants_notice = $show_notify
    && class_exists(\ChassesAuTresor\Core\Site\RegistrationNotifyService::class)
    && (new \ChassesAuTresor\Core\Site\RegistrationNotifyService())->userWantsNotice($user_id);

$discord_panel = function_exists('cat_discord_panel') ? cat_discord_panel($user_id) : null;

$error_notices = [];
if ($has_save_error && function_exists('wc_get_notices')) {
    foreach ((array) wc_get_notices('error') as $notice) {
        $text = is_array($notice) ? (string) ($notice['notice'] ?? '') : (string) $notice;
        $text = trim(wp_strip_all_tags($text));
        if ($text !== '') {
            $error_notices[] = $text;
        }
    }
}

$logout_url = '';
if (function_exists('wc_logout_url')) {
    $logout_url = wc_logout_url();
} elseif (function_exists('wp_logout_url')) {
    $logout_url = wp_logout_url(home_url('/'));
}
?>

<div class="account-profile account-profile--player">
    <section class="account-panel account-player-card" aria-labelledby="account-player-name">
        <div class="account-avatar">
            <button
                type="button"
                class="account-avatar__button"
                id="upload-avatar-trigger"
                aria-label="<?php esc_attr_e('Changer la photo', 'chassesautresor-com'); ?>"
                aria-describedby="account-avatar-hint"
            >
                <span class="profile-avatar">
                    <?php
                    if (function_exists('get_avatar')) {
                        echo get_avatar(
                            $user_id,
                            96,
                            '',
                            (string) $user->display_name
                        ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }
                    ?>
                </span>
                <span class="account-avatar__camera" aria-hidden="true">
                    <i class="fa-solid fa-camera"></i>
                </span>
            </button>
            <div class="account-avatar__body">
                <div
                    class="account-player-card__identity"
                    data-profile-view="pseudo"
                    <?php echo $pseudo_open ? 'hidden' : ''; ?>
                >
                    <p id="account-player-name" class="account-player-card__name">
                        <?php echo esc_html((string) $user->display_name); ?>
                    </p>
                    <button
                        type="button"
                        class="account-button account-button--ghost"
                        data-profile-edit="pseudo"
                    >
                        <?php esc_html_e('Modifier', 'chassesautresor-com'); ?>
                    </button>
                </div>
                <form
                    class="account-inline-form"
                    method="post"
                    action=""
                    data-profile-form="pseudo"
                    <?php echo $pseudo_open ? '' : 'hidden'; ?>
                >
                    <p class="woocommerce-form-row form-row form-row-wide">
                        <label for="account_display_name">
                            <?php esc_html_e('Pseudo', 'chassesautresor-com'); ?>
                        </label>
                        <input
                            type="text"
                            class="woocommerce-Input woocommerce-Input--text input-text"
                            name="account_display_name"
                            id="account_display_name"
                            value="<?php echo esc_attr($pseudo_value); ?>"
                            autocomplete="nickname"
                            required
                        />
                    </p>
                    <?php if ($pseudo_open && $error_notices !== []) : ?>
                        <p class="account-field__error" role="alert">
                            <?php echo esc_html(implode(' ', $error_notices)); ?>
                        </p>
                    <?php endif; ?>
                    <div class="account-panel__actions">
                        <button
                            type="button"
                            class="account-button account-button--ghost"
                            data-profile-cancel="pseudo"
                        >
                            <?php esc_html_e('Annuler', 'chassesautresor-com'); ?>
                        </button>
                        <button
                            type="submit"
                            class="account-button"
                            name="save_account_details"
                            value="<?php esc_attr_e('Enregistrer', 'chassesautresor-com'); ?>"
                        >
                            <?php esc_html_e('Enregistrer', 'chassesautresor-com'); ?>
                        </button>
                    </div>
                    <?php wp_nonce_field('save_account_details', 'save-account-details-nonce'); ?>
                    <input type="hidden" name="action" value="save_account_details" />
                    <input type="hidden" name="cat_profile_block" value="pseudo" />
                </form>
                <p class="account-field__hint">
                    <?php esc_html_e('Visible par les autres joueurs', 'chassesautresor-com'); ?>
                </p>
                <p id="account-avatar-hint" class="screen-reader-text">
                    <?php esc_html_e(
                        'JPG, PNG, GIF ou WEBP, 2 Mo maximum. La photo est enregistrée immédiatement.',
                        'chassesautresor-com'
                    ); ?>
                </p>
                <button
                    type="button"
                    class="account-button account-button--ghost account-avatar__remove"
                    id="remove-avatar"
                    <?php echo $has_custom_avatar ? '' : 'hidden'; ?>
                >
                    <?php esc_html_e('Retirer', 'chassesautresor-com'); ?>
                </button>
                <p class="message-size-file-avatar">
                    <?php esc_html_e('Taille dépassée : 2 Mo max.', 'chassesautresor-com'); ?>
                </p>
                <p class="message-format-file-avatar">
                    <?php esc_html_e(
                        'Format non autorisé. Formats autorisés : JPG, PNG, GIF, WEBP.',
                        'chassesautresor-com'
                    ); ?>
                </p>
                <p
                    id="avatar-upload-message"
                    class="account-avatar__status"
                    role="status"
                    aria-live="polite"
                ></p>
            </div>
            <input
                type="file"
                id="upload-avatar"
                class="account-avatar__file"
                accept="image/jpeg,image/png,image/gif,image/webp"
                tabindex="-1"
                aria-hidden="true"
            />
        </div>
        <p class="account-player-card__meta">
            <?php if ($team_name !== '') : ?>
                <a href="<?php echo esc_url($team_url); ?>"><?php echo esc_html($team_name); ?></a>
            <?php else : ?>
                <a href="<?php echo esc_url($team_url); ?>">
                    <?php esc_html_e('Rejoindre une équipe', 'chassesautresor-com'); ?>
                </a>
            <?php endif; ?>
            <span aria-hidden="true">·</span>
            <?php echo $trophies !== [] ? '<a href="#mes-trophees">' : '<span>'; ?>
                <?php
                printf(
                    /* translators: %d: trophy count. */
                    esc_html(_n('%d trophée', '%d trophées', $trophy_count, 'chassesautresor-com')),
                    $trophy_count
                );
                ?>
            <?php echo $trophies !== [] ? '</a>' : '</span>'; ?>
            <?php if ($member_since !== '') : ?>
                <span aria-hidden="true">·</span>
                <span>
                    <?php
                    printf(
                        /* translators: %s: month and year of registration. */
                        esc_html__('Membre depuis %s', 'chassesautresor-com'),
                        esc_html($member_since)
                    );
                    ?>
                </span>
            <?php endif; ?>
        </p>
    </section>

    <?php if ($trophies !== []) : ?>
        <section class="account-panel account-trophies" aria-labelledby="account-trophies-title">
            <span id="mes-trophees" class="account-trophies__anchor"></span>
            <h2 id="account-trophies-title" class="account-panel__title">
                <?php esc_html_e('Trophées', 'chassesautresor-com'); ?>
            </h2>
            <?php
            echo (new \ChassesAuTresor\Core\Trophies\TrophyPageRenderer())->render(
                $trophies
            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            ?>
        </section>
    <?php endif; ?>

    <?php get_template_part('template-parts/account/discord', null, ['panel' => $discord_panel]); ?>

    <div class="account-profile__grid">
        <section class="account-panel account-login-card" aria-labelledby="account-login-title">
            <h2 id="account-login-title" class="account-panel__title">
                <?php esc_html_e('Connexion', 'chassesautresor-com'); ?>
            </h2>
            <div class="account-login-row" data-profile-view="email" <?php echo $email_open ? 'hidden' : ''; ?>>
                <div class="account-login-row__text">
                    <p class="account-login-row__label"><?php esc_html_e('E-mail', 'chassesautresor-com'); ?></p>
                    <p class="account-login-row__value"><?php echo esc_html((string) $user->user_email); ?></p>
                </div>
                <button
                    type="button"
                    class="account-button account-button--ghost"
                    data-profile-edit="email"
                >
                    <?php esc_html_e('Modifier', 'chassesautresor-com'); ?>
                </button>
            </div>
            <form
                class="account-inline-form"
                method="post"
                action=""
                data-profile-form="email"
                <?php echo $email_open ? '' : 'hidden'; ?>
            >
                <p class="woocommerce-form-row form-row form-row-wide">
                    <label for="account_email"><?php esc_html_e('E-mail', 'chassesautresor-com'); ?></label>
                    <input
                        type="email"
                        class="woocommerce-Input woocommerce-Input--email input-text"
                        name="account_email"
                        id="account_email"
                        autocomplete="email"
                        value="<?php echo esc_attr($email_value); ?>"
                        required
                    />
                </p>
                <?php if ($email_open && $error_notices !== []) : ?>
                    <p class="account-field__error" role="alert">
                        <?php echo esc_html(implode(' ', $error_notices)); ?>
                    </p>
                <?php endif; ?>
                <div class="account-panel__actions">
                    <button
                        type="button"
                        class="account-button account-button--ghost"
                        data-profile-cancel="email"
                    >
                        <?php esc_html_e('Annuler', 'chassesautresor-com'); ?>
                    </button>
                    <button
                        type="submit"
                        class="account-button"
                        name="save_account_details"
                        value="<?php esc_attr_e('Enregistrer', 'chassesautresor-com'); ?>"
                    >
                        <?php esc_html_e('Enregistrer', 'chassesautresor-com'); ?>
                    </button>
                </div>
                <?php wp_nonce_field('save_account_details', 'save-account-details-nonce'); ?>
                <input type="hidden" name="action" value="save_account_details" />
                <input type="hidden" name="cat_profile_block" value="email" />
            </form>

            <div
                class="account-login-row"
                data-profile-view="password"
                <?php echo $password_open ? 'hidden' : ''; ?>
            >
                <div class="account-login-row__text">
                    <p class="account-login-row__label">
                        <?php esc_html_e('Mot de passe', 'chassesautresor-com'); ?>
                    </p>
                    <p class="account-login-row__value" aria-hidden="true">••••••••</p>
                </div>
                <button
                    type="button"
                    class="account-button account-button--ghost"
                    data-profile-edit="password"
                >
                    <?php esc_html_e('Modifier', 'chassesautresor-com'); ?>
                </button>
            </div>
            <form
                class="account-inline-form"
                method="post"
                action=""
                data-profile-form="password"
                <?php echo $password_open ? '' : 'hidden'; ?>
            >
                <?php if (!$password_unset) : ?>
                    <p class="woocommerce-form-row form-row form-row-wide">
                        <label for="password_current">
                            <?php esc_html_e('Mot de passe actuel', 'chassesautresor-com'); ?>
                        </label>
                        <input
                            type="password"
                            class="woocommerce-Input woocommerce-Input--password input-text"
                            name="password_current"
                            id="password_current"
                            autocomplete="current-password"
                        />
                    </p>
                <?php endif; ?>
                <p class="woocommerce-form-row form-row form-row-wide">
                    <label for="password_1">
                        <?php esc_html_e('Nouveau mot de passe', 'chassesautresor-com'); ?>
                    </label>
                    <input
                        type="password"
                        class="woocommerce-Input woocommerce-Input--password input-text"
                        name="password_1"
                        id="password_1"
                        autocomplete="new-password"
                    />
                </p>
                <p class="woocommerce-form-row form-row form-row-wide">
                    <label for="password_2">
                        <?php esc_html_e('Confirmation', 'chassesautresor-com'); ?>
                    </label>
                    <input
                        type="password"
                        class="woocommerce-Input woocommerce-Input--password input-text"
                        name="password_2"
                        id="password_2"
                        autocomplete="new-password"
                    />
                </p>
                <?php if ($password_open && $error_notices !== []) : ?>
                    <p class="account-field__error" role="alert">
                        <?php echo esc_html(implode(' ', $error_notices)); ?>
                    </p>
                <?php endif; ?>
                <div class="account-panel__actions">
                    <button
                        type="button"
                        class="account-button account-button--ghost"
                        data-profile-cancel="password"
                    >
                        <?php esc_html_e('Annuler', 'chassesautresor-com'); ?>
                    </button>
                    <button
                        type="submit"
                        class="account-button"
                        name="save_account_details"
                        value="<?php esc_attr_e('Enregistrer', 'chassesautresor-com'); ?>"
                    >
                        <?php esc_html_e('Enregistrer', 'chassesautresor-com'); ?>
                    </button>
                </div>
                <?php wp_nonce_field('save_account_details', 'save-account-details-nonce'); ?>
                <input type="hidden" name="action" value="save_account_details" />
                <input type="hidden" name="cat_profile_block" value="password" />
            </form>

            <?php if ($logout_url !== '') : ?>
                <p class="account-profile__logout">
                    <a class="account-button account-button--ghost" href="<?php echo esc_url($logout_url); ?>">
                        <?php esc_html_e('Déconnexion', 'chassesautresor-com'); ?>
                    </a>
                </p>
            <?php endif; ?>
        </section>

        <section class="account-panel account-orders" aria-labelledby="account-orders-title">
            <h2 id="account-orders-title" class="account-panel__title">
                <?php esc_html_e('Mes accès', 'chassesautresor-com'); ?>
            </h2>
            <?php if ($orders_output !== '') : ?>
                <div class="account-orders__list">
                    <?php echo $orders_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
                <?php if ($orders_count > 3) : ?>
                    <p class="account-orders__more">
                        <a class="account-button account-button--ghost" href="<?php echo esc_url($orders_url); ?>">
                            <?php esc_html_e('Voir tous mes accès', 'chassesautresor-com'); ?>
                        </a>
                    </p>
                <?php endif; ?>
            <?php else : ?>
                <p class="account-orders__empty">
                    <?php esc_html_e('Aucun accès pour le moment.', 'chassesautresor-com'); ?>
                </p>
            <?php endif; ?>
        </section>

        <?php if ($show_notify) : ?>
            <section class="account-panel account-notify-card" aria-labelledby="account-notify-title">
                <div class="account-notify-card__row">
                    <div>
                        <h2 id="account-notify-title" class="account-panel__title">
                            <?php esc_html_e('Ouverture des inscriptions', 'chassesautresor-com'); ?>
                        </h2>
                        <p class="account-field__hint" id="account-notify-hint">
                            <?php esc_html_e('Recevoir un e-mail le jour J', 'chassesautresor-com'); ?>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="account-switch"
                        id="account-notify-switch"
                        role="switch"
                        aria-checked="<?php echo $wants_notice ? 'true' : 'false'; ?>"
                        aria-labelledby="account-notify-title"
                        aria-describedby="account-notify-hint"
                    >
                        <span class="account-switch__thumb" aria-hidden="true"></span>
                    </button>
                </div>
                <p
                    id="account-notify-status"
                    class="account-avatar__status"
                    role="status"
                    aria-live="polite"
                ></p>
            </section>
        <?php endif; ?>
    </div>
</div>

<?php do_action('woocommerce_after_edit_account_form'); ?>
