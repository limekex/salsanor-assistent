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
    wp_enqueue_style('salsanor-assistent', public_asset('assets/panel.css'), [], VERSION);
    wp_enqueue_script_module('salsanor-assistent', public_asset('assets/panel.js'), [], VERSION);
}

function search_button(string $lang, string $caption = 'Search'): void
{
    ?><button type="submit" aria-label="<?= esc_attr(label($lang, $caption)) ?>" title="<?= esc_attr(label($lang, $caption)) ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M3 3 22 12 3 21 6 12 3 3Z M6 12H21" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
    </button><?php
}

function search_field(string $lang, string $name, string $caption, bool $statistics): void
{
    $id = 'sa-search-' . $name;
    ?><label for="<?= esc_attr($id) ?>"><span <?= $name === 'query' ? 'data-search-caption' : '' ?>><?= esc_html(label($lang, $caption)) ?></span></label>
    <div class="sa-search-field">
        <textarea id="<?= esc_attr($id) ?>" name="<?= esc_attr($name) ?>" rows="2" maxlength="200" <?= $name === 'question' ? 'required' : '' ?>
            aria-describedby="<?= esc_attr($id) ?>-notice" autocomplete="off"></textarea>
        <?php search_button($lang, 'Find help'); ?>
    </div>
    <small class="sa-search-notice" id="<?= esc_attr($id) ?>-notice"><?= esc_html(label($lang, $statistics ? 'Searches help improve the answers. Avoid personal information.' : 'Please do not include names, email addresses or other personal information.')) ?></small>
    <?php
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
    $appearance = appearance();
    $season = $appearance['season'];
    $figure = isset(FIGURES[$figure]) ? $figure : 'Guiro';
    $file = 'assets/figures/SalsaNor-' . $figure . '-A-pose.png';
    if (!is_readable(dirname(FILE) . '/' . $file)) {
        $figure = 'Guiro';
        $file = 'assets/figures/SalsaNor-Guiro-A-pose.png';
    }
    $strings = [
        'rateAnswer' => label($lang, 'Was this helpful?'),
        'helpful' => label($lang, 'Helpful'),
        'unhelpful' => label($lang, 'Not helpful'),
        'ratingSaved' => label($lang, 'Thanks for your feedback.'),
        'ratingUnavailable' => label($lang, 'The rating could not be recorded.'),
        'contextAbout' => label($lang, 'About: %s'),
        'contextViewing' => label($lang, 'You are viewing'),
        'contextScope' => label($lang, 'Search scope'),
        'contextAnswer' => label($lang, 'About this page'),
        'contextAll' => label($lang, 'Search the whole site'),
        'contextUsePage' => label($lang, 'Use this page'),
        'contextPage' => label($lang, 'This page'),
        'contextClarify' => label($lang, 'Choose what you mean'),
        'contextExpired' => label($lang, 'The information has expired. Ask again for current details.'),
        'contextError' => label($lang, 'Page help is unavailable. You can still search the whole site.'),
        'closeShortcuts' => label($lang, 'Close shortcuts'),
        'nextCourse' => label($lang, 'The next matching course starts on %d: %s.'),
        'shortcutsUnavailable' => label($lang, 'The shortcut menu could not be opened on this page.'),
        'loading' => label($lang, 'Loading …'),
        'courseError' => label($lang, 'Courses could not be loaded. Visit the course listing or contact us.'),
        'memberError' => label($lang, 'Visit the membership page for current registration.'),
        'noCourses' => label($lang, 'No results. Try fewer filters or check the course listing for the next term.'),
        'count' => label($lang, 'Results: %d'),
        'started' => label($lang, 'The course has started'),
        'ongoing' => label($lang, 'Ongoing'),
        'opens' => label($lang, 'Registration opens'),
        'copied' => label($lang, 'Email address copied.'),
        'copyError' => label($lang, 'The address is selected. Copy it using the keyboard or copy menu.'),
        'norwegian' => label($lang, 'In Norwegian'),
        'askHelp' => label($lang, 'Choose courses, membership or contact above.'),
        'price' => label($lang, 'See the registration form for the current price.'),
        'faqError' => label($lang, 'Questions could not be loaded. Use the FAQ archive or contact us.'),
        'noMatch' => label($lang, 'No matching question. Try another phrase or contact us.'),
        'chooseQuestion' => label($lang, 'Choose a question'),
        'chooseAction' => label($lang, 'Choose an action'),
        'source' => label($lang, 'Read the original answer'),
        'eventError' => label($lang, 'Events could not be loaded. Use the calendar or contact us.'),
        'noEvents' => label($lang, 'No events in this date range.'),
        'invalidDates' => label($lang, 'Choose a date range of up to 90 days.'),
        'allDay' => label($lang, 'All day'),
        'coursePeriod' => label($lang, 'Course term'),
        'cancelled' => label($lang, 'Cancelled'),
        'limited' => label($lang, 'More results are available in the source archive.'),
        'didYouMean' => label($lang, 'I did not find an exact answer. Did you mean one of these?'),
        'articles' => label($lang, 'Related articles'),
        'courseMatches' => label($lang, 'Matching courses'),
        'faqMatches' => label($lang, 'Related questions'),
        'searchResults' => label($lang, 'Search results'),
        'searchAll' => label($lang, 'Search courses, questions and articles'),
        'relatedActions' => label($lang, 'You can also'),
        'beatHint' => label($lang, 'Choose an instrument and rhythm, then open the player.'),
        'beatPlay' => label($lang, 'Press Play in the widget to start the sound.'),
        'beatError' => label($lang, 'The rhythm player could not load. Open SalsaNor Beat using the link below.'),
        'beatStale' => label($lang, 'Showing the last available rhythm list. The program is checked again when you open the player.'),
    ];
    ob_start();
    ?>
    <div id="salsanor-assistent" class="sa" lang="<?= esc_attr($lang) ?>"
        data-version="<?= esc_attr(VERSION) ?>" data-season-expires-at="<?= (int) ($appearance['expires_at'] ?? 0) ?>"
        data-site-lang="<?= esc_attr(site_language($lang)) ?>" data-corner="<?= esc_attr($settings['corner']) ?>"
        style="--sa-offset-x: <?= (int) $settings['offset_x'] ?>px; --sa-offset-y: <?= (int) $settings['offset_y'] ?>px; --sa-scale-desktop: <?= (int) $settings['size_desktop'] / 100 ?>; --sa-scale-mobile: <?= (int) $settings['size_mobile'] / 100 ?>; --sa-label-gap: <?= (int) $appearance['label_gap'] ?>px"
        data-shortcuts-enabled="<?= $settings['shortcuts_enabled'] ? 'true' : 'false' ?>"
        data-search-statistics="<?= !empty($settings['search_statistics']) ? 'true' : 'false' ?>"
        data-insights-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/insights'))) ?>"
        data-shortcuts-selector="<?= esc_attr($settings['shortcuts_selector']) ?>" data-shortcuts-replace="<?= $settings['shortcuts_replace'] ? 'true' : 'false' ?>"
        data-context-help-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/context/help'))) ?>"
        data-context-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/context'))) ?>"
        data-invitations-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/invitations'))) ?>"
        data-invitation-nonce="<?= is_user_logged_in() ? esc_attr(wp_create_nonce('wp_rest')) : '' ?>"
        data-courses="<?= esc_url(wp_make_link_relative(rest_url(REST . '/courses'))) ?>"
        data-navigation="<?= esc_url(wp_make_link_relative(rest_url(REST . '/navigation'))) ?>"
        data-appearance="<?= esc_url(wp_make_link_relative(rest_url(REST . '/appearance'))) ?>"
        data-ask-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/ask'))) ?>"
        data-faq-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/faqs'))) ?>"
        data-events-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/events'))) ?>"
        data-rhythms-url="<?= esc_url(wp_make_link_relative(rest_url(REST . '/rhythms'))) ?>"
        data-strings="<?= esc_attr(wp_json_encode($strings)) ?>">
        <a id="salsanor-assistent-launcher" class="sa-launcher" href="#salsanor-assistent-menu">
            <?php if (is_readable(dirname(FILE) . '/' . $file)): ?>
                <span class="sa-figure" data-figure="<?= esc_attr($figure) ?>" data-season="<?= esc_attr($season) ?>"
                    data-animate-label="<?= esc_attr(label($lang, 'Animate assistant')) ?>">
                    <img data-mascot-still src="<?= esc_url(public_asset($file) . '?v=0.12.1') ?>" alt="" decoding="async"
                        width="<?= $figure === 'Guiro' ? 560 : 1440 ?>" height="<?= $figure === 'Guiro' ? 940 : 1520 ?>">
                    <img data-mascot-prop data-composite alt="" <?= !$season ? 'hidden' : '' ?>
                        <?php if ($season): ?>src="<?= esc_url(public_asset('assets/figures/seasonal/' . $figure . '-' . $season . '.webp') . '?v=0.12.1') ?>"<?php endif; ?>>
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
                <div class="sa-header-actions">
                    <button type="button" data-shortcuts-open class="<?= esc_attr($settings['shortcuts_enabled'] ? shortcuts_button_classes($settings['shortcuts_selector'] ?: '.AppMenu') : '') ?>" hidden aria-label="<?= esc_attr(label($lang, 'Show shortcuts')) ?>" title="<?= esc_attr(label($lang, 'Show shortcuts')) ?>">
                        <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M4 6h16M4 12h16M4 18h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                    <a class="sa-close" href="#salsanor-assistent-launcher" data-close><?= esc_html(label($lang, 'Close')) ?></a>
                </div>
            </header>
            <div class="sa-page-scope" data-page-scope hidden>
                <div><small data-page-prefix><?= esc_html(label($lang, 'You are viewing')) ?></small><strong data-page-caption></strong></div>
                <button type="button" data-page-toggle aria-label="<?= esc_attr(label($lang, 'Search the whole site')) ?>" title="<?= esc_attr(label($lang, 'Search the whole site')) ?>">
                    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
                </button>
            </div>
            <div class="sa-body">
                <div class="sa-tools">
                    <button type="button" data-back hidden><?= esc_html(label($lang, 'Back')) ?></button>
                    <button type="button" data-mascot-sound aria-pressed="false" hidden><?= esc_html(label($lang, 'Mascot sound')) ?></button>
                </div>
                <p data-shortcuts-status role="status"></p>
                <p data-context-status role="status"></p>
                <div data-view="home">
                    <div class="sa-context-actions" data-page-actions hidden aria-label="<?= esc_attr(label($lang, 'Help with this page')) ?>" role="group"></div>
                    <p class="sa-general-caption" data-general-caption hidden><?= esc_html(label($lang, 'More help')) ?></p>
                    <nav aria-label="<?= esc_attr(label($lang, 'SalsaNor help')) ?>">
                        <?php foreach ($primary as $key => $action): ?>
                            <a class="sa-action" data-go="<?= esc_attr($key) ?>" href="<?= esc_url($action['url']) ?>"><span><?= esc_html($action['label']) ?><?php if ($action['norwegian']): ?> (<?= esc_html($strings['norwegian']) ?>)<?php endif; ?></span></a>
                        <?php endforeach; ?>
                    </nav>
                    <nav class="sa-secondary" aria-label="<?= esc_attr(label($lang, 'More help')) ?>">
                        <?php foreach ($items['secondary'] as $key => $action): ?>
                            <a data-go="<?= esc_attr($key) ?>" href="<?= esc_url($action['url']) ?>"><?= esc_html($action['label']) ?><?= $action['norwegian'] ? ' (' . esc_html($strings['norwegian']) . ')' : '' ?></a>
                        <?php endforeach; ?>
                    </nav>
                    <form data-ask hidden>
                        <?php search_field($lang, 'question', 'What do you need help with?', !empty($settings['search_statistics'])); ?>
                        <p data-ask-status role="status"></p>
                    </form>
                </div>
                <section data-view="rhythm" hidden>
                    <h2 tabindex="-1"><?= esc_html(label($lang, 'Try a rhythm')) ?></h2>
                    <p data-beat-status role="status"></p>
                    <form data-beat-form hidden>
                        <label><?= esc_html(label($lang, 'Music style')) ?><select name="machine"></select></label>
                        <label><?= esc_html(label($lang, 'Instrument')) ?><select name="instrument"></select></label>
                        <label><?= esc_html(label($lang, 'Rhythm')) ?><select name="program"></select></label>
                        <label><?= esc_html(label($lang, 'Tempo (BPM)')) ?><input type="number" name="bpm" min="60" max="200" value="120" required></label>
                        <button type="submit"><?= esc_html(label($lang, 'Open player')) ?></button>
                    </form>
                    <div data-beat-player></div>
                    <div class="sa-links"><a href="https://beat.salsanor.no/"><?= esc_html(label($lang, 'Open SalsaNor Beat')) ?></a></div>
                </section>
                <section data-view="faq" hidden>
                    <h2 tabindex="-1"><?= esc_html(label($lang, 'Questions and answers')) ?></h2>
                    <form data-faq-search>
                        <?php search_field($lang, 'query', 'Search questions', !empty($settings['search_statistics'])); ?>
                    </form>
                    <label class="sa-topic"><?= esc_html(label($lang, 'Topic')) ?>
                        <select data-faq-topic><option value=""><?= esc_html(label($lang, 'All topics')) ?></option></select>
                    </label>
                    <p data-faq-status role="status"></p>
                    <div data-faq-results></div>
                    <button type="button" class="sa-search-again" data-search-again hidden><?= esc_html(label($lang, 'Ask about something else')) ?></button>
                    <button type="button" data-faq-more hidden><?= esc_html(label($lang, 'Show more questions')) ?></button>
                    <div class="sa-links">
                        <a href="<?= esc_url($items['secondary']['faq']['url']) ?>"><?= esc_html(label($lang, 'See all questions')) ?><?= $items['secondary']['faq']['norwegian'] ? ' (' . esc_html($strings['norwegian']) . ')' : '' ?></a>
                        <a data-go="contact" href="<?= esc_url($primary['contact']['url']) ?>"><?= esc_html($primary['contact']['label']) ?></a>
                    </div>
                </section>
                <section data-view="events" hidden>
                    <h2 tabindex="-1"><?= esc_html(label($lang, 'Find an event')) ?></h2>
                    <form data-events-filter>
                        <label><?= esc_html(label($lang, 'Date range')) ?>
                            <select name="window"><?php foreach (['next30' => 'Next 30 days', 'today' => 'Today', 'weekend' => 'This weekend', 'custom' => 'Custom dates'] as $value => $title): ?>
                                <option value="<?= esc_attr($value) ?>"><?= esc_html(label($lang, $title)) ?></option>
                            <?php endforeach; ?></select>
                        </label>
                        <div data-event-dates hidden>
                            <label><?= esc_html(label($lang, 'From date')) ?><input name="from" type="date"></label>
                            <label><?= esc_html(label($lang, 'Through date')) ?><input name="through" type="date"></label>
                        </div>
                        <label for="sa-event-category"><?= esc_html(label($lang, 'Category')) ?></label>
                        <div class="sa-search-field sa-search-select">
                            <select name="category" id="sa-event-category"><option value=""><?= esc_html(label($lang, 'All categories')) ?></option></select>
                            <?php search_button($lang); ?>
                        </div>
                    </form>
                    <p data-events-status role="status"></p>
                    <div data-events-results></div>
                    <button type="button" data-events-more hidden><?= esc_html(label($lang, 'Show more events')) ?></button>
                    <div class="sa-links">
                        <a href="<?= esc_url($items['secondary']['events']['url']) ?>"><?= esc_html(label($lang, 'See calendar')) ?><?= $items['secondary']['events']['norwegian'] ? ' (' . esc_html($strings['norwegian']) . ')' : '' ?></a>
                        <a data-go="contact" href="<?= esc_url($primary['contact']['url']) ?>"><?= esc_html($primary['contact']['label']) ?></a>
                    </div>
                </section>
                <section data-view="courses" hidden>
                    <h2 tabindex="-1"><?= esc_html(label($lang, 'Courses in Oslo')) ?></h2>
                    <form data-filters>
                        <label for="sa-course-query"><?= esc_html(label($lang, 'Search by course or date')) ?></label>
                        <div class="sa-search-field">
                            <input id="sa-course-query" name="q" type="search" maxlength="200">
                            <?php search_button($lang); ?>
                        </div>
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
                        <div class="sa-sorting">
                            <label class="sa-checkbox">
                                <input type="checkbox" name="show_ongoing" value="1" aria-describedby="sa-ongoing-help">
                                <span><?= esc_html(label($lang, 'Show courses running now')) ?></span>
                            </label>
                            <button type="button" data-sorting-help aria-expanded="false" aria-controls="sa-ongoing-help" aria-label="<?= esc_attr(label($lang, 'About course sorting')) ?>">
                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><circle cx="12" cy="7" r=".8" fill="currentColor" stroke="none"/></svg>
                            </button>
                            <p id="sa-ongoing-help" class="sa-help-popover" hidden><?= esc_html(label($lang, 'Unchecked: upcoming starts first. Checked: ongoing courses first.')) ?></p>
                        </div>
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
            <div class="sa-panel-footer">
                <button type="button" data-orchestra-open hidden aria-label="<?= esc_attr(label($lang, 'Open the rhythm orchestra')) ?>" title="<?= esc_attr(label($lang, 'Open the rhythm orchestra')) ?>">♪</button>
            </div>
          </div>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
