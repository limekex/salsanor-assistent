<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

use RegiNor\Lite\Frontend\{Catalog, PublicRoutes, PublicSite};

const CONTEXT_TYPES = ['home' => 'Home', 'courses' => 'Course listing', 'course' => 'Course detail',
    'event' => 'Event occurrence', 'faq' => 'FAQ answer', 'article' => 'Article', 'membership' => 'Membership', 'exclude' => 'General help only'];
const CONTEXT_QUERY = ['p', 'page_id', 'post_type', 'avada_faq', 'tribe_events', 'eventDate', 'rnl_course', 'rnl_period', 'lang'];

function context_home(string $code): string
{
    return (string) apply_filters('wpml_permalink', home_url('/'), $code, true);
}

/** Strip all unrelated query values. No network fetch, raw content or visitor data. */
function context_url(string $url, string $code): ?string
{
    if (strlen($url) > 2048 || preg_match('/[\x00-\x20\\\\]/', $url)) return null;
    $parts = wp_parse_url($url); $home = wp_parse_url(context_home($code));
    if (!$parts || !$home || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
        || isset($parts['user']) || isset($parts['pass'])
        || strtolower($parts['host'] ?? '') !== strtolower($home['host'] ?? '')
        || ($parts['scheme'] ?? '') !== ($home['scheme'] ?? '')
        || ($parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80)) !== ($home['port'] ?? ($home['scheme'] === 'https' ? 443 : 80))) return null;
    $path = $parts['path'] ?? '/';
    if (preg_match('~(?:^|/)\.{1,2}(?:/|$)|[\x00-\x1f\\\\]~', rawurldecode($path))) return null;
    $query = [];
    foreach (explode('&', $parts['query'] ?? '') as $pair) {
        [$key, $value] = array_pad(explode('=', $pair, 2), 2, ''); $key = urldecode($key); $value = urldecode($value);
        if (in_array($key, ['preview', 'preview_id', 'preview_nonce', 'rnl_station', 'rnl_dashboard', 'rest_route'], true)) return null;
        if (str_contains($key, '[') && in_array(strstr($key, '[', true), CONTEXT_QUERY, true)) return null;
        if (!in_array($key, CONTEXT_QUERY, true)) {
            if ($key === '' || preg_match('/^utm_[a-z_]+$/iD', $key) || in_array($key, ['gclid', 'fbclid', 'msclkid', '_gl', 'rnl_day', 'rnl_level', 'rnl_view', 'rnl_combine', 'rnl_main'], true)) continue;
            return null;
        }
        if (isset($query[$key]) || strlen($value) > 200 || $value === '') return null;
        if (in_array($key, ['p', 'page_id', 'rnl_course', 'rnl_period'], true) && !context_id($value)) return null;
        if ($key === 'eventDate' && !date_setting($value)) return null;
        if ($key === 'lang' && (supported_language($value) !== supported_language($code))) return null;
        if ($key === 'post_type' && !in_array($value, ['post', 'page', 'avada_faq', 'tribe_events'], true)) return null;
        $query[$key] = $value;
    }
    if (isset($query['p'], $query['page_id'])) return null;
    ksort($query);
    $origin = $parts['scheme'] . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    return $origin . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}

function context_id(mixed $value): int
{
    return (is_int($value) || is_string($value)) && preg_match('/^[1-9][0-9]{0,18}$/D', (string) $value)
        && filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false ? (int) $value : 0;
}

function context_same_url(string $left, string $right, string $code): bool
{
    $key = static function (string $url) use ($code): ?string {
        $clean = context_url($url, $code); if (!$clean) return null;
        $parts = wp_parse_url(remove_query_arg('lang', $clean));
        return ($parts['scheme'] ?? '') . '://' . ($parts['host'] ?? '') . ':' . ($parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80))
            . (rtrim($parts['path'] ?? '/', '/') ?: '/') . '?' . ($parts['query'] ?? '');
    };
    $a = $key($left); return $a !== null && $a === $key($right);
}

function context_public_post(int $id, string $code): ?\WP_Post
{
    if ($id < 1) return null;
    $post = get_post($id);
    if (!$post || !in_array($post->post_type, ['page', 'post', 'avada_faq', 'tribe_events'], true)
        || $post->post_status !== 'publish' || $post->post_password !== '' || !is_post_publicly_viewable($post)) return null;
    $details = apply_filters('wpml_element_language_details', null, ['element_id' => $post->ID, 'element_type' => 'post_' . $post->post_type]);
    if (is_object($details) && isset($details->language_code) && supported_language($details->language_code) !== supported_language($code)) return null;
    return $post;
}

function context_translated_id(int $id, string $code): int
{
    if (!$id) return 0;
    if (context_public_post($id, $code)) return $id;
    $type = get_post_type($id);
    return $type ? (int) apply_filters('wpml_object_id', $id, $type, false, $code) : 0;
}

function context_permalink(int $id, string $code): string
{
    return esc_url_raw((string) apply_filters('wpml_permalink', get_permalink($id) ?: '', $code, true), ['http', 'https']);
}

/** Resolve configured pages even when a theme/language rewrite cannot reverse their permalink. */
function context_configured_page(string $url, string $code, array $rules, int $coursePage = 0): \WP_Post|false|null
{
    $ids = array_column($rules, 'page_id');
    foreach (options()['pages'] as $pages) $ids = array_merge($ids, array_values($pages));
    $ids[] = (int) get_option('page_on_front');
    $ids[] = $coursePage;
    $matches = [];
    foreach (array_unique(array_map('intval', $ids)) as $id) {
        $id = context_translated_id($id, $code);
        if ($id && ($page = context_public_post($id, $code))
            && context_same_url($url, context_permalink($id, $code), $code)) $matches[$id] = $page;
    }
    // Never guess between multiple public objects sharing an address.
    return count($matches) > 1 ? false : ($matches ? reset($matches) : null);
}

/** An unrelated provider failure must not suppress WordPress/FAQ context. */
function context_course_page(string $code): ?\WP_Post
{
    try {
        return is_callable([PublicSite::class, 'pageId']) ? context_public_post(PublicSite::pageId(), $code) : null;
    } catch (\Throwable $error) {
        do_action('salsanor_assistent_context_error', $error);
        return null;
    }
}

function context_general(string $lang, string $code, string $reason = 'unresolved'): array
{
    $time = now()->getTimestamp();
    return ['schema' => 1, 'type' => 'unknown', 'language' => $lang, 'site_language' => $code,
        'source' => $reason === 'excluded' ? 'excluded' : 'automatic', 'reference' => null, 'page' => null,
        'now' => $time, 'expires_at' => $time + 300];
}

function context_record(string $type, ?\WP_Post $page, array $reference, string $lang, string $code, string $source = 'automatic', ?int $expires = null): array
{
    $result = context_general($lang, $code);
    return array_replace($result, ['type' => $type, 'source' => $source, 'reference' => $reference,
        'page' => $page ? ['id' => $page->ID, 'post_type' => $page->post_type, 'title' => plain($page->post_title), 'url' => context_permalink($page->ID, $code)] : null,
        'expires_at' => $expires && $expires > $result['now'] ? min($result['expires_at'], $expires) : $result['expires_at']]);
}

/** Read RegiNor's public projection, never its private storage or title matching. */
function context_catalog(): array
{
    if (!class_exists(Catalog::class)) throw new \RuntimeException('RegiNor unavailable');
    $clock = new class(now()) implements \RegiNor\Lite\Domain\Publication\Clock {
        public function __construct(private readonly \DateTimeImmutable $time) {}
        public function now(): \DateTimeImmutable { return $this->time; }
    };
    $catalog = (new Catalog($clock))->read();
    if (!isset($catalog['groups'], $catalog['periods'], $catalog['now'])
        || !is_array($catalog['groups']) || !is_array($catalog['periods'])
        || (isset($catalog['expires_at']) && (int) $catalog['expires_at'] <= now()->getTimestamp())) throw new \RuntimeException('Unsupported or expired catalog');
    source_read('courses'); return $catalog;
}

function context_course(array $catalog, int $period, int $group, ?\WP_Post $page, string $lang, string $code, string $source = 'automatic'): array
{
    $groups = array_values(array_filter($catalog['groups'], static fn ($row) => (int) $row['id'] === $group && ($row['status'] ?? '') !== 'hidden'));
    if (count($groups) !== 1) return context_general($lang, $code);
    $actual = (int) $groups[0]['period_id'];
    if (($period && $period !== $actual) || !isset($catalog['periods'][$actual])) return context_general($lang, $code);
    return context_record('course', $page, ['source' => 'reginor', 'period_id' => $actual, 'group_id' => $group], $lang, $code, $source, isset($catalog['expires_at']) ? (int) $catalog['expires_at'] : null);
}

function context_event_record(object $event, string $lang, string $code, string $source = 'automatic'): array
{
    $row = project_event($event, $lang, true);
    if (!$row || supported_language($row['lang']) !== $lang || !($post = context_public_post($row['event_id'], $code))) return context_general($lang, $code);
    source_read('events');
    return context_record('event', $post, ['source' => 'tec', 'event_id' => $row['event_id'], 'occurrence_id' => $row['id'],
        'occurrence_key' => $row['key'], 'url' => esc_url_raw((string) apply_filters('wpml_permalink', (string) $event->permalink, $code, true), ['http', 'https'])], $lang, $code, $source);
}

/** Let TEC/Pro parse its own translated routes and decorate actual occurrences. */
function context_event_url(string $url, string $lang, string $code): ?array
{
    if (!function_exists('tribe_events') || !class_exists('Tribe__Events__Rewrite')) return null;
    $vars = \Tribe__Events__Rewrite::instance()->parse_request($url, [], true);
    if (!empty($vars['tribe_events']) && is_string($vars['tribe_events'])) $vars = array_replace($vars, ['name' => $vars['tribe_events'], 'post_type' => 'tribe_events']);
    if (($vars['post_type'] ?? '') !== 'tribe_events' || empty($vars['name']) || !is_string($vars['name'])) return null;
    $args = ['name' => $vars['name'], 'lang' => $code, 'hide_subsequent_recurrences' => false];
    if (isset($vars['eventDate'])) {
        if (!is_string($vars['eventDate']) || !date_setting($vars['eventDate'])) return context_general($lang, $code);
        $args['eventDate'] = $vars['eventDate'];
    }
    $events = tribe_events()->where('status', 'publish')->where('hidden', false)->where_args($args)->per_page(2)->all();
    $matches = [];
    foreach ($events as $event) {
        $permalink = (string) apply_filters('wpml_permalink', (string) $event->permalink, $code, true);
        if (context_same_url($url, $permalink, $code)) $matches[] = $event;
    }
    if (count($matches) !== 1) return context_general($lang, $code);
    return context_event_record($matches[0], $lang, $code);
}

/** Exact rule wins; otherwise one unambiguous translated rule may apply. */
function context_rule(int $page, array $rules, string $code): ?array
{
    $exact = array_values(array_filter($rules, static fn ($row) => (int) ($row['page_id'] ?? 0) === $page));
    $matches = $exact ?: array_values(array_filter($rules, static fn ($row) => context_translated_id((int) ($row['page_id'] ?? 0), $code) === $page));
    return count($matches) > 1 ? ['type' => 'exclude'] : ($matches[0] ?? null);
}

function context_apply_rule(array $rule, \WP_Post $page, string $lang, string $code): array
{
    $type = $rule['type'];
    if ($type === 'exclude') return context_general($lang, $code, 'excluded');
    if ($type === 'course') return context_course(context_catalog(), (int) $rule['period_id'], (int) $rule['group_id'], $page, $lang, $code, 'override');
    if ($type === 'event') {
        if (!function_exists('tribe_get_event')) return context_general($lang, $code);
        $event = tribe_get_event((int) $rule['occurrence_id']);
        // A recurring parent is not a concrete custom-table occurrence.
        if (!$event || (function_exists('tribe_is_recurring_event') && tribe_is_recurring_event($event->ID)
            && (int) apply_filters('tec_events_custom_tables_v1_normalize_occurrence_id', (int) $event->ID) === (int) $event->ID)) return context_general($lang, $code);
        $result = context_event_record($event, $lang, $code, 'override');
        if ($result['type'] === 'event') $result['page'] = ['id' => $page->ID, 'post_type' => $page->post_type, 'title' => plain($page->post_title), 'url' => context_permalink($page->ID, $code)];
        return $result;
    }
    if (!isset(CONTEXT_TYPES[$type])) return context_general($lang, $code);
    return context_record($type, $page, ['source' => 'wordpress', 'post_id' => $page->ID], $lang, $code, 'override');
}

function resolve_page_context(string $input, string $lang, string $code, ?array $rules = null): array
{
    $general = context_general($lang, $code);
    try {
        $url = context_url($input, $code); if (!$url || !options()['enabled']) return $general;
        $rules ??= options()['context_rules'];
        parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $query);
        $base = remove_query_arg(['rnl_course', 'rnl_period'], $url);
        $coursePage = context_course_page($code);
        $page = context_configured_page($base, $code, $rules, $coursePage?->ID ?? 0);
        if ($page === false) return $general;
        if (!$page) {
            $postId = (int) url_to_postid($base);
            if (!$postId && isset($query['avada_faq'])) {
                $posts = get_posts(['post_type' => 'avada_faq', 'name' => $query['avada_faq'], 'post_status' => 'publish', 'numberposts' => 2, 'suppress_filters' => false]);
                if (count($posts) === 1) $postId = $posts[0]->ID;
            }
            $page = context_public_post($postId, $code);
            if ($page && !context_same_url($base, context_permalink($page->ID, $code), $code)) $page = null;
        }
        $hasCourseQuery = isset($query['rnl_course']) || isset($query['rnl_period']);
        $rule = $page ? context_rule($page->ID, $rules, $code) : null;
        // A host-page mapping must not replace the identity of a concrete provider route.
        if ($rule && (!$hasCourseQuery || $rule['type'] === 'exclude')) return context_apply_rule($rule, $page, $lang, $code);
        $types = [];
        if ($page) foreach (['courses', 'membership'] as $type) {
            foreach (options()['pages'][$type] ?? [] as $id) if (context_translated_id((int) $id, $code) === $page->ID) $types[$type] = true;
        }
        $courseLanding = $page && (($coursePage && $page->ID === $coursePage->ID) || isset($types['courses']) || ($rule['type'] ?? '') === 'courses');
        if ($courseLanding) $types['courses'] = true;
        if ($hasCourseQuery) {
            if (!$courseLanding || count($types) > 1) return $general;
            $catalog = context_catalog(); $period = (int) ($query['rnl_period'] ?? 0);
            if (isset($query['rnl_course'])) return context_course($catalog, $period, (int) $query['rnl_course'], $page, $lang, $code);
            return isset($catalog['periods'][$period]) ? context_record('courses', $page, ['source' => 'reginor', 'period_id' => $period], $lang, $code, 'automatic', $catalog['expires_at'] ?? null) : $general;
        }
        // Classify resolved WordPress pages before consulting unrelated URL adapters.
        if ($page && $page->post_type !== 'tribe_events') {
            if (context_same_url($url, context_home($code), $code)) $types['home'] = true;
            if ($page->post_type === 'avada_faq') $types['faq'] = true;
            if ($page->post_type === 'post') $types['article'] = true;
            return count($types) === 1 ? context_record(array_key_first($types), $page, ['source' => 'wordpress', 'post_id' => $page->ID], $lang, $code) : $general;
        }
        if (!$page && context_same_url($url, context_home($code), $code) && get_option('show_on_front') !== 'page') {
            return context_record('home', null, ['source' => 'wordpress'], $lang, $code);
        }
        try { if (!$page && $coursePage && is_callable([PublicRoutes::class, 'resolve']) && PublicRoutes::enabled()) {
            $index = PublicRoutes::url(0, null, $code);
            $hostRule = context_rule($coursePage->ID, $rules, $code);
            if (context_same_url($url, $index, $code)) return ($hostRule['type'] ?? '') === 'exclude'
                ? context_general($lang, $code, 'excluded') : context_record('courses', $coursePage, ['source' => 'wordpress', 'post_id' => $coursePage->ID], $lang, $code);
            $prefix = trailingslashit((string) wp_parse_url($index, PHP_URL_PATH)); $path = (string) wp_parse_url($url, PHP_URL_PATH);
            if (str_starts_with($path, $prefix)) {
                $parts = explode('/', trim(substr($path, strlen($prefix)), '/')); if (count($parts) > 2) return $general;
                $catalog = context_catalog(); $selection = PublicRoutes::resolve($catalog, $parts[0], $parts[1] ?? '', $code);
                if (!$selection || !context_same_url($url, PublicRoutes::url((int) $selection['period'], $selection['group'], $code), $code)) return $general;
                if (($hostRule['type'] ?? '') === 'exclude') return context_general($lang, $code, 'excluded');
                return $selection['group'] ? context_course($catalog, (int) $selection['period'], (int) $selection['group'], $coursePage, $lang, $code)
                    : context_record('courses', $coursePage, ['source' => 'reginor', 'period_id' => (int) $selection['period']], $lang, $code, 'automatic', $catalog['expires_at'] ?? null);
            }
        } } catch (\Throwable $error) { do_action('salsanor_assistent_context_error', $error); }
        $event = context_event_url($url, $lang, $code);
        if ($event !== null) {
            // A parent mapping may exclude the series, but cannot replace this dated occurrence.
            if ($event['type'] === 'event' && (context_rule($event['page']['id'], $rules, $code)['type'] ?? '') === 'exclude') return context_general($lang, $code, 'excluded');
            return $event;
        }
        if (!$page) return $general;
        if ($page->post_type === 'tribe_events') {
            if (!function_exists('tribe_get_event')) return $general;
            $event = tribe_get_event($page->ID);
            if (!$event || (function_exists('tribe_is_recurring_event') && tribe_is_recurring_event($page->ID))) return $general;
            return context_event_record($event, $lang, $code);
        }
        return $general;
    } catch (\Throwable $error) {
        do_action('salsanor_assistent_context_error', $error);
        // A failing/missing adapter never leaves a previously selected subject in use.
        return $general;
    }
}

function register_context_routes(): void
{
    $args = ['url' => ['type' => 'string', 'required' => true, 'maxLength' => 2048],
        'lang' => ['type' => 'string', 'required' => true, 'validate_callback' => static fn ($v) => is_string($v) && preg_match('/^(?:nb|no|en|es)(?:[-_][a-z0-9]{2,8})*$/iD', $v) === 1]];
    register_rest_route(REST, '/context', ['methods' => 'POST', 'permission_callback' => '__return_true', 'args' => $args,
        'callback' => static function (\WP_REST_Request $request) {
            $body = $request->get_json_params() ?? [];
            if (!isset($body['url'], $body['lang']) || array_diff(array_keys($body), ['url', 'lang'])) return response(['error' => 'invalid_context_request'], 400);
            return localized_response($request, static fn ($lang, $code) => response(resolve_page_context($body['url'], $lang, $code)));
        }]);
    register_rest_route(REST, '/context/preview', ['methods' => 'POST', 'permission_callback' => static fn () => current_user_can('manage_options'), 'args' => $args,
        'callback' => static function (\WP_REST_Request $request) {
            try { $rules = validate_context_rules(($request->get_json_params() ?? [])['rules'] ?? options()['context_rules']); }
            catch (\InvalidArgumentException) { return response(['error' => 'invalid_context_rules'], 400); }
            return localized_response($request, static fn ($lang, $code) => response(resolve_page_context($request['url'], $lang, $code, $rules)));
        }]);
}
