(function(){
'use strict';
const prefix='abhpta-progress-v1:';
function summarize(steps,choices){
  if(!Array.isArray(steps)||!steps.length||!Array.isArray(choices)||choices.length!==steps.length)return null;
  let points=0;const skills={};
  for(let i=0;i<steps.length;i++){const s=steps[i],j=choices[i];if(!Number.isInteger(j)||!s.options[j])return null;const p=s.options[j].points;if(!Number.isInteger(p)||p<0||p>2)return null;points+=p;if(!skills[s.topic])skills[s.topic]={points:0,max:0};skills[s.topic].points+=p;skills[s.topic].max+=2;}
  return {points,max:steps.length*2,percent:Math.round(points*100/(steps.length*2)),skills};
}
function recommend(lessons,skills,saved){
  return lessons.map((l,i)=>{const s=skills[l.topic],r=saved[l.key];const gap=s?(1-s.points/s.max):0;const priority=gap*100+(r&&!r.passed?20:0)+(r&&r.passed?-5:0);return {lesson:l,priority,index:i,reason:gap>0?'Gezielt wiederholen: diese Kompetenz war in der Übung noch nicht vollständig ausgeprägt.':r&&!r.passed?'Ihr gespeicherter Selbsttest zeigt Wiederholungsbedarf.':r&&r.passed?'Bereits bestanden – zur Vertiefung.':'Weitere Lernmöglichkeit.'};}).sort((a,b)=>b.priority-a.priority||a.index-b.index);
}
function repetition(scenarios,skills,current){
  const weak=Object.keys(skills).sort((a,b)=>skills[a].points/skills[a].max-skills[b].points/skills[b].max).find(k=>skills[k].points<skills[k].max);
  if(!weak)return current;
  const alternative=scenarios.find(s=>s.id!==current&&s.steps.some(x=>x.topic===weak));return alternative?alternative.id:current;
}
if(typeof module!=='undefined'&&module.exports){module.exports={summarize,recommend,repetition};return;}
function node(tag,text,cls){const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;return e;}
function action(text,fn,primary){const b=node('button',text,'abhpt-btn'+(primary?' primary':''));b.type='button';b.addEventListener('click',fn);return b;}
function link(text,url){const a=node('a',text,'abhpt-btn');a.href=url;return a;}
function init(root){
  let data;try{data=JSON.parse(root.dataset.coach);}catch(e){return;}
  const session=root.querySelector('.abhptc-session'),stage=root.querySelector('.abhptc-stage'),opt=root.querySelector('.abhptc-use-progress'),ready=root.querySelector('.abhptc-readiness');let scenario=null,index=0,choices=[],saved={},previous='';
  function readProgress(){saved={};if(opt.checked){try{for(const l of data.lessons){const r=JSON.parse(localStorage.getItem(prefix+l.key)||'null');if(r&&typeof r.passed==='boolean'&&Number.isInteger(r.percent)&&r.percent>=0&&r.percent<=100)saved[l.key]=r;}}catch(e){ready.textContent='Der Browser erlaubt keinen Zugriff auf die gespeicherten Ergebnisse.';return;}}
    ready.replaceChildren();if(opt.checked){const count=Object.keys(saved).length;ready.append(node('p',count?'Berücksichtigte Selbsttests: '+count+'.':'Noch keine gespeicherten Selbsttests gefunden.'));if(count){const ranked=recommend(data.lessons,{},saved).filter(x=>saved[x.lesson.key]&&!saved[x.lesson.key].passed);ranked.slice(0,3).forEach(x=>ready.append(link(x.lesson.title,x.lesson.url)));}}}
  opt.addEventListener('change',readProgress);
  function focusHeading(e){e.tabIndex=-1;e.focus();}
  function start(id){scenario=data.scenarios.find(s=>s.id===id);if(!scenario)return;index=0;choices=[];previous='';session.hidden=false;showStep();}
  function showStep(){
    const s=scenario.steps[index];stage.replaceChildren();
    const h=node('h3',scenario.title);stage.append(h,node('p','Gesprächsschritt '+(index+1)+' von '+scenario.steps.length,'abhpt-meta'));
    if(previous)stage.append(node('p',previous,'abhptc-customer abhptc-reaction'));
    stage.append(node('p',s.customer,'abhptc-customer'),node('h4',s.question));
    const choicesEl=node('div',undefined,'abhptc-options');stage.append(choicesEl);
    s.options.forEach((o,j)=>{const b=action(o.text,()=>choose(j),false);b.classList.add('abhptc-choice');choicesEl.append(b);});
    stage.append(action('Gespräch abbrechen',()=>{session.hidden=true;stage.replaceChildren();scenario=null;choices=[];root.querySelector('.abhptc-start').focus();},false));focusHeading(h);
  }
  function choose(j){
    if(choices.length!==index)return;
    const s=scenario.steps[index],o=s.options[j];if(!o)return;choices.push(j);
    stage.querySelectorAll('.abhptc-choice').forEach(b=>b.disabled=true);
    const feedback=node('div',undefined,'abhptc-feedback');const h=node('h4',o.points===2?'NUTZI: Sehr gut!':o.points===1?'NUTZI: Guter Ansatz – noch ausbaufähig':'NUTZI: Das sollten Sie anders angehen');
    feedback.append(h,node('p',o.feedback),node('p',o.reply,'abhptc-customer'));
    feedback.append(action(index+1===scenario.steps.length?'Auswertung anzeigen':'Gespräch fortsetzen',()=>{previous=o.reply;index++;if(index===scenario.steps.length)finish();else showStep();},true));stage.append(feedback);focusHeading(h);
  }
  function finish(){
    const result=summarize(scenario.steps,choices);if(!result)return;stage.replaceChildren();
    const h=node('h3','Ihre Gesprächsauswertung');stage.append(h,node('p',result.points+' von '+result.max+' Punkten · '+result.percent+' %','abhptc-score'),node('p','Selbstübung, keine offizielle Zertifizierung. Die Bewertung basiert ausschließlich auf Ihren gewählten Antworten.'));
    const skills=node('div',undefined,'abhptc-skills');Object.entries(result.skills).forEach(([k,s])=>{const box=node('div',undefined,'abhptc-skill');const p=node('progress');p.max=s.max;p.value=s.points;p.setAttribute('aria-label',data.topics[k]);box.append(node('strong',data.topics[k]),p,node('p',s.points+' von '+s.max+' Punkten'));skills.append(box);});stage.append(skills,node('h4','Empfohlene Lernmodule'));
    const ranked=recommend(data.lessons,result.skills,saved);
    if(!ranked.length)stage.append(node('p','Derzeit sind keine veröffentlichten Lernmodule vorhanden.'));
    ranked.slice(0,4).forEach(r=>{const box=node('div',undefined,'abhptc-recommend');box.append(node('strong',r.lesson.title),node('p',r.reason),link('Lernmodul öffnen',r.lesson.url));stage.append(box);});
    const repeat=repetition(data.scenarios,result.skills,scenario.id);
    stage.append(action(repeat===scenario.id?'Gespräch wiederholen':'Gezieltes Wiederholungstraining starten',()=>start(repeat),true),action('Anderes Gespräch wählen',()=>{session.hidden=true;stage.replaceChildren();root.querySelector('.abhptc-start').focus();},false));
    const tools=node('div',undefined,'abhptc-tools');scenario.tools.forEach(k=>{if(data.tools[k])tools.append(link(data.tools[k].label+' öffnen',data.tools[k].url));});stage.append(tools);focusHeading(h);
  }
  root.querySelectorAll('.abhptc-start').forEach(b=>b.addEventListener('click',()=>start(b.dataset.id)));
}
document.querySelectorAll('.abhptc').forEach(init);
})();
