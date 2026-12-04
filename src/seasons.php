<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

const SEASON_PROPS = [
    'spring' => ['Spring flower', 'Spring_Daisy'],
    'summer' => ['Summer sunglasses', 'Summer_Sunglasses'],
    'autumn' => ['Autumn scarf', 'Autumn_Scarf'],
    'christmas' => ['Christmas hat', 'Christmas_Santa_Hat'],
    'halloween' => ['Halloween', 'Halloween_Hat'],
    'newyear' => ['New Year', 'New_Year_Party'],
    'easter' => ['Easter', 'Easter_Ears'],
    'winter' => ['Winter', 'Winter_Beanie'],
    'congress' => ['Rueda Congress', 'Congress_Pass'],
    'nationalday' => ['Norwegian Constitution Day', 'Norway_Rosette'],
];

function sanitize_seasons($input, array $previous): array
{
    if (!is_array($input)) {
        return $previous;
    }
    $result = [];
    $active = [];
    foreach (SEASON_PROPS as $key => $_) {
        $row = is_array($input[$key] ?? null) ? $input[$key] : [];
        $from = is_string($row['from'] ?? null) ? date_setting($row['from']) : '';
        $until = is_string($row['until'] ?? null) ? date_setting($row['until']) : '';
        $enabled = !empty($row['enabled']);
        if ($enabled && (!$from || !$until || $from >= $until)) {
            add_settings_error(OPTION, 'season_dates', label(admin_language(), 'Each enabled season needs a start date and a later end date.'));
            return $previous;
        }
        $result[$key] = compact('enabled', 'from', 'until');
        if ($enabled) {
            foreach ($active as $other) {
                if ($from < $other['until'] && $until > $other['from']) {
                    add_settings_error(OPTION, 'season_overlap', label(admin_language(), 'Season periods cannot overlap. Previous season settings were kept.'));
                    return $previous;
                }
            }
            $active[] = $result[$key];
        }
    }
    return $result;
}

/** Start is inclusive; end is exclusive, at midnight in Europe/Oslo. */
function appearance(?\DateTimeImmutable $clock = null, ?array $settings = null): array
{
    $settings ??= options();
    $clock = ($clock ?? now())->setTimezone(oslo());
    $today = $clock->format('Y-m-d');
    $season = '';
    $next = null;
    foreach (SEASON_PROPS as $key => $_) {
        $row = $settings['seasons'][$key] ?? [];
        if (empty($row['enabled'])) {
            continue;
        }
        $from = date_setting((string) ($row['from'] ?? ''));
        $until = date_setting((string) ($row['until'] ?? ''));
        if (!$from || !$until || $from >= $until) {
            continue;
        }
        foreach ([$from, $until] as $boundary) {
            $time = (new \DateTimeImmutable($boundary, oslo()))->getTimestamp();
            if ($time > $clock->getTimestamp()) {
                $next = $next === null ? $time : min($next, $time);
            }
        }
        if ($from <= $today && $today < $until) {
            $season = $key;
        }
    }
    $figure = isset(FIGURES[$settings['figure'] ?? '']) ? $settings['figure'] : 'Guiro';
    return ['enabled' => (bool) ($settings['enabled'] ?? true), 'figure' => $figure, 'season' => $season, 'now' => $clock->getTimestamp(), 'expires_at' => $next,
        'size_desktop' => (int) ($settings['size_desktop'] ?? 100), 'size_mobile' => (int) ($settings['size_mobile'] ?? 100),
        'label_gap' => max(-80, min(120, (int) ($settings['label_gap'] ?? 0)))];
}

function season_settings(array $settings, string $lang): void
{
    ?>
    <section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Seasonal accessories')) ?></h2>
        <p><?= esc_html(label($lang, 'Periods use Oslo time. The end date is the first day without the accessory. Dates include the year; periods do not repeat automatically.')) ?></p>
        <?php foreach (SEASON_PROPS as $key => [$title, $_]):
            $row = $settings['seasons'][$key] ?? [];
            $field = OPTION . '[seasons][' . $key . ']'; ?>
            <fieldset class="sa-settings-box">
                <legend><?= esc_html(label($lang, $title)) ?></legend>
                <label><input type="checkbox" name="<?= esc_attr($field) ?>[enabled]" value="1" <?php checked(!empty($row['enabled'])); ?>> <?= esc_html(label($lang, 'Enable accessory')) ?></label>
                <div class="sa-field-grid">
                    <?php foreach (['from' => 'First day with accessory', 'until' => 'First day without accessory'] as $date => $caption): ?>
                        <label class="sa-field"><?= esc_html(label($lang, $caption)) ?>
                            <input type="date" name="<?= esc_attr($field . '[' . $date . ']') ?>" value="<?= esc_attr($row[$date] ?? '') ?>">
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endforeach; ?>
    </section>
    <?php
}
