<?php
/**
 * One-page receipt, visible on paper and in the PDF only.
 *
 * Args: order (WC_Order), status.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Passes\PassOrderHandler;

$order = $args['order'] ?? null;
if (!$order instanceof WC_Order) {
    return;
}

$paid     = $order->get_date_paid();
$date     = $paid ?: $order->get_date_created();
$customer = trim($order->get_formatted_billing_full_name());
$country  = (string) $order->get_billing_country();
$country  = $country !== '' ? (string) (WC()->countries->get_countries()[$country] ?? $country) : '';
$refunded = (float) $order->get_total_refunded();
$payment  = (string) $order->get_payment_method_title();
$hunt_ids = class_exists(PassOrderHandler::class) ? PassOrderHandler::huntIds($order) : [];
$holder   = $order->get_user();
$seats    = $hunt_ids !== [] ? PassOrderHandler::seatsByHunt($order)[$hunt_ids[0]] : 1;
$opening  = $hunt_ids !== [] && function_exists('cat_hunt_opening_label')
    ? cat_hunt_opening_label($hunt_ids[0])
    : '';
?>
<article class="receipt">
    <header class="receipt__head">
        <img
            class="receipt__logo"
            src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/images/balezes/logo-petit-fond-clair.svg'); ?>"
            alt="balezes.com"
        >
        <div class="receipt__title">
            <h1><?php echo esc_html($paid ? __('Reçu', 'chassesautresor-com') : __('Commande', 'chassesautresor-com')); ?></h1>
            <p>
                <?php
                echo esc_html(sprintf(
                    /* translators: 1: order number, 2: date. */
                    __('n° %1$s, le %2$s', 'chassesautresor-com'),
                    $order->get_order_number(),
                    $date ? wc_format_datetime($date, 'j F Y') : ''
                ));
                ?>
            </p>
        </div>
    </header>

    <div class="receipt__parties">
        <section>
            <h2><?php esc_html_e('Vendeur', 'chassesautresor-com'); ?></h2>
            <p>
                <strong>Laurent Pannetier</strong>, <?php esc_html_e('entrepreneur individuel', 'chassesautresor-com'); ?><br>
                2045 chemin du Riou, 06140 Vence, France<br>
                SIRET 538 664 848 00024<br>
                contact@balezes.com
            </p>
        </section>
        <section>
            <h2><?php esc_html_e('Client', 'chassesautresor-com'); ?></h2>
            <p>
                <?php
                echo implode('<br>', array_map('esc_html', array_filter([
                    $customer,
                    $country,
                    (string) $order->get_billing_email(),
                ])));
                ?>
            </p>
        </section>
    </div>

    <table class="receipt__lines">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e('Désignation', 'chassesautresor-com'); ?></th>
                <th scope="col"><?php esc_html_e('Quantité', 'chassesautresor-com'); ?></th>
                <th scope="col"><?php esc_html_e('Prix', 'chassesautresor-com'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order->get_items() as $item) : ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html($item->get_name()); ?></strong>
                        <?php if ($hunt_ids !== []) : ?>
                            <span>
                                <?php
                                echo esc_html($seats > 1
                                    ? sprintf(
                                        /* translators: 1: number of players, 2: player name. */
                                        __('%1$d accès personnels à la chasse, équipe de %2$s', 'chassesautresor-com'),
                                        $seats,
                                        $holder ? $holder->display_name : $customer
                                    )
                                    : ($holder ? sprintf(
                                        /* translators: %s: player name. */
                                        __('Accès personnel à la chasse, au nom de %s', 'chassesautresor-com'),
                                        $holder->display_name
                                    )
                                    : __('Accès personnel à la chasse', 'chassesautresor-com')));
                                ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($opening !== '') : ?>
                            <span>
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: %s: opening date and time of the hunt. */
                                    __('Ouverture le %s', 'chassesautresor-com'),
                                    $opening
                                ));
                                ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html((string) $item->get_quantity()); ?></td>
                    <td><?php echo wp_kses_post($order->get_formatted_line_subtotal($item)); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <dl class="receipt__total">
        <div class="receipt__total-main">
            <dt><?php esc_html_e('Total', 'chassesautresor-com'); ?></dt>
            <dd><?php echo wp_kses_post(wc_price((float) $order->get_total(), ['currency' => $order->get_currency()])); ?></dd>
        </div>
        <?php if ($refunded > 0) : ?>
            <div>
                <dt><?php esc_html_e('Remboursé', 'chassesautresor-com'); ?></dt>
                <dd><?php echo wp_kses_post(wc_price($refunded, ['currency' => $order->get_currency()])); ?></dd>
            </div>
        <?php endif; ?>
    </dl>
    <p class="receipt__tax"><?php esc_html_e('TVA non applicable, article 293 B du CGI.', 'chassesautresor-com'); ?></p>

    <p class="receipt__state">
        <?php
        if ($order->is_paid()) {
            echo esc_html($payment !== ''
                /* translators: %s: payment method. */
                ? sprintf(__('Payé : %s', 'chassesautresor-com'), $payment)
                : __('Payé', 'chassesautresor-com'));
        } else {
            echo esc_html((string) ($args['status'] ?? ''));
        }
        ?>
    </p>

    <footer class="receipt__foot">balezes.com</footer>
</article>
