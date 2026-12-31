<?php
/**
 * Order confirmation. A pass gets its own screen, other orders keep the WooCommerce one.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @version 11.2.0
 *
 * @var WC_Order|false $order
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Discord\DiscordPassInvite;
use ChassesAuTresor\Core\Discord\DiscordTeamCard;
use ChassesAuTresor\Core\Passes\PassOrderHandler;
use ChassesAuTresor\Core\Passes\PassPurchaseHandler;
use ChassesAuTresor\Core\Passes\PassTeamBridge;

$pass_hunts = $order instanceof WC_Order && class_exists(PassOrderHandler::class)
    ? PassOrderHandler::huntIds($order)
    : [];
if ($pass_hunts === []) {
    include WC()->plugin_path() . '/templates/checkout/thankyou.php';

    return;
}

$pass_hunt_id = $pass_hunts[0];
$pass_seats   = PassOrderHandler::seatsByHunt($order)[$pass_hunt_id];
$pass_opening = cat_hunt_opening_label($pass_hunt_id);
$pass_paid    = $order->is_paid();
$pass_failed  = $order->has_status(['failed', 'cancelled', 'refunded']);
$pass_closed  = function_exists('cat_is_showcase_visitor') && cat_is_showcase_visitor();

$pass_team    = $pass_paid && !$pass_failed && $pass_seats > 1 ? PassTeamBridge::forOrder($order) : null;

if ($pass_failed) {
    $pass_title = __('Votre pass n’est pas actif', 'chassesautresor-com');
    $pass_text  = $order->has_status('failed')
        ? __('Le paiement a été refusé. Rien n’a été débité, vous pouvez réessayer.', 'chassesautresor-com')
        : __('Cette commande a été annulée ou remboursée.', 'chassesautresor-com');
} elseif (!$pass_paid) {
    $pass_title = __('Paiement en cours de confirmation', 'chassesautresor-com');
    $pass_text  = __('Votre pass sera activé dès que le paiement sera confirmé.', 'chassesautresor-com');
} elseif ($pass_team !== null) {
    $pass_title = __('Votre équipe est prête !', 'chassesautresor-com');
    $pass_text  = __('Il ne reste qu’à inviter vos coéquipiers : envoyez-leur ce lien.', 'chassesautresor-com');
} elseif ($pass_opening !== '') {
    $pass_title = __('Votre place est prise !', 'chassesautresor-com');
    $pass_text  = sprintf(
        /* translators: %s: opening date and time of the hunt. */
        __('Rendez-vous le %s : les énigmes s’ouvriront sur votre compte.', 'chassesautresor-com'),
        $pass_opening
    );
} else {
    $pass_title = __('À vous de jouer !', 'chassesautresor-com');
    $pass_text  = __('Votre pass est actif et la chasse est ouverte.', 'chassesautresor-com');
}

// The thank-you hooks still run for the payment methods, without the order table.
remove_action('woocommerce_thankyou', 'woocommerce_order_details_table', 10);
do_action('woocommerce_before_thankyou', $order->get_id());
?>
<div class="pass-page pass-page--done">
    <div class="pass-page__columns">
        <aside class="pass-page__ticket">
            <?php
            get_template_part('template-parts/pass/ticket', null, [
                'hunt_id' => $pass_hunt_id,
                'holder'  => ($pass_user = $order->get_user()) ? $pass_user->display_name : '',
                'seats'   => $pass_seats,
                'team'    => $pass_team['name'] ?? '',
                'stamp'   => $pass_paid
                    ? ($pass_opening !== ''
                        ? __('Réservé', 'chassesautresor-com')
                        : __('Actif', 'chassesautresor-com'))
                    : '',
            ]);
            ?>
        </aside>
        <section class="pass-page__panel">
            <header class="pass-page__header">
                <h1><?php echo esc_html($pass_title); ?></h1>
                <p><?php echo esc_html($pass_text); ?></p>
            </header>
            <?php if ($pass_team !== null) : ?>
                <div class="pass-invite">
                    <label for="pass-invite-link"><?php
                        echo esc_html(sprintf(
                            /* translators: %d: number of seats left. */
                            _n('%d place à offrir', '%d places à offrir', $pass_team['left'], 'chassesautresor-com'),
                            $pass_team['left']
                        ));
                    ?></label>
                    <div class="pass-invite__row">
                        <input
                            id="pass-invite-link"
                            type="text"
                            readonly
                            value="<?php echo esc_attr($pass_team['url']); ?>"
                        >
                        <button type="button" data-pass-copy="<?php esc_attr_e('Copié', 'chassesautresor-com'); ?>">
                            <?php esc_html_e('Copier', 'chassesautresor-com'); ?>
                        </button>
                    </div>
                    <p><?php
                        esc_html_e(
                            'Vous retrouverez ce lien dans votre espace équipe.',
                            'chassesautresor-com'
                        );
                    ?></p>
                </div>
                <script>
                document.querySelector('[data-pass-copy]').addEventListener('click', function () {
                    var button = this, field = document.getElementById('pass-invite-link'), label = button.textContent;
                    field.select();
                    navigator.clipboard.writeText(field.value).then(function () {
                        button.textContent = button.getAttribute('data-pass-copy');
                        window.setTimeout(function () { button.textContent = label; }, 1600);
                    });
                });
                </script>
                <?php
                if (class_exists(DiscordTeamCard::class) && (int) $order->get_user_id() === get_current_user_id()) {
                    echo DiscordTeamCard::html(get_current_user_id());
                }
                ?>
            <?php elseif (
                $pass_paid
                && !$pass_failed
                && class_exists(DiscordPassInvite::class)
                && (int) $order->get_user_id() === get_current_user_id()
            ) : ?>
                <?php echo DiscordPassInvite::card(get_current_user_id()); ?>
            <?php endif; ?>
            <p class="pass-page__actions">
                <?php if ($pass_team !== null) : ?>
                    <a class="pass-button" href="<?php echo esc_url(home_url('/equipe/')); ?>">
                        <?php esc_html_e('Ouvrir mon espace équipe', 'chassesautresor-com'); ?>
                    </a>
                <?php elseif ($pass_failed) : ?>
                    <a class="pass-button" href="<?php echo esc_url(PassPurchaseHandler::url($pass_hunt_id, $pass_seats > 1)); ?>">
                        <?php esc_html_e('Reprendre l’achat', 'chassesautresor-com'); ?>
                    </a>
                <?php elseif ($pass_closed) : ?>
                    <a class="pass-button" href="<?php echo esc_url(home_url('/')); ?>">
                        <?php esc_html_e('Retour à l’accueil', 'chassesautresor-com'); ?>
                    </a>
                <?php else : ?>
                    <a class="pass-button" href="<?php echo esc_url((string) get_permalink($pass_hunt_id)); ?>">
                        <?php esc_html_e('Voir la chasse', 'chassesautresor-com'); ?>
                    </a>
                <?php endif; ?>
            </p>
            <dl class="pass-receipt">
                <div>
                    <dt><?php esc_html_e('Commande', 'chassesautresor-com'); ?></dt>
                    <dd><?php echo esc_html('n° ' . $order->get_order_number()); ?></dd>
                </div>
                <div>
                    <dt><?php esc_html_e('Date', 'chassesautresor-com'); ?></dt>
                    <dd><?php echo esc_html(wc_format_datetime($order->get_date_created(), 'j F Y')); ?></dd>
                </div>
                <div>
                    <dt>
                        <?php
                        $pass_paid
                            ? esc_html_e('Payé', 'chassesautresor-com')
                            : esc_html_e('Montant', 'chassesautresor-com');
                        ?>
                    </dt>
                    <dd><?php echo wp_kses_post($order->get_formatted_order_total()); ?></dd>
                </div>
                <div>
                    <dt><?php esc_html_e('Moyen de paiement', 'chassesautresor-com'); ?></dt>
                    <dd><?php echo esc_html($order->get_payment_method_title()); ?></dd>
                </div>
            </dl>
            <?php if ($pass_paid) : ?>
                <p class="pass-page__note">
                    <?php
                    printf(
                        /* translators: %s: email address of the buyer. */
                        esc_html__('Une confirmation part vers %s.', 'chassesautresor-com'),
                        '<strong>' . esc_html($order->get_billing_email()) . '</strong>'
                    );
                    ?>
                    <a href="<?php echo esc_url(wc_get_account_endpoint_url('dashboard')); ?>">
                        <?php esc_html_e('Retrouver cet achat dans mon profil', 'chassesautresor-com'); ?>
                    </a>
                </p>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php
do_action('woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id());
do_action('woocommerce_thankyou', $order->get_id());
