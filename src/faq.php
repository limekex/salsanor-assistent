<?php

declare(strict_types=1);

namespace SalsaNor\Assistant;

/** Only derived, public content is cached. Visitor questions are never stored. */
function invalidate_faq(): void
{
    update_option('sa_faq_revision', wp_generate_uuid4(), false);
}

function source_read(string $source): void
{
    $key = 'sa_last_read_' . $source;
    if (time() - (int) get_option($key, 0) >= 60) {
        update_option($key, time(), false);
    }
}

function register_knowledge_hooks(): void
{
    foreach (['save_post_avada_faq', 'wpml_translation_update', 'wpml_after_save_post', 'wpml_pro_translation_completed'] as $hook) {
        add_action($hook, __NAMESPACE__ . '\\invalidate_faq');
    }
    add_action('wpml_set_element_language_details', __NAMESPACE__ . '\\invalidate_faq', PHP_INT_MAX);
    add_action('before_delete_post', static function ($id): void {
        if (get_post_type($id) === 'avada_faq') invalidate_faq();
    });
    add_action('set_object_terms', static function ($id, $terms, $ttIds, $taxonomy): void {
        if ($taxonomy === 'faq_category') invalidate_faq();
    }, 10, 4);
    foreach (['edited_term', 'delete_term'] as $hook) {
        add_action($hook, static function ($id, $ttId, $taxonomy): void {
            if ($taxonomy === 'faq_category') invalidate_faq();
        }, 10, 3);
    }
}

function public_faq(int $id): ?\WP_Post
{
    $post = get_post($id);
    return $post && $post->post_type === 'avada_faq' && $post->post_status === 'publish'
        && $post->post_password === '' ? $post : null;
}

function faq_language(int $id): ?string
{
    $details = apply_filters('wpml_element_language_details', null, ['element_id' => $id, 'element_type' => 'post_avada_faq']);
    return is_object($details) && isset($details->language_code) ? (string) $details->language_code : null;
}

function normalized_phrase(string $text): string
{
    $text = remove_accents(html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
}

function faq_html(string $content): string
{
    // Never apply the_content or do_shortcode: Avada shortcodes are unwrapped as text.
    $content = (string) preg_replace('~<(script|style|iframe|object)\b[^>]*>.*?</\1\s*>~is', '', $content);
    $content = (string) preg_replace('~\[/?fusion_dropcap\b[^\]]*\]~i', '', $content);
    $content = (string) preg_replace('~\[/?fusion_(?:text|title|column|container)\b[^\]]*\]~i', "\n\n", $content);
    $content = (string) preg_replace('~\[/?[a-zA-Z_][a-zA-Z0-9_-]*(?:\s+[^\]]*)?\s*/?\]~', '', $content);
    return wp_kses(wpautop(trim($content)), [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href' => true, 'title' => true],
    ], ['http', 'https', 'mailto']);
}

function faq_record(\WP_Post $post, string $code): array
{
    $topics = wp_get_post_terms($post->ID, 'faq_category');
    if (is_wp_error($topics)) throw new \RuntimeException('FAQ topics unavailable');
    $html = faq_html($post->post_content);
    return ['id' => $post->ID, 'lang' => $code, 'title' => plain($post->post_title),
        'html' => $html, 'text' => plain(str_replace(['</p>', '<br>', '<br />', '</li>'], ' ', $html)),
        'url' => get_permalink($post), 'modified_gmt' => $post->post_modified_gmt,
        'topics' => array_map(static fn ($term) => ['id' => $term->term_id, 'name' => plain($term->name)], $topics)];
}

function faq_index(string $code): array
{
    if (!post_type_exists('avada_faq') || !taxonomy_exists('faq_category')) {
        throw new \RuntimeException('FAQ source unavailable');
    }
    $key = 'sa_faq_' . md5('2|' . $code . '|' . get_option('sa_faq_revision', '1'));
    $cached = get_transient($key);
    if (is_array($cached)) return $cached;
    return with_site_language($code, static function () use ($code, $key): array {
        $query = new \WP_Query(['post_type' => 'avada_faq', 'post_status' => 'publish', 'has_password' => false,
            'lang' => $code, 'suppress_filters' => false, 'posts_per_page' => 501, 'no_found_rows' => true,
            'orderby' => ['title' => 'ASC', 'ID' => 'ASC']]);
        $rows = [];
        foreach (array_slice($query->posts, 0, 500) as $post) {
            $actual = faq_language($post->ID);
            if ($actual !== null && $actual !== $code) continue;
            $rows[] = faq_record($post, $actual ?? $code);
        }
        $result = ['items' => $rows, 'limited' => count($query->posts) > 500];
        set_transient($key, $result, 5 * MINUTE_IN_SECONDS);
        source_read('faq');
        return $result;
    });
}

/** Revalidate visibility and language even for records returned from a warm index. */
function fresh_faq(array $row, string $lang, string $code): ?array
{
    $post = public_faq((int) $row['id']);
    if (!$post) return null;
    $actual = faq_language($post->ID) ?? $row['lang'];
    $norwegian = $actual !== $code && $lang !== 'nb' && supported_language($actual) === 'nb';
    if ($actual !== $code && !$norwegian) return null;
    if ($norwegian && has_filter('wpml_object_id')) {
        $translation = (int) apply_filters('wpml_object_id', $post->ID, 'avada_faq', false, $code);
        if ($translation && $translation !== $post->ID && public_faq($translation)) return null;
    }
    return with_site_language($actual, static fn () => faq_record($post, $actual) + ['norwegian' => $norwegian]);
}

function faq_candidates(string $lang, string $code): array
{
    $index = faq_index($code);
    // Without WPML a monolingual site's original language is explicit, not guessed to be English.
    if (!has_filter('wpml_element_language_details') && $lang !== 'nb' && supported_language(get_locale()) === 'nb') {
        foreach ($index['items'] as &$item) $item['lang'] = site_language('nb');
        unset($item);
    } elseif ($lang !== 'nb' && has_filter('wpml_element_language_details')) {
        $fallback = faq_index(site_language('nb'));
        $index['items'] = array_merge($index['items'], $fallback['items']);
        $index['limited'] = $index['limited'] || $fallback['limited'];
    }
    $rows = [];
    foreach ($index['items'] as $item) {
        if ($fresh = fresh_faq($item, $lang, $code)) $rows[$fresh['id']] = $fresh;
    }
    return ['items' => array_values($rows), 'limited' => $index['limited']];
}

function faq_summary(array $row): array
{
    return array_intersect_key($row, array_flip(['id', 'title', 'url', 'topics', 'norwegian', 'lang']));
}

/** Search vocabulary only affects ranking; it never supplies answer text. */
function search_words(string $phrase): array
{
    $stop = ['jeg','du','vi','er','det','en','et','pa','i','til','og','om','for','med','kan','ma','har','ha','skal','vil','meg','deg','seg','som','a','hva','hvordan','hvilke','hvilket','hvor','nar','noen','noe','trenger','bor','the','an','you','we','is','are','do','does','can','must','to','in','of','on','and','have','how','what','which','need','should','my','me','be','at','it','hvem','who','when','cuando','quien','quienes','que','como','donde','cual','cuales','necesito','puedo','tengo','hay','es','son','el','la','los','las','un','una','de','del','para','por'];
    $map = ['dansepartner'=>'partner','dansepartnere'=>'partner','partnerbytte'=>'partner','partnere'=>'partner','alene'=>'partner','alone'=>'partner','partners'=>'partner','parnter'=>'partner',
        'nybegynnere'=>'nybegynner','nybegynnervennlig'=>'nybegynner','begynner'=>'nybegynner','beginner'=>'nybegynner','beginners'=>'nybegynner',
        'musikken'=>'musikk','music'=>'musikk','takten'=>'rytme','takt'=>'rytme','rytmesans'=>'rytme','rhythm'=>'rytme','beat'=>'rytme',
        'danse'=>'dans','dansen'=>'dans','dancing'=>'dans','dance'=>'dans','salsakurs'=>'kurs','kurset'=>'kurs','kursene'=>'kurs','course'=>'kurs','courses'=>'kurs',
        'pareja'=>'partner','principiante'=>'nybegynner','principiantes'=>'nybegynner','musica'=>'musikk','ritmo'=>'rytme','baile'=>'dans','bailar'=>'dans','curso'=>'kurs','cursos'=>'kurs','ropa'=>'antrekk','zapatos'=>'sko',
        'klaer'=>'antrekk','clothes'=>'antrekk','clothing'=>'antrekk','shoes'=>'sko','shoe'=>'sko'];
    $words = [];
    foreach (explode(' ', normalized_phrase($phrase)) as $word) {
        if (mb_strlen($word) < 2 || in_array($word, $stop, true)) continue;
        $words[] = $map[$word] ?? $word;
    }
    // A subject such as partner or shoes matters more than the shared course context.
    if (count($words) > 1) $words = array_values(array_diff($words, ['kurs', 'salsa']));
    return array_values(array_unique($words));
}

function word_match(string $word, array $haystack, bool $fuzzy): float
{
    foreach ($haystack as $other) {
        if ($word === $other) return 1;
        if (min(mb_strlen($word), mb_strlen($other)) >= 5 && (str_starts_with($word, $other) || str_starts_with($other, $word))) return .9;
    }
    if ($fuzzy && strlen($word) >= 4) {
        $limit = strlen($word) >= 7 ? 2 : 1;
        foreach ($haystack as $other) {
            if (abs(strlen($word) - strlen($other)) <= $limit && levenshtein($word, $other) <= $limit) return .6;
        }
    }
    return 0;
}

function rank_faqs(array $rows, string $phrase, string $lang, array $aliases): array
{
    $query = normalized_phrase($phrase);
    $words = search_words($phrase);
    $matches = [];
    foreach ($rows as $row) {
        $score = $query !== '' && normalized_phrase($row['title']) === $query ? 10000 : 0;
        foreach ($aliases as $alias) {
            if ($alias['lang'] === $lang && $alias['id'] === $row['id'] && normalized_phrase($alias['phrase']) === $query) $score = max($score, 9000);
        }
        $approximate = false;
        if (!$score && $words) {
            $title = search_words($row['title']);
            $topics = search_words(implode(' ', array_column($row['topics'], 'name')));
            $body = search_words(mb_substr($row['text'], 0, 16000));
            $hits = 0;
            foreach ($words as $word) {
                $a = word_match($word, $title, true); $b = word_match($word, $topics, false); $c = word_match($word, $body, false);
                if ($a || $b || $c) $hits++;
                if ($a === .6 && !$b && !$c) $approximate = true;
                $score += max($a * 30, $b * 12, $c * 3);
            }
            if ($hits < max(1, (int) ceil(count($words) * .5))) $score = 0;
            else $score *= $hits / count($words);
        }
        if ($score) $matches[] = compact('score', 'row', 'approximate');
    }
    usort($matches, static fn ($a, $b) => ($b['score'] <=> $a['score']) ?: ($a['row']['id'] <=> $b['row']['id']));
    if ($matches && $matches[0]['score'] >= 9000 && (!isset($matches[1]) || $matches[1]['score'] < $matches[0]['score'])) {
        return ['type' => 'answer', 'answer' => $matches[0]['row']];
    }
    $suggested = $matches && ($matches[0]['approximate'] || $matches[0]['score'] < 12);
    return ['type' => $matches ? 'choices' : 'no_match', 'suggested' => (bool) $suggested,
        'choices' => array_map(static fn ($match) => faq_summary($match['row']) + ['excerpt' => mb_substr($match['row']['text'], 0, 180)], array_slice($matches, 0, 3))];
}

function faq_search(string $phrase, string $lang, string $code): array
{
    return rank_faqs(faq_candidates($lang, $code)['items'], $phrase, $lang, options()['faq_aliases']);
}

/** Articles are linked suggestions, never substituted for an editorial FAQ answer. */
function article_search(string $phrase, string $code): array
{
    $words = search_words($phrase);
    if (!$words) return [];
    if (supported_language($code) === 'en') {
        $english = ['kurs'=>'course', 'nybegynner'=>'beginner', 'rytme'=>'rhythm', 'dans'=>'dance', 'musikk'=>'music', 'antrekk'=>'clothes', 'sko'=>'shoes'];
        $words = array_map(static fn ($word) => $english[$word] ?? $word, $words);
    }
    if (supported_language($code) === 'es') {
        $spanish = ['kurs'=>'curso','nybegynner'=>'principiante','rytme'=>'ritmo','dans'=>'baile','musikk'=>'musica','antrekk'=>'ropa','sko'=>'zapatos','partner'=>'pareja'];
        $words = array_map(static fn ($word) => $spanish[$word] ?? $word, $words);
    }
    $query = new \WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'has_password' => false,
        's' => implode(' ', array_slice($words, 0, 6)), 'lang' => $code, 'suppress_filters' => false,
        'posts_per_page' => 5, 'no_found_rows' => true]);
    $items = [];
    foreach ($query->posts as $post) {
        if ($post->post_status !== 'publish' || $post->post_password !== '') continue;
        $details = apply_filters('wpml_element_language_details', null, ['element_id' => $post->ID, 'element_type' => 'post_post']);
        if (is_object($details) && isset($details->language_code) && $details->language_code !== $code) continue;
        $items[] = ['title' => plain($post->post_title), 'url' => get_permalink($post),
            'excerpt' => mb_substr(plain(faq_html($post->post_excerpt ?: $post->post_content)), 0, 180)];
    }
    return array_slice($items, 0, 3);
}

function faq_response(\WP_REST_Request $request, string $lang, string $code): \WP_REST_Response
{
    try {
        if (!post_type_exists('avada_faq') || !taxonomy_exists('faq_category')) throw new \RuntimeException('FAQ source unavailable');
        if ($request['id']) {
            $post = public_faq((int) $request['id']);
            $row = $post ? fresh_faq(['id' => $post->ID, 'lang' => faq_language($post->ID) ?? site_language(supported_language(get_locale()) ?? 'nb')], $lang, $code) : null;
            return $row ? response(['answer' => $row]) : response(['error' => 'faq_not_found'], 404);
        }
        $index = faq_candidates($lang, $code);
        $topics = [];
        foreach ($index['items'] as $item) foreach ($item['topics'] as $topic) $topics[$topic['id']] = $topic;
        $items = array_values(array_filter($index['items'], static fn ($row) => !$request['topic'] || in_array((int) $request['topic'], array_column($row['topics'], 'id'), true)));
        $page = (int) ($request['page'] ?? 1);
        return response(['items' => array_map(__NAMESPACE__ . '\\faq_summary', array_slice($items, ($page - 1) * 10, 10)),
            'topics' => array_values($topics), 'page' => $page, 'more' => count($items) > $page * 10, 'limited' => $index['limited']]);
    } catch (\Throwable $error) {
        return response(['error' => 'faq_unavailable'], 503);
    }
}
