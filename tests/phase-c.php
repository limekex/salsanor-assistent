<?php
/** Disposable local WordPress only; run after phase-b.php. */
use function SalsaNor\Assistant\{ask_response, rank_faqs, sanitize_settings, options, parse_beat_machine, beat_response, refresh_beat_catalog};
use const SalsaNor\Assistant\{OPTION,BEAT_CATALOG};
if (!defined('ABSPATH') || wp_get_environment_type() !== 'local' || !str_contains(ABSPATH,'salsanor-phase-b-wp')) throw new RuntimeException('Isolated fixture required');
$n=0;
function check_c(bool $ok,string $label):void {global $n;$n++;if(!$ok)throw new RuntimeException($label);}
$rows=[];
// Public FAQ titles read from the site's FAQ API on 2026-12-02. No invented answer content.
foreach (['Trenger jeg en partner for å begynne på salsakurs?','Hvordan fungerer partnerbytte?','Hva slags klær og sko bør jeg bruke på første salsakurs?','Jeg har ingen rytmesans – kan jeg virkelig lære å danse salsa?','Hvordan kan jeg lære å lytte bedre til musikken?','Hvordan kan jeg øve og bli bedre utenom kurset?'] as $i=>$title) $rows[]=['id'=>$i+1,'title'=>$title,'text'=>'','topics'=>[],'url'=>'https://example.org/faq/'.$i,'lang'=>'nb','norwegian'=>false];
foreach (['trenger dansepartner til kurs'=>1,'parter'=>1,'hva slags sko på kurs'=>3,'ingen rytmesans'=>4,'lytte til musikk'=>5] as $q=>$id) {
 $r=rank_faqs($rows,$q,'nb',[]);check_c($r['type']==='choices' && in_array($id,array_column($r['choices'],'id')), 'FAQ suggestion '.$q);
}
check_c(rank_faqs($rows,'parter','nb',[])['suggested'],'Typo is labeled suggestion');
check_c(rank_faqs($rows,'zxqvv','nb',[])['type']==='no_match','Unknown stays unknown');
foreach($rows as $row)check_c(rank_faqs($rows,$row['title'],'nb',[])['answer']['id']===$row['id'],'Exact title');
$created=[];
try {
 foreach ([['publish','','nb'],['private','','nb'],['draft','','nb'],['publish','secret','nb'],['publish','','en']] as [$status,$password,$lang]) {
  $id=wp_insert_post(['post_type'=>'post','post_status'=>$status,'post_password'=>$password,'post_title'=>'Partner artikkelkontroll','post_content'=>'Praktiske øvelser med partner.']);update_post_meta($id,'_sa_lang',$lang);$created[]=$id;
 }
 $r=ask_response('partner artikkelkontroll','nb','nb')->get_data();check_c(count($r['articles'])===1,'Only public language-correct article');
 check_c($r['articles'][0]['url']===get_permalink($created[0]),'Real article permalink');
 check_c(!isset($r['answer']),'Article never fabricated as answer');
 $r=ask_response('partner på nybegynnerkurs','nb','nb')->get_data();check_c(!empty($r['choices']),'FAQ survives broad course keyword');
 $r=ask_response('Kan jeg begynne på kurs alene','nb','nb')->get_data();check_c(!empty($r['choices']),'Alone synonym survives course intent');
 $id=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'publish','post_title'=>'Hvilke typer arrangementer organiserer SalsaNor?','post_content'=>'Et redaksjonelt svar.']);update_post_meta($id,'_sa_lang','nb');$created[]=$id;
 check_c(ask_response('Hvilke typer arrangementer organiserer SalsaNor?','nb','nb')->get_data()['answer']['id']===$id,'Exact FAQ outranks event keyword');
 $r=ask_response('Spill rumba clave 90 bpm','nb','nb')->get_data();check_c($r['actions'][0]['view']==='rhythm' && $r['actions'][0]['query']==='Spill rumba clave 90 bpm','Rhythm intent keeps selection');
} finally {foreach($created as $id)wp_delete_post($id,true);}
$c=sanitize_settings(['_section'=>'assistant','size_desktop'=>999,'size_mobile'=>1,'shortcuts_enabled'=>1,'shortcuts_selector'=>'AppMenu','shortcuts_replace'=>1]);
check_c($c['size_desktop']===220 && $c['size_mobile']===50,'Sizes bounded');check_c($c['shortcuts_selector']==='AppMenu' && $c['shortcuts_enabled'] && $c['shortcuts_replace'],'Menu settings');
check_c(sanitize_settings(['_section'=>'knowledge'])['size_desktop']===options()['size_desktop'],'Other settings tabs preserve sizes');
$fixture='<Machine><instrumentList><Clave title="Clave"><programs><Program title="Son"/><Program title="Rumba"/></programs></Clave></instrumentList></Machine>';
$m=parse_beat_machine($fixture,'salsa');check_c($m['instruments'][0]['programs'][1]['index']===1,'Zero-based Beat index');
$reversed=parse_beat_machine(strtr($fixture,['title="Son"'=>'title="Rumba"','title="Rumba"'=>'title="Son"']),'salsa');
check_c($m['instruments'][0]['programs'][0]['key']===$reversed['instruments'][0]['programs'][1]['key'],'Program key survives reorder');
foreach(['<!DOCTYPE x [<!ENTITY ext SYSTEM "file:///etc/passwd">]>'.$fixture,'<Machine>','<Machine><instrumentList/></Machine>'] as $bad){try{parse_beat_machine($bad,'salsa');check_c(false,'Bad XML accepted');}catch(RuntimeException $e){check_c(true,'Bad XML rejected');}}
$old=get_option(BEAT_CATALOG);$retry=get_transient('sa_beat_retry');
try {
 $cached=['updated_at'=>time()-2*DAY_IN_SECONDS,'machines'=>[$m]];update_option(BEAT_CATALOG,$cached);delete_transient('sa_beat_retry');
 check_c(refresh_beat_catalog()===null,'Unavailable source fails');check_c(get_option(BEAT_CATALOG)===$cached,'Unavailable source preserves catalog');check_c(beat_response()->get_data()['stale'],'Recent fallback labeled');
 update_option(BEAT_CATALOG,['updated_at'=>time()-8*DAY_IN_SECONDS,'machines'=>[$m]]);check_c(beat_response()->get_status()===503,'Expired source not offered');
}finally{if($old)update_option(BEAT_CATALOG,$old);else delete_option(BEAT_CATALOG);delete_transient('sa_beat_retry');if($retry)set_transient('sa_beat_retry',$retry,900);}
// Seed the browser fixture from fresh public Beat XML, when supplied by the caller.
$xmlDir=getenv('SA_BEAT_XML_DIR');
if($xmlDir){$machines=[];foreach(['salsa','merengue']as $id)$machines[]=parse_beat_machine(file_get_contents($xmlDir.'/sa-'.$id.'.xml'),$id);update_option(BEAT_CATALOG,['updated_at'=>time(),'machines'=>$machines],false);delete_transient('sa_beat_retry');}
$s=options();$s['shortcuts_enabled']=true;$s['shortcuts_replace']=true;$s['shortcuts_selector']='AppMenu';$s['size_desktop']=100;$s['size_mobile']=100;update_option(OPTION,$s);
$report=['passed'=>true,'checks'=>$n];file_put_contents(getcwd().'/verification/phase-c/php-tests.json',json_encode($report,JSON_PRETTY_PRINT)."\n");echo json_encode($report)."\n";
