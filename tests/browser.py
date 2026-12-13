from playwright.sync_api import sync_playwright
from pathlib import Path
import json,html,datetime,time,os
r=Path(__file__).resolve().parents[1]/'the-gathering-bell'
def footer(meta=None,show=False):
 opts={'atualizacao':'sim' if show else 'nao','estado':'sim' if show else 'nao','formato_atualizacao':'absoluto','alinhamento_atualizacao':'direita'}
 return f'<div class="gathering-bell-freshness" data-options="{html.escape(json.dumps(opts),quote=True)}" data-snapshot="{html.escape(json.dumps(meta),quote=True)}" hidden><span class="gathering-bell-freshness-date"></span><span class="gathering-bell-freshness-state"></span></div>'
def script(path):return '<script>'+ (r/path).read_text().replace('</script','<\\/script')+'</script>'
wp='<script>window.wp={i18n:{__:s=>s,_n:(s,p,n)=>n===1?s:p,sprintf:(s,v)=>s.replace(/%[sd]/,v)}};</script>'
js=wp+script('assets/js/freshness.js')+script('assets/js/frontend.js')
now=datetime.datetime.now(datetime.timezone.utc);today=now.date().isoformat(); end=(now.date()+datetime.timedelta(days=90)).isoformat(); tomorrow=(now.date()+datetime.timedelta(days=1)).isoformat()
event={'id':'a'*64,'title':'FICTITIOUS SECRET TEST EVENT','start':tomorrow+'T11:00:00+00:00','end':tomorrow+'T12:00:00+00:00','allDay':False,'extendedProps':{'location':'Test Church','dateLabel':tomorrow+' 11:00'}}
def meta(age=0,valid=3):return {'at':(datetime.datetime.now(datetime.timezone.utc)-datetime.timedelta(seconds=age)).isoformat(),'label':'Test date','age':age,'fresh_for':1,'valid_for':valid,'state':'fresh' if age==0 else 'stale'}
status='<p class="gathering-bell-live-status" role="status">Loading</p><button class="gathering-bell-live-retry" hidden>Try again</button>'
source={'upcoming':'data:text/plain,/upcoming','events':'data:text/plain,/events','info':'data:text/plain,/info','refresh':0}
opts={'view':'dayGridMonth','mobile':'dayGridMonth','color':'#487ca9','textColor':'#ffffff','radius':4,'font':14,'times':True,'places':True,'details':True,'height':'auto','navigation':True,'switcher':True}
dialog='<dialog class="gathering-bell-event-dialog"><form method="dialog"><button type="submit">Close</button></form><h3 class="gathering-bell-event-title"></h3><p class="gathering-bell-event-date"></p><p class="gathering-bell-event-location"></p></dialog>'
def list_html(show=False):return '<section class="gathering-bell-live-list">'+status+'<div class="gathering-bell-live-results"></div><div class="gathering-bell-live-fallback">Fallback</div>'+footer(show=show)+'<script type="application/json" class="gathering-bell-live-data">'+json.dumps({'source':source,'args':{'limit':5,'days':7}})+'</script></section>'
def cal_html(dynamic=True,m=None):
 payload={'options':opts,'locale':'en-US','hour12':False}
 if dynamic:payload['source']=source
 else:payload.update({'timezone':'UTC','zoneLabel':'UTC','today':today,'now':now.isoformat(),'end':end,'events':[event]})
 return '<section class="gathering-bell-calendar"><p class="gathering-bell-calendar-zone"></p>'+(status if dynamic else '')+'<div class="gathering-bell-calendar-mount" hidden></div><div class="gathering-bell-calendar-fallback'+(' gathering-bell-live-fallback' if dynamic else '')+'">'+('Fallback link' if dynamic else '<ul class="gathering-bell-agenda"><li>'+event['title']+'</li></ul>')+'</div>'+footer(m)+'<script class="gathering-bell-calendar-data" type="application/json">'+json.dumps(payload)+'</script>'+dialog+'</section>'
css='<style>'+''.join((r/p).read_text() for p in ['assets/vendor/fullcalendar/skeleton.css','assets/vendor/fullcalendar/themes/classic/theme.css','assets/vendor/fullcalendar/themes/classic/palette.css','assets/css/calendar.css','assets/css/frontend.css','assets/css/freshness.css'])+'</style>'
caljs=js+script('assets/vendor/fullcalendar/fullcalendar.global.js')+script('assets/vendor/fullcalendar/locales-all/global.js')+script('assets/vendor/fullcalendar/themes/classic/global.js')+script('assets/js/calendar.js')
count=0
def check(v,desc):
 global count
 assert v,desc
 count+=1;print('PASS',desc,flush=True)
with sync_playwright() as pw:
 browser=pw.chromium.launch(headless=True, **({'executable_path':os.environ['CHROMIUM_PATH']} if os.environ.get('CHROMIUM_PATH') else {}))
 context=browser.new_context(viewport={'width':1000,'height':900}); page=context.new_page(); errors=[];page.on('pageerror',lambda e: errors.append(str(e)))
 response={'meta':meta(),'data':[event],'code':200}
 def load(body,calendar=False):
  global page
  page.close();page=context.new_page();page.on('pageerror',lambda e: errors.append(str(e)))
  data=json.dumps(response)
  info=json.dumps({'timezone':'UTC','today':today,'end':end,'now':now.isoformat()})
  mock='<script>window.testResponse='+data+';window.fetch=async (url)=>{const a=window.testResponse;return url.includes("/info")?new Response(JSON.stringify('+info+'),{status:200}):new Response(JSON.stringify(a.data),{status:a.code,headers:a.meta?{"X-TGB-Sync":JSON.stringify(a.meta),"Age":String(a.proxyAge||0)}:{}});};</script>'
  page.set_content('<!doctype html><html><head>'+css+'</head><body>'+body+mock+(caljs if calendar else js)+'</body></html>',wait_until='load')
 def update_response(**kwargs):
  response.update(**kwargs);page.evaluate('(data)=>window.testResponse=data',response)
 def wait_title():
  try:page.get_by_text(event['title'],exact=True).first.wait_for(state='visible',timeout=4000)
  except Exception:
   print('DEBUG',page.locator('body').inner_text()[:1000],errors,page.evaluate('({href:location.href,origin:location.origin,url:new URL(\"data:text/plain,/upcoming\",location.href).origin,wp:!!window.wp,fresh:!!window.GatheringBellFreshness,live:!!window.GatheringBellLive})'));raise
 response.update(meta=meta(valid=3),data=[event],code=200);load(list_html());wait_title();check(page.locator('.gathering-bell-freshness').is_hidden(),'dynamic list footer hidden')
 page.wait_for_function("!document.querySelector('.gathering-bell-live-results').textContent.includes('FICTITIOUS')",timeout=6500);check(page.locator('.gathering-bell-live-retry').is_visible(),'dynamic list expires and offers retry')
 update_response(meta=meta(valid=30));page.locator('.gathering-bell-live-retry').focus();page.locator('.gathering-bell-live-retry').press('Enter');wait_title();check(page.locator('.gathering-bell-live-retry').is_hidden(),'valid retry restores list');check(page.evaluate("document.activeElement.classList.contains('gathering-bell-live-list')"),'keyboard retry transfers focus to agenda')
 response.update(meta=None);load(list_html());page.locator('.gathering-bell-live-retry').wait_for(state='visible');check(page.locator('.gathering-bell-live-results').inner_text()=='','missing header rejects event')
 response.update(meta=meta(age=5,valid=3));load(list_html());page.locator('.gathering-bell-live-retry').wait_for(state='visible');check(page.locator('.gathering-bell-live-results').inner_text()=='','expired header rejects event')
 response.update(meta=meta(valid=30),data=[event],code=200,proxyAge=35);load(list_html());page.locator('.gathering-bell-live-retry').wait_for(state='visible');check(page.locator('.gathering-bell-live-results').inner_text()=='','HTTP Age rejects expired cached response');response['proxyAge']=0
 response.update(meta=meta(valid=30),data=[]);load(list_html(True));page.get_by_text('No events in this period.',exact=True).wait_for();check(page.locator('.gathering-bell-freshness').is_visible(),'empty response retains valid freshness')
 response.update(meta=meta(valid=30),data=[event],code=503);load(list_html());page.locator('.gathering-bell-live-retry').wait_for(state='visible');check(page.locator('.gathering-bell-live-results').inner_text()=='','503 does not display event')
 m=meta(valid=3);load('<div class="gathering-bell-server-list"><ul class="gathering-bell-agenda"><li>'+event['title']+'</li></ul>'+footer(m)+'</div>');wait_title();page.wait_for_function("!document.querySelector('.gathering-bell-server-list ul')",timeout=6500);check(page.get_by_text('Information has expired. Refresh the page.',exact=True).first.is_visible(),'server list expires with footer disabled')
 response.update(meta=meta(valid=4),data=[event],code=200);load(cal_html(),True);wait_title();check(page.locator('.gathering-bell-calendar-mount').is_visible(),'actual FullCalendar dynamic renders event')
 page.get_by_text(event['title'],exact=True).first.click();page.locator('dialog[open]').wait_for();page.locator('dialog button').focus();check(page.locator('dialog[open] h3').inner_text()==event['title'],'event dialog opens')
 page.wait_for_function("!document.querySelector('dialog').open && !document.querySelector('.gathering-bell-calendar-mount').textContent.includes('FICTITIOUS')",timeout=7500);check(page.locator('.gathering-bell-live-retry').is_visible() and page.locator('dialog h3').inner_text()=='','calendar expiry clears events and dialog');check(page.evaluate("document.activeElement.classList.contains('gathering-bell-live-retry')"),'expiry moves keyboard focus to retry')
 update_response(meta=meta(valid=30));page.locator('.gathering-bell-live-retry').click();wait_title();check(page.locator('.gathering-bell-live-retry').is_hidden(),'calendar retry restores events')
 load(cal_html(False,meta(valid=3)),True);wait_title();check(page.locator('.gathering-bell-calendar-mount').is_visible(),'server calendar renders');page.wait_for_function("document.querySelector('.gathering-bell-calendar-mount').hidden && !document.querySelector('.gathering-bell-calendar-data')",timeout=6500);check(page.get_by_text('Information has expired. Refresh the page.',exact=True).first.is_visible(),'server calendar and embedded data removed on expiry')
 load(cal_html(False,meta(age=10,valid=3)),True);page.wait_for_function("!document.querySelector('.gathering-bell-calendar-data')",timeout=3000);check(page.locator('.gathering-bell-calendar-mount').is_hidden(),'expired server snapshot blocked before calendar initialization')
 check(not errors,'no uncaught browser errors: '+str(errors))
 browser.close()
print('TOTAL',count)
