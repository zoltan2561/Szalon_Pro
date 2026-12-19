(() => {
    const hub = document.querySelector('.showroom-hub[data-demo-hub]');
    if (!hub) return;

    const worlds = ['salon', 'barber', 'nails'];
    const nameInput = hub.querySelector('[data-name-input]');
    const cards = [...hub.querySelectorAll('[data-world-card]')];
    const demoLinks = document.querySelectorAll('[data-selected-demo]');
    const quickActions = hub.querySelector('.hub-quick-actions');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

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
        hub.querySelector(`[data-world-only="${world}"] [data-sample-name]`).textContent = name;
        hub.querySelector('[data-preview-title]').textContent = hub.dataset[`title${world[0].toUpperCase()}${world.slice(1)}`];
        nameInput.placeholder = hub.dataset[`placeholder${world[0].toUpperCase()}${world.slice(1)}`];
    };

    hub.querySelector('[data-preview-mode]').addEventListener('change', event => {
        const owner = event.target.value === 'owner';
        hub.querySelector('[data-owner-preview]').hidden = !owner;
        hub.querySelector('.hub-browser-page').hidden = owner;
    });
    const ownerMode = hub.querySelector('[name="preview-mode"][value="owner"]');
    const agenda = hub.querySelector('[data-owner-preview]');
    hub.querySelectorAll('[data-sample-time]').forEach(button => {
        button.disabled = false;
        button.addEventListener('click', () => {
            const time = button.dataset.sampleTime;
            button.parentElement.querySelectorAll('[data-sample-time]').forEach(slot => {
                slot.setAttribute('aria-pressed', String(slot === button));
            });
            agenda.querySelector(`[data-world-only="${hub.dataset.world}"] [data-agenda-time]`).textContent = time;
            ownerMode.checked = true;
            ownerMode.dispatchEvent(new Event('change', { bubbles: true }));
            agenda.focus({ preventScroll: true });
            agenda.scrollIntoView({ block: 'center', behavior: reducedMotion.matches ? 'instant' : 'smooth' });
        });
    });

    const selectWorld = (world) => {
        if (!worlds.includes(world)) return;
        hub.dataset.world = world;
        const destination = hub.querySelector(`[data-world-only="${world}"] [data-demo-open]`);
        demoLinks.forEach(link => {
            link.hidden = !destination;
            if (destination) link.href = destination.href;
        });
        hub.querySelectorAll('[data-world-picker] input').forEach((input) => { input.checked = input.value === world; });
        cards.forEach((card) => {
            const active = card.dataset.worldCard === world;
            if (active) card.setAttribute('data-active', '');
            else card.removeAttribute('data-active');
            card.querySelector('[data-card-select]').setAttribute('aria-expanded', String(active));
        });
        if (window.matchMedia('(max-width: 767px)').matches) {
            const container = cards[0].parentElement;
            const selected = cards[worlds.indexOf(world)];
            const left = selected.getBoundingClientRect().left - container.getBoundingClientRect().left
                + container.scrollLeft - (container.clientWidth - selected.clientWidth) / 2;
            container.scrollTo({ left, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
        }
        updateName();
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
    nameInput.addEventListener('input', updateName);
    selectWorld(hub.querySelector('input[name="hero-world"]:checked').value);

    if ('IntersectionObserver' in window) {
        const intro = hub.querySelector('.stage-copy');
        const pricing = hub.querySelector('#arak');
        const visibility = new IntersectionObserver(() => {
            quickActions.hidden = intro.getBoundingClientRect().bottom > 0
                || pricing.getBoundingClientRect().top <= window.innerHeight;
        });
        visibility.observe(intro);
        visibility.observe(pricing);
    }

    if ('IntersectionObserver' in window && !reducedMotion.matches) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: .08 });
        hub.querySelectorAll('[data-reveal], .hub-night-heading, .showroom-screens > article').forEach((element) => observer.observe(element));
        hub.classList.add('js-ready');
    }
})();
