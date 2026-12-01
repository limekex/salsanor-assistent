<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

const FIGURES = ['Guiro' => 'Güiro', 'Sving' => 'Sving', 'Conga' => 'Conga', 'Campana' => 'Campana'];
const AUDIENCES = [
    'everyone' => 'Alle besøkende',
    'logged_in' => 'Kun innloggede brukere',
    'admins' => 'Kun administratorer',
];

function register_settings(): void
{
    register_setting(OPTION, OPTION, ['type' => 'array', 'sanitize_callback' => __NAMESPACE__ . '\\sanitize_settings']);
}

function date_setting(string $date): string
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
        && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        return $date;
    }
    return '';
}

function sanitize_settings($input): array
{
    $old = options();
    $clean = defaults();
    $clean['enabled'] = !empty($input['enabled']);
    $audience = $input['audience'] ?? null;
    $clean['audience'] = is_string($audience) && isset(AUDIENCES[$audience]) ? $audience : $old['audience'];
    $figure = sanitize_key($input['figure'] ?? '');
    foreach (FIGURES as $key => $name) {
        if (strtolower($key) === $figure) {
            $clean['figure'] = $key;
        }
    }
    foreach (['courses', 'membership', 'contact'] as $key) {
        foreach (['nb', 'en'] as $lang) {
            $clean['pages'][$key][$lang] = absint($input['pages'][$key][$lang] ?? 0);
        }
    }
    foreach ($clean['contacts'] as $key => $email) {
        $address = sanitize_email($input['contacts'][$key] ?? '');
        $clean['contacts'][$key] = is_email($address) ? $address : $old['contacts'][$key];
    }
    // Keep the submitted order of the three approved roles.
    $ordered = [];
    foreach ($input['contact_order'] ?? [] as $key) {
        if (is_string($key) && isset($clean['contacts'][$key])) {
            $ordered[$key] = $clean['contacts'][$key];
        }
    }
    $clean['contacts'] = $ordered + $clean['contacts'];
    $clean['memberships'] = [];
    foreach (array_slice((array) ($input['memberships'] ?? []), 0, 20) as $row) {
        if (empty($row['url'])) {
            continue;
        }
        $url = https_url((string) $row['url']);
        $type = ($row['type'] ?? '') === 'ung' ? 'ung' : 'regular';
        $year = $type === 'regular' ? absint($row['year'] ?? 0) : 0;
        $from = date_setting((string) ($row['from'] ?? ''));
        $until = date_setting((string) ($row['until'] ?? ''));
        $confirmed = date_setting((string) ($row['confirmed'] ?? ''));
        if (!$url || (!$from && !empty($row['from'])) || (!$until && !empty($row['until']))
            || ($from && $until && $from >= $until) || !$confirmed
            || ($type === 'regular' && ($year < 2000 || $year > 9998 || !$until || $until > sprintf('%04d-01-01', $year + 1)))) {
            add_settings_error(OPTION, 'membership_invalid', 'Kontroller medlemsår, salgsdatoer, bekreftelsesdato og HTTPS-adresse. Tidligere medlemsmål er beholdt.');
            $clean['memberships'] = $old['memberships'];
            break;
        }
        $clean['memberships'][] = compact('type', 'year', 'from', 'until', 'confirmed', 'url') + [
            'rule_nb' => sanitize_text_field($row['rule_nb'] ?? ''),
            'rule_en' => sanitize_text_field($row['rule_en'] ?? ''),
        ];
    }
    return $clean;
}

function settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = options();
    $prefix = OPTION;
    ?>
    <div class="wrap">
        <h1>SalsaNor-assistent</h1>
        <form action="options.php" method="post">
            <?php settings_fields(OPTION); ?>
            <h2>Assistent og synlighet</h2>
            <p><label><input type="checkbox" name="<?= esc_attr($prefix) ?>[enabled]" value="1" <?php checked($settings['enabled']); ?>> Aktiver assistenten</label></p>
            <p><label>Aktiv assistent <select name="<?= esc_attr($prefix) ?>[figure]">
                <?php foreach (FIGURES as $key => $name): ?>
                    <option value="<?= esc_attr($key) ?>" <?php selected($settings['figure'], $key); ?>><?= esc_html($name) ?></option>
                <?php endforeach; ?>
            </select></label></p>
            <p><label>Hvem kan se assistenten? <select name="<?= esc_attr($prefix) ?>[audience]">
                <?php foreach (AUDIENCES as $key => $name): ?>
                    <option value="<?= esc_attr($key) ?>" <?php selected($settings['audience'], $key); ?>><?= esc_html($name) ?></option>
                <?php endforeach; ?>
            </select></label></p>
            <h2>Landingssider</h2>
            <p>Standard bruker de publiserte adressene på salsanor.no. Når norsk side er valgt, kan WPML finne engelsk oversettelse.</p>
            <?php foreach (['courses' => 'Kurs', 'membership' => 'Medlemskap', 'contact' => 'Kontakt'] as $key => $name): ?>
                <?php foreach (['nb' => 'norsk', 'en' => 'engelsk'] as $lang => $language): ?>
                    <?php $id = 'sa-' . $key . '-' . $lang; ?>
                    <p><label for="<?= esc_attr($id) ?>"><?= esc_html($name . ' · ' . $language) ?></label>
                    <?php wp_dropdown_pages(['name' => $prefix . "[pages][$key][$lang]", 'id' => $id, 'selected' => $settings['pages'][$key][$lang] ?? 0, 'show_option_none' => 'Standard', 'option_none_value' => '0', 'suppress_filters' => true]); ?></p>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <h2>Kontaktmottakere</h2>
            <?php foreach ($settings['contacts'] as $key => $email): ?>
                <p><label><?= esc_html(['norway' => 'Norge', 'oslo' => 'Oslo kurs', 'trondheim' => 'Trondheim'][$key]) ?>
                    <input type="email" name="<?= esc_attr($prefix . "[contacts][$key]") ?>" value="<?= esc_attr($email) ?>" required>
                </label></p>
            <?php endforeach; ?>
            <?php for ($position = 0; $position < 3; $position++): ?>
                <label><?= esc_html('Rekkefølge ' . ($position + 1)) ?>
                    <select name="<?= esc_attr($prefix) ?>[contact_order][]">
                    <?php foreach (['norway' => 'Norge', 'oslo' => 'Oslo kurs', 'trondheim' => 'Trondheim'] as $key => $name): ?>
                        <option value="<?= esc_attr($key) ?>" <?php selected(array_keys($settings['contacts'])[$position], $key); ?>><?= esc_html($name) ?></option>
                    <?php endforeach; ?>
                    </select>
                </label>
            <?php endfor; ?>
            <h2>Medlemsprodukter</h2>
            <p>Første salgsdag er inkludert, sluttdato er eksklusiv (Oslo-tid). Årsprodukter trenger sluttdato. Tøm URL-feltet for å fjerne en rad.</p>
            <?php foreach (array_slice([...$settings['memberships'], []], 0, 20) as $index => $row): ?>
                <?php $field = $prefix . "[memberships][$index]"; ?>
                <fieldset style="margin-block: 1em">
                    <legend><?= esc_html('Medlemsprodukt ' . ($index + 1)) ?></legend>
                    <label>Type <select name="<?= esc_attr($field) ?>[type]">
                        <option value="regular">Ordinært</option>
                        <option value="ung" <?php selected($row['type'] ?? '', 'ung'); ?>>UNG</option>
                    </select></label>
                    <?php foreach (['year' => ['Medlemsår', 'number'], 'url' => ['Godkjent skjema', 'url'], 'from' => ['Første salgsdag', 'date'], 'until' => ['Første stengte dag', 'date'], 'confirmed' => ['Sist bekreftet', 'date'], 'rule_nb' => ['Gyldighet (norsk)', 'text'], 'rule_en' => ['Gyldighet (engelsk)', 'text']] as $key => [$title, $type]): ?>
                        <label><?= esc_html($title) ?> <input name="<?= esc_attr($field . "[$key]") ?>" type="<?= esc_attr($type) ?>" value="<?= esc_attr((string) ($row[$key] ?? '')) ?>"></label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
