<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

const FIGURES = ['Guiro' => 'Güiro', 'Sving' => 'Sving', 'Conga' => 'Conga', 'Campana' => 'Campana', 'Piano' => 'Piano', 'Kontrabass' => 'Kontrabass', 'Timbales' => 'Timbales', 'Bongos' => 'Bongos', 'Maracas' => 'Maracas', 'Mikrofon' => 'Mikrofon'];
const AUDIENCES = ['everyone' => 'All visitors', 'logged_in' => 'Logged-in users only', 'admins' => 'Administrators only'];
const CORNERS = ['bottom-right' => 'Bottom right', 'bottom-left' => 'Bottom left', 'top-right' => 'Top right', 'top-left' => 'Top left'];
const TABS = ['assistant' => 'Assistant', 'pages' => 'Pages and languages', 'context' => 'Page context', 'invitations' => 'Invitations', 'levels' => 'Course levels', 'contacts' => 'Recipients', 'memberships' => 'Membership products', 'knowledge' => 'Questions and calendar', 'statistics' => 'Search statistics'];
const DESTINATIONS = ['courses' => 'Courses', 'membership' => 'Membership', 'contact' => 'Contact', 'faq' => 'Questions and answers', 'events' => 'Calendar'];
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
        foreach (['size_desktop', 'size_mobile'] as $field) {
            $value = filter_var($input[$field] ?? null, FILTER_VALIDATE_INT);
            if ($value !== false) $clean[$field] = max(50, min(220, $value));
        }
        $gap = filter_var($input['label_gap'] ?? null, FILTER_VALIDATE_INT);
        if ($gap !== false) $clean['label_gap'] = max(-80, min(120, $gap));
        $clean['shortcuts_enabled'] = !empty($input['shortcuts_enabled']);
        $clean['shortcuts_replace'] = !empty($input['shortcuts_replace']);
        if (isset($input['shortcuts_selector']) && is_string($input['shortcuts_selector'])) {
            $clean['shortcuts_selector'] = trim(mb_substr(sanitize_text_field($input['shortcuts_selector']), 0, 200)) ?: '.AppMenu';
        }
        if (isset($input['seasons'])) {
            $clean['seasons'] = sanitize_seasons($input['seasons'], $clean['seasons']);
        }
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
            foreach (array_keys(LANGUAGES) as $lang) {
                $clean['pages'][$key][$lang] = absint($input['pages'][$key][$lang] ?? 0);
            }
        }
    }
    if ($section === 'statistics' || $section === 'all') $clean['search_statistics'] = !empty($input['search_statistics']);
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
    if (($section === 'all' || $section === 'knowledge') && isset($input['faq_aliases_text'])) {
        $aliases = [];
        $valid = is_string($input['faq_aliases_text']) && strlen($input['faq_aliases_text']) <= 50000;
        foreach ($valid ? preg_split('/\R/', trim($input['faq_aliases_text'])) : [] as $line) {
            if (trim($line) === '') continue;
            $parts = array_map('trim', explode('|', $line, 3));
            if (count($parts) !== 3 || !isset(LANGUAGES[$parts[0]]) || !ctype_digit($parts[1])
                || !public_faq((int) $parts[1]) || !$parts[2] || mb_strlen($parts[2]) > 200 || count($aliases) >= 200) {
                $valid = false; break;
            }
            $aliases[] = ['lang' => $parts[0], 'id' => (int) $parts[1], 'phrase' => sanitize_text_field($parts[2])];
        }
        if ($valid) $clean['faq_aliases'] = $aliases;
        else add_settings_error(OPTION, 'aliases_invalid', label(admin_language(), 'Check the synonym format and published FAQ IDs. Previous synonyms were kept.'));
    }
    if (($section === 'context' || $section === 'all') && isset($input['context_rules'])) {
        try { $clean['context_rules'] = validate_context_rules($input['context_rules']); }
        catch (\InvalidArgumentException) { add_settings_error(OPTION, 'context_invalid', label(admin_language(), 'Check page mappings and required IDs. Previous mappings were kept.')); }
    } elseif ($section === 'context') $clean['context_rules'] = [];
    if ($section === 'levels' || ($section === 'all' && isset($input['course_levels']))) {
        try { $clean['course_levels'] = sanitize_course_levels($input, $clean['course_levels']); }
        catch (\InvalidArgumentException) { add_settings_error(OPTION, 'levels_invalid', label(admin_language(), 'Check the level texts. Previous descriptions were kept.')); }
    }
    if ($section === 'invitations' || ($section === 'all' && isset($input['invitations']))) {
        try { $clean['invitations'] = validate_invitations($input['invitations'] ?? []); }
        catch (\InvalidArgumentException) { add_settings_error(OPTION, 'invitations_invalid', label(admin_language(), 'Check invitation fields, pilot pages and Oslo times. Previous invitations were kept.')); }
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
            'rule_es' => sanitize_text_field($row['rule_es'] ?? ''),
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
                'context' => context_settings($settings, $lang),
                'invitations' => invitation_settings($settings, $lang),
                'levels' => course_level_settings($settings, $lang),
                'contacts' => contact_settings($settings, $lang),
                'memberships' => membership_settings($settings, $lang),
                'knowledge' => knowledge_settings($settings, $lang),
                'statistics' => statistics_settings($settings, $lang),
            };
            submit_button(label($lang, 'Save changes'));
            ?>
        </form>
        <?php if ($tab === 'knowledge') knowledge_test($lang); ?>
        <?php if ($tab === 'context') context_preview($lang); ?>
        <?php if ($tab === 'invitations') invitation_preview_form($lang); ?>
        <?php if ($tab === 'statistics') statistics_report($lang); ?>
    </div>
    <?php
}

function knowledge_settings(array $settings, string $lang): void
{
    $lines = array_map(static fn ($alias) => $alias['lang'] . ' | ' . $alias['id'] . ' | ' . $alias['phrase'], $settings['faq_aliases']);
    ?>
    <section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Approved FAQ synonyms')) ?></h2>
        <p id="sa-alias-help"><?= esc_html(label($lang, 'One line per synonym: language | published FAQ ID | phrase. Languages: nb, en or es. Up to 200 lines.')) ?></p>
        <textarea name="<?= esc_attr(OPTION) ?>[faq_aliases_text]" rows="10" class="large-text" aria-describedby="sa-alias-help" aria-label="<?= esc_attr(label($lang, 'Approved FAQ synonyms')) ?>"><?= esc_textarea(implode("\n", $lines)) ?></textarea>
        <h3><?= esc_html(label($lang, 'Last successful source read')) ?></h3>
        <?php foreach (['courses' => 'Courses', 'faq' => 'Questions and answers', 'events' => 'Calendar', 'beat' => 'SalsaNor Beat'] as $source => $name):
            $time = (int) get_option('sa_last_read_' . $source, 0); ?>
            <p><?= esc_html(label($lang, $name)) ?>: <?= esc_html($time ? wp_date('Y-m-d H:i T', $time, oslo()) : label($lang, 'Not read yet')) ?></p>
        <?php endforeach; ?>
    </section>
    <?php
}

function knowledge_test(string $lang): void
{
    ?>
    <section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Test a phrase')) ?></h2>
        <p><?= esc_html(label($lang, 'Uses saved synonyms and public sources. The phrase is not stored.')) ?></p>
        <form data-sa-test data-endpoint="<?= esc_url(rest_url(REST . '/ask')) ?>"
            data-loading="<?= esc_attr(label($lang, 'Loading …')) ?>" data-error="<?= esc_attr(label($lang, 'Questions could not be loaded. Use the FAQ archive or contact us.')) ?>">
            <label><?= esc_html(label($lang, 'Language')) ?> <select name="lang"><option value="nb">Norsk</option><option value="en">English</option><option value="es">Español</option></select></label>
            <label><?= esc_html(label($lang, 'Question')) ?> <input name="query" maxlength="200" required type="search"></label>
            <button class="button" type="submit"><?= esc_html(label($lang, 'Test a phrase')) ?></button>
            <div data-sa-test-result role="status"></div>
        </form>
    </section>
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
        <h2><?= esc_html(label($lang, 'Assistant size')) ?></h2>
        <p><?= esc_html(label($lang, '100% keeps the current responsive size. Small screens still limit the figure to the available space.')) ?></p>
        <div class="sa-field-grid">
        <?php foreach (['size_desktop' => 'Desktop size (%)', 'size_mobile' => 'Mobile size (%)'] as $key => $title): ?>
            <label class="sa-field"><?= esc_html(label($lang, $title)) ?>
                <input type="number" name="<?= esc_attr(OPTION . "[$key]") ?>" value="<?= (int) $settings[$key] ?>" min="50" max="220" step="5" required>
            </label>
        <?php endforeach; ?>
        </div>
        <label class="sa-field" for="sa-label-gap"><?= esc_html(label($lang, 'Distance between figure and Help pill (px)')) ?>
            <input id="sa-label-gap" type="number" name="<?= esc_attr(OPTION) ?>[label_gap]" value="<?= (int) $settings['label_gap'] ?>" min="-80" max="120" step="1" required aria-describedby="sa-label-gap-help">
        </label>
        <p id="sa-label-gap-help" class="description"><?= esc_html(label($lang, '0 keeps the current spacing. Positive values add space; negative values bring the pill closer. Applies to mobile and desktop. Overlap is limited for small figures.')) ?></p>
    </section>
    <section class="sa-settings-box">
        <h2><?= esc_html(label($lang, 'Existing shortcut menu')) ?></h2>
        <p><?= esc_html(label($lang, 'The assistant can open your existing shortcut menu. It does not create a second menu.')) ?></p>
        <label class="sa-switch"><input type="checkbox" name="<?= esc_attr(OPTION) ?>[shortcuts_enabled]" value="1" <?php checked($settings['shortcuts_enabled']); ?>><?= esc_html(label($lang, 'Show a shortcuts button in the assistant')) ?></label>
        <label class="sa-field" for="sa-shortcuts-selector"><?= esc_html(label($lang, 'CSS selector for Show shortcuts')) ?>
            <input id="sa-shortcuts-selector" type="text" name="<?= esc_attr(OPTION) ?>[shortcuts_selector]" maxlength="200" value="<?= esc_attr($settings['shortcuts_selector']) ?>" placeholder=".AppMenu" autocomplete="off" spellcheck="false" aria-describedby="sa-shortcuts-help sa-shortcuts-error"
                data-selector-error="<?= esc_attr(label($lang, 'Enter a valid CSS selector, for example .AppMenu or #menu-button.')) ?>">
        </label>
        <p id="sa-shortcuts-help" class="description"><?= esc_html(label($lang, 'Use the same selector as Avada Off Canvas → Triggers → On Click → Element Selector, for example .AppMenu. A simple class is added to Show shortcuts, so no separate Avada button is needed. An existing opener can also be selected with #menu-button or .header .menu-button.')) ?></p>
        <p id="sa-shortcuts-error" class="description" role="status" hidden></p>
        <p class="description"><?= esc_html(label($lang, 'The off-canvas menu must still be published and loaded on the relevant pages for all visitors.')) ?></p>
        <label class="sa-switch"><input type="checkbox" name="<?= esc_attr(OPTION) ?>[shortcuts_replace]" value="1" <?php checked($settings['shortcuts_replace']); ?>><?= esc_html(label($lang, 'Hide the old opener when the menu is connected')) ?></label>
    </section>
    <?php season_settings($settings, $lang); ?>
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
    <?php foreach (LANGUAGES as $language => $name):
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
                <?php foreach (['year' => ['Membership year', 'number'], 'url' => ['Registration form URL', 'url'], 'from' => ['First sales day', 'date'], 'until' => ['First closed day', 'date'], 'confirmed' => ['Last verified', 'date'], 'rule_nb' => ['Validity in Norwegian', 'text'], 'rule_en' => ['Validity in English', 'text'], 'rule_es' => ['Validity in Spanish', 'text']] as $key => [$title, $type]): ?>
                    <label class="sa-field<?= $key === 'url' ? ' sa-wide' : '' ?>"><?= esc_html(label($lang, $title)) ?>
                        <input name="<?= esc_attr($field . "[$key]") ?>" type="<?= esc_attr($type) ?>" value="<?= esc_attr((string) ($row[$key] ?? '')) ?>">
                    </label>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endforeach;
}
