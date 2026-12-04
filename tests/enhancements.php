<?php
use function SalsaNor\Assistant\{options,language,supported_language,site_language,label,landing,navigation,sanitize_settings,ask_response,install_search_stats,search_stats_table,measurable_phrase,prune_search_stats,now};
use const SalsaNor\Assistant\{OPTION,REST,BOKMAL,SPANISH};
if (!defined('ABSPATH') || wp_get_environment_type()!=='local' || !str_contains(ABSPATH,'salsanor-phase-b-wp')) throw new RuntimeException('Isolated fixture required');
require_once __DIR__.'/course-search-fixture.php';
$n=0;function enhance_check(bool $ok,string $why):void{global $n;$n++;if(!$ok)throw new RuntimeException($why);}
$original=options();$created=[];$nextCourseResponses=[];global $wpdb;
try{
 enhance_check(supported_language('es-ES')==='es'&&supported_language('es_MX')==='es','Spanish regional codes');
 $GLOBALS['sa_language']='es';enhance_check(language()==='es'&&site_language('es')==='es','WPML current Spanish');
 enhance_check(!array_diff(array_keys(BOKMAL),array_keys(SPANISH)),'Spanish UI dictionary covers all strings');
 enhance_check(label('es','What do you need help with?')==='¿En qué podemos ayudarte?','Spanish search label');
 $nb=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Norsk kurs']);$es=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Cursos']);$created=[$nb,$es];update_post_meta($nb,'_sa_pair',$es);update_post_meta($es,'_sa_lang','es');
 $settings=$original;$settings['pages']['courses']=['nb'=>$nb];update_option(OPTION,$settings);
 enhance_check(landing('courses','es')['url']===get_permalink($es)&&!landing('courses','es')['norwegian'],'Spanish translated landing page');
 wp_update_post(['ID'=>$es,'post_status'=>'draft']);enhance_check(landing('courses','es')['norwegian'],'Unpublished Spanish page uses labeled Norwegian fallback');
 $settings['memberships'][0]['rule_nb']='Norsk vilkår';$settings['memberships'][0]['rule_es']='Condiciones en español';update_option(OPTION,$settings);
 enhance_check(navigation('es')['items']['memberships'][0]['rule']==='Condiciones en español','Spanish membership terms');
 foreach(['navigation','appearance','faqs','events','courses']as$route){$r=new WP_REST_Request('POST','/'.REST.'/'.$route);$r->set_query_params(['lang'=>'es-MX']);enhance_check(rest_do_request($r)->get_status()!==400,'Spanish REST accepts '.$route);}
 $clean=sanitize_settings(['_section'=>'pages','pages'=>['courses'=>['es'=>$es]]]);enhance_check($clean['pages']['courses']['es']===$es,'Spanish page setting saved');
 $faq=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'publish','post_title'=>'¿Necesito pareja?','post_content'=>'Puedes venir sin pareja.']);$created[]=$faq;update_post_meta($faq,'_sa_lang','es');
 $settings['faq_aliases'][]=['lang'=>'es','id'=>$faq,'phrase'=>'¿Cómo puedo venir sin pareja?'];update_option(OPTION,$settings);
 enhance_check(ask_response('¿Cómo puedo venir sin pareja?','es','es')->get_data()['type']==='answer','Spanish approved how-question answers directly');
 $clock=now()->getTimestamp();$GLOBALS['sa_course_page']=$nb;$groups=[];
 foreach([[701,'2026-11-01','2026-12-04'],[702,'2027-01-12','2027-01-12'],[703,'2027-01-05','2027-01-05'],[704,'2027-01-01','2027-01-01']]as[$id,$start,$next])$groups[]=['id'=>$id,'period_id'=>1,'title'=>'Salsa','level_name'=>'Nybegynner','dance_style'=>'Salsa','status'=>$id===704?'cancelled':'available','first'=>$start.'T18:00:00+01:00','sessions'=>[['starts_at'=>$next.'T18:00:00+01:00','ends_at'=>$next.'T19:00:00+01:00','timezone'=>'Europe/Oslo','venue'=>'Test']]];
 $GLOBALS['sa_course_fixture']=['now'=>$clock,'expires_at'=>$clock+300,'groups'=>$groups,'periods'=>[1=>['title'=>'Vår']]];
 foreach([['Når er neste nybegynnerkurs?','nb'],['When is the next beginner course?','en'],['¿Cuándo es el próximo curso para principiantes?','es']]as[$q,$lang]){
  $r=ask_response($q,$lang,$lang)->get_data();$nextCourseResponses[$lang]=$r;enhance_check(($r['courses']['intent']??'')==='next_start','Detect next course intent '.$lang);
  enhance_check(array_column($r['courses']['items'],'id')===[703,702],'Future starts sorted before existing course evenings '.$lang);
  enhance_check($r['courses']['items'][0]['first_start']==='2027-01-05T18:00:00+01:00','Exact source start date '.$lang);
 }
 $testAsk=static function(string $q,bool $measure):void{$r=new WP_REST_Request('POST','/'.REST.'/ask');$r->set_header('Content-Type','application/json');$r->set_body(wp_json_encode(['query'=>$q,'lang'=>'nb','measure'=>$measure]));rest_do_request($r);};
 install_search_stats();enhance_check(get_option('sa_search_stats_schema')==='1','Statistics table installed');$table=search_stats_table();$wpdb->query("DELETE FROM $table");
 $settings['search_statistics']=true;update_option(OPTION,$settings);
 $testAsk('nybegynner',false);enhance_check((int)$wpdb->get_var("SELECT COUNT(*) FROM $table")===0,'Background or editorial test requests are not recorded');
 $testAsk('nybegynner',true);$testAsk('nybegynner',true);enhance_check((int)$wpdb->get_var("SELECT hits FROM $table LIMIT 1")===2,'Shared queries aggregate atomically');
 foreach(['min@epost.no','ring 12345678','My name is Example Person','https://example.org/private']as$q){enhance_check(measurable_phrase($q)===null,'Reject contact data '.$q);$testAsk($q,true);}
 enhance_check($wpdb->get_col("SELECT DISTINCT phrase FROM $table WHERE phrase <> ''")===['nybegynner'],'Contact data not recorded');
 enhance_check(measurable_phrase('nybegynner Per Hansen')===null,'Unknown names not retained');
 enhance_check(measurable_phrase('Når er neste nybegynnerkurs?')==='nar er neste nybegynnerkurs','Recognized question retained without arbitrary characters');
 $count=(int)$wpdb->get_var("SELECT COUNT(*) FROM $table");$settings['search_statistics']=false;update_option(OPTION,$settings);$testAsk('salsa',true);enhance_check((int)$wpdb->get_var("SELECT COUNT(*) FROM $table")===$count,'Administrator can disable collection');
 $wpdb->query($wpdb->prepare("UPDATE $table SET day = %s",now()->modify('-31 days')->format('Y-m-d')));prune_search_stats();enhance_check((int)$wpdb->get_var("SELECT COUNT(*) FROM $table")===0,'Thirty day retention');
 $columns=$wpdb->get_col("DESCRIBE $table");enhance_check(!array_intersect(['user_id','ip','timestamp','cookie'],$columns),'No visitor identifiers in schema');
}finally{foreach($created as$id)wp_delete_post($id,true);update_option(OPTION,$original);$GLOBALS['sa_language']='nb';}
if(!is_dir(getcwd().'/verification/0.7.0'))mkdir(getcwd().'/verification/0.7.0',0777,true);
file_put_contents(getcwd().'/verification/0.7.0/next-course-responses.json',json_encode($nextCourseResponses,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n");
$report=['passed'=>true,'checks'=>$n,'note'=>'Isolated WordPress; synthetic RegiNor and WPML contracts'];file_put_contents(getcwd().'/verification/0.7.0/php-tests.json',json_encode($report,JSON_PRETTY_PRINT)."\n");echo json_encode($report)."\n";
