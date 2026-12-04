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
