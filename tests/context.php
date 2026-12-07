<?php
/** Run through wp-load.php in the disposable local phase-B installation. */
use function SalsaNor\Assistant\{resolve_page_context,with_site_language,options,context_home,context_permalink,context_url,context_public_post,context_general,validate_context_rules,sanitize_settings,context_event_record,now};
use const SalsaNor\Assistant\{OPTION,REST};
if(!defined('ABSPATH') || wp_get_environment_type()!=='local' || !str_contains(ABSPATH,'salsanor-phase-b-wp')) throw new RuntimeException('Isolated fixture required');
if(class_exists('RegiNor\\Lite\\Frontend\\Catalog')) throw new RuntimeException('Do not replace installed RegiNor');
require __DIR__.'/context-fixture.php';
require_once ABSPATH.'wp-admin/includes/template.php';
$n=0;$created=[];$old=options();$front=get_option('show_on_front');$frontId=get_option('page_on_front');$errors=[];
function cx(bool $ok,string $why):void {global $n;$n++;if(!$ok)throw new RuntimeException($why);}
function context_read(string $url,string $lang='nb',?array $rules=null):array {return with_site_language($lang,static fn()=>resolve_page_context($url,$lang,$lang,$rules));}
function context_api(array $body,string $route='context',string $method='POST'):WP_REST_Response {$r=new WP_REST_Request($method,'/'.REST.'/'.$route);$r->set_header('content-type','application/json');$r->set_body(wp_json_encode($body));return rest_do_request($r);}
$translations=[];
$oldTranslationFilter=$GLOBALS['wp_filter']['wpml_object_id']??null;remove_all_filters('wpml_object_id');
$translate=static function($id,$type,$fallback,$lang)use(&$translations){return $translations[$id][$lang]??($fallback?$id:0);};
add_filter('wpml_object_id',$translate,99,4);
$error=static function($e)use(&$errors){$errors[]=$e->getMessage();};add_action('salsanor_assistent_context_error',$error);
try {
    $settings=$old;$settings['context_rules']=[];$settings['enabled']=true;
    foreach(['nb','en','es'] as $lang) foreach(['home'=>'page','courses'=>'page','membership'=>'page','unknown'=>'page','faq'=>'avada_faq','article'=>'post'] as $kind=>$type){
        $id=wp_insert_post(['post_type'=>$type,'post_status'=>'publish','post_title'=>"Context $kind $lang",'post_name'=>"context-$kind-$lang",'post_content'=>'Never serialize this private-looking raw text: synthetic@example.org']);
        update_post_meta($id,'_sa_lang',$lang);$created[]=$id;$GLOBALS['sa_context_pages'][$lang][$kind]=$id;
        if(in_array($kind,['courses','membership']))$settings['pages'][$kind][$lang]=$id;
    }
    foreach(['home','courses','membership','unknown','faq','article'] as $kind)foreach(['nb','en','es']as$lang){$id=$GLOBALS['sa_context_pages'][$lang][$kind];foreach(['nb','en','es']as$target)$translations[$id][$target]=$GLOBALS['sa_context_pages'][$target][$kind];}
    update_option(OPTION,$settings);
    $time=now()->getTimestamp();$GLOBALS['sa_context_catalog']=['now'=>$time,'expires_at'=>$time+60,'periods'=>[11=>['id'=>11,'title'=>'Vår'],22=>['id'=>22,'title'=>'Vår']],'groups'=>[
        ['id'=>101,'period_id'=>11,'title'=>'Salsa','status'=>'available'],['id'=>202,'period_id'=>22,'title'=>'Salsa','status'=>'available'],['id'=>303,'period_id'=>11,'title'=>'Salsa','status'=>'hidden']]];
    foreach(['nb','en','es'] as $lang){
        $pages=$GLOBALS['sa_context_pages'][$lang];
        foreach(['courses','membership','unknown','faq','article']as$kind){
            $r=context_read(get_permalink($pages[$kind]),$lang);cx($r['type']===$kind,"$lang $kind: ".json_encode($r));cx($r['language']===$lang,'Requested language');
            cx(!str_contains(json_encode($r),'synthetic@example.org'),'Never raw page content');
        }
        $url=add_query_arg(['rnl_period'=>22,'rnl_course'=>202],get_permalink($pages['courses']));$r=context_read($url,$lang);
        cx($r['type']==='course'&&$r['reference']['group_id']===202&&$r['reference']['period_id']===22,'Identical titles resolved by period/group');cx($r['expires_at']===$time+60,'Catalog expiration propagated');
        foreach(['rnl_period'=>11,'rnl_course'=>999]as$key=>$value)cx(context_read(add_query_arg($key,$value,$url),$lang)['type']==='unknown','Wrong pair or missing course');
        cx(context_read(add_query_arg('rnl_course',303,get_permalink($pages['courses'])),$lang)['type']==='unknown','Hidden course');
        cx(context_read(add_query_arg('rnl_course',202,get_permalink($pages['article'])),$lang)['type']==='unknown','Course IDs cannot reclassify arbitrary article');
        cx(context_read(RegiNor\Lite\Frontend\PublicRoutes::url(22,202,$lang),$lang)['reference']['group_id']===202,'Verified translated pretty route');
        cx(context_read(RegiNor\Lite\Frontend\PublicRoutes::url(11,null,$lang),$lang)['type']==='courses','Period overview');
        cx(context_read(RegiNor\Lite\Frontend\PublicRoutes::url(0,null,$lang),$lang)['type']==='courses','Provider index');
        $rules=[['page_id'=>$pages['unknown'],'type'=>'course','period_id'=>22,'group_id'=>202,'occurrence_id'=>0]];
        cx(context_read(get_permalink($pages['unknown']),$lang,$rules)['source']==='override','Explicit mapping');
        $rules[0]['group_id']=101;cx(context_read(get_permalink($pages['unknown']),$lang,$rules)['type']==='unknown','Invalid mapping does not fall through');
        $exclude=[['page_id'=>$pages['courses'],'type'=>'exclude']];
        foreach([get_permalink($pages['courses']),$url,RegiNor\Lite\Frontend\PublicRoutes::url(22,202,$lang),RegiNor\Lite\Frontend\PublicRoutes::url(0,null,$lang)]as$target)cx(context_read($target,$lang,$exclude)['source']==='excluded','Exclusion includes provider routes');
        $id=$pages['article'];$permalink=get_permalink($id);
        foreach(['draft','private','trash']as$status){wp_update_post(['ID'=>$id,'post_status'=>$status]);cx(context_read($permalink,$lang)['type']==='unknown','Non-public status: '.$status);}
        wp_update_post(['ID'=>$id,'post_status'=>'publish','post_password'=>'test']);cx(context_read($permalink,$lang)['type']==='unknown','Password protected');wp_update_post(['ID'=>$id,'post_password'=>'']);
    }
    $nb=$GLOBALS['sa_context_pages']['nb'];$es=$GLOBALS['sa_context_pages']['es'];
    // RegiNor's configured WordPress page and its archive must both work without an assistant mapping.
    $savedSettings=$settings;$settings['pages']['courses']=[];update_option(OPTION,$settings);
    $broken=static fn()=> 'https://unresolvable.invalid/';add_filter('url_to_postid',$broken,PHP_INT_MAX);
    try {foreach(['nb','en','es']as$lang){
        $host=$GLOBALS['sa_context_pages'][$lang]['courses'];
        cx(context_read(get_permalink($host),$lang)['type']==='courses','Provider landing resolved by public ID '.$lang);
        cx(context_read(RegiNor\Lite\Frontend\PublicRoutes::url(0,null,$lang),$lang)['type']==='courses','Provider archive has same overview '.$lang);
    }}finally{remove_filter('url_to_postid',$broken,PHP_INT_MAX);$settings=$savedSettings;update_option(OPTION,$settings);}
    foreach(['courses','course']as$type){
        $rules=[['page_id'=>$nb['courses'],'type'=>$type,'period_id'=>11,'group_id'=>101]];
        $detail=add_query_arg(['rnl_period'=>22,'rnl_course'=>202],get_permalink($nb['courses']));
        cx((context_read($detail,'nb',$rules)['reference']['group_id']??0)===202,'Host mapping cannot replace selected query course '.$type);
        cx((context_read(RegiNor\Lite\Frontend\PublicRoutes::url(22,202,'nb'),'nb',$rules)['reference']['group_id']??0)===202,'Host mapping cannot replace selected pretty course '.$type);
        cx((context_read(RegiNor\Lite\Frontend\PublicRoutes::url(22,null,'nb'),'nb',$rules)['reference']['period_id']??0)===22,'Host mapping cannot replace period '.$type);
    }
    foreach(['sa_context_page_fail','sa_context_routes_fail']as$failure){
        $GLOBALS[$failure]=true;
        try {foreach(['article','faq','membership']as$kind)cx(context_read(get_permalink($nb[$kind]))['type']===$kind,'Unrelated provider failure preserves '.$kind);}
        finally {$GLOBALS[$failure]=false;}
    }
    $rules=[['page_id'=>$nb['unknown'],'type'=>'membership']];cx(context_read(get_permalink($es['unknown']),'es',$rules)['type']==='membership','Translation inherits explicit mapping');
    $broken=static fn()=> 'https://unresolvable.invalid/';add_filter('url_to_postid',$broken,PHP_INT_MAX);
    try {cx(context_read(get_permalink($es['unknown']),'es',$rules)['type']==='membership','Translated canonical mapping survives reverse lookup failure');}
    finally {remove_filter('url_to_postid',$broken,PHP_INT_MAX);}
    $rules[]=['page_id'=>$es['unknown'],'type'=>'exclude'];cx(context_read(get_permalink($es['unknown']),'es',$rules)['type']==='unknown','Explicit translated exclusion wins');
    $settings['pages']['membership']['nb']=$nb['courses'];update_option(OPTION,$settings);cx(context_read(get_permalink($nb['courses']))['type']==='unknown','Ambiguous landing assignments');
    $ambiguous=$settings;$settings['pages']['courses']=[];update_option(OPTION,$settings);cx(context_read(add_query_arg('rnl_course',101,get_permalink($nb['courses'])))['type']==='unknown','Provider course page conflicting with membership cannot resolve a query subject');$settings=$ambiguous;
    $settings['pages']['membership']['nb']=$nb['membership'];update_option(OPTION,$settings);
    $GLOBALS['sa_context_catalog']['groups'][]=$GLOBALS['sa_context_catalog']['groups'][0];cx(context_read(add_query_arg('rnl_course',101,get_permalink($nb['courses'])))['type']==='unknown','Ambiguous catalog identity');array_pop($GLOBALS['sa_context_catalog']['groups']);
    $GLOBALS['sa_context_fail']=true;cx(context_read(add_query_arg('rnl_course',101,get_permalink($nb['courses'])))['type']==='unknown','Source failure clears subject');$GLOBALS['sa_context_fail']=false;
    $GLOBALS['sa_context_catalog']['expires_at']=$time;cx(context_read(add_query_arg('rnl_course',101,get_permalink($nb['courses'])))['type']==='unknown','Expired catalog is not reused');$GLOBALS['sa_context_catalog']['expires_at']=$time+60;
    foreach(['https://outside.example/','http://user:pass@127.0.0.1:9418/','http://127.0.0.1:9418/?s=secret','http://127.0.0.1:9418/?rnl_course[]=101','http://127.0.0.1:9418/?rnl_course=101&rnl_course=202','http://127.0.0.1:9418/?preview=1','http://127.0.0.1:9418/no-such-page/']as$url)cx(context_read($url)['type']==='unknown','Unknown or hostile route: '.$url);
    $article=get_permalink($nb['article']);cx(context_read(add_query_arg(['utm_source'=>'synthetic@example.org','gclid'=>'not-stored'],$article))['type']==='article','Tracking values are discarded');
    $r=context_api(['url'=>$article,'lang'=>'nb']);cx($r->get_status()===200&&$r->get_data()['type']==='article','Public POST');cx(str_contains($r->get_headers()['Cache-Control'],'no-store'),'Context is no-store');
    cx(context_api(['url'=>$article,'lang'=>'nb','reference'=>['post_id'=>$nb['courses']]])->get_status()===400,'Client IDs cannot bypass resolver');
    cx(context_api(['url'=>$article,'lang'=>'nb'],'context','GET')->get_status()===404,'No GET context');
    wp_set_current_user(0);cx(context_api(['url'=>$article,'lang'=>'nb'],'context/preview')->get_status()===401,'Anonymous preview denied');
    cx(context_api(['field'=>'page_id','query'=>'Context'],'context/lookup')->get_status()===401,'Anonymous lookup denied');
    $admin=get_users(['role'=>'administrator','number'=>1])[0];wp_set_current_user($admin->ID);
    cx(context_api(['url'=>$article,'lang'=>'nb','rules'=>[['page_id'=>$nb['article'],'type'=>'exclude']]],'context/preview')->get_data()['source']==='excluded','Authorized unsaved preview');
    cx(options()['context_rules']===[],'Preview never persists settings');
    $lookup=static fn(array $body)=>context_api($body,'context/lookup');
    foreach(['nb','en','es'] as $lang)foreach(['home','courses','membership','unknown','faq','article']as$kind){
        $id=$GLOBALS['sa_context_pages'][$lang][$kind];
        foreach([['query'=>(string)$id],['query'=>"Context $kind $lang"],['id'=>$id]]as$search){
            $response=$lookup(['field'=>'page_id']+$search);$items=$response->get_data()['items'];
            cx(in_array($id,array_column($items,'id'),true),'Picker finds public ID/title across content types and languages');
            cx(!str_contains(json_encode($items),'synthetic@example.org'),'Picker does not expose content');
        }
    }
    $items=$lookup(['field'=>'period_id','query'=>'Vår'])->get_data()['items'];cx(array_column($items,'id')===[11,22],'Same period titles retain IDs');
    $items=$lookup(['field'=>'group_id','query'=>'Salsa','period_id'=>22])->get_data()['items'];cx(array_column($items,'id')===[202]&&$items[0]['period']['id']===22,'Group search constrained by selected period');
    cx($lookup(['field'=>'group_id','id'=>303])->get_data()['items']===[],'Hidden groups never offered');
    cx($lookup(['field'=>'group_id','id'=>202])->get_data()['items'][0]['period']['id']===22,'Group hydration includes period identity');
    foreach(['draft','private','publish']as$status){wp_update_post(['ID'=>$nb['unknown'],'post_status'=>$status,'post_password'=>$status==='publish'?'test':'']);cx($lookup(['field'=>'page_id','id'=>$nb['unknown']])->get_data()['items']===[],'Lookup excludes protected objects');}wp_update_post(['ID'=>$nb['unknown'],'post_status'=>'publish','post_password'=>'']);
    foreach([['field'=>'user_id'],['field'=>'page_id','query'=>str_repeat('x',101)],['field'=>'page_id','id'=>-1]]as$invalid)cx($lookup($invalid)->get_status()===400,'Invalid lookup request rejected');
    $GLOBALS['sa_context_fail']=true;cx($lookup(['field'=>'period_id'])->get_status()===503,'Missing catalog reports lookup failure');$GLOBALS['sa_context_fail']=false;
    for($i=0;$i<23;$i++){$id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Picker pagination '.$i]);$created[]=$id;}
    $r=$lookup(['field'=>'page_id','query'=>'Picker pagination']);cx(count($r->get_data()['items'])===20&&$r->get_data()['more'],'Bounded choices signal refinement');
    $next=$lookup(['field'=>'page_id','query'=>'Picker pagination','page'=>2])->get_data();cx(count($next['items'])===3&&!$next['more']&&!array_intersect(array_column($r->get_data()['items'],'id'),array_column($next['items'],'id')),'Every matching object remains reachable beyond the first 20');
    cx($lookup(['field'=>'page_id','id'=>$id])->get_data()['items'][0]['id']===$id,'Saved ID beyond first result window resolves');
    $pageIds=array_merge(array_column($r->get_data()['items'],'id'),array_column($next['items'],'id'));foreach($pageIds as$pid)wp_update_post(['ID'=>$pid,'post_title'=>$nb['article'].' repeated title']);
    $first=$lookup(['field'=>'page_id','query'=>(string)$nb['article']])->get_data();$second=$lookup(['field'=>'page_id','query'=>(string)$nb['article'],'page'=>2])->get_data();
    cx($first['items'][0]['id']===$nb['article']&&count($second['items'])===4&&!array_intersect(array_column($first['items'],'id'),array_column($second['items'],'id')),'Exact ID priority does not skip or repeat named matches across pages');
    $originalGroups=$GLOBALS['sa_context_catalog']['groups'];for($i=0;$i<23;$i++)$GLOBALS['sa_context_catalog']['groups'][]=['id'=>400+$i,'period_id'=>22,'title'=>'Repeated class','status'=>'available'];
    $first=$lookup(['field'=>'group_id','query'=>'Repeated class','period_id'=>22])->get_data();$second=$lookup(['field'=>'group_id','query'=>'Repeated class','period_id'=>22,'page'=>2])->get_data();
    cx(count($first['items'])===20&&count($second['items'])===3&&!array_intersect(array_column($first['items'],'id'),array_column($second['items'],'id')),'Identical groups paginate with stable IDs');$GLOBALS['sa_context_catalog']['groups']=$originalGroups;
    $invalid=sanitize_settings(['_section'=>'context','context_rules'=>[['page_id'=>$nb['unknown'],'type'=>'course','period_id'=>11,'group_id'=>'-1']]]);cx($invalid['context_rules']===[],'Invalid configuration preserves old value');
    $valid=validate_context_rules([['page_id'=>$nb['unknown'],'type'=>'course','period_id'=>'11','group_id'=>'101']]);cx($valid[0]['group_id']===101,'IDs normalized');
    try{validate_context_rules([$valid[0],$valid[0]]);cx(false,'Duplicate rules rejected');}catch(InvalidArgumentException){cx(true,'Duplicate rules rejected');}
    // Real TEC adapter and query arguments: set_args configures writes, not reads.
    $events=get_posts(['post_type'=>'tribe_events','numberposts'=>20,'post_status'=>'publish']);$found=0;$queries=[];
    $capture=static function($args)use(&$queries){$queries[]=$args;return$args;};add_filter('tribe_repository_events_query_args',$capture);
    foreach($events as $event){if($event->post_password||get_post_meta($event->ID,'_EventHideFromUpcoming',true))continue;$r=context_read(get_permalink($event->ID));if($r['type']==='event'){cx($r['reference']['event_id']===$event->ID,'Actual TEC event identity');cx(str_starts_with($r['reference']['occurrence_key'],$event->ID.':'),'Occurrence key includes time');$found++;}}
    remove_filter('tribe_repository_events_query_args',$capture);cx($found>=2,'At least two real TEC events');cx((bool)array_filter($queries,static fn($q)=>isset($q['name'],$q['lang'])&&array_key_exists('hide_subsequent_recurrences',$q)&&$q['hide_subsequent_recurrences']===false),'Read filters applied to actual TEC query');
    foreach($events as $event){if($event->post_password||get_post_meta($event->ID,'_EventHideFromUpcoming',true))continue;foreach([['query'=>$event->post_title],['id'=>$event->ID]]as$search){$items=$lookup(['field'=>'occurrence_id']+$search)->get_data()['items'];cx(in_array($event->ID,array_column($items,'id'),true),'TEC choices by title and ID');cx((bool)preg_match('/[0-9]{4}-[0-9]{2}-[0-9]{2}/',$items[0]['description']??''),'TEC choices include date');}}
    for($i=1;$i<=23;$i++){$fixture=tribe_events()->set_args(['title'=>'Picker recurring title','status'=>'publish','start_date'=>sprintf('2027-02-%02d 18:00:00',$i),'end_date'=>sprintf('2027-02-%02d 20:00:00',$i),'timezone'=>'Europe/Oslo'])->create();$created[]=$fixture->ID;}
    $first=$lookup(['field'=>'occurrence_id','query'=>'Picker recurring title'])->get_data();$second=$lookup(['field'=>'occurrence_id','query'=>'Picker recurring title','page'=>2])->get_data();
    cx(count($first['items'])===20&&count($second['items'])===3&&!$second['more']&&!array_intersect(array_column($first['items'],'id'),array_column($second['items'],'id')),'Actual TEC repository reaches later dates with identical names');
    // Decorated Pro virtual occurrences: separate keys even with one parent/title.
    $parent=$events[0];$event=tribe_get_event($parent->ID);$virtual=clone$event;$virtual->ID=90000001;$virtual->dates=(object)['start'=>new DateTimeImmutable('2027-01-12T18:00:00+01:00'),'end'=>new DateTimeImmutable('2027-01-12T20:00:00+01:00')];
    $normalize=static fn($id)=>$id===90000001?$parent->ID:$id;add_filter('tec_events_custom_tables_v1_normalize_occurrence_id',$normalize);
    $r=context_event_record($virtual,'nb','nb');cx($r['type']==='event'&&$r['reference']['occurrence_id']===90000001&&$r['reference']['event_id']===$parent->ID,'Virtual occurrence preserves both IDs');
    $datedUrl=home_url('/review-occurrence/2027-01-12/');$virtual->permalink=$datedUrl;
    $parseDated=static fn($vars,$extra,$url)=>$url===$datedUrl?['post_type'=>'tribe_events','name'=>$parent->post_name]:$vars;
    $formatDated=static fn($formatted,$id)=>(int)$id===$parent->ID?$virtual:$formatted;
    add_filter('tribe_rewrite_pre_parse_query_vars',$parseDated,99,3);add_filter('tribe_repository_events_format_item',$formatDated,99,2);
    try {
        $mapped=[['page_id'=>$parent->ID,'type'=>'event','occurrence_id'=>$events[1]->ID]];
        $dated=context_read($datedUrl,'nb',$mapped);cx(($dated['reference']['occurrence_id']??0)===90000001,'A parent mapping cannot replace the occurrence identified by its dated URL');
        $mapped[0]['type']='exclude';cx(context_read($datedUrl,'nb',$mapped)['source']==='excluded','Series exclusion still covers a concrete occurrence');
    }finally{remove_filter('tribe_rewrite_pre_parse_query_vars',$parseDated,99);remove_filter('tribe_repository_events_format_item',$formatDated,99);}
    $oldKey=$r['reference']['occurrence_key'];$virtual->dates->start=new DateTimeImmutable('2027-01-19T18:00:00+01:00');$virtual->dates->end=new DateTimeImmutable('2027-01-19T20:00:00+01:00');cx(context_event_record($virtual,'nb','nb')['reference']['occurrence_key']!==$oldKey,'Moved occurrence changes identity key');remove_filter('tec_events_custom_tables_v1_normalize_occurrence_id',$normalize);
    // WordPress really resolves these translated slugs; WPML domain/language hooks are fixtures.
    $permalinks=get_option('permalink_structure');$faqRewrite=get_post_type_object('avada_faq')->rewrite;
    $domain=static function($url){$lang=apply_filters('wpml_current_language',null);return preg_replace('~^https?://[^/]+~','https://'.$lang.'.context.test',$url);};
    $translatedFront=static fn($id)=>$translations[$id][apply_filters('wpml_current_language',null)]??$id;
    try {
        global $wp_rewrite;$wp_rewrite->set_permalink_structure('/%postname%/');
        get_post_type_object('avada_faq')->rewrite=['slug'=>'faq','with_front'=>false,'feeds'=>false,'pages'=>true,'ep_mask'=>EP_PERMALINK];get_post_type_object('avada_faq')->add_rewrite_rules();flush_rewrite_rules(false);
        add_filter('home_url',$domain,99);add_filter('option_page_on_front',$translatedFront);
        foreach(['nb','en','es']as$lang){
            update_option('show_on_front','posts');cx(context_read('https://'.$lang.'.context.test/',$lang)['type']==='home','Blog home on language domain');
            update_option('show_on_front','page');update_option('page_on_front',$nb['home']);
            $r=context_read('https://'.$lang.'.context.test/',$lang);cx($r['type']==='home'&&$r['page']['id']===$GLOBALS['sa_context_pages'][$lang]['home'],'Translated static front page');
            foreach(['article','faq','courses','membership']as$kind){
                $id=$GLOBALS['sa_context_pages'][$lang][$kind];$url=with_site_language($lang,static fn()=>context_permalink($id,$lang));
                cx(str_contains($url,'context-'.$kind.'-'.$lang),'Translated WordPress slug');
                cx(context_read($url,$lang)['type']===$kind,'Language domain and slug: '.$url);
                $wrong=preg_replace('~https://[^/]+~','https://wrong.context.test',$url);cx(context_read($wrong,$lang)['type']==='unknown','Foreign language domain rejected');
            }
            $url=RegiNor\Lite\Frontend\PublicRoutes::url(22,202,$lang);
            // Provider URL generation is performed in the same switched site language as in production.
            $url=with_site_language($lang,static fn()=>RegiNor\Lite\Frontend\PublicRoutes::url(22,202,$lang));
            cx(context_read($url,$lang)['type']==='course','Provider route on language domain');
        }
    } finally {remove_filter('home_url',$domain,99);remove_filter('option_page_on_front',$translatedFront);get_post_type_object('avada_faq')->rewrite=$faqRewrite;$wp_rewrite->set_permalink_structure($permalinks);flush_rewrite_rules(false);update_option('show_on_front',$front);update_option('page_on_front',$frontId);}
    wp_delete_post($nb['article'],true);cx(context_read($article)['type']==='unknown','Deleted post never reused');
    $report=['passed'=>true,'checks'=>$n,'wp'=>get_bloginfo('version'),'tec'=>Tribe__Events__Main::VERSION,'notes'=>['Isolated WordPress and actual TEC; synthetic RegiNor/WPML contracts and decorated Pro occurrence objects. Real WPML/TEC Pro staging remains open.']];
    @mkdir(getcwd().'/verification/context',0777,true);file_put_contents(getcwd().'/verification/context/php.json',wp_json_encode($report,JSON_PRETTY_PRINT));echo wp_json_encode($report),"\n";
} finally {update_option(OPTION,$old);update_option('show_on_front',$front);update_option('page_on_front',$frontId);foreach($created as$id)wp_delete_post($id,true);remove_filter('wpml_object_id',$translate,99);if($oldTranslationFilter)$GLOBALS['wp_filter']['wpml_object_id']=$oldTranslationFilter;remove_action('salsanor_assistent_context_error',$error);}
