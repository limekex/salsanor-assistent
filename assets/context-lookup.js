(() => {
    const root = document.querySelector('[data-context-rules]');
    if (!root?.dataset.lookupUrl) return;
    const text = JSON.parse(root.dataset.lookupText), pickers = new Map();
    function create(field) {
        const value = field.querySelector('[data-rule-key]'), key = value.dataset.ruleKey, row = field.closest('[data-context-rule]');
        const input = document.createElement('input'), popup = document.createElement('div'), list = document.createElement('ul');
        const message = document.createElement('p'), status = document.createElement('span'), more = document.createElement('button');
        input.type = 'text'; input.id = value.id + '-search'; input.dataset.contextSearch = key;
        input.autocomplete = 'off'; input.maxLength = 100; input.placeholder = text.placeholder;
        input.setAttribute('role','combobox'); input.setAttribute('aria-autocomplete','list'); input.setAttribute('aria-expanded','false');
        list.id = input.id + '-results'; list.setAttribute('role','listbox'); list.setAttribute('aria-label',field.querySelector('label').textContent);
        input.setAttribute('aria-controls',list.id); popup.className = 'sa-context-results'; popup.hidden = true;
        status.className = 'screen-reader-text'; status.setAttribute('role','status');
        more.type = 'button'; more.className = 'button sa-context-more'; more.textContent = text.more; more.hidden = true;
        popup.append(list,message,more); value.type = 'hidden'; field.querySelector('label').htmlFor = input.id;
        field.append(input,popup,status);
        let request, timer, generation = 0, items = [], active = -1, selected, hydrated = '', disposed = false, hydrating = false, page = 0, suppressFocus = false;
        const controller = { sync, dismiss, dispose, select, clear };
        function announce(messageText) { status.textContent = messageText; }
        function close() { popup.hidden = true; input.setAttribute('aria-expanded','false'); input.removeAttribute('aria-activedescendant'); active = -1; }
        function cancel() { generation++; clearTimeout(timer); request?.abort(); request = undefined; hydrating = false; field.classList.remove('sa-lookup-busy'); list.removeAttribute('aria-busy'); more.removeAttribute('aria-disabled'); more.textContent = text.more; close(); }
        function dismiss() { if(hydrating) close(); else cancel(); }
        function focusInput() { suppressFocus = true; input.focus({preventScroll:true}); suppressFocus = false; }
        function showMessage(valueText) { list.replaceChildren(); items = []; active = -1; input.removeAttribute('aria-activedescendant'); message.textContent = valueText; message.hidden = false; announce(valueText); }
        function clear() { cancel(); value.value = ''; input.value = ''; selected = undefined; hydrated = ''; input.setCustomValidity(''); }
        function changed() {
            if (key === 'period_id') {
                const group = pickers.get(row.querySelector('[data-context-field="group_id"]'));
                group?.clear();
            }
            value.dispatchEvent(new Event('change',{bubbles:true}));
        }
        function select(item, notify = true) {
            cancel(); selected = item; hydrated = String(item.id); value.value = hydrated;
            input.value = '#' + item.id + ' · ' + item.title; input.setCustomValidity('');
            if (notify) {
                changed();
                if (key === 'group_id' && item.period) pickers.get(row.querySelector('[data-context-field="period_id"]'))?.select(item.period,false);
            }
        }
        async function load(hydrate = false, append = false) {
            if (append && (request || more.hidden)) return;
            const nextPage = append ? page + 1 : 1, previousLength = append ? items.length : 0;
            cancel(); hydrating = hydrate; const token = generation; const pending = request = new AbortController(); let deadline;
            const body = {field:key};
            if (hydrate) body.id = Number(value.value);
            else { body.query = selected ? String(selected.id) : input.value.trim().slice(0,100); body.page = nextPage; }
            if (key === 'group_id' && !hydrate) body.period_id = Number(row.querySelector('[data-rule-key="period_id"]').value) || 0;
            if (!hydrate) {
                popup.hidden = false; input.setAttribute('aria-expanded','true');
                if (append) { more.setAttribute('aria-disabled','true'); more.textContent = text.loading; announce(text.loading); }
                else { more.hidden = true; page = 0; showMessage(text.loading); }
            }
            field.classList.add('sa-lookup-busy'); list.setAttribute('aria-busy','true');
            try {
                const data = await Promise.race([
                    (async()=>{const response = await fetch(root.dataset.lookupUrl,{method:'POST',cache:'no-store',credentials:'same-origin',signal:pending.signal,
                        headers:{'Content-Type':'application/json','X-WP-Nonce':root.dataset.nonce},body:JSON.stringify(body)});
                        if (!response.ok) throw Error('Lookup unavailable'); return response.json();})(),
                    new Promise((resolve,reject)=>{deadline=setTimeout(()=>{pending.abort();reject(Error('Lookup timeout'));},10000);})
                ]);
                if (disposed || pending.signal.aborted || token !== generation) return;
                if (hydrate) { const found = data.items.find(item => String(item.id) === value.value); if (found) select(found,false); else {hydrated = value.value; announce(text.missing);} return; }
                if (!selected && value.value) {
                    const found = data.items.find(item=>String(item.id)===value.value);
                    if (found) {selected = found; input.value = '#' + found.id + ' · ' + found.title;}
                }
                items = append ? [...new Map([...items,...data.items].map(item=>[item.id,item])).values()] : data.items;
                page = nextPage; list.replaceChildren(); message.hidden = items.length > 0; message.textContent = text.empty;
                if (!data.more && document.activeElement === more) focusInput();
                more.hidden = !data.more;
                items.forEach((item,index) => {
                    const option = document.createElement('li'), title = document.createElement('span'), detail = document.createElement('small');
                    option.id = list.id + '-' + index; option.setAttribute('role','option'); option.setAttribute('aria-selected','false'); option.dataset.index = index;
                    title.textContent = '#' + item.id + ' · ' + item.title; detail.textContent = item.description;
                    option.append(title,detail); list.append(option);
                });
                announce(items.length ? text.count.replace('{count}',items.length) : text.empty);
                if (append) { focusInput(); if(items.length) activate(Math.min(previousLength,items.length-1)); }
            } catch { if (!disposed && token === generation) {
                if (hydrate) announce(text.error);
                else if (append) { message.hidden = false; message.textContent = text.error; announce(text.error); }
                else showMessage(text.error);
            } }
            finally { clearTimeout(deadline); if (token === generation) { field.classList.remove('sa-lookup-busy'); list.removeAttribute('aria-busy'); more.removeAttribute('aria-disabled'); more.textContent = text.more; request = undefined; hydrating = false; } }
        }
        function activate(index) {
            active = (index + items.length) % items.length;
            [...list.children].forEach((option,i)=>option.setAttribute('aria-selected',String(i===active)));
            const option = list.children[active]; input.setAttribute('aria-activedescendant',option.id); option.scrollIntoView({block:'nearest'});
        }
        input.addEventListener('input',()=>{
            cancel(); value.value = ''; selected = undefined; hydrated = ''; input.setCustomValidity(input.value.trim() ? text.choose : ''); changed();
            timer = setTimeout(()=>void load(),220);
        });
        input.addEventListener('focus',()=>{if(!suppressFocus) void load();});
        input.addEventListener('click',()=>{ if(popup.hidden) void load(); });
        input.addEventListener('blur',event=>{if(!popup.contains(event.relatedTarget)) dismiss();});
        input.addEventListener('keydown',event=>{
            if (event.key === 'Escape') { if (!popup.hidden) {event.preventDefault(); event.stopPropagation();} cancel(); }
            if (['ArrowDown','ArrowUp'].includes(event.key)) {
                event.preventDefault(); if (popup.hidden) void load(); else if(items.length) activate(active < 0 ? (event.key === 'ArrowDown' ? 0 : items.length-1) : active + (event.key === 'ArrowDown' ? 1 : -1));
            }
            if (event.key === 'Enter' && !popup.hidden) { event.preventDefault(); if(active >= 0 && items[active]) select(items[active]); }
            if (event.key === 'Tab' && (event.shiftKey || more.hidden || popup.hidden)) dismiss();
        });
        more.addEventListener('click',()=>void load(false,true));
        more.addEventListener('blur',event=>{if(!field.contains(event.relatedTarget)) dismiss();});
        more.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();cancel();focusInput();}});
        list.addEventListener('pointerdown',event=>event.preventDefault());
        list.addEventListener('click',event=>{ const option = event.target.closest('[data-index]'); if(option && items[Number(option.dataset.index)]) select(items[Number(option.dataset.index)]); });
        function sync() {
            input.disabled = field.hidden; value.disabled = field.hidden;
            if (field.hidden) { cancel(); return; }
            if (value.value && value.value !== hydrated) {
                input.value = '#' + value.value; input.setCustomValidity('');
                void load(true);
            }
        }
        function dispose() { disposed = true; cancel(); }
        return controller;
    }
    root.salsanorLookups = {
        sync(row) { for (const field of row.querySelectorAll('[data-context-field]')) { if (!pickers.has(field)) pickers.set(field,create(field)); pickers.get(field).sync(); } },
        dispose(row) { for (const field of row.querySelectorAll('[data-context-field]')) { pickers.get(field)?.dispose(); pickers.delete(field); } }
    };
    document.addEventListener('pointerdown',event=>{ for(const [field,picker] of pickers) if(!field.contains(event.target)) picker.dismiss(); });
})();
