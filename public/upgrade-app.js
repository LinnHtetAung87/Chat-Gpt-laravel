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
