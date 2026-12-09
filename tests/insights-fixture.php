<?php
require '/tmp/salsanor-phase-b-wp/wp-load.php';
use function SalsaNor\Assistant\{options,record_search,record_insight,search_stats_table};
use const SalsaNor\Assistant\OPTION;
if(wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp'))exit(1);
$save='/tmp/sa-insights-fixture-state.json';global $wpdb;
if(($argv[1]??'')==='restore'){
 $state=json_decode(file_get_contents($save),true);update_option(OPTION,$state['settings']);foreach($state['posts'] as$id)wp_delete_post($id,true);unlink($save);exit;
}
if(file_exists($save))exit(2);
$settings=options();$new=$settings;$new['enabled']=true;$new['search_statistics']=true;$new['faq_aliases']=[];update_option(OPTION,$new);
$posts=[];foreach(['nb','en','es']as$lang){$id=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'publish','post_title'=>'Insight FAQ '.$lang,'post_content'=>'<p>A public answer.</p>']);update_post_meta($id,'_sa_lang',$lang);$posts[]=$id;}
record_search('hva er salsa','nb',['type'=>'no_match'],200);record_search('hvor er kurs','nb',['type'=>'choices'],200);record_insight('action_selected','registration','nb','course');
file_put_contents($save,json_encode(['settings'=>$settings,'posts'=>$posts]));echo json_encode(['faqs'=>$posts]);
