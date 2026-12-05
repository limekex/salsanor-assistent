<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

/** Calendar dates in the API form a half-open interval [from, to). */
function event_window(array $args): array
{
    $today = now()->setTimezone(oslo())->setTime(0, 0);
    $from = now();
    $to = $today->modify('+30 days');
    if (($args['window'] ?? '') === 'today') {
        $from = $today; $to = $today->modify('+1 day');
    } elseif (($args['window'] ?? '') === 'weekend') {
        $weekday = (int) $today->format('N');
        $from = $today->modify(sprintf('%+d days', $weekday === 7 ? -1 : 6 - $weekday));
        $to = $from->modify('+2 days');
    }
    if (!empty($args['from']) || !empty($args['to'])) {
        if (empty($args['from']) || empty($args['to']) || !date_setting($args['from']) || !date_setting($args['to'])) {
            throw new \InvalidArgumentException('invalid_dates');
        }
        $from = new \DateTimeImmutable($args['from'], oslo());
        $to = new \DateTimeImmutable($args['to'], oslo());
    }
    if ($from >= $to || $from->diff($to)->days > 90) throw new \InvalidArgumentException('invalid_window');
    return [$from, $to];
}

function project_event(object $event, string $lang, bool $direct = false): ?array
{
    $occurrence = (int) ($event->ID ?? 0);
    $id = (int) apply_filters('tec_events_custom_tables_v1_normalize_occurrence_id', $occurrence);
    $post = get_post($id);
    if (!$post || $post->post_type !== 'tribe_events' || $post->post_status !== 'publish' || $post->post_password !== ''
        || get_post_meta($id, '_EventHideFromUpcoming', true)) return null;
    $details = apply_filters('wpml_element_language_details', null, ['element_id' => $id, 'element_type' => 'post_tribe_events']);
    $actual = is_object($details) && isset($details->language_code) ? (string) $details->language_code
        : (supported_language(get_locale()) ?? 'nb');
    $norwegian = $lang !== 'nb' && supported_language($actual) === 'nb';
    if (supported_language($actual) !== $lang && !$norwegian) return null;
    $status = (string) ($event->event_status ?? get_post_meta($id, '_tribe_events_status', true));
    $cancelled = in_array($status, ['canceled', 'cancelled'], true);
    if ($cancelled && !$direct) return null;
    $dates = $event->dates ?? null;
    if (!$dates || !($dates->start instanceof \DateTimeInterface) || !($dates->end instanceof \DateTimeInterface)) {
        throw new \RuntimeException('Unsupported TEC occurrence dates');
    }
    $zone = new \DateTimeZone((string) $event->timezone);
    $start = \DateTimeImmutable::createFromInterface($dates->start)->setTimezone($zone);
    $end = \DateTimeImmutable::createFromInterface($dates->end)->setTimezone($zone);
    $allDay = (bool) $event->all_day;
    if ($allDay) {
        // TEC's final all-day date is inclusive (normally 23:59:59).
        $start = $start->setTime(0, 0);
        $end = $end->setTime(0, 0)->modify('+1 day');
    }
    if ($end <= $start) return null;
    $url = esc_url_raw((string) $event->permalink, ['http', 'https']);
    if (!$url) throw new \RuntimeException('Unsupported TEC occurrence permalink');
    $owner = '\RegiNor\Lite\Infrastructure\TecBridge';
    $period = is_callable([$owner, 'owner']) ? (int) $owner::owner($id) : 0;
    $periodUrl = $period && is_callable([$owner, 'periodUrl']) ? (string) $owner::periodUrl($id) : '';
    $venue = function_exists('tribe_get_venue') ? plain((string) tribe_get_venue($occurrence)) : '';
    $city = function_exists('tribe_get_city') ? plain((string) tribe_get_city($occurrence)) : '';
    return [
        'id' => $occurrence, 'key' => $id . ':' . $start->getTimestamp(), 'event_id' => $id,
        'type' => $period ? 'course_period' : 'event', 'title' => plain((string) $event->post_title),
        'start' => $start->format(DATE_ATOM), 'end' => $end->format(DATE_ATOM), 'timezone' => $zone->getName(),
        'all_day' => $allDay, 'start_date' => $start->format('Y-m-d'),
        'last_date' => ($allDay ? $end->modify('-1 day') : $end)->format('Y-m-d'),
        'venue' => $venue, 'city' => $city, 'cancelled' => $cancelled,
        'lang' => $actual, 'norwegian' => $norwegian,
        'url' => $periodUrl ? esc_url_raw($periodUrl, ['http', 'https']) : $url,
        'action' => label($lang, $period ? 'See courses in this term' : 'See event'),
    ];
}

function events_response(\WP_REST_Request $request, string $lang, string $code): \WP_REST_Response
{
    try {
        if (!function_exists('tribe_events') || !function_exists('tribe_get_event')) throw new \RuntimeException('TEC unavailable');
        if ($request['id']) {
            $event = tribe_get_event((int) $request['id']);
            $row = $event ? project_event($event, $lang, true) : null;
            return $row ? response(['item' => $row]) : response(['error' => 'event_not_found'], 404);
        }
        [$from, $to] = event_window($request->get_params());
        $items = [];
        $limited = false;
        // No plugin calendar cache: each read uses TEC's current occurrences, including moves/deletions.
        // A bounded scan fills pages after excluding cancelled and non-public entries.
        for ($batch = 1; $batch <= 5; $batch++) {
            $repository = tribe_events()->where('status', 'publish')->where('hidden', false)
                ->where_args(['hide_subsequent_recurrences' => false, 'lang' => $code])
                ->where('date_overlaps', $from->modify('-1 day'), $to)
                ->order_by('event_date', 'ASC')->per_page(200)->page($batch);
            if ($request['category']) $repository->where('event_category', (int) $request['category']);
            $events = $repository->all();
            foreach ($events as $event) {
                // Repository results are decorated by TEC/Pro. Do not reconstruct recurrence rules or dates.
                $row = project_event($event, $lang);
                if (!$row || new \DateTimeImmutable($row['start']) >= $to || new \DateTimeImmutable($row['end']) <= $from) continue;
                $items[$row['key']] = $row;
            }
            if (count($events) < 200) break;
            $limited = $batch === 5;
        }
        $items = array_values($items);
        usort($items, static fn ($a, $b) => (strtotime($a['start']) <=> strtotime($b['start'])) ?: strcmp($a['key'], $b['key']));
        $page = (int) ($request['page'] ?? 1);
        $terms = get_terms(['taxonomy' => 'tribe_events_cat', 'hide_empty' => true]);
        // Term filters can preserve sparse numeric keys. Always serialize a JSON list.
        $categories = is_wp_error($terms) ? [] : array_values(array_map(static fn ($term) => ['id' => $term->term_id, 'name' => plain($term->name)], $terms));
        source_read('events');
        return response(['items' => array_slice($items, ($page - 1) * 10, 10), 'page' => $page,
            'more' => count($items) > $page * 10, 'limited' => $limited, 'categories' => $categories,
            'from' => $from->format(DATE_ATOM), 'to' => $to->format(DATE_ATOM), 'timezone' => 'Europe/Oslo']);
    } catch (\InvalidArgumentException $error) {
        return response(['error' => 'invalid_window'], 400);
    } catch (\Throwable $error) {
        return response(['error' => 'events_unavailable'], 503);
    }
}
