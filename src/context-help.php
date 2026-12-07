<?php

declare(strict_types=1);
namespace SalsaNor\Assistant;

/** Public facts are read again for every menu, question and action. No client reference is trusted. */
function help_action(string $view, string $title, string $lang, array $extra = []): array
{
    return ['view' => $view, 'label' => label($lang, $title)] + landing($view, $lang) + $extra
        + (in_array($view, ['courses', 'events'], true) ? ['reset' => true] : []);
}

function help_clarify(string $lang, string $kind = ''): array
{
    $actions = [];
    if ($kind !== 'event') $actions[] = help_action('courses', 'Choose a course', $lang);
    if ($kind !== 'course') $actions[] = help_action('events', 'Choose an event', $lang);
    return ['type' => 'contextual', 'subject' => '', 'message' => label($lang, 'Which course or event do you mean?'), 'facts' => [], 'actions' => $actions];
}

function help_course(array $context, string $lang, string $code): ?array
{
    $catalog = context_catalog(); $ref = $context['reference'];
    $groups = array_values(array_filter($catalog['groups'], static fn ($g) => (int) $g['id'] === (int) $ref['group_id']
        && (int) $g['period_id'] === (int) $ref['period_id'] && ($g['status'] ?? '') !== 'hidden'));
    if (count($groups) !== 1 || !isset($catalog['periods'][$ref['period_id']])) return null;
    $catalog['groups'] = $groups;
    $cards = project_courses($catalog, [], $lang, static fn ($period, $group) => course_detail_url($period, $group, $lang, $code));
    $card = $cards['items'][0] ?? null;
    if (!$card) return null;
    // A past final evening must never retain an invitation from an older source status.
    $last = $groups[0]['last'] ?? $card['next_session']['ends_at'] ?? null;
    if ($last && strtotime($last) <= now()->getTimestamp() && $card['status'] !== 'cancelled') {
        $card['status'] = 'ended'; $card['status_label'] = label($lang, 'Finished');
        $card['actions'] = course_actions('ended', '', $card['detail_url'], $lang);
    }
    return ['card' => $card, 'group' => $groups[0], 'period' => $catalog['periods'][$ref['period_id']], 'expires_at' => $cards['expires_at']];
}

function help_date(string $date, string $zone, string $lang, bool $time = true, bool $showZone = true): string
{
    $value = new \DateTimeImmutable($date, new \DateTimeZone($zone));
    $locale = ['nb' => 'nb_NO', 'en' => 'en_GB', 'es' => 'es_ES'][$lang];
    if (class_exists('IntlDateFormatter')) {
        $formatter = new \IntlDateFormatter($locale, \IntlDateFormatter::MEDIUM, $time ? \IntlDateFormatter::SHORT : \IntlDateFormatter::NONE, $zone);
        return $formatter->format($value) . ($time && $showZone ? ' · ' . $zone : '');
    }
    return $value->setTimezone(new \DateTimeZone($zone))->format($time ? 'Y-m-d H:i' : 'Y-m-d') . ($time && $showZone ? ' · ' . $zone : '');
}

/** Only an explicit editorial Beat selection may be used; never infer a rhythm from page text. */
function help_rhythm(string $selection): ?array
{
    $catalog = get_option(BEAT_CATALOG, []);
    if (!$selection || empty($catalog['updated_at']) || time() - $catalog['updated_at'] > 7 * DAY_IN_SECONDS) return null;
    foreach ($catalog['machines'] ?? [] as $m) foreach ($m['instruments'] as $i) foreach ($i['programs'] as $p) {
        if ($selection === $m['id'] . '/' . $i['id'] . '/' . $p['key']) return ['machine' => $m['id'], 'instrument' => $i['id'], 'program' => $p['key'], 'title' => $p['title']];
    }
    return null;
}

function help_editorial(array $context, string $lang, string $code): array
{
    $page = $context['page']['id'] ?? 0; $links = [];
    if (!$page) return $links;
    $rule = context_rule($page, options()['context_rules'], $code) ?? [];
    $related = context_translated_id((int) ($rule['faq_id'] ?? 0), $code);
    if ($related && $related !== $page && ($post = context_public_post($related, $code)) && $post->post_type === 'avada_faq') {
        $links[] = ['view' => 'faq', 'faqId' => $related, 'label' => plain($post->post_title), 'url' => context_permalink($related, $code)];
    }
    // FAQ topics are editorial relationships too. Never invent follow-up answers.
    try { if (!$links && $context['type'] === 'faq') {
        $post = context_public_post($page, $code); $current = $post && $post->post_type === 'avada_faq' ? faq_record($post, $code) : null;
        if ($current && $current['topics']) foreach (faq_candidates($lang, $code)['items'] as $row) {
            if ($row['id'] === $page || $row['lang'] !== $code || !array_intersect(array_column($current['topics'], 'id'), array_column($row['topics'], 'id'))) continue;
            $links[] = ['view' => 'faq', 'faqId' => $row['id'], 'label' => $row['title'], 'url' => $row['url']];
            if (count($links) === 2) break;
        }
    }
    } catch (\Throwable) { /* A missing FAQ source must not hide an independent rhythm link. */ }
    if ($rhythm = help_rhythm($rule['rhythm'] ?? '')) $links[] = help_action('rhythm', 'Try the linked rhythm', $lang, ['selection' => $rhythm]);
    return $links;
}

function context_help(string $url, string $lang, string $code, string $intent = 'overview'): array
{
    $context = resolve_page_context($url, $lang, $code); $time = now()->getTimestamp();
    $result = ['type' => 'contextual', 'context' => $context, 'subject' => $context['page']['title'] ?? '',
        'facts' => [], 'actions' => [], 'now' => $time, 'expires_at' => min($context['expires_at'], $time + 60)];
    $fact = static fn ($title, $value) => ['label' => label($lang, $title), 'value' => $value];
    $local = static fn ($title, $intent) => ['view' => 'context', 'intent' => $intent, 'label' => label($lang, $title)];
    try {
        switch ($context['type']) {
            case 'course':
                $data = help_course($context, $lang, $code);
                if (!$data) throw new \RuntimeException('Course no longer public');
                $card = $data['card']; $result['subject'] = $card['title'] . ' · ' . $card['period'];
                $result['headline'] = $card['title'] . ($card['level'] && mb_stripos($card['title'], $card['level']) === false ? ' · ' . $card['level'] : '');
                $result['answer_title'] = label($lang, $intent === 'level' ? 'About the level' : ($intent === 'registration' ? 'Registration' : 'Time and venue'));
                $result['status'] = ['label' => $card['status_label'], 'kind' => $card['status']];
                if ($data['expires_at']) $result['expires_at'] = min($result['expires_at'], $data['expires_at']);
                foreach ([$card['first_start'], $card['next_session']['starts_at'] ?? null, $card['next_session']['ends_at'] ?? null] as $boundary) {
                    if ($boundary && strtotime($boundary) > $time) $result['expires_at'] = min($result['expires_at'], strtotime($boundary));
                }
                $result['source'] = ['label' => label($lang, 'Course details'), 'url' => $card['detail_url']];
                if ($intent !== 'overview') {
                    $period = $data['period']; $zone = $period['timezone'] ?? 'Europe/Oslo';
                    $deadline = $data['group']['effective_registration_until'] ?? $period['sales_until'] ?? null;
                    if ($deadline && !empty($period['sales_until'])) $deadline = strtotime($deadline) < strtotime($period['sales_until']) ? $deadline : $period['sales_until'];
                    if ($deadline && strtotime($deadline) > $time) $result['expires_at'] = min($result['expires_at'], strtotime($deadline));
                    if ($intent !== 'level') {
                        $range = !empty($period['first']) && !empty($period['last'])
                            ? help_date($period['first'], $zone, $lang, false) . ' – ' . help_date($period['last'], $zone, $lang, false) : $card['period'];
                        $periodFact = $fact('Course period', $range);
                        if ($deadline) $periodFact['note'] = label($lang, 'Registration deadline') . ': ' . help_date($deadline, $zone, $lang, true, $zone !== 'Europe/Oslo');
                        $result['facts'][] = $periodFact;
                        if ($session = $card['next_session']) $result['facts'][] = $fact(strtotime($session['ends_at']) > $time ? 'Next session' : 'Last session', help_date($session['starts_at'], $session['timezone'], $lang, true, false) . '–' . $session['end_time'] . ($session['timezone'] !== 'Europe/Oslo' ? ' · ' . $session['timezone'] : ''));
                        $place = implode(' · ', array_filter([$card['venue'], $card['room'], $card['address']]));
                        $result['facts'][] = $fact('Venue', $place ?: label($lang, 'Check the source for details.'));
                    }
                    if ($intent === 'level') {
                        $result['facts'] = course_level_facts($data['group'], $lang);
                        if (!$result['facts']) $result['message'] = label($lang, 'A level description is not available yet. Check the course details or contact us about prior experience.');
                    }
                    $result['actions'] = array_values(array_filter($card['actions'], static fn ($a) => $a['kind'] === 'registration'));
                    foreach ($result['actions'] as &$action) {
                        $action['primary'] = true;
                        if ($card['status'] !== 'waiting') $action['label'] = label($lang, 'Sign up now');
                    } unset($action);
                    if ($intent === 'level') $result['actions'] = array_merge($result['actions'], help_editorial($context, $lang, $code));
                } else {
                    $result['actions'] = [$local('Time and venue', 'details'), $local('About the level', 'level')];
                    foreach ($card['actions'] as $action) if ($action['kind'] === 'registration') $result['actions'][] = $local($action['label'], 'registration');
                }
                break;
            case 'event':
                $event = tribe_get_event($context['reference']['occurrence_id']);
                $row = $event ? project_event($event, $lang, true) : null;
                if (!$row || $row['key'] !== $context['reference']['occurrence_key']) throw new \RuntimeException('Occurrence changed');
                $result['subject'] = $row['title']; $ended = strtotime($row['end']) <= $time;
                $result['answer_title'] = label($lang, $intent === 'registration' ? 'Event details and tickets' : 'Time and venue');
                foreach ([$row['start'], $row['end']] as $boundary) if (strtotime($boundary) > $time) $result['expires_at'] = min($result['expires_at'], strtotime($boundary));
                $result['source'] = ['label' => label($lang, 'See event'), 'url' => $context['reference']['url']];
                $editorial = help_editorial($context, $lang, $code);
                if ($row['cancelled'] || $ended) $result['message'] = label($lang, $row['cancelled'] ? 'Cancelled' : 'Finished');
                if ($intent !== 'overview') {
                    $result['facts'][] = $fact('Time', help_date($row['start'], $row['timezone'], $lang, !$row['all_day']) . ' – ' . help_date($row['all_day'] ? $row['last_date'] : $row['end'], $row['timezone'], $lang, !$row['all_day']));
                    $result['facts'][] = $fact('Venue', implode(' · ', array_filter([$row['venue'], $row['city']])) ?: label($lang, 'Check the source for details.'));
                    if (!$row['cancelled'] && !$ended) $result['actions'][] = ['label' => $row['action'], 'url' => $row['url'], 'primary' => true];
                    $result['actions'] = array_merge($result['actions'], $editorial);
                } else {
                    $result['actions'][] = $local('Time and venue', 'details');
                    if (!$row['cancelled'] && !$ended && count($editorial) < 2) $result['actions'][] = $local('Event details and tickets', 'registration');
                    $result['actions'] = array_merge($result['actions'], $editorial ?: [help_action('events', 'Other upcoming events', $lang)]);
                }
                break;
            case 'courses':
                $extra = isset($context['reference']['period_id']) ? ['period' => $context['reference']['period_id']] : [];
                $result['actions'] = [help_action('courses', 'Find my course / choose a level', $lang, $extra + ['focusLevel' => true]),
                    help_action('courses', 'Beginner courses', $lang, $extra + ['level' => 'beginner'])];
                break;
            case 'home':
                $result['subject'] = label($lang, 'Upcoming at SalsaNor');
                $result['actions'] = [help_action('courses', 'Upcoming courses', $lang, ['query' => 'next course']), help_action('events', 'Upcoming events', $lang, ['window' => 'next30'])];
                break;
            case 'membership':
                $data = navigation($lang);
                if ($data['expires_at']) $result['expires_at'] = min($result['expires_at'], $data['expires_at']);
                foreach ($data['items']['memberships'] as $product) {
                    if ($intent === 'overview') $result['actions'][] = $local($product['label'], 'membership');
                    else {
                        $result['actions'][] = ['label' => $product['label'], 'url' => $product['url']];
                        if ($product['rule']) $result['facts'][] = $fact($product['label'], $product['rule']) + ['lang' => $product['norwegian'] ? 'nb' : $lang];
                    }
                }
                if (!$result['actions']) $result['message'] = label($lang, 'Visit the membership page for current registration.');
                $result['source'] = ['label' => label($lang, 'Visit the membership page')] + landing('membership', $lang);
                break;
            case 'article': case 'faq':
                $result['actions'] = help_editorial($context, $lang, $code);
                if (!$result['actions']) $result['actions'][] = help_action('faq', 'Related questions', $lang, ['query' => $result['subject']]);
                break;
        }
        $result['actions'] = array_slice($result['actions'], 0, 3);
        return $result;
    } catch (\Throwable $error) {
        do_action('salsanor_assistent_context_error', $error);
        // Discard partial source/headline/status too; they no longer describe a validated answer.
        return ['type' => 'contextual', 'context' => context_general($lang, $code), 'subject' => '', 'facts' => [], 'actions' => [],
            'now' => $time, 'expires_at' => $time + 60,
            'message' => label($lang, 'Page help is unavailable. You can still search the whole site.')];
    }
}

/** Deterministic references only. Residual subject words mean an explicit different choice. */
function help_question(string $phrase): array
{
    $q = normalized_phrase($phrase);
    $kind = preg_match('/\b(kurs\w*|courses?|class|curso|clase)\b/u', $q) ? 'course'
        : (preg_match('/\b(konsert\w*|arrangement\w*|concert\w*|events?|concierto|evento)\b/u', $q) ? 'event' : '');
    $reference = preg_match('/\b(dette|denne|her|kurset|konserten|arrangementet|this|here|este|esta|aqui)\b/u', $q) === 1;
    $intent = preg_match('/\b(nar|hvor|when|where|cuando|donde|starter|begynner|starts|begins|empieza|comienza|sted|venue)\b/u', $q) ? 'details'
        : (preg_match('/\b(niva|level|nivel)\b/u', $q) ? 'level'
        : (preg_match('/\b(pamelding|registr\w*|billetter|tickets?|entradas|inscri\w*)\b/u', $q) ? 'registration' : ''));
    $stop = 'nar hvor when where cuando donde starter start starts starting empieza comienza empezar comenzar begynner begynte begin begins does do is the at in on for and of to me i want vil jeg er det en et den denne dette her kurset kursets kurs kursene course courses class classes curso cursos clase es son se puedo inscribirme inscribirse el la los las este esta aqui concierto evento concert konserten konsert arrangement arrangementet event venue sted time tid tiden what which hva hvordan how como que a hora hvilken hvilket hvilke cual holdes foregar held located situated realiza celebra oppstart klokka klokken level niva nivaet nivel om about informasjons informasjon information med til pa next neste session kveld dette here this please kan du tell give si oss can you el del de las og en gi when termina end ends slutter registration register pamelding billetter tickets ticket entradas inscripcion pris price precio koster cost costs';
    $tokens = array_values(array_diff(explode(' ', $q), explode(' ', $stop)));
    return ['kind' => $kind, 'reference' => $reference, 'intent' => $intent, 'subject' => implode(' ', $tokens)];
}

function contextual_question(string $phrase, string $url, string $lang, string $code): ?\WP_REST_Response
{
    $question = help_question($phrase);
    if (!$question['intent']) return null;
    $explicit = preg_match('/\b(dette|denne|her|this|here|este|esta|aqui)\b/u', normalized_phrase($phrase));
    if (!$explicit) {
        if (!$url) return null;
        try { if (faq_search($phrase, $lang, $code)['type'] === 'answer') return null; } catch (\Throwable) {}
    }
    if (!$question['reference'] && !($url && $question['kind'] && $question['intent'] && $question['subject'] !== '')) return null;
    if ($question['subject'] !== '') {
        // Explicit names/levels override the page. Never silently answer about the displayed course.
        if ($question['kind'] === 'event') {
            try {
                if (!function_exists('tribe_events')) throw new \RuntimeException('TEC unavailable');
                $events = tribe_events()->where('status', 'publish')->where('hidden', false)
                    ->where_args(['s' => $question['subject'], 'search_columns' => ['post_title'], 'lang' => $code, 'has_password' => false, 'hide_subsequent_recurrences' => false])
                    ->where('ends_after', now())->order_by('event_date', 'ASC')->per_page(4)->all();
                $choices = [];
                foreach ($events as $event) {
                    $row = project_event($event, $lang);
                    if (!$row || supported_language($row['lang']) !== $lang) continue;
                    $choices[] = ['label' => $row['title'] . ' · ' . help_date($row['start'], $row['timezone'], $lang, !$row['all_day']), 'url' => $row['url']];
                }
                if (count($choices) === 1) {
                    $data = context_help($choices[0]['url'], $lang, $code, $question['intent']);
                    if ($data['context']['type'] === 'event') return response($data + ['context_override' => true]);
                }
                return response(array_replace(help_clarify($lang, 'event'), ['actions' => $choices ? array_slice($choices, 0, 3) : help_clarify($lang, 'event')['actions'], 'context_override' => true]));
            } catch (\Throwable) { return response(help_clarify($lang, 'event') + ['context_override' => true]); }
        }
        // Removing reference words must not also remove the visitor's upcoming-start filter.
        $courseQuery = $question['kind'] === 'course' ? (course_search($phrase)['next_start'] ? ' next course' : ' course') : '';
        $result = ask_response($question['subject'] . $courseQuery, $lang, $code);
        $result->set_data($result->get_data() + ['context_override' => true]);
        return $result;
    }
    if (!$question['intent']) return null;
    $data = $url ? context_help($url, $lang, $code, $question['intent']) : [];
    $type = $data['context']['type'] ?? 'unknown';
    if (!in_array($type, ['course', 'event', 'membership'], true) || ($question['kind'] && $question['kind'] !== $type)) return response(help_clarify($lang, $question['kind']));
    return response($data);
}

function register_context_help(): void
{
    register_rest_route(REST, '/context/help', ['methods' => 'POST', 'permission_callback' => '__return_true',
        'args' => ['url' => ['type' => 'string', 'required' => true, 'maxLength' => 2048],
            'lang' => ['type' => 'string', 'required' => true, 'pattern' => '^(?:nb|no|en|es)(?:[-_][a-zA-Z0-9]{2,8})*$'],
            'intent' => ['type' => 'string', 'default' => 'overview', 'enum' => ['overview', 'details', 'level', 'registration', 'membership']]],
        'callback' => static function (\WP_REST_Request $request) {
            $body = $request->get_json_params() ?? [];
            if (!isset($body['url'], $body['lang']) || array_diff(array_keys($body), ['url', 'lang', 'intent'])) return response(['error' => 'invalid_context_request'], 400);
            return localized_response($request, static fn ($lang, $code) => response(context_help($body['url'], $lang, $code, $request['intent'])));
        }]);
}
