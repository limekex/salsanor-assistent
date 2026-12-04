// Each status owns one request. An older completion must not clear a newer loader.
const pending = new WeakMap();
export function beginLoading(status, message, signal, region, moreButton) {
    pending.get(status)?.();
    const field = moreButton ? null : status.closest('[data-view]')?.querySelector('.sa-search-field');
    const button = moreButton || field?.querySelector('button[type="submit"]');
    const blockClick = event => { event.preventDefault(); event.stopImmediatePropagation(); };
    const finish = () => {
        signal?.removeEventListener('abort', finish);
        if (pending.get(status) !== finish) return;
        pending.delete(status);
        status.classList.remove('sa-loading', 'sa-loading-inline');
        field?.classList.remove('is-loading');
        button?.classList.remove('sa-button-loading');
        button?.removeAttribute('aria-busy');
        moreButton?.removeAttribute('aria-disabled');
        moreButton?.removeEventListener('click', blockClick, true);
        region?.removeAttribute('aria-busy');
        if (status.textContent === message) status.textContent = '';
    };
    pending.set(status, finish);
    status.textContent = message;
    status.classList.add('sa-loading');
    if (button) {
        status.classList.add('sa-loading-inline');
        field?.classList.add('is-loading');
        button.classList.add('sa-button-loading');
        button.setAttribute('aria-busy', 'true');
        // Keep the existing pagination surface in place while its request runs.
        if (moreButton) {
            moreButton.hidden = false; moreButton.setAttribute('aria-disabled', 'true');
            moreButton.addEventListener('click', blockClick, true);
        }
    }
    region?.setAttribute('aria-busy', 'true');
    signal?.addEventListener('abort', finish, { once: true });
    if (signal?.aborted) finish();
    return finish;
}
