(function () {
  'use strict';
  const cfg = window.abhSolutionAssist || {};
  const request = async (data) => {
    const controller = new AbortController();
    const timeout = setTimeout(()=>controller.abort(),35000);
    try {
      const r = await fetch(cfg.ajax, {method:'POST',credentials:'same-origin',body:data,signal:controller.signal});
      const j = await r.json();
      if (!j.success) throw new Error(j.data && j.data.message ? j.data.message : 'Das hat gerade nicht geklappt.');
      return j.data;
    } catch (e) {
      if(e.name==='AbortError') throw new Error('Das dauert gerade zu lange. Bitte versuchen Sie es erneut.');
      throw e;
    } finally {clearTimeout(timeout);}
  };
  // Guided follow-ups are limited to unambiguous corrections, never inferred facts.
  function reviseGuide(q, previous) {
    if(!previous?.use)return null;
    const value=q.trim().toLowerCase().replace(/[.!?]+$/,'');
    if(/^(nur )?sofort( verfügbare fahrzeuge| verfügbar)?$/.test(value))return {...previous,timing:'immediate'};
    if(/^(auch fahrzeuge auf anfrage|flexibel|termin offen)$/.test(value))return {...previous,timing:value==='termin offen'?'open':'flexible'};
    const kg=value.match(/^(?:mindestens |mind\. |jetzt |nutzlast (?:auf )?)([1-9][0-9]{0,4})\s*kg$/);
    if(kg&&Number(kg[1])<=30000)return {...previous,payload:kg[1]};
    if(previous.use==='cooling'&&/^(tiefkühlung|frischdienst|pluskühlung)$/.test(value))return {...previous,detail:value==='tiefkühlung'?'frozen':'fresh'};
    return null;
  }
  function sameOrigin(value){
    try{const u=new URL(value,location.href);return value&&['http:','https:'].includes(u.protocol)&&u.origin===location.origin?u:null;}catch(_){return null;}
  }
  function profileText(g){
    return 'NUTZI-Beratung: '+[cfg.conversationChoices?.[g.use]?.label,cfg.conversationNeeds?.[g.need],g.payload?'Mindest-Katalognutzlast '+g.payload+' kg (nicht bestätigtes Ladungsgewicht)':'Mindestnutzlast offen',g.timing==='immediate'?'Sofort laut Katalog':g.timing==='flexible'?'Termin flexibel / auf Anfrage':'Termin offen',cfg.conversationDetails?.[g.use]?.[g.detail]].filter(Boolean).join(' · ');
  }
  // Existing Wizard uses this browser-local draft contract. Preserve all prior
  // answers and system selections; only fill empty fields and append exact profile.
  function mergeWizardDraft(saved,g,vehicle){
    if(!cfg.conversationChoices?.[g.use]||!cfg.conversationNeeds?.[g.need]||!cfg.conversationDetails?.[g.use]?.[g.detail]||!['open','flexible','immediate'].includes(g.timing)||typeof g.payload!=='string'||(g.payload!==''&&(!/^[1-9][0-9]{0,4}$/.test(g.payload)||Number(g.payload)>30000)))throw Error('Beratungsprofil ist ungültig.');
    if(saved!==null&&(!saved||typeof saved!=='object'||Array.isArray(saved)||!saved.answers||typeof saved.answers!=='object'||Array.isArray(saved.answers)))throw Error('Vorhandener Entwurf kann nicht sicher übernommen werden.');
    const a={...(saved?.answers||{})}, proposed={}, conflicts=[];
    if(g.use==='storage')Object.assign(proposed,{industry:'Handwerk / Service',purpose:'Werkzeug und Material mitführen'});
    if(g.use==='cooling')proposed.purpose='Temperaturgeführte Waren';
    if(g.use==='goods')proposed.purpose='Waren ausliefern';
    if(g.use==='accessibility')proposed.purpose='Personen und Material';
    if(g.use==='cooling'&&['fresh','frozen'].includes(g.detail))proposed.temperature='Ja';
    if(g.timing==='immediate')proposed.timing='Sofort / kurzfristig';
    for(const [k,v] of Object.entries(proposed)){if(!a[k]||a[k]==='Noch offen')a[k]=v;else if(a[k]!==v)conflicts.push(k);}
    const profile=profileText(g), old=typeof a.notes==='string'?a.notes:'';
    const note=old.includes(profile)?old:[old,profile].filter(Boolean).join('\n');
    if(note.length>500)throw Error('Die vorhandenen Wizard-Notizen sind zu lang. Bitte zuerst im Wizard Platz schaffen.');
    a.notes=note;
    const id=vehicle&&/^\d{1,10}$/.test(String(vehicle.id))&&vehicle.class==='documented'?String(vehicle.id):'';
    const picked=String(saved?.vehicleChoice||'');
    if(id&&picked&&picked!==id)conflicts.push('Fahrzeugauswahl');
    return {draft:{...(saved||{}),answers:a,step:Number.isInteger(saved?.step)?saved.step:0,systems:Array.isArray(saved?.systems)?saved.systems:[],vehicleChoice:picked||id},conflicts};
  }
  function transferButton(result,vehicle=null){
    const target=sameOrigin(cfg.expertRoutes?.wizard);
    if(!target||!result.guide_session)return null;
    const row=document.createElement('div');row.className='abhsa-transfer';
    const b=document.createElement('button');b.type='button';b.textContent=vehicle?'Fahrzeug & Beratung übernehmen':'Beratungsprofil im Sales Wizard übernehmen';
    const status=document.createElement('span');status.setAttribute('role','status');row.append(b,status);
    b.addEventListener('click',()=>{
      try{
        const key='abhgs-draft-v1',raw=localStorage.getItem(key),saved=raw?JSON.parse(raw):null;
        const {draft,conflicts}=mergeWizardDraft(saved,result.guide_session,vehicle);
        const msg='Beratungsprofil lokal im Sales Wizard speichern und öffnen? Bestehende Antworten und Systemauswahl bleiben erhalten.'+(conflicts.length?' Abweichende Bestandsangaben werden nicht ersetzt; bitte im Wizard prüfen.':'');
        if(!window.confirm(msg))return;
        localStorage.setItem(key,JSON.stringify(draft));location.assign(target.href);
      }catch(e){status.textContent=e.message||'Übernahme nicht möglich. Bitte den Sales Wizard separat öffnen.';}
    });return row;
  }
  function renderDetails(host,result){
    if(!Array.isArray(result.matches))return;
    const list=document.createElement('div');list.className='abhsa-match-cards';
    for(const item of result.matches.slice(0,8)){
      if(!item||!['documented','review'].includes(item.class))continue;
      const card=document.createElement('article');card.className='abhsa-match-card';card.dataset.match=item.class;
      const img=sameOrigin(item.image);
      if(img){const el=document.createElement('img');el.src=img.href;el.alt='';el.loading='lazy';el.addEventListener('error',()=>el.remove());card.append(el);}else if(item.image_review){const note=document.createElement('p');note.className='abhsa-image-review';note.textContent='Fahrzeugbild noch zu prüfen';card.append(note);}
      const content=document.createElement('div');content.className='abhsa-match-content';
      const badge=document.createElement('span');badge.className='abhsa-match-status';badge.textContent=item.class==='documented'?'Dokumentierter Treffer':'Prüfkandidat – Angaben fehlen';
      const h=document.createElement('h4');h.textContent=item.title;
      const status=document.createElement('p');status.textContent=[item.status,Number.isFinite(item.payload)?item.payload+' kg Katalognutzlast':'Nutzlast nicht dokumentiert'].filter(Boolean).join(' · ');
      const detail=document.createElement('details');const sum=document.createElement('summary');sum.textContent='Abgleich & offene Punkte';detail.append(sum);
      const ul=document.createElement('ul');for(const line of [...(item.hits||[]),...(item.unknown||[])]){const li=document.createElement('li');li.textContent=line;ul.append(li);}detail.append(ul);
      content.append(badge,h,status,detail);
      const u=sameOrigin(item.url);if(u){const a=document.createElement('a');a.href=u.href;a.textContent='Fahrzeugdetails';content.append(a);}
      if(item.class==='documented'){const transfer=transferButton(result,item);if(transfer)content.append(transfer);}
      card.append(content);list.append(card);
    }
    if(list.childElementCount)host.append(list);
    const transfer=transferButton(result);if(transfer)host.append(transfer);
  }
  function renderReferences(host, result){
    const sources=Array.isArray(result.sources)?result.sources:[], links=Array.isArray(result.links)?result.links:[];
    const seen=new Set(),details=document.createElement('details');details.className='abhsa-source-details';
    const title=document.createElement('summary');title.textContent='Quellen & Datengrundlage ('+sources.length+')';details.append(title);
    const ul=document.createElement('ul');
    for(const item of sources){if(!item?.label)continue;const li=document.createElement('li');let a;try{const u=new URL(item.url);if(['http:','https:'].includes(u.protocol)){a=document.createElement('a');a.href=u.href;a.target='_blank';a.rel='noopener noreferrer';seen.add(u.href);}}catch(_){}if(a){a.textContent=item.label==='Hersteller- oder amtliche Fachinformation'&&a.hostname==='www.gesetze-im-internet.de'&&a.pathname==='/stvzo_2012/__34.html'?'StVZO § 34 – Achslast und Gesamtgewicht':item.label;li.append(a);}else li.textContent=item.label;if(item.date)li.append(' · Stand '+item.date);ul.append(li);}
    if(ul.childElementCount){details.append(ul);host.append(details);}
    const refs=document.createElement('div');refs.className='abhsa-nutzi-references';const actionSeen=new Set();
    for(const item of links){const u=sameOrigin(item?.url);if(!u||!item.label||actionSeen.has(u.href)|| (result.guide_session&&item.label.startsWith('Im Sales Wizard prüfen:')))continue;actionSeen.add(u.href);const a=document.createElement('a');a.href=u.href;a.textContent=item.label;refs.append(a);}
    if(refs.childElementCount)host.append(refs);
  }
  // Shared dialogue controls. State is held in memory only, never persisted.
  function conversationTools(container, input, send, avatar) {
    const tools=document.createElement('div');tools.className='abhsa-conversation-tools';
    const guide=document.createElement('div');guide.className='abhsa-conversation-guide';guide.hidden=true;
    const button=(label,action,parent=tools)=>{const b=document.createElement('button');b.type='button';b.textContent=label;b.addEventListener('click',action);parent.append(b);return b;};
    const notice=document.createElement('div');notice.className='abhsa-speech-notice';notice.setAttribute('role','status');
    const contextNotice=document.createElement('p');contextNotice.className='abhsa-dialog-context-note';contextNotice.hidden=true;contextNotice.textContent='NUTZI berücksichtigt das Fachthema und die gewählten Beratungsdaten in diesem Gespräch. Keine Kundendaten eingeben.';
    let recognition=null, lastAnswer='', busy=false, latestGuide=null, latestProfile=null, latestKnowledge='';
    const open=button('Geführte Beratung',()=>{if(busy)return;guide.hidden=!guide.hidden;open.setAttribute('aria-expanded',String(!guide.hidden));if(!guide.hidden)stepUse();});
    open.setAttribute('aria-expanded','false');
    let draft={use:'',need:'',payload:'',timing:'open',detail:'open'};
    const labelUse=()=>cfg.conversationChoices?.[draft.use]?.label||'';
    const labelNeed=()=>cfg.conversationNeeds?.[draft.need]||'';
    const detailLabel=()=>cfg.conversationDetails?.[draft.use]?.[draft.detail]||'';
    const timingLabel=()=>draft.timing==='immediate'?'Sofort verfügbar':draft.timing==='flexible'?'Flexibel':'Termin noch offen';
    function stage(n,title,desc,back){
      guide.replaceChildren();const progress=document.createElement('span');progress.className='abhsa-guide-progress';progress.textContent='Beratung · '+n+' von 5';guide.append(progress);
      const h=document.createElement('h3');h.textContent=title;guide.append(h);
      if(desc){const p=document.createElement('p');p.textContent=desc;guide.append(p);}
      const group=document.createElement('div');group.className='abhsa-guide-options';guide.append(group);
      if(back)button('Zurück',back,guide);
      return group;
    }
    function stepUse(){
      const group=stage(1,'Was soll das Fahrzeug hauptsächlich leisten?','Wählen Sie den Einsatzbereich Ihres Kunden.');
      Object.entries(cfg.conversationChoices||{}).forEach(([key,item])=>button(item.label,()=>{draft={use:key,need:'',payload:'',timing:'open',detail:'open'};stepNeed();},group));
    }
    function stepNeed(){
      const group=stage(2,'Was ist Ihrem Kunden besonders wichtig?',labelUse(),stepUse);
      Object.entries(cfg.conversationNeeds||{}).forEach(([need,name])=>button(name,()=>{draft.need=need;stepPayload();},group));
    }
    function stepPayload(){
      const group=stage(3,'Wie viel muss das Fahrzeug mindestens zuladen?', 'Ladung, zusätzliche Ausstattung und benötigte Reserve klären. Nur die dokumentierte Katalognutzlast wird verglichen.',stepNeed);
      const field=document.createElement('input');field.type='number';field.min='1';field.max='30000';field.step='1';field.inputMode='numeric';field.placeholder='z. B. 1000';field.value=draft.payload;field.setAttribute('aria-label','Mindestnutzlast in Kilogramm');
      const label=document.createElement('label');label.textContent='Mindestnutzlast (kg)';label.append(field);group.append(label);
      const error=document.createElement('span');error.setAttribute('role','status');error.className='abhsa-guide-error';group.append(error);
      button('Weiter',()=>{const v=field.value.trim();if(!/^[1-9][0-9]{0,4}$/.test(v)||Number(v)>30000){error.textContent='Bitte 1 bis 30.000 kg eingeben oder noch offen wählen.';return;}draft.payload=v;stepTiming();},group);
      button('Noch offen',()=>{draft.payload='';stepTiming();},group);
    }
    function stepTiming(){
      const group=stage(4,'Wann wird das Fahrzeug benötigt?','Bei „sofort“ werden nur Katalogfahrzeuge mit entsprechendem Status gezeigt.',stepPayload);
      [['immediate','Sofort verfügbar'],['flexible','Flexibel / auf Anfrage'],['open','Termin noch offen']].forEach(([k,l])=>button(l,()=>{draft.timing=k;stepDetail();},group));
    }
    function stepDetail(){
      const group=stage(5,'Gibt es eine zusätzliche Anforderung?', 'Wählen Sie die wichtigste weitere Vorgabe. Details können Sie anschließend im Sales Wizard klären.',stepTiming);
      const summary=document.createElement('p');summary.className='abhsa-guide-summary';summary.textContent=[labelUse(),labelNeed(),draft.payload?draft.payload+' kg Mindestnutzlast':'Nutzlast offen',timingLabel()].join(' · ');group.before(summary);
      Object.entries(cfg.conversationDetails?.[draft.use]||{open:'Keine weitere Vorgabe'}).forEach(([k,l])=>button(l,()=>{draft.detail=k;guide.hidden=true;open.setAttribute('aria-expanded','false');const q='Beratung: '+[labelUse(),labelNeed(),draft.payload?draft.payload+' kg Mindestnutzlast':'Nutzlast offen',timingLabel(),detailLabel()].join(' – ');send(q,{...draft});},group));
    }
    const Speech=window.SpeechRecognition||window.webkitSpeechRecognition;
    if(Speech){
      button('Spracheingabe',()=>{
        if(recognition||busy)return;
        // Browser recognition may use its own remote service; request action-time consent.
        if(!window.confirm('Die Spracheingabe kann Ihre Aufnahme an den Spracherkennungsdienst Ihres Browsers übermitteln. Bitte keine Kundendaten sprechen. Möchten Sie das Mikrofon aktivieren?'))return;
        try{recognition=new Speech();recognition.lang='de-DE';recognition.interimResults=false;recognition.maxAlternatives=1;
          recognition.onresult=e=>{input.value=String(e.results[0][0].transcript||'').slice(0,input.maxLength>0?input.maxLength:500);notice.textContent='Text prüfen und selbst absenden.';input.focus();};
          recognition.onerror=()=>{notice.textContent='Spracheingabe nicht verfügbar. Bitte tippen Sie Ihre Frage.';recognition=null;};
          recognition.onend=()=>{recognition=null;};recognition.start();notice.textContent='Ich höre zu …';
        }catch(_){recognition=null;notice.textContent='Mikrofon nicht verfügbar.';}
      });
    }
    if(window.speechSynthesis&&window.SpeechSynthesisUtterance){
      button('Antwort vorlesen',()=>{
        if(!lastAnswer){notice.textContent='Stellen Sie zuerst eine Frage.';return;}
        const voices=window.speechSynthesis.getVoices();const voice=voices.find(v=>v.localService&&/^de/i.test(v.lang));
        if(!voice){notice.textContent='Keine lokale deutsche Stimme verfügbar. Die Antwort bleibt lesbar.';return;}
        window.speechSynthesis.cancel();const u=new SpeechSynthesisUtterance(lastAnswer);u.voice=voice;u.lang='de-DE';window.speechSynthesis.speak(u);
      });
      button('Vorlesen stoppen',()=>window.speechSynthesis.cancel());
    }
    tools.append(notice,contextNotice);container.before(tools,guide);
    if(avatar)avatar.dataset.state='ready';
    return {
      busy(v){busy=v;tools.querySelectorAll('button').forEach(b=>b.disabled=v);if(avatar)avatar.dataset.state=v?'thinking':'ready';},
      revise(q){return reviseGuide(q,latestGuide);},
      profile(){return latestProfile;},
      knowledge(){return latestKnowledge;},
      result(result,host){lastAnswer=String(result.answer||'');if(Object.prototype.hasOwnProperty.call(result,'knowledge_context'))latestKnowledge=typeof result.knowledge_context==='string'?result.knowledge_context:'';if(result.guide_session)latestKnowledge='';if(result.guide_session){latestGuide={...result.guide_session};latestProfile={...result.guide_session};}if(result.dialog_profile){latestProfile={...result.dialog_profile};if(!result.guide_session)latestGuide=null;}contextNotice.hidden=!latestProfile&&!latestKnowledge;const row=document.createElement('div');row.className='abhsa-suggestions';row.setAttribute('aria-label','Mögliche nächste Fragen');const shown=new Set();(Array.isArray(result.suggestions)?result.suggestions:[]).forEach(item=>{if(item&&typeof item.label==='string'&&typeof item.question==='string'&&!shown.has(item.question)&&shown.size<6){shown.add(item.question);button(item.label,()=>{if(!busy)send(item.question,{});},row);}});if(result.guide_session&&cfg.conversationChoices?.[result.guide_session.use])button('Beratung anpassen',()=>{if(busy)return;draft={...result.guide_session};guide.hidden=false;open.setAttribute('aria-expanded','true');stepPayload();guide.scrollIntoView({block:'nearest'});},row);if(row.childElementCount)host.append(row);},
      clear(){lastAnswer='';latestGuide=null;latestProfile=null;latestKnowledge='';draft={use:'',need:'',payload:'',timing:'open',detail:'open'};guide.hidden=true;open.setAttribute('aria-expanded','false');notice.textContent='';contextNotice.hidden=true;if(recognition){recognition.abort();recognition=null;}if(window.speechSynthesis)window.speechSynthesis.cancel();},
    };
  }
  function bindWidget(root) {
    // Escape theme stacking contexts (including transformed page wrappers).
    if (root.parentElement.classList.contains('abhsa-home-only-widget')) root.classList.add('abhsa-home-only-widget');
    if (root.parentElement !== document.body) document.body.appendChild(root);
    const launch = root.querySelector('.abhsa-launch');
    const panel = root.querySelector('.abhsa-panel');
    const close = root.querySelector('.abhsa-close');
    const modal = root.querySelector('.abhsa-modal');
    const modalClose = modal.querySelector('.abhsa-modal-close');
    const contactForm = modal.querySelector('form');
    const knowledge = root.querySelector('.abhsa-knowledge');
    const questionForm = knowledge.querySelector('form');
    const sendQuestion = questionForm.querySelector('button[type="submit"]');
    const answer = root.querySelector('.abhsa-answer');
    const history = root.querySelector('.abhsa-dialog-history');
    const question = questionForm.querySelector('textarea');
    // Always return to the question area from a long answer, even on a narrow phone.
    const questionJump=document.createElement('button');
    questionJump.type='button';questionJump.className='abhsa-question-jump';
    questionJump.textContent='Zur Frage';questionJump.setAttribute('aria-label','Zur Frage und Eingabe wechseln');
    questionJump.addEventListener('click',()=>{question.focus({preventScroll:true});questionForm.scrollIntoView({block:'start',behavior:'auto'});});
    knowledge.querySelector('.abhsa-modal-close').before(questionJump);

    const answerHeading = answer.querySelector('.abhsa-answer-heading');
    const answerText = answer.querySelector('.abhsa-answer-text');
    const answerLinks = document.createElement('div'); answerLinks.className = 'abhsa-answer-links'; answer.appendChild(answerLinks);
    const answerSources = document.createElement('div'); answerSources.className='abhsa-answer-sources'; answer.appendChild(answerSources);
    const suggestions=document.createElement('div');answer.append(suggestions);
    let guided={};
    const avatar=document.createElement('span');avatar.className='abhsa-dialog-avatar';avatar.setAttribute('aria-hidden','true');knowledge.querySelector('.abhsa-knowledge-intro').before(avatar);
    const dialogTools=conversationTools(questionForm,question,(q,g)=>{guided=g||{};question.value=q;questionForm.requestSubmit(sendQuestion);},avatar);
    const firstField = contactForm.querySelector('[name="topic"]');
    const guide = root.querySelector('.abhsa-guide-form');
    const guideSelect = root.querySelector('.abhsa-usecase');
    const guideResult = root.querySelector('.abhsa-guide-result');
    const guideSubmit = root.querySelector('.abhsa-guide-submit');
    let guideChoice = null;
    let homeReturnFocus = null;
    let returnFocus = null;
    const show = () => { panel.hidden = false; launch.setAttribute('aria-expanded', 'true'); window.setTimeout(() => close.focus(), 20); };
    const hide = () => { panel.hidden = true; launch.setAttribute('aria-expanded', 'false'); launch.focus(); };
    const showModal = (topic, details, manufacturer) => {
      returnFocus = document.activeElement;
      modal.hidden = false;
      contactForm.reset();
      if (topic && firstField) firstField.value = topic;
      const message = contactForm.querySelector('[name="message"]');
      if (message && details) message.value = details;
      const maker = contactForm.querySelector('[name="manufacturer"]');
      if (maker && typeof manufacturer !== 'undefined') maker.value = manufacturer;
      root.querySelector('.abhsa-form-result').textContent = '';
      window.setTimeout(() => contactForm.querySelector('[name="name"]').focus(), 20);
    };
    const hideModal = () => { modal.hidden = true; if (returnFocus && returnFocus.focus) returnFocus.focus(); };
    launch.addEventListener('click', () => { if (!panel.hidden) hide(); if (!knowledge.open) { knowledge.showModal(); question.focus(); } });
    close.addEventListener('click', hide);
    modalClose.addEventListener('click', hideModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) hideModal(); });
    knowledge.addEventListener('close', () => { dialogTools.clear(); if (homeReturnFocus) { homeReturnFocus.focus(); homeReturnFocus = null; } });
    knowledge.querySelector('.abhsa-more-tools')?.addEventListener('click',()=>{knowledge.close(); show();});
    root.addEventListener('abhsa:home-question', (event) => {
      if (sendQuestion.disabled) return;
      homeReturnFocus = event.detail.trigger;
      question.value = event.detail.question;
      if (!knowledge.open) knowledge.showModal();
      const consent = root.querySelector('.abhsa-ai-consent-check');
      if (cfg.ai) {
        if (consent) consent.checked = false;
        showAnswer('notice', 'Ihre Frage ist bereit', 'Senden Sie Ihre Frage lokal oder wählen Sie optional die KI-Übermittlung.');
        if (consent) consent.focus();
      } else { question.focus(); questionForm.requestSubmit(sendQuestion); }
      event.detail.handled = true;
    });
    knowledge.querySelector('.abhsa-modal-close').addEventListener('click', () => knowledge.close());
    knowledge.addEventListener('click', (e) => {
      if (e.target !== knowledge) return;
      const bounds = knowledge.getBoundingClientRect();
      if (e.clientX < bounds.left || e.clientX > bounds.right || e.clientY < bounds.top || e.clientY > bounds.bottom) knowledge.close();
    });
    document.addEventListener('keydown', (e) => {
      if (document.querySelector('.abhsa-knowledge[open]')) return;
      if (e.key === 'Escape' && !modal.hidden) hideModal();
      else if (e.key === 'Escape' && !panel.hidden) hide();
    });
    root.querySelectorAll('[data-action]').forEach((button) => button.addEventListener('click', () => {
      const action = button.dataset.action;
      if (['wizard','systems'].includes(action)) {
        const target=cfg.expertRoutes && cfg.expertRoutes[action]; if(!target)return;
        try { const url=new URL(target,location.href); if(url.origin===location.origin)location.href=url.href; } catch (_) {} return;
      }
      if (['advisor','selection','makers'].includes(action) || (action==='vehicles' && cfg.customerExperience?.finder)) {
        const cx=cfg.customerExperience||{};
        const target=action==='makers'?cx.makers:cx.finder;
        if(!target)return;
        try {
          const url=new URL(target,location.href);
          if(url.origin!==location.origin)return;
          if(action==='advisor')url.searchParams.set('abh_advisor','1');
          if(action==='selection')url.searchParams.set('abh_my_selection','1');
          location.href=url.href;
        }catch(e){}
        return;
      }
      if (action === 'knowledge') {
        button.focus();
        knowledge.showModal();
        question.focus();
        return;
      }
      if (action === 'guide') {
        guide.hidden = !guide.hidden;
        button.setAttribute('aria-expanded', String(!guide.hidden));
        if (!guide.hidden) guideSelect.focus();
        return;
      }
      if (action === 'vehicle-request') { showModal('Fahrzeuganfrage'); return; }
      if (action === 'guide-request') {
        if (!guideChoice) return;
        const makers = guideChoice.item.makers.map((key) => cfg.manufacturers[key]).filter(Boolean);
        const details = 'Orientierungsanfrage über den ABH Solution Assist.\n\nEinsatzbereich: ' + guideChoice.item.label + '\nMögliche passende Aufbauhersteller: ' + makers.join(', ') + '\n\n' + guideChoice.item.hint + '\n\nBitte prüfen Sie mit mir die passende Fahrzeug- und Aufbaulösung. Preis auf Anfrage.';
        showModal('Fahrzeuganfrage', details, guideChoice.item.makers.length === 1 ? guideChoice.item.makers[0] : ''); return;
      }
      if (action === 'request') { showModal('Allgemeine Beratung'); return; }
      if (cfg.urls && cfg.urls[action]) window.location.href = cfg.urls[action];
    }));
    guideSelect.addEventListener('change', () => {
      guideChoice = cfg.recommendations && cfg.recommendations[guideSelect.value] ? { key: guideSelect.value, item: cfg.recommendations[guideSelect.value] } : null;
      guideSubmit.disabled = !guideChoice;
      guideResult.textContent = '';
      if (!guideChoice) return;
      const names = guideChoice.item.makers.map((key) => cfg.manufacturers[key]).filter(Boolean);
      guideResult.textContent = guideChoice.item.hint + ' Mögliche Ansprechpartner: ' + names.join(' und ') + '. Das ist eine erste Orientierung; die konkrete Eignung klären wir persönlich.';
    });
    function showAnswer(state, heading, message, links = [], sources = []) {
      answer.dataset.state = state;
      answerHeading.textContent = heading;
      answerText.textContent = message;
      answerLinks.replaceChildren(); answerSources.replaceChildren(); suggestions.replaceChildren();
      if(Array.isArray(sources)&&sources.length){const h=document.createElement('strong');h.textContent='Quellen und Datengrundlage';answerSources.append(h);
        const ul=document.createElement('ul'); sources.forEach(item=>{const li=document.createElement('li');let a;try{const u=new URL(item.url);if(['http:','https:'].includes(u.protocol)){a=document.createElement('a');a.href=u.href;a.target='_blank';a.rel='noopener noreferrer';a.textContent=item.label;}}catch(_){}if(a)li.append(a);else li.textContent=item.label||'ABH-Wissenseintrag';if(item.date)li.append(document.createTextNode(' · Stand '+item.date));ul.append(li);});answerSources.append(ul);}

      links.forEach(item => { try { const url = new URL(item.url, location.href); if (url.origin !== location.origin) return; const a = document.createElement('a'); a.href = url.href; a.textContent = item.label; answerLinks.appendChild(a); } catch (_) {} });
      if (knowledge.open && state !== 'loading') answer.scrollIntoView({ block: 'nearest' });
    }
    questionForm.querySelectorAll('[data-question]').forEach((example) => {
      example.addEventListener('click', () => {
        question.value = example.dataset.question;
        question.focus();
      });
    });
    question.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && event.keyCode !== 229) {
        event.preventDefault();
        questionForm.requestSubmit(sendQuestion);
      }
    });
    let previousQuestion = '';
    const followup = questionForm.querySelector('.abhsa-followup');
    const followupCheck = questionForm.querySelector('.abhsa-followup-check');
    questionForm.querySelector('.abhsa-followup-reset')?.addEventListener('click',()=>{previousQuestion=''; dialogTools.clear(); if(history)history.replaceChildren(); showAnswer('notice','Neues Gespräch','Stellen Sie Ihre nächste Frage.'); if(followup) followup.hidden=true; if(followupCheck) followupCheck.checked=false;});
    questionForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (sendQuestion.disabled) return;
      const q = question.value.trim();
      if (!q) { question.focus(); showAnswer('notice', 'Ihre Frage fehlt', 'Schreiben Sie Ihre Frage in das Feld.'); return; }
      if(history){if(answer.dataset.state==='success'&&answerText.textContent){const old=answer.cloneNode(true);old.removeAttribute('role');old.removeAttribute('aria-live');old.removeAttribute('aria-atomic');old.className='abhsa-nutzi-message abhsa-nutzi-assistant';old.querySelectorAll('.abhsa-suggestions,.abhsa-transfer').forEach(el=>el.remove());history.append(old);}const entry=document.createElement('p');entry.className='abhsa-nutzi-message abhsa-nutzi-user';entry.textContent=q;history.append(entry);while(history.children.length>14)history.removeChild(history.firstChild);}
      sendQuestion.disabled = true; dialogTools.busy(true);
      showAnswer('loading', 'Antwort wird gesucht …', '');
      const data = new FormData(); data.set('action', 'abhsa_ask'); data.set('nonce', cfg.nonce || ''); data.set('question', q);
      if(!guided.use)guided=dialogTools.revise(q)||{};
      if(!guided.use&&dialogTools.profile())data.set('expert_profile',JSON.stringify(dialogTools.profile()));
      if(!guided.use&&dialogTools.knowledge())data.set('knowledge_context',dialogTools.knowledge());
      if(guided.use&&guided.need){data.set('guided_use',guided.use);data.set('guided_need',guided.need);data.set('guided_payload',guided.payload||'');data.set('guided_timing',guided.timing||'open');data.set('guided_detail',guided.detail||'open');}guided={};
      if(root.querySelector('.abhsa-context-check')?.checked && cfg.expertContext){data.set('context_kind',cfg.expertContext.kind);data.set('context_id',String(cfg.expertContext.id||0));}
      if (followupCheck?.checked && previousQuestion) data.set('previous_question',previousQuestion);
      if (cfg.ai && root.querySelector('.abhsa-ai-consent-check')?.checked) data.set('ai_consent', '1');
      try {
        const result = await request(data);
        previousQuestion=q.length<=500?q:''; if(followup) followup.hidden=!previousQuestion; if(followupCheck) followupCheck.checked=false;
        showAnswer('success', result.source === 'ai' ? 'Antwort von NUTZI (KI)' : result.source === 'knowledge' ? 'Antwort aus der ABH-Wissensdatenbank' : result.source === 'web' ? 'Freigegebene NUTZI-Quellen' : result.source === 'catalog' ? 'Dokumentierte ABH-Katalogdaten' : 'NUTZI – Ihr digitaler Fachassistent', result.summary||result.answer, [], []);
        renderDetails(answerLinks,result);renderReferences(answerSources,result);
        dialogTools.result(result,suggestions);question.value='';
      } catch (err) {
        showAnswer('notice', 'Hinweis zu Ihrer Frage', err.message);
      }
      finally { sendQuestion.disabled = false; dialogTools.busy(false); }
    });
    contactForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.currentTarget; const submit = form.querySelector('.abhsa-submit'); const result = form.querySelector('.abhsa-form-result');
      submit.disabled = true; result.textContent = 'Ihre Anfrage wird gesendet …';
      const data = new FormData(form);
      try { const reply = await request(data); result.textContent = reply.message; form.reset(); }
      catch (err) { result.textContent = err.message; }
      finally { submit.disabled = false; }
    });
  }

  function initialize() {
    document.querySelectorAll('[data-abhsa-widget]').forEach(bindWidget);
    document.querySelectorAll('[data-abhsa-home]').forEach((home) => {
      const form = home.querySelector('form');
      const input = form.querySelector('input');
      const status = form.querySelector('[role=status]');
      const log = home.querySelector('.abhsa-nutzi-conversation');
      const submit = form.querySelector('button[type="submit"]');
      const context = home.querySelector('.abhsa-home-followup');
      const check = context.querySelector('input');
      const reset = home.querySelector('.abhsa-home-reset');
      let previous = '', busy = false;
      const updateDock=()=>{const r=home.getBoundingClientRect();const active=home.contains(document.activeElement)||!log.hidden||!!home.querySelector('.abhsa-conversation-guide:not([hidden])');document.body.classList.toggle('abhsa-home-engaged',active&&r.bottom>80&&r.top<innerHeight-65);};
      const observer=new MutationObserver(updateDock);observer.observe(home,{attributes:true,attributeFilter:['hidden'],subtree:true});
      home.addEventListener('focusin',updateDock);home.addEventListener('focusout',()=>requestAnimationFrame(updateDock));window.addEventListener('scroll',updateDock,{passive:true});window.addEventListener('resize',updateDock,{passive:true});
      const homeTools=conversationTools(form,input,(q,g)=>send(q,g),home.querySelector('.abhsa-nutzi-avatar'));
      function bubble(kind, title, body) {
        const node = document.createElement('article');
        node.className = 'abhsa-nutzi-message abhsa-nutzi-' + kind;
        const h = document.createElement('strong'); h.textContent = title;
        const p = document.createElement('p'); p.textContent = body;
        node.append(h,p); log.appendChild(node); log.hidden = false;
        while (log.children.length > 16) log.removeChild(log.firstChild);
        return node;
      }
      async function send(q,guided={}) {
        if(busy || !q) return;
        if(!guided.use)guided=homeTools.revise(q)||{};
        busy=true; homeTools.busy(true); submit.disabled=true; input.disabled=true; reset.disabled=true;
        home.querySelectorAll('[data-home-question]').forEach(x=>x.disabled=true);
        const usePrevious=check.checked && previous;
        bubble('user','Sie',q); input.value='';
        const waiting=bubble('assistant','NUTZI','Ich suche in meinem freigegebenen Wissen …');
        status.textContent=''; log.scrollTop=log.scrollHeight;
        try {
          const data=new FormData(); data.set('action','abhsa_ask'); data.set('nonce',cfg.nonce||''); data.set('question',q);
          if(usePrevious)data.set('previous_question',previous);
          if(!guided.use&&homeTools.profile())data.set('expert_profile',JSON.stringify(homeTools.profile()));
          if(!guided.use&&homeTools.knowledge())data.set('knowledge_context',homeTools.knowledge());
          if(guided.use&&guided.need){data.set('guided_use',guided.use);data.set('guided_need',guided.need);data.set('guided_payload',guided.payload||'');data.set('guided_timing',guided.timing||'open');data.set('guided_detail',guided.detail||'open');}
          const result=await request(data);
          waiting.querySelector('p').textContent=result.summary||result.answer||'Ich habe keine passende Antwort gefunden.';
          renderDetails(waiting,result);renderReferences(waiting,result);homeTools.result(result,waiting);
          previous=q.length<=500?q:''; context.hidden=!previous; reset.hidden=false;
        }catch(e){waiting.querySelector('p').textContent=e.message||'Die Antwort konnte nicht geladen werden. Bitte erneut versuchen.';input.value=q;}
        finally{busy=false;homeTools.busy(false); submit.disabled=false;input.disabled=false;reset.disabled=false;home.querySelectorAll('[data-home-question]').forEach(x=>x.disabled=false);log.scrollTop=log.scrollHeight;}
      }
      form.addEventListener('submit',e=>{e.preventDefault();send(input.value.trim());});
      home.querySelectorAll('[data-home-question]').forEach(b=>b.addEventListener('click',()=>send(b.dataset.homeQuestion)));
      reset.addEventListener('click',()=>{if(busy)return;previous='';homeTools.clear();check.checked=false;context.hidden=true;reset.hidden=true;log.replaceChildren();log.hidden=true;input.value='';input.focus();});
    });
  }

  if(typeof module!=='undefined'&&module.exports){module.exports={reviseGuide,mergeWizardDraft};return;}
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  } else {
    initialize();
  }
})();
