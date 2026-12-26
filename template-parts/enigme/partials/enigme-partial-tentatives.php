<?php
/**
 * Affiche le tableau des tentatives de soumission pour une énigme.
 * Variables requises :
 * - $tentatives (array)
 * - $page (int)
 * - $par_page (int)
 * - $total (int)
 */
defined('ABSPATH') || exit;

$args = $args ?? [];
$tentatives = $args['tentatives'] ?? $tentatives ?? [];
$page = $args['page'] ?? $page ?? 1;
$par_page = $args['par_page'] ?? $par_page ?? 20;
$total = $args['total'] ?? $total ?? 0;
$pages = $args['pages'] ?? $pages ?? (int) ceil($total / $par_page);
$focus_uid = isset($args['focus_uid']) ? (string) $args['focus_uid'] : '';
?>
<?php if (empty($tentatives)) : ?>
<p><?= esc_html__('Aucune tentative de soumission.', 'chassesautresor-com'); ?></p>
<?php else : ?>
<table class="table-tentatives">
  <thead>
      <tr>
        <th><?= esc_html__('Date', 'chassesautresor-com'); ?></th>
        <th><?= esc_html__('Utilisateur', 'chassesautresor-com'); ?></th>
        <th><?= esc_html__('Origine', 'chassesautresor-com'); ?></th>
        <th><?= esc_html__('Proposition', 'chassesautresor-com'); ?></th>
        <th><?= esc_html__('Résultat', 'chassesautresor-com'); ?></th>
      </tr>
  </thead>
  <tbody>
  <?php foreach ($tentatives as $tent) :
    $user       = get_userdata($tent->user_id);
    $display    = ($user && isset($user->display_name)) ? trim((string) $user->display_name) : '';
    $loginName  = ($user && isset($user->user_login)) ? (string) $user->user_login : '';
    $login      = $display !== ''
        ? $display
        : ($loginName !== '' ? $loginName : esc_html__('Inconnu', 'chassesautresor-com'));
    $date       = \ChassesAuTresor\Core\Progress\SiteLocalClock::formatUtcMysql(
        (string) $tent->date_tentative,
        'd/m/y H:i'
    );
    $uid        = isset($tent->tentative_uid) ? (string) $tent->tentative_uid : '';
    $step_id = (int) ($tent->etape_id ?? 0);
    $is_pending = ($tent->resultat === 'attente' && (int) $tent->traitee === 0 && $step_id <= 0);
    $origin = function_exists('cat_attempt_origin_label')
        ? cat_attempt_origin_label($tent)
        : ($step_id > 0 ? __('Étape', 'chassesautresor-com') : __('Réponse finale', 'chassesautresor-com'));
    $row_classes = [];
    if ($is_pending) {
        $row_classes[] = 'tentative-pending';
    }
    if ($focus_uid !== '' && $uid === $focus_uid) {
        $row_classes[] = 'tentative-focus';
    }
  ?>
    <tr class="<?= esc_attr(implode(' ', $row_classes)); ?>">
      <td data-label="<?= esc_attr__('Date', 'chassesautresor-com'); ?>"><?= esc_html($date); ?></td>
      <td data-label="<?= esc_attr__('Utilisateur', 'chassesautresor-com'); ?>"><?= esc_html($login); ?></td>
      <td data-label="<?= esc_attr__('Origine', 'chassesautresor-com'); ?>"><?= esc_html($origin); ?></td>
      <?php
      echo cta_render_proposition_cell(
          (string) ($tent->reponse_saisie ?? ''),
          false,
          39,
          ['label' => __('Proposition', 'chassesautresor-com')]
      );
      ?>
      <td data-label="<?= esc_attr__('Résultat', 'chassesautresor-com'); ?>">
        <?php
        $result = $tent->resultat;
        $class  = 'etiquette-error';
        if ($result === 'bon') {
            $class = 'etiquette-success';
        } elseif ($result === 'attente') {
            $class = 'etiquette-pending';
        }

        $result_label = $result;
        if ($result === 'bon') {
            $result_label = esc_html__('bon', 'chassesautresor-com');
        } elseif ($result === 'faux') {
            $result_label = esc_html__('faux', 'chassesautresor-com');
        } elseif ($result === 'attente') {
            $result_label = esc_html__('attente', 'chassesautresor-com');
        }
        ?>
        <span class="etiquette <?= esc_attr($class); ?>"><?= esc_html($result_label); ?></span>
        <?php if ($is_pending) : ?>
          <form method="post" style="display:inline;">
            <?php wp_nonce_field('traiter_tentative_' . $tent->tentative_uid); ?>
            <input type="hidden" name="uid" value="<?= esc_attr($tent->tentative_uid); ?>">
            <button type="submit" name="action_traitement" value="valider" class="bouton-cta">
              <?= esc_html__('Valider', 'chassesautresor-com'); ?>
            </button>
            <button type="submit" name="action_traitement" value="invalider" class="bouton-secondaire">
              <?= esc_html__('Invalider', 'chassesautresor-com'); ?>
            </button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php echo cta_render_pager($page, $pages, 'enigme-tentatives-pager'); ?>
<?php endif; ?>
