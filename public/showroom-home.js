(() => {
    const home = document.querySelector('[data-showroom-home]');
    const hero = home?.querySelector('.atelier-hero');
    const bookingBar = home?.querySelector('.mobile-booking-bar');
    if (!hero || !bookingBar) return;

    if ('IntersectionObserver' in window && window.matchMedia('(min-width: 1024px) and (prefers-reduced-motion: no-preference)').matches) {
        const observer = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('entered-section');
                    observer.unobserve(entry.target);
                }
            }
        });
        home.querySelectorAll('.atelier-section > .atelier-inner').forEach(section => observer.observe(section));
    }

    const updateBookingBar = () => {
        bookingBar.classList.toggle('is-after-hero', hero.getBoundingClientRect().bottom <= 0);
    };

    const palette = hero.querySelector('.atelier-palette');
    if (palette) {
        const updateEffect = () => {
            const input = palette.querySelector('input:checked');
            if (!input) return;
            hero.dataset.effect = input.value;
            hero.querySelector('[data-effect-name]').textContent = input.labels[0].textContent.trim();
            const bookingPath = new URL(hero.querySelector('.atelier-action').href).pathname;
            home.querySelectorAll('a[href]').forEach(link => {
                const url = new URL(link.href);
                if (url.origin !== location.origin || url.pathname !== bookingPath) return;
                url.searchParams.set('effect', input.value);
                link.href = url.href;
            });
        };
        palette.addEventListener('change', updateEffect);
        updateEffect();
    }
    updateBookingBar();
    window.addEventListener('scroll', updateBookingBar, { passive: true });
    window.addEventListener('resize', updateBookingBar);
})();
