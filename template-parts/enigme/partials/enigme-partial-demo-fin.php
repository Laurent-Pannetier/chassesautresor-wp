<?php
/** End of the free prologue: the way to the real hunt. */
defined('ABSPATH') || exit;

$hunt_id = function_exists('cat_get_primary_hunt_id') ? (int) cat_get_primary_hunt_id() : 0;
if ($hunt_id <= 0) {
    return;
}
$opening = function_exists('cat_hunt_opening_label') ? cat_hunt_opening_label($hunt_id) : '';
$hunt_title = (string) get_the_title($hunt_id);
?>
<section class="riddle-demo-end" aria-labelledby="riddle-demo-end-title">
  <p class="riddle-demo-end__eyebrow"><?= esc_html__('Ce n’était que le prologue', 'chassesautresor-com'); ?></p>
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
