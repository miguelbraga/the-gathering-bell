(() => {
    'use strict';
    const { __, _n, sprintf } = window.wp.i18n;
    const validViews = ['dayGridMonth','timeGridWeek','timeGridDay','listMonth'];
    async function init(root) {
        if (root.dataset.gatheringBellInitialized || root.dataset.gatheringBellExpired === '1') return;
        // If a Divi tab is hidden, wait for a measurable container before choosing the initial view.
        if (root.getBoundingClientRect().width === 0 && typeof ResizeObserver === 'function') {
            root.dataset.gatheringBellInitialized = 'waiting';
            const observer = new ResizeObserver(() => {
                if (root.getBoundingClientRect().width > 0) { observer.disconnect(); delete root.dataset.gatheringBellInitialized; init(root); }
            });
            observer.observe(root); return;
        }
        root.dataset.gatheringBellInitialized = '1';
        const mount = root.querySelector('.gathering-bell-calendar-mount');
        const fallback = root.querySelector('.gathering-bell-calendar-fallback');
        const source = root.querySelector('.gathering-bell-calendar-data');
        const dialog = root.querySelector('.gathering-bell-event-dialog');
        if (!mount || !fallback || !source || !window.FullCalendar || typeof window.FullCalendar.Calendar !== 'function' || window.FullCalendar.version !== '7.1.5') { if(window.GatheringBellLive && root.querySelector('.gathering-bell-live-status')) window.GatheringBellLive.setState(root,'error'); return; }
        let calendar, lastFocus;
        // A period list remains available even when event dialogs and view switching are disabled.
        const period = document.createElement('details');
        period.className = 'gathering-bell-period';
        period.hidden = true;
        const summary = document.createElement('summary');
        const list = document.createElement('ul');
        period.append(summary, list);
        const clearPeriod = () => {
            period.hidden = true;
            period.open = false;
            list.replaceChildren();
        };
        let dynamic=false, live=window.GatheringBellLive, p, stopped=false, requestSerial=0;
        root.addEventListener('gathering-bell-expired', () => {
            clearPeriod();
            if (calendar) { if (dynamic) calendar.removeAllEvents(); else { calendar.destroy(); calendar=null; } }
        });
        const refreshInfo=async(onRequest)=>{
            const info=await live.get(p.source.info,{},onRequest);
            if(!info||typeof info.timezone!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(info.today)||!/^\d{4}-\d{2}-\d{2}$/.test(info.end)||typeof info.now!=='string')throw new Error('Invalid info');
            return info;
        };
        try {
            p = JSON.parse(source.textContent);
            dynamic=!!p.source;
            let fixed=false;
            if(dynamic){
                if(!live)throw new Error('Frontend unavailable');
                const info=await refreshInfo(()=>live.setState(root,'loading'));
                fixed=/^[+-]\d{2}:\d{2}$/.test(info.timezone);
                Object.assign(p,{timezone:fixed?'UTC':info.timezone,zoneLabel:info.timezone,today:info.today,end:info.end,now:fixed?info.now.slice(0,19)+'Z':info.now,events:[]});
                root.querySelector('.gathering-bell-calendar-zone').textContent=__("Time zone: ", 'the-gathering-bell')+info.timezone+__(" · Upcoming events", 'the-gathering-bell');
            }
            const o = p.options;
            if (!validViews.includes(o.view) || !validViews.includes(o.mobile) || !Array.isArray(p.events)) return;
            // Avoid browser-local time: verify the named zone can be resolved before rendering.
            new Intl.DateTimeFormat(p.locale||'en-US',{timeZone:p.timezone}).format(new Date());
            const dateTimeFormat = {hour:'2-digit', minute:'2-digit', hour12:!!p.hour12};
            const compactListDate = new Intl.DateTimeFormat(p.locale||'en-US', {timeZone:p.timezone, weekday:'long', day:'numeric', month:'long'});
            root.style.setProperty('--gathering-bell-event-color',o.color);
            root.style.setProperty('--gathering-bell-event-text',o.textColor);
            root.style.setProperty('--gathering-bell-radius',`${o.radius}px`);
            root.style.setProperty('--gathering-bell-font',`${o.font}px`);
            root.classList.toggle('gathering-bell-no-times',!o.times);
            const canDetails = o.details && dialog && typeof dialog.showModal === 'function';
            const showDetails = (event, element) => {
                if (!canDetails || dialog.open || root.dataset.gatheringBellExpired === '1') return;
                const title = dialog.querySelector('.gathering-bell-event-title');
                const date = dialog.querySelector('.gathering-bell-event-date');
                const place = dialog.querySelector('.gathering-bell-event-location');
                title.textContent = event.title;
                date.textContent = event.extendedProps.dateLabel || '';
                const sourceLabel = window.GatheringBellLive?.sourceLabel(event.extendedProps);
                if (sourceLabel) date.append(document.createElement('br'),sourceLabel);
                place.textContent = event.extendedProps.location || '';
                place.hidden = !place.textContent;
                lastFocus = element;
                dialog.showModal();
            };
            // Escape belongs to the topmost dialog, not the underlying FullCalendar popover.
            if (canDetails) dialog.addEventListener('keydown', event => {
                if (event.key === 'Escape') event.stopPropagation();
            });
            if (canDetails) dialog.addEventListener('close', () => {
                if (lastFocus?.isConnected) lastFocus.focus();
                else if (root.dataset.gatheringBellExpired !== '1') root.focus();
            });
            const eventName = event => [event.title, event.extendedProps.dateLabel, event.extendedProps.source?.name]
                .filter(Boolean).join(' · ');
            const updatePeriod = () => {
                if (!calendar || root.dataset.gatheringBellExpired === '1') return;
                const view = calendar.view;
                if (view.type.startsWith('list')) return clearPeriod();
                const events = calendar.getEvents().filter(event =>
                    event.start && event.start < view.activeEnd && (event.end ? event.end > view.activeStart : event.start >= view.activeStart)
                ).sort((a,b) => a.start - b.start);
                if (!events.length) return clearPeriod();
                summary.textContent = `${__("List", 'the-gathering-bell')} · ${view.title} (${events.length})`;
                period.hidden = false;
                list.replaceChildren();
                if (!period.open) return;
                const fragment = document.createDocumentFragment();
                for (const event of events) {
                    const item = document.createElement('li');
                    // The same dialog must be reachable without targeting a short time slot.
                    const title = document.createElement(canDetails ? 'button' : 'strong');
                    title.textContent = event.title;
                    if (canDetails) {
                        title.type = 'button';
                        title.setAttribute('aria-label', eventName(event));
                        title.addEventListener('click', () => showDetails(event, title));
                    }
                    item.append(title, document.createElement('br'), event.extendedProps.dateLabel || '');
                    const label = live?.sourceLabel(event.extendedProps);
                    if (label) item.append(document.createElement('br'), label);
                    if (o.places && event.extendedProps.location) {
                        item.append(document.createElement('br'), event.extendedProps.location);
                    }
                    fragment.append(item);
                }
                list.append(fragment);
            };
            period.addEventListener('toggle', updatePeriod);
            mount.before(period);
            const mobile = root.getBoundingClientRect().width < 640;
            const initial = mobile ? o.mobile : o.view;
            const config = {
                locale:(p.locale||'en-US').toLowerCase()==='pt-pt'?'pt':(p.locale||'en-US').split('-')[0], firstDay:1, timeZone:p.timezone, now:p.now, initialDate:p.today,
                initialView:initial, height:o.height, headerToolbar:{left:o.navigation?'prev,next today':'',center:'title',right:o.switcher?'dayGridMonth,timeGridWeek,timeGridDay,listMonth':''},
                todayText:__("Today", 'the-gathering-bell'), monthText:__("Month", 'the-gathering-bell'), weekTextLong:__("Week", 'the-gathering-bell'), weekTextShort:__("Wk", 'the-gathering-bell'), dayText:__("Day", 'the-gathering-bell'), listText:__("List", 'the-gathering-bell'),
                buttons:{prev:{hint:__("Previous", 'the-gathering-bell')},next:{hint:__("Next", 'the-gathering-bell')},today:{hint:__("Today", 'the-gathering-bell')}},
                closeHint:__("Close", 'the-gathering-bell'),allDayText:__("All day", 'the-gathering-bell'),noEventsText:__("No events in this period.", 'the-gathering-bell'),
                validRange:{start:p.today,end:p.end}, events:p.events, editable:false, selectable:false, droppable:false, navLinks:false,
                eventInteractive:!!canDetails, eventColor:o.color, eventContrastColor:o.textColor, displayEventTime:o.times,
                displayEventEnd:false, eventTimeFormat:dateTimeFormat, slotHeaderFormat:dateTimeFormat,
                dayMaxEvents:true, nextDayThreshold:'00:00:00', headerToolbarClass:'gathering-bell-toolbar',
                slotEventOverlap:false, eventMaxStack:2, slotMinHeight:48,
                views:{timeGridWeek:{eventMaxStack:1}},
                eventClass:'gathering-bell-event',
                viewDidMount({view}) {
                    mount.classList.toggle('gathering-bell-week', view.type === 'timeGridWeek');
                },
                columnEventClass:'gathering-bell-timed', columnEventInnerClass:'gathering-bell-slot',
                moreLinkClass:'gathering-bell-more', popoverClass:'gathering-bell-popover',
                moreLinkContent(info) {
                    const count = document.createElement('span');
                    count.textContent = info.text;
                    count.setAttribute('aria-label', info.longText);
                    return {domNodes:[count]};
                },
                datesSet:updatePeriod, eventsSet:updatePeriod,
                // Retain FullCalendar's desktop header content and provide a shorter localized
                // alternative for the monthly list when the calendar container is narrow.
                listDayHeaderContent(info) {
                    if (info.view.type !== 'listMonth' || info.level !== 0) return true;
                    const normal=document.createElement('span');
                    normal.className='gathering-bell-list-date-full'; normal.textContent=info.text;
                    const compact=document.createElement('span');
                    compact.className='gathering-bell-list-date-compact'; compact.textContent=compactListDate.format(info.date);
                    return {domNodes:[normal,compact]};
                },
                eventContent(info) {
                    const label = window.GatheringBellLive?.sourceLabel(info.event.extendedProps);
                    if (!info.view.type.startsWith('list')) {
                        if (!label && !info.view.type.startsWith('timeGrid')) return true;
                        const title=document.createElement('span');
                        title.className='gathering-bell-card-title';
                        title.textContent=info.event.title;
                        const card=document.createElement('span');
                        card.className='gathering-bell-card';
                        if (o.times && info.timeText) {
                            const time=document.createElement('span');
                            time.className='gathering-bell-card-time';
                            time.textContent=info.timeText;
                            card.append(time);
                        }
                        card.append(title);
                        if (label) {
                            card.style.setProperty('--gathering-bell-source-color', info.event.extendedProps.source.color);
                            card.append(label);
                        }
                        return {domNodes:[card]};
                    }
                    const nodes=[];
                    if (info.timeText) {
                        const t=document.createElement('div'); t.className=(info.timeClass||'')+' gathering-bell-list-time'; t.textContent=info.timeText; nodes.push(t);
                    }
                    const title=document.createElement('div'); title.className=(info.titleClass||'')+' gathering-bell-list-title'; title.textContent=info.event.title;
                    if (label) title.append(document.createElement('br'),label);
                    if (o.places && info.event.extendedProps.location) {
                        const loc=document.createElement('span'); loc.className='gathering-bell-list-location'; loc.textContent=info.event.extendedProps.location; title.appendChild(loc);
                    }
                    nodes.push(title);
                    return {domNodes:nodes};
                },
                eventClick(info) {
                    info.jsEvent.preventDefault();
                    showDetails(info.event, info.el.closest('.gathering-bell-event') || info.el);
                },
                eventDidMount(info) {
                    if (canDetails) {
                        info.el.setAttribute('aria-label', eventName(info.event));
                    }
                    if (!info.view.type.startsWith('list')) info.el.style.borderRadius=`${o.radius}px`;
                }
            };
            if(dynamic){
                config.lazyFetching=false;
                config.events=async (range)=>{
                    clearPeriod();
                    const seq=++requestSerial;if(dialog){if(dialog.open)dialog.close();dialog.querySelectorAll('.gathering-bell-event-title, .gathering-bell-event-date, .gathering-bell-event-location').forEach(el=>{el.textContent='';});}
                    try{
                        const snapshot=await live.getSnapshot(p.source.events,{start:range.startStr.slice(0,10),end:range.endStr.slice(0,10)},()=>live.setState(root,'loading'));
                        const rows=live.validRows(snapshot.data);
                        const events=fixed?rows.map(e=>e.allDay?e:{...e,start:e.start.slice(0,19)+'Z',end:e.end.slice(0,19)+'Z'}):rows;
                        if(seq!==requestSerial||stopped)return [];
                        if(!window.GatheringBellFreshness||!window.GatheringBellFreshness.update(root,snapshot.meta,snapshot.delay))throw new Error('Invalid or expired snapshot');
                        live.setState(root,snapshot.partial?'partial':events.length?'success':'empty');return events;
                    }catch(_){if(seq===requestSerial&&!stopped)live.setState(root,'error');return [];}
                };
            }
            mount.hidden=false;
            calendar = new window.FullCalendar.Calendar(mount,config);
            calendar.render();
            updatePeriod();
            if (!mount.childElementCount) throw new Error('Empty calendar');
            fallback.hidden=true;
            if(dynamic){
                live.auto(root,p.source.refresh,async()=>{
                    if(stopped){location.reload();return;}
                    try{
                        const info=await refreshInfo();
                        if(info.timezone!==p.zoneLabel){stopped=true;++requestSerial;if(dialog){if(dialog.open)dialog.close();dialog.querySelectorAll('.gathering-bell-event-title, .gathering-bell-event-date, .gathering-bell-event-location').forEach(el=>{el.textContent='';});}calendar.destroy();mount.hidden=true;live.setState(root,'error');root.querySelector('.gathering-bell-live-status').textContent=__("Calendar settings changed. Refresh the page.", 'the-gathering-bell');return;}
                        if(info.today!==p.today||info.end!==p.end){p.today=info.today;p.end=info.end;calendar.setOption('validRange',{start:p.today,end:p.end});}
                        calendar.setOption('now',fixed?info.now.slice(0,19)+'Z':info.now);
                        calendar.refetchEvents();
                    }catch(_){++requestSerial;if(dialog){if(dialog.open)dialog.close();dialog.querySelectorAll('.gathering-bell-event-title, .gathering-bell-event-date, .gathering-bell-event-location').forEach(el=>{el.textContent='';});}calendar.removeAllEvents();live.setState(root,'error');}
                });
            }
            // FullCalendar 7 observes container dimensions itself.
        } catch (_) {
            clearPeriod();
            if (calendar) { try { calendar.destroy(); } catch (_) {} }
            mount.hidden=true;
            if(dynamic&&live){live.setState(root,'error');const retry=root.querySelector('.gathering-bell-live-retry');if(retry)retry.addEventListener('click',()=>location.reload(),{once:true});}
            else fallback.hidden=false;
        }
    }
    function start() { document.querySelectorAll('.gathering-bell-calendar').forEach(init); }
    if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',start,{once:true}); else start();
})();
