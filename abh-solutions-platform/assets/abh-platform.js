(function(){
  'use strict';
  function validatePanel(form,n){
    var panel=form.querySelector('[data-step-panel="'+n+'"]');if(!panel)return true;
    if(n===3)refreshMedia(form);
    var fields=panel.querySelectorAll('input,select,textarea');
    for(var i=0;i<fields.length;i++){
      var field=fields[i];if(!field.willValidate)continue;
      if(!field.checkValidity()){
        setStep(form,n);var details=field.closest('details');if(details)details.open=true;
        field.reportValidity();return false;
      }
    }return true;
  }
  function fileAllowed(file){return ['image/jpeg','image/png','image/webp'].includes(file.type)&&file.size>0&&file.size<=10*1024*1024;}
  function releaseUrls(node){if(!node)return;(node._abhwUrls||[]).forEach(function(url){URL.revokeObjectURL(url);});node.querySelectorAll('.abhw-upload-tile').forEach(function(tile){(tile._abhwUrls||[]).forEach(function(url){URL.revokeObjectURL(url);});});node._abhwUrls=[];node.textContent='';}
  function addImage(node,file,alt){var img=document.createElement('img');img.alt=alt||'Bildvorschau';if(typeof file==='string')img.src=file;else{var url=URL.createObjectURL(file);node._abhwUrls=node._abhwUrls||[];node._abhwUrls.push(url);img.src=url;}node.appendChild(img);return img;}
  function filesIn(input){return input?Array.from(input.files||[]):[];}
  function refreshMedia(form){
    form.querySelectorAll('.abhw-main-image').forEach(function(group){
      var input=group.querySelector('input[type=file]'),preview=group.querySelector('[data-abh-image-preview]'),clear=group.querySelector('[data-abhw-clear-main]');
      if(!input||!preview)return;var files=filesIn(input);input.setCustomValidity(files.length>1||files.some(function(f){return !fileAllowed(f);})?'Bitte ein JPG-, PNG- oder WebP-Bild bis 10 MB auswählen.':'');
      releaseUrls(preview);if(files.length&&fileAllowed(files[0]))addImage(preview,files[0],'Neues Hauptbild');if(clear)clear.hidden=!files.length;
    });
    var input=form.querySelector('[name="abhsp_gallery_upload[]"]');if(!input)return;
    var preview=form.querySelector('[data-abhw-gallery-preview]'),count=form.querySelector('[data-abhw-gallery-count]');
    var kept=form.querySelectorAll('[name="abhsp_gallery_keep[]"]:checked').length,files=filesIn(input),size=files.reduce(function(sum,f){return sum+f.size;},0);
    var error=files.some(function(f){return !fileAllowed(f);})?'Nur JPG, PNG oder WebP bis 10 MB je Datei.':kept+files.length>12?'Maximal 12 zusätzliche Bilder.':size>40*1024*1024?'Die zusätzlichen Bilder dürfen zusammen höchstens 40 MB groß sein.':'';
    var expected=form.querySelector('[name="abhsp_gallery_upload_count"]');if(expected)expected.value=String(files.length);
    input.setCustomValidity(error);if(count){count.textContent=error||((kept+files.length)+' von 12 zusätzlichen Bildern · '+files.length+' neu ausgewählt');count.classList.toggle('abhw-error',!!error);}
    if(preview){releaseUrls(preview);files.slice(0,12).forEach(function(file,i){var tile=document.createElement('div');tile.className='abhw-upload-tile';if(fileAllowed(file))addImage(tile,file,file.name);var name=document.createElement('span');name.textContent=file.name;tile.appendChild(name);var remove=document.createElement('button');remove.type='button';remove.textContent='Entfernen';remove.setAttribute('data-abhw-remove',String(i));tile.appendChild(remove);preview.appendChild(tile);});}
    if(form.getAttribute('data-step')==='4')renderReview(form);
  }
  function renderReview(form){
    var root=form.querySelector('[data-abhw-review-media]'),facts=form.querySelector('[data-abhw-review-details]');if(!root||!facts)return;
    releaseUrls(root);facts.textContent='';var type=form.querySelector('[name="content_type"]').value;
    var main=form.querySelector('[name="'+(type==='vehicle'?'vehicle_image':'news_image')+'"]');var mainfile=filesIn(main)[0];var current=main&&main.closest('.abhw-main-image').querySelector('.abhw-current-main img');
    if(mainfile&&fileAllowed(mainfile))addImage(root,mainfile,'Hauptbild').className='abhw-review-main';else if(current)addImage(root,current.src,'Bestehendes Hauptbild').className='abhw-review-main';
    if(type==='vehicle'){
      form.querySelectorAll('.abhw-existing-card').forEach(function(card){var field=card.querySelector('input'),img=card.querySelector('img');if(field.checked&&img)addImage(root,img.src,'Zusatzbild');});
      filesIn(form.querySelector('[name="abhsp_gallery_upload[]"]')).filter(fileAllowed).slice(0,12).forEach(function(file){addImage(root,file,file.name);});
    }
    if(!root.children.length){var empty=document.createElement('p');empty.textContent='Keine Bilder ausgewählt.';root.appendChild(empty);}
    var dl=document.createElement('dl');var seen={};
    form.querySelectorAll('[data-step-panel="2"] input:not([type=hidden]),[data-step-panel="2"] select,[data-step-panel="2"] textarea').forEach(function(field){if(field.matches(':disabled')||!field.name||seen[field.name])return;var v=field.tagName==='SELECT'?Array.from(field.selectedOptions).filter(function(o){return o.value!=='';}).map(function(o){return o.textContent;}).join(', '):field.value;if(!v)return;seen[field.name]=true;
      var label=field.closest('label');var text=label?Array.from(label.childNodes).filter(function(n){return n.nodeType===3||n.nodeName==='STRONG';}).map(function(n){return n.textContent.trim();}).filter(Boolean).join(' '):field.name;var dt=document.createElement('dt'),dd=document.createElement('dd');dt.textContent=text||field.name;dd.textContent=v;dl.append(dt,dd);});
    facts.appendChild(dl);
  }
  document.addEventListener('invalid',function(event){var field=event.target,form=field.closest&&field.closest('.abhsp-wizard');if(!form)return;var panel=field.closest('[data-step-panel]');if(panel&&panel.hidden)setStep(form,Number(panel.dataset.stepPanel));var details=field.closest('details');if(details)details.open=true;},true);
  document.addEventListener('click',function(event){var remove=event.target.closest('[data-abhw-remove]'),clear=event.target.closest('[data-abhw-clear-main]');if(!remove&&!clear)return;var form=event.target.closest('.abhsp-wizard');if(!form)return;if(clear){clear.closest('.abhw-main-image').querySelector('input[type=file]').value='';}else{var field=form.querySelector('[name="abhsp_gallery_upload[]"]');try{var dt=new DataTransfer();filesIn(field).forEach(function(file,i){if(i!==Number(remove.dataset.abhwRemove))dt.items.add(file);});field.files=dt.files;}catch(e){field.value='';}}refreshMedia(form);});
  function updatePreview(form){
    var title=form.querySelector('#abhsp_title');
    var summary=form.querySelector('#abhsp_summary');
    var titleTarget=form.querySelector('[data-preview-title]');
    var summaryTarget=form.querySelector('[data-preview-summary]');
    var facts=form.querySelector('[data-preview-facts]');
    if(titleTarget) titleTarget.textContent=title&&title.value?title.value:'Ihr Titel erscheint hier';
    if(summaryTarget) summaryTarget.textContent=summary&&summary.value?summary.value:'Ihre Kurzbeschreibung erscheint hier.';
    if(facts){
      var type=form.querySelector('#abhsp_content_type');
      var names=type&&type.value==='vehicle'?['vehicle_type','body_type','base_vehicle','location']:['news_kind','event_date','event_location'];
      var values=names.map(function(name){
        var field=form.querySelector('[name="'+name+'"]');
        if(!field||field.disabled||!field.value) return '';
        if(name==='news_kind'){
          var option=field.options[field.selectedIndex];
          return option?option.text:'';
        }
        return field.value;
      }).filter(Boolean);
      facts.textContent=values.join(' · ');
    }
    if(form.getAttribute('data-step')==='4') renderReview(form);
    var typeNode=form.querySelector('[data-preview-type]');
    var selector=form.querySelector('#abhsp_content_type');
    if(typeNode&&selector) typeNode.textContent=selector.value==='vehicle'?'FAHRZEUG':'AKTUELLES';
  }
  function setStep(form,step,moveFocus){
    var current=Math.max(1,Math.min(4,step));
    form._abhwReached=Math.max(form._abhwReached||1,current);
    form.querySelectorAll('[data-abhw-step]').forEach(function(btn){var n=Number(btn.dataset.abhwStep);btn.disabled=n>form._abhwReached;btn.classList.toggle('is-done',n<current);if(n===current)btn.setAttribute('aria-current','step');else btn.removeAttribute('aria-current');});
    form.setAttribute('data-step',String(current));
    form.querySelectorAll('[data-step-panel]').forEach(function(panel){
      panel.hidden=Number(panel.getAttribute('data-step-panel'))!==current;
    });
    var fill=form.querySelector('.abhsp-progress-fill');
    var label=form.querySelector('.abhsp-progress-label');
    var labels=['Grunddaten','Daten und Beschreibung','Bilder und Medien','Vorschau und Freigabe'];
    if(fill) fill.style.width=((current/4)*100)+'%';
    if(label) label.textContent='Schritt '+current+' von 4 · '+labels[current-1];
    var back=form.querySelector('[data-abh-back]');
    var next=form.querySelector('[data-abh-next]');
    var submit=form.querySelector('.abhsp-step-submit');
    if(back) back.hidden=current===1;
    if(next) next.hidden=current===4;
    if(submit) submit.hidden=current!==4;
    if(current===4) updatePreview(form);
    var heading=form.querySelector('[data-step-panel="'+current+'"] h3');
    if(heading&&moveFocus){heading.setAttribute('tabindex','-1');heading.focus();}
  }
  function setType(form,type){
    form.setAttribute('data-type',type||''); var hiddenType=form.querySelector('input[name="content_type"]'); if(hiddenType) hiddenType.value=type||'';
    form.querySelectorAll('.abhsp-fieldset').forEach(function(group){
      var active=!!type&&group.classList.contains(type==='vehicle'?'abhsp-vehicle-fields':'abhsp-news-fields');
      group.disabled=!active;
    });
    form.querySelectorAll('.abhsp-feature-home input,.abhsp-monthly-offer input').forEach(function(el){el.disabled=type!=='vehicle';});
    var step2=form.querySelector('[data-abhw-step="2"] strong');if(step2)step2.textContent=type==='news'?'Meldungsdetails':'Fahrzeugdaten';
    updatePreview(form);
  }
  function readForm(form){
    var data={};
    form.querySelectorAll('input[name],textarea[name],select[name]').forEach(function(field){
      if(field.type==='file'||field.type==='hidden'||field.name.indexOf('nonce')!==-1||field.name==='privacy'||field.name==='abhsp_gallery_keep[]'||field.name==='abhsp_portal_submit') return;
      data[field.name]=field.multiple?Array.from(field.selectedOptions).map(function(o){return o.value;}):field.type==='checkbox'?field.checked:field.value;
    });
    return data;
  }
  function saveDraft(form){
    var key=form.getAttribute('data-draft-key');
    if(!key) return;
    var data=readForm(form);
    if(!data.title&&!data.summary&&!data.details) return;
    try{
      localStorage.setItem(key,JSON.stringify({savedAt:Date.now(),fields:data}));
      var status=form.querySelector('[data-abh-autosave-status]');
      if(status) status.textContent='Textentwurf lokal gespeichert · '+new Date().toLocaleTimeString('de-DE',{hour:'2-digit',minute:'2-digit'})+' · Bilder werden nicht gespeichert.';
    }catch(error){
      var status=form.querySelector('[data-abh-autosave-status]');
      if(status) status.textContent='Automatisches Speichern ist in diesem Browser nicht verfügbar.';
    }
  }
  function scheduleSave(form){
    window.clearTimeout(form._abhspSaveTimer);
    form._abhspSaveTimer=window.setTimeout(function(){saveDraft(form);},700);
  }
  function applyDraft(form,fields){
    Object.keys(fields||{}).forEach(function(name){
      var field=form.querySelector('select[multiple][name="'+name+'"]')||form.querySelector('[name="'+name+'"]');
      if(!field||name==='abhsp_gallery_keep[]'||field.type==='file'||field.type==='hidden'||(field.disabled&&field.id==='abhsp_content_type')) return;
      if(field.multiple){Array.from(field.options).forEach(function(o){o.selected=Array.isArray(fields[name])&&fields[name].includes(o.value);});}
      else if(field.type==='checkbox') field.checked=!!fields[name];
      else field.value=fields[name]||'';
    });
    var selector=form.querySelector('#abhsp_content_type');
    if(selector){setType(form,selector.value);}
    updatePreview(form);
  }
  document.addEventListener('click',function(event){
    var stepButton=event.target.closest('[data-abhw-step]');
    var next=event.target.closest('[data-abh-next]');
    var back=event.target.closest('[data-abh-back]');
    if(!next&&!back&&!stepButton) return;
    var form=event.target.closest('.abhsp-wizard');
    if(!form) return;
    if(back){setStep(form,Number(form.getAttribute('data-step'))-1,true);return;}
    var current=Number(form.getAttribute('data-step'));
    var desired=stepButton?Number(stepButton.dataset.abhwStep):current+1;
    if(desired>current){for(var n=1;n<desired;n++){if(!validatePanel(form,n))return;}}
    setStep(form,desired,true);
  });
  document.addEventListener('change',function(event){
    var form=event.target&&event.target.closest('.abhsp-wizard');
    if(!form) return;
    if(event.target.id==='abhsp_content_type'){
      event.target.setCustomValidity('');
      setType(form,event.target.value);
    } else updatePreview(form);
  });
  document.addEventListener('input',function(event){
    var form=event.target&&event.target.closest('.abhsp-wizard');
    if(form){updatePreview(form);scheduleSave(form);}
  });
  document.addEventListener('change',function(event){
    var form=event.target&&event.target.closest('.abhsp-wizard');
    if(form&&event.target.type!=='file') scheduleSave(form);
    if(form&&(event.target.type==='file'||event.target.name==='abhsp_gallery_keep[]')) refreshMedia(form);
  });
  document.addEventListener('click',function(event){
    var suggest=event.target.closest('[data-abh-suggest-copy]');
    var restore=event.target.closest('[data-abh-restore-draft]');
    var clear=event.target.closest('[data-abh-clear-draft]');
    var form=event.target.closest('.abhsp-wizard');
    if(suggest&&form){
      var type=form.querySelector('#abhsp_content_type').value;
      var title=form.querySelector('[name="title"]').value.trim();
      var summary=form.querySelector('[name="summary"]');
      if(type==='vehicle'){
        var body=form.querySelector('[name="body_type"]').value.trim();
        var base=form.querySelector('[name="base_vehicle"]').value.trim();
        var use=form.querySelector('[name="application"]').value.trim();
        var pieces=[];if(body) pieces.push(body);if(base) pieces.push('auf Basis '+base);
        summary.value='Fahrzeuglösung'+(pieces.length?' mit '+pieces.join(' '):'')+(use?'. Einsatzbereich: '+use:'. Für den professionellen Einsatz konzipiert.');
      }else{
        var kind=form.querySelector('[name="news_kind"]');var kindText=kind&&kind.options[kind.selectedIndex]?kind.options[kind.selectedIndex].text:'Neuigkeit';
        var date=form.querySelector('[name="event_date"]').value;var location=form.querySelector('[name="event_location"]').value.trim();
        var when=date?new Date(date+'T12:00:00').toLocaleDateString('de-DE'):'';
        summary.value=(title?'Informationen zu „'+title+'“. ':'')+'Thema: '+kindText+(when?' · Termin: '+when:'')+(location?' · Ort: '+location:'');
      }
      summary.dispatchEvent(new Event('input',{bubbles:true}));
    }
    if(restore&&form){
      try{var saved=JSON.parse(localStorage.getItem(form.getAttribute('data-draft-key'))||'{}');applyDraft(form,saved.fields||{});restore.hidden=true;var status=form.querySelector('[data-abh-autosave-status]');if(status)status.textContent='Gespeicherter Entwurf geladen.';}catch(error){}
    }
    if(clear&&form){
      window.clearTimeout(form._abhspSaveTimer);
      try{localStorage.removeItem(form.getAttribute('data-draft-key'));}catch(error){}
      var restoreButton=form.querySelector('[data-abh-restore-draft]');if(restoreButton)restoreButton.hidden=true;
      var status=form.querySelector('[data-abh-autosave-status]');if(status)status.textContent='Lokaler Entwurf gelöscht. Die aktuellen Formularwerte bleiben erhalten.';
    }
  });
  function portalDestination(){
    var url=new URL(window.location.href);['abhsp_edit','abhsp_correct','abhsp_sent'].forEach(function(key){url.searchParams.delete(key);});url.searchParams.sort();url.hash='';return url.href;
  }
  document.addEventListener('DOMContentLoaded',function(){
    // Alpha 2: the dashboard does not render a wizard after a successful submission.
    var portal=document.querySelector('.abpc[data-abpc-user]');
    if(portal){try{var pendingKey='abhsp-submitted-'+portal.getAttribute('data-abpc-user');var submitted=JSON.parse(sessionStorage.getItem(pendingKey)||'null');if(submitted&&new URLSearchParams(window.location.search).get('abhsp_sent')==='1'&&submitted.destination===portalDestination()){localStorage.removeItem(submitted.key);}sessionStorage.removeItem(pendingKey);}catch(error){}}
    document.querySelectorAll('[data-abh-dropzone]').forEach(function(zone){
      ['dragenter','dragover'].forEach(function(name){zone.addEventListener(name,function(event){event.preventDefault();zone.classList.add('is-dragging');});});
      ['dragleave','drop'].forEach(function(name){zone.addEventListener(name,function(event){event.preventDefault();zone.classList.remove('is-dragging');});});
      zone.addEventListener('drop',function(event){var input=zone.querySelector('input[type="file"]');var files=event.dataTransfer&&event.dataTransfer.files;if(!input||!files||!files.length)return;try{input.files=files;input.dispatchEvent(new Event('change',{bubbles:true}));}catch(error){zone.querySelector('span').textContent='Bitte wählen Sie die Datei über den Dialog aus.';}});
    });
    document.querySelectorAll('.abhsp-wizard').forEach(function(form){
      var prefill=form.getAttribute('data-prefill');
      if(prefill){
        try{
          var values=JSON.parse(prefill);
          Object.keys(values).forEach(function(key){
            if(key.indexOf('abhx_')===0)return;
            if(key==='content_type'){
              var selector=form.querySelector('#abhsp_content_type');
              if(selector) selector.value=values[key];
              var hidden=form.querySelector('input[name="content_type"]');
              if(hidden) hidden.value=values[key];
              return;
            }
            var field=form.querySelector('[name="'+key+'"]') || form.querySelector('#abhsp_'+key);
            if(field&&field.type==='checkbox') field.checked=!!values[key];
            else if(field&&field.type!=='file') field.value=values[key]||'';
          });
        }catch(error){ /* keep the form usable with empty defaults */ }
      }
      var type=form.querySelector('#abhsp_content_type');
      if(type) setType(form,type.value);
      refreshMedia(form);
      setStep(form,1);
      try{
        var key=form.getAttribute('data-draft-key');var saved=key?JSON.parse(localStorage.getItem(key)||'null'):null;
        if(new URLSearchParams(window.location.search).get('abhsp_sent')==='1'&&key){localStorage.removeItem(key);saved=null;}
        if(saved&&saved.fields){var restore=form.querySelector('[data-abh-restore-draft]');if(restore)restore.hidden=false;var status=form.querySelector('[data-abh-autosave-status]');if(status)status.textContent='Ein lokaler Entwurf vom '+new Date(saved.savedAt).toLocaleString('de-DE')+' ist verfügbar.';}
      }catch(error){}
    });
  });
  document.addEventListener('submit',function(event){
    var form=event.target;
    if(!form||!form.classList.contains('abhsp-wizard')) return;
    if(Number(form.getAttribute('data-step'))!==4){event.preventDefault();return;}
    var type=form.querySelector('#abhsp_content_type');
    if(!type||!type.value){
      event.preventDefault();
      setStep(form,1,true);
      if(type){type.focus();type.setCustomValidity('Bitte wählen Sie zuerst Fahrzeug oder Aktuelles aus.');type.reportValidity();}
      return;
    }
    if(!event.defaultPrevented){for(var n=1;n<=4;n++){if(!validatePanel(form,n)){event.preventDefault();return;}}}
    if(!event.defaultPrevented){try{var portal=form.closest('.abpc[data-abpc-user]');var key=form.getAttribute('data-draft-key');if(portal&&key){window.clearTimeout(form._abhspSaveTimer);saveDraft(form);sessionStorage.setItem('abhsp-submitted-'+portal.getAttribute('data-abpc-user'),JSON.stringify({key:key,destination:portalDestination()}));}}catch(error){}}
  });
})();

/* 07 | Progressive vehicle finder. Same-page GET keeps site access controls. */
(function(){
  'use strict';
  function init(root,index){
    var form=root.querySelector('[data-abh-filter]'), controller=null, sequence=0;
    if(!form || !window.fetch || !window.AbortController || !window.DOMParser) return;
    function formUrl(){
      var url=new URL(form.action,location.href);
      Array.from(url.searchParams.keys()).forEach(function(k){if(k.indexOf('abh_')===0)url.searchParams.delete(k);});
      new FormData(form).forEach(function(v,k){if(v!=='')url.searchParams.set(k,v);else url.searchParams.delete(k);});
      return url;
    }
    function load(url){
      if(url.origin!==location.origin){location.href=url.href;return;}
      if(controller)controller.abort();controller=new AbortController();var token=++sequence;
      root.setAttribute('aria-busy','true');root.querySelector('.abhsp-finder-loading').hidden=false;
      fetch(url.href,{credentials:'same-origin',signal:controller.signal,cache:'no-store'}).then(function(response){if(!response.ok)throw Error('HTTP');return response.text();}).then(function(html){
        if(token!==sequence)return;
        var doc=new DOMParser().parseFromString(html,'text/html'), next=doc.querySelectorAll('[data-abh-finder]')[index];
        if(!next)throw Error('Finder not found');
        var nextForm=next.querySelector('[data-abh-filter]');
        var heading=root.querySelector('[data-abh-archive-heading]'), nextHeading=next.querySelector('[data-abh-archive-heading]');
        if(heading&&nextHeading)heading.innerHTML=nextHeading.innerHTML;
        var wasOpen=!!form.querySelector('.abhsp-advanced-filters[open]'); var openGroups=Array.from(form.querySelectorAll('.abhsp-filter-group[open]')).map(function(x){return x.getAttribute('data-abh-group');});
        var focused=document.activeElement, focusName=form.contains(focused)?focused.name:null;
        form.innerHTML=nextForm.innerHTML;
        var details=form.querySelector('.abhsp-advanced-filters');if(details&&wasOpen)details.open=true; form.querySelectorAll('.abhsp-filter-group').forEach(function(g){if(openGroups.indexOf(g.getAttribute('data-abh-group'))!==-1)g.open=true;});
        if(focusName){var target=form.elements.namedItem(focusName);if(target&&target.focus)target.focus({preventScroll:true});}
        root.querySelector('.abhsp-result-count').textContent=next.querySelector('.abhsp-result-count').textContent;
        root.querySelector('[data-abh-results]').innerHTML=next.querySelector('[data-abh-results]').innerHTML;
        if(document.querySelectorAll('[data-abh-finder]').length===1)try{history.replaceState(history.state,'',url.href);}catch(e){}
      }).catch(function(err){if(err.name!=='AbortError'&&token===sequence)location.href=url.href;}).finally(function(){if(token===sequence){root.removeAttribute('aria-busy');root.querySelector('.abhsp-finder-loading').hidden=true;}});
    }
    form.addEventListener('submit',function(e){e.preventDefault();load(formUrl());});
    form.addEventListener('change',function(e){if(e.target.tagName==='SELECT')load(formUrl());});
    root.addEventListener('click',function(e){var a=e.target.closest('a[data-abh-reset],a[data-abh-page],a[data-abh-chip],a[data-abh-layout]');if(!a||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0)return;e.preventDefault();load(new URL(a.href,location.href));});
  }
  function ready(){document.querySelectorAll('[data-abh-finder]').forEach(init);}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();
})();
/* 08 | Nachrichten: progressive, gleichseitige Filterung. */
(function(){function init(root,index){var form=root.querySelector('[data-abh-news-form]'),ctrl,seq=0;if(!form||!window.fetch||!window.AbortController||!window.DOMParser)return;function load(url){if(url.origin!==location.origin){location.href=url.href;return;}if(ctrl)ctrl.abort();ctrl=new AbortController();var n=++seq;root.setAttribute('aria-busy','true');root.querySelector('.abhsp-news-loading').hidden=false;fetch(url.href,{credentials:'same-origin',signal:ctrl.signal,cache:'no-store'}).then(function(r){if(!r.ok)throw Error('HTTP');return r.text();}).then(function(h){if(n!==seq)return;var next=new DOMParser().parseFromString(h,'text/html').querySelectorAll('[data-abh-news]')[index];if(!next)throw Error('News');var nf=next.querySelector('[data-abh-news-form]');Array.from(form.elements).forEach(function(e){if(e.name&&nf.elements.namedItem(e.name))e.value=nf.elements.namedItem(e.name).value;});root.querySelector('[data-abh-news-results]').innerHTML=next.querySelector('[data-abh-news-results]').innerHTML;try{history.replaceState(history.state,'',url.href);}catch(e){}}).catch(function(e){if(e.name!=='AbortError'&&n===seq)location.href=url.href;}).finally(function(){if(n===seq){root.removeAttribute('aria-busy');root.querySelector('.abhsp-news-loading').hidden=true;}});}
function submit(){var u=new URL(form.action,location.href);new FormData(form).forEach(function(v,k){if(v)u.searchParams.set(k,v);else u.searchParams.delete(k);});u.searchParams.delete('abh_news_page');load(u);}form.addEventListener('submit',function(e){e.preventDefault();submit();});form.addEventListener('change',function(e){if(e.target.tagName==='SELECT')submit();});root.addEventListener('click',function(e){var a=e.target.closest('[data-abh-news-nav]');if(!a||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0)return;e.preventDefault();load(new URL(a.href,location.href));});}function ready(){document.querySelectorAll('[data-abh-news]').forEach(init);}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();})();
