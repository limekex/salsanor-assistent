<?php
require_once '/tmp/salsanor-phase-b-wp/wp-load.php';
require_once ABSPATH.'wp-admin/includes/template.php';
use function SalsaNor\Assistant\{options,record_search,search_stats_table,editorial_action,register_settings};
use const SalsaNor\Assistant\OPTION;
if(wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp'))throw new RuntimeException('Disposable fixture required');
$old=get_option(OPTION);$created=[];$rows=[];$checks=[];global $wpdb;
$set=static function($settings):void {remove_filter('sanitize_option_'.OPTION,'SalsaNor\\Assistant\\sanitize_settings');update_option(OPTION,$settings);register_settings();};
$check=static function($passed,$name)use(&$checks):void {$checks[]=['name'=>$name,'passed'=>(bool)$passed];};
$throw=static function():void {throw new RuntimeException('Modeled language setter failure');};
$setter=static fn($args)=>update_post_meta($args['element_id'],'_sa_lang',$args['language_code']);
$changed=0;$editThenFail=static function($args) use (&$changed,&$created):void {
 $changed=(int)$args['element_id'];$created[]=$changed;wp_update_post(['ID'=>$changed,'post_content'=>'Content added by an integration']);throw new RuntimeException('Modeled failure after content change');
};
$phrase='donde son clases';$key=hash('sha256','es|'.$phrase);
try {
 $admins=get_users(['role'=>'administrator','number'=>1]);wp_set_current_user($admins[0]->ID);
 $set(array_replace(options(),['enabled'=>true,'search_statistics'=>true,'faq_aliases'=>[]]));
 record_search($phrase,'es',['type'=>'no_match'],200);$row=(int)$wpdb->get_var($wpdb->prepare('SELECT id FROM '.search_stats_table().' WHERE phrase=%s AND lang=%s',$phrase,'es'));$rows[]=$row;
 add_action('wpml_set_element_language_details',$throw);
 $failed=editorial_action($row,'draft');remove_action('wpml_set_element_language_details',$throw);
 $check(is_wp_error($failed),'Language hook failure is reported');
 $orphans=$wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sa_editorial_phrase' AND meta_value=%s",$key));$created=array_merge($created,$orphans);
 $check(!$orphans,'Failed language assignment leaves no orphan draft');
 add_action('wpml_set_element_language_details',$setter);$retry=editorial_action($row,'draft');remove_action('wpml_set_element_language_details',$setter);
 if(is_int($retry))$created[]=$retry;
 $check(is_int($retry)&&get_post_status($retry)==='draft'&&get_post_meta($retry,'_sa_lang',true)==='es','Retry succeeds after language service recovers');
 record_search('donde bailar','es',['type'=>'no_match'],200);$row=(int)$wpdb->get_var("SELECT id FROM ".search_stats_table()." WHERE phrase='donde bailar' AND lang='es'");$rows[]=$row;
 add_action('wpml_set_element_language_details',$editThenFail);$result=editorial_action($row,'draft');remove_action('wpml_set_element_language_details',$editThenFail);
 $check(is_wp_error($result)&&$changed&&get_post_field('post_content',$changed)==='Content added by an integration','Rollback preserves a draft changed by another integration');
 $prior=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'draft','post_title'=>'Withdrawn FAQ']);$created[]=$prior;
 $target=wp_insert_post(['post_type'=>'avada_faq','post_status'=>'publish','post_title'=>'Current FAQ']);$created[]=$target;update_post_meta($target,'_sa_lang','nb');
 // Old stored options may omit defaults introduced by a newer plugin version.
 $aliases=[['lang'=>'nb','id'=>$prior,'phrase'=>'salsa']];$set(['enabled'=>true,'search_statistics'=>true,'faq_aliases'=>$aliases]);
 record_search('hvordan finne kurs','nb',['type'=>'no_match'],200);$row=(int)$wpdb->get_var("SELECT id FROM ".search_stats_table()." WHERE phrase='hvordan finne kurs' AND lang='nb'");$rows[]=$row;
 $saved=editorial_action($row,'link',$target);
 $check(is_wp_error($saved),'Rejected synonym save cannot report success when defaults are added');
 $check(options()['faq_aliases']===$aliases,'Rejected save preserves existing synonyms');
} finally {
 remove_action('wpml_set_element_language_details',$throw);remove_action('wpml_set_element_language_details',$setter);
 remove_action('wpml_set_element_language_details',$editThenFail);
 remove_filter('sanitize_option_'.OPTION,'SalsaNor\\Assistant\\sanitize_settings');update_option(OPTION,$old);
 foreach(array_unique($created)as$id)wp_delete_post((int)$id,true);
 foreach($rows as$id)$wpdb->delete(search_stats_table(),['id'=>$id],['%d']);wp_set_current_user(0);
}
$report=['passed'=>!array_filter($checks,fn($row)=>!$row['passed']),'checks'=>$checks];
$file=dirname(__DIR__,2).'/verification/insights/review-php.json';file_put_contents($file,json_encode($report,JSON_PRETTY_PRINT)."\n");echo json_encode($report)."\n";exit($report['passed']?0:1);
