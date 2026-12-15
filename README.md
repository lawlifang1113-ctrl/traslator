# AI Multilingual Speech Translator

A PHP 8.3+ / Vanilla JavaScript voice-and-text translator following the supplied project specification. It uses the browser Web Speech API for speech recognition and speech synthesis, and sends translation requests from PHP to the Google Gemini API. No database is used.

## Requirements

- PHP 8.3 or newer
- Apache (XAMPP or cPanel)
- PHP cURL and JSON extensions enabled
- Google Chrome or Microsoft Edge (speech recognition support varies by browser and operating system)
- A valid Gemini API key

## XAMPP installation

1. Copy the `AI-Multilingual-Speech-Translator` folder into `C:\xampp\htdocs\`.
2. Copy `ebot_config.ini.txt` to `ebot_config.ini` in the project root (same folder as `index.php`).
3. Open `ebot_config.ini` and replace `YOUR-API-KEY` with your own Gemini API key. Keep the key private.
4. Start Apache in the XAMPP Control Panel.
5. Open `http://localhost/AI-Multilingual-Speech-Translator/`.
6. On localhost, Settings is available. Use **Test API Connection** and **Save** after entering your key.

The API key is read only by PHP. It is never sent to frontend JavaScript. The INI file is blocked by the root `.htaccess` file when Apache is configured to honor overrides.

## cPanel deployment

1. Upload the project files to your hosting account.
2. Use PHP 8.3+ and enable cURL and JSON.
3. Configure HTTPS.
4. Prefer placing `ebot_config.ini` outside `public_html`. Set the server environment variable `EBOT_CONFIG_PATH` to its absolute path. If the hosting provider does not support environment variables, place it in the project root and verify the `.htaccess` protection is active.
5. Keep `ALLOW_WEB_SETTINGS = 'false'` on public hosting. Public web settings are disabled unless explicitly enabled in the INI file.
6. Do not expose the API key in source control or public support screenshots.

## Configuration

`ebot_config.ini` is the runtime configuration file. `ebot_config.ini.txt` is a safe template and is not read automatically. Available values:

- `API_KEY`: your Gemini API key
- `MODEL`: primary model
- `FALLBACK_MODEL`: fallback model or `none`
- `ENDPOINT`: Gemini API model endpoint base URL
- `TIMEOUT`: request timeout in seconds
- `ALLOW_WEB_SETTINGS`: `true` or `false` (localhost settings are allowed automatically)

The model identifiers are configurable and are initialized to the identifiers requested in the supplied specification. Confirm that the selected model IDs are enabled for your Gemini API project.

## Features

- Exactly 15 configured languages
- Two selectable translation directions and language swap
- Manual text translation (up to 2,000 characters)
- Browser microphone speech recognition with interim text where supported
- Browser speech synthesis, Auto Speak / Mute, and manual replay
- Clear conversation while preserving the welcome card and language selections
- Spacebar direction switch outside form controls
- Localhost API/model settings modal, API test, and settings save
- Primary model with eligible-error fallback
- Responsive desktop, tablet, and mobile layout

## Important browser notes

- Microphone access generally requires `localhost` or HTTPS and user permission.
- Speech recognition availability, supported languages, and continuous recognition behavior depend on the browser and operating system. Chrome/Edge are the intended browsers.
- Speech synthesis voices are supplied by the user's operating system/browser. If an exact regional voice is unavailable, the app tries a matching base-language voice and then the browser default.
- A working Gemini API key and an API model ID enabled for that key are required for real translations.

## Project structure

```text
AI-Multilingual-Speech-Translator/
  index.php
  main.php
  ebot_config.ini.txt
  .htaccess
  css/e-bot.css
  js/app.js
  js/config.js
  js/utils.js
  php/name_config.php
  php/php_utils_revised.php
  php/.htaccess
  README.md
```

## Troubleshooting

- **Gemini key not configured:** ensure `ebot_config.ini` exists and contains a valid key.
- **cURL error:** enable the PHP cURL extension and restart Apache/PHP.
- **403 for Settings on public hosting:** expected unless `ALLOW_WEB_SETTINGS` is explicitly enabled.
- **Microphone blocked:** allow microphone access and use localhost or HTTPS.
- **Speech recognition unsupported:** open the app in a supported version of Chrome or Edge.
- **Model not found / permission error:** verify the model ID is currently available to your Gemini API project.

No MySQL, MariaDB, SQLite, user accounts, history storage, payment, or extra application pages are included.
