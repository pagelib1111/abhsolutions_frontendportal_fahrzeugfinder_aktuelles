"""Offline HTML fixture browser smoke test. Requires Playwright + Chromium; not a live WP test."""
from pathlib import Path
from playwright.sync_api import sync_playwright
import sys
root=Path(sys.argv[1] if len(sys.argv)>1 else Path(__file__).parent.parent/'preview').resolve()
checks=0
def check(value,label):
    global checks
    assert value, label
    checks+=1;print('PASS '+label)
with sync_playwright() as p:
    browser=p.chromium.launch(executable_path='/usr/bin/chromium',headless=True,args=['--no-sandbox'])
    for size in [(1440,1000),(768,1024),(390,844),(320,720)]:
        page=browser.new_page(viewport={'width':size[0],'height':size[1]})
        errors=[];page.on('pageerror',lambda e: errors.append(str(e)))
        for view in ['overview','vehicles','admin','wizard','news-wizard']:
            page.set_content((root/(view+'.html')).read_text(),wait_until='load')
            check(page.locator('.abpc').count()==1,f'{view}: portal rendered at {size[0]}px')
            check(page.evaluate('document.documentElement.scrollWidth <= window.innerWidth+1'),f'{view}: no horizontal page overflow at {size[0]}px')
            if view=='overview':
                check(page.locator('.abpc-kpi').count()==4,f'Four KPI cards at {size[0]}px')
                check(page.locator('.abhsp-wizard').count()==0,f'Wizard not present by default at {size[0]}px')
                check(page.locator('.abpc-nav a').count()==5,f'All five navigation links at {size[0]}px')
            if view=='vehicles':
                page.locator('.abpc-status-change summary').click()
                check(page.locator('.abpc-status-change form select').is_visible(),f'Quick status disclosure at {size[0]}px')
            if view=='wizard':
                check(page.locator('input[name=content_type]').input_value()=='vehicle',f'Vehicle type retained at {size[0]}px')
                page.locator('#abhsp_title').fill('Browser fixture')
                page.locator('#abhsp_summary').fill('Fiktiver Datensatz')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="2"]').is_visible(),f'Wizard step 2 opens at {size[0]}px')
                for name,val in [('vehicle_type','Kastenwagen'),('body_type','Werkstatt'),('application','Handwerk')]:page.locator(f'[name={name}]').fill(val)
                page.locator('select[name=availability]').select_option('on_request')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="3"]').is_visible(),f'Wizard preview opens at {size[0]}px')
                check(page.locator('[data-preview-title]').inner_text()=='Browser fixture',f'Wizard preview title at {size[0]}px')
                page.locator('[data-abh-back]').click()
                check(page.locator('[data-step-panel="2"]').is_visible(),f'Wizard back navigation at {size[0]}px')
            if view=='news-wizard':
                check(page.locator('input[name=content_type]').input_value()=='news',f'News type retained at {size[0]}px')
                page.locator('#abhsp_title').fill('Testmeldung');page.locator('#abhsp_summary').fill('Fiktive Meldung');page.locator('[data-abh-next]').click()
                check(page.locator('.abhsp-news-fields').is_visible() and page.locator('[name=vehicle_type]').is_disabled(),f'News wizard isolates relevant fields at {size[0]}px')
                page.locator('[data-abh-next]').click()
                check(page.locator('[data-step-panel="3"]').is_visible(),f'News preview opens at {size[0]}px')
            if view=='overview' and size[0] in (1440,390):page.screenshot(path=str(root/f'overview-{size[0]}.png'),full_page=True)
        check(not errors,f'No uncaught browser JS errors at {size[0]}px')
        page.close()
    browser.close()
print(f'TOTAL {checks} PASS')
