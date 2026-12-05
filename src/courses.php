<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

use DateTimeImmutable;
use DateTimeZone;
use RegiNor\Lite\Domain\Publication\Clock;
use RegiNor\Lite\Frontend\Catalog;
use RegiNor\Lite\Frontend\PublicRoutes;
use RegiNor\Lite\Frontend\PublicSite;
use WP_REST_Request;
use WP_REST_Response;

function register_routes(): void
{
    register_rest_route(REST, '/appearance', [
        'methods' => 'GET, POST', 'permission_callback' => '__return_true',
        'callback' => static fn () => response(appearance()),
    ]);
    $args = [
        'lang' => ['type' => 'string', 'validate_callback' => static fn ($value): bool =>
            is_string($value) && preg_match('/^(?:en|es|nb|no)(?:[-_][a-z0-9]{2,8})*$/iD', $value) === 1],
    ];
    register_rest_route(REST, '/navigation', [
        'methods' => 'GET, POST', 'permission_callback' => '__return_true', 'args' => $args,
        'callback' => static fn (WP_REST_Request $request) => localized_response($request,
            static fn (string $lang) => response(navigation($lang))),
    ]);
    $courseArgs = $args + [
        'show_ongoing' => ['type' => 'boolean', 'default' => false],
        'period' => ['type' => 'integer', 'minimum' => 1, 'maximum' => PHP_INT_MAX],
        'level' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
        'style' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200],
        'weekday' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 7],
        'page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 10000],
    ];
    $handler = ['permission_callback' => '__return_true', 'callback' => __NAMESPACE__ . '\\courses_endpoint'];
    register_rest_route(REST, '/courses', [
        ['methods' => 'GET', 'args' => $courseArgs] + $handler,
        ['methods' => 'POST', 'args' => $courseArgs + ['q' => ['type' => 'string', 'maxLength' => 200]]] + $handler,
    ]);
}

function response(array $data, int $status = 200): WP_REST_Response
{
    $response = new WP_REST_Response($data, $status);
    foreach (live_headers() as $name => $value) $response->header($name, $value);
    return $response;
}

function courses_endpoint(WP_REST_Request $request): WP_REST_Response
{
    return localized_response($request, static fn (string $lang, string $code) => course_response($request, $lang, $code));
}

function localized_response(WP_REST_Request $request, callable $work): WP_REST_Response
{
    $lang = supported_language($request['lang'] ?? '') ?? language();
    $code = site_language($lang, $request['lang']);
    return with_site_language($code, static fn () => $work($lang, $code));
}

function course_response(WP_REST_Request $request, string $lang, string $providerLang): WP_REST_Response
{
    $fallback = landing('courses', $lang);
    try {
        if (!class_exists(Catalog::class)) {
            return response(['lang' => $lang, 'items' => [], 'fallback_url' => $fallback['url']], 503);
        }
        $clock = new class(now()) implements Clock {
            public function __construct(private readonly DateTimeImmutable $time) {}
            public function now(): DateTimeImmutable
            {
                return $this->time;
            }
        };
        $catalog = (new Catalog($clock))->read();
        source_read('courses');
        $detail = static fn (int $period, int $group): string => course_detail_url($period, $group, $lang, $providerLang);
        $args = array_intersect_key($request->get_params(), array_flip(['q', 'period', 'level', 'style', 'weekday', 'page', 'show_ongoing']));
        if ($request->get_method() === 'POST') {
            // Course phrases are accepted only in the request body.
            $args['q'] = ($request->get_json_params() ?? [])['q'] ?? '';
        } else {
            unset($args['q']);
        }
        return response(project_courses($catalog, $args, $lang, $detail) + [
            'fallback_url' => $fallback['url'],
            'fallback_norwegian' => $fallback['norwegian'],
        ]);
    } catch (\Throwable $error) {
        do_action('salsanor_assistent_catalog_error', $error);
        return response(['lang' => $lang, 'items' => [], 'fallback_url' => $fallback['url']], 503);
    }
}

function course_detail_url(int $period, int $group, string $lang, string $code): string
{
    $page = is_callable([PublicSite::class, 'pageId']) ? PublicSite::pageId() : 0;
    if ($page && is_callable([PublicRoutes::class, 'enabled']) && is_callable([PublicRoutes::class, 'url']) && PublicRoutes::enabled()) return PublicRoutes::url($period, $group, $code);
    return $page ? add_query_arg(['rnl_period' => $period, 'rnl_course' => $group], get_permalink($page)) : landing('courses', $lang)['url'];
}

function plain(string $value): string
{
    return trim(html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function search_text(string $value): string
{
    return strtolower(remove_accents($value));
}

/** Search-only aliases; displayed course titles and levels stay editorial. */
function course_match_text(string $value): string
{
    $aliases = ['intro'=>'nybegynner', 'introkurs'=>'nybegynner', 'introduction'=>'nybegynner',
        'nybegynnerkurs'=>'nybegynner', 'nybegynnerkurset'=>'nybegynner', 'nybegynnerkursene'=>'nybegynner',
        'nybegynnere'=>'nybegynner', 'beginner'=>'nybegynner', 'beginners'=>'nybegynner',
        'principiante'=>'nybegynner', 'principiantes'=>'nybegynner', 'iniciacion'=>'nybegynner', 'basico'=>'nybegynner',
        'intermedio'=>'ovet', 'avanzado'=>'avansert', 'avanzados'=>'avansert',
        'intermediate'=>'ovet', 'advanced'=>'avansert', 'videregaende'=>'avansert', 'improver'=>'litt ovet', 'improvers'=>'litt ovet'];
    return trim((string) preg_replace_callback('/[\p{L}\p{N}]+/u', static fn ($m) => $aliases[$m[0]] ?? $m[0], search_text($value)));
}

function course_search(string $query): array
{
    $query = search_text($query);
    $nextStart = preg_match('/\b(neste|next|proxim[oa])\b/u', $query) === 1
        && preg_match('/kveld|session|sesion|lesson|time\b/u', $query) !== 1;
    $day = $month = $year = null;
    $months = ['januar' => 1, 'january' => 1, 'februar' => 2, 'february' => 2, 'mars' => 3, 'march' => 3,
        'april' => 4, 'mai' => 5, 'may' => 5, 'juni' => 6, 'june' => 6, 'juli' => 7, 'july' => 7,
        'august' => 8, 'september' => 9, 'oktober' => 10, 'october' => 10, 'november' => 11,
        'desember' => 12, 'december' => 12];
    if (preg_match('/\b(20\d\d)-(\d{2})-(\d{2})\b/', $query, $date)) {
        [, $year, $month, $day] = $date;
    } elseif (preg_match('/\b(\d{1,2})\.?\s+(' . implode('|', array_keys($months)) . ')(?:\s+(20\d\d))?\b/', $query, $date)) {
        $day = $date[1];
        $month = $months[$date[2]];
        $year = $date[3] ?? null;
    } elseif (preg_match('/\b(' . implode('|', array_keys($months)) . ')\s+(\d{1,2})(?:,?\s+(20\d\d))?\b/', $query, $date)) {
        $day = $date[2];
        $month = $months[$date[1]];
        $year = $date[3] ?? null;
    }
    if (isset($date[0])) {
        $query = str_replace($date[0], ' ', $query);
    }
    $tokens = preg_split('/[^\p{L}\p{N}]+/u', course_match_text($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $weekdays = ['mandag' => 1, 'monday' => 1, 'tirsdag' => 2, 'tuesday' => 2, 'onsdag' => 3, 'wednesday' => 3,
        'torsdag' => 4, 'thursday' => 4, 'fredag' => 5, 'friday' => 5, 'lordag' => 6, 'saturday' => 6, 'sondag' => 7, 'sunday' => 7];
    $days = array_intersect_key($weekdays, array_flip($tokens));
    $weekday = count(array_unique($days)) === 1 ? (int) reset($days) : 0;
    $tokens = array_diff($tokens, array_keys($days), ['finn', 'finne', 'finnes', 'jeg', 'vil', 'melde', 'meld', 'meg', 'pa', 'kurs', 'i', 'den',
        'et', 'en', 'og', 'til', 'kan', 'du', 'vi', 'onsker', 'gjerne', 'ta', 'begynne', 'danse', 'som', 'vis',
        'har', 'dere', 'er', 'det', 'noen', 'hvilket', 'hvilke', 'passer', 'leter', 'ser', 'etter',
        'nar', 'neste', 'starter', 'start', 'begynner', 'when', 'is', 'the', 'next', 'starts', 'starting',
        'cuando', 'es', 'el', 'la', 'los', 'las', 'un', 'una', 'para', 'de', 'del', 'curso', 'cursos', 'clase', 'clases',
        'proximo', 'proxima', 'quiero', 'buscar', 'encontrar', 'empieza', 'comienza', 'soy', 'hay',
        'find', 'a', 'course', 'courses', 'class', 'classes', 'on', 'in', 'register', 'for', 'the', 'and',
        'i', 'would', 'like', 'to', 'want', 'show', 'me', 'dance']);
    return ['day' => (int) $day, 'month' => (int) $month, 'year' => (int) $year, 'weekday' => $weekday, 'tokens' => $tokens, 'next_start' => $nextStart];
}

function session_matches(array $session, array $search, int $weekday): bool
{
    return (!$search['day'] || (int) $session['start']->format('j') === $search['day'])
        && (!$search['month'] || (int) $session['start']->format('n') === $search['month'])
        && (!$search['year'] || (int) $session['start']->format('Y') === $search['year'])
        && (!$weekday || (int) $session['start']->format('N') === $weekday);
}

function selected_session(array $group, array $search, int $weekday, int $now): ?array
{
    $past = null;
    foreach ($group['sessions'] ?? [] as $session) {
        if (($session['status'] ?? '') === 'cancelled' || empty($session['starts_at']) || empty($session['ends_at'])) {
            continue;
        }
        $zone = new DateTimeZone($session['timezone'] ?? 'Europe/Oslo');
        $start = (new DateTimeImmutable($session['starts_at'], $zone))->setTimezone($zone);
        $end = (new DateTimeImmutable($session['ends_at'], $zone))->setTimezone($zone);
        $session += ['start' => $start, 'end' => $end];
        if (!session_matches($session, $search, $weekday)) {
            continue;
        }
        if ($end->getTimestamp() > $now) {
            return $session;
        }
        $past = $session;
    }
    return $past;
}

function course_actions(string $status, string $registration, string $detail, string $lang): array
{
    $actions = [];
    if ($registration && in_array($status, ['available', 'external', 'waiting'], true)) {
        $actions[] = [
            'label' => $status === 'waiting' ? label($lang, 'Join the waiting list') : label($lang, 'Register'),
            'url' => $registration, 'kind' => 'registration',
            'letsreg' => $status !== 'external',
        ];
    }
    $actions[] = ['label' => $status === 'dropin'
        ? label($lang, 'See time and venue')
        : label($lang, 'Course details'), 'url' => $detail, 'kind' => 'details'];
    return $actions;
}

function project_courses(array $catalog, array $filters, string $lang, callable $detail): array
{
    if (!isset($catalog['groups'], $catalog['periods'], $catalog['now'])) {
        throw new \UnexpectedValueException('Unsupported RegiNor catalog.');
    }
    $now = (int) $catalog['now'];
    $expiry = $catalog['expires_at'] ?? null;
    $search = course_search($filters['q'] ?? '');
    $showOngoing = rest_sanitize_boolean($filters['show_ongoing'] ?? false);
    $weekday = (int) ($filters['weekday'] ?? $search['weekday']);
    $options = ['period' => [], 'level' => [], 'style' => []];
    $cards = [];
    $statuses = [
        'available' => 'Registration open', 'external' => 'Registration open',
        'waiting' => 'Waiting list', 'dropin' => 'Drop-in only',
        'later' => 'Registration has not opened',
        'closed' => 'Registration closed', 'full' => 'Full',
        'cancelled' => 'Cancelled', 'ended' => 'Finished',
        'unknown' => 'Registration status to be confirmed',
    ];
    foreach ($catalog['groups'] as $group) {
        $id = (int) $group['id'];
        $periodId = (int) $group['period_id'];
        if (($group['status'] ?? '') === 'hidden' || !isset($catalog['periods'][$periodId])) {
            continue;
        }
        $period = plain($catalog['periods'][$periodId]['title']);
        $title = plain($group['title']);
        $level = plain(($group['level_name'] ?? '') ?: ($group['level'] ?? ''));
        $style = plain($group['dance_style'] ?? '');
        $options['period'][$periodId] = $period;
        if ($level !== '') {
            $options['level'][$level] = $level;
        }
        if ($style !== '') {
            $options['style'][$style] = $style;
        }
        if ((isset($filters['period']) && (int) $filters['period'] !== $periodId)
            || (isset($filters['style']) && $filters['style'] !== $style)
            || (isset($filters['level']) && ($filters['level'] === 'beginner'
                ? !preg_match('/(?:^|\W)(intro|introkurs|nybegynner\w*|beginner\w*|introduction|principiante\w*|iniciacion)(?:\W|$)/i', search_text("$title $level"))
                : $filters['level'] !== $level))) {
            continue;
        }
        $haystack = course_match_text("$title $level $style $period");
        foreach ($search['tokens'] as $token) {
            if (!str_contains($haystack, $token)) {
                continue 2;
            }
        }
        $phrase = implode(' ', $search['tokens']);
        $relevance = 0;
        if ($phrase !== '') {
            foreach ([[$title, 100], [$level, 80], [$style, 60]] as [$field, $weight]) {
                $text = course_match_text((string) $field);
                if (trim(search_text((string) ($filters['q'] ?? ''))) === search_text((string) $field)) $relevance = max($relevance, $weight + 20);
                if ($text === $phrase) $relevance = max($relevance, $weight);
                elseif (str_contains($text, $phrase)) $relevance = max($relevance, (int) ($weight / 3));
            }
        }
        $session = selected_session($group, $search, $weekday, $now);
        if (!$session && ($search['day'] || $weekday)) {
            continue;
        }
        // A weekday filter reflects a real upcoming session, including moves.
        if ($weekday && $session && $session['end']->getTimestamp() <= $now) {
            continue;
        }
        $status = $group['status'] ?? 'unknown';
        $status = isset($statuses[$status]) ? $status : 'unknown';
        $registration = https_url((string) ($group['registration_url'] ?? ''));
        if (!$registration && in_array($status, ['available', 'external', 'waiting'], true)) {
            $status = 'unknown';
        }
        if ($status === 'dropin' && empty($group['dropin_only'])) {
            $status = 'unknown';
        }
        $first = empty($group['first']) ? null : strtotime($group['first']);
        $last = empty($group['last']) ? null : strtotime($group['last']);
        if (!$last) {
            // Older catalogs can omit last; use only real, non-cancelled course evenings.
            foreach ($group['sessions'] ?? [] as $evening) {
                if (($evening['status'] ?? '') === 'cancelled' || empty($evening['ends_at'])) continue;
                $end = strtotime($evening['ends_at']);
                if ($end) $last = max($last ?? 0, $end);
            }
        }
        $inactive = in_array($status, ['ended', 'cancelled'], true) || ($last && $last <= $now);
        $ongoing = !$inactive && $first && $first <= $now && $last && $last > $now;
        $upcoming = !$inactive && $first && $first > $now;
        $timeRank = $inactive ? 3 : ($ongoing ? ($showOngoing ? 0 : 1) : ($upcoming ? ($showOngoing ? 1 : 0) : 2));
        if ($search['next_start'] && !$upcoming) continue;
        foreach ([$first, $last] as $boundary) {
            if ($boundary > $now) $expiry = $expiry ? min($expiry, $boundary) : $boundary;
        }
        $url = $detail($periodId, $id);
        $sessionData = $session ? [
            'starts_at' => $session['start']->format(DATE_ATOM), 'ends_at' => $session['end']->format(DATE_ATOM),
            'timezone' => $session['start']->getTimezone()->getName(),
            'start_time' => $session['start']->format('H:i'), 'end_time' => $session['end']->format('H:i'),
        ] : null;
        $venue = $session ? plain($session['venue'] ?? '') : '';
        $cards[] = [
            'id' => $id, 'period_id' => $periodId, 'period' => $period, 'title' => $title, 'level' => $level,
            'next_session' => $sessionData, 'venue' => $venue, 'room' => $session ? plain($session['room'] ?? '') : '',
            'first_start' => $first ? (new DateTimeImmutable('@' . $first))->setTimezone(oslo())->format(DATE_ATOM) : null,
            'address' => $session ? plain($session['address'] ?? '') : '',
            'status' => $status, 'status_label' => label($lang, $statuses[$status]),
            'ongoing' => (bool) $ongoing,
            'started' => $first && $first <= $now && in_array($status, ['available', 'external', 'waiting'], true),
            'opens_at' => $status === 'later' ? ($group['effective_registration_from'] ?? null) : null,
            'detail_url' => $url, 'actions' => course_actions($status, $registration, $url, $lang),
            'sort' => [
                $timeRank,
                $search['next_start'] ? $first : -$relevance,
                $session ? $session['start']->getTimestamp() : PHP_INT_MAX, $id,
            ],
        ];
    }
    usort($cards, static fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);
    $page = (int) ($filters['page'] ?? 1);
    $items = array_map(static function (array $card): array {
        unset($card['sort']);
        return $card;
    }, array_slice($cards, ($page - 1) * 10, 10));
    foreach ($options as &$values) {
        asort($values, SORT_NATURAL | SORT_FLAG_CASE);
        $values = array_map(static fn ($id, $label) => ['value' => (string) $id, 'label' => $label], array_keys($values), $values);
    }
    unset($values);
    return ['lang' => $lang, 'items' => $items, 'filters' => $options, 'page' => $page, 'intent' => $search['next_start'] ? 'next_start' : 'courses',
        'total' => count($cards), 'now' => $now, 'expires_at' => $expiry];
}
