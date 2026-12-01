document.addEventListener('click', async event => {
    const button = event.target.closest('[data-launch-copy]');
    if (!button) return;
    const input = document.getElementById('launch-link');
    const status = document.querySelector('[data-copy-status]');
    input.value = button.dataset.url || input.defaultValue;
    try {
        await navigator.clipboard.writeText(input.value);
        status.textContent = button.dataset.success;
    } catch {
        input.focus();
        input.select();
        status.textContent = button.dataset.manual;
    }
});
