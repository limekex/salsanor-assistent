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
    $args = [
        'lang' => ['type' => 'string', 'enum' => ['nb', 'en']],
    ];
    register_rest_route(REST, '/navigation', [
        'methods' => 'GET', 'permission_callback' => '__return_true', 'args' => $args,
        'callback' => static fn (WP_REST_Request $request) => response(navigation($request['lang'] ?? language())),
    ]);
    $courseArgs = $args + [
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
    $response->header('Cache-Control', 'no-store, max-age=0');
    return $response;
}

function courses_endpoint(WP_REST_Request $request): WP_REST_Response
{
    $lang = $request['lang'] ?? language();
    $previous = apply_filters('wpml_current_language', null);
    $providerLang = $lang === 'en' ? 'en' : (in_array($previous, ['nb', 'nb-no', 'no'], true) ? $previous : 'nb');
    $switch = $previous && $previous !== $providerLang;
    if ($switch) {
        // Discover the installed WPML code for Bokmål instead of guessing from the URL.
        $active = apply_filters('wpml_active_languages', null, ['skip_missing' => 0]);
        $default = apply_filters('wpml_default_language', null);
        if ($lang === 'nb' && empty($active['nb']) && in_array($default, ['no', 'nb-no'], true)) {
            $providerLang = $default;
        }
        do_action('wpml_switch_language', $providerLang);
    }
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
        $page = class_exists(PublicSite::class) && is_callable([PublicSite::class, 'pageId']) ? PublicSite::pageId() : 0;
        $queryBase = $page ? (string) get_permalink($page) : $fallback['url'];
        $pretty = $page && class_exists(PublicRoutes::class) && is_callable([PublicRoutes::class, 'enabled'])
            && is_callable([PublicRoutes::class, 'url']) && PublicRoutes::enabled();
        $detail = static fn (int $period, int $group): string => $pretty
            ? PublicRoutes::url($period, $group, $providerLang)
            : ($page ? add_query_arg('rnl_course', $group, $queryBase) : $fallback['url']);
        $args = array_intersect_key($request->get_params(), array_flip(['q', 'period', 'level', 'style', 'weekday', 'page']));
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
    } finally {
        if ($switch) {
            do_action('wpml_switch_language', $previous);
        }
    }
}

function plain(string $value): string
{
    return trim(html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function search_text(string $value): string
{
    return strtolower(remove_accents($value));
}

function course_search(string $query): array
{
    $query = search_text($query);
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
    $tokens = preg_split('/[^\p{L}\p{N}]+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $weekdays = ['mandag' => 1, 'monday' => 1, 'tirsdag' => 2, 'tuesday' => 2, 'onsdag' => 3, 'wednesday' => 3,
        'torsdag' => 4, 'thursday' => 4, 'fredag' => 5, 'friday' => 5, 'lordag' => 6, 'saturday' => 6, 'sondag' => 7, 'sunday' => 7];
    $days = array_intersect_key($weekdays, array_flip($tokens));
    $weekday = count(array_unique($days)) === 1 ? (int) reset($days) : 0;
    $tokens = array_diff($tokens, array_keys($days), ['finn', 'jeg', 'vil', 'melde', 'meld', 'meg', 'pa', 'kurs', 'i', 'den',
        'find', 'a', 'course', 'on', 'in', 'register', 'for', 'the', 'and']);
    return ['day' => (int) $day, 'month' => (int) $month, 'year' => (int) $year, 'weekday' => $weekday, 'tokens' => $tokens];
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
            'label' => $status === 'waiting' ? label($lang, 'Sett meg på venteliste', 'Join the waiting list') : label($lang, 'Meld meg på', 'Register'),
            'url' => $registration, 'kind' => 'registration',
            'letsreg' => $status !== 'external',
        ];
    }
    $actions[] = ['label' => $status === 'dropin'
        ? label($lang, 'Se tid og oppmøtested', 'See time and venue')
        : label($lang, 'Se kursinfo', 'Course details'), 'url' => $detail, 'kind' => 'details'];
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
    $weekday = (int) ($filters['weekday'] ?? $search['weekday']);
    $options = ['period' => [], 'level' => [], 'style' => []];
    $cards = [];
    $statuses = [
        'available' => ['Åpen påmelding', 'Registration open'], 'external' => ['Åpen påmelding', 'Registration open'],
        'waiting' => ['Venteliste', 'Waiting list'], 'dropin' => ['Kun drop-in', 'Drop-in only'],
        'later' => ['Påmeldingen har ikke åpnet', 'Registration has not opened'],
        'closed' => ['Påmeldingen er stengt', 'Registration closed'], 'full' => ['Fullt', 'Full'],
        'cancelled' => ['Avlyst', 'Cancelled'], 'ended' => ['Avsluttet', 'Finished'],
        'unknown' => ['Påmelding må avklares', 'Registration status to be confirmed'],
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
                ? !preg_match('/(?:^|\W)(intro|introkurs|nybegynner\w*|beginner\w*|introduction)(?:\W|$)/i', search_text("$title $level"))
                : $filters['level'] !== $level))) {
            continue;
        }
        $haystack = search_text("$title $level $style $period");
        foreach ($search['tokens'] as $token) {
            if (!str_contains($haystack, $token)) {
                continue 2;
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
        if ($first > $now) {
            $expiry = $expiry ? min($expiry, $first) : $first;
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
            'address' => $session ? plain($session['address'] ?? '') : '',
            'status' => $status, 'status_label' => label($lang, ...$statuses[$status]),
            'started' => $first && $first <= $now && in_array($status, ['available', 'external', 'waiting'], true),
            'opens_at' => $status === 'later' ? ($group['effective_registration_from'] ?? null) : null,
            'detail_url' => $url, 'actions' => course_actions($status, $registration, $url, $lang),
            'sort' => [
                $session && $session['end']->getTimestamp() > $now && !in_array($status, ['ended', 'cancelled'], true) ? 0 : 1,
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
    return ['lang' => $lang, 'items' => $items, 'filters' => $options, 'page' => $page,
        'total' => count($cards), 'now' => $now, 'expires_at' => $expiry];
}
