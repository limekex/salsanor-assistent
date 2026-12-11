(() => {
    const root = document.querySelector('[data-invitation-settings]');
    if (!root) return;
    const list = root.querySelector('[data-invitation-list]'), pilots = root.querySelector('[data-pilot-pages]');
    const preview = document.querySelector('[data-invitation-preview]'), settingsForm = root.closest('form');
    let index = list.children.length, pilotIndex = pilots.children.length, request;
    const reasons = JSON.parse(preview.dataset.reasons);
    const status = preview.querySelector('[data-invitation-status]'), result = preview.querySelector('[data-invitation-result]');
    let helpIndex = 0, activeHelp;
    function closeHelp() { activeHelp?.close(); activeHelp = undefined; }
    function positionHelp() { activeHelp?.position(); }
    function help(scope) {
        for (const wrapper of scope.querySelectorAll('[data-settings-help]')) {
            if (wrapper.dataset.ready) continue;
            wrapper.dataset.ready = 'true';
            const button = wrapper.querySelector('button'), content = wrapper.querySelector('[role="tooltip"]');
            content.id = 'sa-setting-help-' + (++helpIndex);
            button.setAttribute('aria-describedby', content.id); button.setAttribute('aria-controls', content.id);
            const field = wrapper.closest('.sa-field,.sa-setting-switch');
            const control = field?.querySelector('label')?.control;
            if (control) control.setAttribute('aria-describedby', [control.getAttribute('aria-describedby'), content.id].filter(Boolean).join(' '));
            let pinned = false, timer;
            const close = () => {clearTimeout(timer); pinned = false; content.hidden = true; button.setAttribute('aria-expanded', 'false');};
            const position = () => {
                if (content.hidden) return;
                const viewport = window.visualViewport, x = viewport?.offsetLeft || 0, y = viewport?.offsetTop || 0;
                const width = viewport?.width || innerWidth, height = viewport?.height || innerHeight;
                const rect = button.getBoundingClientRect();
                if (!wrapper.isConnected || rect.bottom <= y || rect.top >= y + height || rect.right <= x || rect.left >= x + width) {closeHelp(); return;}
                content.style.width = Math.min(340, width - 24) + 'px'; content.style.maxHeight = Math.max(40, height - 24) + 'px';
                const bounds = content.getBoundingClientRect();
                const top = rect.bottom + 6 + bounds.height <= y + height - 12 ? rect.bottom + 6 : rect.top - bounds.height - 6;
                content.style.left = Math.max(x + 12, Math.min(rect.left, x + width - bounds.width - 12)) + 'px';
                content.style.top = Math.max(y + 12, top) + 'px';
            };
            const show = () => {
                clearTimeout(timer);
                if (activeHelp?.wrapper !== wrapper) closeHelp();
                activeHelp = {wrapper, close, position}; content.hidden = false; button.setAttribute('aria-expanded', 'true'); position();
            };
            wrapper.addEventListener('pointerenter', event => {if (event.pointerType !== 'touch') show();});
            wrapper.addEventListener('pointerleave', () => {timer = setTimeout(() => {if (!pinned && !wrapper.contains(document.activeElement)) close();}, 180);});
            button.addEventListener('focus', show);
            button.addEventListener('click', () => {if (pinned) close(); else {show(); pinned = true;}});
            wrapper.addEventListener('focusout', event => {
                // Clicking/selecting plain help text can clear focus without leaving the explanation.
                if (!wrapper.contains(event.relatedTarget) && (event.relatedTarget || (!pinned && !wrapper.matches(':hover')))) close();
            });
        }
    }
    document.addEventListener('pointerdown', event => {if (activeHelp && !activeHelp.wrapper.contains(event.target)) closeHelp();});
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && activeHelp && !activeHelp.wrapper.querySelector('[role="tooltip"]').hidden) {
            event.preventDefault(); event.stopPropagation(); closeHelp();
        }
    }, true);
    document.addEventListener('scroll', event => {if (!event.target.closest?.('.sa-help-content')) positionHelp();}, true);
    window.addEventListener('resize', positionHelp);
    window.addEventListener('blur', closeHelp);
    window.visualViewport?.addEventListener('resize', positionHelp);
    window.visualViewport?.addEventListener('scroll', positionHelp);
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
        for (const wrapper of row.querySelectorAll('[data-inv-reference]')) {
            const field = wrapper.querySelector('.sa-context-picker');
            wrapper.hidden = field.hidden = !active.includes(wrapper.dataset.invReference);
        }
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
    help(root); help(preview.closest('section'));
    root.querySelector('[data-add-invitation]').addEventListener('click', () => {
        if (list.children.length >= 30) return;
        const fragment = clone('[data-invitation-template]', index++), row = fragment.querySelector('[data-invitation]');
        row.querySelector('[data-inv-key="id"]').value = 'inv-' + (globalThis.crypto?.randomUUID?.() || Date.now().toString(36) + '-' + index);
        list.append(fragment); fields(row); help(row); invalidate(); row.querySelector('[data-inv-key="type"]').focus();
    });
    root.querySelector('[data-add-pilot]').addEventListener('click', () => {
        if (pilots.children.length >= 50) return;
        const fragment = clone('[data-pilot-template]', pilotIndex++), row = fragment.querySelector('[data-pilot-page]');
        pilots.append(fragment); root.salsanorLookups?.sync(row); help(row); invalidate(); row.querySelector('[role="combobox"],input').focus();
    });
    root.addEventListener('change', event => {
        if (event.target.matches('[data-inv-key="type"],[data-inv-key="source_type"],[data-inv-key="action_type"]')) {closeHelp(); fields(event.target.closest('[data-invitation]'));}
    });
    root.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-invitation],[data-remove-pilot]'); if (!button) return;
        const row = button.closest('[data-invitation],[data-pilot-page]');
        const focus = root.querySelector(row.matches('[data-pilot-page]') ? '[data-add-pilot]' : '[data-add-invitation]');
        closeHelp(); root.salsanorLookups?.dispose(row); row.remove(); invalidate(); focus.focus();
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
            const invitations = data.invitations ?? (data.invitation ? [data.invitation] : []);
            const totalWeight = invitations.reduce((sum, item) => sum + (item.weight ?? 1), 0);
            for (const invitation of invitations) {
                const card = document.createElement('div'), message = document.createElement('p'), action = document.createElement('p');
                card.className = 'sa-invitation-preview-card'; card.lang = invitation.lang; message.textContent = invitation.text;
                action.textContent = invitation.action.label; action.className = 'sa-invitation-action-sample'; card.append(message, action);
                const weight = document.createElement('p'), share = new Intl.NumberFormat(document.documentElement.lang || 'en', {style:'percent',maximumFractionDigits:1}).format((invitation.weight ?? 1)/totalWeight);
                weight.className = 'sa-invitation-share'; weight.textContent = preview.dataset.share.replace('{weight}', invitation.weight ?? 1).replace('{share}', share); card.append(weight);
                if (invitation.action.url) {const url = document.createElement('p'); url.textContent = invitation.action.url; card.append(url);}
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
