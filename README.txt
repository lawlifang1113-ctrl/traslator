AI Multilingual Speech Translator - Background + Text Input Fix

Apply this update to your existing project:
1. Make a backup of your current project folder.
2. Copy index.php into the old project root and replace the old index.php.
3. Copy css/e-bot.css into the old css folder and replace the old file.
4. Copy js/app.js into the old js folder and replace the old file.
5. Copy images/chat-background.jpg into the old images folder (create images if needed).
6. Refresh the page with Ctrl+F5.

What changed:
- Makes text in the message input visible (white text and caret on dark field) and keeps the input above background layers.
- Adds a Background button in the header. Choose an image from your device; it updates both the conversation area and bottom control panel.
- The selected background is saved in this browser using localStorage. No image is uploaded to a server.
- Default background is the picture you supplied.

To change it again, click Background and choose another image. To return to the supplied default, clear this site's localStorage entry named translator_custom_background_v1 in browser developer tools.
