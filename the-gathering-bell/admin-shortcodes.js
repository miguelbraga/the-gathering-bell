(() => {
    'use strict';
    const { __, _n, sprintf } = window.wp.i18n;
    const root = document.getElementById('gathering-bell-generator');
    if (!root) return;
    const type = root.querySelector('#gathering-bell-type');
    const days = root.querySelector('#gathering-bell-days');
    const limit = root.querySelector('#gathering-bell-gen-limit');
    const result = root.querySelector('#gathering-bell-result');
    const status = root.querySelector('#gathering-bell-copy-status');
    function update() {
        const tag = ['gathering_bell_upcoming','gathering_bell_calendar'].includes(type.value) ? type.value : 'gathering_bell_agenda';
        const args = [];
        const sources = root.querySelector('#gathering-bell-gen-sources');
        if (sources && sources.selectedOptions.length) {
            const ids = Array.from(sources.selectedOptions, option => option.value);
            if (ids.length > 50 || ids.some(id => !/^[0-9a-f]{32}$/.test(id))) {
                status.textContent = __("Select up to 50 calendars.", 'the-gathering-bell');
                result.value = '';
                return false;
            }
            args.push(`sources="${ids.join(',')}"`);
        }
        const graphical = tag === 'gathering_bell_calendar';
        root.querySelector('#gathering-bell-list-options').hidden=graphical;
        root.querySelector('#gathering-bell-calendar-options').hidden=!graphical;
        if(graphical) {
            const view=root.querySelector('#gathering-bell-gen-view').value, mobile=root.querySelector('#gathering-bell-gen-mobile').value, height=root.querySelector('#gathering-bell-gen-height').value;
            if(view) args.push(`view="${({mes:"month",semana:"week",dia:"day",lista:"list"})[view]}"`);
            if(mobile) args.push(`mobile="${({mes:"month",lista:"list",igual:"same"})[mobile]}"`);
            if(height!=='') { const n=Number(height); if(!Number.isInteger(n)||n<300||n>1200) {status.textContent=__("Enter a whole-number height between 300 and 1200 px.", 'the-gathering-bell');result.value='';return false;} args.push(`height="${n}"`); }
            for(const [id,key] of [['nav','navigation'],['switch','view_selector'],['details','details']]) if(!root.querySelector('#gathering-bell-gen-'+id).checked) args.push(`${key}="no"`);
        } else {
        if (['1','7','30','90'].includes(days.value)) args.push(`days="${days.value}"`);
        if (limit.value !== '') {
            const n = Number(limit.value);
            if (!Number.isInteger(n) || n < 1 || n > 500) {
                status.textContent = __("Enter a whole-number limit between 1 and 500.", 'the-gathering-bell');
                result.value = '';
                return false;
            }
            args.push(`limit="${n}"`);
        }
        }
        const mode=root.querySelector('#gathering-bell-gen-mode');
        if(mode && ['dinamico','servidor'].includes(mode.value)) args.push(`loading="${mode.value==='dinamico'?'dynamic':'server'}"`);
        for(const key of ['atualizacao','estado','formato_atualizacao','alinhamento_atualizacao']) {const field=root.querySelector('#gathering-bell-gen-'+key);if(field&&field.value){const names={atualizacao:"last_sync",estado:"status",formato_atualizacao:"sync_format",alinhamento_atualizacao:"sync_alignment"},values={sim:"yes",nao:"no",absoluto:"absolute",relativo:"relative",ambos:"both",esquerda:"left",centro:"center",direita:"right"};args.push(`${names[key]}="${values[field.value]}"`);}}
        result.value = `[${tag}${args.length ? ' ' + args.join(' ') : ''}]`;
        status.textContent = '';
        return true;
    }
    root.addEventListener('input', update);
    root.addEventListener('change', update);
    root.querySelector('#gathering-bell-copy').addEventListener('click', async () => {
        if (!update()) return;
        try {
            if (!navigator.clipboard) throw new Error('Clipboard unavailable');
            await navigator.clipboard.writeText(result.value);
            status.textContent = __("Copied.", 'the-gathering-bell');
        } catch (_) {
            result.focus(); result.select();
            status.textContent = __("Code selected. Copy with Ctrl+C or Cmd+C.", 'the-gathering-bell');
        }
    });
    update();
})();
