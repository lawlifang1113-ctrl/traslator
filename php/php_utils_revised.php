<?php
require_once __DIR__ . '/name_config.php';
function app_read_config(): array {
    $path = app_config_path();
    if (!is_file($path) || !is_readable($path)) return [];
    $cfg = @parse_ini_file($path, false, INI_SCANNER_RAW);
    return is_array($cfg) ? array_map(static fn($v) => trim((string)$v, " '\""), $cfg) : [];
}
function app_write_config(array $new): bool {
    $old = app_read_config();
    $merged = array_merge([
      'API_KEY'=>'','MODEL'=>'gemini-3.8-flash','FALLBACK_MODEL'=>'gemini-3.1-flash-lite',
      'ENDPOINT'=>'https://generativelanguage.googleapis.com/v1beta/models','TIMEOUT'=>'30','ALLOW_WEB_SETTINGS'=>'false'
    ], $old, $new);
    $content = "[api]\n";
    foreach ($merged as $key=>$value) {
        $value = str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", '', ''], (string)$value);
        $content .= $key . " = '" . $value . "'\n";
    }
    $path = app_config_path();
    $dir = dirname($path);
    if (!is_dir($dir) || !is_writable($dir)) return false;
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $content, LOCK_EX) === false) return false;
    @chmod($tmp, 0600);
    return rename($tmp, $path);
}
function app_json(array $data, int $status=200): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit;
}
function app_gemini_request(string $model, string $apiKey, string $endpoint, int $timeout, string $prompt): array {
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is not enabled.');
    $url = rtrim($endpoint, '/') . '/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
    $payload = ['contents'=>[['parts'=>[['text'=>$prompt]]]],'generationConfig'=>['temperature'=>0.15]];
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode($payload, JSON_UNESCAPED_UNICODE),CURLOPT_CONNECTTIMEOUT=>min(10,$timeout),CURLOPT_TIMEOUT=>$timeout]);
    $started = microtime(true); $body = curl_exec($ch); $curlError = curl_error($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $latency = (int)round((microtime(true)-$started)*1000); curl_close($ch);
    if ($body === false) return ['ok'=>false,'status'=>0,'error'=>'Network error: '.$curlError,'latency_ms'=>$latency];
    $json = json_decode($body, true);
    if ($status < 200 || $status >= 300) {
        $message = $json['error']['message'] ?? ('Gemini returned HTTP '.$status);
        return ['ok'=>false,'status'=>$status,'error'=>$message,'latency_ms'=>$latency];
    }
    $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if (!is_string($text) || trim($text)==='') return ['ok'=>false,'status'=>$status,'error'=>'The model returned an empty response.','latency_ms'=>$latency];
    return ['ok'=>true,'status'=>$status,'text'=>trim($text),'latency_ms'=>$latency];
}
function app_translate_with_models(string $text, string $source, string $target, array $cfg): array {
    $key = (string)($cfg['API_KEY'] ?? '');
    if ($key === '') throw new RuntimeException('Gemini API key is not configured. Add it to ebot_config.ini.');
    $endpoint = (string)($cfg['ENDPOINT'] ?? 'https://generativelanguage.googleapis.com/v1beta/models');
    if (!str_starts_with($endpoint, 'https://')) throw new RuntimeException('The Gemini endpoint must use HTTPS.');
    $timeout = max(5,min(90,(int)($cfg['TIMEOUT'] ?? 30)));
    $primary = (string)($cfg['MODEL'] ?? 'gemini-3.8-flash');
    $fallback = (string)($cfg['FALLBACK_MODEL'] ?? 'gemini-3.1-flash-lite');
    $sourceName = APP_LANGUAGES[$source]['name']; $targetName = APP_LANGUAGES[$target]['name'];
    $prompt = "You are a professional translator. Translate the following text from {$sourceName} ({$source}) into {$targetName} ({$target}). Preserve the original meaning, context, names, numbers, punctuation, tone, and sentence meaning. Return only the translated text, without explanations or quotation marks.\n\nTEXT:\n".$text;
    $first = app_gemini_request($primary,$key,$endpoint,$timeout,$prompt);
    if ($first['ok']) return ['text'=>$first['text'],'model_used'=>$primary,'fallback_used'=>false,'latency_ms'=>$first['latency_ms']];
    $status = (int)$first['status'];
    $eligible = in_array($status,[0,408,429,500,502,503,504],true) || $status >= 500;
    if ($fallback !== '' && strtolower($fallback)!=='none' && $fallback !== $primary && $eligible) {
        $second = app_gemini_request($fallback,$key,$endpoint,$timeout,$prompt);
        if ($second['ok']) return ['text'=>$second['text'],'model_used'=>$fallback,'fallback_used'=>true,'latency_ms'=>$first['latency_ms']+$second['latency_ms']];
        throw new RuntimeException('Primary model failed: '.$first['error'].' Fallback model failed: '.$second['error']);
    }
    throw new RuntimeException($first['error'], $status);
}
