<?php
/**
 * Homepage questions, also given to search engines as structured data.
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$faq = function_exists('cta_front_page_faq') ? cta_front_page_faq() : [];
if ($faq === []) {
    return;
}
?>
<section class="single-hunt-home__faq" aria-labelledby="single-hunt-faq-title">
    <div class="conteneur">
        <p class="single-hunt-home__eyebrow"><?php esc_html_e('Bon à savoir', 'chassesautresor-com'); ?></p>
        <h2 id="single-hunt-faq-title"><?php esc_html_e('Vos questions', 'chassesautresor-com'); ?></h2>
        <div class="home-faq">
            <?php foreach ($faq as $entry) : ?>
                <details class="home-faq__item">
                    <summary><?php echo esc_html($entry['question']); ?></summary>
                    <p><?php echo esc_html($entry['answer']); ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
