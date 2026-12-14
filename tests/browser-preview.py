"""Offline HTML fixture browser smoke test. Playwright + Chromium; no live WordPress requests."""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys, base64
root=Path(sys.argv[1] if len(sys.argv)>1 else Path(__file__).parent.parent/'preview').resolve()
checks=0
def check(value,label):
    global checks
    assert value, label
    checks+=1;print('PASS '+label,flush=True)
# A tiny original fixture PNG, no external requests or media dependencies.
png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=')
def upload(name='test.png',data=png,mime='image/png'):
    return {'name':name,'mimeType':mime,'buffer':data}
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',headless=True,args=['--no-sandbox'])
    for size in [(1440,1000),(768,1024),(390,844),(320,720)]:
        page=browser.new_page(viewport={'width':size[0],'height':size[1]})
        errors=[];page.on('pageerror',lambda e: errors.append(str(e)))
        def fit(label):check(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth+1'),label+f' no horizontal overflow at {size[0]}px')
        for view in ['overview','vehicles','admin','wizard','news-wizard','edit-wizard']:
            page.set_content((root/(view+'.html')).read_text(),wait_until='load')
            check(page.locator('.abpc').count()==1,f'{view}: portal rendered at {size[0]}px');fit(view)
            if view=='overview':
                check(page.locator('.abpc-kpi').count()==4,f'Four KPI cards at {size[0]}px')
                check(page.locator('.abhsp-wizard').count()==0,f'Wizard omitted by default at {size[0]}px')
                check(page.locator('.abpc-nav a').count()==5,f'All navigation links at {size[0]}px')
            if view=='vehicles':
                page.locator('.abpc-status-change summary').click()
                check(page.locator('.abpc-status-change form select').is_visible(),f'Quick status disclosure at {size[0]}px')
            if view=='wizard':
                check(page.locator('input[name=content_type]').input_value()=='vehicle',f'Vehicle type retained at {size[0]}px')
                check(page.locator('[data-abhw-step]').count()==4,f'Four wizard steps at {size[0]}px')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="1"]').is_visible(),f'Missing required basics prevent next at {size[0]}px')
                page.locator('#abhsp_title').fill('Opel Movano – Mobile Servicelösung')
                page.locator('#abhsp_summary').fill('Fiktives Fahrzeug zur Vorschau der Eingabemaske. Eine flexible Lösung für mobile Handwerksbetriebe.')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="2"]').is_visible(),f'Wizard step 2 opens at {size[0]}px');fit('technical')
                check(page.locator('.abhsp-attribute-field').count()==19,f'All 19 attribute controls at {size[0]}px')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="2"]').is_visible(),f'Missing vehicle data prevents next at {size[0]}px')
                for name,val in [('vehicle_type','Kastenwagen'),('body_type','Werkstattausbau'),('application','Handwerk'),('base_vehicle','Opel Movano'),('location','Wunstorf')]:page.locator(f'[name={name}]').fill(val)
                page.locator('select[name=availability]').select_option('on_request')
                page.locator('select[name=abhx_getriebeart]').select_option('Schaltgetriebe')
                page.locator('[name=abhx_lieferzeit]').fill('0')
                page.locator('[name=details]').fill('Flexibles Regalsystem und integrierte Energieversorgung. Alle Angaben sind Beispieldaten.')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="3"]').is_visible(),f'Media step opens at {size[0]}px');fit('media')
                # Gallery limit, MIME check, previews and removal.
                gallery=page.locator('[name="abhsp_gallery_upload[]"]')
                gallery.set_input_files([upload(f'test-{i}.png') for i in range(13)])
                check('Maximal 12' in page.locator('[data-abhw-gallery-count]').inner_text(),f'Gallery limit enforced at {size[0]}px')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="3"]').is_visible(),f'Invalid gallery blocks preview at {size[0]}px')
                gallery.set_input_files([upload('bad.txt',b'not an image','text/plain')])
                check('Nur JPG' in page.locator('[data-abhw-gallery-count]').inner_text(),f'Unsupported MIME rejected at {size[0]}px')
                gallery.set_input_files([upload('detail1.png'),upload('detail2.png')])
                check(page.locator('[data-abhw-gallery-preview] img').count()==2,f'Two gallery previews at {size[0]}px')
                page.locator('[data-abhw-remove]').first.click()
                check(gallery.evaluate('(el)=>el.files.length')==1,f'Remove chosen file at {size[0]}px')
                check(page.locator('[name=abhsp_gallery_upload_count]').input_value()=='1',f'Upload count synchronized at {size[0]}px')
                main=page.locator('[name=vehicle_image]');main.set_input_files(upload('main.png'))
                check(page.locator('.abhsp-vehicle-fields [data-abh-image-preview] img').count()==1,f'Main image preview at {size[0]}px')
                page.locator('.abhsp-vehicle-fields [data-abhw-clear-main]').click()
                check(main.evaluate('(el)=>el.files.length')==0,f'Main selection reset at {size[0]}px')
                main.set_input_files(upload('main.png'))
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="4"]').is_visible(),f'Full preview opens at {size[0]}px');fit('preview')
                check(page.locator('[data-preview-title]').inner_text()=='Opel Movano – Mobile Servicelösung',f'Preview title at {size[0]}px')
                check(page.locator('[data-abhw-review-media] img').count()==2,f'Preview includes both images at {size[0]}px')
                check('Schaltgetriebe' in page.locator('[data-abhw-review-details]').inner_text() and 'Lieferzeit' in page.locator('[data-abhw-review-details]').inner_text(),f'Preview includes technical data and zero value at {size[0]}px')
                check(page.locator('[name=privacy]').is_visible() and not page.locator('[name=privacy]').is_checked(),f'Publication consent not preselected at {size[0]}px')
                page.locator('[data-abhw-step="2"]').click()
                check(page.locator('[data-step-panel="2"]').is_visible(),f'Direct return to visited step at {size[0]}px')
                page.locator('[name=vehicle_type]').fill('')
                page.locator('[data-abhw-step="4"]').click()
                check(page.locator('[data-step-panel="2"]').is_visible(),f'Forward navigation rechecks previous fields at {size[0]}px')
                page.locator('[name=vehicle_type]').fill('Kastenwagen');page.locator('[data-abhw-step="4"]').click()
                check(page.locator('[data-step-panel="4"]').is_visible() and main.evaluate('(el)=>el.files.length')==1,f'Images preserved through step navigation at {size[0]}px')
                # Optional photos only for screenshots; automated validation still uses tiny synthetic PNGs.
                if size[0] in (1440,390):
                    if (root/'sample-main.jpg').is_file() and (root/'sample-detail.jpg').is_file():
                        page.locator('[data-abhw-step="3"]').click()
                        main.set_input_files(str(root/'sample-main.jpg'));gallery.set_input_files(str(root/'sample-detail.jpg'))
                        page.wait_for_timeout(300);page.locator('.abhsp-wizard').screenshot(path=str(root/f'wizard-media-{size[0]}.png'))
                        page.locator('[data-abhw-step="4"]').click()
                    page.wait_for_timeout(350);page.locator('.abhsp-wizard').screenshot(path=str(root/f'wizard-preview-{size[0]}.png'))
            if view=='news-wizard':
                check(page.locator('input[name=content_type]').input_value()=='news',f'News type retained at {size[0]}px')
                page.locator('#abhsp_title').fill('Testmeldung');page.locator('#abhsp_summary').fill('Fiktive Meldung');page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="2"] .abhsp-news-fields').is_visible() and page.locator('[name=vehicle_type]').is_disabled(),f'News isolates relevant details at {size[0]}px')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="3"] .abhsp-news-fields').is_visible() and page.locator('[name="abhsp_gallery_upload[]"]').is_disabled(),f'News has own image step at {size[0]}px')
                page.locator('[name=news_image]').set_input_files(upload('news.png'))
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="4"]').is_visible() and page.locator('[data-abhw-review-media] img').count()==1,f'News image preview at {size[0]}px')
                check(page.locator('[name=offer_month]').is_disabled() and page.locator('[name=feature_home]').is_disabled(),f'News does not post vehicle proposals at {size[0]}px')
            if view=='edit-wizard':
                # Fixture is an existing published vehicle with two images. No upload or submit occurs.
                page.locator('[data-abh-next]').click()
                for name in ['vehicle_type','body_type','application']:page.locator(f'[name={name}]').fill('Test')
                page.locator('select[name=availability]').select_option('on_request');page.locator('[data-abh-next]').click()
                check(page.locator('.abhw-current-main').first.is_visible(),f'Existing main image visible at {size[0]}px')
                check(page.locator('[name="abhsp_gallery_keep[]"]:checked').count()==2,f'Existing gallery selected by default at {size[0]}px')
                page.locator('[name="abhsp_gallery_keep[]"]').first.uncheck();page.locator('[data-abh-next]').click()
                check(page.locator('[data-abhw-review-media] img').count()==2,f'Preview retains main and selected existing image at {size[0]}px')
        check(not errors,f'No uncaught browser JS errors at {size[0]}px')
        page.close()
    browser.close()
print(f'TOTAL {checks} PASS')
