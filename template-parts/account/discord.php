<?php
/**
 * Discord block of the profile page: invite, confirm, linked.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$panel = is_array($args['panel'] ?? null) ? $args['panel'] : null;
if ($panel === null) {
    return;
}

$state = (string) $panel['state'];
$name = (string) $panel['name'];
$action = remove_query_arg('discord');
$button = static function (string $task, string $label, bool $ghost = false) use ($action): void {
    ?>
    <form method="post" action="<?php echo esc_url($action); ?>">
        <?php wp_nonce_field('cat_discord_action', '_wpnonce', false); ?>
        <input type="hidden" name="cat_discord_action" value="<?php echo esc_attr($task); ?>">
        <button type="submit" class="account-button<?php echo $ghost ? ' account-button--ghost' : ''; ?>">
            <?php echo esc_html($label); ?>
        </button>
    </form>
    <?php
};
?>
<section
    id="discord"
    class="account-panel account-discord account-discord--<?php echo esc_attr($state); ?>"
    aria-labelledby="account-discord-title"
>
    <?php if (is_array($panel['notice'])) : ?>
        <?php $is_error = $panel['notice']['type'] === 'error'; ?>
        <p
            class="account-discord__notice<?php echo $is_error ? ' is-error' : ''; ?>"
            role="<?php echo $is_error ? 'alert' : 'status'; ?>"
        >
            <?php echo esc_html((string) $panel['notice']['text']); ?>
        </p>
    <?php endif; ?>

    <?php if ($state === 'confirm') : ?>
        <h2 id="account-discord-title" class="account-panel__title">
            <?php esc_html_e('C’est bien vous ?', 'chassesautresor-com'); ?>
        </h2>
        <p class="account-discord__text">
            <?php
            printf(
                /* translators: %s: Discord name. */
                esc_html__('Vous allez relier le compte Discord %s.', 'chassesautresor-com'),
                '<strong>' . esc_html((string) $panel['pending']) . '</strong>'
            );
            ?>
        </p>
        <div class="account-discord__actions">
            <?php
            $button('confirmer', __('Oui, relier ce compte', 'chassesautresor-com'));
            $button('relier', __('Choisir un autre compte', 'chassesautresor-com'), true);
            $button('annuler', __('Annuler', 'chassesautresor-com'), true);
            ?>
        </div>
        <?php if ($panel['robot']) : ?>
            <p class="account-discord__text">
                <?php esc_html_e(
                    'Vous entrerez sur le serveur de la chasse. Ses membres verront votre pseudo Discord.',
                    'chassesautresor-com'
                ); ?>
            </p>
        <?php endif; ?>
        <p class="account-field__hint">
            <?php esc_html_e(
                'Pour en choisir un autre, cliquez sur « Ce n’est pas vous ? » dans la fenêtre de Discord.',
                'chassesautresor-com'
            ); ?>
        </p>
    <?php elseif ($state === 'invite') : ?>
        <h2 id="account-discord-title" class="account-panel__title">
            <?php esc_html_e('Retrouvez les autres joueurs sur Discord', 'chassesautresor-com'); ?>
        </h2>
        <p class="account-discord__text">
            <?php esc_html_e(
                'Reliez votre compte pour ouvrir les salons des énigmes que vous avez atteintes '
                    . 'et celui de votre équipe.',
                'chassesautresor-com'
            ); ?>
        </p>
        <div class="account-discord__actions">
            <?php
            $button('relier', __('Relier mon Discord', 'chassesautresor-com'));
            $button('plus_tard', __('Plus tard', 'chassesautresor-com'), true);
            ?>
        </div>
        <p class="account-field__hint">
            <?php esc_html_e(
                'Facultatif : Discord n’est jamais nécessaire pour jouer.',
                'chassesautresor-com'
            ); ?>
        </p>
    <?php else : ?>
        <div class="account-login-row">
            <div class="account-login-row__text">
                <h2 id="account-discord-title" class="account-panel__title">Discord</h2>
                <p class="account-login-row__value">
                    <?php
                    if ($state !== 'linked') {
                        esc_html_e('Non relié', 'chassesautresor-com');
                    } elseif ($name === '') {
                        esc_html_e('Relié', 'chassesautresor-com');
                    } else {
                        /* translators: %s: Discord name. */
                        printf(esc_html__('Relié à %s', 'chassesautresor-com'), esc_html($name));
                    }
                    ?>
                </p>
                <?php if ($panel['waiting']) : ?>
                    <p class="account-field__hint">
                        <?php esc_html_e('Vos salons s’ouvrent dans quelques minutes.', 'chassesautresor-com'); ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="account-discord__actions">
                <?php if ($state !== 'linked') : ?>
                    <?php $button('relier', __('Relier', 'chassesautresor-com'), true); ?>
                <?php else : ?>
                    <?php if ($panel['robot'] && !$panel['present']) : ?>
                        <?php $button('relier', __('Rejoindre le serveur', 'chassesautresor-com')); ?>
                    <?php elseif ($panel['server_url'] !== '') : ?>
                        <a
                            class="account-button"
                            href="<?php echo esc_url((string) $panel['server_url']); ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        ><?php esc_html_e('Ouvrir le serveur', 'chassesautresor-com'); ?></a>
                    <?php endif; ?>
                    <?php $button('relier', __('Changer de compte', 'chassesautresor-com'), true); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($state === 'linked') : ?>
            <details class="account-discord__unlink">
                <summary><?php esc_html_e('Délier ce compte', 'chassesautresor-com'); ?></summary>
                <?php if ($panel['can_unlink']) : ?>
                    <p class="account-field__hint">
                        <?php esc_html_e(
                            'Vous ne pourrez plus vous connecter avec Discord. Votre progression ne change pas.',
                            'chassesautresor-com'
                        ); ?>
                    </p>
                    <?php $button('delier', __('Oui, délier', 'chassesautresor-com'), true); ?>
                <?php else : ?>
                    <p class="account-field__hint">
                        <?php esc_html_e(
                            'Vous vous connectez seulement avec Discord. Choisissez d’abord un mot de passe, '
                                . 'dans le bloc « Connexion ».',
                            'chassesautresor-com'
                        ); ?>
                    </p>
                <?php endif; ?>
            </details>
        <?php endif; ?>
    <?php endif; ?>
</section>
