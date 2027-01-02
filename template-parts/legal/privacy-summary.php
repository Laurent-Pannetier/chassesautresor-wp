<?php
defined( 'ABSPATH' ) || exit;

$cards = [
    [
        __('Vous visitez', 'chassesautresor-com'),
        __('Trois petits cookies : langue, affichage, session. Les visites sont comptées sans cookie. L’empreinte qui évite de vous compter deux fois est effacée le lendemain.', 'chassesautresor-com'),
    ],
    [
        __('Vous jouez', 'chassesautresor-com'),
        __('Votre pseudo, votre e-mail et votre progression. Avec chaque réponse à une énigme, l’adresse IP et le navigateur, gardés 12 mois contre la triche. Si vous reliez Discord, votre identifiant et votre pseudo Discord, jusqu’à ce que vous le déliiez : ils servent à vous ouvrir les salons du serveur. Le salon de votre équipe porte son nom ; les créateurs de la chasse peuvent le lire.', 'chassesautresor-com'),
    ],
    [
        __('Vous achetez', 'chassesautresor-com'),
        __('Le nécessaire pour votre commande et la comptabilité, que la loi impose de garder. Votre carte est traitée par Stripe : nous n’en voyons jamais le numéro complet.', 'chassesautresor-com'),
    ],
];
$session = __('Jusqu’à la fermeture du navigateur', 'chassesautresor-com');
$cookies = [
    [__('Langue', 'chassesautresor-com'), __('Afficher le site dans votre langue.', 'chassesautresor-com'), __('1 mois', 'chassesautresor-com')],
    [__('Jour ou nuit', 'chassesautresor-com'), __('Garder le mode d’affichage, clair ou sombre.', 'chassesautresor-com'), __('1 an', 'chassesautresor-com')],
    [__('Session', 'chassesautresor-com'), __('Vous montrer un message au bon moment, par exemple une confirmation.', 'chassesautresor-com'), $session],
    [__('Connexion', 'chassesautresor-com'), __('Vous garder connecté à votre compte. Avec Google ou Discord, un cookie de plus sécurise l’aller-retour pendant 10 minutes.', 'chassesautresor-com'), __('14 jours au plus', 'chassesautresor-com')],
    [__('Lecture', 'chassesautresor-com'), __('Retrouver la case où vous en étiez dans la BD.', 'chassesautresor-com'), $session],
    [__('Commande', 'chassesautresor-com'), __('Suivre votre achat jusqu’au bout. Sur la page de paiement, un contrôle anti-robot en ajoute un pendant 30 minutes.', 'chassesautresor-com'), __('7 jours au plus', 'chassesautresor-com')],
];
if (class_exists(\ChassesAuTresor\Core\Demo\DemoHunt::class) && \ChassesAuTresor\Core\Demo\DemoHunt::isPublic()) {
    $cookies[] = [__('Énigme de démo', 'chassesautresor-com'), __('Garder votre partie en mémoire si vous jouez sans compte. Le site additionne aussi les parties commencées, les premières énigmes trouvées et les comptes créés ensuite : des totaux, sans savoir qui.', 'chassesautresor-com'), __('30 jours', 'chassesautresor-com')];
}
?>
<section class="legal__intro">
    <p class="legal__claim"><?php esc_html_e('Quelques cookies utiles, et c’est tout.', 'chassesautresor-com'); ?></p>
    <p class="legal__minimum"><?php esc_html_e('Le strict minimum, donc pas de bandeau à accepter.', 'chassesautresor-com'); ?></p>
    <p class="legal__lead"><?php esc_html_e('Ils font marcher le site. Aucun ne sert à la publicité, ni à étudier vos visites. Et vos données ne sont pas vendues.', 'chassesautresor-com'); ?></p>
    <div class="legal__cards">
        <?php foreach ($cards as [$title, $body]) : ?>
            <div class="legal__card">
                <h3><?php echo esc_html($title); ?></h3>
                <p><?php echo esc_html($body); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<section class="legal__cookies" id="cookies">
    <h2><?php esc_html_e('Nos cookies, un par un', 'chassesautresor-com'); ?></h2>
    <dl>
        <?php foreach ($cookies as [$name, $use, $time]) : ?>
            <div>
                <dt><?php echo esc_html($name); ?></dt>
                <dd><?php echo esc_html($use); ?></dd>
                <dd class="legal__time"><?php echo esc_html($time); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <p class="legal__note"><?php esc_html_e('Votre navigateur retient aussi quelques détails de jeu, comme une réponse en cours d’écriture. Cette mémoire reste sur votre appareil.', 'chassesautresor-com'); ?></p>
    <p class="legal__wink"><?php esc_html_e('On n’a pas réussi à faire moins. :)', 'chassesautresor-com'); ?></p>
</section>
