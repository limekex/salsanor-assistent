<?php
require_once '/tmp/salsanor-phase-b-wp/wp-load.php';
use function SalsaNor\Assistant\{options,now,record_insight,insights_table,install_insights,prune_insights,record_search,search_stats_table,install_search_stats,editorial_action,editorial_row,register_settings,measurable_phrase};
use const SalsaNor\Assistant\{OPTION,REST,INSIGHT_VALUES,BOKMAL,SPANISH};
if(wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp'))throw new RuntimeException('Disposable fixture required');
$old=options();$created=[];$n=0;$notes=[];global $wpdb;
function ic($ok,$message){global$n;$n++;if(!$ok)throw new RuntimeException($message);}
function ir($body){$r=new WP_REST_Request('POST','/'.REST.'/insights');$r->set_header('content-type','application/json');$r->set_body(wp_json_encode($body));return rest_do_request($r);}
$body=['schema'=>1,'event'=>'panel_opened','value'=>'','lang'=>'nb','context_url'=>''];
// Isolate editorial assertions from aliases left by other disposable fixtures.
$baseline=array_replace($old,['faq_aliases'=>[]]);
$set=function($values)use($baseline){remove_filter('sanitize_option_'.OPTION,'SalsaNor\\Assistant\\sanitize_settings');update_option(OPTION,array_replace($baseline,$values));register_settings();};
try {
 register_settings();$set(['enabled'=>true,'search_statistics'=>true]);install_insights();install_search_stats();$table=insights_table();$search=search_stats_table();
 $wpdb->query("DELETE FROM $table");$wpdb->query("DELETE FROM $search");
 ic(get_option('sa_help_stats_schema')==='1','Table installed');ic(!array_diff(array_keys(BOKMAL),array_keys(SPANISH)),'Three-language dictionary coverage');
 foreach(['nb','en','es']as$lang)foreach(INSIGHT_VALUES as$event=>$values)foreach($values as$value)ic(record_insight($event,$value,$lang,'article'),'Allowed bounded value '.$lang.'/'.$event.'/'.$value);
 $columns=$wpdb->get_col("DESCRIBE $table");ic(!array_intersect(['user_id','ip','url','phrase','visitor_id','timestamp'],$columns),'No identifiers or free-text columns');
 foreach([['event'=>'purchase'],['value'=>'my@email.no'],['lang'=>'de'],['schema'=>'1'],['context_url'=>['x']],['page_type'=>'course'],['visitor_id'=>'abc'],['event'=>'search_result','value'=>'no_match']]as$bad)ic(ir(array_replace($body,$bad))->get_status()===400,'Reject invalid fields '.json_encode($bad));
 ic(!record_insight('action_selected','purchase','nb','course'),'Clicks cannot be purchases');ic(!record_insight('panel_opened','','nb','private'),'Unknown type rejected');
 ic(ir(array_replace($body,['context_url'=>str_repeat('x',2049)]))->get_status()===400,'URL length bounded');
 ic(ir(array_replace($body,['context_url'=>'https://outside.invalid/private?name=foo']))->get_data()['measurement']['page_type']==='unknown','Unknown external context gives no invented type');
 $post=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Public article']);$created[]=$post;update_post_meta($post,'_sa_lang','nb');$url=get_permalink($post);
 $r=ir(array_replace($body,['context_url'=>$url]));ic($r->get_data()['measurement']['page_type']==='article','Server resolves public type');ic(!str_contains(wp_json_encode($r->get_data()),$url),'Measurement response contains no URL');
 wp_update_post(['ID'=>$post,'post_status'=>'draft']);ic(ir(array_replace($body,['context_url'=>$url]))->get_data()['measurement']['page_type']==='unknown','Unpublishing invalidates measured type');
 ic(ir(array_replace($body,['event'=>'context_shown','context_url'=>$url]))->get_data()['accepted']===false,'Unknown page is not a shown contextual suggestion');
 $set(['enabled'=>true,'search_statistics'=>false]);$hits=(int)$wpdb->get_var("SELECT SUM(hits) FROM $table");ic(ir($body)->get_data()['accepted']===false,'Off blocks stale clients');ic(!record_search('salsa','nb',['type'=>'no_match'],200),'Off blocks search storage');ic((int)$wpdb->get_var("SELECT SUM(hits) FROM $table")===$hits,'No event stored when off');
 $set(['enabled'=>false,'search_statistics'=>true]);ic(ir($body)->get_data()['accepted']===false,'Disabled assistant cannot record');
 $set(['enabled'=>true,'search_statistics'=>true]);
 $wpdb->query($wpdb->prepare("UPDATE $table SET day=%s",now()->modify('-30 days')->format('Y-m-d')));prune_insights();ic((int)$wpdb->get_var("SELECT COUNT(*) FROM $table")===0,'Day 30 removed');
 record_insight('panel_opened','','nb','unknown');$wpdb->query($wpdb->prepare("UPDATE $table SET day=%s",now()->modify('-29 days')->format('Y-m-d')));prune_insights();ic((int)$wpdb->get_var("SELECT COUNT(*) FROM $table")===1,'Day 29 retained');$wpdb->query("DELETE FROM $table");
 record_insight('panel_opened','','nb','unknown');record_insight('panel_opened','','nb','unknown');ic((int)$wpdb->get_var("SELECT hits FROM $table LIMIT 1")===2,'Atomic aggregate increment');$wpdb->query("UPDATE $table SET hits=99999");ic(!record_insight('panel_opened','','nb','unknown'),'Counter cap');
 foreach(['my@email.no','Jeg heter Per Hansen','https://private.invalid/?id=abc','123456789']as$phrase)ic(measurable_phrase($phrase)===null,'Privacy filter '.$phrase);
 record_search('hva er salsa','nb',['type'=>'no_match'],200);$id=(int)$wpdb->get_var("SELECT id FROM $search WHERE phrase='hva er salsa'");ic((bool)editorial_row($id),'Known phrase can enter worklist');
 record_search('unknown-secret-text','nb',['type'=>'no_match'],200);$unknown=(int)$wpdb->get_var("SELECT id FROM $search WHERE phrase=''");ic(editorial_row($unknown)===null,'Unknown phrase never reconstructed');
 record_search('hva er salsa','en',['type'=>'error'],503);$error=(int)$wpdb->get_var("SELECT id FROM $search WHERE outcome='error'");ic(editorial_row($error)===null,'Source failure is not an editorial missing-answer item');
 wp_set_current_user(0);ic(is_wp_error(editorial_action($id,'draft')),'Guest cannot edit');
 $admins=get_users(['role'=>'administrator','number'=>1]);wp_set_current_user($admins[0]->ID);
 foreach(['nb','en']as$lang){$faq=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'publish','post_title'=>'FAQ '.$lang,'post_content'=>'Public answer']);$created[]=$faq;$faqs[$lang]=$faq;update_post_meta($faq,'_sa_lang',$lang);}
 $priorAlias=['lang'=>'nb','id'=>$faqs['nb'],'phrase'=>'rytme'];$set(['enabled'=>true,'search_statistics'=>true,'faq_aliases'=>[$priorAlias]]);
 ic(is_wp_error(editorial_action($id,'link',$faqs['en'])),'Wrong-language FAQ rejected');
 $saved=editorial_action($id,'link',$faqs['nb']);ic($saved===$faqs['nb'],'Explicit link saved through Settings API sanitizer');ic(count(options()['faq_aliases'])===2&&options()['faq_aliases'][0]===$priorAlias,'Preserve existing aliases');ic(options()['enabled']===true,'Other settings preserved');
 ic(editorial_action($id,'link',$faqs['nb'])===$faqs['nb'],'Repeat link idempotent');
 wp_update_post(['ID'=>$faqs['nb'],'post_status'=>'draft']);ic(is_wp_error(editorial_action($id,'link',$faqs['nb'])),'Withdrawn FAQ rejected');wp_update_post(['ID'=>$faqs['nb'],'post_status'=>'publish']);
 $conflict=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'publish','post_title'=>'Other FAQ']);$created[]=$conflict;update_post_meta($conflict,'_sa_lang','nb');ic(is_wp_error(editorial_action($id,'link',$conflict)),'Existing synonym is never overwritten');
 record_search('hvor er kurs','nb',['type'=>'choices'],200);$draftRow=(int)$wpdb->get_var("SELECT id FROM $search WHERE phrase='hvor er kurs'");
 $draft=editorial_action($draftRow,'draft');ic(is_int($draft),'Draft created');$created[]=$draft;ic(get_post_status($draft)==='draft'&&get_post($draft)->post_content==='','Only question drafted; never auto-published');ic(editorial_action($draftRow,'draft')===$draft,'Repeated submission reopens same draft');
 $wpdb->query($wpdb->prepare("UPDATE $search SET day=%s WHERE id=%d",now()->modify('-30 days')->format('Y-m-d'),$draftRow));ic(is_wp_error(editorial_action($draftRow,'draft')),'Expired search cannot be reconstructed from stale form');
 record_search('donde es salsa','es',['type'=>'no_match'],200);$esRow=(int)$wpdb->get_var("SELECT id FROM $search WHERE lang='es' AND phrase='donde es salsa'");
 ic(is_wp_error(editorial_action($esRow,'draft')),'Missing language setter cannot create a mislabeled draft');
 $setter=static fn($args)=>update_post_meta($args['element_id'],'_sa_lang',$args['language_code']);add_action('wpml_set_element_language_details',$setter);
 $esDraft=editorial_action($esRow,'draft');ic(is_int($esDraft),'Translated draft created through modeled WPML');$created[]=$esDraft;ic(get_post_meta($esDraft,'_sa_lang',true)==='es','Draft uses requested language');remove_action('wpml_set_element_language_details',$setter);
 update_post_meta($esDraft,'_sa_lang','nb');ic(is_wp_error(editorial_action($esRow,'draft')),'Retry cannot reopen a draft whose language changed');
 $notes[]='Isolated WordPress/SQLite with modeled WPML; no production changes.';
} finally {
 remove_filter('sanitize_option_'.OPTION,'SalsaNor\\Assistant\\sanitize_settings');update_option(OPTION,$old);foreach($created as$id)wp_delete_post($id,true);wp_set_current_user(0);
}
$out=dirname(__DIR__,2).'/verification/insights';if(!is_dir($out))mkdir($out,0777,true);$report=['passed'=>true,'checks'=>$n,'notes'=>$notes];file_put_contents($out.'/php.json',json_encode($report,JSON_PRETTY_PRINT)."\n");echo json_encode($report)."\n";
