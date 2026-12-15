'use strict';
(() => {
 const cfg=window.APP_CONFIG, defaults=window.TRANSLATOR_DEFAULTS, U=window.AppUtils;
 const $=id=>document.getElementById(id); const conversation=$('conversation'), langA=$('languageA'), langB=$('languageB'), input=$('messageInput');
 let direction='AB', listening=false, recognition=null, interimNode=null, submitting=false, autoSpeak=true, voices=[], voiceFallbackNotified=false, lastFinal='';
 const labels=cfg.languages;
 function fillLanguages(){ for(const [id,selected] of [[langA,defaults.languageA],[langB,defaults.languageB]]){id.innerHTML='';Object.entries(labels).forEach(([code,item])=>{const op=document.createElement('option');op.value=code;op.textContent=item.name;id.appendChild(op);});id.value=selected;} }
 function sourceTarget(){return direction==='AB'?{source:langA.value,target:langB.value}:{source:langB.value,target:langA.value};}
 function renderDirections(){ $('directionAB').textContent=`${labels[langA.value].label} → ${labels[langB.value].label}`; $('directionBA').textContent=`${labels[langB.value].label} → ${labels[langA.value].label}`; $('directionAB').classList.toggle('active',direction==='AB'); $('directionBA').classList.toggle('active',direction==='BA'); }
 function ensureDifferent(changed){if(langA.value===langB.value){const available=Object.keys(labels).find(k=>k!==langA.value);if(changed==='A')langB.value=available;else langA.value=available;U.toast('The two languages must be different.');}renderDirections();if(listening)restartRecognition();}
 function addMessage(kind,text,extra){const node=U.message(kind,text,extra);conversation.appendChild(node);conversation.scrollTop=conversation.scrollHeight;return node;}
 function loading(){const node=document.createElement('div');node.className='loading-message';node.innerHTML='<span class="spinner"></span> Translating…';conversation.appendChild(node);conversation.scrollTop=conversation.scrollHeight;return node;}
 async function translate(text){if(submitting)return;const {source,target}=sourceTarget();if(!text.trim())return;if(text.length>defaults.maxLength){U.toast('Maximum input length is 2,000 characters.');return;}submitting=true;$('sendBtn').disabled=true;addMessage('original',text);const wait=loading();try{const response=await fetch(defaults.endpoint,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({action:'translate',text,source_language:source,target_language:target})});const data=await response.json();wait.remove();if(!response.ok||!data.success)throw new Error(data.error||'Translation failed.');addMessage('translated',data.translated_text,{language:data.speech_lang_code});if(autoSpeak)speak(data.translated_text,data.speech_lang_code); }catch(err){wait.remove();addMessage('error',err.message||'Unable to translate this message.');}finally{submitting=false;$('sendBtn').disabled=false;}}
 function clearConversation(){conversation.querySelectorAll('.message,.loading-message,.interim-message').forEach(n=>n.remove());lastFinal='';if(recognition&&listening){try{recognition.stop();}catch(e){}}}
 function updateMic(){const btn=$('micBtn');btn.classList.toggle('listening',listening);btn.innerHTML=listening?'<i class="fa fa-microphone"></i><span>Listening</span>':'<i class="fa fa-microphone"></i><span>Start Listening</span>';btn.setAttribute('aria-pressed',String(listening));}
 function removeInterim(){if(interimNode){interimNode.remove();interimNode=null;}}
 function setupRecognition(){const SR=window.SpeechRecognition||window.webkitSpeechRecognition;if(!SR){U.toast('Speech recognition is not supported. Use Google Chrome or Microsoft Edge.');return null;}const rec=new SR();rec.continuous=true;rec.interimResults=true;rec.maxAlternatives=1;rec.onresult=e=>{let interim='',final='';for(let i=e.resultIndex;i<e.results.length;i++){const phrase=e.results[i][0].transcript;if(e.results[i].isFinal)final+=phrase;else interim+=phrase;}if(interim){if(!interimNode){interimNode=document.createElement('div');interimNode.className='interim-message';conversation.appendChild(interimNode);}interimNode.textContent='Listening: '+interim;conversation.scrollTop=conversation.scrollHeight;}if(final.trim()){removeInterim();const normalized=final.trim();if(normalized!==lastFinal){lastFinal=normalized;translate(normalized);}}};rec.onerror=e=>{const map={'not-allowed':'Microphone permission was denied.','audio-capture':'No microphone is available.',network:'Speech recognition network error.','no-speech':'No speech was detected.',aborted:'Speech recognition was stopped.'};if(e.error!=='aborted')U.toast(map[e.error]||`Speech recognition error: ${e.error}`);};rec.onend=()=>{if(listening){try{rec.lang=sourceTarget().source;rec.start();}catch(e){listening=false;updateMic();}}};return rec;}
 function startListening(){if(!recognition)recognition=setupRecognition();if(!recognition)return;const {source}=sourceTarget();recognition.lang=source;listening=true;updateMic();try{recognition.start();}catch(e){listening=false;updateMic();U.toast('Could not start microphone recognition.');}}
 function stopListening(){listening=false;if(recognition){try{recognition.stop();}catch(e){}}removeInterim();updateMic();}
 function restartRecognition(){if(!listening)return;const rec=recognition;listening=false;try{rec.stop();}catch(e){}setTimeout(()=>{if(!listening){listening=true;updateMic();try{rec.lang=sourceTarget().source;rec.start();}catch(e){listening=false;updateMic();}}},250);}
 function speak(text,language){if(!('speechSynthesis'in window)){U.toast('Speech synthesis is not supported in this browser.');return;}window.speechSynthesis.cancel();const utterance=new SpeechSynthesisUtterance(text);const lang=language||sourceTarget().target;utterance.lang=lang;utterance.rate=1;const exact=voices.find(v=>v.lang.toLowerCase()===lang.toLowerCase());const base=lang.split('-')[0].toLowerCase();const matching=voices.find(v=>v.lang.toLowerCase().split('-')[0]===base);if(exact)utterance.voice=exact;else if(matching)utterance.voice=matching;else{if(!voiceFallbackNotified){U.toast('No matching voice is installed. Using the browser default voice.');voiceFallbackNotified=true;}}window.speechSynthesis.speak(utterance);}
 function loadVoices(){voices=window.speechSynthesis?.getVoices?.()||[];} if('speechSynthesis'in window){loadVoices();window.speechSynthesis.onvoiceschanged=loadVoices;}
 // Background picker: chosen image is stored only in this browser (localStorage).
 // Light/Dark theme toggle. Preference is saved locally in this browser.
 const themeButton=$('themeToggleBtn');
 const themeKey='translator_theme_preference_v1';
 function applyTheme(theme){
   const selected=theme==='dark'?'dark':'light';
   document.documentElement.dataset.theme=selected;
   if(themeButton){
     const dark=selected==='dark';
     themeButton.innerHTML=dark?'<i class="fa fa-sun-o"></i><span>Light Mode</span>':'<i class="fa fa-moon-o"></i><span>Dark Mode</span>';
     themeButton.setAttribute('aria-pressed',String(dark));
     themeButton.setAttribute('title',dark?'Switch to light mode':'Switch to dark mode');
   }
 }
 let savedTheme='light';
 try{savedTheme=localStorage.getItem(themeKey)||'light';}catch(e){}
 applyTheme(savedTheme);
 themeButton?.addEventListener('click',()=>{
   const next=document.documentElement.dataset.theme==='dark'?'light':'dark';
   applyTheme(next);
   try{localStorage.setItem(themeKey,next);}catch(e){}
 });

 const bgButton=$('changeBackgroundBtn'), bgInput=$('backgroundFileInput');
 const bgKey='translator_custom_background_v1';
 function applyBackground(dataUrl){document.documentElement.style.setProperty('--user-chat-bg',`url(\"${dataUrl}\")`);}
 try{const savedBg=localStorage.getItem(bgKey);if(savedBg)applyBackground(savedBg);}catch(e){}
 bgButton?.addEventListener('click',()=>bgInput?.click());
 bgInput?.addEventListener('change',()=>{const file=bgInput.files&&bgInput.files[0];if(!file)return;if(!file.type.startsWith('image/')){U.toast('Please choose an image file.');bgInput.value='';return;}if(file.size>5*1024*1024){U.toast('Please choose an image smaller than 5 MB.');bgInput.value='';return;}const reader=new FileReader();reader.onload=()=>{const data=String(reader.result);applyBackground(data);try{localStorage.setItem(bgKey,data);U.toast('Background changed and saved in this browser.');}catch(e){U.toast('Background changed, but could not be saved permanently.');}};reader.onerror=()=>U.toast('Could not read that image.');reader.readAsDataURL(file);});
 $('translateForm').addEventListener('submit',e=>{e.preventDefault();const text=input.value.trim();if(!text)return;input.value='';translate(text);});
 $('micBtn').addEventListener('click',()=>listening?stopListening():startListening());
 $('directionAB').addEventListener('click',()=>{if(direction!=='AB'){direction='AB';renderDirections();restartRecognition();}});$('directionBA').addEventListener('click',()=>{if(direction!=='BA'){direction='BA';renderDirections();restartRecognition();}});
 langA.addEventListener('change',()=>ensureDifferent('A'));langB.addEventListener('change',()=>ensureDifferent('B'));
 $('swapBtn').addEventListener('click',()=>{const old=langA.value;langA.value=langB.value;langB.value=old;renderDirections();restartRecognition();});
 $('clearBtn').addEventListener('click',clearConversation);
 $('autoSpeakBtn').addEventListener('click',()=>{autoSpeak=!autoSpeak;$('autoSpeakBtn').innerHTML=autoSpeak?'<i class="fa fa-volume-up"></i><span>Auto Speak</span>':'<i class="fa fa-volume-off"></i><span>Muted</span>';$('autoSpeakBtn').setAttribute('aria-pressed',String(autoSpeak));if(!autoSpeak&&window.speechSynthesis)window.speechSynthesis.cancel();});
 document.addEventListener('keydown',e=>{if(e.code==='Space'&&!e.repeat){const tag=e.target.tagName;if(!['INPUT','TEXTAREA','SELECT','BUTTON'].includes(tag)&&!e.target.isContentEditable){e.preventDefault();direction=direction==='AB'?'BA':'AB';renderDirections();restartRecognition();}}if(e.key==='Escape')closeSettings();});
 function closeSettings(){const modal=$('settingsModal');if(modal)modal.hidden=true;}
 if(cfg.settingsAllowed){const modal=$('settingsModal');$('settingsBtn').addEventListener('click',()=>{modal.hidden=false;loadSettings();});$('closeSettings').addEventListener('click',closeSettings);modal.addEventListener('click',e=>{if(e.target===modal)closeSettings();});$('toggleKey').addEventListener('click',()=>{const key=$('apiKey');key.type=key.type==='password'?'text':'password';$('toggleKey').innerHTML=key.type==='password'?'<i class="fa fa-eye"></i>':'<i class="fa fa-eye-slash"></i>';});
 async function settingsRequest(payload){const res=await fetch(defaults.endpoint,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)});const data=await res.json();if(!res.ok||!data.success)throw new Error(data.error||'Settings request failed.');return data;}
 async function loadSettings(){try{const d=await settingsRequest({action:'get_settings'});$('keyStatus').textContent='Current API key: '+d.masked_api_key;$('primaryModel').value=d.model;$('fallbackModel').value=d.fallback_model;}catch(e){$('keyStatus').textContent=e.message;}}
 $('settingsForm').addEventListener('submit',async e=>{e.preventDefault();const status=$('settingsStatus');status.textContent='Saving…';try{const d=await settingsRequest({action:'save_settings',api_key:$('apiKey').value,primary_model:$('primaryModel').value,fallback_model:$('fallbackModel').value});$('apiKey').value='';$('keyStatus').textContent='Current API key: '+d.masked_api_key;status.textContent=d.message;}catch(err){status.textContent=err.message;}});
 $('testApiBtn').addEventListener('click',async()=>{const status=$('settingsStatus');status.textContent='Testing connection…';try{const d=await settingsRequest({action:'test_connection',api_key:$('apiKey').value,primary_model:$('primaryModel').value,fallback_model:$('fallbackModel').value});status.textContent=`${d.message} Model: ${d.model_used}. Latency: ${d.latency_ms} ms. Fallback used: ${d.fallback_used?'Yes':'No'}.`;}catch(err){status.textContent=err.message;}});
 }
 fillLanguages();renderDirections();updateMic();
 window.Translator={speak};
})();
