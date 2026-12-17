(function () {
  'use strict';
  const cfg = window.abhSolutionAssist || {};
  const request = async (data) => {
    const r = await fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: data });
    const j = await r.json();
    if (!j.success) throw new Error(j.data && j.data.message ? j.data.message : 'Das hat gerade nicht geklappt.');
    return j.data;
  };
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
    const question = questionForm.querySelector('textarea');
    const answerHeading = answer.querySelector('.abhsa-answer-heading');
    const answerText = answer.querySelector('.abhsa-answer-text');
    const answerLinks = document.createElement('div'); answerLinks.className = 'abhsa-answer-links'; answer.appendChild(answerLinks);
    const answerSources = document.createElement('div'); answerSources.className='abhsa-answer-sources'; answer.appendChild(answerSources);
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
    launch.addEventListener('click', () => panel.hidden ? show() : hide());
    close.addEventListener('click', hide);
    modalClose.addEventListener('click', hideModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) hideModal(); });
    knowledge.addEventListener('close', () => { if (homeReturnFocus) { homeReturnFocus.focus(); homeReturnFocus = null; } });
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
      answerLinks.replaceChildren(); answerSources.replaceChildren();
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
    questionForm.querySelector('.abhsa-followup-reset')?.addEventListener('click',()=>{previousQuestion=''; if(followup) followup.hidden=true; if(followupCheck) followupCheck.checked=false;});
    questionForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (sendQuestion.disabled) return;
      const q = question.value.trim();
      if (!q) { question.focus(); showAnswer('notice', 'Ihre Frage fehlt', 'Schreiben Sie Ihre Frage in das Feld.'); return; }
      sendQuestion.disabled = true;
      showAnswer('loading', 'Antwort wird gesucht …', '');
      const data = new FormData(); data.set('action', 'abhsa_ask'); data.set('nonce', cfg.nonce || ''); data.set('question', q);
      if(root.querySelector('.abhsa-context-check')?.checked && cfg.expertContext){data.set('context_kind',cfg.expertContext.kind);data.set('context_id',String(cfg.expertContext.id||0));}
      if (followupCheck?.checked && previousQuestion) data.set('previous_question',previousQuestion);
      if (cfg.ai && root.querySelector('.abhsa-ai-consent-check')?.checked) data.set('ai_consent', '1');
      try {
        const result = await request(data);
        previousQuestion=q.length<=500?q:''; if(followup) followup.hidden=!previousQuestion; if(followupCheck) followupCheck.checked=false;
        showAnswer('success', result.source === 'ai' ? 'Antwort von NUTZI (KI)' : result.source === 'knowledge' ? 'Antwort aus der ABH-Wissensdatenbank' : result.source === 'web' ? 'Freigegebene NUTZI-Quellen' : result.source === 'catalog' ? 'Dokumentierte ABH-Katalogdaten' : 'NUTZI – Ihr digitaler Fachassistent', result.answer, result.links || [], result.sources || []);
      } catch (err) {
        showAnswer('notice', 'Hinweis zu Ihrer Frage', err.message);
      }
      finally { sendQuestion.disabled = false; }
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
      form.addEventListener('submit', (event) => {
        event.preventDefault();
        const q = input.value.trim();
        if (!q) { status.textContent = 'Bitte geben Sie Ihre Frage ein.'; input.focus(); return; }
        const root = document.querySelector('[data-abhsa-widget]');
        if (!root) { status.textContent = 'Der Assistent ist gerade nicht verfügbar. Nutzen Sie bitte Kontakt.'; return; }
        const detail = { question: q, trigger: input, handled: false };
        root.dispatchEvent(new CustomEvent('abhsa:home-question', { detail }));
        status.textContent = detail.handled ? '' : 'Bitte warten Sie auf die laufende Antwort.';
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  } else {
    initialize();
  }
})();
