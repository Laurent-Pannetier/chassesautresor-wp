<?php
/**
 * Checkout of a pass: the ticket on one side, the order form on the other.
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Passes\PassCheckoutScreen;
use ChassesAuTresor\Core\Passes\PassProduct;
use ChassesAuTresor\Core\Passes\PassSettings;

$pass_hunt_id = PassCheckoutScreen::cartHuntId();
$pass_product = PassProduct::find(PassSettings::get()['product_id']);
$pass_opening = cat_hunt_opening_label($pass_hunt_id);
?>
<div class="pass-page">
    <header class="pass-page__header">
        <h1><?php esc_html_e('Prendre mon pass', 'chassesautresor-com'); ?></h1>
        <p><?php esc_html_e('Un seul paiement. Aucun achat pendant la chasse.', 'chassesautresor-com'); ?></p>
    </header>
    <div class="pass-page__columns">
        <aside class="pass-page__ticket">
            <?php
            get_template_part('template-parts/pass/ticket', null, [
                'hunt_id' => $pass_hunt_id,
                'holder'  => wp_get_current_user()->display_name,
                'price'   => $pass_product ? PassProduct::priceLabel($pass_product) : '',
            ]);
            ?>
            <p class="pass-page__legal">
                <?php esc_html_e('TVA non applicable, article 293 B du CGI.', 'chassesautresor-com'); ?>
            </p>
        </aside>
        <section class="pass-page__panel" aria-label="<?php esc_attr_e('Commande', 'chassesautresor-com'); ?>">
            <?php the_content(); ?>
            <ul class="pass-page__trust">
                <li><?php esc_html_e('Paiement sécurisé par Stripe', 'chassesautresor-com'); ?></li>
                <?php if ($pass_opening !== '') : ?>
                    <li>
                        <?php
                        esc_html_e(
                            'Remboursé sur demande pendant 14 jours, tant que la chasse n’est pas ouverte',
                            'chassesautresor-com'
                        );
                        ?>
                    </li>
                <?php endif; ?>
            </ul>
        </section>
    </div>
</div>
