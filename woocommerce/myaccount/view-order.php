<?php
/**
 * Purchase detail without an address block.
 *
 * The print action outputs template-parts/account/receipt.php, not this screen.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$order_id = isset($order_id) ? (int) $order_id : 0;
if (!$order instanceof WC_Order) {
    $order = $order_id > 0 && function_exists('wc_get_order') ? wc_get_order($order_id) : null;
}
if (!$order instanceof WC_Order) {
    return;
}

$paid = $order->get_date_paid();
$date = $paid ?: $order->get_date_created();
$status = $order->get_status() === 'refunded'
    ? __('Remboursé', 'chassesautresor-com')
    : wc_get_order_status_name($order->get_status());
$payment = (string) $order->get_payment_method_title();
?>
<div class="account-profile account-order-detail">
    <section class="account-panel">
        <dl class="account-order-detail__list">
            <div>
                <dt><?php esc_html_e('Numéro', 'chassesautresor-com'); ?></dt>
                <dd><?php echo esc_html($order->get_order_number()); ?></dd>
            </div>
            <div>
                <dt><?php esc_html_e('Date', 'chassesautresor-com'); ?></dt>
                <dd>
                    <?php echo $date ? esc_html(wc_format_datetime($date)) : ''; ?>
                </dd>
            </div>
            <div>
                <dt><?php esc_html_e('Produit', 'chassesautresor-com'); ?></dt>
                <dd>
                    <?php
                    $names = [];
                    foreach ($order->get_items() as $item) {
                        $names[] = $item->get_name();
                    }
                    echo esc_html($names !== [] ? implode(', ', $names) : __('Produit inconnu', 'chassesautresor-com'));
                    ?>
                </dd>
            </div>
            <div>
                <dt><?php esc_html_e('Montant', 'chassesautresor-com'); ?></dt>
                <dd><?php echo wp_kses_post($order->get_formatted_order_total()); ?></dd>
            </div>
            <div>
                <dt><?php esc_html_e('Moyen de paiement', 'chassesautresor-com'); ?></dt>
                <dd>
                    <?php
                    echo esc_html(
                        $payment !== ''
                            ? $payment
                            : __('Non indiqué', 'chassesautresor-com')
                    );
                    ?>
                </dd>
            </div>
            <div>
                <dt><?php esc_html_e('Statut', 'chassesautresor-com'); ?></dt>
                <dd><?php echo esc_html($status); ?></dd>
            </div>
        </dl>
        <div class="account-order-detail__actions">
            <button type="button" class="account-button" data-account-print>
                <?php esc_html_e('Imprimer ou enregistrer en PDF', 'chassesautresor-com'); ?>
            </button>
        </div>
    </section>
    <?php
    get_template_part('template-parts/account/receipt', null, ['order' => $order, 'status' => $status]);
    ?>
</div>
