<?php
require_once __DIR__ . '/php/name_config.php';
$settingsAllowed = app_settings_allowed();
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#2563eb"><title>AI Multilingual Speech Translator</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="css/e-bot.css">
</head>
<body>
<header class="topbar">
  <div class="brand"><span class="brand-icon"><i class="fa fa-language"></i></span><div><h1>AI Multilingual Speech Translator</h1><p>Real-time Voice &amp; Text Translation</p></div></div>
  <div class="header-actions">
    <button class="header-btn" id="clearBtn" type="button"><i class="fa fa-trash-o"></i><span>Clear</span></button>
    <button class="header-btn" id="autoSpeakBtn" type="button" aria-pressed="true"><i class="fa fa-volume-up"></i><span>Auto Speak</span></button>
    <button class="header-btn" id="changeBackgroundBtn" type="button"><i class="fa fa-picture-o"></i><span>Background</span></button>
    <button class="header-btn" id="themeToggleBtn" type="button" aria-pressed="false"><i class="fa fa-moon-o"></i><span>Dark Mode</span></button>
    <input id="backgroundFileInput" type="file" accept="image/*" hidden>
    <?php if ($settingsAllowed): ?><button class="header-btn" id="settingsBtn" type="button"><i class="fa fa-cog"></i><span>Settings</span></button><?php endif; ?>
  </div>
</header>
<main class="conversation-wrap"><section class="conversation" id="conversation" aria-live="polite">
  <div class="welcome-card" id="welcomeCard"><div class="welcome-icon"><i class="fa fa-comments-o"></i></div><h2>Start a conversation</h2><p>Select Language A and Language B below, then tap <strong>Start Listening</strong> or type a message.</p><p>Tap a direction pill (or press <kbd>Space</kbd> on desktop) to switch who is speaking.</p><p>Tap any translated card to hear it spoken aloud again.</p></div>
</section></main>
<footer class="control-panel">
  <div class="control-inner">
    <div class="language-row"><label class="sr-only" for="languageA">Language A</label><select id="languageA"></select><button id="swapBtn" class="swap-btn" type="button" title="Swap languages" aria-label="Swap languages"><i class="fa fa-exchange"></i></button><label class="sr-only" for="languageB">Language B</label><select id="languageB"></select></div>
    <div class="direction-row"><button class="direction-btn" id="directionBA" type="button"></button><button class="mic-btn" id="micBtn" type="button"><i class="fa fa-microphone"></i><span>Start Listening</span></button><button class="direction-btn" id="directionAB" type="button"></button></div>
    <form class="text-row" id="translateForm"><label class="sr-only" for="messageInput">Message to translate</label><input id="messageInput" maxlength="2000" autocomplete="off" placeholder="Type a message to translate..."><button class="send-btn" id="sendBtn" type="submit" aria-label="Send"><i class="fa fa-paper-plane"></i></button></form>
  </div>
</footer>
<?php if ($settingsAllowed): ?>
<div class="modal-backdrop" id="settingsModal" hidden><section class="settings-modal" role="dialog" aria-modal="true" aria-labelledby="settingsTitle"><div class="modal-head"><h2 id="settingsTitle">API &amp; Model Settings</h2><button id="closeSettings" class="icon-btn" type="button" aria-label="Close"><i class="fa fa-times"></i></button></div>
<form id="settingsForm"><label>Google Gemini API Key<div class="password-wrap"><input id="apiKey" type="password" autocomplete="new-password" placeholder="Leave blank to keep the existing API key"><button type="button" id="toggleKey" class="icon-btn" aria-label="Show or hide API key"><i class="fa fa-eye"></i></button></div></label><p class="key-status" id="keyStatus">Checking API key status…</p>
<label>Primary Model<select id="primaryModel"><option value="gemini-3.5-flash-lite">Gemini 3.5 Flash-Lite</option><option value="gemini-3.8-flash">Gemini 3.8 Flash</option><option value="gemini-3.1-flash-lite">Gemini 3.1 Flash-Lite</option></select></label>
<label>Fallback Model<select id="fallbackModel"><option value="gemini-3.1-flash-lite">Gemini 3.1 Flash-Lite</option><option value="gemini-3.5-flash-lite">Gemini 3.5 Flash-Lite</option><option value="gemini-3.8-flash">Gemini 3.8 Flash</option><option value="none">None (Disabled)</option></select></label>
<div class="modal-actions"><button type="button" class="secondary-btn" id="testApiBtn">Test API Connection</button><button type="submit" class="primary-btn">Save</button></div><div class="status-box" id="settingsStatus" role="status"></div></form></section></div>
<?php endif; ?>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script>window.APP_CONFIG = <?= json_encode(['languages'=>APP_LANGUAGES,'defaultA'=>'zh-CN','defaultB'=>'en-US','settingsAllowed'=>$settingsAllowed], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="js/config.js?v=3"></script><script src="js/utils.js?v=3"></script><script src="js/app.js?v=3"></script>
</body></html>
