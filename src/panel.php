<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

function public_panel(): bool
{
    $settings = options();
    if (!$settings['enabled'] || is_admin() || is_preview() || is_feed() || is_embed()
        || isset($_GET['rnl_station']) || isset($_GET['rnl_dashboard']) || get_query_var('rnl_station') || get_query_var('rnl_dashboard')) {
        return false;
    }
    $allowed = match ($settings['audience']) {
        'everyone' => true,
        'logged_in' => is_user_logged_in(),
        'admins' => current_user_can('manage_options'),
        default => false,
    };
    return $allowed && (bool) apply_filters('salsanor_assistent_show_panel', true);
}

function panel_cache_headers(array $headers): array
{
    if (options()['audience'] === 'everyone' || !public_panel()) {
        return $headers;
    }

    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    do_action('litespeed_control_set_nocache', 'SalsaNor-assistent med begrenset synlighet');
    unset($headers['ETag']);
    return array_replace($headers, wp_get_nocache_headers(), [
        'Cache-Control' => 'private, no-store, max-age=0',
        'CDN-Cache-Control' => 'no-store',
    ]);
}

/** Language domains serve the same WordPress files. Keep ES modules on the visitor's origin. */
function public_asset(string $path): string
{
    $url = plugins_url($path, FILE);
    if (!has_filter('wpml_home_url')) {
        return $url;
    }
    $home = wp_parse_url((string) apply_filters('wpml_home_url', get_option('home')));
    if (empty($home['host']) || !in_array($home['scheme'] ?? '', ['http', 'https'], true)) {
        return $url;
    }
    $port = isset($home['port']) ? ':' . $home['port'] : '';
    return $home['scheme'] . '://' . $home['host'] . $port . wp_make_link_relative($url);
}

function assets(): void
{
    if (!public_panel()) {
        return;
    }
    wp_enqueue_style('salsanor-assistent', public_asset('assets/panel.css'), [], (string) filemtime(dirname(FILE) . '/assets/panel.css'));
    wp_enqueue_script_module('salsanor-assistent', public_asset('assets/panel.js'), [], (string) filemtime(dirname(FILE) . '/assets/panel.js'));
}

function render_panel(): string
{
    static $rendered = false;
    if ($rendered || !public_panel()) {
        return '';
    }
    $rendered = true;
    $lang = language();
    $items = navigation($lang)['items'];
    $primary = $items['primary'];
    $settings = options();
    $figure = $settings['figure'];
    $figure = isset(FIGURES[$figure]) ? $figure : 'Guiro';
    $file = 'assets/figures/SalsaNor-' . $figure . '-A-pose.png';
    if (!is_readable(dirname(FILE) . '/' . $file)) {
        $figure = 'Guiro';
        $file = 'assets/figures/SalsaNor-Guiro-A-pose.png';
    }
    $strings = [
        'loading' => label($lang, 'Loading …'),
        'courseError' => label($lang, 'Courses could not be loaded. Visit the course listing or contact us.'),
        'memberError' => label($lang, 'Visit the membership page for current registration.'),
        'noCourses' => label($lang, 'No results. Try fewer filters or check the course listing for the next term.'),
        'count' => label($lang, 'Results: %d'),
        'started' => label($lang, 'The course has started'),
        'opens' => label($lang, 'Registration opens'),
        'copied' => label($lang, 'Email address copied.'),
        'copyError' => label($lang, 'The address is selected. Copy it using the keyboard or copy menu.'),
        'norwegian' => label($lang, 'In Norwegian'),
        'askHelp' => label($lang, 'Choose courses, membership or contact above.'),
        'price' => label($lang, 'See the registration form for the current price.'),
    ];
    ob_start();
    ?>
    <div id="salsanor-assistent" class="sa" lang="<?= esc_attr($lang) ?>"
        data-site-lang="<?= esc_attr(site_language($lang)) ?>" data-corner="<?= esc_attr($settings['corner']) ?>"
        style="--sa-offset-x: <?= (int) $settings['offset_x'] ?>px; --sa-offset-y: <?= (int) $settings['offset_y'] ?>px"
        data-courses="<?= esc_url(wp_make_link_relative(rest_url(REST . '/courses'))) ?>"
        data-navigation="<?= esc_url(wp_make_link_relative(rest_url(REST . '/navigation'))) ?>"
        data-strings="<?= esc_attr(wp_json_encode($strings)) ?>">
        <a id="salsanor-assistent-launcher" class="sa-launcher" href="#salsanor-assistent-menu">
            <?php if (is_readable(dirname(FILE) . '/' . $file)): ?>
                <span class="sa-figure" data-figure="<?= esc_attr($figure) ?>">
                    <img src="<?= esc_url(public_asset($file)) ?>" alt="" decoding="async"
                        width="<?= $figure === 'Guiro' ? 560 : 1440 ?>" height="<?= $figure === 'Guiro' ? 800 : 1520 ?>">
                </span>
            <?php endif; ?>
            <span class="sa-launcher-label"><?= esc_html(label($lang, 'Help')) ?></span>
        </a>
        <dialog id="salsanor-assistent-dialog" class="sa-dialog" aria-labelledby="salsanor-assistent-title"></dialog>
        <div id="salsanor-assistent-menu" class="sa-fallback" role="region" tabindex="-1" aria-labelledby="salsanor-assistent-title">
          <div class="sa-panel">
            <header class="sa-header">
                <span class="sa-portrait"></span>
                <h2 id="salsanor-assistent-title"><?= esc_html(label($lang, 'SalsaNor help')) ?></h2>
                <a class="sa-close" href="#salsanor-assistent-launcher" data-close><?= esc_html(label($lang, 'Close')) ?></a>
            </header>
            <div class="sa-body">
                <div class="sa-tools">
                    <button type="button" data-back hidden><?= esc_html(label($lang, 'Back')) ?></button>
                    <button type="button" data-mascot-sound aria-pressed="false" hidden><?= esc_html(label($lang, 'Mascot sound')) ?></button>
                </div>
                <div data-view="home">
                    <nav aria-label="<?= esc_attr(label($lang, 'SalsaNor help')) ?>">
                        <?php foreach ($primary as $key => $action): ?>
                            <a class="sa-action" data-go="<?= esc_attr($key) ?>" href="<?= esc_url($action['url']) ?>"><span><?= esc_html($action['label']) ?><?php if ($action['norwegian']): ?> (<?= esc_html($strings['norwegian']) ?>)<?php endif; ?></span></a>
                        <?php endforeach; ?>
                    </nav>
                    <form data-ask hidden>
                        <label><?= esc_html(label($lang, 'What do you need help with?')) ?>
                            <input name="question" type="search" maxlength="200" required>
                        </label>
                        <button type="submit"><?= esc_html(label($lang, 'Find help')) ?></button>
                        <p data-ask-status role="status"></p>
                    </form>
                </div>
                <section data-view="courses" hidden>
                    <h2 tabindex="-1"><?= esc_html(label($lang, 'Courses in Oslo')) ?></h2>
                    <form data-filters>
                        <label><?= esc_html(label($lang, 'Search by course or date')) ?>
                            <input name="q" type="search" maxlength="200">
                        </label>
                        <details class="sa-filters">
                            <summary><?= esc_html(label($lang, 'Filters')) ?></summary>
                            <label><?= esc_html(label($lang, 'Level')) ?>
                                <select name="level">
                                    <option value=""><?= esc_html(label($lang, 'All levels')) ?></option>
                                    <option value="beginner"><?= esc_html(label($lang, 'Complete beginner')) ?></option>
                                </select>
                            </label>
                            <label><?= esc_html(label($lang, 'Dance style')) ?>
                                <select name="style"><option value=""><?= esc_html(label($lang, 'All dance styles')) ?></option></select>
                            </label>
                            <label><?= esc_html(label($lang, 'Day of the week')) ?>
                                <select name="weekday">
                                    <option value=""><?= esc_html(label($lang, 'All days')) ?></option>
                                    <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $index => $day): ?>
                                        <option value="<?= $index + 1 ?>"><?= esc_html(label($lang, $day)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label><?= esc_html(label($lang, 'Term')) ?>
                                <select name="period"><option value=""><?= esc_html(label($lang, 'All terms')) ?></option></select>
                            </label>
                        </details>
                        <button type="submit"><?= esc_html(label($lang, 'Search')) ?></button>
                    </form>
                    <p data-course-status role="status"></p>
                    <div data-cards></div>
                    <button type="button" data-more hidden><?= esc_html(label($lang, 'Show more courses')) ?></button>
                    <div class="sa-links">
                        <a href="<?= esc_url($primary['courses']['url']) ?>"><?= esc_html(label($lang, 'See all courses')) ?><?= $primary['courses']['norwegian'] ? ' (' . esc_html($strings['norwegian']) . ')' : '' ?></a>
                        <a href="https://www.salsanortrondheim.no/"><?= esc_html(label($lang, 'Courses in Trondheim (In Norwegian)')) ?></a>
                        <a data-go="contact" href="<?= esc_url($primary['contact']['url']) ?>"><?= esc_html($primary['contact']['label']) ?></a>
                    </div>
                </section>
                <section data-view="membership" hidden>
                    <h2 tabindex="-1"><?= esc_html($primary['membership']['label']) ?></h2>
                    <p data-member-status role="status"></p>
                    <div data-products></div>
                    <a href="<?= esc_url($primary['membership']['url']) ?>"><?= esc_html(label($lang, 'Visit the membership page')) ?><?= $primary['membership']['norwegian'] ? ' (' . esc_html($strings['norwegian']) . ')' : '' ?></a>
                </section>
                <section data-view="contact" hidden>
                    <h2 tabindex="-1"><?= esc_html($primary['contact']['label']) ?></h2>
                    <div class="sa-links" role="list">
                        <?php foreach ($items['contacts'] as $contact): ?>
                            <div class="sa-contact" role="listitem" data-recipient="<?= esc_attr($contact['id']) ?>">
                                <strong><?= esc_html($contact['label']) ?></strong>
                                <a href="<?= esc_url($contact['url']) ?>"><?= esc_html($contact['email']) ?></a>
                                <button type="button" data-copy="<?= esc_attr($contact['email']) ?>"
                                    aria-label="<?= esc_attr(sprintf(label($lang, 'Copy %s'), $contact['email'])) ?>"><?= esc_html(label($lang, 'Copy')) ?></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p data-copy-status role="status"></p>
                    <a href="<?= esc_url($primary['contact']['url']) ?>"><?= esc_html(label($lang, 'Go to the contact form')) ?><?= $primary['contact']['norwegian'] ? ' (' . esc_html($strings['norwegian']) . ')' : '' ?></a>
                </section>
            </div>
          </div>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
