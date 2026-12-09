<?php
declare(strict_types=1);
namespace SalsaNor\Assistant;

/** Re-read a retained row; never accept a phrase supplied by an admin form. */
function editorial_row(int $id): ?array
{
    prune_search_stats(); global $wpdb;
    if (get_option('sa_search_stats_schema')!=='1') return null;
    $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.search_stats_table().' WHERE id = %d',$id),ARRAY_A);
    return $row && isset(LANGUAGES[$row['lang']]) && $row['phrase']!=='' && measurable_phrase($row['phrase'])===$row['phrase']
        && in_array($row['outcome'],['no_match','choices'],true) ? $row : null;
}
function editorial_faq(int $id,string $lang): bool
{
    $post=public_faq($id);
    $code=faq_language($id) ?? (string)(apply_filters('wpml_default_language',null) ?: get_locale());
    return $post && supported_language($code)===$lang && (bool)context_public_post($id,$code);
}
function editorial_action(int $id,string $action,int $faq=0): int|\WP_Error
{
    if (!current_user_can('manage_options')) return new \WP_Error('forbidden');
    $row=editorial_row($id);if (!$row) return new \WP_Error('missing');
    if (!in_array($action,['link','draft'],true)) return new \WP_Error('invalid');
    // Serialise repeated submissions. A stale lock expires after a failed request.
    global $wpdb; $lock='sa_editorial_lock';$time=time();$previous=get_option($lock,'');
    $release=static function($token) use ($wpdb,$lock):void {
        if ($wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$lock,$token))) wp_cache_delete($lock,'options');
    };
    if ($previous && (int)$previous<$time-60) $release($previous);
    $token=$time.'|'.wp_generate_uuid4();
    if (!add_option($lock,$token,'',false)) return new \WP_Error('busy');
    $created=0;$key=hash('sha256',$row['lang'].'|'.$row['phrase']);
    // Roll back only the untouched draft created by this request. Never remove
    // an existing draft or content changed/published by another integration.
    $rollback=static function() use (&$created,$key,$row):void {
        $post=$created ? get_post($created) : null;
        if ($post && $post->post_type==='avada_faq' && $post->post_status==='draft' && $post->post_content==='' && $post->post_title===$row['phrase']
            && get_post_meta($created,'_sa_editorial_phrase',true)===$key) wp_delete_post($created,true);
    };
    try {
        if ($action==='link') {
            if (!editorial_faq($faq,$row['lang']) || !current_user_can('edit_post',$faq)) return new \WP_Error('invalid_faq');
            $settings=options();$aliases=$settings['faq_aliases'];
            foreach ($aliases as $alias) if ($alias['lang']===$row['lang'] && normalized_phrase($alias['phrase'])===$row['phrase']) {
                return (int)$alias['id']===$faq ? $faq : new \WP_Error('conflict');
            }
            if (count($aliases)>=200) return new \WP_Error('capacity');
            $aliases[]=['lang'=>$row['lang'],'id'=>$faq,'phrase'=>$row['phrase']];
            // Use the same validated submission as the settings form, including its
            // WordPress sanitize_option callback; direct faq_aliases would be ignored.
            $submission=['_section'=>'knowledge','faq_aliases_text'=>implode("\n",array_map(fn($alias)=>$alias['lang'].' | '.$alias['id'].' | '.$alias['phrase'],$aliases))];
            if (!update_option(OPTION,$submission) || options()['faq_aliases']!==$aliases) return new \WP_Error('save_failed');
            return $faq;
        }
        $type=get_post_type_object('avada_faq');
        if (!$type || !current_user_can($type->cap->create_posts ?? $type->cap->edit_posts)) return new \WP_Error('forbidden');
        // An editorial draft is not a public search result. Language/query filters
        // must not conceal it and turn a retry into another new draft.
        $existing=(int)$wpdb->get_var($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id=p.ID WHERE p.post_type='avada_faq' AND m.meta_key='_sa_editorial_phrase' AND m.meta_value=%s ORDER BY p.ID LIMIT 1",$key));
        $default=supported_language((string)(apply_filters('wpml_default_language',null) ?: get_locale())) ?? 'nb';
        if ($existing) {
            if (!current_user_can('edit_post',$existing) || get_post_status($existing)==='trash') return new \WP_Error('existing_unavailable');
            return (supported_language(faq_language($existing) ?? '') ?? $default)===$row['lang'] ? $existing : new \WP_Error('language_unavailable');
        }
        if ($row['lang']!==$default && !has_action('wpml_set_element_language_details')) return new \WP_Error('language_unavailable');
        $post=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'draft','post_title'=>$row['phrase'],'post_content'=>'','meta_input'=>['_sa_editorial_phrase'=>$key]],true);
        if (is_wp_error($post)) return $post;
        $created=$post;
        if (has_action('wpml_set_element_language_details')) do_action('wpml_set_element_language_details',['element_id'=>$post,'element_type'=>'post_avada_faq','trid'=>false,'language_code'=>site_language($row['lang']),'source_language_code'=>null]);
        if ((supported_language(faq_language($post) ?? '') ?? $default)!==$row['lang']) {
            $rollback();return new \WP_Error('language_unavailable');
        }
        return $post;
    } catch (\Throwable) {
        try {$rollback();} catch (\Throwable) { /* Preserve content if cleanup also fails. */ }
        return new \WP_Error('save_failed');
    }
    finally {$release($token);}
}
function register_editorial(): void
{
    add_action('admin_post_sa_editorial',static function():void {
        if (!current_user_can('manage_options')) wp_die('Forbidden','',['response'=>403]);
        check_admin_referer('sa_editorial');
        $action=is_string($_POST['editorial_action'] ?? null) ? $_POST['editorial_action'] : '';
        $result=editorial_action(context_id($_POST['stat_id'] ?? 0),$action,context_id($_POST['faq_id'] ?? 0));
        if (!is_wp_error($result) && $action==='draft') {wp_safe_redirect(get_edit_post_link($result,'raw'));exit;}
        $url=add_query_arg('sa_editorial_result',is_wp_error($result)?'error':'saved',admin_url('options-general.php?page=salsanor-assistent&tab=statistics'));
        wp_safe_redirect($url);exit;
    });
}
function editorial_report(string $lang): void
{
    global $wpdb;
    echo '<h2>'.esc_html(label($lang,'Editorial worklist')).'</h2><p>'.esc_html(label($lang,'Recognized phrases with no match or suggestions. Source errors remain in the search report. Linking a published FAQ saves a synonym; a draft contains only the question and must be edited before publication.')).'</p>';
    if (isset($_GET['sa_editorial_result'])) echo '<p role="status">'.esc_html(label($lang,$_GET['sa_editorial_result']==='saved'?'FAQ link saved.':'Could not save. Check the language, permissions, existing synonym and whether the search is still retained.')).'</p>';
    $rows=get_option('sa_search_stats_schema')==='1' ? $wpdb->get_results("SELECT MIN(id) AS id,lang,phrase,SUM(hits) AS hits FROM ".search_stats_table()." WHERE phrase <> '' AND outcome IN ('no_match','choices') GROUP BY lang,phrase ORDER BY hits DESC LIMIT 1000",ARRAY_A) : [];
    $aliases=options()['faq_aliases'];
    $rows=array_filter($rows ?: [],static function($row) use ($aliases):bool {
        foreach ($aliases as $alias) if ($alias['lang']===$row['lang'] && normalized_phrase($alias['phrase'])===$row['phrase'] && editorial_faq((int)$alias['id'],$row['lang'])) return false;
        return true;
    });
    $rows=array_slice($rows,0,50);
    if (!$rows) {echo '<p>'.esc_html(label($lang,'No recognized phrases need review yet.')).'</p>';return;}
    ?><div data-context-rules data-lookup-url="<?= esc_url(rest_url(REST.'/context/lookup')) ?>" data-nonce="<?= esc_attr(wp_create_nonce('wp_rest')) ?>" data-lookup-text="<?= esc_attr(wp_json_encode(array_combine(['placeholder','loading','empty','error','choose','count','more','missing'],array_map(fn($text)=>label($lang,$text),['Search by ID or name','Loading …','No results','Could not load choices. Try again.','Choose a result or clear the field.','{count} results. Use arrow keys and Enter to choose.','Show more results','Saved ID is currently unavailable.'])))) ?>">
    <?php foreach ($rows as $row): if (!editorial_row((int)$row['id'])) continue; ?>
        <form class="sa-settings-box" data-context-rule method="post" action="<?= esc_url(admin_url('admin-post.php')) ?>">
            <h3 lang="<?= esc_attr($row['lang']) ?>"><?= esc_html($row['phrase']) ?></h3>
            <p><?= esc_html(strtoupper($row['lang'])) ?> · <?= esc_html(label($lang,'Count')) ?>: <?= (int)$row['hits'] ?></p>
            <input type="hidden" name="action" value="sa_editorial"><input type="hidden" name="stat_id" value="<?= (int)$row['id'] ?>"><?php wp_nonce_field('sa_editorial'); ?>
            <div class="sa-field sa-context-picker" data-context-field="faq_id"><label for="sa-editorial-<?= (int)$row['id'] ?>"><?= esc_html(label($lang,'Published FAQ in the same language')) ?></label><input id="sa-editorial-<?= (int)$row['id'] ?>" type="number" min="1" name="faq_id" data-rule-key="faq_id"></div>
            <p><button class="button" name="editorial_action" value="link"><?= esc_html(label($lang,'Link FAQ')) ?></button> <button class="button" name="editorial_action" value="draft" formnovalidate><?= esc_html(label($lang,'Create or open draft')) ?></button></p>
        </form>
    <?php endforeach; ?></div><?php
}
