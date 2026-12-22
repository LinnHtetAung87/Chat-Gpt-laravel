/* ChatGPT Laravel upgrade 2026-12-22: prompt templates */
(function(){'use strict';if(window.__luTpl)return;window.__luTpl=1;
function luBtn(label,title){var b=document.createElement('button');b.type='button';b.textContent=label;b.title=title;b.setAttribute('aria-label',title);b.style.cssText='min-width:40px;height:40px;padding:0 12px;border-radius:20px;border:1px solid rgba(128,128,128,.45);background:rgba(20,20,28,.85);color:#fff;font-size:15px;cursor:pointer';return b;}
function luBar(){var d=document.createElement('div');d.setAttribute('data-upgrade-app','2026-12-22');d.style.cssText='position:fixed;right:10px;bottom:10px;z-index:99990;display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;max-width:92vw';document.body.appendChild(d);return d;}
function luSet(el,val){var proto=el.tagName==='TEXTAREA'?HTMLTextAreaElement.prototype:HTMLInputElement.prototype;var s=Object.getOwnPropertyDescriptor(proto,'value').set;s.call(el,val);el.dispatchEvent(new Event('input',{bubbles:true}));el.focus();}
function luInput(){return document.querySelector('textarea:not([disabled]),input[type=text]:not([disabled]),input:not([type]):not([disabled])');}

var T=[['✍️ Summarise','Summarise this in simple words: '],['🌐 Translate','Translate to Burmese: '],['💻 Code help','Explain this code step by step: '],['📝 Write email','Write a polite email about: '],['💡 Ideas','Give me 5 ideas for: '],['❓ Explain','Explain like I am a beginner: ']];
function init(){var form=document.getElementById('chat-form');var input=document.getElementById('message');if(!form||!input)return;
var bar=document.createElement('div');bar.setAttribute('data-upgrade-app','2026-12-22');bar.style.cssText='display:flex;gap:6px;flex-wrap:wrap;padding:8px 4px;justify-content:center';
T.forEach(function(t){var b=luBtn(t[0],'Prompt template: '+t[0]);b.style.height='32px';b.style.fontSize='13px';b.addEventListener('click',function(){input.value=t[1];input.focus();});bar.appendChild(b);});
form.parentNode.insertBefore(bar,form);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();})();

/* Round-2 2026-12-22 (round2-2026-12-22): chat history UI + export (this device) */
(function(){'use strict';if(window.__luHist)return;window.__luHist=1;
var KEY='lu-laravel-chat';
function load(){try{return JSON.parse(localStorage.getItem(KEY)||'[]')}catch(e){return[]}}
function record(role,text){text=(text||'').trim();if(!text)return;
 var h=load();var last=h[h.length-1];
 if(last&&last.role===role&&last.text===text&&Date.now()-last.t<3000)return;
 h.push({t:Date.now(),role:role,text:text});
 try{localStorage.setItem(KEY,JSON.stringify(h.slice(-500)))}catch(e){}}
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function exportMd(){var h=load();
 var md='# ChatGPT Laravel — chat export\n\nExported: '+new Date().toISOString()+
  '\nSource: '+location.href+'\nMessages: '+h.length+'\n\n---\n\n'+
  h.map(function(m){return '**'+(m.role==='user'?'You':'AI')+'** ('+
   new Date(m.t).toLocaleString()+')\n\n'+m.text+'\n';}).join('\n');
 var a=document.createElement('a');
 a.href=URL.createObjectURL(new Blob([md],{type:'text/markdown'}));
 a.download='chatgpt-laravel-chat.md';a.click();
 setTimeout(function(){URL.revokeObjectURL(a.href)},2000);
 if(window.LinnUpgrade)LinnUpgrade.toast(h.length?'Chat exported (.md)':'No saved chat yet');}
function init(){var box=document.querySelector('.messages');if(!box)return;
 var obs=new MutationObserver(function(muts){muts.forEach(function(mu){
  mu.addedNodes.forEach(function(n){if(n.nodeType!==1||!n.classList)return;
   var p=n.querySelector('p');if(!p)return;
   if(n.classList.contains('right'))record('user',p.textContent);
   else if(n.classList.contains('left'))record('ai',p.textContent);});});});
 obs.observe(box,{childList:true});
 var bar=document.createElement('div');
 bar.style.cssText='position:fixed;right:10px;bottom:10px;z-index:99990;display:flex;gap:6px';
 function mk(label,title){var b=document.createElement('button');b.type='button';b.textContent=label;
  b.title=title;b.setAttribute('aria-label',title);
  b.style.cssText='min-width:40px;height:40px;padding:0 12px;border-radius:20px;border:1px solid rgba(128,128,128,.45);background:rgba(20,20,28,.85);color:#fff;font-size:15px;cursor:pointer';
  return b;}
 var panel=document.createElement('div');
 panel.style.cssText='display:none;position:fixed;right:10px;bottom:58px;z-index:99991;background:#16161f;color:#fff;border-radius:14px;padding:12px;width:min(92vw,380px);box-shadow:0 8px 30px rgba(0,0,0,.4)';
 panel.innerHTML='<strong>Chat history / မှတ်တမ်း</strong> <span id="luHistCount"></span>'+
  '<input id="luHistSearch" type="search" placeholder="Search messages…" aria-label="Search chat history" style="display:block;width:100%;margin:8px 0;padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,.3);background:transparent;color:#fff;box-sizing:border-box">'+
  '<div id="luHistList" style="max-height:40vh;overflow:auto;font-size:13px"></div>'+
  '<div style="display:flex;gap:6px;margin-top:8px">'+
  '<button type="button" id="luHistExport" style="flex:1;padding:7px;border-radius:8px;cursor:pointer">⬇ Export .md</button>'+
  '<button type="button" id="luHistClear" style="flex:1;padding:7px;border-radius:8px;cursor:pointer">🗑 Clear</button></div>';
 document.body.appendChild(panel);
 function render(){var q=(panel.querySelector('#luHistSearch').value||'').toLowerCase();
  var h=load().slice().reverse().filter(function(m){
   return !q||m.text.toLowerCase().indexOf(q)>-1;});
  panel.querySelector('#luHistCount').textContent='('+h.length+' / '+load().length+')';
  panel.querySelector('#luHistList').innerHTML=h.length?
   h.slice(0,100).map(function(m){
    return '<div style="padding:6px 0;border-bottom:1px solid rgba(255,255,255,.12)">'+
     '<strong>'+(m.role==='user'?'🧑 You':'🤖 AI')+'</strong> '+
     '<span style="opacity:.6;font-size:11px">'+esc(new Date(m.t).toLocaleString())+'</span>'+
     '<div style="white-space:pre-wrap;word-break:break-word">'+esc(m.text)+'</div></div>';
   }).join(''):'<div style="opacity:.7;padding:8px 0">No saved messages yet — chat first / စကားပြောပြီးမှ မှတ်တမ်းပေါ်မယ်</div>';}
 panel.querySelector('#luHistSearch').addEventListener('input',render);
 panel.querySelector('#luHistExport').addEventListener('click',exportMd);
 panel.querySelector('#luHistClear').addEventListener('click',function(){
  if(confirm('Clear saved chat history on this device?')){localStorage.removeItem(KEY);render();}});
 var hb=mk('🕘 History','Chat history on this device');
 hb.addEventListener('click',function(){
  panel.style.display=panel.style.display==='none'?'block':'none';
  if(panel.style.display==='block'){render();panel.querySelector('#luHistSearch').focus();}});
 var eb=mk('⬇ .md','Export chat as markdown');
 eb.addEventListener('click',exportMd);
 bar.appendChild(hb);bar.appendChild(eb);document.body.appendChild(bar);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();})();
