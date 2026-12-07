<?php
/** Disposable fixture for the levels tests, with explicit cleanup. */
require_once '/tmp/salsanor-phase-b-wp/wp-load.php';
if (wp_get_environment_type() !== 'local' || !str_contains(ABSPATH,'salsanor-phase-b-wp')) throw new RuntimeException('Disposable fixture required');
$file = '/tmp/sa-course-levels-state.json';
$mu = ABSPATH . 'wp-content/mu-plugins/course-levels.php';
if (($argv[1] ?? '') === 'cleanup') {
    $state = json_decode(file_get_contents($file), true);
    update_option(SalsaNor\Assistant\OPTION, $state['options']);
    foreach ($state['ids'] as $id) wp_delete_post($id, true);
    delete_option('_sa_levels_fixture'); unlink($mu); unlink($file); return;
}
if (file_exists($file)) throw new RuntimeException('Previous level fixture needs cleanup');
if (class_exists('RegiNor\\Lite\\Frontend\\Catalog')) throw new RuntimeException('Do not replace installed RegiNor');
require_once __DIR__ . '/course-levels-provider.php';
register_post_type('rnl_level', ['public'=>false, 'capability_type'=>'post', 'map_meta_cap'=>true]);
$state = ['options'=>SalsaNor\Assistant\options(), 'ids'=>[], 'levels'=>[], 'pages'=>[]];
foreach (['beginner','same-name','unused'] as $key) {
    $name = $key === 'unused' ? 'Øvet 2' : 'Nybegynner';
    $id=wp_insert_post(['post_type'=>'rnl_level','post_status'=>'draft','post_title'=>$name]);
    $state['levels'][$key]=$id; $state['ids'][]=$id;
    $data=['title'=>$name,'description'=>'For deg som vil lære grunnleggende trinn.','sort_order'=>1];
    foreach (['nb'=>[$name,$data['description']], 'en'=>['Beginner','Learn the basic steps.'], 'es'=>['Principiante','Aprende los pasos básicos.']] as $lang=>$texts) $data['translations'][$lang]=['title'=>$texts[0],'description'=>$texts[1],'sort_order'=>1];
    update_post_meta($id,'_sa_level_data',$data);
}
$settings=$state['options'];$settings['context_rules']=[];$settings['course_levels']=[];$settings['enabled']=true;
foreach (['nb','en','es'] as $lang) {
    $id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Level course '.$lang]);
    update_post_meta($id,'_sa_lang',$lang);$state['ids'][]=$id;$state['pages'][$lang]=$id;$settings['pages']['courses'][$lang]=$id;
}
$start=SalsaNor\Assistant\now()->modify('+10 days')->setTime(18,0);$end=$start->modify('+1 hour');
$group=['id'=>101,'period_id'=>11,'title'=>'Salsa','status'=>'available','level_id'=>$state['levels']['beginner'],'level_order'=>1,'registration_url'=>'https://www.letsreg.com/no/register/synthetic',
    'prerequisites'=>['nb'=>'Du trenger ingen danseerfaring.','en'=>'No dance experience required.','es'=>'No necesitas experiencia de baile.'],
    'first'=>$start->format(DATE_ATOM),'last'=>$end->format(DATE_ATOM),'sessions'=>[['starts_at'=>$start->format(DATE_ATOM),'ends_at'=>$end->format(DATE_ATOM),'timezone'=>'Europe/Oslo','venue'=>'Testhallen']]];
$other=$group;$other['id']=202;$other['title']='Rueda';$other['prerequisites']=['nb'=>'Du bør kunne grunntrinn fra salsa.','en'=>'You should know basic salsa steps.','es'=>'Debes conocer los pasos básicos de salsa.'];
$same=$group;$same['id']=303;$same['title']='Bachata';$same['level_id']=$state['levels']['same-name'];
$period=['id'=>11,'title'=>'Vår','timezone'=>'Europe/Oslo','first'=>$start->format(DATE_ATOM),'last'=>$end->format(DATE_ATOM)];
$catalog=['now'=>SalsaNor\Assistant\now()->getTimestamp(),'expires_at'=>SalsaNor\Assistant\now()->getTimestamp()+60,'periods'=>[11=>$period],'groups'=>[$group,$other,$same]];
file_put_contents($file,json_encode($state));
file_put_contents($mu,"<?php require " . var_export(__DIR__ . '/course-levels-provider.php',true) . ";\n");
update_option('_sa_levels_fixture',['catalog'=>$catalog,'pages'=>$state['pages']]);
update_option(SalsaNor\Assistant\OPTION,$settings);
echo json_encode(['levels'=>$state['levels'],'pages'=>$state['pages']]);
