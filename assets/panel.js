import { connectContextHelp } from './context-help.js?v=0.12.1';
import { connectInsights } from './insights.js?v=0.12.1';
import { connectPreferences } from './invitation-history.js?v=0.12.1';
import { connectInvitations } from './invitations.js?v=0.12.1';
import { connectPageContext } from './context.js?v=0.12.1';
import { beginLoading } from './loading.js?v=0.12.1';
import { connectPopover } from './popover.js?v=0.12.1';
import { connectBeat } from './beat.js?v=0.12.1';
import { connectBubble } from './bubble.js?v=0.12.1';
import { connectShortcuts } from './shortcuts.js?v=0.12.1';
import { connectKnowledge } from './knowledge.js?v=0.12.1';
import { connectMascot } from './mascot.js?v=0.12.1';
import { connectOrchestra } from './orchestra/modal.js?v=0.12.1';

const root = document.querySelector('#salsanor-assistent');
if (root) { connectPageContext(root); enhance(root); }

function enhance(panel) {
    const dialog = panel.querySelector('.sa-dialog');
    if (typeof dialog?.showModal !== 'function') return;
    const strings = JSON.parse(panel.dataset.strings);
    const fallback = panel.querySelector('.sa-fallback');
    const figure = panel.querySelector('[data-figure]');

    const back = panel.querySelector('[data-back]');
    const filters = panel.querySelector('[data-filters]');
    const ask = panel.querySelector('[data-ask]');
    const cards = panel.querySelector('[data-cards]');
    const more = panel.querySelector('[data-more]');
    const courseStatus = panel.querySelector('[data-course-status]');
    const memberStatus = panel.querySelector('[data-member-status]');
    const products = panel.querySelector('[data-products]');
    const views = [...panel.querySelectorAll('[data-view]')];
    const closePopover = connectPopover(panel);
    const history = [];
    let view = 'home';
    let request;
    let expiryTimer;
    let coursePage;
    let submittedFilters;
    let shown;
    let opened = false;
    const emit = (name, detail = {}) => panel.dispatchEvent(new CustomEvent(name, { detail }));

    function element(tag, text) {
        const node = document.createElement(tag);
        if (text) node.textContent = text;
        return node;
    }

    function link(title, url) {
        const node = element('a', title);
        node.href = url;
        return node;
    }

    async function read(url, params, signal) {
        const endpoint = new URL(url, location.href);
        endpoint.searchParams.set('lang', panel.dataset.siteLang);
        for (const [key, value] of params) {
            if (value) endpoint.searchParams.set(key, value);
        }
        const options = { method: 'POST', signal, cache: 'no-store', credentials: 'same-origin' };
        const phrase = endpoint.searchParams.get('q');
        if (phrase) {
            endpoint.searchParams.delete('q');
            options.method = 'POST';
            options.headers = { 'Content-Type': 'application/json' };
            options.body = JSON.stringify({ q: phrase });
        }
        const response = await fetch(endpoint, options);
        if (!response.ok) throw new Error(String(response.status));
        return response.json();
    }

    function cancel() {
        closePopover();
        contextual.cancel();
        knowledge.cancel();
        beat.cancel();
        request?.abort();
        request = undefined;
        clearTimeout(expiryTimer);
    }

    function scheduleRefresh(data, refresh) {
        if (data.expires_at) {
            const delay = Math.min(2147483647, Math.max(250, (data.expires_at - data.now) * 1000));
            expiryTimer = setTimeout(refresh, delay);
        }
    }

    function addOptions(values) {
        for (const [name, choices] of Object.entries(values)) {
            const select = filters.elements[name];
            const selected = select.value;
            for (const option of [...select.options]) {
                if (option.dataset.generated) option.remove();
            }
            for (const { value, label } of choices) {
                if ([...select.options].some((option) => option.value === value)) continue;
                const option = new Option(label, value);
                option.dataset.generated = 'true';
                select.add(option);
            }
            select.value = [...select.options].some((option) => option.value === selected) ? selected : '';
        }
    }

    function date(value, timeZone, times = false) {
        const options = { day: 'numeric', month: 'short', year: 'numeric', timeZone };
        if (times) Object.assign(options, { hour: '2-digit', minute: '2-digit' });
        return new Intl.DateTimeFormat(panel.lang, options).format(new Date(value));
    }

    function card(item) {
        const article = element('article'); article.className = 'sa-result';
        article.append(element('h3', item.title));
        const detail = item.actions.find(action => action.kind === 'details');
        if (detail) {
            const info = link('', detail.url); info.className = 'sa-result-info';
            info.dataset.saAction='details';
            info.setAttribute('aria-label', `${detail.label} · ${item.title}`); info.title = detail.label;
            info.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><circle cx="12" cy="7" r=".8" fill="currentColor" stroke="none"/></svg>';
            article.append(info);
        }
        const session = item.next_session;
        if (session) {
            const when = element('time', date(session.starts_at, session.timezone)); when.dateTime = session.starts_at;
            const row = element('p'); row.className = 'sa-result-meta';
            row.append(when, ` · ${session.start_time}–${session.end_time}`); article.append(row);
        }
        const level = item.level && !item.title.toLocaleLowerCase().includes(item.level.toLocaleLowerCase()) ? item.level : '';
        const place = element('p', [level, item.venue].filter(Boolean).join(' · ')); place.className = 'sa-result-meta';
        place.title = [item.venue, item.room, item.address].filter(Boolean).join(' · '); article.append(place);
        const footer = element('div'); footer.className = 'sa-result-footer';
        const status = element('span', item.status_label);
        if (item.ongoing) {
            const badge = element('span', strings.ongoing); badge.className = 'sa-course-ongoing';
            status.prepend(badge, ' · ');
        }
        if (item.started && item.ongoing === undefined) status.append(' · ', strings.started);
        if (item.opens_at) status.append(' · ', strings.opens, ' ', date(item.opens_at, session?.timezone || 'Europe/Oslo', true));
        footer.append(status);
        for (const action of item.actions.filter(action => action !== detail)) {
            const anchor = link(action.label, action.url);
            anchor.dataset.saAction=action.kind==='registration'?'registration':'details';
            anchor.setAttribute('aria-label', `${action.label} · ${item.title}`);
            if (action.kind === 'registration' && action.letsreg) anchor.dataset.rnlLetsreg = item.id;
            footer.append(anchor);
        }
        article.append(footer); return article;
    }

    function showCourses(limit) {
        const items = coursePage.items.splice(0, limit);
        cards.append(...items.map(card));
        shown += items.length;
        more.hidden = shown >= coursePage.total;
    }

    async function loadCourses(page = 1, submit = false) {
        const reset = page === 1;
        cancel();
        const current = new AbortController();
        request = current;
        if (submit || !submittedFilters) submittedFilters = new FormData(filters);
        if (reset) {
            cards.replaceChildren();
            coursePage = undefined;
            shown = 0;
        }
        more.hidden = true;
        const done = beginLoading(courseStatus, strings.loading, current.signal, cards, page > 1 ? more : undefined);
        try {
            const params = new URLSearchParams(submittedFilters);
            params.set('page', page);
            const result = await read(panel.dataset.courses, params, current.signal);
            if (current.signal.aborted || !dialog.open) return;
            coursePage = result;
            addOptions(result.filters);
            courseStatus.textContent = result.total ? strings.count.replace('%d', result.total) : strings.noCourses;
            showCourses(reset ? 3 : 10);
            scheduleRefresh(result, () => void loadCourses());
            emit('answer_shown', { view: 'courses' });
        } catch {
            if (current.signal.aborted) return;
            courseStatus.textContent = strings.courseError;
            if (coursePage) more.hidden = shown >= coursePage.total;
        } finally { done(); }
    }

    async function loadMembership() {
        cancel();
        const current = new AbortController();
        request = current;
        products.replaceChildren();
        const done = beginLoading(memberStatus, strings.loading, current.signal, products);
        try {
            const result = await read(panel.dataset.navigation, [], current.signal);
            if (current.signal.aborted || !dialog.open) return;
            for (const product of result.items.memberships) {
                const article = element('article');
                const membershipLink=link(`${product.label} · ${product.host}`, product.url);membershipLink.dataset.saAction='membership';article.append(membershipLink);
                if (product.rule) {
                    const rule = element('p', product.rule);
                    if (product.norwegian) {
                        rule.lang = 'nb';
                        article.append(element('p', strings.norwegian));
                    }
                    article.append(rule);
                }
                article.append(element('p', strings.price));
                products.append(article);
            }
            memberStatus.textContent = products.children.length ? '' : strings.memberError;
            scheduleRefresh(result, () => void loadMembership());
            emit('answer_shown', { view: 'membership' });
        } catch {
            if (!current.signal.aborted) memberStatus.textContent = strings.memberError;
        } finally { done(); }
    }

    function show(next, focus = true, options = {}) {
        cancel();
        view = next;
        panel.salsanorInsights?.beginView(next);
        panel.dataset.active = next;
        const selected = views.find((section) => section.dataset.view === next);
        for (const section of views) section.hidden = section !== selected;
        back.hidden = history.length === 0;
        panel.querySelector('.sa-body').scrollTop = 0;
        if (focus && options.focus !== false) (selected.querySelector('h2, a') || launcher).focus({ preventScroll: true });
        if (next === 'courses') {
            if(options.reset) filters.reset();
            for(const key of ['q','level','period']) if(options.reset || options.query || options.level || options.period) filters.elements[key].value='';
            if(options.query)filters.elements.q.value=options.query;
            if(options.level)filters.elements.level.value=options.level;
            if(options.period){if(![...filters.elements.period.options].some(o=>o.value===String(options.period)))filters.elements.period.add(new Option(String(options.period),options.period));filters.elements.period.value=options.period;}
            void loadCourses(1, true);
            if(options.focusLevel){filters.elements.level.closest('details').open=true;filters.elements.level.focus({preventScroll:true});}
        }
        if (next === 'membership') void loadMembership();
        if (next === 'contact') {
            emit('answer_shown', { view: 'contact' });
            if (options.recipient) panel.querySelector(`[data-recipient="${options.recipient}"] a`)?.focus();
        }
        contextual.show(next);
        knowledge.show(next, options);
        void beat.show(next, options);
        bubble.layout();
    }

    async function copy(button) {
        const status = panel.querySelector('[data-copy-status]');
        try {
            if (!navigator.clipboard) throw new Error('Clipboard unavailable');
            await navigator.clipboard.writeText(button.dataset.copy);
            status.textContent = strings.copied;
        } catch {
            const range = document.createRange();
            range.selectNodeContents(button.closest('.sa-contact').querySelector('a'));
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            status.textContent = strings.copyError;
        }
    }

    // The server links work before this module runs and on browsers without dialog.
    function asButton(anchor) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = anchor.className;
        if (anchor.id) button.id = anchor.id;
        button.append(...anchor.childNodes);
        anchor.replaceWith(button);
        return button;
    }
    const launcher = asButton(panel.querySelector('.sa-launcher'));
    const closeButton = asButton(panel.querySelector('[data-close]'));
    closeButton.dataset.close = '';
    launcher.setAttribute('aria-haspopup', 'dialog');
    launcher.setAttribute('aria-controls', dialog.id);
    launcher.setAttribute('aria-expanded', 'false');
    // Escape transformed or clipped theme containers when embedded by shortcode.
    document.body.append(panel);
    dialog.append(fallback.querySelector('.sa-panel'));
    const bubble = connectBubble(panel, dialog, figure);
    const beat = connectBeat(panel, { strings, emit, close });
    connectShortcuts(panel, close, open);
    const navigate = (next, options = {}) => {
        if (next !== view) history.push(view);
        show(next, true, options);
    };
    panel.salsanorInsights = connectInsights(panel, {strings});
    const contextual = connectContextHelp(panel, { strings, navigate });
    const knowledge = connectKnowledge(panel, { strings, emit, courseCard: card, navigate, contextual });
    const preferences = connectPreferences(panel);
    connectMascot(panel);
    const orchestra = connectOrchestra(panel);
    connectInvitations(panel, {open, preferences});
    panel.addEventListener('assistant_disabled', () => { close(); orchestra?.close(); });
    ask.hidden = false;

    function open() {
        if (dialog.open) return;
        dialog.showModal();
        bubble.open();
        opened = true;
        launcher.setAttribute('aria-expanded', 'true');
        show('home');
        emit('panel_opened');
    }

    function finishClose() {
        if (!opened || dialog.open) return;
        opened = false;
        history.length = 0;
        show('home', false);
        panel.querySelector('[data-copy-status]').textContent = '';
        ask.querySelector('[data-ask-status]').textContent = '';
        launcher.setAttribute('aria-expanded', 'false');
        emit('panel_closed');
        if (figure) launcher.prepend(figure);
        launcher.focus({ preventScroll: true });
    }

    function close() {
        if (dialog.open) dialog.close();
        finishClose();
    }

    launcher.addEventListener('click', open);
    closeButton.addEventListener('click', close);
    dialog.addEventListener('close', finishClose);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    });

    function onBackdrop(event) {
        if (event.target !== dialog) return false;
        return true;
    }
    let startedOnBackdrop = false;
    dialog.addEventListener('pointerdown', (event) => { startedOnBackdrop = onBackdrop(event); });
    dialog.addEventListener('click', (event) => {
        if (startedOnBackdrop && onBackdrop(event)) close();
        startedOnBackdrop = false;
    });

    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const controls = [...dialog.querySelectorAll('a[href], button:enabled, input:enabled, textarea:enabled, select:enabled, iframe, summary, [tabindex="0"]')]
            .filter((control) => control.checkVisibility ? control.checkVisibility() : control.getClientRects().length);
        const first = controls[0], last = controls.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    // A visitor may have followed the fragment before the deferred module ran.
    if (location.hash === '#' + fallback.id) {
        window.history.replaceState(window.history.state, '', location.pathname + location.search);
        open();
    }
    fallback.remove();
    panel.addEventListener('click', (event) => {
        const target = event.target.closest('a[data-go], button');
        if (!target) return;
        if (target.matches('a[data-go]')) {
            if (event.defaultPrevented || event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            history.push(view);
            show(target.dataset.go);
        } else if (target === back) {
            show(history.pop() || 'home');
        } else if (target.matches('[data-copy]')) {
            void copy(target);
        } else if (target === more && coursePage) {
            if (coursePage.items.length) showCourses(10);
            else void loadCourses(coursePage.page + 1);
        }
    });
    filters.addEventListener('submit', (event) => {
        event.preventDefault();
        void loadCourses(1, true);
    });
    filters.elements.show_ongoing.addEventListener('change', () => void loadCourses(1, true));
    // Refresh a persistent panel when returning to a backgrounded page.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden || !dialog.open) return;
        if (view === 'courses') void loadCourses();
        if (view === 'membership') void loadMembership();
    });
}
