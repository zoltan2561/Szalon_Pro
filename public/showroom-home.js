(() => {
    const home = document.querySelector('[data-showroom-home]');
    const hero = home?.querySelector('.atelier-hero');
    const bookingBar = home?.querySelector('.mobile-booking-bar');
    if (!hero || !bookingBar) return;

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
