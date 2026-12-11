<?php
require_once '/tmp/salsanor-phase-b-wp/wp-load.php';
use function SalsaNor\Assistant\{options,invitation_defaults};
use const SalsaNor\Assistant\OPTION;
if(wp_get_environment_type()!=='local'||!str_contains(ABSPATH,'salsanor-phase-b-wp')) throw new RuntimeException('Disposable fixture required');
$path='/tmp/sa-invitations-fixture-state.json';
remove_filter('sanitize_option_'.OPTION,'SalsaNor\\Assistant\\sanitize_settings');
if(($argv[1]??'')==='cleanup') {
    if(!file_exists($path))exit;
    $state=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
    update_option(OPTION,$state['settings']); foreach($state['posts'] as $id)wp_delete_post($id,true);
    unlink($path); echo "Invitation fixture restored.\n"; exit;
}
if(file_exists($path))throw new RuntimeException('Clean up previous invitation fixture first');
$state=['settings'=>get_option(OPTION),'posts'=>[],'pages'=>[]]; file_put_contents($path,json_encode($state));
foreach(['nb','en','es'] as $lang) {
    $id=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Invitation browser '.$lang]);
    $state['posts'][]=$id; $state['pages'][$lang]=['id'=>$id,'url'=>get_permalink($id)];
    file_put_contents($path,json_encode($state)); update_post_meta($id,'_sa_lang',$lang);
}
$settings=options(); $settings['enabled']=true; $settings['invitations']=invitation_defaults(); $settings['context_rules']=[];
update_option(OPTION,$settings); echo "Invitation fixture prepared.\n";
