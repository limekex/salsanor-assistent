<?php
/** Run in a disposable WordPress installation with TEC and tests/phase-b-fixture.php. */
use function SalsaNor\Assistant\{faq_html, faq_index, invalidate_faq, options, sanitize_settings, event_window, project_event};
use const SalsaNor\Assistant\{REST, OPTION};
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local' || !str_contains(ABSPATH, 'salsanor-phase-b-wp')) {
    throw new RuntimeException('Only the isolated SalsaNor phase B fixture is allowed.');
}
require_once ABSPATH . 'wp-admin/includes/template.php';
$checks = 0;
function expect($actual, $expected, string $message): void {
    global $checks; $checks++;
    if ($actual !== $expected) throw new RuntimeException($message . ': expected '.json_encode($expected).', got '.json_encode($actual));
}
function api(string $path, array $args = [], string $lang = 'nb', string $method = 'GET'): WP_REST_Response {
    $request = new WP_REST_Request($method, '/'.REST.'/'.$path);
    $request->set_query_params(['lang'=>$lang] + ($method === 'GET' ? $args : []));
    if ($method === 'POST') { $request->set_header('Content-Type','application/json'); $request->set_body(wp_json_encode($args)); }
    return rest_do_request($request);
}
function ask(string $query, string $lang = 'nb', string $scope = 'all'): array {return api('ask',compact('query','scope'),$lang,'POST')->get_data();}
function fixture_faq(string $title, string $text, string $lang='nb', string $status='publish'): int {
    $id=wp_insert_post(['post_type'=>'avada_faq','post_status'=>$status,'post_title'=>$title,'post_content'=>$text]);
    update_post_meta($id,'_sa_lang',$lang);return $id;
}
$ids=get_option('sa_phase_b_ids');
if (!$ids) {
    wp_set_current_user(1);
    $partner=fixture_faq('Må jeg ha partner på kurs?', '[fusion_text][fusion_dropcap]P[/fusion_dropcap]artnerbytte er frivillig. Du kan komme alene.<p>Les <a href="https://www.salsanor.no/om-oss/faq/">mer her</a>.</p>[/fusion_text]');
    $change=fixture_faq('Hvordan fungerer partnerbytte?', 'Vi bytter partner frivillig i timen.');
    $shoes=fixture_faq('Hvilke sko bør jeg bruke?', 'Bruk behagelige sko.');
    $withdraw=fixture_faq('Hvordan melder jeg meg av kurset?', 'Kontakt kursansvarlig ved avmelding.');
    $english=fixture_faq('Do I need a partner?', 'You can attend alone. Changing partners is optional.','en');
    update_post_meta($partner,'_sa_pair',$english);update_post_meta($english,'_sa_pair',$partner);
    $private=fixture_faq('Hemmelige planer', 'Privat svar','nb','private');
    $protected=fixture_faq('Passordbeskyttet spørsmål','Passordbeskyttet svar');wp_update_post(['ID'=>$protected,'post_password'=>'secret']);
    $draft=fixture_faq('Utkast spørsmål','Utkast svar','nb','draft');
    $topic=wp_insert_term('Partner og dans','faq_category')['term_id'];
    wp_set_post_terms($partner,[$topic],'faq_category'); wp_set_post_terms($change,[$topic],'faq_category');
    $events=[];
    foreach ([['Ung 6. desember','2026-12-06 13:30:00','2026-12-06 15:30:00'],['Ung 13. desember','2026-12-13 13:30:00','2026-12-13 15:30:00'],['Ung 20. desember','2026-12-20 13:30:00','2026-12-20 15:30:00'],['Avlyst dans','2026-12-12 19:00:00','2026-12-12 21:00:00'],['Pågående periode','2026-11-01 18:00:00','2026-12-23 20:00:00'],['Heldagsfestival','2026-12-05 00:00:00','2026-12-07 23:59:59'],['Slutter ved nedre grense','2026-11-30 20:00:00','2026-12-01 00:00:00'],['Starter ved øvre grense','2027-01-01 00:00:00','2027-01-01 04:00:00'],['Skjult dans','2026-12-08 18:00:00','2026-12-08 20:00:00'],['Dans i New York','2026-12-11 18:00:00','2026-12-11 20:00:00']] as [$title,$start,$end]) {
        $created=tribe_events()->set_args(['title'=>$title,'status'=>'publish','start_date'=>$start,'end_date'=>$end,'timezone'=>$title==='Dans i New York'?'America/New_York':'Europe/Oslo','all_day'=>$title==='Heldagsfestival'])->create();
        $event=$created->ID ?? 0;
        if (is_wp_error($event) || !$event) throw new RuntimeException('Unable to seed TEC');
        $events[$title]=(int)$event;
    }
    update_post_meta($events['Avlyst dans'],'_tribe_events_status','canceled');
    update_post_meta($events['Skjult dans'],'_EventHideFromUpcoming','yes');
    $category=wp_insert_term('Dans','tribe_events_cat')['term_id'];wp_set_post_terms($events['Ung 6. desember'],[$category],'tribe_events_cat');
    $ids=compact('partner','change','shoes','withdraw','english','private','protected','draft','topic','events','category');update_option('sa_phase_b_ids',$ids);
}
extract($ids);
wp_set_current_user(0);
$settings=options();$settings['faq_aliases']=[['lang'=>'nb','id'=>$partner,'phrase'=>'kan jeg komme alene'],['lang'=>'en','id'=>$english,'phrase'=>'may I come alone'],['lang'=>'en','id'=>$shoes,'phrase'=>'what shoes should I wear']];update_option(OPTION,$settings);invalidate_faq();
$response=api('faqs');expect($response->get_status(),200,'FAQ listing');
$listed=array_column($response->get_data()['items'],'id');foreach ([$private,$protected,$draft,$english] as $id) expect(in_array($id,$listed),false,'No non-public/wrong-language FAQ');
expect(count(api('faqs',['topic'=>$topic])->get_data()['items']),2,'Topic filter');
$r=ask('Må jeg ha partner på kurs?');expect($r['type'],'answer','Exact FAQ outranks broad course intent');
expect($r['answer']['id'],$partner,'Exact answer ID');expect(str_contains($r['answer']['html'],'Partnerbytte'),true,'Dropcap joined');
expect(str_contains($r['answer']['html'],'<a href='),true,'Source links retained');
expect(ask('kan jeg komme alene')['answer']['id'],$partner,'Approved synonym');
$level=fixture_faq('Hvilket nivå passer kurset?', 'Kontakt oss hvis du er usikker på nivå.');
expect(ask('Hvilket nivå passer kurset?')['answer']['id'],$level,'Exact FAQ before broad course keyword');wp_delete_post($level,true);
expect(ask('partner')['type'],'choices','Ambiguous search');expect(count(ask('partner')['choices'])<=3,true,'At most three choices');
expect(ask('zxqvv')['type'],'no_match','Unknown phrase');
expect(ask('Do I need a partner?','en')['answer']['id'],$english,'English exact');
expect(ask('what shoes should I wear','en')['answer']['norwegian'],true,'Marked NB fallback');
expect(api('faqs/'.$partner,[],'en')->get_status(),404,'Do not offer original when published translation exists');
$ran=false;add_shortcode('malicious',static function()use(&$ran){$ran=true;return 'EXECUTED';});
$clean=faq_html('[malicious]<script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:alert(3)" onclick="x()">link</a>');
expect($ran,false,'No shortcodes executed');expect(str_contains($clean,'script')||str_contains($clean,'onclick')||str_contains($clean,'<img'),false,'HTML allowlist');
$before=get_option('sa_faq_revision');wp_update_post(['ID'=>$partner,'post_status'=>'draft']);
expect(get_option('sa_faq_revision')!==$before,true,'Save invalidates index immediately');expect(api('faqs/'.$partner)->get_status(),404,'Revoked answer inaccessible');
expect(ask('kan jeg komme alene')['type']!=='answer',true,'Warm cache cannot return revoked answer');
wp_update_post(['ID'=>$partner,'post_status'=>'publish']);
// Deliberately leave a warm index while changing visibility through the database: delivery still rechecks.
faq_index('nb');global $wpdb;$wpdb->update($wpdb->posts,['post_password'=>'secret'],['ID'=>$partner]);clean_post_cache($partner);
expect(api('faqs/'.$partner)->get_status(),404,'Password change rechecked');$wpdb->update($wpdb->posts,['post_password'=>''],['ID'=>$partner]);clean_post_cache($partner);
$before=get_option('sa_faq_revision');wp_update_term($topic,'faq_category',['name'=>'Partner og dans']);expect(get_option('sa_faq_revision')!==$before,true,'Term edit invalidates');
$temporary=fixture_faq('Slettes','Midlertidig');faq_index('nb');wp_delete_post($temporary,true);expect(api('faqs/'.$temporary)->get_status(),404,'Deleted FAQ inaccessible');
$cases=[
 ['Meld meg på salsa på tirsdag','nb','courses'],['Finn et nybegynnerkurs','nb','courses'],['Salsa Intro 13. februar','nb','courses'],['Hva koster kurs?','nb','courses'],['Bli medlem','nb','membership'],['Hva koster medlemskap?','nb','membership'],['Hvor lenge er medlemskapet gyldig?','nb','membership'],['Hva er aldersgrensen for UNG medlemskap?','nb','membership'],['Kontakt Oslo om kurs','nb','contact'],['Kontakt Trondheim','nb','contact'],['Kontakt','nb','contact'],['Hva skjer i helgen?','nb','events'],['Arrangementer i dag','nb','events'],['Finn et arrangement','nb','events'],['Spill rumba clave','nb','rhythm'],['Prøv å spille salsa rytme','nb','rhythm'],
 ['Register for a salsa course','en','courses'],['Find a beginner course','en','courses'],['How much does a course cost?','en','courses'],['Sign me up for salsa','en','courses'],['Become a member','en','membership'],['How much does membership cost?','en','membership'],['How long is membership valid?','en','membership'],['Membership age limit','en','membership'],['Contact Oslo about courses','en','contact'],['Contact Trondheim','en','contact'],['Contact us','en','contact'],['What is on this weekend?','en','events'],['Events today','en','events'],['Find an event','en','events'],['Play rumba clave','en','rhythm'],['Practice a salsa rhythm','en','rhythm'],
];
foreach($cases as [$phrase,$lang,$view]) { $r=ask($phrase,$lang);expect($r['type'],'actions','Intent '.$phrase);expect($r['actions'][0]['view'],$view,'Destination '.$phrase);expect(filter_var($r['actions'][0]['url'],FILTER_VALIDATE_URL)!==false,true,'Valid action URL'); }
expect(count(ask('medlem')['actions']),2,'Ambiguous member offers choice');
expect(ask('Hvordan melder jeg meg av kurset?')['answer']['id'],$withdraw,'Withdrawal is an editorial answer');
expect(ask('Hva koster medlemskap?','nb','faq')['actions'][0]['view'],'membership','FAQ search routes current price');
expect(ask('Hva skjer i helgen?')['actions'][0]['window'],'weekend','Weekend intent');
expect(ask('Kontakt Trondheim')['actions'][0]['recipient'],'trondheim','Correct local branch');
expect(api('ask',['query'=>str_repeat('a',201)],'nb','POST')->get_status(),400,'Question length limit');
expect(api('ask',['query'=>'partner'],'nb','GET')->get_status(),404,'Questions only POST');
$req=new WP_REST_Request('POST','/'.REST.'/ask');$req->set_query_params(['query'=>'partner']);expect(rest_do_request($req)->get_status(),400,'No question in URL');
expect(api('faqs',[],'de')->get_status(),400,'Unsupported language');
foreach(['ask','faqs','events'] as $path) { $r=$path==='ask'?api($path,['query'=>'partner'],'nb','POST'):api($path);expect(str_contains($r->get_headers()['Cache-Control']??'','no-store'),true,'Private response policy '.$path); }
$range=['from'=>'2026-12-01','to'=>'2027-01-01'];$r=api('events',$range);
expect($r->get_status(),200,'TEC adapter');$items=$r->get_data()['items'];$titles=array_column($items,'title');
foreach(['Ung 6. desember','Ung 13. desember','Ung 20. desember','Pågående periode','Heldagsfestival','Dans i New York'] as $title)expect(in_array($title,$titles),true,'Expected event '.$title);
foreach(['Avlyst dans','Skjult dans','Slutter ved nedre grense','Starter ved øvre grense'] as $title)expect(in_array($title,$titles),false,'Excluded '.$title);
$starts=array_column($items,'start');$sorted=$starts;usort($sorted,static fn($a,$b)=>strtotime($a)<=>strtotime($b));expect($starts,$sorted,'Chronological order');
$allDay=array_values(array_filter($items,static fn($x)=>$x['title']==='Heldagsfestival'))[0];expect($allDay['all_day'],true,'All-day event');expect($allDay['last_date'],'2026-12-07','Inclusive last label date');expect(substr($allDay['end'],0,10),'2026-12-08','Exclusive end');
expect(api('events/'.$events['Avlyst dans'])->get_data()['item']['cancelled'],true,'Direct canceled lookup marked');
expect(count(api('events',$range+['category'=>$category])->get_data()['items']),1,'Event category');
$sparseTerms=static function($terms,$taxonomies){
    if(is_wp_error($terms)||!in_array('tribe_events_cat',(array)$taxonomies,true))return $terms;
    $sparse=[];foreach(array_values($terms)as $i=>$term)$sparse[4+$i*3]=$term;return $sparse;
};
add_filter('get_terms',$sparseTerms,99,2);
try{
    $withSparse=api('events',$range)->get_data();
    expect(array_is_list($withSparse['categories']),true,'Filtered category keys serialize as list');
    expect(is_array(json_decode(wp_json_encode($withSparse))->categories),true,'Categories are a JSON array');
    expect(in_array($category,array_column($withSparse['categories'],'id')),true,'Category IDs survive reindexing');
}finally{remove_filter('get_terms',$sparseTerms,99);}
expect(api('events',['from'=>'2026-12-01','to'=>'2027-06-01'])->get_status(),400,'90 day bound');
expect(api('events',['from'=>'2026-02-30','to'=>'2026-03-02'])->get_status(),400,'Invalid date');
expect(api('events',['from'=>'2026-12-05','to'=>'2026-12-05'])->get_status(),400,'Empty interval');
[$f,$t]=event_window(['window'=>'weekend']);expect($f->format('Y-m-d'),'2026-12-05','Oslo weekend start');expect($t->format('Y-m-d'),'2026-12-07','Oslo weekend end');
// Model TEC Pro virtual occurrence IDs and decorated dates, without claiming a Pro installation test.
$base=tribe_get_event($events['Ung 6. desember']);$virtual=clone $base;$virtual->ID=90000001;
$virtual->dates=(object)['start'=>new DateTimeImmutable('2026-12-13 13:30',new DateTimeZone('Europe/Oslo')),'end'=>new DateTimeImmutable('2026-12-13 15:30',new DateTimeZone('Europe/Oslo'))];
$virtual->permalink='https://example.org/arrangement/ung/2026-12-13/';
add_filter('tec_events_custom_tables_v1_normalize_occurrence_id',static fn($id)=>$id===90000001?$GLOBALS['sa_event_base']:$id,99);$GLOBALS['sa_event_base']=$base->ID;
$a=project_event($base,'nb');$b=project_event($virtual,'nb');expect($a['key']!==$b['key'],true,'Virtual occurrences stay distinct');expect($b['url'],'https://example.org/arrangement/ung/2026-12-13/','Occurrence-specific URL');
$before=options();$invalid=sanitize_settings(['_section'=>'knowledge','faq_aliases_text'=>'nb | '.$private.' | secret']);expect($invalid['faq_aliases'],$before['faq_aliases'],'Only published synonym target');
expect(isset($invalid['figure']),true,'Knowledge settings preserve assistant');
$conflicting=$settings;$conflicting['faq_aliases'][]=['lang'=>'nb','id'=>$change,'phrase'=>'kan jeg komme alene'];update_option(OPTION,$conflicting);
expect(ask('kan jeg komme alene')['type'],'choices','Conflicting approved synonyms need a choice');update_option(OPTION,$settings);
$before=get_option('sa_faq_revision');do_action('wpml_set_element_language_details',['element_id'=>$partner]);expect(get_option('sa_faq_revision')!==$before,true,'Translation update invalidates index');
unregister_post_type('avada_faq');expect(api('faqs')->get_status(),503,'Missing FAQ source is a module error');expect(ask('Kontakt')['actions'][0]['view'],'contact','Contact works with FAQ disabled');expect(api('events',$range)->get_status(),200,'Calendar works with FAQ disabled');
register_post_type('avada_faq',['public'=>true,'label'=>'FAQ']);register_taxonomy('faq_category','avada_faq',['public'=>true]);
// Test the bridge shape separately from the installation-specific RegiNor catalog.
if (!class_exists('RegiNor\\Lite\\Infrastructure\\TecBridge')) {
    class SaPhaseBBridgeFixture {
        public static function owner(int $id): int {return (int)get_post_meta($id,'_sa_test_period',true);}
        public static function periodUrl(int $id): string {return add_query_arg('rnl_period',self::owner($id),home_url('/'));}
    }
    class_alias(SaPhaseBBridgeFixture::class,'RegiNor\\Lite\\Infrastructure\\TecBridge');
}
update_post_meta($events['Pågående periode'],'_sa_test_period',123);
$periods=array_values(array_filter(api('events',$range)->get_data()['items'],static fn($x)=>$x['type']==='course_period'));
expect(count($periods),1,'One period card');expect($periods[0]['action'],'Se kurs i perioden','Period-specific action');expect(str_contains($periods[0]['url'],'rnl_period=123'),true,'Bridge destination');
$temporary=tribe_events()->set_args(['title'=>'Flyttet testdato','status'=>'publish','start_date'=>'2026-12-08 18:00:00','end_date'=>'2026-12-08 20:00:00','timezone'=>'Europe/Oslo'])->create();
expect(in_array($temporary->ID,array_column(api('events',$range)->get_data()['items'],'id'),true),true,'New event appears immediately');
tribe_events()->where('id',$temporary->ID)->set_args(['start_date'=>'2027-01-08 18:00:00','end_date'=>'2027-01-08 20:00:00'])->save();
expect(in_array($temporary->ID,array_column(api('events',$range)->get_data()['items'],'id'),true),false,'Moved occurrence disappears from old window');wp_delete_post($temporary->ID,true);
// More than ten occurrences are paged, not silently dropped.
$paged=[];for($i=1;$i<=12;$i++){$e=tribe_events()->set_args(['title'=>'Pagetest '.$i,'status'=>'publish','start_date'=>sprintf('2027-02-%02d 18:00:00',$i),'end_date'=>sprintf('2027-02-%02d 20:00:00',$i),'timezone'=>'Europe/Oslo'])->create();$paged[]=$e->ID;}
$first=api('events',['from'=>'2027-02-01','to'=>'2027-02-15'])->get_data();$second=api('events',['from'=>'2027-02-01','to'=>'2027-02-15','page'=>2])->get_data();
expect(count($first['items']),10,'Calendar page limit');expect($first['more'],true,'Calendar offers next page');expect(count($second['items']),2,'Remaining occurrences');expect(count(array_unique(array_merge(array_column($first['items'],'key'),array_column($second['items'],'key')))),12,'No duplicated occurrence across pages');foreach($paged as $id)wp_delete_post($id,true);
[$f,$t]=event_window(['from'=>'2027-03-27','to'=>'2027-03-30']);expect($f->getOffset(),3600,'Before Oslo DST');expect($t->getOffset(),7200,'After Oslo DST');
$times=[];for($i=0;$i<20;$i++){ $start=hrtime(true); ask('kan jeg komme alene');$times[]=(hrtime(true)-$start)/1e6; }sort($times);
echo wp_json_encode(['passed'=>true,'checks'=>$checks,'questions'=>count($cases)+8,'wp'=>$GLOBALS['wp_version'],'tec'=>Tribe__Events__Main::VERSION,'warm_faq_p95_ms'=>round($times[18],2),'notes'=>['WPML hook fixture; actual WPML remains a staging check','TEC Pro virtual occurrence contract modeled; Pro installation remains a staging check']],JSON_PRETTY_PRINT)."\n";
