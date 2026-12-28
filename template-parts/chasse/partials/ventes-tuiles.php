<?php
/**
 * Four sales figures, for the period chosen above the statistics.
 *
 * Args: tiles (by period, see cat_sales_tiles()), period.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$tiles = (array) ($args['tiles'] ?? []);
$shown = $tiles[$args['period'] ?? 'total'] ?? $tiles['total'] ?? [];
$cards = [
    'simple'    => ['fa-solid fa-user', __('Pass simples', 'chassesautresor-com')],
    'team'      => ['fa-solid fa-users', __('Pass capitaine', 'chassesautresor-com')],
    'collected' => ['fa-solid fa-coins', __('Encaissé', 'chassesautresor-com')],
    'net'       => ['fa-solid fa-scale-balanced', __('Net', 'chassesautresor-com')],
];
?>
<div class="ventes-entete">
  <h3 class="ventes-titre"><?php esc_html_e('Ventes', 'chassesautresor-com'); ?></h3>
  <button
    type="button"
    class="ventes-voir"
    id="chasse-ventes-voir"
    aria-expanded="false"
    aria-controls="chasse-ventes-detail"
  ><?php esc_html_e('Détail financier', 'chassesautresor-com'); ?></button>
</div>
<div
  class="dashboard-grid stats-cards"
  id="chasse-ventes"
  data-tuiles="<?php echo esc_attr((string) wp_json_encode($tiles)); ?>"
>
  <?php
  foreach ($cards as $stat => [$icon, $label]) {
      get_template_part('template-parts/common/stat-card', null, [
          'icon'   => $icon,
          'label'  => $label,
          'value'  => $shown[$stat]['value'] ?? '',
          'detail' => $shown[$stat]['detail'] ?? '',
          'stat'   => $stat,
      ]);
  }
  ?>
</div>
