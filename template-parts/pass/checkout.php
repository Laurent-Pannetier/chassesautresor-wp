<?php
/**
 * Checkout of a pass: the ticket on one side, the order form on the other.
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Passes\PassCheckoutScreen;
use ChassesAuTresor\Core\Passes\PassProduct;
use ChassesAuTresor\Core\Passes\PassPurchaseHandler;
use ChassesAuTresor\Core\Passes\PassSettings;
use ChassesAuTresor\Core\Passes\PassTeamBridge;

$pass_hunt_id = PassCheckoutScreen::cartHuntId();
$pass_product = PassCheckoutScreen::cartPass();
$pass_seats   = PassProduct::seats($pass_product);
$pass_is_team = $pass_seats > 1;
$pass_offers  = cat_team_pass_is_sold() ? array_filter([
    PassProduct::find(PassSettings::get()['product_id']),
    PassProduct::find(PassSettings::get()['team_product_id']),
]) : [];
$pass_simple  = PassProduct::find(PassSettings::get()['product_id']);
$pass_per_seat = $pass_is_team ? PassProduct::seatPriceLabel($pass_product, $pass_simple) : '';
$pass_saving  = $pass_per_seat === '' ? '' : sprintf(
    /* translators: 1: price per player in a full team, 2: number of players, 3: price of a simple pass. */
    __('%1$s par joueur à %2$d, au lieu de %3$s', 'chassesautresor-com'),
    $pass_per_seat,
    $pass_seats,
    PassProduct::priceLabel($pass_simple)
);
$pass_opening = cat_hunt_opening_label($pass_hunt_id);
?>
<div class="pass-page">
    <header class="pass-page__header">
        <h1><?php
            $pass_is_team
                ? esc_html_e('Prendre le pass de mon équipe', 'chassesautresor-com')
                : esc_html_e('Prendre mon pass', 'chassesautresor-com');
        ?></h1>
        <p><?php
            $pass_is_team
                ? esc_html_e(
                    'Un seul paiement pour tous. Vous invitez vos coéquipiers ensuite, avec un lien.',
                    'chassesautresor-com'
                )
                : esc_html_e('Un seul paiement. Aucun achat pendant la chasse.', 'chassesautresor-com');
        ?></p>
        <?php if (count($pass_offers) > 1) : ?>
            <nav class="pass-offers" aria-label="<?php esc_attr_e('Choix du pass', 'chassesautresor-com'); ?>">
                <?php foreach ($pass_offers as $offer) : ?>
                    <?php $offer_seats = PassProduct::seats($offer); ?>
                    <a
                        href="<?php echo esc_url(PassPurchaseHandler::url($pass_hunt_id, $offer_seats > 1)); ?>"
                        <?php echo $offer_seats === $pass_seats ? 'aria-current="true"' : ''; ?>
                    >
                        <strong><?php
                            echo esc_html($offer_seats > 1
                                /* translators: %d: number of players. */
                                ? sprintf(__('Mon équipe, %d joueurs', 'chassesautresor-com'), $offer_seats)
                                : __('Moi seul', 'chassesautresor-com'));
                        ?></strong>
                        <span><?php echo esc_html(PassProduct::priceLabel($offer)); ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </header>
    <div class="pass-page__columns">
        <aside class="pass-page__ticket">
            <?php
            get_template_part('template-parts/pass/ticket', null, [
                'hunt_id' => $pass_hunt_id,
                'holder'  => wp_get_current_user()->display_name,
                'price'   => $pass_product ? PassProduct::priceLabel($pass_product) : '',
                'saving'  => $pass_saving,
                'seats'   => $pass_seats,
                'team'    => $pass_is_team ? PassTeamBridge::ledTeamName((int) get_current_user_id()) : '',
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
