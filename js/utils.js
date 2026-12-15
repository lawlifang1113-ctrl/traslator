'use strict';
window.AppUtils = {
  escapeHTML(value) { return String(value).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch])); },
  toast(message, duration=3200) { const el=document.getElementById('toast'); if(!el)return; el.textContent=message; el.classList.add('visible'); clearTimeout(this.toastTimer); this.toastTimer=setTimeout(()=>el.classList.remove('visible'),duration); },
  message(kind,text,extra={}) { const article=document.createElement('article'); article.className=`message ${kind}`; const body=document.createElement('div'); body.className='message-body'; body.textContent=text; article.appendChild(body); if(kind==='translated'){ const listen=document.createElement('button'); listen.className='listen-btn'; listen.type='button'; listen.innerHTML='<i class="fa fa-volume-up"></i> Listen'; listen.addEventListener('click',()=>window.Translator?.speak(text,extra.language)); article.appendChild(listen); article.addEventListener('click',e=>{if(!e.target.closest('button'))window.Translator?.speak(text,extra.language);}); } return article; }
};
