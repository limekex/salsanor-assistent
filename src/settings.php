<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

const FIGURES = ['Guiro' => 'Güiro', 'Sving' => 'Sving', 'Conga' => 'Conga', 'Campana' => 'Campana'];
const AUDIENCES = ['everyone' => 'All visitors', 'logged_in' => 'Logged-in users only', 'admins' => 'Administrators only'];
const CORNERS = ['bottom-right' => 'Bottom right', 'bottom-left' => 'Bottom left', 'top-right' => 'Top right', 'top-left' => 'Top left'];
const TABS = ['assistant' => 'Assistant', 'pages' => 'Pages and languages', 'contacts' => 'Recipients', 'memberships' => 'Membership products'];
const DESTINATIONS = ['courses' => 'Courses', 'membership' => 'Membership', 'contact' => 'Contact'];
const RECIPIENTS = ['norway' => 'Norway', 'oslo' => 'Oslo courses', 'trondheim' => 'Trondheim'];
const MAX_OFFSET = 400;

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

function admin_language(): string
{
    return supported_language(get_user_locale()) ?? language();
}

function sanitize_settings($input): array
{
    $clean = options();
    if (!is_array($input)) {
        return $clean;
    }
    $section = $input['_section'] ?? 'all';
    if (!is_string($section) || ($section !== 'all' && !isset(TABS[$section]))) {
        return $clean;
    }
    if ($section === 'all' || $section === 'assistant') {
        $clean['enabled'] = !empty($input['enabled']);
        foreach (['figure' => FIGURES, 'audience' => AUDIENCES, 'corner' => CORNERS] as $field => $allowed) {
            $value = $input[$field] ?? null;
            if (is_string($value) && isset($allowed[$value])) {
                $clean[$field] = $value;
            }
        }
        foreach (['offset_x', 'offset_y'] as $field) {
            $value = filter_var($input[$field] ?? null, FILTER_VALIDATE_INT);
            if ($value !== false) {
                $clean[$field] = max(0, min(MAX_OFFSET, $value));
            }
        }
    }
    if ($section === 'all' || $section === 'pages') {
        foreach (DESTINATIONS as $key => $_) {
            foreach (['nb', 'en'] as $lang) {
                $clean['pages'][$key][$lang] = absint($input['pages'][$key][$lang] ?? 0);
            }
        }
    }
    if ($section === 'all' || $section === 'contacts') {
        $contacts = $clean['contacts'];
        $ordered = [];
        foreach ($input['contact_order'] ?? array_keys((array) ($input['contacts'] ?? [])) as $key) {
            if (is_string($key) && isset(RECIPIENTS[$key])) {
                $ordered[$key] = $contacts[$key];
            }
        }
        $contacts = $ordered + $contacts;
        foreach ($contacts as $key => $email) {
            $address = sanitize_email($input['contacts'][$key] ?? '');
            $contacts[$key] = is_email($address) ? $address : $email;
        }
        if (isset($input['priority']) && is_array($input['priority'])) {
            // PHP's stable sort preserves the existing order for equal priorities.
            $priority = $input['priority'];
            uksort($contacts, static fn ($a, $b) => (int) ($priority[$a] ?? 3) <=> (int) ($priority[$b] ?? 3));
        }
        $clean['contacts'] = $contacts;
    }
    if ($section === 'all' || $section === 'memberships') {
        $clean['memberships'] = sanitize_products((array) ($input['memberships'] ?? []), $clean['memberships']);
    }
    return $clean;
}

function sanitize_products(array $rows, array $previous): array
{
    $products = [];
    foreach (array_slice($rows, 0, 20) as $row) {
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
            add_settings_error(OPTION, 'membership_invalid', esc_html(label(admin_language(), 'Check the membership year, dates and HTTPS address before saving this product.')));
            return $previous;
        }
        $products[] = compact('type', 'year', 'from', 'until', 'confirmed', 'url') + [
            'rule_nb' => sanitize_text_field($row['rule_nb'] ?? ''),
            'rule_en' => sanitize_text_field($row['rule_en'] ?? ''),
        ];
    }
    return $products;
}

function settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $tab = sanitize_key(wp_unslash($_GET['tab'] ?? 'assistant'));
    $tab = isset(TABS[$tab]) ? $tab : 'assistant';
    $lang = admin_language();
    $settings = options();
    ?>
    <div class="wrap sa-settings">
        <h1>SalsaNor-assistent</h1>
        <nav class="nav-tab-wrapper" aria-label="<?= esc_attr(label($lang, 'SalsaNor assistant settings')) ?>">
            <?php foreach (TABS as $key => $title): ?>
                <a class="nav-tab<?= $key === $tab ? ' nav-tab-active' : '' ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>
                    href="<?= esc_url(add_query_arg(['page' => 'salsanor-assistent', 'tab' => $key], admin_url('options-general.php'))) ?>"><?= esc_html(label($lang, $title)) ?></a>
            <?php endforeach; ?>
        </nav>
        <form action="<?= esc_url(admin_url('options.php')) ?>" method="post">
            <?php settings_fields(OPTION); ?>
            <input type="hidden" name="<?= esc_attr(OPTION) ?>[_section]" value="<?= esc_attr($tab) ?>">
            <?php
            match ($tab) {
                'assistant' => assistant_settings($settings, $lang),
                'pages' => page_settings($settings, $lang),
                'contacts' => contact_settings($settings, $lang),
                'memberships' => membership_settings($settings, $lang),
            };
            submit_button(label($lang, 'Save changes'));
            ?>
        </form>
    </div>
    <?php
}

function choices(array $items, string $current, string $lang): void
{
    foreach ($items as $value => $title) {
        ?><option value="<?= esc_attr($value) ?>" <?php selected($current, $value); ?>><?= esc_html(label($lang, $title)) ?></option><?php
    }
}

function assistant_settings(array $settings, string $lang): void
{
    ?>
    <section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Visibility')) ?></h2>
        <label class="sa-switch"><input type="checkbox" name="<?= esc_attr(OPTION) ?>[enabled]" value="1" <?php checked($settings['enabled']); ?>>
            <?= esc_html(label($lang, 'Enable assistant')) ?></label>
        <label class="sa-field"><?= esc_html(label($lang, 'Who can see the assistant?')) ?>
            <select name="<?= esc_attr(OPTION) ?>[audience]"><?php choices(AUDIENCES, $settings['audience'], $lang); ?></select>
        </label>
    </section>
    <fieldset class="sa-settings-box sa-figures">
        <legend><?= esc_html(label($lang, 'Active assistant')) ?></legend>
        <div class="sa-picks">
            <?php foreach (FIGURES as $key => $name): ?>
                <label class="sa-pick">
                    <input type="radio" name="<?= esc_attr(OPTION) ?>[figure]" value="<?= esc_attr($key) ?>" <?php checked($settings['figure'], $key); ?>>
                    <img src="<?= esc_url(plugins_url('assets/figures/SalsaNor-' . $key . '-A-pose.png', FILE)) ?>" alt="">
                    <span><?= esc_html($name) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Position on screen')) ?></h2>
        <div class="sa-field-grid">
            <label class="sa-field"><?= esc_html(label($lang, 'Corner')) ?>
                <select name="<?= esc_attr(OPTION) ?>[corner]"><?php choices(CORNERS, $settings['corner'], $lang); ?></select>
            </label>
            <?php foreach (['offset_x' => 'Distance from side (px)', 'offset_y' => 'Distance from top or bottom (px)'] as $key => $title): ?>
                <label class="sa-field"><?= esc_html(label($lang, $title)) ?>
                    <input type="number" name="<?= esc_attr(OPTION . "[$key]") ?>" value="<?= (int) $settings[$key] ?>" min="0" max="<?= MAX_OFFSET ?>" step="1" required>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="description"><?= esc_html(label($lang, 'The offsets apply to the selected corner on mobile and desktop.')) ?></p>
    </section>
    <?php
}

function page_settings(array $settings, string $lang): void
{
    ?>
    <p><?= esc_html(label($lang, 'Choose a page for each destination. WPML can find its translation automatically.')) ?></p>
    <div class="sa-language-grid">
    <?php foreach (['nb' => 'Norwegian', 'en' => 'English'] as $language => $name):
        $pages = with_site_language(site_language($language), static fn () => get_pages([
            'sort_column' => 'post_title', 'hierarchical' => false, 'post_status' => 'publish',
        ]));
        $titles = [];
        foreach ($pages as $page) {
            if ($page->post_password === '') {
                $titles[$page->ID] = $page->post_title;
            }
        } ?>
        <section class="sa-settings-box">
            <h2><?= esc_html(label($lang, $name)) ?></h2>
            <?php foreach (DESTINATIONS as $key => $title):
                $selected = (int) ($settings['pages'][$key][$language] ?? 0);
                $choices = $titles;
                if ($selected && !isset($choices[$selected])) {
                    $choices[$selected] = sprintf(label($lang, 'Unavailable page (#%d)'), $selected);
                } ?>
                <label class="sa-field"><?= esc_html(label($lang, $title)) ?>
                    <select name="<?= esc_attr(OPTION . "[pages][$key][$language]") ?>">
                        <option value="0"><?= esc_html(label($lang, 'Automatic')) ?></option>
                        <?php foreach ($choices as $id => $pageTitle): ?>
                            <option value="<?= (int) $id ?>" <?php selected($selected, $id); ?>><?= esc_html($pageTitle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
    </div>
    <?php
}

function contact_settings(array $settings, string $lang): void
{
    $position = 0;
    foreach ($settings['contacts'] as $key => $email): ?>
        <section class="sa-settings-box">
            <h2><?= esc_html(label($lang, RECIPIENTS[$key])) ?></h2>
            <div class="sa-field-grid">
                <label class="sa-field"><?= esc_html(label($lang, 'Email address')) ?>
                    <input type="email" name="<?= esc_attr(OPTION . "[contacts][$key]") ?>" value="<?= esc_attr($email) ?>" required>
                </label>
                <label class="sa-field"><?= esc_html(label($lang, 'Position in list')) ?>
                    <input type="number" name="<?= esc_attr(OPTION . "[priority][$key]") ?>" min="1" max="3" value="<?= ++$position ?>" required>
                </label>
            </div>
        </section>
    <?php endforeach;
}

function membership_settings(array $settings, string $lang): void
{
    ?>
    <p><?= esc_html(label($lang, 'The end date is the first closed day, in Oslo time. Clear the form URL to remove a product.')) ?></p>
    <?php foreach (array_slice([...$settings['memberships'], []], 0, 20) as $index => $row):
        $field = OPTION . "[memberships][$index]";
        $title = !$row ? label($lang, 'New product') : ($row['type'] === 'ung' ? 'SalsaNor UNG' : sprintf(label($lang, 'Regular membership %d'), $row['year']));
        ?>
        <details class="sa-settings-box sa-product">
            <summary><?= esc_html($title) ?></summary>
            <div class="sa-field-grid">
                <label class="sa-field"><?= esc_html(label($lang, 'Product type')) ?>
                    <select name="<?= esc_attr($field) ?>[type]">
                        <option value="regular"><?= esc_html(label($lang, 'Regular')) ?></option>
                        <option value="ung" <?php selected($row['type'] ?? '', 'ung'); ?>>UNG</option>
                    </select>
                </label>
                <?php foreach (['year' => ['Membership year', 'number'], 'url' => ['Registration form URL', 'url'], 'from' => ['First sales day', 'date'], 'until' => ['First closed day', 'date'], 'confirmed' => ['Last verified', 'date'], 'rule_nb' => ['Validity in Norwegian', 'text'], 'rule_en' => ['Validity in English', 'text']] as $key => [$title, $type]): ?>
                    <label class="sa-field<?= $key === 'url' ? ' sa-wide' : '' ?>"><?= esc_html(label($lang, $title)) ?>
                        <input name="<?= esc_attr($field . "[$key]") ?>" type="<?= esc_attr($type) ?>" value="<?= esc_attr((string) ($row[$key] ?? '')) ?>">
                    </label>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endforeach;
}
