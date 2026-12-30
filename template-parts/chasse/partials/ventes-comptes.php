<?php
/**
 * Accounts of the hunt: sharing, quarterly statements, expenses.
 *
 * Args: report (SalesReport), keeper (bool, may write).
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

use ChassesAuTresor\Core\Sales\SalesDownloads;
use ChassesAuTresor\Core\Sales\SalesLedger;
use ChassesAuTresor\Core\Sales\SalesReport;

$report = $args['report'] ?? null;
if (!$report instanceof SalesReport) {
    return;
}

$keeper   = !empty($args['keeper']);
$now      = $report->current();
$covered  = $now['shared'] >= 0;
$percent  = $now['total_expenses'] > 0
    ? max(0, min(100, (int) floor($now['total_net'] / $now['total_expenses'] * 100)))
    : ($covered ? 100 : 0);
$paid     = $report->paid();
$closable = SalesLedger::closable($report->quarters);
$payable  = $report->payable();
$declare  = $keeper ? $report->toDeclare() : null;
$steps    = [
    [__('Encaissé, remboursements retirés', 'chassesautresor-com'), '', $report->total('collected'), false],
    [__('Frais Stripe', 'chassesautresor-com'), __('montants réels', 'chassesautresor-com'), -$report->total('fees'), false],
    [__('Cotisations sociales', 'chassesautresor-com'), cat_sales_rate($report->rate), -$report->total('contributions'), false],
    [__('Net des ventes', 'chassesautresor-com'), '', $now['total_net'], true],
    [__('Lot de la chasse', 'chassesautresor-com'), '', -$report->prizeCents(), false],
    [
        __('Autres frais avancés', 'chassesautresor-com'),
        '',
        $report->prizeCents() - $now['total_expenses'],
        false,
    ],
    [
        $covered ? __('À partager', 'chassesautresor-com') : __('Encore à couvrir', 'chassesautresor-com'),
        '',
        abs($now['shared']),
        true,
    ],
];
?>
<section class="ventes-bloc">
    <h3><?php esc_html_e('Partage depuis le début', 'chassesautresor-com'); ?></h3>
    <div class="ventes-partage">
        <dl class="ventes-calcul">
            <?php foreach ($steps as [$label, $hint, $cents, $strong]) : ?>
                <div<?php echo $strong ? ' class="ventes-calcul__total"' : ''; ?>>
                    <dt>
                        <?php echo esc_html($label); ?>
                        <?php if ($hint !== '') : ?><small><?php echo esc_html($hint); ?></small><?php endif; ?>
                    </dt>
                    <dd><?php echo esc_html(cat_sales_money($cents)); ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <div>
            <p class="ventes-partage__etat">
                <?php
                echo esc_html($covered
                    ? __('Les frais sont couverts', 'chassesautresor-com')
                    /* translators: %d: percentage. */
                    : sprintf(__('Frais couverts à %d %%', 'chassesautresor-com'), $percent));
                ?>
            </p>
            <div class="ventes-jauge" aria-hidden="true"><i style="width:<?php echo esc_attr((string) $percent); ?>%"></i></div>
            <p class="ventes-aide">
                <?php
                echo esc_html($covered
                    ? __('Le reste se partage à parts égales.', 'chassesautresor-com')
                    : sprintf(
                        /* translators: %s: amount. */
                        __('Il manque %s. Le partage commence ensuite.', 'chassesautresor-com'),
                        cat_sales_money(-$now['shared'])
                    ));
                ?>
            </p>
            <div class="ventes-parts">
                <div>
                    <p>Laurent</p>
                    <p class="ventes-parts__montant">
                        <?php echo esc_html(cat_sales_money(max(0, $now['shared']) - $now['total_share'])); ?>
                    </p>
                    <p class="ventes-aide"><?php esc_html_e('après remboursement de ses frais', 'chassesautresor-com'); ?></p>
                </div>
                <div>
                    <p>Zemav</p>
                    <p class="ventes-parts__montant"><?php echo esc_html(cat_sales_money($now['total_share'])); ?></p>
                    <p class="ventes-aide">
                        <?php
                        /* translators: %s: amount. */
                        echo esc_html(sprintf(__('déjà versé : %s', 'chassesautresor-com'), cat_sales_money($paid)));
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="ventes-bloc">
    <h3><?php esc_html_e('Relevés trimestriels', 'chassesautresor-com'); ?></h3>
    <div class="ventes-cadre">
        <table class="ventes-table">
            <thead>
                <tr>
                    <th scope="col"><?php esc_html_e('Trimestre', 'chassesautresor-com'); ?></th>
                    <th scope="col" class="ventes-nombre"><?php esc_html_e('Encaissé', 'chassesautresor-com'); ?></th>
                    <th scope="col" class="ventes-nombre"><?php esc_html_e('Net', 'chassesautresor-com'); ?></th>
                    <th scope="col" class="ventes-nombre"><?php esc_html_e('Part de Zemav', 'chassesautresor-com'); ?></th>
                    <th scope="col"><?php esc_html_e('État', 'chassesautresor-com'); ?></th>
                    <th scope="col"><?php esc_html_e('Télécharger', 'chassesautresor-com'); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (array_reverse($report->quarters, true) as $code => $quarter) : ?>
                <?php $statement = $report->statements[$code] ?? null; ?>
                <tr>
                    <td><strong><?php echo esc_html(cat_sales_quarter_label($code)); ?></strong></td>
                    <?php foreach ([
                        'collected' => __('Encaissé', 'chassesautresor-com'),
                        'net'       => __('Net', 'chassesautresor-com'),
                        'share'     => __('Part de Zemav', 'chassesautresor-com'),
                    ] as $field => $label) : ?>
                        <td class="ventes-nombre" data-label="<?php echo esc_attr($label); ?>">
                            <?php echo esc_html(cat_sales_money($quarter[$field])); ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <?php if ($statement !== null && $statement['paid_on'] !== '') : ?>
                            <span class="ventes-etat ventes-etat--fait"><?php esc_html_e('Versé', 'chassesautresor-com'); ?></span>
                            <span class="ventes-aide">
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: 1: amount, 2: date. */
                                    __('%1$s le %2$s', 'chassesautresor-com'),
                                    cat_sales_money($statement['paid_cents']),
                                    cat_sales_date($statement['paid_on'])
                                ));
                                ?>
                            </span>
                        <?php elseif ($statement !== null) : ?>
                            <span class="ventes-etat ventes-etat--fait"><?php esc_html_e('Arrêté', 'chassesautresor-com'); ?></span>
                            <span class="ventes-aide">
                                <?php
                                echo esc_html(sprintf(
                                    /* translators: %s: date. */
                                    __('le %s', 'chassesautresor-com'),
                                    cat_sales_date(get_date_from_gmt($statement['closed_at'], 'Y-m-d'))
                                ));
                                ?>
                            </span>
                            <?php if ($code === $payable) : ?>
                                <span class="ventes-du">
                                    <?php
                                    echo esc_html(sprintf(
                                        /* translators: %s: amount. */
                                        __('À verser : %s', 'chassesautresor-com'),
                                        cat_sales_money($quarter['due'])
                                    ));
                                    ?>
                                </span>
                                <?php if ($keeper) : ?>
                                    <form class="ventes-form ventes-form--ligne" data-ventes-tache="verser">
                                        <input type="hidden" name="code" value="<?php echo esc_attr($code); ?>">
                                        <label>
                                            <?php esc_html_e('Versé le', 'chassesautresor-com'); ?>
                                            <input
                                                type="date"
                                                name="date"
                                                value="<?php echo esc_attr($report->today); ?>"
                                                max="<?php echo esc_attr($report->today); ?>"
                                                required
                                            >
                                        </label>
                                        <button type="submit" class="ventes-bouton">
                                            <?php esc_html_e('Noter le versement', 'chassesautresor-com'); ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php elseif ($quarter['due'] > 0) : ?>
                                <span class="ventes-aide">
                                    <?php esc_html_e('Montant repris dans le relevé suivant', 'chassesautresor-com'); ?>
                                </span>
                            <?php endif; ?>
                        <?php elseif ($keeper && $code === $closable) : ?>
                            <button
                                type="button"
                                class="ventes-bouton"
                                data-ventes-tache="arreter"
                                data-code="<?php echo esc_attr($code); ?>"
                                data-confirm="<?php echo esc_attr(sprintf(
                                    /* translators: %s: quarter. */
                                    __(
                                        'Arrêter le relevé du %s ? Il ne pourra plus être modifié. '
                                        . 'Vérifiez d’abord la valeur du lot et les autres frais.',
                                        'chassesautresor-com'
                                    ),
                                    cat_sales_quarter_label($code)
                                )); ?>"
                            ><?php esc_html_e('Arrêter le relevé', 'chassesautresor-com'); ?></button>
                        <?php else : ?>
                            <span class="ventes-etat">
                                <?php
                                echo esc_html($quarter['ended']
                                    ? __('À arrêter', 'chassesautresor-com')
                                    : __('En cours', 'chassesautresor-com'));
                                ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a class="ventes-lien" href="<?php echo esc_url(SalesDownloads::url($report->huntId, 'pdf', $code)); ?>">
                            <?php
                            echo esc_html($statement !== null
                                ? __('Relevé PDF', 'chassesautresor-com')
                                : __('PDF provisoire', 'chassesautresor-com'));
                            ?>
                        </a>
                        <a class="ventes-lien" href="<?php echo esc_url(SalesDownloads::url($report->huntId, 'tableur', $code)); ?>">
                            <?php esc_html_e('Tableur', 'chassesautresor-com'); ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="ventes-note">
        <?php
        esc_html_e(
            'Un relevé arrêté ne change plus. Un remboursement ou une correction qui arrive ensuite compte dans le trimestre suivant.',
            'chassesautresor-com'
        );
        if ($report->trials > 0) {
            echo ' ' . esc_html(sprintf(
                /* translators: %d: number of trial purchases. */
                __('Achats d’essai non comptés : %d.', 'chassesautresor-com'),
                $report->trials
            ));
        }
        ?>
    </p>
</section>

<section class="ventes-bloc">
    <h3><?php esc_html_e('Frais avancés par Laurent', 'chassesautresor-com'); ?></h3>
    <?php if ($keeper) : ?>
        <details class="ventes-ajout">
            <summary class="ventes-bouton ventes-bouton--ajout"><?php esc_html_e('Ajouter un frais', 'chassesautresor-com'); ?></summary>
            <form class="ventes-form" data-ventes-tache="frais">
                <label>
                    <?php esc_html_e('Date', 'chassesautresor-com'); ?>
                    <input
                        type="date"
                        name="date"
                        value="<?php echo esc_attr($report->today); ?>"
                        max="<?php echo esc_attr($report->today); ?>"
                        required
                    >
                </label>
                <label class="ventes-form__large">
                    <?php esc_html_e('Frais', 'chassesautresor-com'); ?>
                    <input type="text" name="libelle" maxlength="80" required>
                </label>
                <label>
                    <?php esc_html_e('Montant en euros', 'chassesautresor-com'); ?>
                    <input type="text" name="montant" inputmode="decimal" placeholder="64,90" required>
                </label>
                <label class="ventes-form__large">
                    <?php esc_html_e('Facture, PDF ou image (facultatif)', 'chassesautresor-com'); ?>
                    <input type="file" name="facture" accept=".pdf,.jpg,.jpeg,.png,.webp">
                </label>
                <button type="submit" class="ventes-bouton"><?php esc_html_e('Enregistrer le frais', 'chassesautresor-com'); ?></button>
            </form>
        </details>
    <?php endif; ?>
    <?php if ($report->expenses === []) : ?>
        <p class="ventes-note"><?php esc_html_e('Aucun frais pour l’instant.', 'chassesautresor-com'); ?></p>
    <?php else : ?>
        <div class="ventes-cadre">
            <table class="ventes-table">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('Date', 'chassesautresor-com'); ?></th>
                        <th scope="col"><?php esc_html_e('Frais', 'chassesautresor-com'); ?></th>
                        <th scope="col" class="ventes-nombre"><?php esc_html_e('Montant', 'chassesautresor-com'); ?></th>
                        <th scope="col"><?php esc_html_e('Facture', 'chassesautresor-com'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($report->expenses as $expense) : ?>
                    <?php $prize = $expense['id'] === SalesLedger::PRIZE_ID; ?>
                    <tr>
                        <td><?php echo $prize ? '' : esc_html(cat_sales_date($expense['date'])); ?></td>
                        <td><?php echo esc_html($expense['label']); ?></td>
                        <td class="ventes-nombre" data-label="<?php esc_attr_e('Montant', 'chassesautresor-com'); ?>">
                            <?php echo esc_html(cat_sales_money($expense['cents'])); ?>
                        </td>
                        <td>
                            <?php if ($prize) : ?>
                                <span class="ventes-aide">
                                    <?php esc_html_e('Suit la valeur du lot de la chasse', 'chassesautresor-com'); ?>
                                </span>
                            <?php elseif ($expense['file'] !== '') : ?>
                                <a
                                    class="ventes-lien"
                                    href="<?php echo esc_url(SalesDownloads::url($report->huntId, 'facture', (string) $expense['id'])); ?>"
                                ><?php esc_html_e('Télécharger la facture', 'chassesautresor-com'); ?></a>
                            <?php elseif ($keeper) : ?>
                                <form class="ventes-form ventes-form--fichier" data-ventes-tache="facture">
                                    <input type="hidden" name="frais" value="<?php echo esc_attr((string) $expense['id']); ?>">
                                    <label class="ventes-lien">
                                        <?php esc_html_e('Ajouter la facture', 'chassesautresor-com'); ?>
                                        <input type="file" name="facture" accept=".pdf,.jpg,.jpeg,.png,.webp" data-ventes-envoi>
                                    </label>
                                </form>
                            <?php else : ?>
                                <?php esc_html_e('Aucune', 'chassesautresor-com'); ?>
                            <?php endif; ?>
                            <?php if ($keeper && !$prize && !$report->isLocked($expense['id'])) : ?>
                                <button
                                    type="button"
                                    class="ventes-lien"
                                    data-ventes-tache="supprimer"
                                    data-frais="<?php echo esc_attr((string) $expense['id']); ?>"
                                    data-confirm="<?php echo esc_attr(sprintf(
                                        /* translators: %s: expense. */
                                        __('Supprimer le frais « %s » et sa facture ?', 'chassesautresor-com'),
                                        $expense['label']
                                    )); ?>"
                                ><?php esc_html_e('Supprimer', 'chassesautresor-com'); ?></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td></td>
                        <th scope="row"><?php esc_html_e('Total', 'chassesautresor-com'); ?></th>
                        <td class="ventes-nombre">
                            <strong><?php echo esc_html(cat_sales_money((int) array_sum(array_column($report->expenses, 'cents')))); ?></strong>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php if ($keeper) : ?>
    <section class="ventes-bloc">
        <h3><?php esc_html_e('Réservé à Laurent', 'chassesautresor-com'); ?></h3>
        <div class="ventes-reglage">
            <form class="ventes-form ventes-form--ligne" data-ventes-tache="taux">
                <label>
                    <?php esc_html_e('Cotisations, en %', 'chassesautresor-com'); ?>
                    <input
                        type="text"
                        name="taux"
                        inputmode="decimal"
                        size="6"
                        value="<?php echo esc_attr(str_replace("\u{00a0}%", '', cat_sales_rate($report->rate))); ?>"
                        required
                    >
                </label>
                <button type="submit" class="ventes-bouton"><?php esc_html_e('Enregistrer le taux', 'chassesautresor-com'); ?></button>
            </form>
            <?php if ($declare !== null) : ?>
                <p>
                    <?php
                    echo esc_html(sprintf(
                        /* translators: 1: quarter, 2: amount. */
                        __('À déclarer à l’Urssaf pour le %1$s : %2$s', 'chassesautresor-com'),
                        cat_sales_quarter_label($declare['code']),
                        cat_sales_money($declare['collected'])
                    ));
                    ?>
                </p>
            <?php endif; ?>
            <p>
                <?php
                echo esc_html(sprintf(
                    /* translators: 1: year, 2: amount, 3: amount. */
                    __('Encaissé en %1$s : %2$s. La TVA s’applique au-delà de %3$s par an.', 'chassesautresor-com'),
                    substr($report->today, 0, 4),
                    cat_sales_money($report->collectedThisYear()),
                    cat_sales_money(SalesReport::VAT_THRESHOLD)
                ));
                ?>
            </p>
        </div>
        <p class="ventes-note">
            <?php esc_html_e('Un nouveau taux s’applique aux trimestres pas encore arrêtés, jamais aux anciens.', 'chassesautresor-com'); ?>
        </p>
    </section>
<?php endif; ?>
