import { beginLoading } from './loading.js?v=0.11.1';
/** Public FAQ/calendar views. Requests are cancelled on navigation or dialog close. */
export function connectKnowledge(panel, { strings, navigate, emit, courseCard, contextual }) {
    const ask = panel.querySelector('[data-ask]');
    const search = panel.querySelector('[data-faq-search]');
    const eventForm = panel.querySelector('[data-events-filter]');
    if (!search || !eventForm || !panel.dataset.askUrl) return { cancel() {}, show() {} };
    const faqStatus = panel.querySelector('[data-faq-status]');
    const faqResults = panel.querySelector('[data-faq-results]');
    const faqMore = panel.querySelector('[data-faq-more]');
    const topic = panel.querySelector('[data-faq-topic]');
    const eventStatus = panel.querySelector('[data-events-status]');
    const eventResults = panel.querySelector('[data-events-results]');
    const eventMore = panel.querySelector('[data-events-more]');
    const heading = panel.querySelector('[data-view="faq"] h2'), headingText = heading?.textContent;
    const faqView = heading.closest('[data-view]'), searchAgain = panel.querySelector('[data-search-again]');
    const searchCaption = search.querySelector('[data-search-caption]'), searchText = searchCaption?.textContent;
    let request, courseTimer, courseQuery, faqPage = 1, eventPage = 1, eventParams;
    const node = (tag, text) => { const n = document.createElement(tag); if (text) n.textContent = text; return n; };
    const anchor = (title, url) => { const a = node('a', title); a.href = url; a.dataset.saAction='source'; return a; };
    const cancel = () => { request?.abort(); request = undefined; clearTimeout(courseTimer); courseQuery = undefined; };
    const begin = () => { cancel(); panel.salsanorInsights?.clearAnswer(); return request = new AbortController(); };
    const current = (controller) => !controller.signal.aborted && panel.querySelector('.sa-dialog').open;
    const normalClick = (event) => !event.defaultPrevented && event.button === 0 && !event.altKey && !event.ctrlKey && !event.metaKey && !event.shiftKey;
    function answerMode(active, title = strings.contextAnswer || strings.contextPage || headingText) {
        // Cached older HTML must keep its usable search until the page cache is refreshed.
        if(!searchAgain) {if(active)heading.textContent=title;return;}
        faqView.toggleAttribute('data-answer-mode',active);
        search.hidden=active;
        topic.closest('label').hidden=active || search.dataset.scope==='all';
        faqView.querySelector('.sa-links').hidden=active;
        searchAgain.hidden=!active;
        if(active) {heading.textContent=title;faqMore.hidden=true;}
        else heading.textContent=search.dataset.scope==='all' ? strings.searchResults : headingText;
    }
    searchAgain?.addEventListener('click',()=>navigate('faq',{scope:'all',focusSearch:true}));
    function url(base, params = {}) {
        const endpoint = new URL(base, location.href);
        endpoint.searchParams.set('lang', panel.dataset.siteLang);
        for (const [key, value] of Object.entries(params)) if (value !== '') endpoint.searchParams.set(key, value);
        return endpoint;
    }
    async function read(endpoint, controller, body) {
        const options = { method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: controller.signal };
        if (body) Object.assign(options, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
        let deadline;
        try {
            return await Promise.race([(async()=>{
                const response = await fetch(endpoint, options);
                if (!response.ok) { const error = new Error('Request failed'); error.status = response.status; throw error; }
                return response.json();
            })(), new Promise((resolve,reject)=>{deadline=setTimeout(()=>reject(Error('Request timeout')),10000);})]);
        } finally {clearTimeout(deadline);}
    }
    function fill(select, items) {
        const selected = select.value;
        for (const option of [...select.options].slice(1)) option.remove();
        // Older API versions can encode a filtered term list as an object.
        for (const item of Object.values(items || {})) select.add(new Option(item.name, item.id));
        select.value = [...select.options].some(o => o.value === selected) ? selected : '';
    }
    function question(item) {
        const article = node('article'); article.className = 'sa-result-summary';
        const link = anchor(item.title, item.url); link.dataset.faqId = item.id;
        link.dataset.saAction='faq';
        article.append(link);
        if (item.excerpt) article.append(node('p', item.excerpt + ' …'));
        if (item.norwegian) article.append(node('small', strings.norwegian));
        return article;
    }
    function answer(item) {
        answerMode(true,headingText);
        const article = node('article');
        const heading = node('h3', item.title); heading.tabIndex = -1;
        if (item.norwegian) { article.lang = 'nb'; article.append(node('small', strings.norwegian)); }
        const body = node('div'); body.className = 'sa-answer';
        // Only the server's allowlisted public FAQ HTML reaches this field; never visitor input.
        body.innerHTML = item.html;
        article.append(heading, body, anchor(strings.source, item.url));
        faqResults.replaceChildren(article); faqStatus.textContent = '';
        panel.salsanorInsights?.answer(faqResults,'faq:'+item.id);
        heading.focus({ preventScroll: true });
        emit('answer_shown', { view: 'faq', id: item.id });
    }
    function actionLink(action) {
        const link = anchor(action.label, action.url);
        link.dataset.saAction=action.kind==='registration'?'registration':action.view || 'source';
        if (action.view) link.addEventListener('click', event => {
            if (!normalClick(event)) return;
            event.preventDefault(); navigate(action.view, action);
        });
        return link;
    }
    function showResult(result) {
        topic.value = ''; faqMore.hidden = true; faqResults.replaceChildren();
        if(result.context_override)contextual?.generalResult();
        if(result.type==='contextual') {
            answerMode(!!result.context && result.context.type!=='unknown',result.answer_title || strings.contextAnswer);
            faqStatus.textContent='';contextual.render(result,faqResults);return;
        }
        const hasCourses = !!result.courses?.items?.length && typeof courseCard === 'function';
        if (result.type === 'answer') answer(result.answer);
        else {
            const message = result.choices?.length ? (result.suggested ? strings.didYouMean : strings.chooseQuestion)
                : result.type === 'actions' ? strings.chooseAction : strings.noMatch;
            faqStatus.textContent = hasCourses ? strings.count.replace('%d', result.courses.items.length + (result.choices?.length || 0) + (result.articles?.length || 0)) : message;
            if (hasCourses) {
                const group = node('section'); group.dataset.courseResults = '';
                if (result.courses.intent === 'next_start' && result.courses.items[0]?.first_start) {
                    const first = result.courses.items[0];
                    const when = new Intl.DateTimeFormat(panel.lang, {day:'numeric',month:'long',year:'numeric',hour:'2-digit',minute:'2-digit',timeZone:'Europe/Oslo'}).format(new Date(first.first_start));
                    group.append(node('p', strings.nextCourse.replace('%s', [first.title,first.level].filter(Boolean).join(' · ')).replace('%d', when)));
                }
                group.append(node('h3', strings.courseMatches), ...result.courses.items.map(courseCard));
                for (const action of result.actions || []) if (action.view === 'courses') {
                    const link = actionLink(action); link.className = 'sa-action'; group.append(link);
                }
                faqResults.append(group);
                if (result.choices?.length) faqResults.append(node('h3', strings.faqMatches), node('p', message));
            }
            faqResults.append(...(result.choices || []).map(question));
        }
        if (result.articles?.length) {
            faqResults.append(node('h3', strings.articles));
            for (const item of result.articles) {
                const article = node('article');article.className = 'sa-result-summary';article.append(anchor(item.title,item.url));
                if (item.excerpt) article.append(node('p',item.excerpt+' …'));faqResults.append(article);
            }
        }
        const actions = (result.actions || []).filter(action => !hasCourses || action.view !== 'courses');
        if (actions.length) {
            if (result.type !== 'actions') faqResults.append(node('h3',strings.relatedActions));
            for (const action of actions) {
                const article = node('article'); article.className = 'sa-result-summary'; article.append(actionLink(action)); faqResults.append(article);
            }
        }
    }
    async function browse(page = 1) {
        const controller = begin(); faqPage = page;
        faqMore.hidden = true; const done = beginLoading(faqStatus, strings.loading, controller.signal, faqResults, page > 1 ? faqMore : undefined);
        if (page === 1) faqResults.replaceChildren();
        try {
            const data = await read(url(panel.dataset.faqUrl, { topic: topic.value, page }), controller);
            if (!current(controller)) return;
            fill(topic, data.topics);
            faqResults.append(...data.items.map(question));
            faqMore.hidden = !data.more;
            faqStatus.textContent = data.limited ? strings.limited : (faqResults.children.length ? strings.count.replace('%d', faqResults.children.length) : strings.noMatch);
        } catch { if (current(controller)) { faqPage = Math.max(1, page - 1); faqStatus.textContent = strings.faqError; } } finally { done(); }
    }
    async function askQuestion(phrase, scope, status, measure = false) {
        const requestRoute = panel.salsanorContext?.request(), started = performance.now();
        const controller = begin(); const done = beginLoading(status, strings.loading, controller.signal, status === faqStatus ? faqResults : undefined);
        try {
            const result = await read(url(panel.dataset.askUrl), controller, { query: phrase, scope, measure, ...(measure ? {measurement_context_url:requestRoute?.url || ''}:{}), ...(scope==='all' && contextual?.url() ? {context_url:contextual.url()} : {}) });
            if (!current(controller) || JSON.stringify(requestRoute)!==JSON.stringify(panel.salsanorContext?.request())) return;
            if(result.type==='contextual' && Number.isFinite(result.expires_at))result.expires_at-=(performance.now()-started)/1000;
            if (measure && result.search_measured===true) panel.dispatchEvent(new CustomEvent('assistant_search_measured', { bubbles: true, detail: {
                language: panel.lang, outcome: result.courses?.items?.length ? 'courses' : result.type,
                result_count: (result.courses?.items?.length || 0) + (result.choices?.length || 0) + (result.articles?.length || 0) + (result.answer || result.facts?.length ? 1 : 0),
            } }));
            status.textContent = '';
            if (result.type === 'actions' && result.actions.length === 1 && result.actions[0].view) {
                navigate(result.actions[0].view, result.actions[0]);
            } else navigate('faq', { result, query: phrase, scope });
        } catch { if (current(controller)) status.textContent = strings.faqError; } finally { done(); }
    }
    panel.addEventListener('click', async event => {
        const link = event.target.closest('a[data-faq-id]');
        if (!link || !normalClick(event)) return;
        event.preventDefault(); const controller = begin(); const done = beginLoading(faqStatus, strings.loading, controller.signal, faqResults, search.hidden ? link : undefined); faqMore.hidden = true;
        // Support both plain and pretty WordPress REST URLs.
        const endpoint = url(panel.dataset.faqUrl);
        if (endpoint.searchParams.has('rest_route')) endpoint.searchParams.set('rest_route', endpoint.searchParams.get('rest_route') + '/' + link.dataset.faqId);
        else endpoint.pathname += '/' + link.dataset.faqId;
        try {
            const data = await read(endpoint, controller);
            if (current(controller)) answer(data.answer);
        } catch {
            if (!current(controller)) return;
            faqResults.replaceChildren(); faqStatus.textContent = strings.faqError;
        } finally { done(); }
    });
    panel.addEventListener('assistant_help_scope_changed',()=>{cancel();panel.salsanorInsights?.clearAnswer();answerMode(false);faqResults.replaceChildren();faqStatus.textContent='';});
    ask.addEventListener('submit', event => {
        event.preventDefault();
        const measure = panel.dataset.searchStatistics === 'true';
        void askQuestion(ask.elements.question.value.trim(), 'all', ask.querySelector('[data-ask-status]'), measure);
    });
    search.addEventListener('submit', event => {
        event.preventDefault();
        const phrase = search.elements.query.value.trim();
        const measure = panel.dataset.searchStatistics === 'true';
        if (phrase) void askQuestion(phrase, search.dataset.scope || 'faq', faqStatus, measure); else void browse();
    });
    topic.addEventListener('change', () => { search.elements.query.value = ''; void browse(); });
    faqMore.addEventListener('click', () => void browse(faqPage + 1));
    function date(value, zone, timed = false) {
        return new Intl.DateTimeFormat(panel.lang, { day: 'numeric', month: 'short', year: 'numeric', timeZone: zone,
            ...(timed ? { hour: '2-digit', minute: '2-digit' } : {}) }).format(new Date(value));
    }
    function eventCard(item) {
        const article = node('article'); article.className = 'sa-result sa-event-result';
        const title = node('h3'); const link = anchor(item.title, item.url);
        link.dataset.saAction='events';
        title.append(link); article.append(title);
        if (item.norwegian) { article.lang = 'nb'; article.append(node('small', strings.norwegian)); }
        if (item.type === 'course_period') article.append(node('strong', strings.coursePeriod));
        let when;
        if (item.all_day) {
            when = date(item.start_date + 'T12:00:00Z', 'UTC');
            if (item.last_date !== item.start_date) when += ' – ' + date(item.last_date + 'T12:00:00Z', 'UTC');
            when += ' · ' + strings.allDay;
        } else {
            const day = value => new Intl.DateTimeFormat('en-CA', { timeZone: item.timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(value));
            const end = day(item.start) === day(item.end)
                ? new Intl.DateTimeFormat(panel.lang, { timeZone: item.timezone, hour: '2-digit', minute: '2-digit' }).format(new Date(item.end))
                : date(item.end, item.timezone, true);
            when = date(item.start, item.timezone, true) + ' – ' + end;
            if (item.timezone !== 'Europe/Oslo') when += ' · ' + item.timezone;
        }
        article.append(node('p', when), node('p', [item.venue, item.city].filter(Boolean).join(' · ')));
        if (item.cancelled) article.append(node('p', strings.cancelled));
        return article;
    }
    function customDates() {
        const custom = eventForm.elements.window.value === 'custom';
        panel.querySelector('[data-event-dates]').hidden = !custom;
        for (const name of ['from', 'through']) eventForm.elements[name].required = custom;
    }
    eventForm.elements.window.addEventListener('change', customDates);
    async function events(page = 1, submit = false) {
        const controller = begin(); eventPage = page;
        eventMore.hidden = true;
        if (page === 1) eventResults.replaceChildren();
        if (submit || !eventParams) {
            const window = eventForm.elements.window.value;
            eventParams = { category: eventForm.elements.category.value };
            if (window === 'custom') {
                const from = eventForm.elements.from.value, through = eventForm.elements.through.value;
                const start = Date.parse(from + 'T00:00:00Z'), end = Date.parse(through + 'T00:00:00Z') + 86400000;
                if (!Number.isFinite(start) || !Number.isFinite(end) || end <= start || end - start > 90 * 86400000) {
                    eventStatus.textContent = strings.invalidDates; return;
                }
                Object.assign(eventParams, { from, to: new Date(end).toISOString().slice(0, 10) });
            } else eventParams.window = window;
        }
        const done = beginLoading(eventStatus, strings.loading, controller.signal, eventResults, page > 1 ? eventMore : undefined);
        try {
            const data = await read(url(panel.dataset.eventsUrl, { ...eventParams, page }), controller);
            if (!current(controller)) return;
            fill(eventForm.elements.category, data.categories);
            eventResults.append(...data.items.map(eventCard)); eventMore.hidden = !data.more;
            eventStatus.textContent = data.limited ? strings.limited : (eventResults.children.length ? strings.count.replace('%d', eventResults.children.length) : strings.noEvents);
            emit('answer_shown', { view: 'events' });
        } catch (error) { if (current(controller)) { eventPage = Math.max(1, page - 1); eventStatus.textContent = error.status === 400 ? strings.invalidDates : strings.eventError; } } finally { done(); }
    }
    eventForm.addEventListener('submit', event => { event.preventDefault(); void events(1, true); });
    eventMore.addEventListener('click', () => void events(eventPage + 1));
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && panel.querySelector('.sa-dialog').open && panel.dataset.active === 'events') void events(1, true);
        else if (!document.hidden && panel.querySelector('.sa-dialog').open && courseQuery) {
            const query = courseQuery;
            faqResults.querySelector('[data-course-results]')?.remove();
            void askQuestion(query, 'all', faqStatus);
        }
    });
    return { cancel, show(view, options = {}) {
        if (view === 'faq') {
            const all = options.scope === 'all';
            search.dataset.scope = all ? 'all' : 'faq';
            answerMode(false);
            if (heading) heading.textContent = all ? strings.searchResults : headingText;
            if (searchCaption) searchCaption.textContent = all ? strings.searchAll : searchText;
            topic.closest('label').hidden = all;
            if (options.query) search.elements.query.value = options.query;
            if (options.result) {
                showResult(options.result);
                const courses = options.result.courses;
                if (courses?.items?.length && options.query && Number.isFinite(courses.now) && Number.isFinite(courses.expires_at)) {
                    courseQuery = options.query;
                    courseTimer = setTimeout(() => {
                        faqResults.querySelector('[data-course-results]')?.remove();
                        void askQuestion(options.query, 'all', faqStatus);
                    }, Math.max(1000, Math.min(300000, (courses.expires_at - courses.now) * 1000)));
                }
            } else if(options.focusSearch) {
                faqResults.replaceChildren(); faqStatus.textContent=''; faqMore.hidden=true;
                search.elements.query.value=''; search.elements.query.focus({preventScroll:true});
            } else if(options.faqId) {const a=anchor('', '#');a.dataset.faqId=options.faqId;faqResults.replaceChildren(a);a.click();a.remove();}
            else if(options.query) void askQuestion(options.query,options.scope || 'faq',faqStatus);
            else void browse();
        }
        if (view === 'events') {
            if (options.reset) eventForm.reset();
            if (options.window) eventForm.elements.window.value = options.window;
            customDates(); void events(1, true);
        }
    } };
}
