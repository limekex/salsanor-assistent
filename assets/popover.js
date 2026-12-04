/** A nonmodal disclosure: Escape closes the explanation before the help dialog. */
export function connectPopover(panel) {
    const button = panel.querySelector('[data-sorting-help]');
    const content = panel.querySelector('#sa-ongoing-help');
    if (!button || !content) return () => {};
    const close = () => { content.hidden = true; button.setAttribute('aria-expanded', 'false'); };
    button.addEventListener('click', () => {
        content.hidden = !content.hidden;
        button.setAttribute('aria-expanded', String(!content.hidden));
    });
    document.addEventListener('click', event => {
        if (!button.parentElement.contains(event.target)) close();
    });
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !content.hidden) {
            event.preventDefault(); event.stopPropagation(); close(); button.focus({ preventScroll: true });
        }
    }, true);
    panel.addEventListener('focusout', event => {
        if (!button.parentElement.contains(event.relatedTarget)) close();
    });
    close();
    return close;
}
