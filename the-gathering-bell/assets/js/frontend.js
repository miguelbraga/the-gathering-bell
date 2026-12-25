(() => {
    'use strict';
    const { __, _n, sprintf } = window.wp.i18n;
    const pending = new Map();
    function getSnapshot(url, params={}) {
        const u=new URL(url,location.href);
        if(u.origin!==location.origin) return Promise.reject(new Error(__("External endpoint", 'the-gathering-bell')));
        for(const [k,v] of Object.entries(params)) u.searchParams.set(k,String(v));
        const key=u.href;
        if(pending.has(key)) return pending.get(key);
        const controller=new AbortController();
        const started=performance.now(), wall=Date.now();
        const timer=setTimeout(()=>controller.abort(),15000);
        const promise=fetch(key,{method:'GET',credentials:'omit',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json'}})
            .then(r=>{if(!r.ok) throw new Error('HTTP '+r.status); let meta=null;try{meta=JSON.parse(r.headers.get('X-TGB-Sync'));}catch(_){}const ageHeader=r.headers.get('Age');const proxyAge=ageHeader!==null&&/^\d+$/.test(ageHeader)?Number(ageHeader):0;return r.json().then(data=>({data,meta,partial:r.headers.get('X-TGB-Coverage')==='partial',delay:Math.max(0,performance.now()-started,Date.now()-wall)/1000+proxyAge}));})
            .finally(()=>{clearTimeout(timer);pending.delete(key);});
        pending.set(key,promise);return promise;
    }
    function get(url,params={}){return getSnapshot(url,params).then(r=>r.data);}
    function setState(root,state) {
        if(window.GatheringBellFreshness&&state==='error'){window.GatheringBellFreshness.expire(root);window.GatheringBellFreshness.update(root,null);}
        const status=root.querySelector('.gathering-bell-live-status'),retry=root.querySelector('.gathering-bell-live-retry'),fallback=root.querySelector('.gathering-bell-live-fallback');
        if(status){status.textContent={loading:__("Loading calendar…", 'the-gathering-bell'),success:'',partial:__("Some calendars are unavailable. This view may be incomplete.", 'the-gathering-bell'),empty:__("No events in this period.", 'the-gathering-bell'),error:__("Calendar temporarily unavailable. Try again.", 'the-gathering-bell')}[state]||'';status.hidden=state==='success';}
        if(retry) {
            if(state!=='error' && document.activeElement===retry) { root.tabIndex=-1; root.focus({preventScroll:true}); }
            retry.hidden=state!=='error';
        }
        if(fallback) fallback.hidden=state!=='error';
        root.setAttribute('aria-busy',state==='loading'?'true':'false');
    }
    function auto(root, minutes, refresh) {
        let last=Date.now(); let running=false;
        const run=async()=>{if(running||!root.isConnected)return;running=true;try{await refresh();}finally{last=Date.now();running=false;}};
        const retry=root.querySelector('.gathering-bell-live-retry');if(retry) retry.addEventListener('click',run);
        const ms=Number(minutes)*60000;
        if(ms>0) {
            const tick=()=>{if(!root.isConnected){clearInterval(timer);document.removeEventListener('visibilitychange',tick);return;}if(!document.hidden&&Date.now()-last>=ms) run();};
            const timer=setInterval(tick,Math.min(ms,15000));document.addEventListener('visibilitychange',tick);
        }
        return run;
    }
    function validRows(rows){if(!Array.isArray(rows)||!rows.every(e=>e&&typeof e.id==='string'&&typeof e.title==='string'&&typeof e.start==='string'&&typeof e.end==='string'&&typeof e.allDay==='boolean'&&e.extendedProps&&typeof e.extendedProps.dateLabel==='string'&&typeof e.extendedProps.location==='string'))throw new Error(__("Invalid response", 'the-gathering-bell'));return rows;}
    function sourceLabel(props) {
        const source = props.source;
        if (!source || typeof source.name !== 'string' || !/^#[a-f0-9]{6}$/i.test(source.color)) return null;
        const label = document.createElement('span');
        label.className = 'gathering-bell-source';
        label.textContent = source.name;
        label.style.borderInlineStart = '4px solid ' + source.color;
        label.style.paddingInlineStart = '.4em';
        return label;
    }
    function render(target,rows) {
        target.replaceChildren();if(!rows.length)return;
        const ul=document.createElement('ul');ul.className='gathering-bell-agenda';
        for(const e of rows){const li=document.createElement('li'),title=document.createElement('strong'),date=document.createElement('span');title.textContent=e.title;date.textContent=e.extendedProps.dateLabel;li.append(title,document.createElement('br'),date);const label=sourceLabel(e.extendedProps);if(label)li.append(document.createElement("br"),label);if(e.extendedProps.location){const loc=document.createElement('span');loc.textContent=e.extendedProps.location;li.append(document.createElement('br'),loc);}ul.append(li);}target.append(ul);
    }
    function list(root) {
        if(root.dataset.gatheringBellLive)return;root.dataset.gatheringBellLive='1';
        const target=root.querySelector('.gathering-bell-live-results');
        try{const p=JSON.parse(root.querySelector('.gathering-bell-live-data').textContent);const run=auto(root,p.source.refresh,async()=>{
            setState(root,'loading');target.replaceChildren();
            try{const snapshot=await getSnapshot(p.source.upcoming,p.args);const rows=validRows(snapshot.data);if(!window.GatheringBellFreshness||!window.GatheringBellFreshness.update(root,snapshot.meta,snapshot.delay))throw new Error('Invalid or expired snapshot');render(target,rows);setState(root,snapshot.partial?'partial':rows.length?'success':'empty');}
            catch(_){target.replaceChildren();setState(root,'error');}
        });run();}catch(_){setState(root,'error');}
    }
    window.GatheringBellLive={get,getSnapshot,setState,auto,validRows,sourceLabel};
    function start(){document.querySelectorAll('.gathering-bell-live-list').forEach(list);}
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
