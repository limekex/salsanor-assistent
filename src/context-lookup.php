<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

/** Only public objects, even though this picker is restricted to administrators. */
function context_lookup_post(int $id): ?array
{
    $post = get_post($id); if (!$post) return null;
    $details = apply_filters('wpml_element_language_details', null, ['element_id' => $id, 'element_type' => 'post_' . $post->post_type]);
    $code = (string) ($details->language_code ?? site_language(language()));
    if (!context_public_post($id, $code)) return null;
    $type = get_post_type_object($post->post_type);
    return ['id' => $id, 'title' => plain($post->post_title), 'description' => ($type->labels->singular_name ?? $post->post_type) . ' · ' . strtoupper($code)];
}

function context_lookup_occurrence(object $event): ?array
{
    $id = (int) $event->ID;
    $parent = (int) apply_filters('tec_events_custom_tables_v1_normalize_occurrence_id', $id);
    $post = context_lookup_post($parent); if (!$post) return null;
    if (function_exists('tribe_is_recurring_event') && tribe_is_recurring_event($id) && $id === $parent) return null;
    $details = apply_filters('wpml_element_language_details', null, ['element_id' => $parent, 'element_type' => 'post_tribe_events']);
    $lang = supported_language((string) ($details->language_code ?? get_locale())) ?? 'nb';
    $row = project_event($event, $lang, true); if (!$row) return null;
    $date = new \DateTimeImmutable($row['start']);
    return ['id' => $id, 'title' => $row['title'], 'description' => $date->format($row['all_day'] ? 'Y-m-d' : 'Y-m-d H:i') . ' · ' . $row['timezone'] . ' · ' . strtoupper($row['lang'])];
}

function context_lookup(string $field, string $query, int $id = 0, int $period = 0, int $page = 1): array
{
    $items = []; $query = trim($query); $numeric = context_id(ltrim($query, '#')); $offset = ($page - 1) * 20;
    if (in_array($field, ['page_id', 'faq_id'], true)) {
        if ($field === 'faq_id' && $id && get_post_type($id) !== 'avada_faq') return ['items' => [], 'more' => false];
        if ($id) return ['items' => array_values(array_filter([context_lookup_post($id)])), 'more' => false];
        if ($numeric && ($field !== 'faq_id' || get_post_type($numeric) === 'avada_faq') && ($exact = context_lookup_post($numeric))) $items[$numeric] = $exact;
        $exclude = array_keys($items); $skip = max(0, $offset - count($items)); if ($page > 1) $items = [];
        $posts = get_posts(['post_type' => $field === 'faq_id' ? ['avada_faq'] : ['page', 'post', 'avada_faq', 'tribe_events'], 'post_status' => 'publish', 'has_password' => false,
            's' => $query, 'search_columns' => ['post_title'], 'numberposts' => 21 - count($items), 'offset' => $skip, 'post__not_in' => $exclude,
            'orderby' => ['title' => 'ASC', 'ID' => 'ASC'], 'suppress_filters' => false, 'lang' => 'all']);
        foreach ($posts as $post) if ($row = context_lookup_post($post->ID)) $items[$post->ID] = $row;
    } elseif (in_array($field, ['period_id', 'group_id'], true)) {
        $catalog = context_catalog();
        $periodItem = static fn ($p) => ['id' => (int) $p['id'], 'title' => plain((string) $p['title']), 'description' => substr((string) ($p['first'] ?? ''), 0, 10)];
        foreach ($field === 'period_id' ? $catalog['periods'] : $catalog['groups'] as $row) {
            $key = (int) $row['id'];
            if ($id && $id !== $key) continue;
            if (($row['status'] ?? '') === 'hidden') continue;
            if ($field === 'group_id' && (!isset($catalog['periods'][$row['period_id']]) || ($period && $period !== (int) $row['period_id']))) continue;
            $title = plain((string) $row['title']);
            if (!$id && $query !== '' && !str_contains(search_text($title), search_text($query)) && !str_contains((string) $key, ltrim($query, '#'))) continue;
            $item = $field === 'period_id' ? $periodItem($row) : ['id' => $key, 'title' => $title,
                'description' => '#' . $row['period_id'] . ' · ' . plain((string) $catalog['periods'][$row['period_id']]['title'])
                    . (!empty($row['level_name']) ? ' · ' . plain($row['level_name']) : '') . (!empty($row['start_time']) ? ' · ' . $row['start_time'] : ''),
                'period' => $periodItem($catalog['periods'][$row['period_id']])];
            $items[$key] = $item;
        }
        uasort($items, static fn ($a, $b) => (($b['id'] === $numeric) <=> ($a['id'] === $numeric)) ?: strnatcasecmp($a['title'], $b['title']) ?: ($a['id'] <=> $b['id']));
        $items = array_slice($items, $offset);
    } elseif ($field === 'occurrence_id') {
        if (!function_exists('tribe_get_event') || !function_exists('tribe_events')) throw new \RuntimeException('TEC unavailable');
        if ($id || $numeric) {
            $event = tribe_get_event($id ?: $numeric);
            if ($event && ($row = context_lookup_occurrence($event))) $items[$row['id']] = $row;
            if ($id) return ['items' => array_values($items), 'more' => false];
        }
        $exclude = array_keys($items); $skip = max(0, $offset - count($items)); if ($page > 1) $items = [];
        $events = tribe_events()->where('status', 'publish')->where('hidden', false)
            ->where_args(['s' => $query, 'search_columns' => ['post_title'], 'lang' => 'all', 'has_password' => false, 'post__not_in' => $exclude, 'hide_subsequent_recurrences' => false])
            ->order_by('event_date', 'ASC')->offset($skip)->per_page(21 - count($items))->all();
        foreach ($events as $event) if ($row = context_lookup_occurrence($event)) $items[$row['id']] = $row;
    }
    return ['items' => array_slice(array_values($items), 0, 20), 'more' => count($items) > 20, 'page' => $page];
}

function register_context_lookup(): void
{
    register_rest_route(REST, '/context/lookup', ['methods' => 'POST', 'permission_callback' => static fn () => current_user_can('manage_options'),
        'args' => ['field' => ['type' => 'string', 'required' => true, 'enum' => ['page_id', 'period_id', 'group_id', 'occurrence_id', 'faq_id']],
            'query' => ['type' => 'string', 'default' => '', 'maxLength' => 100],
            'id' => ['type' => 'integer', 'default' => 0, 'minimum' => 0], 'period_id' => ['type' => 'integer', 'default' => 0, 'minimum' => 0],
            'page' => ['type' => 'integer', 'default' => 1, 'minimum' => 1, 'maximum' => 1000]],
        'callback' => static function (\WP_REST_Request $request) {
            try { return response(context_lookup($request['field'], $request['query'], (int) $request['id'], (int) $request['period_id'], (int) $request['page'])); }
            catch (\Throwable) { return response(['error' => 'context_lookup_unavailable'], 503); }
        }]);
}
