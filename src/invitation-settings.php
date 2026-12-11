<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

function invitation_picker(string $name, string $id, string $key, string $title, int $value, string $lang, string $invKey = '', bool $hidden = false): void
{
    ?><div class="sa-field sa-context-picker" data-context-field="<?= esc_attr($key) ?>" <?= $hidden ? 'hidden' : '' ?>>
        <label for="<?= esc_attr($id) ?>"><?= esc_html(label($lang, $title)) ?></label>
        <input type="number" min="1" step="1" id="<?= esc_attr($id) ?>" name="<?= esc_attr($name) ?>" data-rule-key="<?= esc_attr($key) ?>" data-inv-key="<?= esc_attr($invKey ?: $key) ?>" value="<?= $value ?: '' ?>" <?= $hidden ? 'disabled' : '' ?>>
    </div><?php
}

function invitation_pilot_row(int $value, string $index, string $lang): void
{
    ?><div data-pilot-page data-context-rule class="sa-pilot-row">
        <?php invitation_picker(OPTION . '[invitations][pilot_pages][' . $index . ']', 'sa-pilot-' . $index, 'page_id', 'Pilot page', $value, $lang); ?>
        <button type="button" class="button" data-remove-pilot><?= esc_html(label($lang, 'Remove pilot page')) ?></button>
    </div><?php
}

function invitation_fields(array $row, string $index, string $lang): void
{
    $base = OPTION . '[invitations][messages][' . $index . ']'; $prefix = 'sa-invitation-' . $index . '-';
    $type = $row['type'] ?? 'help'; $source = $row['source_type'] ?? 'none';
    $active = match ($type) { 'help' => [], 'fact' => ['page_id'], default => match ($source) { 'event' => ['occurrence_id'], 'period' => ['period_id'], default => ['period_id', 'group_id'] } };
    ?><fieldset class="sa-settings-box" data-invitation data-context-rule>
        <legend><?= esc_html(label($lang, 'Invitation')) ?></legend>
        <input type="hidden" name="<?= esc_attr($base . '[id]') ?>" data-inv-key="id" value="<?= esc_attr($row['id'] ?? '__ID__') ?>">
        <label class="sa-switch"><input type="checkbox" name="<?= esc_attr($base . '[enabled]') ?>" data-inv-key="enabled" value="1" <?= checked(!empty($row['enabled']), true, false) ?>> <?= esc_html(label($lang, 'Include this invitation')) ?></label>
        <div class="sa-field-grid">
        <?php foreach (['type' => ['Message type', INVITATION_TYPES, $type], 'lang' => ['Language', LANGUAGES, $row['lang'] ?? $lang],
            'target_type' => ['Target page type', ['any' => 'Any validated page type'] + array_diff_key(CONTEXT_TYPES, ['exclude' => true]), $row['target_type'] ?? 'any']] as $key => [$title, $values, $current]): ?>
            <label class="sa-field"><?= esc_html(label($lang, $title)) ?><select name="<?= esc_attr($base . '[' . $key . ']') ?>" data-inv-key="<?= esc_attr($key) ?>"><?php choices($values, $current, $lang); ?></select></label>
        <?php endforeach; ?>
        <?php invitation_picker($base . '[target_page_id]', $prefix . 'target', 'page_id', 'Only this pilot page (optional)', (int) ($row['target_page_id'] ?? 0), $lang, 'target_page_id'); ?>
        <label class="sa-field sa-wide"><?= esc_html(label($lang, 'Approved message')) ?><textarea rows="2" required maxlength="240" name="<?= esc_attr($base . '[text]') ?>" data-inv-key="text"><?= esc_textarea($row['text'] ?? '') ?></textarea></label>
        <p class="sa-wide description" data-inv-template <?= $type === 'activity' ? '' : 'hidden' ?>><?= esc_html(label($lang, 'Use {date} for the source start date and {days} for calendar days until it, in Oslo time. Write the activity name in the selected language.')) ?></p>
        <label class="sa-field"><?= esc_html(label($lang, 'Action label')) ?><input type="text" required maxlength="60" name="<?= esc_attr($base . '[action_label]') ?>" data-inv-key="action_label" value="<?= esc_attr($row['action_label'] ?? '') ?>"></label>
        <label class="sa-field"><?= esc_html(label($lang, 'Priority (highest wins)')) ?><input type="number" min="0" max="100" required name="<?= esc_attr($base . '[priority]') ?>" data-inv-key="priority" value="<?= (int) ($row['priority'] ?? 50) ?>"></label>
        <?php foreach (['from' => 'Starts at (Oslo)', 'until' => 'Ends before (Oslo)'] as $key => $title): ?>
            <label class="sa-field"><?= esc_html(label($lang, $title)) ?><input type="datetime-local" required min="2000-01-01T00:00" max="2099-12-31T23:59" name="<?= esc_attr($base . '[' . $key . ']') ?>" data-inv-key="<?= esc_attr($key) ?>" value="<?= esc_attr($row[$key] ?? '') ?>"></label>
        <?php endforeach; ?>
        <label class="sa-field" data-inv-source <?= $type === 'activity' ? '' : 'hidden' ?>><?= esc_html(label($lang, 'Activity source')) ?>
            <select name="<?= esc_attr($base . '[source_type]') ?>" data-inv-key="source_type" <?= $type === 'activity' ? '' : 'disabled' ?>><?php choices(array_diff_key(INVITATION_SOURCES, ['page' => true]), $source, $lang); ?></select>
        </label>
        <?php foreach (['page_id' => 'Public page', 'period_id' => 'RegiNor period ID', 'group_id' => 'RegiNor group ID', 'occurrence_id' => 'TEC occurrence ID'] as $key => $title): ?>
            <div data-inv-reference="<?= esc_attr($key) ?>" <?= in_array($key, $active, true) ? '' : 'hidden' ?>><?php invitation_picker($base . '[' . $key . ']', $prefix . $key, $key, $title, (int) ($row[$key] ?? 0), $lang, $key, !in_array($key, $active, true)); ?></div>
        <?php endforeach; ?>
        </div>
        <p data-inv-action-help <?= $type === 'help' ? '' : 'hidden' ?>><?= esc_html(label($lang, 'The action opens help for the current page.')) ?></p>
        <p data-inv-action-link <?= $type !== 'help' ? '' : 'hidden' ?>><?= esc_html(label($lang, 'The action opens the current public source page.')) ?></p>
        <button type="button" class="button" data-remove-invitation><?= esc_html(label($lang, 'Remove invitation')) ?></button>
    </fieldset><?php
}

function invitation_settings(array $settings, string $lang): void
{
    $config = $settings['invitations'];
    ?><p><?= esc_html(label($lang, 'Setup and preview only. Invitations are not shown to visitors in this version.')) ?></p>
    <div data-invitation-settings data-context-rules data-lookup-url="<?= esc_url(rest_url(REST . '/context/lookup')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>"
        data-lookup-text="<?= esc_attr(wp_json_encode(array_combine(['placeholder', 'loading', 'empty', 'error', 'choose', 'count', 'more', 'missing'], array_map(static fn ($text) => label($lang, $text),
            ['Search by ID or name', 'Loading …', 'No results', 'Could not load choices. Try again.', 'Choose a result or clear the field.', '{count} results. Use arrow keys and Enter to choose.', 'Show more results', 'Saved ID is currently unavailable.'])))) ?>">
        <section class="sa-settings-box">
            <h2><?= esc_html(label($lang, 'Invitation pilot')) ?></h2>
            <label class="sa-switch"><input type="checkbox" data-inv-setting="enabled" name="<?= esc_attr(OPTION) ?>[invitations][enabled]" value="1" <?= checked($config['enabled'], true, false) ?>> <?= esc_html(label($lang, 'Enable the pilot in preview')) ?></label>
            <div class="sa-field-grid">
                <label class="sa-field"><?= esc_html(label($lang, 'Visible seconds before invitation')) ?><input type="number" min="45" max="3600" required data-inv-setting="delay_seconds" name="<?= esc_attr(OPTION) ?>[invitations][delay_seconds]" value="<?= (int) $config['delay_seconds'] ?>"></label>
                <label class="sa-field"><?= esc_html(label($lang, 'Maximum invitations per session')) ?><input type="number" min="1" max="3" required data-inv-setting="max_per_session" name="<?= esc_attr(OPTION) ?>[invitations][max_per_session]" value="<?= (int) $config['max_per_session'] ?>"></label>
            </div>
            <p><?= esc_html(label($lang, 'Choose each pilot page explicitly, including each translation. A page type alone never enables invitations across the site.')) ?></p>
            <div data-pilot-pages><?php foreach ($config['pilot_pages'] as $index => $id) invitation_pilot_row((int) $id, (string) $index, $lang); ?></div>
            <button type="button" class="button" data-add-pilot><?= esc_html(label($lang, 'Add pilot page')) ?></button>
        </section>
        <p><?= esc_html(label($lang, 'Overlapping messages are allowed. Highest priority wins; equal priorities use the stable invitation ID. Missing language text is never replaced automatically.')) ?></p>
        <p><?= esc_html(label($lang, 'Start is inclusive and end is exclusive. Invalid or repeated Oslo times at daylight-saving transitions are rejected; choose a time outside the repeated hour.')) ?></p>
        <div data-invitation-list><?php foreach ($config['messages'] as $index => $row) invitation_fields($row, (string) $index, $lang); ?></div>
        <button type="button" class="button" data-add-invitation><?= esc_html(label($lang, 'Add invitation')) ?></button>
    </div>
    <template data-pilot-template><?php invitation_pilot_row(0, '__INDEX__', $lang); ?></template>
    <template data-invitation-template><?php invitation_fields([], '__INDEX__', $lang); ?></template>
    <?php
}

function invitation_preview_form(string $lang): void
{
    ?><section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Preview invitation')) ?></h2>
        <p><?= esc_html(label($lang, 'Uses unsaved invitation settings and current public sources. Saves no settings, session data or statistics. Preview does not simulate keyboard, menus or session frequency.')) ?></p>
        <form data-invitation-preview data-endpoint="<?= esc_url(rest_url(REST . '/invitations/preview')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>"
            data-loading="<?= esc_attr(label($lang, 'Loading …')) ?>" data-error="<?= esc_attr(label($lang, 'Could not preview. Check the page URL, invitation fields and Oslo times, then try again.')) ?>"
            data-reasons="<?= esc_attr(wp_json_encode(array_map(static fn ($text) => label($lang, $text), INVITATION_REASONS))) ?>">
            <div class="sa-field-grid">
                <label class="sa-field"><?= esc_html(label($lang, 'Public page URL')) ?><input type="url" name="url" required maxlength="2048" value="<?= esc_attr(home_url('/')) ?>"></label>
                <label class="sa-field"><?= esc_html(label($lang, 'Language')) ?><select name="lang"><?php choices(LANGUAGES, $lang, $lang); ?></select></label>
                <label class="sa-field"><?= esc_html(label($lang, 'Preview time (Oslo)')) ?><input type="datetime-local" required name="at" value="<?= esc_attr(now()->setTimezone(oslo())->format('Y-m-d\TH:i')) ?>"></label>
            </div>
            <button type="submit" class="button"><?= esc_html(label($lang, 'Preview')) ?></button>
            <p role="status" data-invitation-status></p>
            <div data-invitation-result></div>
        </form>
    </section><?php
}
