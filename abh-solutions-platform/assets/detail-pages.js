(function(){'use strict';
function init(){document.querySelectorAll('[data-abh-gallery]').forEach(function(root){
 const main=root.querySelector('[data-abh-main-image]'),img=main.querySelector('img'),dialog=root.querySelector('[data-abh-lightbox]'),zoom=dialog.querySelector('img');
 if(!img)return;
 root.querySelectorAll('[data-abh-thumb]').forEach(function(btn){btn.addEventListener('click',function(){root.querySelectorAll('[data-abh-thumb]').forEach(b=>b.setAttribute('aria-pressed',String(b===btn)));img.removeAttribute('srcset');img.removeAttribute('sizes');img.src=btn.dataset.large;img.alt=btn.querySelector('img').alt||'Fahrzeugbild';main.href=btn.dataset.full;});});
 main.addEventListener('click',function(e){if(typeof dialog.showModal!=='function')return;e.preventDefault();zoom.src=main.href;zoom.alt=img.alt||'Vergrößertes Fahrzeugbild';dialog.showModal();});
 dialog.querySelector('[data-abh-lightbox-close]').addEventListener('click',()=>dialog.close());dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});dialog.addEventListener('close',()=>main.focus());
 });
 document.querySelectorAll('.abhsp-d-page .abhsp-mobile-contact').forEach(function(link){const offer=document.querySelector('.abhsp-d-hero .abhsp-d-offer'),form=document.getElementById('fahrzeuganfrage');if(!offer||!form)return;const update=()=>link.classList.toggle('is-visible',offer.getBoundingClientRect().bottom<120&&form.getBoundingClientRect().top>window.innerHeight*.8);window.addEventListener('scroll',update,{passive:true});window.addEventListener('resize',update);update();});
 document.querySelectorAll('[data-abh-nutzi]').forEach(function(a){a.addEventListener('click',function(e){const root=document.querySelector('[data-abhsa-widget]');const action=root&&root.querySelector('[data-action="knowledge"]');const input=root&&root.querySelector('.abhsa-knowledge textarea');const dialog=root&&root.querySelector('.abhsa-knowledge');if(!action||!input||!dialog)return;if(!dialog.open)action.click();if(!dialog.open)return;e.preventDefault();const consent=root.querySelector('.abhsa-ai-consent-check');if(consent)consent.checked=false;input.value=a.dataset.abhNutzi;input.focus();dialog.addEventListener('close',()=>a.focus(),{once:true});});});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
