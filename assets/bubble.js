/** Both figure and bubble live in the modal top layer, above its backdrop. */
export function connectBubble(panel, dialog, figure) {
    const bubble = dialog.querySelector('.sa-panel');
    const dock = document.createElement('div');dock.className = 'sa-dialog-figure';dialog.append(dock);
    function layout() {
        if (!dialog.open) return;
        const viewport = window.visualViewport;
        const width = viewport?.width || window.innerWidth, height = viewport?.height || window.innerHeight;
        const x = viewport?.offsetLeft || 0, y = viewport?.offsetTop || 0;
        dialog.style.inset = `${y}px auto auto ${x}px`;
        dialog.style.width = `${width}px`;
        dialog.style.height = `${height}px`;
        const editing = dialog.contains(document.activeElement) && document.activeElement.matches('input,textarea,select');
        const keyboard = editing && (height < window.innerHeight - 100 || height < 500);
        // Keep the corner shortcut from covering the focused field in a short viewport.
        const orchestra = bubble.querySelector('[data-orchestra-open]');
        if (orchestra) orchestra.hidden = keyboard;
        if (keyboard) dock.style.setProperty('--sa-figure-height', `${Math.max(32, Math.min(64, height * .16))}px`);
        else dock.style.removeProperty('--sa-figure-height');
        const relative = () => { const r = dock.getBoundingClientRect(); return {left:r.left-x,right:r.right-x,top:r.top-y,bottom:r.bottom-y,width:r.width,height:r.height}; };
        const corner = panel.dataset.corner || 'bottom-right';
        const left = corner.endsWith('left'), top = corner.startsWith('top');
        dock.classList.remove('sa-compact-figure');
        let rect = relative();
        let available = left ? width - rect.right - 32 : rect.left - 32;
        const compact = width < 700 || available < 280;
        dock.classList.toggle('sa-compact-figure', compact);
        rect = relative();
        bubble.style.removeProperty('top');bubble.style.removeProperty('bottom');bubble.style.removeProperty('left');bubble.style.removeProperty('right');
        if (compact) {
            bubble.style.left = '12px';bubble.style.width = `${width - 24}px`;
            const edge = Math.min(height - 180, rect.height + 28);
            bubble.style[top ? 'top' : 'bottom'] = `${edge}px`;
            bubble.style.maxHeight = `${Math.max(150,height - edge - 12)}px`;
            bubble.dataset.tail = top ? 'top' : 'bottom';
            bubble.style.setProperty('--sa-tail-x', `${Math.max(24,Math.min(width - 48,rect.left + rect.width*.5 - 12))}px`);
        } else {
            bubble.style.width = `${Math.min(480, available)}px`;
            bubble.style[left ? 'left' : 'right'] = `${left ? rect.right + 16 : width - rect.left + 16}px`;
            const edge = Math.max(16,Math.min(height - 240,top ? rect.top + rect.height*.28 : height - rect.bottom + rect.height*.28));
            bubble.style[top ? 'top' : 'bottom'] = `${edge}px`;
            bubble.style.maxHeight = `${Math.max(200,height - edge - 16)}px`;
            bubble.dataset.tail = left ? 'left' : 'right';
            const box = bubble.getBoundingClientRect();
            bubble.style.setProperty('--sa-tail-y',`${Math.max(28,Math.min(box.height - 28,rect.top + rect.height*.4 - (box.top-y)))}px`);
        }
        if (editing) {
            const body = bubble.querySelector('.sa-body'), input = document.activeElement.getBoundingClientRect(), bounds = body.getBoundingClientRect();
            if (input.bottom > bounds.bottom - 8) body.scrollTop += input.bottom - bounds.bottom + 8;
            else if (input.top < bounds.top + 8) body.scrollTop -= bounds.top + 8 - input.top;
        }
    }
    const observer = new ResizeObserver(layout);observer.observe(bubble);observer.observe(panel);
    window.addEventListener('resize',layout);window.visualViewport?.addEventListener('resize',layout);
    window.visualViewport?.addEventListener('scroll',layout);
    dialog.addEventListener('focusin', () => requestAnimationFrame(layout));
    dialog.addEventListener('focusout', () => requestAnimationFrame(layout));
    return {open(){ if(figure)dock.append(figure);layout(); },layout};
}
