<?php
/** Isolated WordPress/TEC; RegiNor and WPML public contracts are fixtures. */
use function SalsaNor\Assistant\{context_help,contextual_question,with_site_language,options,now,help_question,help_rhythm,validate_context_rules};
use const SalsaNor\Assistant\{OPTION,REST,BEAT_CATALOG};
if(!defined('ABSPATH')||wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp'))throw new RuntimeException('Disposable fixture required');
if(class_exists('RegiNor\\Lite\\Frontend\\Catalog'))throw new RuntimeException('Do not replace installed RegiNor');
require __DIR__.'/context-fixture.php';
$n=0;$old=options();$beat=get_option(BEAT_CATALOG);$created=[];$samples=[];$time=now()->getTimestamp();
function hc($ok,$why){global$n;$n++;if(!$ok)throw new RuntimeException($why);}
function hr($url,$lang='nb',$intent='overview'){return with_site_language($lang,fn()=>context_help($url,$lang,$lang,$intent));}
function hq($q,$url,$lang='nb'){return with_site_language($lang,fn()=>contextual_question($q,$url,$lang,$lang));}
function ha($body,$route='context/help'){ $r=new WP_REST_Request('POST','/'.REST.'/'.$route);$r->set_header('content-type','application/json');$r->set_body(wp_json_encode($body));return rest_do_request($r); }
try {
 $settings=$old;$settings['enabled']=true;$settings['context_rules']=[];
 foreach(['nb','en','es']as$lang)foreach(['courses'=>'page','membership'=>'page','article'=>'post','faq'=>'avada_faq','follow'=>'avada_faq']as$type=>$posttype){
  $id=wp_insert_post(['post_type'=>$posttype,'post_status'=>'publish','post_title'=>"Help $type $lang",'post_content'=>'Editorial answer only.']);$created[]=$id;update_post_meta($id,'_sa_lang',$lang);$pages[$lang][$type]=$id;
  if(in_array($type,['courses','membership']))$settings['pages'][$type][$lang]=$id;
 }
 $GLOBALS['sa_context_pages']=$pages;update_option(OPTION,$settings);
 $start=now()->modify('+10 days')->setTime(18,0);$end=$start->modify('+1 hour');
 $group=['id'=>101,'period_id'=>11,'title'=>'Salsa Intro','level_name'=>'Nybegynner','status'=>'available','registration_url'=>'https://www.letsreg.com/no/register/synthetic',
  'first'=>$start->format(DATE_ATOM),'last'=>$end->format(DATE_ATOM),'sessions'=>[['starts_at'=>$start->format(DATE_ATOM),'ends_at'=>$end->format(DATE_ATOM),'timezone'=>'Europe/Oslo','venue'=>'Testhallen','room'=>'Sal 2','address'=>'Testveien 1']]];
 $other=$group;$other['id']=202;$other['title']='Bachata';$other['level_name']='Videregående';
 $ongoing=$other;$ongoing['id']=303;$ongoing['first']=now()->modify('-1 week')->format(DATE_ATOM);
 $period=['id'=>11,'title'=>'Vår','timezone'=>'Europe/Oslo','first'=>$start->format(DATE_ATOM),'last'=>$end->modify('+8 weeks')->format(DATE_ATOM),'sales_until'=>$start->modify('+1 week')->format(DATE_ATOM)];
 $GLOBALS['sa_context_catalog']=['now'=>$time,'expires_at'=>$time+60,'periods'=>[11=>$period],'groups'=>[$group,$other,$ongoing]];
 foreach(['nb','en','es']as$lang){
  $url=add_query_arg(['rnl_period'=>11,'rnl_course'=>101],get_permalink($pages[$lang]['courses']));$urls[$lang]=$url;
  $data=hr($url,$lang);hc($data['context']['type']==='course'&&count($data['actions'])===3,'Three course actions '.$lang);$samples[$lang]['course']=$data;
  $data=hr($url,$lang,'details');hc($data['facts'][2]['value']==='Testhallen · Sal 2 · Testveien 1','Venue from actual session '.$lang);hc($data['actions'][0]['url']===$group['registration_url'],'Current RegiNor action '.$lang);$samples[$lang]['courseDetails']=$data;
  hc($data['headline']==='Salsa Intro · Nybegynner','Actual level in answer headline '.$lang);
  hc($data['answer_title']===SalsaNor\Assistant\label($lang,'Time and venue'),'Localized answer title '.$lang);
  hc($data['facts'][0]['value']===SalsaNor\Assistant\help_date($period['first'],'Europe/Oslo',$lang,false).' – '.SalsaNor\Assistant\help_date($period['last'],'Europe/Oslo',$lang,false),'Period dates, not only course start '.$lang);
  hc(str_contains($data['facts'][0]['note'],SalsaNor\Assistant\help_date($period['sales_until'],'Europe/Oslo',$lang,true,false)),'Period registration deadline '.$lang);
  hc($data['actions'][0]['primary']&&$data['actions'][0]['label']===SalsaNor\Assistant\label($lang,'Sign up now'),'Localized primary registration CTA '.$lang);
  $next=['nb'=>'Når starter neste Bachata kurs?','en'=>'When does the next Bachata course start?','es'=>'¿Cuándo empieza el próximo curso Bachata?'][$lang];
  $nextResult=hq($next,$url,$lang)->get_data();
  hc(array_column($nextResult['courses']['items']??[],'id')===[202]&&($nextResult['courses']['intent']??'')==='next_start','Explicit other course keeps next-start filter and excludes ongoing course '.$lang);
  $q=['nb'=>'Når starter dette kurset?','en'=>'When does this course start?','es'=>'¿Cuándo empieza este curso?'][$lang];
  hc(hq($q,$url,$lang)->get_data()['subject']==='Salsa Intro · Vår','Deictic course question '.$lang);
  $q=['nb'=>'Hvilket nivå er dette kurset på?','en'=>'What is the level of this course?','es'=>'¿Cuál es el nivel de este curso?'][$lang];$r=hq($q,$url,$lang)->get_data();hc(($r['subject']??'')==='Salsa Intro · Vår'&&empty($r['context_override']),'Level question keeps current course '.$lang);
  $data=hr(get_permalink($pages[$lang]['courses']),$lang);hc($data['context']['type']==='courses'&&$data['actions'][1]['level']==='beginner','Overview level choices '.$lang);$samples[$lang]['courses']=$data;
  $data=hr(get_permalink($pages[$lang]['membership']),$lang,'membership');hc(str_contains($data['actions'][0]['label'],'2027'),'Configured membership year, not current calendar '.$lang);$samples[$lang]['membershipDetails']=$data;$samples[$lang]['membership']=hr(get_permalink($pages[$lang]['membership']),$lang);
  foreach(['article','faq']as$type){$settings['context_rules'][]=['page_id'=>$pages[$lang][$type],'type'=>$type,'faq_id'=>$pages[$lang]['follow'],'rhythm'=>'salsa/clave/0123456789abcdef'];}
 }
 update_option(BEAT_CATALOG,['updated_at'=>time(),'machines'=>[['id'=>'salsa','title'=>'Salsa','instruments'=>[['id'=>'clave','title'=>'Clave','programs'=>[['key'=>'0123456789abcdef','title'=>'Son clave','index'=>0]]]]]]]);update_option(OPTION,$settings);
 foreach(['nb','en','es']as$lang)foreach(['article','faq']as$type){$data=hr(get_permalink($pages[$lang][$type]),$lang);hc(count($data['actions'])===2&&$data['actions'][0]['faqId']===$pages[$lang]['follow']&&$data['actions'][1]['selection']['program']==='0123456789abcdef','Editorial FAQ/Beat selections '.$type.' '.$lang);$samples[$lang][$type]=$data;}
 $faqPage=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'FAQ landing']);$created[]=$faqPage;update_post_meta($faqPage,'_sa_lang','nb');
 $settings['context_rules'][]=['page_id'=>$faqPage,'type'=>'faq','faq_id'=>$pages['nb']['follow'],'rhythm'=>'salsa/clave/0123456789abcdef'];update_option(OPTION,$settings);
 $r=hr(get_permalink($faqPage));hc($r['context']['type']==='faq'&&$r['actions'][0]['faqId']===$pages['nb']['follow']&&$r['actions'][1]['view']==='rhythm','Regular public page accepts FAQ mapping and both editorial links');
 array_pop($settings['context_rules']);update_option(OPTION,$settings);
 // Reproduce an inverse permalink lookup broken by a rewrite/language filter.
 $brokenRewrite=static fn($url)=>'https://unresolvable.invalid/';add_filter('url_to_postid',$brokenRewrite,PHP_INT_MAX);
 try {
  foreach(['nb','en','es']as$lang){
   $articleUrl=get_permalink($pages[$lang]['article']);
   hc(url_to_postid($articleUrl)===0,'Fixture really breaks reverse permalink '.$lang);
   $r=ha(['url'=>$articleUrl,'lang'=>$lang])->get_data();
   hc($r['context']['type']==='article'&&count($r['actions'])===2,'Public REST resolves configured canonical ID despite rewrite failure '.$lang);
   hc(hr(add_query_arg('preview',1,$articleUrl),$lang)['context']['type']==='unknown','Preview remains excluded with configured ID '.$lang);
   hc(hr(get_permalink($pages[$lang]['courses']),$lang)['context']['type']==='courses','Configured landing survives rewrite failure '.$lang);
  }
  $id=$pages['nb']['article'];$articleUrl=get_permalink($id);
  foreach(['draft','private','trash']as$status){wp_update_post(['ID'=>$id,'post_status'=>$status]);hc(hr($articleUrl)['actions']===[],'Configured unpublished ID does not bypass visibility '.$status);}
  wp_update_post(['ID'=>$id,'post_status'=>'publish','post_password'=>'secret']);hc(hr($articleUrl)['actions']===[],'Configured protected ID does not bypass visibility');wp_update_post(['ID'=>$id,'post_password'=>'']);
  $saved=$settings;$settings['context_rules'][0]['type']='exclude';update_option(OPTION,$settings);hc(hr(get_permalink($id))['context']['source']==='excluded','Configured exclusion survives rewrite failure');$settings=$saved;update_option(OPTION,$settings);
 } finally {remove_filter('url_to_postid',$brokenRewrite,PHP_INT_MAX);}
 $url=$urls['nb'];$r=hq('Når starter dette Bachata kurset?',$url)->get_data();hc(($r['courses']['items'][0]['id']??0)===202&&$r['context_override'],'Explicit course overrides page');
 $early=now()->modify('+30 seconds')->format(DATE_ATOM);$GLOBALS['sa_context_catalog']['groups'][0]['effective_registration_until']=$early;
 $r=hr($url,'nb','details');hc(str_contains($r['facts'][0]['note'],SalsaNor\Assistant\help_date($early,'Europe/Oslo','nb',true,false))&&$r['expires_at']===$time+30,'Earlier effective course deadline clips answer lifetime');
 $GLOBALS['sa_context_catalog']['groups'][0]['effective_registration_until']=$start->modify('+2 weeks')->format(DATE_ATOM);
 hc(str_contains(hr($url,'nb','details')['facts'][0]['note'],SalsaNor\Assistant\help_date($period['sales_until'],'Europe/Oslo','nb',true,false)),'Course deadline never exceeds period deadline');
 $GLOBALS['sa_context_catalog']['groups'][0]=$group;unset($GLOBALS['sa_context_catalog']['periods'][11]['sales_until']);
 hc(!isset(hr($url,'nb','details')['facts'][0]['note']),'Missing deadline never invented');$GLOBALS['sa_context_catalog']['periods'][11]=$period;
 $r=hq('When does Bachata course start?',$urls['en'],'en')->get_data();hc(($r['courses']['items'][0]['id']??0)===202,'Named course without demonstrative overrides');
 $r=hq('Når starter dette kurset?','')->get_data();hc(count($r['actions'])===1&&$r['actions'][0]['view']==='courses','Missing reference clarifies');
 hc(hq('Hvor er denne konserten?',$url)->get_data()['actions'][0]['view']==='events','Wrong page type clarifies');
 hc(hq('Hva slags sko trenger jeg?',$url)===null,'General FAQ retains ranking');
 foreach(['waiting','full','closed','later','cancelled','ended','hidden']as$status){$GLOBALS['sa_context_catalog']['groups'][0]['status']=$status;$r=hr($url,'nb','registration');$actions=array_filter($r['actions'],fn($a)=>($a['kind']??'')==='registration');hc(count($actions)===($status==='waiting'?1:0),'Status never invents registration '.$status);}
 $GLOBALS['sa_context_catalog']['groups'][0]=$group;$GLOBALS['sa_context_catalog']['groups'][0]['last']=now()->modify('-1 second')->format(DATE_ATOM);hc(hr($url,'nb','registration')['actions']===[],'Past course cannot invite even with stale available status');
 $GLOBALS['sa_context_catalog']['groups'][0]=$group;$GLOBALS['sa_context_catalog']['expires_at']=$time;hc(hr($url)['context']['type']==='unknown','Expired catalog discarded');$GLOBALS['sa_context_catalog']['expires_at']=$time+60;
 $GLOBALS['sa_context_fail']=true;hc(hr($url)['context']['type']==='unknown','Source error discards context');$GLOBALS['sa_context_fail']=false;
 $GLOBALS['sa_context_catalog']['periods'][11]['timezone']='Invalid/Zone';$r=hr($url,'nb','details');
 hc($r['context']['type']==='unknown'&&$r['facts']===[]&&$r['actions']===[]&&!array_intersect_key($r,array_flip(['source','headline','status','answer_title'])),'Partial source failure must discard all subject metadata');
 $GLOBALS['sa_context_catalog']['periods'][11]=$period;
 $GLOBALS['sa_context_catalog']['groups'][0]['registration_url']='https://www.letsreg.com/no/register/replaced';hc(hr($url,'nb','registration')['actions'][0]['url']!==$group['registration_url'],'Action revalidates changed destination');$GLOBALS['sa_context_catalog']['groups'][0]=$group;
 $events=[];foreach(['nb','en','es']as$lang){$event=tribe_events()->set_args(['title'=>'Help concert '.$lang,'status'=>'publish','start_date'=>$start->format('Y-m-d H:i:s'),'end_date'=>$end->format('Y-m-d H:i:s'),'timezone'=>'Europe/Oslo'])->create();$created[]=$event->ID;update_post_meta($event->ID,'_sa_lang',$lang);$events[$lang]=$event->ID;
  $r=hr(get_permalink($event->ID),$lang);hc($r['context']['type']==='event'&&count($r['actions'])===3,'Concrete TEC event menu '.$lang);$samples[$lang]['event']=$r;
  $q=['nb'=>'Hvor er denne konserten?','en'=>'Where is this concert?','es'=>'¿Dónde es este concierto?'][$lang];$r=hq($q,get_permalink($event->ID),$lang)->get_data();hc($r['context']['reference']['occurrence_id']===$event->ID&&empty($r['context_override']),'Question uses concrete event '.$lang);$samples[$lang]['eventDetails']=$r;
 }
 $r=hq('¿Dónde se celebra este concierto?',get_permalink($events['es']),'es')->get_data();hc(($r['context']['reference']['occurrence_id']??0)===$events['es']&&empty($r['context_override']),'Spanish place question does not search for a grammatical word');
 $r=hq('Hvor er Help concert nb konserten?',$urls['nb'])->get_data();hc(($r['context']['reference']['occurrence_id']??0)===$events['nb']&&$r['context_override'],'Explicit concert uses its own current occurrence');
 foreach(['nb','en','es']as$lang){
  $id=$events[$lang];$rule=['page_id'=>$id,'type'=>'event','occurrence_id'=>$id,'faq_id'=>$pages[$lang]['follow'],'rhythm'=>'salsa/clave/0123456789abcdef'];$settings['context_rules'][]=$rule;update_option(OPTION,$settings);
  $r=hr(get_permalink($id),$lang);hc(count($r['actions'])===3&&$r['actions'][1]['faqId']===$pages[$lang]['follow']&&$r['actions'][2]['view']==='rhythm','Event overview includes both editorial links '.$lang);
  $r=hr(get_permalink($id),$lang,'details');hc(count($r['actions'])===3&&isset($r['actions'][0]['url'])&&$r['actions'][1]['faqId']===$pages[$lang]['follow'],'Event details retain ticket destination and editorial links '.$lang);
  $settings['context_rules'][array_key_last($settings['context_rules'])]['rhythm']='';update_option(OPTION,$settings);$r=hr(get_permalink($id),$lang);hc(count($r['actions'])===3&&$r['actions'][2]['faqId']===$pages[$lang]['follow'],'One event follow-up replaces generic calendar shortcut '.$lang);
  array_pop($settings['context_rules']);update_option(OPTION,$settings);
 }
 $id=$events['nb'];update_post_meta($id,'_tribe_events_status','canceled');clean_post_cache($id);$r=hr(get_permalink($id));hc(count($r['actions'])===2&&$r['message']==='Avlyst','Cancelled event has no invitation');
 delete_post_meta($id,'_tribe_events_status');tribe_events()->where('id',$id)->set_args(['start_date'=>'2020-01-01 18:00:00','end_date'=>'2020-01-01 19:00:00'])->save();$r=hr(get_permalink($id));hc(count($r['actions'])===2&&isset($r['message']),'Expired event has no invitation');
 wp_update_post(['ID'=>$events['en'],'post_status'=>'draft']);hc(hr(get_permalink($events['en']),'en')['actions']===[],'Unpublished occurrence disappears');
 wp_update_post(['ID'=>$pages['nb']['follow'],'post_status'=>'draft']);hc(!array_filter(hr(get_permalink($pages['nb']['article']))['actions'],fn($a)=>isset($a['faqId'])),'Unpublished editorial follow-up disappears');
 update_option(BEAT_CATALOG,['updated_at'=>time()-8*DAY_IN_SECONDS,'machines'=>[]]);hc(help_rhythm('salsa/clave/0123456789abcdef')===null,'Unavailable rhythm never substituted');
 $settings['memberships'][0]['until']=now()->format('Y-m-d');update_option(OPTION,$settings);hc(!str_contains(json_encode(hr(get_permalink($pages['nb']['membership']),'nb','membership')),'2027'),'Expired membership year disappears');
 $r=ha(['url'=>$url,'lang'=>'nb']);hc($r->get_status()===200&&str_contains($r->get_headers()['Cache-Control'],'no-store'),'Public help no-store');hc(ha(['url'=>$url,'lang'=>'nb','reference'=>['group_id'=>202]])->get_status()===400,'Forged reference rejected');
 hc(ha(['url'=>'https://outside.invalid/','lang'=>'nb'])->get_data()['context']['type']==='unknown','Foreign URL never fetched');
 $r=ha(['query'=>'Når starter dette kurset?','context_url'=>$url,'scope'=>'all','lang'=>'nb'],'ask');hc($r->get_status()===200&&$r->get_data()['type']==='contextual','Ask POST uses validated URL');
 $r=ha(['query'=>'Når starter dette kurset?','context_url'=>$url,'scope'=>'faq','lang'=>'nb'],'ask');hc($r->get_data()['type']!=='contextual','Explicit FAQ scope ignores page');
 $settings['context_rules'][]=['page_id'=>$pages['nb']['courses'],'type'=>'exclude'];update_option(OPTION,$settings);hc(hr($url)['actions']===[],'Explicit exclusion offers general help');
 foreach(['nb','en','es']as$lang){$samples[$lang]['home']=hr(home_url('/'),$lang);$samples[$lang]['unknown']=hr(home_url('/missing'),$lang);}
 $clean=validate_context_rules([['page_id'=>$pages['nb']['article'],'type'=>'article','faq_id'=>$pages['nb']['follow'],'rhythm'=>'salsa/clave/0123456789abcdef']]);hc($clean[0]['faq_id']===$pages['nb']['follow'],'Editorial mapping preserved');
 foreach(['home','courses','membership','exclude']as$type){
  $clean=validate_context_rules([['page_id'=>$pages['nb']['article'],'type'=>$type,'faq_id'=>'invalid hidden value','rhythm'=>'invalid hidden value','period_id'=>11,'group_id'=>101,'occurrence_id'=>321]])[0];
  hc($clean['faq_id']===0&&$clean['rhythm']===''&&$clean['period_id']===0&&$clean['occurrence_id']===0,'Irrelevant fields cannot persist or block save for '.$type);
 }
 $report=['passed'=>true,'checks'=>$n,'wp'=>get_bloginfo('version'),'tec'=>Tribe__Events__Main::VERSION,'notes'=>['Actual WordPress and TEC. RegiNor/WPML fixture contracts; real commercial integrations remain staging checks.']];
 @mkdir(getcwd().'/verification/context-help',0777,true);file_put_contents(getcwd().'/verification/context-help/php.json',wp_json_encode($report,JSON_PRETTY_PRINT));file_put_contents(getcwd().'/verification/context-help/samples.json',wp_json_encode($samples,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo wp_json_encode($report),"\n";
}finally{update_option(OPTION,$old);if($beat===false)delete_option(BEAT_CATALOG);else update_option(BEAT_CATALOG,$beat);foreach($created as$id)wp_delete_post($id,true);$GLOBALS['sa_language']='nb';}
