<?php
/**
 * Two-way choice shown as a bar, driven by a single checkbox.
 *
 * The checkbox keeps its id, name and value: the scripts that save the field do not change.
 *
 * Expected args:
 * - string $id         Id of the checkbox.
 * - string $aria_label Accessible name of the checkbox.
 * - string $off        Text of the choice when the box is not checked.
 * - string $on         Text of the choice when the box is checked.
 * - bool   $checked    Current state.
 * - bool   $disabled   True when the field is locked.
 * - array  $attributes Additional attributes of the checkbox (key => value).
 * - array  $off_help   Help icon args of the first choice (optional).
 * - array  $on_help    Help icon args of the second choice (optional).
 *
 * @package chassesautresor
 */

defined('ABSPATH') || exit;

$id = (string) ($args['id'] ?? '');
$attributes = (array) ($args['attributes'] ?? []);
$choices = [
    'off' => [(string) ($args['off'] ?? ''), (array) ($args['off_help'] ?? [])],
    'on' => [(string) ($args['on'] ?? ''), (array) ($args['on_help'] ?? [])],
];
?>
<div class="choice-bar">
    <input type="checkbox" class="choice-bar__input" id="<?= esc_attr($id); ?>"
        aria-label="<?= esc_attr((string) ($args['aria_label'] ?? '')); ?>"
        <?php foreach ($attributes as $name => $value) : ?>
            <?= esc_attr($name); ?>="<?= esc_attr((string) $value); ?>"
        <?php endforeach; ?>
        <?= !empty($args['checked']) ? 'checked' : ''; ?>
        <?= !empty($args['disabled']) ? 'disabled' : ''; ?>>
    <?php foreach ($choices as $state => [$text, $help]) : ?>
        <label class="choice-bar__option choice-bar__option--<?= esc_attr($state); ?>" for="<?= esc_attr($id); ?>">
            <?= esc_html($text); ?>
            <?php
            if ($help !== []) {
                get_template_part('template-parts/common/help-icon', null, $help);
            }
            ?>
        </label>
    <?php endforeach; ?>
</div>
