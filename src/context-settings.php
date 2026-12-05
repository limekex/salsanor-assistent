<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

function validate_context_rules(mixed $rows): array
{
    if (!is_array($rows) || count($rows) > 100) throw new \InvalidArgumentException('Invalid rules');
    $clean = []; $seen = [];
    foreach ($rows as $row) {
        if (!is_array($row)) throw new \InvalidArgumentException('Invalid rule');
        if (empty($row['page_id']) && empty($row['period_id']) && empty($row['group_id']) && empty($row['occurrence_id'])) continue;
        $id = context_id($row['page_id'] ?? 0); $type = $row['type'] ?? '';
        if (!$id || !is_string($type) || !isset(CONTEXT_TYPES[$type]) || isset($seen[$id])) throw new \InvalidArgumentException('Invalid or duplicate page');
        $seen[$id] = true;
        $item = ['page_id' => $id, 'type' => $type, 'period_id' => 0, 'group_id' => 0, 'occurrence_id' => 0];
        foreach ($type === 'course' ? ['period_id', 'group_id'] : ($type === 'event' ? ['occurrence_id'] : []) as $key) {
            $item[$key] = context_id($row[$key] ?? 0);
            if (!$item[$key]) throw new \InvalidArgumentException('Missing subject');
        }
        $clean[] = $item;
    }
    return $clean;
}

function context_rule_fields(array $row, string $index, string $lang): void
{
    ?><fieldset class="sa-settings-box" data-context-rule>
        <legend><?= esc_html(label($lang, 'Page mapping')) ?></legend>
        <div class="sa-field-grid">
        <label class="sa-field"><?= esc_html(label($lang, 'Page type')) ?><select data-rule-key="type" name="<?= esc_attr(OPTION . '[context_rules][' . $index . '][type]') ?>">
            <?php choices(CONTEXT_TYPES, $row['type'] ?? 'exclude', $lang); ?>
        </select></label>
        <?php foreach (['page_id' => 'Page or content ID', 'period_id' => 'RegiNor period ID', 'group_id' => 'RegiNor group ID', 'occurrence_id' => 'TEC occurrence ID'] as $key => $title): ?>
            <div class="sa-field sa-context-picker" data-context-field="<?= esc_attr($key) ?>">
                <label for="<?= esc_attr('sa-context-' . $index . '-' . $key) ?>"><?= esc_html(label($lang, $title)) ?></label>
                <input id="<?= esc_attr('sa-context-' . $index . '-' . $key) ?>" type="number" min="1" step="1" data-rule-key="<?= esc_attr($key) ?>" name="<?= esc_attr(OPTION . '[context_rules][' . $index . '][' . $key . ']') ?>" value="<?= !empty($row[$key]) ? (int) $row[$key] : '' ?>">
            </div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="button" data-remove-context><?= esc_html(label($lang, 'Remove mapping')) ?></button>
    </fieldset><?php
}

function context_settings(array $settings, string $lang): void
{
    ?><p><?= esc_html(label($lang, 'Public pages are detected automatically. Add a mapping to override a page or use general help there. Translations inherit the mapping unless they have their own.')) ?></p>
    <p><?= esc_html(label($lang, 'Course details require both period and group. Events require a concrete occurrence, not a recurring parent. Unpublished or unavailable sources always give general help.')) ?></p>
    <div data-context-rules data-lookup-url="<?= esc_url(rest_url(REST . '/context/lookup')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>"
        data-lookup-text="<?= esc_attr(wp_json_encode(array_combine(['placeholder', 'loading', 'empty', 'error', 'choose', 'count', 'more', 'missing'], array_map(static fn ($text) => label($lang, $text),
            ['Search by ID or name', 'Loading …', 'No results', 'Could not load choices. Try again.', 'Choose a result or clear the field.', '{count} results. Use arrow keys and Enter to choose.', 'First 20 results. Refine your search.', 'Saved ID is currently unavailable.'])))) ?>"><?php foreach ($settings['context_rules'] as $index => $row) context_rule_fields($row, (string) $index, $lang); ?></div>
    <template data-context-template><?php context_rule_fields([], '__INDEX__', $lang); ?></template>
    <button type="button" class="button" data-add-context><?= esc_html(label($lang, 'Add page mapping')) ?></button>
    <?php
}

function context_preview(string $lang): void
{
    ?><section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Preview page context')) ?></h2>
        <p><?= esc_html(label($lang, 'Preview uses the mappings above, including unsaved changes. It reads public references only and does not save anything.')) ?></p>
        <form data-context-preview data-endpoint="<?= esc_url(rest_url(REST . '/context/preview')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>"
            data-loading="<?= esc_attr(label($lang, 'Loading …')) ?>" data-error="<?= esc_attr(label($lang, 'The preview could not be loaded. Check the URL and mappings.')) ?>">
            <div class="sa-field-grid">
            <label class="sa-field"><?= esc_html(label($lang, 'Public page URL')) ?><input type="url" name="url" required maxlength="2048" value="<?= esc_attr(home_url('/')) ?>"></label>
            <label class="sa-field"><?= esc_html(label($lang, 'Language')) ?><select name="lang"><?php choices(LANGUAGES, $lang, $lang); ?></select></label>
            </div>
            <button class="button" type="submit"><?= esc_html(label($lang, 'Preview')) ?></button>
            <p role="status" data-context-status></p>
            <div data-context-result data-types="<?= esc_attr(wp_json_encode(array_map(static fn ($title) => label($lang, $title), CONTEXT_TYPES + ['unknown' => 'General help only']))) ?>"
                data-reference-label="<?= esc_attr(label($lang, 'Public reference')) ?>"></div>
        </form>
    </section><?php
}
