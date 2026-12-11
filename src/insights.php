<?php
declare(strict_types=1);
namespace SalsaNor\Assistant;

// Bounded categories only. No object IDs, URLs or free text are stored here.
const INSIGHT_VALUES = [
    'panel_opened' => [''], 'context_shown' => [''],
    'action_selected' => ['courses','details','level','registration','membership','contact','faq','events','rhythm','search','context','source'],
    'answer_rated' => ['helpful','unhelpful'],
    'invitation_shown' => [''], 'invitation_opened' => [''], 'invitation_dismissed' => ['not_now','disabled'],
    'guide_completed' => ['courses'],
    'search_result' => ['courses','answer','choices','actions','no_match','contextual','error'],
];
const INSIGHT_TYPES = ['unknown','home','courses','course','event','faq','article','membership'];

function insights_enabled(): bool { $s = options(); return !empty($s['enabled']) && !empty($s['search_statistics']); }
function insights_table(): string { global $wpdb; return $wpdb->prefix . 'sa_help_stats'; }
function install_insights(): void
{
    if (get_option('sa_help_stats_schema') === '1') return;
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php'; $table = insights_table();
    dbDelta("CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        bucket_hash varchar(64) NOT NULL,
        day date NOT NULL,
        lang varchar(8) NOT NULL,
        page_type varchar(16) NOT NULL,
        event varchar(32) NOT NULL,
        value varchar(24) NOT NULL,
        hits bigint(20) unsigned NOT NULL DEFAULT 1,
        PRIMARY KEY  (id),
        UNIQUE KEY bucket_hash (bucket_hash),
        KEY day (day)
    ) " . $wpdb->get_charset_collate() . ';');
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) update_option('sa_help_stats_schema', '1', false);
}
function prune_insights(): void
{
    if (get_option('sa_help_stats_schema') !== '1') return;
    global $wpdb;
    $wpdb->query($wpdb->prepare('DELETE FROM ' . insights_table() . ' WHERE day < %s', now()->modify('-29 days')->format('Y-m-d')));
}
function record_insight(string $event, string $value, string $lang, string $type): bool
{
    if (!insights_enabled() || !isset(LANGUAGES[$lang]) || !in_array($type, INSIGHT_TYPES, true)
        || !in_array($value, INSIGHT_VALUES[$event] ?? [], true)) return false;
    install_insights(); if (get_option('sa_help_stats_schema') !== '1') return false;
    prune_insights(); global $wpdb; $table = insights_table(); $day = now()->format('Y-m-d');
    $hash = hash('sha256', "$day|$lang|$type|$event|$value");
    $increment = $wpdb->prepare("UPDATE $table SET hits = hits + 1 WHERE bucket_hash = %s AND hits < 99999", $hash);
    if ($wpdb->query($increment) === 1) return true;
    if ((int) $wpdb->get_var("SELECT COUNT(*) FROM $table") >= 5000) return false;
    $inserted = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $table (bucket_hash,day,lang,page_type,event,value,hits) VALUES (%s,%s,%s,%s,%s,%s,1)", $hash,$day,$lang,$type,$event,$value));
    // A simultaneous insert may have created this bucket since the first UPDATE.
    return $inserted === 1 || ($inserted === 0 && $wpdb->query($increment) === 1);
}
function insight_page_type(string $url, string $lang, string $code): string
{
    if ($url === '') return 'unknown';
    try { $context = resolve_page_context($url,$lang,$code); }
    catch (\Throwable) { return 'unknown'; }
    return in_array($context['type'] ?? '', INSIGHT_TYPES, true) ? $context['type'] : 'unknown';
}
function insight_response(\WP_REST_Request $request): \WP_REST_Response
{
    if (strlen($request->get_body()) > 3072) return response(['error'=>'invalid_measurement'],400);
    $body = $request->get_json_params();
    if (!is_array($body) || array_diff(array_keys($body),['schema','event','value','lang','context_url']) || ($body['schema'] ?? null) !== 1
        || !is_string($body['event'] ?? null) || !is_string($body['value'] ?? null) || !is_string($body['lang'] ?? null)
        || !isset(LANGUAGES[$body['lang']]) || !is_string($body['context_url'] ?? '') || strlen($body['context_url'] ?? '') > 2048
        || $body['event'] === 'search_result' || !in_array($body['value'], INSIGHT_VALUES[$body['event']] ?? [], true)) return response(['error'=>'invalid_measurement'],400);
    if (!insights_enabled()) return response(['accepted'=>false]);
    $lang=$body['lang']; $code=site_language($lang);
    try {
        $type=with_site_language($code,fn()=>insight_page_type($body['context_url'] ?? '',$lang,$code));
        if ($body['event']==='context_shown' && $type==='unknown') return response(['accepted'=>false]);
        if (str_starts_with($body['event'], 'invitation_')) {
            $invitations = options()['invitations'];
            if ($type === 'unknown' || empty($invitations['enabled'])) return response(['accepted'=>false]);
            $context = with_site_language($code, fn () => resolve_page_context($body['context_url'] ?? '', $lang, $code));
            if (!in_array((int) ($context['page']['id'] ?? 0), $invitations['pilot_pages'], true)) return response(['accepted'=>false]);
        }
        $accepted=record_insight($body['event'],$body['value'],$lang,$type);
        return response(['accepted'=>$accepted,'measurement'=>['schema'=>1,'event'=>$body['event'],'value'=>$body['value'],'language'=>$lang,'page_type'=>$type]]);
    } catch (\Throwable) { return response(['accepted'=>false]); }
}
function register_insights(): void
{
    add_action('rest_api_init',static fn()=>register_rest_route(REST,'/insights',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>__NAMESPACE__.'\\insight_response']));
    add_action('sa_prune_search_stats',__NAMESPACE__.'\\prune_insights');
    add_action('admin_post_sa_delete_insights',static function():void {
        if (!current_user_can('manage_options')) wp_die('Forbidden','',['response'=>403]);
        check_admin_referer('sa_delete_insights');
        global $wpdb;
        if (get_option('sa_help_stats_schema')==='1') $wpdb->query('DELETE FROM '.insights_table());
        wp_safe_redirect(admin_url('options-general.php?page=salsanor-assistent&tab=statistics'));exit;
    });
}
function insight_names(): array
{
    return ['panel_opened'=>'Panel openings','context_shown'=>'Page suggestions shown','action_selected'=>'Action clicks','answer_rated'=>'Answer ratings',
        'invitation_shown'=>'Invitations shown','invitation_opened'=>'Invitations opened','invitation_dismissed'=>'Invitations dismissed','guide_completed'=>'Guides completed','search_result'=>'Search result'];
}
function insight_value_names(): array
{
    return ['courses'=>'Courses','details'=>'Time and venue','level'=>'About the level','registration'=>'Registration link clicked','membership'=>'Membership','contact'=>'Contact',
        'faq'=>'FAQ answer','events'=>'Calendar','rhythm'=>'Try a rhythm','search'=>'Search the whole site','context'=>'Use this page','source'=>'Read the original answer',
        'helpful'=>'Helpful','unhelpful'=>'Not helpful','not_now'=>'Not now','disabled'=>'Tips disabled','answer'=>'FAQ answer','choices'=>'Suggestions',
        'actions'=>'Suggested action','no_match'=>'No results','contextual'=>'Help with this page','error'=>'Source unavailable'];
}
function insights_report(string $lang): void
{
    prune_insights(); global $wpdb;
    $rows=get_option('sa_help_stats_schema')==='1' ? $wpdb->get_results('SELECT lang,page_type,event,value,SUM(hits) AS hits FROM '.insights_table().' GROUP BY lang,page_type,event,value ORDER BY hits DESC LIMIT 200',ARRAY_A) : [];
    echo '<h2>'.esc_html(label($lang,'Help usage in the last 30 days')).'</h2><p>'.esc_html(label($lang,'Views, clicks and ratings are separate counts, not unique visitors or confirmed registrations.')).'</p>';
    if (!$rows) {echo '<p>'.esc_html(label($lang,'No measurements yet.')).'</p>';return;}
    echo '<div class="sa-report-scroll" tabindex="0" role="region" aria-label="'.esc_attr(label($lang,'Help usage in the last 30 days')).'"><table class="widefat striped"><caption class="screen-reader-text">'.esc_html(label($lang,'Help usage in the last 30 days')).'</caption><thead><tr>';
    foreach (['Language','Page type','Measurement','Result','Count'] as $title) echo '<th scope="col">'.esc_html(label($lang,$title)).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr><th scope="row">'.esc_html(strtoupper($row['lang'])).'</th>';
        foreach ([CONTEXT_TYPES[$row['page_type']] ?? 'General help only',insight_names()[$row['event']] ?? $row['event'],insight_value_names()[$row['value']] ?? '—'] as $text) echo '<td>'.esc_html(label($lang,$text)).'</td>';
        echo '<td>'.(int)$row['hits'].'</td></tr>';
    }
    echo '</tbody></table></div>';
    ?><form method="post" action="<?= esc_url(admin_url('admin-post.php')) ?>"><input type="hidden" name="action" value="sa_delete_insights"><?php wp_nonce_field('sa_delete_insights'); ?><button class="button"><?= esc_html(label($lang,'Delete all usage measurements')) ?></button></form><?php
}
