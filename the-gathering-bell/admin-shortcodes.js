(() => {
    'use strict';
    const { __ } = window.wp.i18n;
    const root = document.getElementById('gathering-bell-generator');
    if (!root) return;
    const type = root.querySelector('#gathering-bell-type');
    const days = root.querySelector('#gathering-bell-days');
    const limit = root.querySelector('#gathering-bell-gen-limit');
    const result = root.querySelector('#gathering-bell-result');
    const status = root.querySelector('#gathering-bell-copy-status');
    const copy = root.querySelector('#gathering-bell-copy');
    const height = root.querySelector('#gathering-bell-gen-height');
    const sources = root.querySelector('#gathering-bell-gen-sources');
    function invalid(field, message) {
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', 'gathering-bell-copy-status');
        status.textContent = message;
        result.value = '';
        copy.disabled = true;
        return false;
    }
    function update() {
        const tag = ['gathering_bell_upcoming','gathering_bell_calendar'].includes(type.value) ? type.value : 'gathering_bell_agenda';
        const args = [];
        const graphical = tag === 'gathering_bell_calendar';
        root.querySelector('#gathering-bell-list-options').hidden = graphical;
        root.querySelector('#gathering-bell-calendar-options').hidden = !graphical;
        for (const field of [sources, limit, height]) {
            if (!field) continue;
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
        }
        if (sources) {
            sources.setAttribute('aria-describedby', 'gathering-bell-sources-help');
            const ids = Array.from(sources.querySelectorAll('input:checked'), input => input.value);
            if (ids.length > 50 || ids.some(id => !/^[0-9a-f]{32}$/.test(id))) {
                return invalid(sources, __("Select up to 50 calendars.", 'the-gathering-bell'));
            }
            if (ids.length) args.push(`sources="${ids.join(',')}"`);
        }
        if(graphical) {
            const view=root.querySelector('#gathering-bell-gen-view').value, mobile=root.querySelector('#gathering-bell-gen-mobile').value;
            if(view) args.push(`view="${({mes:"month",semana:"week",dia:"day",lista:"list"})[view]}"`);
            if(mobile) args.push(`mobile="${({mes:"month",lista:"list",igual:"same"})[mobile]}"`);
            if (height.validity.badInput || (height.value !== '' && !height.validity.valid)) {
                return invalid(height, __("Enter a whole-number height between 300 and 1200 px.", 'the-gathering-bell'));
            }
            if (height.value !== '') args.push(`height="${Number(height.value)}"`);
            for(const [id,key] of [['nav','navigation'],['switch','view_selector'],['details','details']]) if(!root.querySelector('#gathering-bell-gen-'+id).checked) args.push(`${key}="no"`);
        } else {
            if (['1','7','30','90'].includes(days.value)) args.push(`days="${days.value}"`);
            if (limit.validity.badInput || (limit.value !== '' && !limit.validity.valid)) {
                return invalid(limit, __("Enter a whole-number limit between 1 and 500.", 'the-gathering-bell'));
            }
            if (limit.value !== '') args.push(`limit="${Number(limit.value)}"`);
        }
        const mode=root.querySelector('#gathering-bell-gen-mode');
        if(mode && ['dinamico','servidor'].includes(mode.value)) args.push(`loading="${mode.value==='dinamico'?'dynamic':'server'}"`);
        for(const key of ['atualizacao','estado','formato_atualizacao','alinhamento_atualizacao']) {const field=root.querySelector('#gathering-bell-gen-'+key);if(field&&field.value){const names={atualizacao:"last_sync",estado:"status",formato_atualizacao:"sync_format",alinhamento_atualizacao:"sync_alignment"},values={sim:"yes",nao:"no",absoluto:"absolute",relativo:"relative",ambos:"both",esquerda:"left",centro:"center",direita:"right"};args.push(`${names[key]}="${values[field.value]}"`);}}
        result.value = `[${tag}${args.length ? ' ' + args.join(' ') : ''}]`;
        copy.disabled = false;
        status.textContent = '';
        return true;
    }
    root.addEventListener('input', update);
    root.addEventListener('change', update);
    copy.addEventListener('click', async () => {
        if (!update()) return;
        const value = result.value;
        try {
            if (!navigator.clipboard) throw new Error('Clipboard unavailable');
            await navigator.clipboard.writeText(value);
            if (result.value === value) status.textContent = __("Copied.", 'the-gathering-bell');
        } catch (_) {
            if (result.value !== value) return;
            result.focus(); result.select();
            status.textContent = __("Code selected. Copy with Ctrl+C or Cmd+C.", 'the-gathering-bell');
        }
    });
    update();
})();
