<?php
/** Run with wp eval-file in the local, seeded test installation; WPML hooks are modeled in this process. */

use function SalsaNor\Assistant\{defaults, label, landing, navigation, page_settings, register_wpml_strings, rule_name, sanitize_settings, site_language, with_site_language};
use const SalsaNor\Assistant\{OPTION, REST, STRING_CONTEXT};

if (wp_get_environment_type() !== 'local') {
    throw new RuntimeException('Use a local WordPress test installation.');
}

function sa_expect($actual, $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('Expected ' . wp_json_encode($expected) . ', got ' . wp_json_encode($actual));
    }
}

$ids = wp_list_pluck(get_pages(['number' => 2, 'post_status' => 'publish']), 'ID');
if (count($ids) < 2) {
    throw new RuntimeException('Seed two public test pages first.');
}
[$norwegian, $english] = array_map('intval', $ids);
$current = 'no';
$switches = [];
$translations = [];
$registered = [];
$options = defaults();
$options['pages']['courses'] = ['nb' => $norwegian];
$options['pages']['contact'] = ['en' => $english];
$options['memberships'][1]['rule_en'] = '';
add_filter('option_' . OPTION, static function () use (&$options) { return $options; });
add_filter('wpml_current_language', static function () use (&$current) { return $current; }, 100);
add_filter('wpml_default_language', static fn () => 'no');
global $sitepress;
$sitepress = new class {
    public function get_active_languages(): array { return array_fill_keys(['no', 'en-gb', 'en-us'], []); }
};
add_filter('wpml_active_languages', static fn () => $sitepress->get_active_languages());
add_action('wpml_switch_language', static function ($lang) use (&$current, &$switches) {
    $current = $lang;
    $switches[] = $lang;
});
$paired = true;
add_filter('wpml_object_id', static function ($id, $type, $returnOriginal, $code = null) use ($norwegian, $english, &$paired) {
    if ($returnOriginal) { return $id; }
    sa_expect($type, 'page');
    if ($paired && $id === $norwegian && $code === 'en-gb') { return $english; }
    if ($paired && $id === $english && $code === 'no') { return $norwegian; }
    return null;
}, 10, 4);
add_filter('wpml_permalink', static fn ($url, $code) => 'https://' . $code . '.example.test' . wp_parse_url($url, PHP_URL_PATH) . '?' . wp_parse_url($url, PHP_URL_QUERY), 10, 2);
add_action('wpml_register_single_string', static function ($context, $name, $value, $empty, $code) use (&$registered) {
    sa_expect($context, STRING_CONTEXT);
    $registered[$name][] = [$value, $code];
}, 10, 5);
add_filter('wpml_translate_single_string', static function ($value, $context, $name, $code = null) use (&$translations, &$current) {
    if ($context === 'RegiNor Lite courses' && $current === 'en-us' && $value === 'Salsa Intro') {
        return 'Salsa for beginners';
    }
    return $context === STRING_CONTEXT ? ($translations[$code][$name] ?? $value) : $value;
}, 10, 4);
// Test the registration revision without persisting test strings or options.
$revision = 'fixture';
add_filter('pre_option_salsanor_assistent_strings_revision', static function () use (&$revision) { return $revision; });
add_filter('pre_update_option_salsanor_assistent_strings_revision', static function ($next, $old) use (&$revision) { $revision = $next; return $old; }, 10, 2);

sa_expect(site_language('nb'), 'no');
sa_expect(site_language('en'), 'en-gb');
sa_expect(site_language('en', 'en_US'), 'en-us');
sa_expect(label('nb', 'Help'), 'Hjelp');
$translations['no']['Help'] = 'Trenger du hjelp?';
sa_expect(label('nb', 'Help'), 'Trenger du hjelp?');
$name = rule_name($options['memberships'][1]);
register_wpml_strings();
register_wpml_strings();
sa_expect($registered['Help'], [['Help', 'en-gb']]);
sa_expect($registered[$name], [[$options['memberships'][1]['rule_nb'], 'no']]);

sa_expect(landing('courses', 'en'), ['url' => 'https://en-gb.example.test/?page_id=' . $english, 'norwegian' => false]);
sa_expect(landing('contact', 'nb'), ['url' => 'https://no.example.test/?page_id=' . $norwegian, 'norwegian' => false]);
$paired = false;
sa_expect(landing('courses', 'en'), ['url' => 'https://no.example.test/?page_id=' . $norwegian, 'norwegian' => true]);
$options['pages']['courses']['en'] = $english;
sa_expect(landing('courses', 'en')['norwegian'], false);
sa_expect(navigation('en')['items']['memberships'][1]['norwegian'], true);
$translations['en-gb'][$name] = 'Translated in String Translation.';
sa_expect(navigation('en')['items']['memberships'][1]['rule'], 'Translated in String Translation.');
sa_expect(navigation('en')['items']['memberships'][1]['norwegian'], false);
$options['memberships'][1]['rule_en'] = 'Edited in the membership settings.';
sa_expect(navigation('en')['items']['memberships'][1]['rule'], 'Edited in the membership settings.');

$queries = [];
add_filter('get_pages_query_args', static function ($args) use (&$current, &$queries, $norwegian, $english) {
    $queries[] = $current;
    $args['post__in'] = [$current === 'no' ? $norwegian : $english];
    return $args;
});
ob_start();
page_settings($options, 'nb');
$html = ob_get_clean();
sa_expect($queries, ['no', 'en-gb']);
sa_expect($current, 'no');
sa_expect(substr_count($html, 'selected=\'selected\''), 3);

foreach (['courses', 'navigation'] as $path) {
    $switches = [];
    $request = new WP_REST_Request('GET', '/' . REST . '/' . $path);
    $request->set_param('lang', 'en-US');
    $result = rest_do_request($request);
    sa_expect($result->get_status(), 200);
    sa_expect($result->get_data()['lang'], 'en');
    if ($path === 'courses') {
        $data = $result->get_data();
        sa_expect($data['total'], 7);
        sa_expect($data['items'][0]['title'], 'Salsa for beginners');
        sa_expect($data['items'][0]['status_label'], 'Registration open');
    }
    sa_expect([$switches[0], end($switches), $current], ['en-us', 'no', 'no']);
}
try {
    with_site_language('en-gb', static function () { throw new DomainException('fixture'); });
} catch (DomainException $error) {
    sa_expect($current, 'no');
}
$nonEnglish = new WP_REST_Request('GET', '/' . REST . '/navigation');
$nonEnglish->set_param('lang', 'de');
sa_expect(rest_do_request($nonEnglish)->get_status(), 400);

// A tab only owns its own fields, including on the second sanitization WordPress can run on first save.
$clean = sanitize_settings(['_section' => 'assistant', 'enabled' => '1', 'offset_y' => '900', 'offset_x' => 'invalid', 'corner' => 'other']);
sa_expect([$clean['offset_y'], $clean['offset_x'], $clean['corner']], [400, 16, 'bottom-right']);
sa_expect($clean['pages'], $options['pages']);
sa_expect($clean['memberships'], $options['memberships']);
$contacts = sanitize_settings(['_section' => 'contacts', 'priority' => ['trondheim' => 1, 'norway' => 2, 'oslo' => 3]]);
sa_expect(array_keys($contacts['contacts']), ['trondheim', 'norway', 'oslo']);
sa_expect(sanitize_settings($contacts)['contacts'], $contacts['contacts']);
sa_expect(sanitize_settings(['_section' => 'unknown']), $options);

$current = 'en-gb';
add_filter('wpml_home_url', static fn () => 'https://en-gb.example.test/english/');
sa_expect(SalsaNor\Assistant\public_asset('assets/panel.js'), 'https://en-gb.example.test' . wp_make_link_relative(plugins_url('assets/panel.js', SalsaNor\Assistant\FILE)));
add_filter('rest_url', static fn ($url) => 'https://default-language.example.test' . wp_make_link_relative($url));
$html = SalsaNor\Assistant\render_panel();
sa_expect(str_contains($html, 'data-site-lang="en-gb"'), true);
sa_expect(str_contains($html, 'data-courses="/'), true);
sa_expect(str_contains($html, 'default-language.example.test'), false);

echo "WPML hook contracts, regional languages, page selectors and fallback, string registration, membership translations, REST language restoration and partial settings passed.\n";
