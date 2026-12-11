<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

function register_knowledge_routes(): void
{
    $lang = ['lang' => ['type' => 'string', 'validate_callback' => static fn ($value) =>
        is_string($value) && preg_match('/^(?:en|es|nb|no)(?:[-_][a-z0-9]{2,8})*$/iD', $value) === 1]];
    $page = ['type' => 'integer', 'minimum' => 1, 'maximum' => 100];
    $id = ['type' => 'integer', 'minimum' => 1, 'maximum' => PHP_INT_MAX];
    foreach (['/faqs', '/faqs/(?P<id>\d+)'] as $route) {
        register_rest_route(REST, $route, ['methods' => 'GET, POST', 'permission_callback' => '__return_true',
            'args' => $lang + ['page' => $page, 'topic' => $id, 'id' => $id],
            'callback' => static fn ($request) => localized_response($request, static fn ($lang, $code) => faq_response($request, $lang, $code))]);
    }
    foreach (['/events', '/events/(?P<id>\d+)'] as $route) {
        register_rest_route(REST, $route, ['methods' => 'GET, POST', 'permission_callback' => '__return_true',
            'args' => $lang + ['page' => $page, 'category' => $id, 'id' => $id,
                'from' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$'],
                'to' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$'],
                'window' => ['type' => 'string', 'enum' => ['next30', 'today', 'weekend']]],
            'callback' => static fn ($request) => localized_response($request, static fn ($lang, $code) => events_response($request, $lang, $code))]);
    }
    register_rest_route(REST, '/ask', ['methods' => 'POST', 'permission_callback' => '__return_true',
        'args' => $lang + ['query' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 200, 'required' => true],
            'context_url' => ['type' => 'string', 'maxLength' => 2048],
            'measurement_context_url' => ['type' => 'string', 'maxLength' => 2048],
            'scope' => ['type' => 'string', 'enum' => ['all', 'faq']], 'measure' => ['type' => 'boolean']],
        'callback' => static fn ($request) => localized_response($request, static function ($lang, $code) use ($request) {
            $body = $request->get_json_params() ?? [];
            if (!is_string($body['query'] ?? null) || trim($body['query']) === '' || isset($request->get_query_params()['query'])) {
                return response(['error' => 'query_body_required'], 400);
            }
            $contextUrl = is_string($body['context_url'] ?? null) ? $body['context_url'] : '';
            $response = ($body['scope'] ?? '') === 'faq' ? null : contextual_question(trim($body['query']), $contextUrl, $lang, $code);
            $response ??= ask_response(trim($body['query']), $lang, $code, ($body['scope'] ?? '') === 'faq');
            if (($body['measure'] ?? false) === true) {
                try {
                    $data=$response->get_data();
                    $data['search_measured']=record_search(trim($body['query']),$lang,$data,$response->get_status());
                    if ($data['search_measured']) {
                        $measurementUrl=is_string($body['measurement_context_url'] ?? null) ? $body['measurement_context_url'] : $contextUrl;
                        record_insight('search_result',search_outcome($data,$response->get_status()),$lang,insight_page_type($measurementUrl,$lang,$code));
                    }
                    $response->set_data($data);
                }
                catch (\Throwable $error) { /* Optional statistics must not interrupt the answer. */ }
            }
            return $response;
        })]);

}

function question_actions(string $phrase, string $lang): array
{
    $q = normalized_phrase($phrase);
    $has = static fn (string $pattern) => preg_match('~' . $pattern . '~u', $q) === 1;
    $make = static fn ($view, $text, $extra = []) => ['view' => $view, 'label' => label($lang, $text)] + landing($view, $lang) + $extra;
    if ($has('trondheim')) return [$make('contact', 'Contact us', ['recipient' => 'trondheim']),
        ['url' => 'https://www.salsanortrondheim.no/', 'label' => label($lang, 'Courses in Trondheim (In Norwegian)')]];
    if ($has('kontakt|contact|contacto|e post|email|e mail|correo')) return [$make('contact', 'Contact us', ['recipient' => $has('oslo|kurs|course|curso') ? 'oslo' : 'norway'])];
    if ($has('^medlem$|^member$')) return [$make('membership', 'Become a member'), $make('faq', 'Questions about membership')];
    if ($has('medlem|member|socio|afiliacion|^ung$') && $has('pris|koster|price|precio|cost|gyldig|valid|alder|age|edad|bli|become|join|hacer|meld|registr|^ung$')) {
        return [$make('membership', 'Become a member')];
    }
    if ($has('kalender|calendar|calendario|arrangement|events?|eventos?|helg|weekend|fin de semana|hva skjer|what.?s on|what is on|happening')) {
        return [$make('events', 'Find an event', ['window' => $has('helg|weekend') ? 'weekend' : ($has('i dag|today') ? 'today' : 'next30')])];
    }
    if ($has('spill|play|ov pa|practice') && $has('rytme|rhythm|clave|rumba|tumbao|cowbell|guiro|salsa|beat')) {
        return [$make('rhythm', 'Try a rhythm', ['query' => $phrase])];
    }
    if ($has('meld.*av|avmeld|cancel.*(course|registration)|withdraw|refund|refusjon')) {
        return []; // Look up the editorial policy first; never perform registration changes.
    }
    if ($has('partner|sko|shoes|klaer|wear|klær|etiquette|bytte|change.*level|hore takten|hear.*beat')) return [];
    if ($has('pris|koster|price|cost') && $has('kurs|course')) return [$make('courses', 'Find a course and register')];
    if ($has('kurs|course|curso|clase|salsa intro|meld meg pa|sign.*up|register|inscri|nybegynner|beginner|principiante')) {
        return [$make('courses', 'Find a course and register', ['query' => $phrase])];
    }
    return [];
}

function question_courses(string $phrase, string $lang, string $code, bool $courseIntent): array
{
    $search = course_search($phrase);
    if (!$courseIntent && !$search['tokens'] && !$search['day'] && !$search['weekday']) return [];
    $request = new \WP_REST_Request('POST');
    $request->set_header('Content-Type', 'application/json');
    $request->set_body(wp_json_encode(['q' => $phrase]));
    $response = course_response($request, $lang, $code);
    if ($response->get_status() !== 200) return [];
    $data = $response->get_data();
    $items = array_values(array_filter($data['items'], static fn ($item) => !in_array($item['status'], ['ended', 'cancelled'], true)));
    if (!$items) return [];
    return ['items' => array_slice($items, 0, 3), 'intent' => $data['intent'] ?? 'courses', 'now' => $data['now'],
        'expires_at' => min($data['expires_at'] ?? PHP_INT_MAX, $data['now'] + 300)];
}

function ask_response(string $phrase, string $lang, string $code, bool $faqOnly = false): \WP_REST_Response
{
    $actions = question_actions($phrase, $lang);
    $q = normalized_phrase($phrase);
    $product = count($actions) === 1 && in_array($actions[0]['view'] ?? '', ['courses', 'membership'], true)
        && preg_match('/pris|koster|price|cost|gyldig|valid|alder|age/', $q);
    $course = count($actions) === 1 && ($actions[0]['view'] ?? '') === 'courses';
    $explicitCourse = $course && preg_match('/^(finn|vis|meld meg pa|find|show|register|sign.*up)|salsa intro|\d{1,2}[. \/-]\s*(?:feb|mar|apr|mai|jun|jul|aug|sep|okt|nov|des|jan)/', $q);
    if ($product) {
        return response(['type' => 'actions', 'actions' => $actions]);
    }
    $fallback = ['faq' => landing('faq', $lang), 'contact' => landing('contact', $lang)];
    $match = ['type' => 'no_match', 'choices' => []];
    $faqFailed = false;
    try { $match = faq_search($phrase, $lang, $code); } catch (\Throwable $error) { $faqFailed = true; }
    if ($match['type'] !== 'answer' && !$faqOnly && $actions && (!$course || $explicitCourse)) {
        return response(['type' => 'actions', 'actions' => $actions]);
    }
    $articles = [];
    try { $articles = article_search($phrase, $code); } catch (\Throwable $error) { /* Independent source. */ }
    if ($match['type'] === 'answer') return response($match + ['articles' => $articles, 'fallback' => $fallback]);
    $courses = $faqOnly ? [] : question_courses($phrase, $lang, $code, $course);
    if ($courses) {
        $match['courses'] = $courses;
        $actions = array_values(array_filter($actions, static fn ($action) => ($action['view'] ?? '') !== 'courses'));
        array_unshift($actions, ['view' => 'courses', 'query' => $phrase, 'label' => label($lang, 'See all matching courses')] + landing('courses', $lang));
    }
    if (!$faqOnly && $actions) $match['actions'] = $actions;
    if ($courses || $articles || !empty($match['choices']) || !empty($match['actions'])) $match['type'] = 'choices';
    if ($faqFailed) $match['faq_unavailable'] = true;
    return response($match + ['articles' => $articles, 'fallback' => $fallback], $faqFailed && $match['type'] === 'no_match' ? 503 : 200);
}
