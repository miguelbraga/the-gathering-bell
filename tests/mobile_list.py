"""Responsive list regression using the shipped FullCalendar and all five themes.
Run with CHROMIUM_PATH=/path/to/chromium python tests/mobile_list.py.
REST and WordPress integration are covered separately by browser.py/regression.php.
"""
from pathlib import Path
from playwright.sync_api import sync_playwright
import datetime, html, json, os

r=Path(__file__).resolve().parents[1]/'the-gathering-bell'
assets=r/'assets'
def script(path): return '<script>'+ (assets/path).read_text().replace('</script','<\\/script')+'</script>'
now=datetime.datetime(2026,12,12,22,29,tzinfo=datetime.timezone.utc)
# Freshness uses the real browser clock; the calendar itself has a fixed date.
today=now.date().isoformat(); end='2027-03-12'; day='2026-12-19'
long_title='Encontro de preparação para a celebração comunitária de Natal'
long_place='Igreja de Nossa Senhora da Luz, Estrada Almegue, Coimbra'
long_word='ABCDEFGHIJKLMNOPQRSTUVWXYZ'*4
opts={'view':'listMonth','mobile':'listMonth','color':'#487ca9','textColor':'#ffffff','radius':4,'font':16,'times':True,'places':True,'details':True,'height':'auto','navigation':True,'switcher':True}
translations={'Today':'Hoje','Month':'Mês','Week':'Semana','Wk':'Sem','Day':'Dia','List':'Lista','All day':'Todo o dia','Close':'Fechar','No events in this period.':'Sem eventos neste período.'}
wp='<script>const trans='+json.dumps(translations)+';window.wp={i18n:{__:s=>document.documentElement.lang===\"pt-PT\"?(trans[s]||s):s,_n:(s,p,n)=>n===1?s:p,sprintf:(s,v)=>s.replace(/%[sd]/,v)}};</script>'

def event(id,title,start,end,all_day=False,place=''):
    return {'id':id*64,'title':title,'start':start,'end':end,'allDay':all_day,'extendedProps':{'location':place,'dateLabel':day+' 17:00'}}
events=[event('a',long_title,day+'T17:00:00+00:00',day+'T18:00:00+00:00',False,long_place),event('b','Retiro paroquial durante todo o dia',day,'2026-12-20',True,long_place),event('c',long_word,'2026-12-24T23:00:00+00:00','2026-12-25T01:00:00+00:00')]

def fixture(theme, width, locale='pt-PT', times=True, places=True, view='listMonth', font=16):
    theme_dir=assets/'vendor/fullcalendar/themes'/theme
    palette=next(iter(sorted((theme_dir/'palettes').glob('*.css'))),theme_dir/'palette.css')
    styles=[assets/'vendor/fullcalendar/skeleton.css',theme_dir/'theme.css',palette,assets/'css/calendar.css',assets/'css/frontend.css',assets/'css/freshness.css']
    # Host emulates theme inheritance and a narrow column on a wide desktop viewport.
    css='<style>'+''.join(p.read_text() for p in styles)+ '\nbody{margin:0;font:18px/1.5 Arial,sans-serif}.test-column{margin:12px auto;width:'+str(width)+'px;max-width:100%;} </style>'
    js=wp+script('js/freshness.js')+script('js/frontend.js')+script('vendor/fullcalendar/fullcalendar.global.js')+script('vendor/fullcalendar/locales-all/global.js')+script(f'vendor/fullcalendar/themes/{theme}/global.js')+script('js/calendar.js')
    payload={'options':dict(opts,times=times,places=places,view=view,mobile=view,font=font),'locale':locale,'hour12':False,'timezone':'Europe/Lisbon','zoneLabel':'Europe/Lisbon','today':today,'now':now.isoformat(),'end':end,'events':events}
    snapshot={'at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'label':'Test date','age':0,'fresh_for':300,'valid_for':1800,'state':'fresh'}
    footer_opts={'atualizacao':'sim','estado':'sim','formato_atualizacao':'absoluto','alinhamento_atualizacao':'direita'}
    footer='<div class="gathering-bell-freshness" data-options="'+html.escape(json.dumps(footer_opts),quote=True)+'" data-snapshot="'+html.escape(json.dumps(snapshot),quote=True)+'" hidden><span class="gathering-bell-freshness-date"></span><span class="gathering-bell-freshness-state"></span></div>'
    dialog='<dialog class="gathering-bell-event-dialog"><form method="dialog"><button type="submit">Close</button></form><h3 class="gathering-bell-event-title"></h3><p class="gathering-bell-event-date"></p><p class="gathering-bell-event-location"></p></dialog>'
    return '<!doctype html><html lang="'+locale+'"><head>'+css+'</head><body><main class="test-column"><section class="gathering-bell-calendar"><p class="gathering-bell-calendar-zone">Horários: Europe/Lisbon · Eventos futuros</p><div class="gathering-bell-calendar-mount" hidden></div><div class="gathering-bell-calendar-fallback">Fallback</div>'+footer+'<script type="application/json" class="gathering-bell-calendar-data">'+json.dumps(payload)+'</script>'+dialog+'</section></main>'+js+'</body></html>'

# Check actual text-node rectangles, not just the presence of the source text.
inspect='''() => {
 const mount=document.querySelector('.gathering-bell-calendar-mount');
 const within=(a,b)=>a.left>=b.left-1 && a.right<=b.right+1 && a.top>=b.top-1 && a.bottom<=b.bottom+1;
 const clipping=[];
 for (const el of mount.querySelectorAll('.gathering-bell-list-title,.gathering-bell-list-location,.gathering-bell-list-time,.gathering-bell-list-date-compact')) {
   if(!el.getClientRects().length)continue;
   const walk=document.createTreeWalker(el,NodeFilter.SHOW_TEXT);
   while(walk.nextNode()) {
     const n=walk.currentNode; if(!n.textContent.trim())continue;
     const range=document.createRange();range.selectNodeContents(n);
     for(const rect of range.getClientRects()) {
       for(let ancestor=n.parentElement;ancestor&&ancestor!==mount;ancestor=ancestor.parentElement) {
         const st=getComputedStyle(ancestor);
         if(ancestor===el || /hidden|clip|auto|scroll/.test(st.overflowX)) {
           const b=ancestor.getBoundingClientRect();
           if(rect.left<b.left-1||rect.right>b.right+1)clipping.push({text:n.textContent.slice(0,30),reason:'horizontal',tag:ancestor.className,rect:rect.toJSON(),b:b.toJSON()});
         }
         if(/hidden|clip/.test(st.overflowY)) {
           const b=ancestor.getBoundingClientRect();
           if(rect.top<b.top-1||rect.bottom>b.bottom+1)clipping.push({text:n.textContent.slice(0,30),reason:'vertical',tag:ancestor.className});
         }
       }
       const b=mount.getBoundingClientRect(); if(rect.left<b.left-1||rect.right>b.right+1)clipping.push({text:n.textContent.slice(0,30),reason:'mount horizontal'});
     }
   }
 }
 const days=Array.from(mount.querySelectorAll('[data-date]')).filter(e=>e.nextElementSibling?.getAttribute('role')==='list');
 const stack=days.every(h=>h.getBoundingClientRect().bottom<=h.nextElementSibling.getBoundingClientRect().top+1);
 const times=Array.from(mount.querySelectorAll('.gathering-bell-list-time'));
 const timeStack=times.every(t=>t.getBoundingClientRect().bottom<=t.nextElementSibling.getBoundingClientRect().top+1);
 const compact=days.every(h=>h.querySelector('.gathering-bell-list-date-compact')?.getClientRects().length>0);
 return {clipping,stack,timeStack,compact,overflow:mount.scrollWidth-mount.clientWidth,footerOverflow:document.querySelector('.gathering-bell-freshness').scrollWidth-document.querySelector('.gathering-bell-freshness').clientWidth,days:days.length,titles:mount.querySelectorAll('.gathering-bell-list-title').length,times:times.length,places:mount.querySelectorAll('.gathering-bell-list-location').length};
}'''

if __name__=='__main__':
 with sync_playwright() as pw:
    browser=pw.chromium.launch(headless=True,**({'executable_path':os.environ['CHROMIUM_PATH']} if os.environ.get('CHROMIUM_PATH') else {}))
    page=browser.new_page(viewport={'width':1280,'height':1000});errors=[];page.on('pageerror',lambda e: errors.append(str(e)))
    count=0
    for theme in ['classic','breezy','forma','monarch','pulse']:
     for width in [280,320,360,390,430,640,1024]:
        page.goto('about:blank');page.set_content(fixture(theme,width));page.locator('.gathering-bell-list-title').first.wait_for();page.wait_for_timeout(100)
        result=page.evaluate(inspect)
        assert result['days']>=2 and result['titles']>=3, (theme,width,result)
        assert not result['clipping'] and result['overflow']<=1 and result['footerOverflow']<=1,(theme,width,result)
        if width<640: assert result['stack'] and result['timeStack'] and result['compact'],(theme,width,result)
        else: assert not result['compact'],(theme,width,result)
        if width==390:
            page.locator('.gathering-bell-list-title').filter(has_text=long_title).first.click();page.locator('dialog[open]').wait_for();assert page.locator('dialog h3').inner_text()==long_title;page.locator('dialog button').click();assert not page.locator('dialog').evaluate('e=>e.open')
        count+=1;print('PASS',theme,width,flush=True)
     # A resize within a desktop viewport changes the calendar layout, without a view reload.
     page.locator('.test-column').evaluate('(e)=>e.style.width="320px"');page.wait_for_timeout(200);result=page.evaluate(inspect);assert result['stack'] and result['timeStack'] and result['compact'] and not result['clipping'],(theme,'resize',result)
     page.locator('.test-column').evaluate('(e)=>e.style.width="1024px"');page.wait_for_timeout(200);assert not page.evaluate(inspect)['compact']
     count+=1;print('PASS',theme,'container resize',flush=True)
     page.goto('about:blank');page.set_content(fixture(theme,280,locale='en-US',times=False,places=False));page.locator('.gathering-bell-list-title').first.wait_for();result=page.evaluate(inspect);assert result['times']==0 and result['places']==0 and not result['clipping'],(theme,'hidden time/place',result)
     count+=1;print('PASS',theme,'English, hidden time/place',flush=True)
     page.goto('about:blank');page.set_content(fixture(theme,320,font=24));page.locator('.gathering-bell-list-title').first.wait_for();result=page.evaluate(inspect);assert not result['clipping'] and result['stack'] and result['overflow']<=1,(theme,'large font',result)
     count+=1;print('PASS',theme,'large font',flush=True)
     # Verify all existing view selector controls still work in narrow containers.
     page.goto('about:blank');page.set_content(fixture(theme,320));page.locator('.gathering-bell-list-title').first.wait_for()
     for label in ['Mês','Semana','Dia']:
        page.get_by_text(label,exact=True).first.click();page.wait_for_timeout(120)
        assert page.locator('.gathering-bell-calendar-mount').is_visible() and page.locator('.gathering-bell-list-title').count()==0,(theme,label)
     page.get_by_text('Lista',exact=True).first.click();page.locator('.gathering-bell-list-title').first.wait_for();assert not page.evaluate(inspect)['clipping'],(theme,'return to list')
     count+=1;print('PASS',theme,'view switching',flush=True)
    assert not errors,errors
    browser.close();print('TOTAL',count)
