<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

/** One contract for rendered fields, browser switching and accepted settings. */
const CONTEXT_FIELDS = [
    'home' => ['page_id'], 'courses' => ['page_id'],
    'course' => ['page_id', 'period_id', 'group_id', 'faq_id', 'rhythm'],
    'event' => ['page_id', 'occurrence_id', 'faq_id', 'rhythm'],
    'faq' => ['page_id', 'faq_id', 'rhythm'], 'article' => ['page_id', 'faq_id', 'rhythm'],
    'membership' => ['page_id'], 'exclude' => ['page_id'],
];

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
        $editorial = in_array('faq_id', CONTEXT_FIELDS[$type], true);
        $item['faq_id'] = $editorial ? context_id($row['faq_id'] ?? 0) : 0;
        if ($editorial && !empty($row['faq_id']) && !$item['faq_id']) throw new \InvalidArgumentException('Invalid follow-up ID');
        $rhythm = $editorial ? ($row['rhythm'] ?? '') : '';
        if (!is_string($rhythm) || ($rhythm !== '' && !preg_match('~^(salsa|merengue)/[a-z][a-z0-9_-]{0,40}/[a-f0-9]{16}$~D', $rhythm))) throw new \InvalidArgumentException('Invalid rhythm');
        $item['rhythm'] = $rhythm;
        $clean[] = $item;
    }
    return $clean;
}

function context_rule_fields(array $row, string $index, string $lang): void
{
    $fields = CONTEXT_FIELDS[$row['type'] ?? 'exclude'] ?? ['page_id'];
    ?><fieldset class="sa-settings-box" data-context-rule>
        <legend><?= esc_html(label($lang, 'Page mapping')) ?></legend>
        <div class="sa-field-grid">
        <label class="sa-field"><?= esc_html(label($lang, 'Page type')) ?><select data-rule-key="type" name="<?= esc_attr(OPTION . '[context_rules][' . $index . '][type]') ?>">
            <?php choices(CONTEXT_TYPES, $row['type'] ?? 'exclude', $lang); ?>
        </select></label>
        <?php foreach (['page_id' => 'Page or content ID', 'period_id' => 'RegiNor period ID', 'group_id' => 'RegiNor group ID', 'occurrence_id' => 'TEC occurrence ID', 'faq_id' => 'Linked follow-up question (optional)'] as $key => $title): ?>
            <div class="sa-field sa-context-picker" data-context-field="<?= esc_attr($key) ?>" <?= in_array($key, $fields, true) ? '' : 'hidden' ?>>
                <label for="<?= esc_attr('sa-context-' . $index . '-' . $key) ?>"><?= esc_html(label($lang, $title)) ?></label>
                <input id="<?= esc_attr('sa-context-' . $index . '-' . $key) ?>" type="number" min="1" step="1" data-rule-key="<?= esc_attr($key) ?>" name="<?= esc_attr(OPTION . '[context_rules][' . $index . '][' . $key . ']') ?>" value="<?= !empty($row[$key]) ? (int) $row[$key] : '' ?>" <?= in_array($key, $fields, true) ? '' : 'disabled' ?>>
            </div>
        <?php endforeach; ?>
        <label class="sa-field" data-context-field="rhythm" <?= in_array('rhythm', $fields, true) ? '' : 'hidden' ?>><?= esc_html(label($lang, 'Linked rhythm (optional)')) ?>
            <select data-rule-key="rhythm" name="<?= esc_attr(OPTION . '[context_rules][' . $index . '][rhythm]') ?>" <?= in_array('rhythm', $fields, true) ? '' : 'disabled' ?>>
                <option value=""><?= esc_html(label($lang, 'No linked rhythm')) ?></option>
                <?php $rhythms = []; foreach (get_option(BEAT_CATALOG, [])['machines'] ?? [] as $machine) foreach ($machine['instruments'] as $instrument) foreach ($instrument['programs'] as $program) {
                    $key = $machine['id'] . '/' . $instrument['id'] . '/' . $program['key'];
                    $rhythms[$key] = $machine['title'] . ' · ' . $instrument['title'] . ' · ' . $program['title'];
                } if (!empty($row['rhythm']) && !isset($rhythms[$row['rhythm']])) $rhythms[$row['rhythm']] = label($lang, 'Saved rhythm is currently unavailable');
                foreach ($rhythms as $key => $title): ?><option value="<?= esc_attr($key) ?>" <?= selected($row['rhythm'] ?? '', $key, false) ?>><?= esc_html($title) ?></option><?php endforeach; ?>
            </select>
        </label>
        </div>
        <p data-context-course-note <?= ($row['type'] ?? '') === 'course' ? '' : 'hidden' ?>><?= esc_html(label($lang, 'Linked questions and rhythms appear under About the level.')) ?></p>
        <button type="button" class="button" data-remove-context><?= esc_html(label($lang, 'Remove mapping')) ?></button>
    </fieldset><?php
}

function context_settings(array $settings, string $lang): void
{
    ?><p><?= esc_html(label($lang, 'Public pages are detected automatically. Add a mapping to override a page or use general help there. Translations inherit the mapping unless they have their own.')) ?></p>
    <p><?= esc_html(label($lang, 'Course details require both period and group. Events require a concrete occurrence, not a recurring parent. Unpublished or unavailable sources always give general help.')) ?></p>
    <div data-context-rules data-field-types="<?= esc_attr(wp_json_encode(CONTEXT_FIELDS)) ?>" data-lookup-url="<?= esc_url(rest_url(REST . '/context/lookup')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>"
        data-lookup-text="<?= esc_attr(wp_json_encode(array_combine(['placeholder', 'loading', 'empty', 'error', 'choose', 'count', 'more', 'missing'], array_map(static fn ($text) => label($lang, $text),
            ['Search by ID or name', 'Loading …', 'No results', 'Could not load choices. Try again.', 'Choose a result or clear the field.', '{count} results. Use arrow keys and Enter to choose.', 'Show more results', 'Saved ID is currently unavailable.'])))) ?>"><?php foreach ($settings['context_rules'] as $index => $row) context_rule_fields($row, (string) $index, $lang); ?></div>
    <p><?= esc_html(label($lang, 'Optional links are editorial choices. Rhythm choices come from the Beat catalogue; unavailable sources are hidden from visitors.')) ?></p>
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
