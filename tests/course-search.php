<?php
use function SalsaNor\Assistant\{ask_response,project_courses,now};
if(!defined('ABSPATH')||wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp'))throw new RuntimeException('Isolated fixture required');
if(class_exists('RegiNor\\Lite\\Frontend\\Catalog'))throw new RuntimeException('Do not override installed RegiNor');
require __DIR__.'/course-search-fixture.php';
$n=0;function course_check(bool $ok,string $why):void{global $n;$n++;if(!$ok)throw new RuntimeException($why);}
$created=[];$GLOBALS['sa_course_page']=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Kurs test']);$created[]=$GLOBALS['sa_course_page'];
$clock=now()->getTimestamp();$groups=[];
foreach([[101,'Salsa Intro','Intro','2027-01-04','available'],[102,'Salsa','Nybegynner','2027-01-11','available'],[103,'Salsa','Øvet 1','2027-01-05','waiting'],[104,'Rueda','Øvet 2','2027-01-06','available'],[105,'Salsa','Videregående','2027-01-07','available'],[106,'Salsa','Nybegynner','2026-01-01','ended'],[107,'Salsa','Nybegynner','2027-01-01','hidden']] as [$id,$title,$level,$date,$status]){
 $groups[]=['id'=>$id,'period_id'=>1,'title'=>$title,'level_name'=>$level,'dance_style'=>'Salsa','status'=>$status,'registration_url'=>'https://example.org/register/'.$id,'first'=>$date.'T18:00:00+01:00','sessions'=>[['starts_at'=>$date.'T18:00:00+01:00','ends_at'=>$date.'T19:00:00+01:00','timezone'=>'Europe/Oslo','venue'=>'Testsal','status'=>'scheduled']]];
}
$GLOBALS['sa_course_fixture']=['now'=>$clock,'expires_at'=>$clock+90,'groups'=>$groups,'periods'=>[1=>['title'=>'Vår 2027']]];
try{
 $faq=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'publish','post_title'=>'Hva lærer en nybegynner?','post_content'=>'Vi begynner med grunntrinn.']);update_post_meta($faq,'_sa_lang','nb');$created[]=$faq;
 $post=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Nybegynnerøvelser','post_content'=>'Nybegynner kan øve på grunntrinn.']);update_post_meta($post,'_sa_lang','nb');$created[]=$post;
 foreach(['nybegynner'=>102,'nybegynnerkurs'=>101,'nybegynnerkurset'=>101,'nybegynnere'=>102,
  'Jeg vil finne kurs for nybegynnere'=>102,'Har dere kurs for nybegynnere?'=>102,
  'Jeg er nybegynner, hvilket kurs passer for meg?'=>102,'Jeg leter etter nybegynnerkurs'=>101,
  'beginner'=>101,'kan jeg ta et nybegynnerkurs'=>101,'Øvet 1'=>103,'videregående'=>105,'advanced'=>105,'Rueda'=>104,'Salsa'=>102] as $q=>$id){
  $r=ask_response($q,'nb','nb')->get_data();$items=$r['courses']['items']??[];
  course_check(in_array($id,array_column($items,'id')),'Find real course for '.$q);
  course_check(count($items)<=3,'At most three course suggestions');
  course_check(!array_intersect([106,107],array_column($items,'id')),'No ended/hidden suggestions');
 }
 $r=ask_response('nybegynner','nb','nb')->get_data();course_check($r['courses']['items'][0]['id']===102,'Exact level before synonym');course_check(!empty($r['choices'])&&!empty($r['articles']),'FAQ and articles retained');
 course_check($r['courses']['expires_at']===$clock+90,'Course deadline retained');course_check($r['actions'][0]['label']==='Se alle kurstreff','Full course results action');
 file_put_contents(getcwd().'/verification/phase-c/course-search-response.json',json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n");
 $r=ask_response('Øvet 1','nb','nb')->get_data();course_check($r['courses']['items'][0]['actions'][0]['kind']==='registration'&&str_contains($r['courses']['items'][0]['actions'][0]['url'],'103'),'Correct waiting-list destination');
 course_check(!isset(ask_response('Hva lærer en nybegynner?','nb','nb')->get_data()['courses']),'Direct editorial answer stays direct');
 course_check(!isset(ask_response('nybegynner','nb','nb',true)->get_data()['courses']),'FAQ-only scope stays scoped');
 course_check(ask_response('zxqvv','nb','nb')->get_data()['type']==='no_match','Unknown search does not show unrelated courses');
 course_check(!isset(ask_response('nybegynner bachata','nb','nb')->get_data()['courses']),'Specific unmatched style is not discarded');
 course_check(!isset(ask_response('ikke nybegynner','nb','nb')->get_data()['courses']),'Negation does not become a positive beginner match');
 $named=$GLOBALS['sa_course_fixture'];$named['groups']=[$groups[1]];$named['groups'][0]['title']='Nybegynnerkurs';$named['groups'][0]['level_name']='';
 $namedResult=project_courses($named,['q'=>'nybegynner'],'nb',static fn()=> 'https://example.org/course');
 course_check(($namedResult['items'][0]['title']??'')==='Nybegynnerkurs','Beginner word matches a compound course title even without a level');
 course_check(ask_response('Spill rumba clave','nb','nb')->get_data()['actions'][0]['view']==='rhythm','Rhythm still routes correctly');
}finally{foreach($created as $id)wp_delete_post($id,true);}
$report=['passed'=>true,'checks'=>$n,'source'=>'Synthetic RegiNor catalog contract with actual site level labels'];file_put_contents(getcwd().'/verification/phase-c/course-search-php-tests.json',json_encode($report,JSON_PRETTY_PRINT)."\n");echo json_encode($report)."\n";
