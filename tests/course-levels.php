<?php
require_once '/tmp/salsanor-phase-b-wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
use function SalsaNor\Assistant\{course_level_inventory,course_level_facts,sanitize_settings,options,with_site_language,context_help,level_text};
use const SalsaNor\Assistant\{OPTION,LEVEL_TEXT_LIMIT,REST};
if(wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp'))throw new RuntimeException('Disposable fixture required');
$state=json_decode(file_get_contents('/tmp/sa-course-levels-state.json'),true);$old=options();$savedUser=get_current_user_id();$source=get_option('_sa_levels_fixture');$n=0;
function lc($test,$message){global$n;$n++;if(!$test)throw new RuntimeException($message);}
$admin=get_users(['role'=>'administrator','number'=>1])[0];wp_set_current_user($admin->ID);
$id=$state['levels']['beginner'];$same=$state['levels']['same-name'];$unused=$state['levels']['unused'];
$fields=['description'=>'','expectations'=>''];$row=array_fill_keys(['nb','en','es'],$fields);
$row['nb']=['description'=>'En rolig innføring.','expectations'=>'Ingen forkunnskaper.'];$row['en']['description']='A gentle introduction.';$row['es']['description']='Una introducción tranquila.';
$input=['_section'=>'levels','_levels_complete'=>'1','course_levels'=>[$id=>$row]];
try {
    // WordPress validates twice when update_option creates the option for the first time.
    SalsaNor\Assistant\register_settings();
    try {
        delete_option(OPTION);update_option(OPTION,$input);
        lc((get_option(OPTION)['course_levels'][$id]??null)===$row,'First settings save survives native WordPress double sanitization');
    } finally {remove_filter('sanitize_option_'.OPTION,'SalsaNor\\Assistant\\sanitize_settings');update_option(OPTION,$old);}
    $inventory=course_level_inventory();lc(count($inventory['levels'])===3,'All levels including unused fetched');
    lc(count($inventory['levels'][$id]['variants']['nb'])===2,'Distinct prerequisites aggregated, never merged');
    lc($inventory['levels'][$id]['names']['es']==='Principiante','RegiNor localized level names');
    lc(isset($inventory['levels'][$same]),'Same label retains separate ID');
    $clean=sanitize_settings($input);lc($clean['course_levels'][$id]===$row,'All three language overrides saved');
    lc($clean['pages']===$old['pages']&&$clean['context_rules']===$old['context_rules'],'Other tabs unchanged');update_option(OPTION,$clean);
    foreach(['nb','en','es']as$lang){
        $url=add_query_arg(['rnl_period'=>11,'rnl_course'=>101],get_permalink($state['pages'][$lang]));
        $r=with_site_language($lang,fn()=>context_help($url,$lang,$lang,'level'));
        lc($r['facts'][0]['value']===$row[$lang]['description'],'Localized override '.$lang);
        lc($r['facts'][1]['value']===($row[$lang]['expectations']?:$source['catalog']['groups'][0]['prerequisites'][$lang]),'Course-specific fallback '.$lang);
        lc($r['actions'][0]['primary']&&$r['actions'][0]['url']===$source['catalog']['groups'][0]['registration_url'],'CTA retained '.$lang);
        $request=new WP_REST_Request('POST','/'.REST.'/context/help');$request->set_header('content-type','application/json');$request->set_body(wp_json_encode(['url'=>$url,'lang'=>$lang,'intent'=>'level']));
        wp_set_current_user(0);$response=rest_do_request($request);lc($response->get_data()['facts'][0]['value']===$row[$lang]['description']&&str_contains($response->get_headers()['Cache-Control'],'no-store'),'Guest endpoint no-store '.$lang);wp_set_current_user($admin->ID);
    }
    $groups=with_site_language('nb',fn()=>(new RegiNor\Lite\Frontend\Catalog(null))->read()['groups']);
    lc(course_level_facts($groups[2],'nb')[0]['value']===$groups[2]['level_help'],'Same-name level cannot inherit wrong override');
    $unassigned=$groups[0];$unassigned['level_id']=0;lc(course_level_facts($unassigned,'nb')[0]['value']===$unassigned['level_help'],'Unassigned level never uses override');
    $empty=$fields; $clear=$input;$clear['course_levels'][$id]=array_fill_keys(['nb','en','es'],$empty);
    update_option(OPTION,sanitize_settings($clear));lc(!isset(options()['course_levels'][$id]),'Clearing all fields restores source');
    lc(course_level_facts($groups[1],'nb')[1]['value']===$groups[1]['level'],'Actual Rueda prerequisites preserved');
    update_option(OPTION,$clean);
    $invalids=[];$bad=$input;unset($bad['_levels_complete']);$invalids[]=$bad;
    $bad=$input;unset($bad['course_levels'][$id]['en']['expectations']);$invalids[]=$bad;
    $bad=$input;$bad['course_levels'][$id]['nb']['description']=str_repeat('x',LEVEL_TEXT_LIMIT+1);$invalids[]=$bad;
    $bad=$input;$bad['course_levels'][9999999]=$row;$invalids[]=$bad;
    $bad=$input;$bad['course_levels'][$id]['nb']['description']=[];$invalids[]=$bad;
    foreach($invalids as$i=>$bad)lc(sanitize_settings($bad)['course_levels']===$clean['course_levels'],'Malformed or incomplete input keeps previous '.$i);
    $changed=$input;$changed['course_levels'][$id]['nb']['description']='Oppdatert beskrivelse.';
    $changed['course_levels'][$unused]=array_fill_keys(['nb','en','es'],$fields);wp_trash_post($unused);
    try {lc(sanitize_settings($changed)['course_levels'][$id]['nb']['description']==='Oppdatert beskrivelse.','An untouched blank level deleted after form load must not block other edits');}
    finally {wp_untrash_post($unused);}
    wp_set_current_user(0);lc(course_level_inventory()['levels']===[],'Guest cannot list admin level inventory');lc(sanitize_settings($input)['course_levels']===$clean['course_levels'],'Guest cannot change descriptions');wp_set_current_user($admin->ID);
    $failed=$source;$failed['fail']=true;update_option('_sa_levels_fixture',$failed);lc(course_level_inventory()['unavailable'],'Source failure shown in admin');lc(sanitize_settings($input)['course_levels']===$clean['course_levels'],'Catalog outage keeps edited descriptions');
    $url=add_query_arg(['rnl_period'=>11,'rnl_course'=>101],get_permalink($state['pages']['nb']));lc(context_help($url,'nb','nb','level')['facts']===[],'Source failure never exposes saved level alone');
    update_option('_sa_levels_fixture',$source);wp_trash_post($id);lc(!isset(course_level_inventory()['levels'][$id]),'Removed source level disappears from current inventory');
    lc(sanitize_settings($input)['course_levels'][$id]===$row,'Unavailable saved level survives editing');
    wp_untrash_post($id);
    lc(course_level_facts(['level_help'=>'','level'=>'','level_id'=>0],'nb')===[],'Missing descriptions do not invent expectations');
    lc(level_text('<p>One</p><p>Two &amp; three</p><script>bad()</script>')==='One Two & three','Plain text preserves separation and strips scripts');
    lc(mb_strlen(level_text(str_repeat('A word ',400)))<=1200,'Long source answer stays bounded');
    $dupe=['level_help'=>'Same text','level'=>'Same text'];lc(count(course_level_facts($dupe,'nb'))===1,'Duplicate source prose shown once');
    $report=['passed'=>true,'checks'=>$n,'limitations'=>['Actual WordPress; RegiNor repository/catalog and WPML contracts are fixtures.']];
    @mkdir(dirname(__DIR__,2).'/verification/course-levels',0777,true);file_put_contents(dirname(__DIR__,2).'/verification/course-levels/php.json',json_encode($report,JSON_PRETTY_PRINT));echo json_encode($report);
} finally {update_option(OPTION,$old);update_option('_sa_levels_fixture',$source);wp_set_current_user($savedUser);}
