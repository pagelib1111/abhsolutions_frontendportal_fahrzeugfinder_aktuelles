(function(){
'use strict';
function draftStatus(raw, api){
  try {
    if(!raw||!api||typeof api.draftSummary!=='function')return '';
    const s=api.draftSummary(JSON.parse(raw));
    if(!s.present||!Number.isInteger(s.done)||!Number.isInteger(s.total)||s.total<1||s.done<0||s.done>s.total)return '';
    return 'Lokaler Beratungsentwurf · '+s.done+' von '+s.total+' Pflichtangaben';
  }catch(e){return '';}
}
if(typeof module!=='undefined'&&module.exports){module.exports={draftStatus};return;}
function refresh(){
  let status='';try{status=draftStatus(localStorage.getItem('abhgs-draft-v1'),window.ABHGuidedSales);}catch(e){}
  document.querySelectorAll('[data-abhu-draft]').forEach(el=>{
    el.hidden=!status;
    const label=el.querySelector('[data-abhu-status]');if(label)label.textContent=status;
  });
}
function init(){
  refresh();
  window.addEventListener('pageshow',refresh);
  window.addEventListener('storage',e=>{if(e.key==='abhgs-draft-v1'||e.key===null)refresh();});
  document.addEventListener('click',e=>{
    if(e.defaultPrevented||e.button!==0||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
    const link=e.target.closest('[data-abhu-nutzi]');if(!link)return;
    const roots=document.querySelectorAll('[data-abhsa-widget]');
    if(roots.length!==1)return;
    const root=roots[0], launcher=root.querySelector('.abhsa-launch'), dialog=root.querySelector('.abhsa-knowledge');
    if(!launcher||launcher.disabled||!dialog||typeof dialog.showModal!=='function')return;
    launcher.click();
    if(!dialog.open)return; // Normal homepage link remains available when the widget is unavailable.
    e.preventDefault();
    const question=dialog.querySelector('textarea');
    if(question&&!question.value&&link.dataset.abhuPrompt){question.value=link.dataset.abhuPrompt;question.dispatchEvent(new Event('input',{bubbles:true}));}
    dialog.addEventListener('close',()=>{if(link.isConnected)link.focus();},{once:true});
  });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
