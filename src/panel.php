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

function assets(): void
{
    if (!public_panel()) {
        return;
    }
    wp_enqueue_style('salsanor-assistent', plugins_url('assets/panel.css', FILE), [], (string) filemtime(dirname(FILE) . '/assets/panel.css'));
    wp_enqueue_script_module('salsanor-assistent', plugins_url('assets/panel.js', FILE), [], (string) filemtime(dirname(FILE) . '/assets/panel.js'));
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
    $figure = options()['figure'];
    $figure = isset(FIGURES[$figure]) ? $figure : 'Guiro';
    $file = 'assets/figures/SalsaNor-' . $figure . '-A-pose.png';
    if (!is_readable(dirname(FILE) . '/' . $file)) {
        $figure = 'Guiro';
        $file = 'assets/figures/SalsaNor-Guiro-A-pose.png';
    }
    $strings = [
        'loading' => label($lang, 'Henter …', 'Loading …'),
        'courseError' => label($lang, 'Kursene kunne ikke hentes. Følg lenken til kursoversikten eller kontakt oss.', 'Courses could not be loaded. Visit the course listing or contact us.'),
        'memberError' => label($lang, 'Se medlemssiden for gjeldende innmelding.', 'Visit the membership page for current registration.'),
        'noCourses' => label($lang, 'Ingen treff. Prøv færre filtre eller se neste periode i kursoversikten.', 'No results. Try fewer filters or check the course listing for the next term.'),
        'count' => label($lang, 'Antall treff: %d', 'Results: %d'),
        'started' => label($lang, 'Kurset har startet', 'The course has started'),
        'opens' => label($lang, 'Påmeldingen åpner', 'Registration opens'),
        'copied' => label($lang, 'Adressen er kopiert.', 'Email address copied.'),
        'copyError' => label($lang, 'Adressen er markert. Kopier den med tastaturet eller kopieringsmenyen.', 'The address is selected. Copy it using the keyboard or copy menu.'),
        'norwegian' => 'In Norwegian',
        'askHelp' => label($lang, 'Velg kurs, medlemskap eller kontakt ovenfor.', 'Choose courses, membership or contact above.'),
        'price' => label($lang, 'Se gjeldende pris i innmeldingen.', 'See the registration form for the current price.'),
    ];
    ob_start();
    ?>
    <details id="salsanor-assistent" class="sa" lang="<?= esc_attr($lang) ?>"
        data-courses="<?= esc_url(rest_url(REST . '/courses')) ?>"
        data-navigation="<?= esc_url(rest_url(REST . '/navigation')) ?>"
        data-strings="<?= esc_attr(wp_json_encode($strings)) ?>">
        <summary><?= esc_html(label($lang, 'Hjelp', 'Help')) ?></summary>
        <div class="sa-panel">
            <div class="sa-tools" data-sa-js hidden>
                <button type="button" data-back hidden><?= esc_html(label($lang, 'Tilbake', 'Back')) ?></button>
                <button type="button" data-mascot-sound aria-pressed="false" hidden><?= esc_html(label($lang, 'Maskotlyd', 'Mascot sound')) ?></button>
                <button type="button" data-close><?= esc_html(label($lang, 'Lukk', 'Close')) ?></button>
            </div>
            <div class="sa-body">
                <?php if (is_readable(dirname(FILE) . '/' . $file)): ?>
                    <div class="sa-figure" data-figure="<?= esc_attr($figure) ?>">
                        <img src="<?= esc_url(plugins_url($file, FILE)) ?>" alt="" loading="lazy" decoding="async"
                            width="<?= $figure === 'Guiro' ? 560 : 1440 ?>"
                            height="<?= $figure === 'Guiro' ? 800 : 1520 ?>">
                    </div>
                <?php endif; ?>
                <div data-view="home">
                    <nav aria-label="<?= esc_attr(label($lang, 'Hjelp med SalsaNor', 'SalsaNor help')) ?>">
                        <?php foreach ($primary as $key => $action): ?>
                            <a class="sa-action" data-go="<?= esc_attr($key) ?>" href="<?= esc_url($action['url']) ?>"><?= esc_html($action['label']) ?><?php if ($action['norwegian']): ?> <span>(In Norwegian)</span><?php endif; ?></a>
                        <?php endforeach; ?>
                    </nav>
                    <form data-ask hidden>
                        <label><?= esc_html(label($lang, 'Hva trenger du hjelp med?', 'What do you need help with?')) ?>
                            <input name="question" type="search" maxlength="200" required>
                        </label>
                        <button type="submit"><?= esc_html(label($lang, 'Finn hjelp', 'Find help')) ?></button>
                        <p data-ask-status role="status"></p>
                    </form>
                </div>
                <section data-view="courses" hidden>
                    <h2 tabindex="-1"><?= esc_html(label($lang, 'Kurs i Oslo', 'Courses in Oslo')) ?></h2>
                    <form data-filters>
                        <label><?= esc_html(label($lang, 'Søk etter kurs eller dato', 'Search by course or date')) ?>
                            <input name="q" type="search" maxlength="200">
                        </label>
                        <details class="sa-filters">
                            <summary><?= esc_html(label($lang, 'Filtre', 'Filters')) ?></summary>
                            <label><?= esc_html(label($lang, 'Nivå', 'Level')) ?>
                                <select name="level">
                                    <option value=""><?= esc_html(label($lang, 'Alle nivåer', 'All levels')) ?></option>
                                    <option value="beginner"><?= esc_html(label($lang, 'Helt ny', 'Complete beginner')) ?></option>
                                </select>
                            </label>
                            <label><?= esc_html(label($lang, 'Dansestil', 'Dance style')) ?>
                                <select name="style"><option value=""><?= esc_html(label($lang, 'Alle dansestiler', 'All dance styles')) ?></option></select>
                            </label>
                            <label><?= esc_html(label($lang, 'Ukedag', 'Day of the week')) ?>
                                <select name="weekday">
                                    <option value=""><?= esc_html(label($lang, 'Alle dager', 'All days')) ?></option>
                                    <?php foreach ([['Mandag', 'Monday'], ['Tirsdag', 'Tuesday'], ['Onsdag', 'Wednesday'], ['Torsdag', 'Thursday'], ['Fredag', 'Friday'], ['Lørdag', 'Saturday'], ['Søndag', 'Sunday']] as $index => $day): ?>
                                        <option value="<?= $index + 1 ?>"><?= esc_html(label($lang, ...$day)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label><?= esc_html(label($lang, 'Periode', 'Term')) ?>
                                <select name="period"><option value=""><?= esc_html(label($lang, 'Alle perioder', 'All terms')) ?></option></select>
                            </label>
                        </details>
                        <button type="submit"><?= esc_html(label($lang, 'Søk', 'Search')) ?></button>
                    </form>
                    <p data-course-status role="status"></p>
                    <div data-cards></div>
                    <button type="button" data-more hidden><?= esc_html(label($lang, 'Vis flere kurs', 'Show more courses')) ?></button>
                    <div class="sa-links">
                        <a href="<?= esc_url($primary['courses']['url']) ?>"><?= esc_html(label($lang, 'Se hele kursoversikten', 'See all courses')) ?><?= $primary['courses']['norwegian'] ? ' (In Norwegian)' : '' ?></a>
                        <a href="https://www.salsanortrondheim.no/"><?= esc_html(label($lang, 'Kurs i Trondheim', 'Courses in Trondheim (In Norwegian)')) ?></a>
                        <a data-go="contact" href="<?= esc_url($primary['contact']['url']) ?>"><?= esc_html($primary['contact']['label']) ?></a>
                    </div>
                </section>
                <section data-view="membership" hidden>
                    <h2 tabindex="-1"><?= esc_html($primary['membership']['label']) ?></h2>
                    <p data-member-status role="status"></p>
                    <div data-products></div>
                    <a href="<?= esc_url($primary['membership']['url']) ?>"><?= esc_html(label($lang, 'Se medlemssiden', 'Visit the membership page')) ?><?= $primary['membership']['norwegian'] ? ' (In Norwegian)' : '' ?></a>
                </section>
                <section data-view="contact" hidden>
                    <h2 tabindex="-1"><?= esc_html($primary['contact']['label']) ?></h2>
                    <div class="sa-links" role="list">
                        <?php foreach ($items['contacts'] as $contact): ?>
                            <div class="sa-contact" role="listitem" data-recipient="<?= esc_attr($contact['id']) ?>">
                                <strong><?= esc_html($contact['label']) ?></strong>
                                <a href="<?= esc_url($contact['url']) ?>"><?= esc_html($contact['email']) ?></a>
                                <button type="button" data-copy="<?= esc_attr($contact['email']) ?>"
                                    aria-label="<?= esc_attr(label($lang, 'Kopier ', 'Copy ') . $contact['email']) ?>"><?= esc_html(label($lang, 'Kopier', 'Copy')) ?></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p data-copy-status role="status"></p>
                    <a href="<?= esc_url($primary['contact']['url']) ?>"><?= esc_html(label($lang, 'Gå til kontaktskjemaet', 'Go to the contact form')) ?><?= $primary['contact']['norwegian'] ? ' (In Norwegian)' : '' ?></a>
                </section>
            </div>
        </div>
    </details>
    <?php
    return (string) ob_get_clean();
}
