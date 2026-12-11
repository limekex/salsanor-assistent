<?php
/** Disposable WordPress/TEC integration plus deterministic selector checks. No production writes. */
require_once '/tmp/salsanor-phase-b-wp/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/template.php';
use function SalsaNor\Assistant\{options,now,validate_invitations,invitation_defaults,invitation_time,select_invitation,invitation_preview,sanitize_settings,with_site_language,register_settings};
use const SalsaNor\Assistant\{OPTION,REST};
if (wp_get_environment_type() !== 'local' || !str_contains(ABSPATH, 'salsanor-phase-b-wp') || class_exists('RegiNor\\Lite\\Frontend\\Catalog')) throw new RuntimeException('Disposable fixture required');
require __DIR__ . '/context-fixture.php';
$old = get_option(OPTION); $created = []; $checks = [];
$check = static function ($passed, $name) use (&$checks): void { if (!$passed) throw new RuntimeException($name); $checks[] = $name; };
$reject = static function ($input, $name) use ($check): void { try { validate_invitations($input); } catch (InvalidArgumentException) { $check(true, $name); return; } $check(false, $name); };
$set = static function ($settings): void { remove_filter('sanitize_option_' . OPTION, 'SalsaNor\\Assistant\\sanitize_settings'); update_option(OPTION, $settings); register_settings(); };
$row = ['id'=>'test-help','enabled'=>true,'type'=>'help','lang'=>'nb','target_type'=>'article','target_page_id'=>0,'text'=>'Vil du ha hjelp?','action_label'=>'Vis hjelp','priority'=>50,'from'=>'2026-12-01T00:00','until'=>'2027-02-01T00:00'];
$raw = array_replace(invitation_defaults(), ['enabled'=>true,'pilot_pages'=>[101],'messages'=>[$row]]);
$config = validate_invitations($raw); $clock = new DateTimeImmutable('2026-12-11T12:00:00+01:00');
$context = ['type'=>'article','language'=>'nb','site_language'=>'nb','page'=>['id'=>101], 'expires_at'=>$clock->getTimestamp()+300];
$source = static fn () => ['expires_at'=>$clock->getTimestamp()+60,'action'=>['kind'=>'help']];
try {
    $check(invitation_defaults()['enabled'] === false && invitation_defaults()['delay_seconds'] === 45 && invitation_defaults()['max_per_session'] === 1, 'Off, 45 seconds and one per session by default');
    $check(validate_invitations(array_replace($raw,['delay_seconds'=>10,'bubble_height_percent'=>80]))['delay_seconds']===10, 'Accept ten-second delay and adjustable bubble height');
    $legacy=$raw; unset($legacy['bubble_height_percent']);
    $check(validate_invitations($legacy)['bubble_height_percent']===60, 'Existing settings default to a bubble slightly above the figure midpoint');
    foreach ([['delay_seconds',0],['bubble_height_percent',-1],['bubble_height_percent',101],['bubble_height_percent',1.5],['delay_seconds',3601],['delay_seconds',true],['max_per_session',0],['max_per_session',4],['enabled','true'],['pilot_pages',[]],['pilot_pages',[['bad']]],['messages',str_repeat('x',20)],['unknown','value']] as [$key,$value]) $reject(array_replace($raw,[$key=>$value]), 'Reject settings '.$key.' '.json_encode($value));
    foreach ([['type','bogus'],['lang','fr'],['target_type','exclude'],['id',''],['id','bad id'],['priority',101],['priority',-1],['text',''],['text','<b>Hello</b>'],['text',str_repeat('a',241)],['text','In {days} days'],['action_label','{date}'],['from','2026-02-30T10:00'],['from','2026-03-29T02:30'],['from','2026-10-25T02:30'],['until',$row['from']],['from',[]]] as [$key,$value]) $reject(array_replace($raw,['messages'=>[array_replace($row,[$key=>$value])]]), 'Reject message '.$key.' '.json_encode($value));
    $reject(array_replace($raw,['messages'=>[$row,$row]]),'Reject duplicate stable ID');
    $reject(array_replace($raw,['messages'=>[array_replace($row,['target_page_id'=>[]])]]),'Reject malformed optional target ID');
    $check(validate_invitations(array_replace($raw,['pilot_pages'=>['',101,'101']]))['pilot_pages']===[101],'Deduplicate explicit pilot IDs');
    $check(validate_invitations(array_replace($raw,['messages'=>[array_replace($row,['period_id'=>9,'group_id'=>10])]]))['messages'][0]['group_id']===0,'Irrelevant source IDs discarded');
    foreach (['2026-03-29T01:59','2026-03-29T03:00','2026-10-25T01:59','2026-10-25T03:00'] as $time) $check(invitation_time($time)->format('Y-m-d\TH:i')===$time,'Accept real DST boundary '.$time);
    $check(invitation_time('2026-03-29T03:00')->getTimestamp()-invitation_time('2026-03-29T01:59')->getTimestamp()===60,'Spring transition is one real minute');
    $check(invitation_time('2026-10-25T03:00')->getTimestamp()-invitation_time('2026-10-25T01:59')->getTimestamp()===7260,'Autumn transition includes repeated hour');
    $readCount = 0; $read = static function () use (&$readCount,$source) { $readCount++; return $source(); };
    foreach ([['enabled',false,'disabled'], ['pilot_pages',[102],'pilot']] as [$key,$value,$reason]) $check(select_invitation(array_replace($config,[$key=>$value]),$context,'nb',$clock,$read)['reason']===$reason,'Gate '.$reason);
    $check($readCount===0,'No provider reads outside enabled pilot');
    foreach ([['source','excluded'],['type','unknown'],['language','es'],['expires_at',$clock->getTimestamp()]] as [$key,$value]) $check(select_invitation($config,array_replace($context,[$key=>$value]),'nb',$clock,$read)['reason']==='context','Invalid context '.$key);
    foreach ([['2026-11-30T22:59:59Z','scheduled'],['2026-11-30T23:00:00Z','selected'],['2027-01-31T22:59:59Z','selected'],['2027-01-31T23:00:00Z','expired']] as [$at,$expected]) {
        $time = new DateTimeImmutable($at); $ctx = array_replace($context,['expires_at'=>$time->getTimestamp()+300]);
        $answer = select_invitation($config,$ctx,'nb',$time,static fn()=>['expires_at'=>$time->getTimestamp()+60,'action'=>['kind'=>'help']]);
        $check($answer['candidates'][0]['reason']===$expected,'Inclusive/exclusive Oslo interval '.$at);
    }
    $overlap = validate_invitations(array_replace($raw,['messages'=>[array_replace($row,['id'=>'b']),array_replace($row,['id'=>'a'])]]));
    $check(select_invitation($overlap,$context,'nb',$clock,$source)['invitation']['id']==='a','Stable ID breaks equal-priority overlap');
    $overlap['messages'][0]['priority']=100;
    $check(select_invitation($overlap,$context,'nb',$clock,$source)['invitation']['id']==='b','Highest priority wins overlap');
    $failed = select_invitation($overlap,$context,'nb',$clock,static fn($r)=>$r['id']==='b'?null:$source());
    $check($failed['invitation']['id']==='a'&&$failed['candidates'][0]['reason']==='source','Invalid source loses to another explicitly approved message');
    $check(select_invitation($config,$context,'nb',$clock,static function(){throw new RuntimeException('Provider down');})['invitation']===null,'Provider failure produces no message');
    foreach (['nb','en','es'] as $lang) {
        $cfg=$config; $cfg['messages'][0]['lang']=$lang; $ctx=array_replace($context,['language'=>$lang]);
        $check(select_invitation($cfg,$ctx,$lang,$clock,$source)['invitation']['lang']===$lang,'Explicit message language '.$lang);
        if($lang!=='nb')$check(select_invitation($config,$ctx,$lang,$clock,$source)['invitation']===null,'No automatic language fallback '.$lang);
    }
    $activity=array_replace($row,['type'=>'activity','source_type'=>'course','period_id'=>11,'group_id'=>101,'text'=>'Starter {date}, om {days} dager.']);
    $cfg=validate_invitations(array_replace($raw,['messages'=>[$activity]]));
    $clockBeforeMidnight=new DateTimeImmutable('2026-03-28T23:59:30+01:00'); $cfg['messages'][0]['until']='2026-04-01T00:00'; $cfg['messages'][0]['from']='2026-03-01T00:00';
    $result=select_invitation($cfg,array_replace($context,['expires_at'=>$clockBeforeMidnight->getTimestamp()+300]),'nb',$clockBeforeMidnight,static fn()=>['starts_at'=>'2026-03-29T03:30:00+02:00','expires_at'=>$clockBeforeMidnight->getTimestamp()+300,'action'=>['kind'=>'link']]);
    $check(str_contains($result['invitation']['text'],'om 1 dager.') && $result['expires_at'] === (new DateTimeImmutable('2026-03-29T00:00:00+01:00'))->getTimestamp(),'Calendar day count and expiry at Oslo midnight across DST');
    // Actual WordPress, source adapters and REST permission checks.
    $settings=options(); $settings['enabled']=true; $settings['context_rules']=[];
    foreach(['nb','en','es'] as $lang) foreach(['article'=>'post','courses'=>'page','source'=>'page'] as $key=>$type) {
        $id=wp_insert_post(['post_type'=>$type,'post_status'=>'publish','post_title'=>'Invitation '.$key.' '.$lang]); $created[]=$id; update_post_meta($id,'_sa_lang',$lang); $pages[$lang][$key]=$id;
        if($key==='courses')$settings['pages']['courses'][$lang]=$id;
    }
    $GLOBALS['sa_context_pages']=$pages; $set($settings); $originalNow=now();
    $raw['pilot_pages']=[$pages['nb']['article']]; $row['target_page_id']=0; $raw['messages']=[$row];
    $preview=static function($input,$at='2026-12-11T12:00',$lang='nb') use ($pages) {return with_site_language($lang,static fn()=>invitation_preview(validate_invitations($input),get_permalink($pages[$lang]['article']),$lang,$lang,invitation_time($at)));};
    $check($preview($raw)['invitation']['id']==='test-help','Real public WordPress context selects help');
    $check(now()==$originalNow,'Preview clock is restored');
    $settings['context_rules']=[['page_id'=>$pages['nb']['article'],'type'=>'exclude']]; $set($settings);
    $check($preview($raw)['reason']==='context','Explicit page exclusion wins'); $settings['context_rules']=[]; $set($settings);
    $fact=array_replace($row,['type'=>'fact','page_id'=>$pages['nb']['source']]); $raw['messages']=[$fact];
    $check($preview($raw)['invitation']['action']['url']===get_permalink($pages['nb']['source']),'Fact links to validated current page');
    wp_update_post(['ID'=>$pages['nb']['source'],'post_status'=>'draft']); $check($preview($raw)['invitation']===null,'Unpublication removes source on next read');
    wp_update_post(['ID'=>$pages['nb']['source'],'post_status'=>'publish','post_password'=>'protected']); $check($preview($raw)['invitation']===null,'Password protected source rejected');
    wp_update_post(['ID'=>$pages['nb']['source'],'post_password'=>'']);
    $langRaw=$raw; $langRaw['pilot_pages']=[$pages['en']['article']]; $langRaw['messages'][0]['lang']='en';
    $check($preview($langRaw,'2026-12-11T12:00','en')['invitation']===null,'Missing source translation does not expose Norwegian page as English');
    $t=$clock->getTimestamp(); $group=['id'=>101,'period_id'=>11,'title'=>'Salsa','status'=>'available','first'=>'2026-12-20T18:00:00+01:00','last'=>'2027-01-20T19:00:00+01:00'];
    $period=['id'=>11,'title'=>'Vinter','first'=>$group['first'],'last'=>$group['last'],'cancelled'=>false];
    $GLOBALS['sa_context_catalog']=['now'=>$t,'expires_at'=>$t+60,'groups'=>[$group],'periods'=>[11=>$period]];
    $raw['messages']=[$activity]; $check(str_contains($preview($raw)['invitation']['text'],'om 9 dager.'),'RegiNor start drives the calendar countdown');
    $raw['messages'][0]['action_type']='registration';
    $check($preview($raw)['invitation']===null,'Registration invitation needs a public registration URL');
    $GLOBALS['sa_context_catalog']['groups'][0]['registration_url']='https://www.letsreg.com/no/event/public-course';
    $check($preview($raw)['invitation']['action']['kind']==='registration','Open registration uses the current public registration action');
    $registrationRevision=$preview($raw)['invitation']['revision'];
    $GLOBALS['sa_context_catalog']['groups'][0]['registration_url']='https://www.letsreg.com/no/event/changed-course';
    $check($preview($raw)['invitation']['revision']!==$registrationRevision,'Changed registration URL invalidates a previously selected action');
    foreach(['full','closed','waiting','unknown'] as $status){$GLOBALS['sa_context_catalog']['groups'][0]['status']=$status;$check($preview($raw)['invitation']===null,'No immediate registration invitation for '.$status);}
    $GLOBALS['sa_context_catalog']['groups'][0]['status']='available';$raw['messages'][0]['action_type']='source';
    $reject(array_replace($raw,['messages'=>[array_replace($activity,['action_type'=>'arbitrary'])]]),'Reject unsupported action type');
    $GLOBALS['sa_context_catalog']['groups'][0]['editorial_status']='cancelled'; $check($preview($raw)['invitation']===null,'Cancelled course rejected'); unset($GLOBALS['sa_context_catalog']['groups'][0]['editorial_status']);
    $GLOBALS['sa_context_catalog']['periods'][11]['cancelled']=true; $check($preview($raw)['invitation']===null,'Cancelled period rejects course'); $GLOBALS['sa_context_catalog']['periods'][11]['cancelled']=false;
    $GLOBALS['sa_context_fail']=true; $check($preview($raw)['invitation']===null,'Catalog exception fails closed'); unset($GLOBALS['sa_context_fail']);
    $GLOBALS['sa_context_catalog']['expires_at']=$t; $check($preview($raw)['invitation']===null,'Expired catalog rejected'); $GLOBALS['sa_context_catalog']['expires_at']=$t+60;
    $raw['messages'][0]['source_type']='period'; $check(str_contains($preview($raw)['invitation']['action']['url'],'var-11'),'Period action uses actual provider route');
    $event=tribe_events()->set_args(['title'=>'Invitation concert','status'=>'publish','start_date'=>'2026-12-19 18:00:00','end_date'=>'2026-12-19 20:00:00','timezone'=>'Europe/Oslo'])->create(); $created[]=$event->ID; update_post_meta($event->ID,'_sa_lang','nb');
    $raw['messages']=[array_replace($activity,['source_type'=>'event','occurrence_id'=>$event->ID])];
    $check(str_contains($preview($raw)['invitation']['text'],'om 8 dager.'),'Actual TEC date drives message');
    update_post_meta($event->ID,'_tribe_events_status','canceled'); clean_post_cache($event->ID); $check($preview($raw)['invitation']===null,'Cancelled TEC source rejected'); delete_post_meta($event->ID,'_tribe_events_status'); clean_post_cache($event->ID);
    update_post_meta($event->ID,'_tribe_events_status','postponed'); clean_post_cache($event->ID); $check($preview($raw)['invitation']===null,'Postponed event is not advertised with an uncertain date'); delete_post_meta($event->ID,'_tribe_events_status'); clean_post_cache($event->ID);
    wp_update_post(['ID'=>$event->ID,'post_status'=>'draft']); $check($preview($raw)['invitation']===null,'Withdrawn event removes invitation'); wp_update_post(['ID'=>$event->ID,'post_status'=>'publish']);
    $check($preview($raw,'2026-12-19T18:00')['invitation']===null,'Started activity is not advertised as upcoming');
    $raw['messages']=[$row]; $valid=validate_invitations($raw); $settings['invitations']=$valid; $set($settings);
    $clean=sanitize_settings(['_section'=>'invitations','invitations'=>array_replace($raw,['delay_seconds'=>100])]);
    $check($clean['invitations']['delay_seconds']===100 && $clean['pages']===$settings['pages'] && $clean['memberships']===$settings['memberships'],'Section save preserves unrelated settings');
    $clean=sanitize_settings(['_section'=>'invitations','invitations'=>array_replace($raw,['messages'=>[array_replace($row,['from'=>'bad'])]])]);
    $check($clean['invitations']===$valid,'Invalid section preserves prior config atomically');
    $clean=sanitize_settings(['_section'=>'context','context_rules'=>[]]); $check($clean['invitations']===$valid,'Other section cannot erase invitations');
    $body=['url'=>get_permalink($pages['nb']['article']),'lang'=>'nb','at'=>'2026-12-11T12:00','config'=>$raw];
    $rest=static function($body){$request=new WP_REST_Request('POST','/'.REST.'/invitations/preview');$request->set_header('Content-Type','application/json');$request->set_body(wp_json_encode($body));return rest_do_request($request);};
    wp_set_current_user(0); $check($rest($body)->get_status()===401,'Guest cannot preview');
    $subscriber=get_users(['role'=>'subscriber','number'=>1]); if($subscriber){wp_set_current_user($subscriber[0]->ID);$check($rest($body)->get_status()===403,'Subscriber cannot preview');}
    $admin=get_users(['role'=>'administrator','number'=>1]); wp_set_current_user($admin[0]->ID);
    global $wpdb; $beforeStats=$wpdb->get_var('SELECT COALESCE(SUM(hits),0) FROM '.$wpdb->prefix.'sa_help_stats'); $beforeOptions=get_option(OPTION);
    $response=$rest($body); $check($response->get_status()===200 && $response->get_data()['preview'] && $response->get_data()['invitation'],'Administrator previews unsaved choices');
    $check(str_contains($response->get_headers()['Cache-Control'],'no-store') && $response->get_headers()['Cloudflare-CDN-Cache-Control']==='no-store','Preview bypasses browser/CDN caches');
    $check($beforeOptions===get_option(OPTION) && $beforeStats===$wpdb->get_var('SELECT COALESCE(SUM(hits),0) FROM '.$wpdb->prefix.'sa_help_stats'),'Preview saves no settings or statistics');
    foreach (['lang'=>'fr','at'=>'2026-10-25T02:30','url'=>'https://outside.invalid/','raw_text'=>'x'] as $key=>$value) $check($rest(array_replace($body,[$key=>$value]))->get_status()===400,'REST rejects invalid '.$key);
    $check(now()==$originalNow,'Clock restored after REST errors');
    foreach (['cooldown_hours'=>[0,721], 'max_per_week'=>[0,8], 'repeat_days'=>[0,181], 'dismiss_days'=>[0,181], 'display_seconds'=>[9,61]] as $key=>$invalids) {
        foreach($invalids as $invalid)$reject(array_replace($raw,[$key=>$invalid]),'Reject unsafe frequency '.$key.' '.$invalid);
    }
    $legacy=$raw;foreach(['cooldown_hours','max_per_week','repeat_days','dismiss_days','display_seconds'] as $key)unset($legacy[$key]);
    $migrated=validate_invitations($legacy);$check($migrated['cooldown_hours']===24&&$migrated['max_per_week']===2&&$migrated['repeat_days']===30&&$migrated['dismiss_days']===7,'Old draft settings get conservative revisit defaults');
    $public=static function($body){$request=new WP_REST_Request('POST','/'.REST.'/invitations');$request->set_header('Content-Type','application/json');$request->set_body(wp_json_encode($body));return rest_do_request($request);};
    $publicBody=['url'=>get_permalink($pages['nb']['article']),'lang'=>'nb'];
    $settings['invitations']=$migrated;$settings['audience']='everyone';$set($settings);wp_set_current_user(0);
    $r=$public($publicBody);$data=$r->get_data();
    $check($r->get_status()===200&&$data['invitation']['id']===$row['id']&&$data['now']===now()->getTimestamp(),'Guest gets fresh invitation at server time');
    $check(!isset($data['candidates'])&&!isset($data['preview'])&&$data['policy']['max_per_week']===2&&$data['policy']['bubble_height_percent']===60,'Public response omits editor diagnostics and exposes validated frequency policy');
    $check(str_contains($r->get_headers()['Cache-Control'],'no-store'),'Public selection bypasses cache');
    $check($public($publicBody+['id'=>$row['id']])->get_data()['invitation']['revision']===$data['invitation']['revision'],'Pinned action revalidates identical content');
    $settings['invitations']['messages'][0]['text']='Updated approved text';$set($settings);
    $check($public($publicBody+['id'=>$row['id']])->get_data()['invitation']['revision']!==$data['invitation']['revision'],'Changed message invalidates an old action');
    foreach(['at'=>'2027-01-01T00:00','config'=>$raw,'history'=>[],'visitor_id'=>'no'] as $key=>$value)$check($public($publicBody+[$key=>$value])->get_status()===400,'Public endpoint rejects client '.$key);
    $check($public($publicBody+['id'=>'missing'])->get_data()['invitation']===null,'Missing pinned message has no replacement action');
    $settings['search_statistics']=true;$set($settings);SalsaNor\Assistant\install_insights();
    $metric=static function($url){$r=new WP_REST_Request('POST','/'.REST.'/insights');$r->set_header('Content-Type','application/json');$r->set_body(wp_json_encode(['schema'=>1,'event'=>'invitation_shown','value'=>'','lang'=>'nb','context_url'=>$url]));return rest_do_request($r)->get_data();};
    $check($metric($publicBody['url'])['accepted']===true,'Enabled pilot accepts bounded invitation measurement');
    $check($metric(get_permalink($pages['nb']['source']))['accepted']===false,'Invitation measurement rejects non-pilot page');
    $settings['invitations']['enabled']=false;$set($settings);$check($public($publicBody)->get_data()['enabled']===false,'Pilot disable overrides cached client');
    $check($metric($publicBody['url'])['accepted']===false,'Disabled pilot rejects stale invitation measurement');
    $settings['invitations']['enabled']=true;$settings['audience']='logged_in';$set($settings);$check($public($publicBody)->get_data()['enabled']===false,'Restricted audience blocks guest request');
    wp_set_current_user($admin[0]->ID);$check($public($publicBody)->get_data()['invitation']!==null,'Logged-in audience admits authenticated reader');
    $settings['enabled']=false;$set($settings);$check($public($publicBody)->get_data()['invitation']===null,'Assistant disable blocks invitation and action');
    @mkdir(__DIR__.'/../verification/invitations',0777,true);
    file_put_contents(__DIR__.'/../verification/invitations/php.json',wp_json_encode(['passed'=>true,'checks'=>$checks,'notes'=>['Actual WordPress and TEC; synthetic WPML/RegiNor contracts. No manual AT acceptance.']],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    echo json_encode(['passed'=>true,'checks'=>count($checks)]),"\n";
} finally { $set($old); foreach($created as $id)wp_delete_post($id,true); }
