<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

const INVITATION_TYPES = ['help' => 'Help on this page', 'fact' => 'Did you know?', 'activity' => 'Upcoming activity'];
const INVITATION_SOURCES = ['page' => 'Public page', 'course' => 'Course detail', 'period' => 'Course period', 'event' => 'Event occurrence'];
const INVITATION_LIMITS = [
    'delay_seconds' => [1, 3600, 45, 'Visible seconds before invitation'],
    'max_per_session' => [1, 3, 1, 'Maximum invitations per session'],
    'cooldown_hours' => [1, 720, 24, 'Hours between invitations across visits'],
    'max_per_week' => [1, 7, 2, 'Maximum invitations in seven days'],
    'repeat_days' => [1, 180, 30, 'Days before repeating the same invitation'],
    'dismiss_days' => [1, 180, 7, 'Days without invitations after Not now'],
    'display_seconds' => [10, 60, 20, 'Seconds before an invitation closes automatically'],
    'bubble_height_percent' => [0, 100, 60, 'Bubble height on the assistant (%)'],
];
const INVITATION_REASONS = [
    'selected' => 'An invitation was selected.', 'disabled' => 'The invitation pilot is off.',
    'assistant_disabled' => 'The assistant is disabled.', 'context' => 'This page is excluded or has no validated page context.',
    'pilot' => 'This page is outside the selected pilot pages.', 'inactive' => 'This invitation is disabled.',
    'language' => 'No invitation text is configured for this language.', 'target' => 'The page does not match this invitation.',
    'scheduled' => 'The invitation has not started.', 'expired' => 'The invitation has expired.',
    'source' => 'The public source is missing, unavailable, cancelled or already started.',
    'eligible' => 'Eligible for weighted rotation.', 'rotation' => 'Eligible invitations share impressions according to their weights.', 'empty' => 'No invitation matches this page, language and time.',
];

function invitation_defaults(): array
{
    return ['enabled' => false, 'pilot_pages' => [], 'messages' => []] + array_map(static fn ($rule) => $rule[2], INVITATION_LIMITS);
}

/** Reject both nonexistent and ambiguous Oslo wall times rather than silently shifting an editor's schedule. */
function invitation_time(mixed $value): \DateTimeImmutable
{
    if (!is_string($value) || !preg_match('/^20\d{2}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value)) throw new \InvalidArgumentException('time');
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, oslo());
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) throw new \InvalidArgumentException('time');
    foreach ([-3600, 3600] as $delta) {
        if ($date->setTimestamp($date->getTimestamp() + $delta)->format('Y-m-d\TH:i') === $value) throw new \InvalidArgumentException('ambiguous_time');
    }
    return $date;
}

function invitation_integer(mixed $value, int $minimum, int $maximum): int
{
    if ((!is_int($value) && !is_string($value)) || !preg_match('/^(?:0|[1-9][0-9]*)$/D', (string) $value)
        || filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $minimum || (int) $value > $maximum) throw new \InvalidArgumentException('number');
    return (int) $value;
}

function invitation_boolean(mixed $value): bool
{
    if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) throw new \InvalidArgumentException('boolean');
    return (bool) $value;
}

/** Validate the entire section atomically. Overlapping messages participate in weighted rotation. */
function validate_invitations(mixed $input): array
{
    if (!is_array($input) || array_diff(array_keys($input), array_keys(invitation_defaults()))) throw new \InvalidArgumentException('settings');
    $clean = invitation_defaults();
    $clean['enabled'] = invitation_boolean($input['enabled'] ?? false);
    foreach (INVITATION_LIMITS as $key => [$min, $max, $default]) $clean[$key] = invitation_integer($input[$key] ?? $default, $min, $max);
    $pages = $input['pilot_pages'] ?? []; $rows = $input['messages'] ?? [];
    if (!is_array($pages) || count($pages) > 50 || !is_array($rows) || count($rows) > 30) throw new \InvalidArgumentException('limit');
    foreach ($pages as $id) {
        if ($id === '') continue; // Empty picker rows are not pilot targets.
        $id = invitation_integer($id, 1, PHP_INT_MAX); $clean['pilot_pages'][$id] = $id;
    }
    $clean['pilot_pages'] = array_values($clean['pilot_pages']);
    if ($clean['enabled'] && !$clean['pilot_pages']) throw new \InvalidArgumentException('pilot');
    $seen = [];
    foreach ($rows as $row) {
        if (!is_array($row) || array_diff(array_keys($row), ['id', 'enabled', 'type', 'lang', 'target_type', 'target_page_id', 'text', 'action_label', 'action_type', 'from', 'until', 'priority', 'source_type', 'page_id', 'period_id', 'group_id', 'occurrence_id'])) throw new \InvalidArgumentException('message');
        $id = $row['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $id) || isset($seen[$id])) throw new \InvalidArgumentException('id');
        $seen[$id] = true; $type = $row['type'] ?? ''; $lang = $row['lang'] ?? ''; $target = $row['target_type'] ?? 'any';
        if (!is_string($type) || !isset(INVITATION_TYPES[$type]) || !is_string($lang) || !isset(LANGUAGES[$lang])
            || !is_string($target) || ($target !== 'any' && (!isset(CONTEXT_TYPES[$target]) || $target === 'exclude'))) throw new \InvalidArgumentException('type');
        $targetPage = $row['target_page_id'] ?? 0;
        $item = ['id' => $id, 'enabled' => invitation_boolean($row['enabled'] ?? false), 'type' => $type, 'lang' => $lang, 'target_type' => $target,
            'target_page_id' => in_array($targetPage, [0, '0', ''], true) ? 0 : invitation_integer($targetPage, 1, PHP_INT_MAX),
            'priority' => invitation_integer($row['priority'] ?? 50, 0, 100)];
        foreach (['text' => 240, 'action_label' => 60] as $key => $max) {
            $text = $row[$key] ?? null;
            if (!is_string($text) || mb_strlen($text) > $max || trim($text) === '' || strip_tags($text) !== $text) throw new \InvalidArgumentException('text');
            $item[$key] = sanitize_text_field($text);
            if ($item[$key] === '') throw new \InvalidArgumentException('text');
            $literal = $type === 'activity' && $key === 'text' ? str_replace(['{date}', '{days}'], '', $text) : $text;
            if (strpbrk($literal, '{}') !== false) throw new \InvalidArgumentException('template');
        }
        $from = invitation_time($row['from'] ?? null); $until = invitation_time($row['until'] ?? null);
        if ($from >= $until) throw new \InvalidArgumentException('interval');
        $item['from'] = $row['from']; $item['until'] = $row['until'];
        $source = $type === 'help' ? 'none' : ($type === 'fact' ? 'page' : ($row['source_type'] ?? ''));
        if (!is_string($source) || ($type === 'fact' && $source !== 'page') || ($type === 'activity' && !in_array($source, ['course', 'period', 'event'], true))) throw new \InvalidArgumentException('source');
        $item['source_type'] = $source;
        $action = $row['action_type'] ?? 'source';
        if (!in_array($action, ['source', 'registration'], true)) throw new \InvalidArgumentException('action');
        $item['action_type'] = $source === 'course' ? $action : 'source';
        $required = match ($source) { 'page' => ['page_id'], 'period' => ['period_id'], 'course' => ['period_id', 'group_id'], 'event' => ['occurrence_id'], default => [] };
        foreach (['page_id', 'period_id', 'group_id', 'occurrence_id'] as $key) $item[$key] = in_array($key, $required, true) ? invitation_integer($row[$key] ?? null, 1, PHP_INT_MAX) : 0;
        $clean['messages'][] = $item;
    }
    return $clean;
}

/** Collect every eligible public invitation. Visitor history and weighted rotation stay in the browser. */
function select_invitation(array $settings, array $context, string $lang, \DateTimeImmutable $clock, callable $read): array
{
    $time = $clock->getTimestamp();
    $result = ['schema' => 1, 'now' => $time, 'expires_at' => $time + 60, 'invitation' => null, 'invitations' => [], 'reason' => 'empty', 'candidates' => [],
        'enabled' => $settings['enabled'], 'policy' => array_intersect_key($settings, INVITATION_LIMITS),
        'delay_seconds' => $settings['delay_seconds'], 'max_per_session' => $settings['max_per_session']];
    if (!$settings['enabled']) return array_replace($result, ['reason' => 'disabled']);
    if (($context['source'] ?? '') === 'excluded' || !isset(CONTEXT_TYPES[$context['type'] ?? '']) || $context['type'] === 'exclude'
        || ($context['language'] ?? '') !== $lang || ($context['expires_at'] ?? 0) <= $time) return array_replace($result, ['reason' => 'context']);
    $page = (int) ($context['page']['id'] ?? 0);
    if (!$page || !in_array($page, $settings['pilot_pages'], true)) return array_replace($result, ['reason' => 'pilot']);
    $result['expires_at'] = min($result['expires_at'], $context['expires_at'], $clock->setTimezone(oslo())->modify('tomorrow')->setTime(0, 0)->getTimestamp());
    $rows = $settings['messages'];
    usort($rows, static fn ($a, $b) => ($b['priority'] <=> $a['priority']) ?: strcmp($a['id'], $b['id']));
    foreach ($rows as $row) {
        $from = invitation_time($row['from'])->getTimestamp(); $until = invitation_time($row['until'])->getTimestamp();
        $reason = !$row['enabled'] ? 'inactive' : ($row['lang'] !== $lang ? 'language'
            : (($row['target_type'] !== 'any' && $row['target_type'] !== $context['type']) || ($row['target_page_id'] && $row['target_page_id'] !== $page) ? 'target'
            : ($time < $from ? 'scheduled' : ($time >= $until ? 'expired' : ''))));
        if ($reason === 'scheduled') $result['expires_at'] = min($result['expires_at'], $from);
        if (!$reason) {
            try {
                $source = $read($row, $context, $clock);
                if (!$source || ($source['expires_at'] ?? 0) <= $time || empty($source['action'])) $reason = 'source';
                else {
                    $message = $row['text']; $expiry = min($until, $source['expires_at']);
                    if ($row['type'] === 'activity') {
                        $start = isset($source['starts_at']) ? new \DateTimeImmutable($source['starts_at']) : null;
                        if (!$start || $start <= $clock) $reason = 'source';
                        else {
                            $days = $clock->setTimezone(oslo())->setTime(0, 0)->diff($start->setTimezone(oslo())->setTime(0, 0))->days;
                            $message = strtr($message, ['{days}' => (string) $days, '{date}' => help_date($source['starts_at'], 'Europe/Oslo', $lang, false)]);
                            $expiry = min($expiry, $start->getTimestamp());
                        }
                    }
                    if (!$reason) {
                        $reason = 'eligible';
                        $item = ['id' => $row['id'], 'type' => $row['type'], 'lang' => $lang, 'text' => $message,
                            'weight' => max(1, $row['priority']), 'action' => array_replace($source['action'], ['label' => $row['action_label']])];
                        $item['revision'] = hash('sha256', wp_json_encode([$row, $source['starts_at'] ?? null, $item]));
                        $result['invitations'][] = $item;
                        $result['expires_at'] = min($result['expires_at'], $expiry);
                    }
                }
            } catch (\Throwable) { $reason = 'source'; }
        }
        $result['candidates'][] = ['id' => $row['id'], 'text' => $row['text'], 'lang' => $row['lang'], 'reason' => $reason];
    }
    if ($result['invitations']) {
        // Keep the single-item response for existing clients and pinned action validation.
        $result['invitation'] = $result['invitations'][0];
        $result['reason'] = count($result['invitations']) === 1 ? 'selected' : 'rotation';
        if (count($result['invitations']) === 1) {
            foreach ($result['candidates'] as &$candidate) if ($candidate['reason'] === 'eligible') $candidate['reason'] = 'selected';
            unset($candidate);
        }
    }
    return $result;
}

/** No title guessing, no private provider data and no fallback to another occurrence/language. */
function invitation_source(array $row, array $context, \DateTimeImmutable $clock): ?array
{
    $time = $clock->getTimestamp(); $lang = $row['lang']; $code = $context['site_language'];
    $result = ['expires_at' => $time + 60];
    if ($row['source_type'] === 'none') return $result + ['action' => ['kind' => 'help']];
    if ($row['source_type'] === 'page') {
        $id = context_translated_id($row['page_id'], $code);
        if (!$id || !context_public_post($id, $code)) return null;
        $url = context_permalink($id, $code);
        return context_url($url, $code) ? $result + ['action' => ['kind' => 'link', 'url' => $url]] : null;
    }
    if ($row['source_type'] === 'event') {
        if (!function_exists('tribe_get_event')) return null;
        $event = tribe_get_event($row['occurrence_id']);
        if (!$event || (int) $event->ID !== $row['occurrence_id']) return null;
        $ref = context_event_record($event, $lang, $code);
        if ($ref['type'] !== 'event' || $ref['reference']['occurrence_id'] !== $row['occurrence_id']) return null;
        if (function_exists('tribe_is_recurring_event') && tribe_is_recurring_event($event->ID)
            && (int) apply_filters('tec_events_custom_tables_v1_normalize_occurrence_id', (int) $event->ID) === (int) $event->ID) return null;
        $eventRow = project_event($event, $lang, true);
        if (!$eventRow || $eventRow['cancelled'] || ($event->event_status ?? '') === 'postponed' || strtotime($eventRow['start']) <= $time) return null;
        $url = $ref['reference']['url'];
        return context_url($url, $code) ? $result + ['starts_at' => $eventRow['start'], 'action' => ['kind' => 'link', 'url' => $url]] : null;
    }
    $catalog = context_catalog(); $period = $catalog['periods'][$row['period_id']] ?? null;
    if (!$period || !empty($period['cancelled'])) return null;
    $page = context_course_page($code); if (!$page) return null;
    if (isset($catalog['expires_at'])) $result['expires_at'] = min($result['expires_at'], (int) $catalog['expires_at']);
    if ($row['source_type'] === 'course') {
        $groups = array_values(array_filter($catalog['groups'], static fn ($group) => (int) $group['id'] === $row['group_id'] && (int) $group['period_id'] === $row['period_id']));
        if (count($groups) !== 1) return null;
        $group = $groups[0];
        if (in_array($group['status'] ?? '', ['hidden', 'cancelled', 'ended'], true) || ($group['editorial_status'] ?? '') === 'cancelled') return null;
        $start = $group['first'] ?? null;
        $url = course_detail_url($row['period_id'], $row['group_id'], $lang, $code);
    } else {
        $start = $period['first'] ?? null;
        $routes = '\\RegiNor\\Lite\\Frontend\\PublicRoutes';
        $url = is_callable([$routes, 'enabled']) && $routes::enabled() && is_callable([$routes, 'url'])
            ? $routes::url($row['period_id'], null, $code) : add_query_arg('rnl_period', $row['period_id'], context_permalink($page->ID, $code));
    }
    if (!$start || strtotime($start) <= $time || !context_url($url, $code)) return null;
    $action = ['kind' => 'link', 'url' => $url];
    if ($row['source_type'] === 'course' && ($row['action_type'] ?? 'source') === 'registration') {
        // A closed/full/waitlisted course must never advertise an immediate registration.
        $registration = https_url((string) ($group['registration_url'] ?? ''));
        if (!in_array($group['status'] ?? '', ['available', 'external'], true) || !$registration) return null;
        $action = ['kind' => 'registration', 'url' => $registration];
    }
    return $result + ['starts_at' => $start, 'action' => $action];
}

/** Preview only: all adapters see the same chosen time; global clock is always restored. */
function invitation_preview(array $config, string $url, string $lang, string $code, \DateTimeImmutable $clock): array
{
    $filter = static fn () => $clock; add_filter('salsanor_assistent_now', $filter, PHP_INT_MAX);
    try {
        $context = resolve_page_context($url, $lang, $code);
        $result = select_invitation($config, $context, $lang, $clock, __NAMESPACE__ . '\\invitation_source');
        if (!options()['enabled']) $result = array_replace($result, ['invitation' => null, 'invitations' => [], 'reason' => 'assistant_disabled', 'candidates' => []]);
        return $result + ['preview' => true, 'context' => $context, 'timezone' => 'Europe/Oslo'];
    } finally { remove_filter('salsanor_assistent_now', $filter, PHP_INT_MAX); }
}

function register_invitation_routes(): void
{
    register_rest_route(REST, '/invitations', ['methods' => 'POST', 'permission_callback' => '__return_true',
        'callback' => __NAMESPACE__ . '\\invitation_response']);
    register_rest_route(REST, '/invitations/preview', ['methods' => 'POST',
        'permission_callback' => static fn () => current_user_can('manage_options'),
        'callback' => static function (\WP_REST_Request $request) {
            $body = $request->get_json_params();
            if (!is_array($body) || array_diff(array_keys($body), ['config', 'url', 'lang', 'at'])
                || !is_string($body['url'] ?? null) || strlen($body['url']) > 2048
                || !is_string($body['lang'] ?? null) || !isset(LANGUAGES[$body['lang']])) return response(['error' => 'invalid_invitation_preview'], 400);
            try { $config = validate_invitations($body['config'] ?? options()['invitations']); $clock = invitation_time($body['at'] ?? null); }
            catch (\InvalidArgumentException $error) { return response(['error' => 'invalid_invitations', 'field' => $error->getMessage()], 400); }
            $lang = $body['lang']; $code = site_language($lang);
            if (!context_url($body['url'], $code)) return response(['error' => 'invalid_invitation_page'], 400);
            return with_site_language($code, static fn () => response(invitation_preview($config, $body['url'], $lang, $code, $clock)));
        }]);
}

/** No visitor history is accepted. A pinned ID is revalidated before following an action. */
function invitation_response(\WP_REST_Request $request): \WP_REST_Response
{
    $body = $request->get_json_params();
    if (strlen($request->get_body()) > 3072 || !is_array($body) || array_diff(array_keys($body), ['url', 'lang', 'id'])
        || !is_string($body['url'] ?? null) || strlen($body['url']) > 2048 || !is_string($body['lang'] ?? null)
        || !preg_match('/^(?:nb|no|en|es)(?:[-_][a-z0-9]{2,8})*$/iD', $body['lang'])
        || (isset($body['id']) && (!is_string($body['id']) || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $body['id'])))) return response(['error' => 'invalid_invitation_request'], 400);
    $settings = options();
    $allowed = !empty($settings['enabled']) && match ($settings['audience']) {
        'everyone' => true, 'logged_in' => is_user_logged_in(), 'admins' => current_user_can('manage_options'), default => false,
    };
    try { $config = validate_invitations($settings['invitations']); }
    catch (\InvalidArgumentException) { $config = invitation_defaults(); }
    if (!$allowed) $config['enabled'] = false;
    if (isset($body['id'])) $config['messages'] = array_values(array_filter($config['messages'], static fn ($row) => $row['id'] === $body['id']));
    return localized_response($request, static function ($lang, $code) use ($body, $config) {
        $data = select_invitation($config, resolve_page_context($body['url'], $lang, $code), $lang, now(), __NAMESPACE__ . '\\invitation_source');
        unset($data['candidates']);
        return response($data);
    });
}
