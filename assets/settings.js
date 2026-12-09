(() => {
    const form = document.querySelector('[data-sa-test]');
    if (!form) return;
    let request;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        request?.abort();
        const current = request = new AbortController();
        const result = form.querySelector('[data-sa-test-result]');
        result.textContent = form.dataset.loading;
        const endpoint = new URL(form.dataset.endpoint);
        endpoint.searchParams.set('lang', form.elements.lang.value);
        try {
            const response = await fetch(endpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: current.signal,
                headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ query: form.elements.query.value }) });
            if (!response.ok) throw new Error(String(response.status));
            const data = await response.json();
            if (current.signal.aborted) return;
            result.replaceChildren();
            if (data.answer) {
                const title = document.createElement('h3'); title.textContent = data.answer.title;
                const body = document.createElement('p'); body.textContent = data.answer.text;
                result.append(title, body);
            }
            const courses = (data.courses?.items || []).map(item => ({ title: item.title + (item.level ? ' · ' + item.level : ''), url: item.detail_url }));
            const rows = [...courses, ...(data.answer ? [data.answer] : (data.choices || [])), ...(data.articles || []), ...(data.actions || [])];
            for (const row of rows) {
                const p = document.createElement('p'), link = document.createElement('a');
                link.href = row.url; link.textContent = row.title || row.label; p.append(link); result.append(p);
            }
            if (!rows.length) result.textContent = form.elements.lang.value === 'es' ? 'Sin resultados.' : form.elements.lang.value === 'en' ? 'No matching question.' : 'Ingen treff.';
        } catch { if (!current.signal.aborted) result.textContent = form.dataset.error; }
    });
})();

// Validate selector syntax without requiring the front-end menu in wp-admin.
(() => {
    const input = document.querySelector('#sa-shortcuts-selector');
    if (!input) return;
    const error = document.querySelector('#sa-shortcuts-error');
    function validate() {
        const raw = input.value.trim() || '.AppMenu';
        let valid = true;
        try { document.querySelector(/^[\w-]+$/.test(raw) ? '.' + raw : raw); }
        catch { valid = false; }
        input.setCustomValidity(valid ? '' : input.dataset.selectorError);
        input.setAttribute('aria-invalid', String(!valid));
        error.hidden = valid;
        error.textContent = valid ? '' : input.dataset.selectorError;
    }
    input.addEventListener('input', validate);
    validate();
})();

(() => {
    const rows = document.querySelector('[data-context-rules]'), form = document.querySelector('[data-context-preview]');
    if (!rows) return;
    if (!form) {rows.querySelectorAll('[data-context-rule]').forEach(row=>rows.salsanorLookups?.sync(row));return;}
    const fieldTypes = JSON.parse(rows.dataset.fieldTypes);
    let next = rows.children.length, request;
    function fields(row) {
        const type = row.querySelector('[data-rule-key="type"]').value;
        for (const field of row.querySelectorAll('[data-context-field]')) {
            const key = field.dataset.contextField;
            field.hidden = !(fieldTypes[type] || ['page_id']).includes(key);
            field.querySelectorAll('input,select,button').forEach(input => {input.disabled = field.hidden;});
        }
        row.querySelector('[data-context-course-note]').hidden = type !== 'course';
        rows.salsanorLookups?.sync(row);
    }
    rows.querySelectorAll('[data-context-rule]').forEach(fields);
    document.querySelector('[data-add-context]').addEventListener('click', () => {
        if (rows.children.length >= 100) return;
        const clone = document.querySelector('[data-context-template]').content.cloneNode(true);
        clone.querySelectorAll('[name], [id], [for]').forEach(element => {for(const name of ['name','id','for']) if(element.hasAttribute(name)) element.setAttribute(name,element.getAttribute(name).replace('__INDEX__',next));}); next++;
        const row = clone.querySelector('[data-context-rule]'); rows.append(clone); fields(row); row.querySelector('[data-context-search], input:not([type="hidden"])').focus();
    });
    rows.addEventListener('change', event => {if(event.target.matches('[data-rule-key="type"]')) fields(event.target.closest('[data-context-rule]'));});
    rows.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-context]'); if(!button) return;
        const row = button.closest('[data-context-rule]'), focus = row.nextElementSibling?.querySelector('input:not([type="hidden"])') || row.previousElementSibling?.querySelector('input:not([type="hidden"])') || document.querySelector('[data-add-context]');
        rows.salsanorLookups?.dispose(row); row.remove(); focus.focus();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault(); request?.abort(); const controller = request = new AbortController(); let deadline;
        const status = form.querySelector('[data-context-status]'), result = form.querySelector('[data-context-result]');
        result.replaceChildren(); status.textContent = form.dataset.loading;
        const rules = [...rows.children].map(row => Object.fromEntries([...row.querySelectorAll('[data-rule-key]:enabled')].map(input => [input.dataset.ruleKey,input.value])));
        try {
            const data = await Promise.race([
                (async()=>{const response = await fetch(form.dataset.endpoint,{method:'POST',cache:'no-store',credentials:'same-origin',signal:controller.signal,
                    headers:{'Content-Type':'application/json','X-WP-Nonce':form.dataset.nonce},body:JSON.stringify({url:form.elements.url.value,lang:form.elements.lang.value,rules})});
                    if(!response.ok) throw Error('Preview failed');return response.json();})(),
                new Promise((resolve,reject)=>{deadline=setTimeout(()=>{controller.abort();reject(Error('Preview timeout'));},10000);})
            ]); if(controller.signal.aborted) return;
            status.textContent = JSON.parse(result.dataset.types)[data.type] || '';
            if(data.page) {const p=document.createElement('p'),a=document.createElement('a');a.href=data.page.url;a.textContent=data.page.title;p.append(a);result.append(p);}
            if(data.reference) {const heading=document.createElement('h3'),pre=document.createElement('pre');heading.textContent=result.dataset.referenceLabel;pre.textContent=JSON.stringify(data.reference,null,2);result.append(heading,pre);}
        } catch {if(request===controller) status.textContent=form.dataset.error;}
        finally {clearTimeout(deadline);}
    });
})();
