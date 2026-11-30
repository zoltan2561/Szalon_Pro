(() => {
    const home = document.querySelector('[data-showroom-home]');
    const hero = home?.querySelector('.atelier-hero');
    const bookingBar = home?.querySelector('.mobile-booking-bar');
    if (!hero || !bookingBar) return;

    const updateBookingBar = () => {
        bookingBar.classList.toggle('is-after-hero', hero.getBoundingClientRect().bottom <= 0);
    };

    updateBookingBar();
    window.addEventListener('scroll', updateBookingBar, { passive: true });
    window.addEventListener('resize', updateBookingBar);
})();
