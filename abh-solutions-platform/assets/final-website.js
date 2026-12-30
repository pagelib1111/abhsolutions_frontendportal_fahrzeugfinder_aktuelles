(function(){
'use strict';
function init(){
  const menus=[...document.querySelectorAll('[data-abhf-menu]')];
  const query=window.matchMedia('(max-width:760px)');
  const sync=()=>menus.forEach(el=>{el.open=!query.matches;});
  sync();if(query.addEventListener)query.addEventListener('change',sync);else if(query.addListener)query.addListener(sync);
  const roots=document.querySelectorAll('[data-abhsa-widget]');
  if(roots.length!==1)return;
  const root=roots[0], request=root.querySelector('[data-action="request"]'), modal=root.querySelector('.abhsa-modal');
  if(!request||!modal)return;
  document.querySelectorAll('[data-abhf-contact]').forEach(button=>{
    button.hidden=false;
    button.addEventListener('click',()=>{request.click();if(modal.hidden)button.hidden=true;});
  });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
