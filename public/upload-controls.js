document.querySelectorAll('.admin-settings input[type="file"]').forEach(input => {
    const copy = JSON.parse(document.body.dataset.workspaceText);
    const label = input.closest('label');
    if (!label) return;
    const fieldName = label.textContent.trim().replace(/\s+/g, ' ');
    const control = document.createElement('span');
    control.className = 'upload-control';
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'button secondary small';
    button.textContent = input.multiple ? copy.select_images : copy.select_image;
    button.setAttribute('aria-label', `${fieldName}: ${button.textContent.toLowerCase()}`);
    const status = document.createElement('span');
    status.className = 'upload-control-status';
    status.setAttribute('aria-live', 'polite');
    status.textContent = copy.no_image;
    control.append(button, status);
    input.before(control);
    input.classList.add('upload-control-native');
    input.setAttribute('aria-hidden', 'true');
    input.tabIndex = -1;
    button.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
        const files = Array.from(input.files || []);
        status.textContent = files.length ? files.map(file => file.name).join(', ') : copy.no_image;
    });
});
