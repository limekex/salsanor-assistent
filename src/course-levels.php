<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

use RegiNor\Lite\Infrastructure\{CourseRepository, Wpml};

const LEVEL_FIELDS = ['description' => 'Short level description', 'expectations' => 'Prior experience and expectations'];
const LEVEL_TEXT_LIMIT = 700;

/** Plain text only: never execute source shortcodes or retain markup in an answer. */
function level_text(mixed $text, int $limit = 1200): string
{
    if (!is_string($text)) return '';
    $text = preg_replace('~<br\s*/?>|</(?:p|div|li|h[1-6])>~i', ' ', $text);
    $text = trim((string) preg_replace('/\s+/u', ' ', plain(strip_shortcodes($text))));
    if (mb_strlen($text) <= $limit) return $text;
    $short = mb_substr($text, 0, $limit - 1);
    $space = mb_strrpos($short, ' ');
    return rtrim($space !== false && $space > $limit / 2 ? mb_substr($short, 0, $space) : $short) . '…';
}

/** Called only with a freshly validated public course. Never match a level by its display name. */
function course_level_facts(array $group, string $lang): array
{
    $id = context_id($group['level_id'] ?? 0);
    $saved = $id ? (options()['course_levels'][$id][$lang] ?? []) : [];
    $description = level_text($saved['description'] ?? '') ?: level_text($group['level_help'] ?? '');
    $expectations = level_text($saved['expectations'] ?? '') ?: level_text($group['level'] ?? '');
    $facts = [];
    if ($description !== '') $facts[] = ['label' => label($lang, 'About the level'), 'value' => $description];
    if ($expectations !== '' && $expectations !== $description) {
        $facts[] = ['label' => label($lang, 'Prior experience and expectations'), 'value' => $expectations];
    }
    return $facts;
}

/** Admin-only inventory. Course-specific variants stay attached to their actual source courses. */
function course_level_inventory(): array
{
    if (!current_user_can('manage_options')) return ['levels' => [], 'unavailable' => true];
    $levels = []; $unavailable = false;
    $row = static fn () => ['names' => [], 'descriptions' => [], 'variants' => [], 'order' => 0];
    // Read all editable RegiNor levels, including those not used in a current public course.
    // The authenticated repository enforces RegiNor's own per-object permissions and schema.
    if (class_exists(CourseRepository::class)) {
        $repo = new CourseRepository();
        foreach (get_posts(['post_type' => 'rnl_level', 'post_status' => ['draft', 'publish'], 'numberposts' => -1,
            'fields' => 'ids', 'suppress_filters' => true]) as $id) {
            try {
                $data = $repo->get((int) $id, 'level')['data'];
                $levels[$id] = $row(); $levels[$id]['order'] = (int) ($data['sort_order'] ?? 0);
                foreach (LANGUAGES as $lang => $_) {
                    $text = with_site_language(site_language($lang), static fn () => is_callable([Wpml::class, 'data']) ? Wpml::data((int) $id, 'level', $data) : $data);
                    $levels[$id]['names'][$lang] = level_text($text['title'] ?? '', 200);
                    $levels[$id]['descriptions'][$lang] = level_text($text['description'] ?? '', 4000);
                }
            } catch (\Throwable) { unset($levels[$id]); $unavailable = true; }
        }
    }
    foreach (LANGUAGES as $lang => $_) {
        try {
            $catalog = with_site_language(site_language($lang), static fn () => context_catalog());
            foreach ($catalog['groups'] as $group) {
                $id = context_id($group['level_id'] ?? 0);
                if (!$id || ($group['status'] ?? '') === 'hidden') continue;
                $levels[$id] ??= $row();
                $levels[$id]['names'][$lang] = level_text($group['level_name'] ?? '', 200);
                $levels[$id]['descriptions'][$lang] = level_text($group['level_help'] ?? '', 4000);
                $levels[$id]['order'] = (int) ($group['level_order'] ?? 0);
                if ($text = level_text($group['level'] ?? '', 4000)) {
                    $key = hash('sha256', $text);
                    $levels[$id]['variants'][$lang][$key]['text'] = $text;
                    $title = level_text($group['title'] ?? '', 200);
                    $levels[$id]['variants'][$lang][$key]['courses'][$title] = $title;
                }
            }
        } catch (\Throwable) { $unavailable = true; }
    }
    uasort($levels, static fn ($a, $b) => [$a['order'], $a['names']['nb'] ?? ''] <=> [$b['order'], $b['names']['nb'] ?? '']);
    return compact('levels', 'unavailable');
}

/** Merge submitted rows only. A missing source or a truncated POST cannot erase stored work. */
function sanitize_course_levels(array $input, array $previous): array
{
    // The marker guards the HTML form. WordPress passes the normalized full option
    // through this callback again when creating it; that second pass has no form fields.
    if (!current_user_can('manage_options') || (($input['_section'] ?? 'all') === 'levels' && ($input['_levels_complete'] ?? '') !== '1')
        || !is_array($input['course_levels'] ?? []) || count($input['course_levels'] ?? []) > 100) throw new \InvalidArgumentException();
    $known = course_level_inventory()['levels']; $result = $previous;
    foreach ($input['course_levels'] ?? [] as $key => $translations) {
        $id = context_id($key);
        if (!$id || !is_array($translations)
            || array_diff(array_keys($translations), array_keys(LANGUAGES))) throw new \InvalidArgumentException();
        $texts = [];
        foreach (LANGUAGES as $lang => $_) {
            $fields = $translations[$lang] ?? null;
            if (!is_array($fields) || array_diff(array_keys($fields), array_keys(LEVEL_FIELDS))) throw new \InvalidArgumentException();
            foreach (LEVEL_FIELDS as $field => $_title) {
                $value = $fields[$field] ?? null;
                if (!is_string($value) || mb_strlen($value) > LEVEL_TEXT_LIMIT) throw new \InvalidArgumentException();
                $texts[$lang][$field] = level_text(sanitize_textarea_field($value), LEVEL_TEXT_LIMIT);
            }
        }
        $hasText = (bool) array_filter($texts, static fn ($fields) => (bool) array_filter($fields));
        if (!isset($known[$id]) && !isset($previous[$id])) {
            // An untouched row can disappear from RegiNor while the editor is open.
            // It has nothing to save and must not block edits to other levels.
            if (!$hasText) continue;
            throw new \InvalidArgumentException();
        }
        unset($result[$id]);
        if ($hasText) $result[$id] = $texts;
    }
    return $result;
}

function course_level_settings(array $settings, string $lang): void
{
    $inventory = course_level_inventory(); $levels = $inventory['levels'];
    foreach ($settings['course_levels'] as $id => $_) $levels[$id] ??= ['names' => [], 'descriptions' => [], 'variants' => []];
    ?>
    <h2><?= esc_html(label($lang, 'Course levels')) ?></h2>
    <p><?= esc_html(label($lang, 'Levels are collected from RegiNor by ID. Write a short description and explain the expected experience. These texts are used by About the level.')) ?></p>
    <p id="sa-level-help"><?= esc_html(label($lang, 'Leave fields empty to use current RegiNor text. Course-specific prerequisites are kept unless you replace them here. Each language is independent. Saving only changes the assistant.')) ?></p>
    <?php if ($inventory['unavailable']): ?>
        <p role="status"><?= esc_html(label($lang, 'Some RegiNor level data could not be loaded. Saved descriptions are kept. Reload to try again.')) ?></p>
    <?php endif; ?>
    <?php if (!$levels): ?><p><?= esc_html(label($lang, 'No course levels found in RegiNor yet.')) ?></p><?php endif; ?>
    <?php foreach ($levels as $id => $level): $name = $level['names'][$lang] ?? $level['names']['nb'] ?? label($lang, 'Source unavailable'); ?>
        <section class="sa-settings-box sa-level" aria-labelledby="sa-level-<?= (int) $id ?>" data-level-id="<?= (int) $id ?>">
            <h3 id="sa-level-<?= (int) $id ?>"><?= esc_html($name) ?> <small>#<?= (int) $id ?></small></h3>
            <?php if (!$level['names']): ?><p><?= esc_html(label($lang, 'This level is currently unavailable. Saved text is only used if RegiNor supplies this level on a public course again.')) ?></p><?php endif; ?>
            <div class="sa-language-grid">
            <?php foreach (LANGUAGES as $code => $title): $source = $level['descriptions'][$code] ?? ''; ?>
                <fieldset class="sa-level-language">
                    <legend><?= esc_html(label($lang, $title)) ?></legend>
                    <p class="sa-level-source"><strong><?= esc_html(label($lang, 'RegiNor level description')) ?></strong><span lang="<?= esc_attr($code) ?>"><?= esc_html($source ?: label($lang, 'No description in the source.')) ?></span></p>
                    <?php foreach (LEVEL_FIELDS as $key => $label): $fieldId = 'sa-level-' . $id . '-' . $code . '-' . $key; ?>
                        <label class="sa-field" for="<?= esc_attr($fieldId) ?>"><?= esc_html(label($lang, $label)) ?></label>
                        <textarea id="<?= esc_attr($fieldId) ?>" name="<?= esc_attr(OPTION . '[course_levels][' . $id . '][' . $code . '][' . $key . ']') ?>" lang="<?= esc_attr($code) ?>" rows="4" maxlength="<?= LEVEL_TEXT_LIMIT ?>" aria-describedby="sa-level-help"><?= esc_textarea($settings['course_levels'][$id][$code][$key] ?? '') ?></textarea>
                    <?php endforeach; ?>
                    <?php if ($level['variants'][$code] ?? []): ?>
                        <h4><?= esc_html(label($lang, 'Course-specific prerequisites in RegiNor')) ?></h4>
                        <ul class="sa-level-variants" lang="<?= esc_attr($code) ?>">
                        <?php foreach ($level['variants'][$code] as $variant): ?>
                            <li><strong><?= esc_html(implode(' · ', $variant['courses'])) ?></strong><span><?= esc_html($variant['text']) ?></span></li>
                        <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <input type="hidden" name="<?= esc_attr(OPTION) ?>[_levels_complete]" value="1">
    <?php
}
