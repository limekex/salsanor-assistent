<?php
use function SalsaNor\Assistant\{options,refresh_cache_version};
use const SalsaNor\Assistant\{REST,OPTION,VERSION,CACHE_TAG};
if (!defined('ABSPATH') || wp_get_environment_type()!=='local' || !str_contains(ABSPATH,'salsanor-phase-b-wp')) throw new RuntimeException('Isolated fixture required');
$n=0;$purges=[];$tags=[];$noCache=0;
function cache_check(bool $ok,string $why):void {global $n;$n++;if(!$ok)throw new RuntimeException($why);}
add_action('litespeed_purge_all',static function($reason)use(&$purges){$purges[]=['all',$reason];});
add_action('litespeed_purge',static function($tag)use(&$purges){$purges[]=['tag',$tag];});
add_action('litespeed_tag_add',static function($tag)use(&$tags){$tags[]=$tag;});
add_action('litespeed_control_set_nocache',static function()use(&$noCache){$noCache++;});
foreach(['appearance','navigation','faqs','events','rhythms','courses'] as $path)foreach(['GET','POST']as $method){
 $r=new WP_REST_Request($method,'/'.REST.'/'.$path);$r->set_query_params(['lang'=>'nb']);$out=rest_do_request($r);$out=apply_filters('rest_post_dispatch',$out,rest_get_server(),$r);
 cache_check($out->get_status()!==404&&$out->get_status()!==405,'Read method available: '.$method.' '.$path);
 foreach(['Cache-Control','CDN-Cache-Control','Cloudflare-CDN-Cache-Control'] as $name)cache_check(str_contains($out->get_headers()[$name]??'','no-store'),'Live header: '.$method.' '.$path.' '.$name);
 cache_check(($out->get_headers()['X-SalsaNor-Assistant-Version']??'')===VERSION,'Version header');
}
$r=new WP_REST_Request('POST','/'.REST.'/events');$r->set_query_params(['lang'=>'de']);$out=apply_filters('rest_post_dispatch',rest_do_request($r),rest_get_server(),$r);cache_check($out->get_status()===400&&($out->get_headers()['CDN-Cache-Control']??'')==='no-store','Validation errors bypass cache');
cache_check($noCache>=13,'LiteSpeed no-cache hook invoked for live reads');
$r=new WP_REST_Request('GET','/wp/v2/types');$out=apply_filters('rest_post_dispatch',rest_do_request($r),rest_get_server(),$r);cache_check(!isset($out->get_headers()['X-SalsaNor-Assistant-Version']),'Other namespaces unaffected');
$original=options();$marker=get_option('sa_cache_version');
try{
 update_option('sa_cache_version','0.6.2');$purges=[];refresh_cache_version();refresh_cache_version();cache_check(count($purges)===1&&$purges[0][0]==='all','One purge for version change');
 $purges=[];$updated=$original;$updated['enabled']=!$original['enabled'];update_option(OPTION,$updated);cache_check($purges===[['tag',CACHE_TAG]],'Settings purge only tagged pages');
 $updated['enabled']=false;update_option(OPTION,$updated);do_action('wp');cache_check(in_array(CACHE_TAG,$tags,true),'Disabled pages tagged for later enable');
 $r=new WP_REST_Request('POST','/'.REST.'/appearance');cache_check(rest_do_request($r)->get_data()['enabled']===false,'Disabled state delivered to cached pages');
}finally{update_option(OPTION,$original);update_option('sa_cache_version',$marker);}
$report=['passed'=>true,'checks'=>$n,'note'=>'LiteSpeed hook contract tested; no production cache purged'];file_put_contents(getcwd().'/verification/phase-c/cache-php-tests.json',json_encode($report,JSON_PRETTY_PRINT)."\n");echo json_encode($report)."\n";
