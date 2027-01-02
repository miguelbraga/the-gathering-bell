"""Coverage, expiration and recovery with real FullCalendar assets and simulated REST."""
from pathlib import Path
import datetime
import json
from browser_support import launch_chromium

root = Path(__file__).resolve().parents[1] / 'the-gathering-bell'
assets = root / 'assets'
vendor = assets / 'vendor/fullcalendar'
now = datetime.datetime.now(datetime.timezone.utc)
today = now.date().isoformat()
end = (now.date() + datetime.timedelta(days=60)).isoformat()
row = {'id': 'a'*64, 'title': 'Community meeting', 'start': today, 'end': (now.date() + datetime.timedelta(days=1)).isoformat(),
       'allDay': True, 'extendedProps': {'location': 'Church', 'dateLabel': today}}
row['extendedProps']['source']={'id':'b'*32,'name':'Community','color':'#0044FF'}
meta = {'at': now.isoformat(), 'label': today, 'age': 0, 'fresh_for': 1, 'valid_for': 3, 'state': 'fresh'}
info = {'timezone': 'UTC', 'today': today, 'end': end, 'now': now.isoformat()}
opts = {'view':'dayGridMonth','mobile':'listMonth','color':'#487ca9','textColor':'#ffffff',
        'radius':4,'font':14,'times':True,'places':True,'details':True,'height':'auto','navigation':True,'switcher':True}
source = {'events':'data:text/plain,/events','info':'data:text/plain,/info','upcoming':'data:text/plain,/upcoming','refresh':0}
footer = """<div class="gathering-bell-freshness" hidden data-options='{"atualizacao":"nao","estado":"nao"}'>
<span class="gathering-bell-freshness-date"></span><span class="gathering-bell-freshness-state"></span></div>"""
status = '<p class="gathering-bell-live-status" role="status"></p><button class="gathering-bell-live-retry">Retry</button>'
payload = {'options':opts, 'source':source, 'locale':'en-US', 'hour12':False}
calendar = f"""<section class="gathering-bell-calendar" style="width:430px">{status}
<p class="gathering-bell-calendar-zone"></p><div class="gathering-bell-calendar-mount"></div>
<div class="gathering-bell-calendar-fallback gathering-bell-live-fallback"></div>{footer}
<script type="application/json" class="gathering-bell-calendar-data">{json.dumps(payload)}</script>
<dialog class="gathering-bell-event-dialog"><form method="dialog"><button>Close</button></form>
<h3 class="gathering-bell-event-title"></h3><p class="gathering-bell-event-date"></p>
<p class="gathering-bell-event-location"></p></dialog></section>"""
mock = f"""<script>
window.wp={{i18n:{{__:s=>s,_n:(s,p,n)=>n===1?s:p,sprintf:(s,v)=>s.replace(/%[sd]/,v)}}}};
window.partial=true;
window.fetch=async url=>new Response(JSON.stringify(url.includes('/info')?{json.dumps(info)}:{json.dumps([row])}),
{{headers:{{'X-TGB-Sync':JSON.stringify({json.dumps(meta)}),'X-TGB-Coverage':window.partial?'partial':'complete'}}}});
</script>"""
def inline(paths, tag):
    return ''.join(f'<{tag}>'+p.read_text(encoding='utf-8')+f'</{tag}>' for p in paths)

with launch_chromium() as browser:
    for theme in ('classic','breezy','forma','monarch','pulse'):
        path = vendor/'themes'/theme
        palette = path/'palette.css' if theme=='classic' else next((path/'palettes').glob('*.css'))
        css = inline([vendor/'skeleton.css',path/'theme.css',palette,assets/'css/calendar.css',assets/'css/freshness.css'], 'style')
        scripts = inline([assets/'js/freshness.js',assets/'js/frontend.js',vendor/'fullcalendar.global.js',
                          vendor/'locales-all/global.js',path/'global.js',assets/'js/calendar.js'], 'script')
        page = browser.new_page(viewport={'width':1000,'height':800})
        errors = []
        page.on('pageerror', lambda e: errors.append(str(e)))
        page.set_content('<!doctype html>'+css+calendar+mock+scripts)
        status_node = page.locator('.gathering-bell-live-status')
        status_node.get_by_text('Some calendars are unavailable. This view may be incomplete.').wait_for(timeout=5000)
        assert page.locator('.gathering-bell-freshness').is_hidden()
        item = page.locator('.gathering-bell-event').first
        item.wait_for(timeout=5000)
        assert page.locator('.gathering-bell-list-date-compact').is_visible()
        assert item.locator('.gathering-bell-source').inner_text()=='Community'
        assert 'rgb(0, 68, 255)' in item.locator('.gathering-bell-source').get_attribute('style')
        item.press('Enter')
        assert page.locator('dialog').is_visible() and 'Community' in page.locator('dialog').inner_text()
        page.locator('.gathering-bell-live-retry').wait_for(timeout=6000)
        assert not page.locator('dialog').is_visible() and not item.count()
        page.evaluate('window.partial=false')
        page.locator('.gathering-bell-live-retry').press('Enter')
        item.wait_for(timeout=5000)
        assert status_node.is_hidden() and not errors, errors
        print('PASS',theme,'partial, compact layout, keyboard, expiry and recovery',flush=True)
        page.close()
    page = browser.new_page()
    sources = []
    for key in ('a'*32,'b'*32):
        urls = {k:v+'?sources='+key if k!='refresh' else v for k,v in source.items()}
        sources.append('<section class="gathering-bell-live-list">'+status+'<div class="gathering-bell-live-results"></div>'+footer+
                       '<script type="application/json" class="gathering-bell-live-data">'+json.dumps({'source':urls,'args':{}})+'</script></section>')
    script = mock.replace(
        json.dumps([row]),'[{...'+json.dumps(row)+',title:url.includes("sources='+'a'*32+'")?"First":"Second"}]')
    page.set_content('<!doctype html>'+''.join(sources)+script+inline([assets/'js/freshness.js',assets/'js/frontend.js'],'script'))
    lists=page.locator('.gathering-bell-live-results')
    lists.nth(0).get_by_text('First').wait_for(timeout=4000)
    lists.nth(1).get_by_text('Second').wait_for(timeout=4000)
    assert 'Second' not in lists.nth(0).inner_text() and 'First' not in lists.nth(1).inner_text()
    print('PASS simultaneous filtered lists')
