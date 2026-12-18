(function(){
  'use strict';
  const prefix='abhpta-progress-v1:';
  function evaluate(answers,correct){
    if(!Array.isArray(answers)||!Array.isArray(correct)||!correct.length||answers.length!==correct.length||answers.some(a=>!Number.isInteger(a)||a<0||a>2))return null;
    const count=answers.reduce((n,a,i)=>n+(a===correct[i]?1:0),0);
    return {count,total:correct.length,percent:Math.round(100*count/correct.length),passed:count*4>=correct.length*3};
  }
  if(typeof module!=='undefined'&&module.exports){module.exports={evaluate};return;}
  function read(key){try{const r=JSON.parse(localStorage.getItem(prefix+key)||'null');return r&&Number.isInteger(r.percent)&&r.percent>=0&&r.percent<=100&&typeof r.passed==='boolean'?r:null;}catch(e){return null;}}
  function store(key,r){try{localStorage.setItem(prefix+key,JSON.stringify(r));return true;}catch(e){return false;}}
  function clear(){try{Object.keys(localStorage).filter(k=>k.startsWith(prefix)).forEach(k=>localStorage.removeItem(k));return true;}catch(e){return false;}}
  function refresh(){
    document.querySelectorAll('.abhpta-grid [data-lesson]').forEach(card=>{const r=read(card.dataset.lesson);card.querySelector('.abhpta-state').textContent=r?(r.passed?'Bestanden':'Noch nicht bestanden')+' · '+r.percent+' %':'';});
    const p=document.querySelector('.abhpta-progress'),keys=document.querySelector('.abhpta-keys');
    if(p&&keys){let list=[];try{list=JSON.parse(keys.dataset.keys);}catch(e){}const done=list.filter(k=>{const r=read(k);return r&&r.passed;}).length;p.textContent=done+' von '+list.length+' Lernmodulen bestanden (auf diesem Gerät gespeichert).';}
  }
  document.querySelectorAll('.abhpta-clear').forEach(button=>button.addEventListener('click',()=>{if(clear())refresh();else document.querySelector('.abhpta-progress').textContent='Der Browser blockiert den Zugriff auf den lokalen Speicher.';}));
  document.querySelectorAll('.abhpta-quiz').forEach(form=>{
    const fields=Array.from(form.querySelectorAll('fieldset')),result=form.querySelector('.abhpta-result'),remember=form.querySelector('.abhpta-remember');
    const old=read(form.dataset.lesson);if(old){remember.checked=true;result.textContent='Zuletzt gespeichert: '+old.percent+' %. Sie können den Test wiederholen.';}
    form.addEventListener('submit',e=>{
      e.preventDefault();const answers=fields.map(f=>{const chosen=f.querySelector(':checked');return chosen?Number(chosen.value):-1;}),correct=fields.map(f=>Number(f.dataset.answer)),r=evaluate(answers,correct);
      if(!r){result.textContent='Bitte alle Fragen beantworten.';return;}
      fields.forEach((f,i)=>{const x=f.querySelector('.abhpta-explanation');const original=x.dataset.original||x.textContent;x.dataset.original=original;x.textContent=(answers[i]===correct[i]?'Richtig: ':'Nicht richtig. ')+original;x.hidden=false;});
      result.textContent=r.count+' von '+r.total+' richtig ('+r.percent+' %). '+(r.passed?'Bestanden!':'Üben und erneut versuchen.')+(remember.checked?(store(form.dataset.lesson,r)?' Ergebnis auf diesem Gerät gespeichert.':' Lokales Speichern nicht möglich.'):'');
    });
    form.addEventListener('reset',()=>{fields.forEach(f=>{const e=f.querySelector('.abhpta-explanation');e.hidden=true;if(e.dataset.original)e.textContent=e.dataset.original;});result.textContent='';});
  });
  refresh();
})();
