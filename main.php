<?php
require_once __DIR__ . '/php/php_utils_revised.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') app_json(['success'=>false,'error'=>'POST requests only.'],405);
$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) $data = $_POST;
$action = (string)($data['action'] ?? 'translate');
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest' || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') || $raw !== '';
if (!$isAjax) app_json(['success'=>false,'error'=>'AJAX/JSON requests only.'],403);
$settingsActions = ['get_settings','save_settings','test_connection'];
if (in_array($action,$settingsActions,true) && !app_settings_allowed()) app_json(['success'=>false,'error'=>'Web settings are disabled on this host.'],403);
$cfg = app_read_config();
try {
 if ($action === 'get_settings') {
   app_json(['success'=>true,'has_api_key'=>!empty($cfg['API_KEY']),'masked_api_key'=>empty($cfg['API_KEY'])?'Not configured':'••••••••'.substr($cfg['API_KEY'],-4),'model'=>$cfg['MODEL']??'gemini-3.8-flash','fallback_model'=>$cfg['FALLBACK_MODEL']??'gemini-3.1-flash-lite']);
 }
 if ($action === 'save_settings') {
   $models=['gemini-3.5-flash-lite','gemini-3.8-flash','gemini-3.1-flash-lite'];
   $primary=(string)($data['primary_model']??''); $fallback=(string)($data['fallback_model']??'');
   if (!in_array($primary,$models,true) || !in_array($fallback,array_merge($models,['none']),true)) app_json(['success'=>false,'error'=>'Invalid model selection.'],400);
   $updates=['MODEL'=>$primary,'FALLBACK_MODEL'=>$fallback];
   $newKey=trim((string)($data['api_key']??'')); if ($newKey!=='') { if (strlen($newKey)>500 || preg_match('/[\r\n]/',$newKey)) app_json(['success'=>false,'error'=>'Invalid API key format.'],400); $updates['API_KEY']=$newKey; }
   if (!app_write_config($updates)) app_json(['success'=>false,'error'=>'Could not write configuration. Check folder permissions or EBOT_CONFIG_PATH.'],500);
   $saved=app_read_config(); app_json(['success'=>true,'message'=>'Settings saved.','masked_api_key'=>empty($saved['API_KEY'])?'Not configured':'••••••••'.substr($saved['API_KEY'],-4)]);
 }
 if ($action === 'test_connection') {
   $testCfg=$cfg; $newKey=trim((string)($data['api_key']??'')); if ($newKey!=='') $testCfg['API_KEY']=$newKey;
   $model=(string)($data['primary_model']??($cfg['MODEL']??'gemini-3.8-flash'));
   if (!in_array($model,['gemini-3.5-flash-lite','gemini-3.8-flash','gemini-3.1-flash-lite'],true)) app_json(['success'=>false,'error'=>'Invalid model selection.'],400);
   $testCfg['MODEL']=$model; $testCfg['FALLBACK_MODEL']=(string)($data['fallback_model']??($cfg['FALLBACK_MODEL']??'none'));
   $result=app_translate_with_models('Hello. Please return this greeting in the same language.','en-US','en-US',$testCfg);
   app_json(['success'=>true,'message'=>'Gemini connection successful.','model_used'=>$result['model_used'],'fallback_used'=>$result['fallback_used'],'latency_ms'=>$result['latency_ms']]);
 }
 if ($action !== 'translate') app_json(['success'=>false,'error'=>'Unknown action.'],400);
 $text=trim((string)($data['text']??'')); $source=(string)($data['source_language']??''); $target=(string)($data['target_language']??'');
 if ($text==='') app_json(['success'=>false,'error'=>'Please enter or speak a message.'],400);
 if (mb_strlen($text,'UTF-8')>2000) app_json(['success'=>false,'error'=>'Input exceeds the 2,000-character limit.'],413);
 if (!isset(APP_LANGUAGES[$source],APP_LANGUAGES[$target])) app_json(['success'=>false,'error'=>'Unsupported language selection.'],400);
 if ($source===$target) app_json(['success'=>false,'error'=>'Source and target languages must be different.'],400);
 $result=app_translate_with_models($text,$source,$target,$cfg);
 app_json(['success'=>true,'translated_text'=>$result['text'],'translation_language'=>APP_LANGUAGES[$target]['name'],'speech_lang_code'=>APP_LANGUAGES[$target]['speech'],'speech_rate'=>1,'model_used'=>$result['model_used'],'fallback_used'=>$result['fallback_used']]);
} catch (Throwable $e) {
 $code=(int)$e->getCode(); $http= in_array($code,[400,401,403,404,429],true)?($code===429?429:502):502;
 $msg=$e->getMessage();
 if (str_contains(strtolower($msg),'api key is not configured') || str_contains(strtolower($msg),'configuration')) $http=500;
 if (str_contains(strtolower($msg),'timeout')) $http=504;
 app_json(['success'=>false,'error'=>$msg],$http);
}
