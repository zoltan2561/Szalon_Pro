document.querySelector('[data-launch-copy]')?.addEventListener('click', async (event) => {
    const button = event.currentTarget;
    const input = document.getElementById('launch-link');
    const status = document.querySelector('[data-copy-status]');
    try {
        await navigator.clipboard.writeText(input.value);
        status.textContent = button.dataset.success;
    } catch {
        input.focus();
        input.select();
        status.textContent = button.dataset.manual;
    }
});
