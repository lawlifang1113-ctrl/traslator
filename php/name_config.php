<?php
const APP_LANGUAGES = [
 'en-US'=>['name'=>'English (United States)','label'=>'English (US)','speech'=>'en-US'],
 'en-GB'=>['name'=>'English (United Kingdom)','label'=>'English (UK)','speech'=>'en-GB'],
 'zh-CN'=>['name'=>'Chinese Simplified','label'=>'简体中文','speech'=>'zh-CN'],
 'zh-TW'=>['name'=>'Chinese Traditional','label'=>'繁體中文','speech'=>'zh-TW'],
 'ms-MY'=>['name'=>'Malay','label'=>'Bahasa Melayu','speech'=>'ms-MY'],
 'ja-JP'=>['name'=>'Japanese','label'=>'日本語','speech'=>'ja-JP'],
 'ko-KR'=>['name'=>'Korean','label'=>'한국어','speech'=>'ko-KR'],
 'th-TH'=>['name'=>'Thai','label'=>'ไทย','speech'=>'th-TH'],
 'id-ID'=>['name'=>'Indonesian','label'=>'Bahasa Indonesia','speech'=>'id-ID'],
 'fr-FR'=>['name'=>'French','label'=>'Français','speech'=>'fr-FR'],
 'es-ES'=>['name'=>'Spanish','label'=>'Español','speech'=>'es-ES'],
 'de-DE'=>['name'=>'German','label'=>'Deutsch','speech'=>'de-DE'],
 'ar-SA'=>['name'=>'Arabic','label'=>'العربية','speech'=>'ar-SA'],
 'vi-VN'=>['name'=>'Vietnamese','label'=>'Tiếng Việt','speech'=>'vi-VN'],
 'pt-PT'=>['name'=>'Portuguese','label'=>'Português','speech'=>'pt-PT'],
];
function app_is_localhost(): bool {
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    return $host === 'localhost' || str_starts_with($host, 'localhost:') || $host === '127.0.0.1' || str_starts_with($host, '127.0.0.1:') || $host === '[::1]' || str_starts_with($host, '[::1]:');
}
function app_config_path(): string {
    $external = getenv('EBOT_CONFIG_PATH');
    return $external ? $external : dirname(__DIR__) . '/ebot_config.ini';
}
function app_settings_allowed(): bool {
    if (app_is_localhost()) return true;
    $cfg = @parse_ini_file(app_config_path(), false, INI_SCANNER_RAW);
    return is_array($cfg) && filter_var(trim((string)($cfg['ALLOW_WEB_SETTINGS'] ?? 'false'), " '\""), FILTER_VALIDATE_BOOLEAN);
}
