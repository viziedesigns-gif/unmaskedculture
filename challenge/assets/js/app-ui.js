/* Small enhancements; navigation and forms continue to work without JavaScript. */
(() => {
    document.documentElement.classList.toggle('native-app', window.Capacitor?.isNativePlatform?.() === true);
    document.querySelectorAll('.bottom-nav a.active').forEach(link => link.setAttribute('aria-current', 'page'));

})();
/* Animate completed tasks into a stable group at the bottom. */
(() => {
    const list = document.querySelector('.checklist');
    if (!list) return;
    const original = new Map([...list.children].map((item, index) => [item, index]));
    const completed = new Set([...list.children].filter(item => item.classList.contains('completed')));
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    new MutationObserver(() => {
        const items = [...list.children];
        const changed = items.filter(item => completed.has(item) !== item.classList.contains('completed'));
        if (!changed.length) return;
        const before = new Map(items.map(item => [item, item.getBoundingClientRect()]));
        items.sort((a, b) => Number(a.classList.contains('completed')) - Number(b.classList.contains('completed')) || original.get(a) - original.get(b));
        const focused = document.activeElement;
        items.forEach(item => list.appendChild(item));
        if (focused instanceof HTMLElement && list.contains(focused) && document.activeElement !== focused) {
            focused.focus({preventScroll: true});
        }
        for (const item of items) {
            const done = item.classList.contains('completed');
            if (done) completed.add(item); else completed.delete(item);
            if (reduced.matches || !item.animate) continue;
            const offset = before.get(item).top - item.getBoundingClientRect().top;
            if (offset) item.animate([{transform: `translateY(${offset}px)`}, {transform: 'translateY(0)'}], {duration: 440, easing: 'cubic-bezier(.2,.8,.2,1)'});
            if (changed.includes(item) && done) item.querySelector('.item-check')?.animate([{transform: 'scale(1)'}, {transform: 'scale(1.35)'}, {transform: 'scale(1)'}], {duration: 400});
        }
    }).observe(list, {subtree: true, attributes: true, attributeFilter: ['class']});
})();
