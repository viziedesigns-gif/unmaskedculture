// The same glass, gilding and folded notes render with or without motion.
const page = document.getElementById('jarPage');
if (page) {
    const svg = page.querySelector('.jar-art');
    const stack = svg.querySelector('#jarLetters');
    const flight = svg.querySelector('#jarFlight');
    const lid = svg.querySelector('#jarLid');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    // Fixed resting places keep existing notes still as a new one drops in.
    const places = [
        [219,281,-6], [157,269,17], [282,268,-18],
        [192,255,-24], [244,249,19], [158,228,-13],
        [283,220,24], [217,221,-6], [182,201,19],
        [259,192,-17], [154,184,-24], [291,173,15],
        [212,183,-13], [184,159,18], [253,150,23],
        [151,151,-30], [283,142,17], [215,135,-9]
    ];
    const initial = JSON.parse(page.dataset.entryTypes).reverse();
    let next = Number(page.dataset.entryCount) % places.length;

    function letter(type, index) {
        const [x,y,r] = places[index];
        const el = document.createElementNS(svg.namespaceURI, 'use');
        el.setAttribute('href', '#fold');
        el.setAttribute('transform', 'translate(' + x + ' ' + y + ') rotate(' + r + ')');
        el.dataset.paper = type;
        el.dataset.slot = index;
        return el;
    }
    initial.forEach((type,i) => {
        const slot = (next + places.length - initial.length + i) % places.length;
        stack.append(letter(type, slot));
    });

    // A temporary copy can travel outside the clipped stack and past the lid.
    async function move(el, direction) {
        el.style.visibility = '';
        if (motion.matches || !lid.animate) return;
        const [x,y,r] = places[Number(el.dataset.slot)];
        const copy = el.cloneNode();
        copy.removeAttribute('transform');
        flight.replaceChildren(copy);
        el.style.visibility = 'hidden';
        const timing = {duration: 760, direction, fill: 'both'};
        const top = lid.animate([
            {transform:'none'}, {transform:'translate(107px,-21px) rotate(17deg)', offset:.24},
            {transform:'translate(107px,-21px) rotate(17deg)', offset:.64}, {transform:'none'}
        ], timing);
        const resting = 'translate(' + x + 'px,' + y + 'px) rotate(' + r + 'deg)';
        const paper = copy.animate([
            {transform:'translate(198px,0) rotate(-27deg)', opacity:0},
            {transform:'translate(205px,32px) rotate(-15deg)', opacity:1, offset:.25, easing:'cubic-bezier(.4,0,.9,.55)'},
            {transform:'translate(220px,111px) rotate(5deg)', offset:.51, easing:'ease-in'},
            {transform:resting, offset:.83}, {transform:resting + ' translateY(-6px)', offset:.9},
            {transform:resting}
        ], timing);
        try {
            await Promise.all([top.finished, paper.finished]);
        } finally {
            top.cancel();
            paper.cancel();
            copy.remove();
            el.style.visibility = '';
        }
    }

    page.addEventListener('jar:empty', () => {
        stack.replaceChildren();
        next = 0;
    });
    page.addEventListener('jar:save', event => {
        const el = letter(event.detail.type, next);
        stack.querySelector('[data-slot="' + next + '"]')?.remove();
        stack.append(el);
        next = (next + 1) % places.length;
        event.detail.animation = move(el, 'normal');
    });

    let selected;
    page.addEventListener('jar:draw', event => {
        // The server chooses across the entire collection, including older
        // notes beyond the visible layer. Match the paper of the actual draw.
        selected = [...stack.children].reverse().find(el => el.dataset.paper === event.detail.type)
            || letter(event.detail.type, 0);
        event.detail.animation = move(selected, 'reverse').then(() => {
            if (selected) selected.style.visibility = 'hidden';
        });
    });
    page.addEventListener('jar:return', event => {
        if (selected) event.detail.animation = move(selected, 'normal').finally(() => { selected = null; });
    });
}
