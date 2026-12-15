/* ABH Beta 2 | Advisory completeness, never an approval gate. */
(function(){
  'use strict';
  function evaluate(d){
    var rules=[
      [10,d.title.length>=12,'Aussagekräftiger Titel',1],
      [15,d.summary.length>=60,'Informative Kurzbeschreibung',1],
      [15,d.profile,'Fahrzeugart, Aufbau und Einsatzbereich',2],
      [10,d.base,'Basisfahrzeug oder Fahrgestell',2],
      [10,d.availability,'Verfügbarkeit angegeben',2],
      [5,d.location,'Standort angegeben',2],
      [15,d.details.length>=100,'Ausführliche Fahrzeugbeschreibung',2],
      [10,d.main,'Hauptbild vorhanden oder ausgewählt',3],
      [10,d.gallery>=2,'Mindestens zwei zusätzliche Bilder',3]
    ];
    return {score:rules.reduce(function(n,r){return n+(r[1]?r[0]:0);},0),rules:rules};
  }
  if(typeof module==='object'&&module.exports){module.exports=evaluate;return;}
  function init(form){
    var panel=form.querySelector('[data-abh-quality]');if(!panel)return;
    function val(name){var e=form.elements.namedItem(name);return e&&!e.disabled?String(e.value||'').trim():'';}
    function files(name){var e=form.elements.namedItem(name);return e&&e.files?Array.from(e.files).filter(function(f){return ['image/jpeg','image/png','image/webp'].indexOf(f.type)>=0&&f.size>0&&f.size<=10485760;}):[];}
    function render(){
      panel.hidden=val('content_type')!=='vehicle';if(panel.hidden)return;
      var main=form.elements.namedItem('vehicle_image');
      var result=evaluate({title:val('title'),summary:val('summary'),profile:!!(val('vehicle_type')&&val('body_type')&&val('application')),base:!!val('base_vehicle'),availability:!!val('availability'),location:!!val('location'),details:val('details'),main:!!(files('vehicle_image').length||(main&&main.closest('.abhw-main-image').querySelector('.abhw-current-main img'))),gallery:form.querySelectorAll('[name="abhsp_gallery_keep[]"]:checked').length+files('abhsp_gallery_upload[]').length});
      panel.querySelector('[data-abh-quality-score]').textContent=result.score+' / 100';
      panel.querySelector('progress').value=result.score;
      var list=panel.querySelector('[data-abh-quality-list]');list.replaceChildren();
      result.rules.forEach(function(r){var li=document.createElement('li');li.className=r[1]?'is-complete':'is-missing';li.textContent=(r[1]?'Erfüllt: ':'Empfehlung: ')+r[2];if(!r[1]){var b=document.createElement('button');b.type='button';b.className='abhsp-text-button';b.textContent='Bearbeiten';b.addEventListener('click',function(){var step=form.querySelector('[data-abhw-step="'+r[3]+'"]');if(step&&!step.disabled)step.click();});li.appendChild(b);}list.appendChild(li);});
    }
    form.addEventListener('input',render);form.addEventListener('change',render);
    form.addEventListener('click',function(){window.requestAnimationFrame(render);});
    render();
  }
  function ready(){document.querySelectorAll('.abhsp-wizard').forEach(init);}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();
})();
