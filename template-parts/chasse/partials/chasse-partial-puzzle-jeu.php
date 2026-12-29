<?php

/**
 * Hunt puzzle under the summary: a sealed shield, opened by the first won piece.
 * Whoever runs the hunt also gets a simulator.
 * Args : chasse_id.
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Content\HuntPuzzleLibrary;
use ChassesAuTresor\Core\Progress\PuzzleGame;
use ChassesAuTresor\Core\Progress\PuzzleSaveAjaxHandler;

$chasse_id = (int) ($args['chasse_id'] ?? 0);
if ($chasse_id <= 0 || !is_user_logged_in() || !class_exists(PuzzleGame::class)) {
    return;
}

global $wpdb;
$puzzle_jeu = new PuzzleGame($wpdb);
$puzzle_vue = $puzzle_jeu->view(get_current_user_id(), $chasse_id);
if ($puzzle_vue === null) {
    if (!$puzzle_jeu->isActive($chasse_id)) {
        return;
    }
    if ($puzzle_jeu->canSimulate($chasse_id)) {
        echo '<p class="puzzle__attente">' . esc_html__(
            'Puzzle : attribue les 80 pièces dans les Paramètres de la chasse pour pouvoir l’essayer ici.',
            'chassesautresor-com'
        ) . '</p>';
        return;
    }
    if ((new HuntPuzzleLibrary())->pieces() === []) {
        return;
    }
    // Nothing won yet: the browser only learns that a shield is waiting.
    $puzzle_vue = ['pieces' => [], 'token' => '0:0', 'state' => [], 'sources' => [], 'places' => []];
}

$sources = $puzzle_vue['sources'];
$volet = '/assets/images/roue-volet.webp';
$donnees = [
    'hunt' => $chasse_id,
    'user' => get_current_user_id(),
    'url' => wp_make_link_relative(admin_url('admin-ajax.php')),
    'action' => PuzzleSaveAjaxHandler::ACTION,
    'nonce' => wp_create_nonce(PuzzleSaveAjaxHandler::ACTION),
    'token' => $puzzle_vue['token'],
    'state' => $puzzle_vue['state'],
    'pieces' => $puzzle_vue['pieces'],
    'iron' => get_stylesheet_directory_uri() . $volet . '?v=' . filemtime(get_stylesheet_directory() . $volet),
    'emblem' => $puzzle_vue['emblem'] ?? '',
    'places' => $puzzle_vue['places'],
    'sources' => array_map(static fn (array $source): array => ['pieces' => $source['pieces']], $sources),
    'text' => [
        'save' => __('Sauvegarder', 'chassesautresor-com'),
        'saved' => __('Sauvegardé', 'chassesautresor-com'),
        'sending' => __('Envoi…', 'chassesautresor-com'),
        'retry' => __('Réessayer', 'chassesautresor-com'),
        'offline' => __('Pas de connexion, réessayer', 'chassesautresor-com'),
        'expired' => __('Échec : recharge la page', 'chassesautresor-com'),
        'enterFull' => __('Plein écran', 'chassesautresor-com'),
        'leaveFull' => __('Quitter le plein écran', 'chassesautresor-com'),
    ],
];

$script = '/assets/js/puzzle-jeu.js';
wp_enqueue_script(
    'puzzle-jeu',
    get_stylesheet_directory_uri() . $script,
    [],
    (string) filemtime(get_stylesheet_directory() . $script),
    true
);
?>
<section class="puzzle" data-puzzle aria-label="<?php esc_attr_e('Puzzle', 'chassesautresor-com'); ?>">
    <script type="application/json" data-puzzle-donnees><?php
        echo wp_json_encode($donnees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    ?></script>
    <div class="puzzle__jeu<?= $puzzle_vue['pieces'] === [] ? ' puzzle__jeu--scelle' : ''; ?>" data-puzzle-jeu>
        <canvas aria-label="<?php esc_attr_e('Puzzle à assembler', 'chassesautresor-com'); ?>"></canvas>
        <button type="button" class="puzzle__sceau" data-puzzle-sceau
            <?= $puzzle_vue['pieces'] === [] ? '' : 'hidden'; ?>>
            <span><?php esc_html_e('Trouve une énigme pour l’ouvrir', 'chassesautresor-com'); ?></span>
        </button>
        <div class="puzzle__outils">
            <button type="button" class="puzzle__sauver" data-puzzle-sauver aria-disabled="true">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M7 19h10a4.5 4.5 0 0 0 .8-8.93A6 6 0 0 0 6.3 11.04 4 4 0 0 0 7 19z"/>
                    <path data-puzzle-etat d=""/>
                </svg>
                <span role="status"></span>
            </button>
            <button type="button" data-puzzle-info aria-expanded="false"
                title="<?php esc_attr_e('Comment jouer', 'chassesautresor-com'); ?>"
                aria-label="<?php esc_attr_e('Comment jouer', 'chassesautresor-com'); ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/>
                    <path d="M9.5 9.5a2.5 2.5 0 1 1 3.7 2.2c-.8.4-1.2.9-1.2 1.8M12 16.7v.01"/></svg>
            </button>
            <button type="button" data-puzzle-ecran
                title="<?php esc_attr_e('Plein écran', 'chassesautresor-com'); ?>"
                aria-label="<?php esc_attr_e('Plein écran', 'chassesautresor-com'); ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5"/></svg>
            </button>
        </div>
        <div class="puzzle__aide" data-puzzle-aide hidden>
            <p>
                <svg viewBox="0 0 44 36" aria-hidden="true"><rect x="13" y="9" width="18" height="18" rx="2"/>
                    <path d="M37 21a16 16 0 0 1-27 7M7 15a16 16 0 0 1 27-7M10 34v-6h6M34 2v6h-6"/></svg>
                <span data-puzzle-tactile="1">
                    <?php esc_html_e('Touche une pièce pour la tourner.', 'chassesautresor-com'); ?>
                </span>
                <span data-puzzle-tactile="0">
                    <?php esc_html_e('Clique sur une pièce pour la tourner.', 'chassesautresor-com'); ?>
                </span>
            </p>
            <p>
                <svg viewBox="0 0 44 36" aria-hidden="true"><rect x="3" y="10" width="16" height="16" rx="2"/>
                    <path d="M24 18h16M34 12l6 6-6 6"/></svg>
                <span><?php esc_html_e('Glisse-la pour la déplacer.', 'chassesautresor-com'); ?></span>
            </p>
            <p>
                <svg viewBox="0 0 44 36" aria-hidden="true">
                    <path d="M4 9h15v5a4 4 0 1 1 0 8v5H4zM40 9H25v5a4 4 0 1 1 0 8v5h15z"/></svg>
                <span>
                    <?php esc_html_e(
                        'Approche deux voisines, dans le bon sens : elles s’accrochent.',
                        'chassesautresor-com'
                    ); ?>
                </span>
            </p>
            <p>
                <svg viewBox="0 0 44 36" aria-hidden="true"><circle cx="19" cy="15" r="10"/>
                    <path d="M27 23l9 9M15 15h8M19 11v8"/></svg>
                <span data-puzzle-tactile="1">
                    <?php esc_html_e('En plein écran, écarte deux doigts pour zoomer.', 'chassesautresor-com'); ?>
                </span>
                <span data-puzzle-tactile="0">
                    <?php esc_html_e('En plein écran, la molette sert à zoomer.', 'chassesautresor-com'); ?>
                </span>
            </p>
            <button type="button" data-puzzle-revoir>
                <?php esc_html_e('Revoir la démonstration', 'chassesautresor-com'); ?>
            </button>
        </div>
        <svg class="puzzle__main" data-puzzle-main viewBox="0 0 44 52" aria-hidden="true">
            <path d="M15 25V8a4 4 0 0 1 8 0v13l11 2.500a6 6 0 0 1 4.600 6.500L37 40a9 9 0 0 1-9 8h-6a10 10 0 0
                1-8-4L4.500 32a3.800 3.800 0 0 1 5.700-5z"/>
        </svg>
        <p class="puzzle__conseil" data-puzzle-conseil hidden>
            <span data-puzzle-tactile="1">
                <?php esc_html_e(
                    'Touche une pièce pour la tourner, glisse-la pour la placer',
                    'chassesautresor-com'
                ); ?>
            </span>
            <span data-puzzle-tactile="0">
                <?php esc_html_e(
                    'Clique sur une pièce pour la tourner, glisse-la pour la placer',
                    'chassesautresor-com'
                ); ?>
            </span>
        </p>
        <div class="puzzle__conflit" data-puzzle-conflit role="alertdialog" hidden
            aria-label="<?php esc_attr_e('Deux versions du puzzle', 'chassesautresor-com'); ?>">
            <p>
                <?php esc_html_e(
                    'Ton puzzle a aussi été sauvegardé ailleurs. Lequel veux-tu garder ?',
                    'chassesautresor-com'
                ); ?>
            </p>
            <button type="button" data-puzzle-garder>
                <?php esc_html_e('Celui de cet écran', 'chassesautresor-com'); ?>
            </button>
            <button type="button" data-puzzle-autre>
                <?php esc_html_e('Celui de l’autre écran', 'chassesautresor-com'); ?>
            </button>
        </div>
    </div>
    <?php if ($sources !== []) : ?>
        <?php
        $proprietaires = [];
        foreach ($sources as $rang => $source) {
            $proprietaires += array_fill_keys($source['pieces'], $rang);
        }
        $teinte = static fn (int $rang): string => (string) round($rang * 137.5) . 'deg';
        ?>
        <details class="puzzle__simulateur">
            <summary><?php esc_html_e('Simulateur', 'chassesautresor-com'); ?></summary>
            <p>
                <?php esc_html_e(
                    'Visible seulement par l’organisation. Coche une énigme pour recevoir ses pièces.',
                    'chassesautresor-com'
                ); ?>
            </p>
            <div class="puzzle__commandes">
                <button type="button" data-puzzle-tout>
                    <?php esc_html_e('Tout donner', 'chassesautresor-com'); ?>
                </button>
                <button type="button" data-puzzle-vider>
                    <?php esc_html_e('Tout retirer', 'chassesautresor-com'); ?>
                </button>
                <button type="button" data-puzzle-melanger>
                    <?php esc_html_e('Tout mélanger', 'chassesautresor-com'); ?>
                </button>
                <button type="button" data-puzzle-assembler>
                    <?php esc_html_e('Assembler', 'chassesautresor-com'); ?>
                </button>
                <button type="button" data-puzzle-qui aria-pressed="false">
                    <?php esc_html_e('Qui donne quoi', 'chassesautresor-com'); ?>
                </button>
            </div>
            <div class="puzzle__carte" data-puzzle-carte hidden>
                <?php $places = $puzzle_vue['places']; ?>
                <?php asort($places); ?>
                <?php foreach (array_keys($places) as $piece_id) : ?>
                    <?php $rang = $proprietaires[$piece_id] ?? 0; ?>
                    <span style="--teinte: <?= esc_attr($teinte($rang)); ?>">
                        <?= esc_html((string) ($rang + 1)); ?>
                    </span>
                <?php endforeach; ?>
            </div>
            <ol class="puzzle__sources">
                <?php foreach ($sources as $rang => $source) : ?>
                    <?php if ($source['heading'] !== '') : ?>
                        <li class="puzzle__source--titre"><?= esc_html($source['heading']); ?></li>
                    <?php endif; ?>
                    <li class="<?= $source['step'] ? 'puzzle__source--etape' : ''; ?>">
                        <label>
                            <input type="checkbox" data-puzzle-source="<?= esc_attr((string) $rang); ?>"
                                value="<?= esc_attr((string) $source['id']); ?>">
                            <i style="--teinte: <?= esc_attr($teinte($rang)); ?>">
                                <?= esc_html((string) ($rang + 1)); ?>
                            </i>
                            <span><?= esc_html($source['title']); ?></span>
                            <b><?= esc_html((string) count($source['pieces'])); ?></b>
                        </label>
                    </li>
                <?php endforeach; ?>
            </ol>
        </details>
    <?php endif; ?>
</section>
