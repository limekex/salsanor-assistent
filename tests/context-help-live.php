<?php
/** Isolated fixture for context-help-live.cjs; never run against a shared installation. */
require '/tmp/salsanor-phase-b-wp/wp-load.php';
use const SalsaNor\Assistant\{OPTION,BEAT_CATALOG};
if (wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp')) exit(1);
$file='/tmp/sa-context-live-state.json';
if (($argv[1]??'')==='cleanup') {
 $s=json_decode(file_get_contents($file),true);update_option(OPTION,$s['options']);if($s['beat']===false)delete_option(BEAT_CATALOG);else update_option(BEAT_CATALOG,$s['beat']);foreach($s['ids'] as $id)wp_delete_post($id,true);unlink('/tmp/salsanor-phase-b-wp/wp-content/mu-plugins/context-regression.php');unlink($file);exit;
}
if (($argv[1]??'')==='unpublish') { $s=json_decode(file_get_contents($file),true);wp_update_post(['ID'=>$s['pages']['nb'],'post_status'=>'draft']);exit; }
$s=['options'=>SalsaNor\Assistant\options(),'beat'=>get_option(BEAT_CATALOG),'ids'=>[],'pages'=>[]];$o=$s['options'];$o['enabled']=true;$o['context_rules']=[];
foreach(['nb','en','es']as$lang){
 $id=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Rhythm article '.$lang]);$s['ids'][]=$id;$s['pages'][$lang]=$id;update_post_meta($id,'_sa_lang',$lang);
 $o['context_rules'][]=['page_id'=>$id,'type'=>'article','rhythm'=>'salsa/clave/0123456789abcdef'];
}
file_put_contents($file,json_encode($s));update_option(OPTION,$o);
update_option(BEAT_CATALOG,['updated_at'=>time(),'machines'=>[['id'=>'salsa','title'=>'Salsa','instruments'=>[['id'=>'clave','title'=>'Clave','programs'=>[['key'=>'0123456789abcdef','title'=>'Son clave','index'=>0]]]]]]]);
file_put_contents('/tmp/salsanor-phase-b-wp/wp-content/mu-plugins/context-regression.php',"<?php if(wp_get_environment_type()==='local') add_filter('url_to_postid',static fn()=> 'https://unresolvable.invalid/',PHP_INT_MAX);");
echo json_encode($s['pages']);
