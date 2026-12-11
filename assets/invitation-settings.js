(() => {
    const root = document.querySelector('[data-invitation-settings]');
    if (!root) return;
    const list = root.querySelector('[data-invitation-list]'), pilots = root.querySelector('[data-pilot-pages]');
    const preview = document.querySelector('[data-invitation-preview]'), settingsForm = root.closest('form');
    let index = list.children.length, pilotIndex = pilots.children.length, request;
    const reasons = JSON.parse(preview.dataset.reasons);
    const status = preview.querySelector('[data-invitation-status]'), result = preview.querySelector('[data-invitation-result]');
    function invalidate() {
        request?.abort(); request = undefined;
        preview.removeAttribute('aria-busy'); result.replaceChildren(); status.textContent = '';
        preview.querySelector('button[type="submit"]').textContent = buttonText;
    }
    const buttonText = preview.querySelector('button[type="submit"]').textContent;
    function fields(row) {
        const type = row.querySelector('[data-inv-key="type"]').value, source = row.querySelector('[data-inv-key="source_type"]');
        const active = type === 'help' ? [] : type === 'fact' ? ['page_id'] : source.value === 'event' ? ['occurrence_id'] : source.value === 'period' ? ['period_id'] : ['period_id', 'group_id'];
        source.disabled = type !== 'activity'; row.querySelector('[data-inv-source]').hidden = source.disabled;
        const action=row.querySelector('[data-inv-key="action_type"]');
        action.disabled=type!=='activity'||source.value!=='course';row.querySelector('[data-inv-action-type]').hidden=action.disabled;
        const registration=!action.disabled&&action.value==='registration';
        for (const wrapper of row.querySelectorAll('[data-inv-reference]')) {
            const field = wrapper.querySelector('.sa-context-picker');
            wrapper.hidden = field.hidden = !active.includes(wrapper.dataset.invReference);
        }
        row.querySelector('[data-inv-template]').hidden = type !== 'activity';
        row.querySelector('[data-inv-action-help]').hidden = type !== 'help';
        row.querySelector('[data-inv-action-link]').hidden = type === 'help'||registration;
        row.querySelector('[data-inv-action-registration]').hidden = !registration;
        root.salsanorLookups?.sync(row);
        for (const field of row.querySelectorAll('[data-inv-reference] .sa-context-picker')) {
            const input = field.querySelector('[role="combobox"]') || field.querySelector('input');
            input.required = !field.hidden;
        }
    }
    function clone(template, next) {
        const fragment = document.querySelector(template).content.cloneNode(true);
        fragment.querySelectorAll('[name],[id],[for]').forEach(element => {
            for (const attribute of ['name', 'id', 'for']) if (element.hasAttribute(attribute)) element.setAttribute(attribute, element.getAttribute(attribute).replaceAll('__INDEX__', next));
        });
        return fragment;
    }
    list.querySelectorAll('[data-invitation]').forEach(fields);
    root.querySelector('[data-add-invitation]').addEventListener('click', () => {
        if (list.children.length >= 30) return;
        const fragment = clone('[data-invitation-template]', index++), row = fragment.querySelector('[data-invitation]');
        row.querySelector('[data-inv-key="id"]').value = 'inv-' + (globalThis.crypto?.randomUUID?.() || Date.now().toString(36) + '-' + index);
        list.append(fragment); fields(row); invalidate(); row.querySelector('[data-inv-key="type"]').focus();
    });
    root.querySelector('[data-add-pilot]').addEventListener('click', () => {
        if (pilots.children.length >= 50) return;
        const fragment = clone('[data-pilot-template]', pilotIndex++), row = fragment.querySelector('[data-pilot-page]');
        pilots.append(fragment); root.salsanorLookups?.sync(row); invalidate(); row.querySelector('[role="combobox"],input').focus();
    });
    root.addEventListener('change', event => {
        if (event.target.matches('[data-inv-key="type"],[data-inv-key="source_type"],[data-inv-key="action_type"]')) fields(event.target.closest('[data-invitation]'));
    });
    root.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-invitation],[data-remove-pilot]'); if (!button) return;
        const row = button.closest('[data-invitation],[data-pilot-page]');
        const focus = root.querySelector(row.matches('[data-pilot-page]') ? '[data-add-pilot]' : '[data-add-invitation]');
        root.salsanorLookups?.dispose(row); row.remove(); invalidate(); focus.focus();
    });
    root.addEventListener('input', invalidate); root.addEventListener('change', invalidate);
    preview.addEventListener('input', invalidate); preview.addEventListener('change', invalidate);
    function config() {
        const data = Object.fromEntries([...root.querySelectorAll('[data-inv-setting]')].map(input => [input.dataset.invSetting, input.type === 'checkbox' ? input.checked : input.value]));
        data.pilot_pages = [...pilots.querySelectorAll('[data-inv-key="page_id"]')].map(input => input.value).filter(Boolean);
        data.messages = [...list.children].map(row => {
            const item = Object.fromEntries([...row.querySelectorAll('[data-inv-key]:enabled')].map(input => [input.dataset.invKey, input.type === 'checkbox' ? input.checked : input.value]));
            item.source_type = item.type === 'help' ? 'none' : item.type === 'fact' ? 'page' : item.source_type;
            return item;
        });
        return data;
    }
    preview.addEventListener('submit', async event => {
        event.preventDefault(); invalidate(); if (!settingsForm.reportValidity()) return;
        const pending = request = new AbortController(); let deadline;
        const button = preview.querySelector('button[type="submit"]'); button.textContent = preview.dataset.loading; preview.setAttribute('aria-busy', 'true');
        status.textContent = preview.dataset.loading;
        try {
            const data = await Promise.race([
                (async () => {
                    const response = await fetch(preview.dataset.endpoint, {method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: pending.signal,
                        headers: {'Content-Type': 'application/json', 'X-WP-Nonce': preview.dataset.nonce},
                        body: JSON.stringify({config: config(), url: preview.elements.url.value, lang: preview.elements.lang.value, at: preview.elements.at.value})});
                    if (!response.ok) throw Error('Preview failed'); return response.json();
                })(),
                new Promise((resolve, reject) => {deadline = setTimeout(() => {pending.abort(); reject(Error('Preview timeout'));}, 10000);})
            ]);
            if (pending.signal.aborted || request !== pending) return;
            status.textContent = reasons[data.reason] || preview.dataset.error;
            if (data.invitation) {
                const card = document.createElement('div'), message = document.createElement('p'), action = document.createElement('p');
                card.className = 'sa-invitation-preview-card'; card.lang = data.invitation.lang; message.textContent = data.invitation.text;
                action.textContent = data.invitation.action.label; action.className = 'sa-invitation-action-sample'; card.append(message, action);
                if (data.invitation.action.url) {const url = document.createElement('p'); url.textContent = data.invitation.action.url; card.append(url);}
                result.append(card);
            }
            const outcomes = document.createElement('ul');
            for (const candidate of data.candidates) {
                const item = document.createElement('li'), message = document.createElement('span');
                message.lang = candidate.lang; message.textContent = candidate.text;
                item.append(message, document.createTextNode(' — ' + (reasons[candidate.reason] || preview.dataset.error))); outcomes.append(item);
            }
            result.append(outcomes);
        } catch { if (request === pending) status.textContent = preview.dataset.error; }
        finally { clearTimeout(deadline); if (request === pending) {preview.removeAttribute('aria-busy'); button.textContent = buttonText;} }
    });
})();
