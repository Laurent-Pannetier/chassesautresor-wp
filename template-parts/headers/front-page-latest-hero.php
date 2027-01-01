<?php
/**
 * Hero section highlighting the latest validated hunt on the homepage.
 */

defined('ABSPATH') || exit;

if (!isset($args['chasse_id'])) {
    return;
}

$chasse_id   = (int) $args['chasse_id'];
$titre       = isset($args['titre']) ? sanitize_text_field($args['titre']) : get_the_title($chasse_id);
$image_fond  = isset($args['image_fond'])
  ? esc_url($args['image_fond'])
  : get_the_post_thumbnail_url($chasse_id, 'chasse-fiche');
$description = isset($args['description']) ? sanitize_text_field($args['description']) : '';
$cta_html    = $args['cta_html'] ?? '';
if (function_exists('cat_prepare_homepage_hero_cta')) {
    $cta_html = cat_prepare_homepage_hero_cta((string) $cta_html);
}
$cta_message = $args['cta_message'] ?? '';
$single_hunt = !empty($args['single_hunt']);
$demo_mode   = !empty($args['demo_mode']);
$status_badge = is_array($args['status_badge'] ?? null) ? $args['status_badge'] : [];
$badge_label = trim((string) ($status_badge['label'] ?? ''));
$badge_status = sanitize_html_class((string) ($status_badge['status'] ?? ''));
$end_line = trim((string) ($status_badge['end_line'] ?? ''));
$reward_title = trim((string) ($args['recompense_titre'] ?? ''));
$reward_short = trim((string) ($args['recompense_detail'] ?? ''));
$reward_value_raw = $args['recompense_valeur'] ?? '';
$reward_copy = function_exists('cat_hunt_hero_reward_copy')
    ? cat_hunt_hero_reward_copy($reward_title, $reward_short, $reward_value_raw)
    : ['name' => $reward_title, 'detail' => $reward_short, 'value' => ''];
$reward_name = (string) ($reward_copy['name'] ?? '');
$reward_detail = (string) ($reward_copy['detail'] ?? '');
$reward_value = (string) ($reward_copy['value'] ?? '');
?>
<section
  class="bandeau-hero bandeau-hero--latest-chasse<?php echo $single_hunt ? ' is-home-hero-visible' : ''; ?>"
  data-home-hero="latest"
  aria-hidden="<?php echo $single_hunt ? 'false' : 'true'; ?>"
>
  <div
    class="hero-overlay"
    <?php if ($image_fond) : ?>style="background-image: url('<?php echo esc_url($image_fond); ?>');"<?php endif; ?>
  >
    <div class="contenu-hero">
      <?php if (!$demo_mode || !$single_hunt) : ?>
        <p class="hero-eyebrow">
          <?php
          echo esc_html(
              $single_hunt
                  ? __('La chasse au trésor', 'chassesautresor-com')
                  : __('À la une', 'chassesautresor-com')
          );
          ?>
        </p>
      <?php endif; ?>
      <?php if ($single_hunt) : ?>
        <h1 class="hero-title"><?php echo esc_html($titre); ?></h1>
        <?php if ($badge_label !== '' && $badge_status !== '') : ?>
          <p class="hero-start">
            <span class="badge-statut statut-<?php echo esc_attr($badge_status); ?> hero-start__badge">
              <?php echo esc_html($badge_label); ?>
            </span>
          </p>
        <?php endif; ?>
        <?php if ($end_line !== '') : ?>
          <p class="hero-end"><?php echo esc_html($end_line); ?></p>
        <?php endif; ?>
      <?php else : ?>
        <h2 class="hero-title"><?php echo esc_html($titre); ?></h2>
      <?php endif; ?>
      <?php if ($description) : ?>
        <p class="hero-description"><?php echo esc_html($description); ?></p>
      <?php endif; ?>
      <?php if ($reward_name !== '') : ?>
        <div class="hero-reward">
          <p class="hero-reward__label"><?php esc_html_e('À gagner', 'chassesautresor-com'); ?></p>
          <p class="hero-reward__name"><?php echo esc_html($reward_name); ?></p>
          <?php if ($reward_detail !== '') : ?>
            <p class="hero-reward__detail"><?php echo esc_html($reward_detail); ?></p>
          <?php endif; ?>
          <?php if ($reward_value !== '') : ?>
            <p class="hero-reward__value"><?php echo esc_html($reward_value); ?></p>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <div class="hero-cta">
        <?php if (function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor()) : ?>
          <?php
          // The badge under the title already gives the opening date.
          if (function_exists('cat_render_showcase_pass')) {
              cat_render_showcase_pass();
          }
          ?>
        <?php else : ?>
          <?php if (!empty($cta_html)) : ?>
            <?php echo $cta_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          <?php endif; ?>
          <?php if (!empty($cta_message)) : ?>
            <div class="hero-cta__message"><?php echo wp_kses_post($cta_message); ?></div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <?php
      $demo_invitation = $single_hunt && is_front_page()
          && class_exists(\ChassesAuTresor\Core\Demo\DemoInvitation::class)
              ? \ChassesAuTresor\Core\Demo\DemoInvitation::forUser((int) get_current_user_id())
              : null;
      ?>
      <?php if ($demo_invitation !== null) : ?>
        <p class="hero-demo">
          <a class="hero-demo__link" href="<?php echo esc_url($demo_invitation['url']); ?>">
            <?php echo esc_html($demo_invitation['short_label']); ?>
          </a>
        </p>
      <?php endif; ?>
      <?php if ($single_hunt && function_exists('cat_hunt_review_mention_html')) : ?>
        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo cat_hunt_review_mention_html($chasse_id, true);
        ?>
      <?php endif; ?>
    </div>
  </div>
</section>
