// Delegated handler also covers forms loaded by persistent dashboard navigation.
document.addEventListener('input', event => {
    if (event.target.closest('.ai-search-form')) {
        const results = document.querySelector('[data-priced-driver-results]');
        if (results) results.hidden = true;
    }
    const form = event.target.closest('[data-ai-subscription]');
    if (!form || ['accept_price', 'quote_token', 'intent'].includes(event.target.name)) return;
    const review = form.querySelector('[data-ai-price-review]');
    if (!review) return;
    review.hidden = true;
    review.querySelectorAll('input, button').forEach(control => control.disabled = true);
});

document.addEventListener('click', event => {
    const edit=event.target.closest('[data-edit-service-search]');
    if(edit){const panel=document.querySelector('[data-service-search-panel]');if(panel){panel.open=true;panel.scrollIntoView({behavior:'smooth',block:'start'});}return;}
    const customize=event.target.closest('[data-customize-schedule], [data-use-shared-times]');
    if(!customize)return;
    const root=customize.closest('[data-compact-schedule]');
    const separate=customize.hasAttribute('data-customize-schedule');
    if(separate){
        const pickup=root.querySelector('[name=shared_pickup]').value;
        const back=root.querySelector('[name=shared_return]').value;
        root.querySelectorAll('[data-day-time-row]').forEach(row=>{
            row.querySelector('[name$="[pickup]"]').value=pickup;
            row.querySelector('[name$="[return]"]').value=back;
            row.hidden=!root.querySelector(`[name="days[${row.dataset.dayTimeRow}][enabled]"]`).checked;
        });
    }
    root.querySelector('[data-schedule-mode]').value=separate?'per_day':'shared';
    root.querySelector('[data-shared-times]').hidden=separate;
    root.querySelector('[data-per-day-times]').hidden=!separate;
    root.querySelector('[data-customize-schedule]').hidden=separate;
    root.querySelector('[data-customize-schedule]').setAttribute('aria-expanded',String(separate));
    root.querySelectorAll('[data-shared-times] input').forEach(input=>input.required=!separate);
    root.dispatchEvent(new Event('input',{bubbles:true}));
});

document.addEventListener('change', event => {
    if(event.target.closest('.ai-search-form')){
        const previous=document.querySelector('[data-priced-driver-results]');
        if(previous)previous.hidden=true;
    }
    const root=event.target.closest('[data-compact-schedule]');
    if(root && event.target.type==='checkbox'){
        const i=event.target.name.match(/^days\[(\d)\]/)?.[1];
        if(i!==undefined)root.querySelector(`[data-day-time-row="${i}"]`).hidden=!event.target.checked;
    }
    if(!event.target.matches('[data-match-sort]'))return;
    const list=document.querySelector('[data-matched-driver-list]');if(!list)return;
    const key=event.target.value;
    [...list.querySelectorAll('[data-driver-card]')].sort((a,b)=>key==='price'?(a.dataset.price===''?Infinity:Number(a.dataset.price))-(b.dataset.price===''?Infinity:Number(b.dataset.price)):key==='rating'?Number(b.dataset.rating)-Number(a.dataset.rating):Number(a.dataset.rank)-Number(b.dataset.rank)).forEach(card=>list.append(card));
});

document.addEventListener('submit',event=>{
    if(!event.target.matches('.ai-search-form'))return;
    const previous=document.querySelector('[data-priced-driver-results]');
    if(previous){previous.hidden=true;previous.replaceChildren();}
});
