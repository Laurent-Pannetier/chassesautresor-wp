<?php
/** Takes the place of the answer form for a visitor without an account. */
defined('ABSPATH') || exit;

$post_id = (int) ($args['post_id'] ?? 0);
if ($post_id <= 0) {
    return;
}

$back = (string) get_permalink($post_id) . '#suite';
// Encoded here: the address ends with an anchor, which would otherwise be lost.
$login_url = function_exists('cat_social_auth_page_url')
    ? add_query_arg('redirect_to', rawurlencode($back), cat_social_auth_page_url())
    : wp_login_url($back);
$register_url = add_query_arg('vue', 'inscription', $login_url);
$can_register = get_option('users_can_register') === '1';
// A newcomer has no account yet: signing up comes first, signing in is the small link.
$links = $can_register
    ? [[$register_url, __('Créer un compte gratuit', 'chassesautresor-com')], [$login_url, __('Se connecter', 'chassesautresor-com')]]
    : [[$login_url, __('Se connecter', 'chassesautresor-com')]];
?>
<div class="riddle-account-gate reponse-launcher">
  <p class="riddle-account-gate__text">
    <?= $can_register
        ? esc_html__('Ta partie est gardée. Crée ton compte gratuit pour continuer.', 'chassesautresor-com')
        : esc_html__('Vous devez être connecté pour répondre.', 'chassesautresor-com'); ?>
  </p>
  <p class="riddle-account-gate__actions">
    <?php foreach ($links as $index => [$url, $label]) : ?>
      <a class="<?= $index === 0 ? 'bouton-cta bouton-cta--color' : 'riddle-account-gate__secondary'; ?>" href="<?= esc_url($url); ?>">
        <?= esc_html($label); ?>
      </a>
    <?php endforeach; ?>
  </p>
</div>
