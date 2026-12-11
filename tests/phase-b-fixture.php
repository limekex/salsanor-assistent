<?php
// Copy only into the disposable phase B site's mu-plugins directory.
if (wp_get_environment_type() !== 'local' || !str_contains(ABSPATH, 'salsanor-phase-b-wp')) return;
add_filter('pre_wp_mail', '__return_true');
add_filter('pre_http_request',static fn()=>new WP_Error('isolated','External network disabled in acceptance fixture'));
add_action('init',static function(){register_post_type('avada_faq',['public'=>true,'label'=>'FAQ']);register_taxonomy('faq_category','avada_faq',['public'=>true]);});
add_filter('salsanor_assistent_now',static fn()=>new DateTimeImmutable('2026-12-02T12:00:00+01:00'));
add_filter('wpml_current_language',static fn()=>($GLOBALS['sa_language'] ?? (in_array(($_GET['sa_lang'] ?? ''), ['nb','en','es'], true) ? $_GET['sa_lang'] : 'nb')));
add_filter('wpml_default_language',static fn()=>'nb');
add_action('wpml_switch_language',static function($code){$GLOBALS['sa_language']=$code;});
add_filter('wpml_element_language_details',static function($value,$args){return (object)['language_code'=>get_post_meta($args['element_id'],'_sa_lang',true) ?: 'nb'];},10,2);
add_filter('wpml_object_id',static function($id,$type,$fallback,$lang){$pair=(int)get_post_meta($id,'_sa_pair',true);return $pair && get_post_meta($pair,'_sa_lang',true)===$lang ? $pair : ($fallback?$id:0);},10,4);
add_action('pre_get_posts',static function($query){if($query->get('post_type')==='avada_faq')$query->set('meta_query',[['key'=>'_sa_lang','value'=>apply_filters('wpml_current_language',null)]]);});
