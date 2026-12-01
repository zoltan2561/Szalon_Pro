(() => {
    const hub = document.querySelector('.showroom-hub[data-demo-hub]');
    if (!hub) return;

    const worlds = ['salon', 'barber', 'nails'];
    const nameInput = hub.querySelector('[data-name-input]');
    const cards = [...hub.querySelectorAll('[data-world-card]')];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let interacted = false;

    const slug = (value) => value.toLocaleLowerCase('hu-HU')
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd').replace(/ł/g, 'l')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
        .slice(0, 24).replace(/-$/g, '');

    const updateName = () => {
        const world = hub.dataset.world;
        const name = nameInput.value.trim() || hub.dataset[`default${world[0].toUpperCase()}${world.slice(1)}`];
        const address = slug(name) || 'szalonod';
        const initials = name.split(/\s+/u).map((part) => part[0] || '').slice(0, 2).join('').toLocaleUpperCase();
        hub.querySelectorAll('[data-preview-slug]').forEach((element) => { element.textContent = address; });
        hub.querySelectorAll('[data-preview-monogram]').forEach((element) => { element.textContent = initials; });
        hub.querySelector('[data-preview-name]').textContent = name;
        hub.querySelector('[data-owner-name]').textContent = name;
        hub.querySelector('[data-preview-title]').textContent = hub.dataset[`title${world[0].toUpperCase()}${world.slice(1)}`];
        nameInput.placeholder = hub.dataset[`placeholder${world[0].toUpperCase()}${world.slice(1)}`];
    };

    hub.querySelector('[data-preview-mode]').addEventListener('change', event => {
        const owner = event.target.value === 'owner';
        hub.querySelector('[data-owner-preview]').hidden = !owner;
        hub.querySelector('.hub-browser-page').hidden = owner;
    });
    const selectWorld = (world, userAction = true) => {
        if (!worlds.includes(world)) return;
        hub.dataset.world = world;
        hub.querySelectorAll(`[data-world-only="${world}"]`).forEach(element => {
            if (element.dataset.src) element.src = element.dataset.src;
            if (element.dataset.bgSrc) element.style.backgroundImage = `url("${element.dataset.bgSrc}")`;
        });
        hub.querySelectorAll('[data-world-picker] input').forEach((input) => { input.checked = input.value === world; });
        cards.forEach((card) => {
            const active = card.dataset.worldCard === world;
            if (active) card.setAttribute('data-active', '');
            else card.removeAttribute('data-active');
            card.querySelector('[data-card-select]').setAttribute('aria-expanded', String(active));
        });
        if (userAction && window.matchMedia('(max-width: 767px)').matches) {
            const container = cards[0].parentElement;
            const selected = cards[worlds.indexOf(world)];
            const left = selected.getBoundingClientRect().left - container.getBoundingClientRect().left
                + container.scrollLeft - (container.clientWidth - selected.clientWidth) / 2;
            container.scrollTo({ left, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
        }
        updateName();
        if (userAction) interacted = true;
    };

    hub.querySelectorAll('[data-world-picker] input').forEach((input) => {
        input.addEventListener('change', () => selectWorld(input.value));
    });
    cards.forEach((card, index) => {
        const button = card.querySelector('[data-card-select]');
        button.addEventListener('click', () => selectWorld(card.dataset.worldCard));
        button.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
            event.preventDefault();
            const next = (index + (event.key === 'ArrowRight' ? 1 : worlds.length - 1)) % worlds.length;
            cards[next].querySelector('[data-card-select]').focus();
            selectWorld(worlds[next]);
        });
    });
    nameInput.addEventListener('input', () => { interacted = true; updateName(); });
    hub.addEventListener('pointerdown', () => { interacted = true; }, { once: true });
    hub.addEventListener('focusin', () => { interacted = true; }, { once: true });
    updateName();

    window.addEventListener('load', () => {
        const loadSecondary = () => {
            hub.querySelectorAll('img[data-src]').forEach((img) => { img.src = img.dataset.src; img.removeAttribute('data-src'); });
            hub.querySelectorAll('[data-bg-src]').forEach((element) => { element.style.backgroundImage = `url("${element.dataset.bgSrc}")`; element.removeAttribute('data-bg-src'); });
        };
        if ('requestIdleCallback' in window) window.requestIdleCallback(loadSecondary);
        else window.setTimeout(loadSecondary, 1000);
    }, { once: true });

    if ('IntersectionObserver' in window && !reducedMotion.matches) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: .08 });
        hub.querySelectorAll('[data-reveal]').forEach((element) => observer.observe(element));
        hub.classList.add('js-ready');
    }
    window.setInterval(() => {
        if (interacted || reducedMotion.matches || document.hidden || hub.matches(':hover') || hub.contains(document.activeElement)) return;
        selectWorld(worlds[(worlds.indexOf(hub.dataset.world) + 1) % worlds.length], false);
    }, 7000);
})();
