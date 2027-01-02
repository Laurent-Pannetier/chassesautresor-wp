<?php
/** End of the free prologue: the way to the real hunt. */
defined('ABSPATH') || exit;

$hunt_id = function_exists('cat_get_primary_hunt_id') ? (int) cat_get_primary_hunt_id() : 0;
if ($hunt_id <= 0) {
    return;
}
$opening = function_exists('cat_hunt_opening_label') ? cat_hunt_opening_label($hunt_id) : '';
$hunt_title = (string) get_the_title($hunt_id);
$trophy = class_exists(\ChassesAuTresor\Core\Demo\DemoTrophy::class)
    ? \ChassesAuTresor\Core\Demo\DemoTrophy::heldBy(get_current_user_id())
    : null;
$profile_url = function_exists('wc_get_account_endpoint_url')
    ? wc_get_account_endpoint_url('edit-account')
    : home_url('/mon-compte/');
$follow_links = function_exists('cta_social_links') ? cta_social_links() : [];
?>
<section class="riddle-demo-next" aria-labelledby="riddle-demo-next-title">
  <?php if ($trophy !== null) : ?>
    <a class="riddle-demo-trophy" href="<?= esc_url($profile_url . '#mes-trophees'); ?>">
      <?php if ($trophy['image_url'] !== '') : ?>
        <img src="<?= esc_url($trophy['image_url']); ?>" alt="" width="120" height="120">
      <?php endif; ?>
      <span class="riddle-demo-trophy__text">
        <span class="riddle-demo-trophy__eyebrow"><?= esc_html__('Trophée gagné', 'chassesautresor-com'); ?></span>
        <strong><?= esc_html($trophy['title']); ?></strong>
        <span><?= esc_html($trophy['description']); ?></span>
      </span>
    </a>
  <?php endif; ?>
  <h2 id="riddle-demo-next-title" class="riddle-demo-next__title">
    <?= esc_html__('Le prologue continue…', 'chassesautresor-com'); ?>
  </h2>
  <p><?= esc_html__('Tu as ouvert la grande porte. Bravo ! Prochaine étape : la ville des enfants. Mais ne te fie pas à son nom : là‑bas, les énigmes ont grandi.', 'chassesautresor-com'); ?></p>
  <p>
    <?= esc_html__('Cette suite sera gratuite, elle aussi.', 'chassesautresor-com'); ?>
    <?php if ($follow_links !== []) : ?>
      <?= esc_html__('Suis-nous pour ne pas rater sa sortie.', 'chassesautresor-com'); ?>
    <?php endif; ?>
  </p>
  <?php if ($follow_links !== []) : ?>
    <p class="riddle-demo-next__links">
      <?php foreach ($follow_links as $link) : ?>
        <a href="<?= esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer">
          <i class="<?= esc_attr($link['icon']); ?>" aria-hidden="true"></i>
          <?= esc_html($link['label']); ?>
        </a>
      <?php endforeach; ?>
    </p>
  <?php endif; ?>
</section>
<section class="riddle-demo-end" aria-labelledby="riddle-demo-end-title">
  <p class="riddle-demo-end__eyebrow"><?= esc_html__('Et après le prologue, la grande chasse au trésor', 'chassesautresor-com'); ?></p>
  <h2 id="riddle-demo-end-title" class="riddle-demo-end__title">
    <?php
    echo esc_html(
        $opening === ''
            /* translators: %s: hunt title. */
            ? sprintf(__('« %s » vous attend', 'chassesautresor-com'), $hunt_title)
            /* translators: 1: hunt title, 2: opening date and time. */
            : sprintf(__('« %1$s » commence le %2$s', 'chassesautresor-com'), $hunt_title, $opening)
    );
    ?>
  </h2>
  <?php if (!function_exists('cat_render_showcase_pass') || !cat_render_showcase_pass()) : ?>
    <p>
      <a class="bouton-cta bouton-cta--color" href="<?= esc_url(home_url('/')); ?>">
        <?= esc_html__('Découvrir la chasse', 'chassesautresor-com'); ?>
      </a>
    </p>
  <?php endif; ?>
</section>
