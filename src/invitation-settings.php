<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

require_once __DIR__ . '/invitation-help.php';

function invitation_picker(string $name, string $id, string $key, string $title, int $value, string $lang, string $invKey = '', bool $hidden = false): void
{
    ?><div class="sa-field sa-context-picker" data-context-field="<?= esc_attr($key) ?>" <?= $hidden ? 'hidden' : '' ?>>
        <?php invitation_field_label($lang, $title, $id); ?>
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
        <legend><?= esc_html(label($lang, 'Invitation')) ?><?php invitation_help($lang, 'Invitation'); ?></legend>
        <input type="hidden" name="<?= esc_attr($base . '[id]') ?>" data-inv-key="id" value="<?= esc_attr($row['id'] ?? '__ID__') ?>">
        <span class="sa-setting-switch"><label class="sa-switch"><input type="checkbox" name="<?= esc_attr($base . '[enabled]') ?>" data-inv-key="enabled" value="1" <?= checked(!empty($row['enabled']), true, false) ?>> <?= esc_html(label($lang, 'Include this invitation')) ?></label><?php invitation_help($lang, 'Include this invitation'); ?></span>
        <div class="sa-field-grid">
        <?php foreach (['type' => ['Message type', INVITATION_TYPES, $type], 'lang' => ['Language', LANGUAGES, $row['lang'] ?? $lang],
            'target_type' => ['Target page type', ['any' => 'Any validated page type'] + array_diff_key(CONTEXT_TYPES, ['exclude' => true]), $row['target_type'] ?? 'any']] as $key => [$title, $values, $current]): ?>
            <div class="sa-field"><?php invitation_field_label($lang, $title, $prefix . $key); ?><select id="<?= esc_attr($prefix . $key) ?>" name="<?= esc_attr($base . '[' . $key . ']') ?>" data-inv-key="<?= esc_attr($key) ?>"><?php choices($values, $current, $lang); ?></select></div>
        <?php endforeach; ?>
        <?php invitation_picker($base . '[target_page_id]', $prefix . 'target', 'page_id', 'Only this pilot page (optional)', (int) ($row['target_page_id'] ?? 0), $lang, 'target_page_id'); ?>
        <div class="sa-field sa-wide"><?php invitation_field_label($lang, 'Approved message', $prefix . 'text'); ?><textarea id="<?= esc_attr($prefix . 'text') ?>" rows="2" required maxlength="240" name="<?= esc_attr($base . '[text]') ?>" data-inv-key="text"><?= esc_textarea($row['text'] ?? '') ?></textarea></div>
        <div class="sa-field"><?php invitation_field_label($lang, 'Action label', $prefix . 'action_label'); ?><input id="<?= esc_attr($prefix . 'action_label') ?>" type="text" required maxlength="60" name="<?= esc_attr($base . '[action_label]') ?>" data-inv-key="action_label" value="<?= esc_attr($row['action_label'] ?? '') ?>"></div>
        <div class="sa-field"><?php invitation_field_label($lang, 'Priority (display weight)', $prefix . 'priority'); ?><input id="<?= esc_attr($prefix . 'priority') ?>" type="number" min="0" max="100" required name="<?= esc_attr($base . '[priority]') ?>" data-inv-key="priority" value="<?= (int) ($row['priority'] ?? 50) ?>"></div>
        <?php foreach (['from' => 'Starts at (Oslo)', 'until' => 'Ends before (Oslo)'] as $key => $title): ?>
            <div class="sa-field"><?php invitation_field_label($lang, $title, $prefix . $key); ?><input id="<?= esc_attr($prefix . $key) ?>" type="datetime-local" required min="2000-01-01T00:00" max="2099-12-31T23:59" name="<?= esc_attr($base . '[' . $key . ']') ?>" data-inv-key="<?= esc_attr($key) ?>" value="<?= esc_attr($row[$key] ?? '') ?>"></div>
        <?php endforeach; ?>
        <div class="sa-field" data-inv-source <?= $type === 'activity' ? '' : 'hidden' ?>><?php invitation_field_label($lang, 'Activity source', $prefix . 'source_type'); ?>
            <select id="<?= esc_attr($prefix . 'source_type') ?>" name="<?= esc_attr($base . '[source_type]') ?>" data-inv-key="source_type" <?= $type === 'activity' ? '' : 'disabled' ?>><?php choices(array_diff_key(INVITATION_SOURCES, ['page' => true]), $source, $lang); ?></select>
        </div>
        <div class="sa-field" data-inv-action-type <?= $type === 'activity' && $source === 'course' ? '' : 'hidden' ?>><?php invitation_field_label($lang, 'Course invitation action', $prefix . 'action_type'); ?>
            <select id="<?= esc_attr($prefix . 'action_type') ?>" name="<?= esc_attr($base . '[action_type]') ?>" data-inv-key="action_type" <?= $type === 'activity' && $source === 'course' ? '' : 'disabled' ?>><?php choices(['source' => 'Course details', 'registration' => 'Register'], $row['action_type'] ?? 'source', $lang); ?></select>
        </div>
        <?php foreach (['page_id' => 'Public page', 'period_id' => 'RegiNor period ID', 'group_id' => 'RegiNor group ID', 'occurrence_id' => 'TEC occurrence ID'] as $key => $title): ?>
            <div data-inv-reference="<?= esc_attr($key) ?>" <?= in_array($key, $active, true) ? '' : 'hidden' ?>><?php invitation_picker($base . '[' . $key . ']', $prefix . $key, $key, $title, (int) ($row[$key] ?? 0), $lang, $key, !in_array($key, $active, true)); ?></div>
        <?php endforeach; ?>
        </div>
        <button type="button" class="button" data-remove-invitation><?= esc_html(label($lang, 'Remove invitation')) ?></button>
    </fieldset><?php
}

function invitation_settings(array $settings, string $lang): void
{
    $config = array_replace(invitation_defaults(), $settings['invitations']);
    ?>
    <div data-invitation-settings data-context-rules data-lookup-url="<?= esc_url(rest_url(REST . '/context/lookup')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>"
        data-lookup-text="<?= esc_attr(wp_json_encode(array_combine(['placeholder', 'loading', 'empty', 'error', 'choose', 'count', 'more', 'missing'], array_map(static fn ($text) => label($lang, $text),
            ['Search by ID or name', 'Loading …', 'No results', 'Could not load choices. Try again.', 'Choose a result or clear the field.', '{count} results. Use arrow keys and Enter to choose.', 'Show more results', 'Saved ID is currently unavailable.'])))) ?>">
        <section class="sa-settings-box">
            <h2><?= esc_html(label($lang, 'Invitation pilot')) ?><?php invitation_help($lang, 'Invitation pilot'); ?></h2>
            <span class="sa-setting-switch"><label class="sa-switch"><input type="checkbox" data-inv-setting="enabled" name="<?= esc_attr(OPTION) ?>[invitations][enabled]" value="1" <?= checked($config['enabled'], true, false) ?>> <?= esc_html(label($lang, 'Enable invitation pilot')) ?></label><?php invitation_help($lang, 'Enable invitation pilot'); ?></span>
            <h3><?= esc_html(label($lang, 'Timing and frequency')) ?><?php invitation_help($lang, 'Timing and frequency'); ?></h3>
            <div class="sa-field-grid">
                <?php foreach (array_diff_key(INVITATION_LIMITS, ['bubble_height_percent' => true]) as $key => [$min, $max, $default, $title]): ?>
                <div class="sa-field"><?php invitation_field_label($lang, $title, 'sa-inv-setting-' . $key); ?><input id="<?= esc_attr('sa-inv-setting-' . $key) ?>" type="number" min="<?= $min ?>" max="<?= $max ?>" required data-inv-setting="<?= esc_attr($key) ?>" name="<?= esc_attr(OPTION . '[invitations][' . $key . ']') ?>" value="<?= (int) $config[$key] ?>"></div>
                <?php endforeach; ?>
            </div>
            <p class="sa-help-caption"><?= esc_html(label($lang, 'Browser storage')) ?><?php invitation_help($lang, 'Browser storage'); ?></p>
            <h3><?= esc_html(label($lang, 'Bubble placement')) ?><?php invitation_help($lang, 'Bubble placement'); ?></h3>
            <div class="sa-field-grid"><div class="sa-field">
                <?php invitation_field_label($lang, 'Bubble height on the assistant (%)', 'sa-inv-bubble-height'); ?>
                <input id="sa-inv-bubble-height" type="number" min="0" max="100" required data-inv-setting="bubble_height_percent" name="<?= esc_attr(OPTION) ?>[invitations][bubble_height_percent]" value="<?= (int) $config['bubble_height_percent'] ?>">
            </div></div>
            <h3><?= esc_html(label($lang, 'Pilot pages')) ?><?php invitation_help($lang, 'Pilot pages'); ?></h3>
            <div data-pilot-pages><?php foreach ($config['pilot_pages'] as $index => $id) invitation_pilot_row((int) $id, (string) $index, $lang); ?></div>
            <button type="button" class="button" data-add-pilot><?= esc_html(label($lang, 'Add pilot page')) ?></button>
        </section>
        <h2><?= esc_html(label($lang, 'Invitations')) ?><?php invitation_help($lang, 'Invitations'); ?></h2>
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
        <h2><?= esc_html(label($lang, 'Preview invitation')) ?><?php invitation_help($lang, 'Preview invitation'); ?></h2>
        <form data-invitation-preview data-endpoint="<?= esc_url(rest_url(REST . '/invitations/preview')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>"
            data-share="<?= esc_attr(label($lang, 'Weight {weight}: approximately {share} when all shown invitations are eligible. Visitor cooldowns may change this distribution.')) ?>"
            data-loading="<?= esc_attr(label($lang, 'Loading …')) ?>" data-error="<?= esc_attr(label($lang, 'Could not preview. Check the page URL, invitation fields and Oslo times, then try again.')) ?>"
            data-reasons="<?= esc_attr(wp_json_encode(array_map(static fn ($text) => label($lang, $text), INVITATION_REASONS))) ?>">
            <div class="sa-field-grid">
                <div class="sa-field"><?php invitation_field_label($lang, 'Public page URL', 'sa-inv-preview-url'); ?><input id="sa-inv-preview-url" type="url" name="url" required maxlength="2048" value="<?= esc_attr(home_url('/')) ?>"></div>
                <div class="sa-field"><?php invitation_field_label($lang, 'Language', 'sa-inv-preview-lang', 'Preview language'); ?><select id="sa-inv-preview-lang" name="lang"><?php choices(LANGUAGES, $lang, $lang); ?></select></div>
                <div class="sa-field"><?php invitation_field_label($lang, 'Preview time (Oslo)', 'sa-inv-preview-at'); ?><input id="sa-inv-preview-at" type="datetime-local" required name="at" value="<?= esc_attr(now()->setTimezone(oslo())->format('Y-m-d\TH:i')) ?>"></div>
            </div>
            <button type="submit" class="button"><?= esc_html(label($lang, 'Preview')) ?></button>
            <p role="status" data-invitation-status></p>
            <div data-invitation-result></div>
        </form>
    </section><?php
}
