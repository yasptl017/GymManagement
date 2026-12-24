document.addEventListener('change', (event) => {
    if (event.target.matches('[data-app-icon]')) {
        const preview = event.target.closest('form').querySelector('[data-app-icon-preview]');
        const icon = event.target.value;
        if (preview) {
            preview.classList.toggle('hidden', !icon);
            if (icon) {
                preview.src = preview.dataset.iconBase + '/' + encodeURIComponent(icon);
            }
        }
    }
    if (event.target.matches('[data-app-image]')) {
        const preview = document.getElementById('app-image-preview');
        const file = event.target.files?.[0];
        if (!preview || !file || !file.type.startsWith('image/')) {
            return;
        }
        if (preview.dataset.objectUrl) {
            URL.revokeObjectURL(preview.dataset.objectUrl);
        }
        const url = URL.createObjectURL(file);
        preview.dataset.objectUrl = url;
        preview.src = url;
        preview.classList.remove('hidden');
    }
});

/**
 * Page Settings of the Self Service QR page: add rows and move them up or down.
 */
document.querySelectorAll('[data-web-links]').forEach((form) => {
    const rows = form.querySelector('[data-web-link-rows]');
    const template = form.querySelector('[data-web-link-template]');
    let next = rows.children.length;

    form.querySelector('[data-web-link-add]')?.addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__INDEX__', `new${next++}`);
        rows.insertAdjacentHTML('beforeend', html);
        rows.lastElementChild?.querySelector('input[type="text"]')?.focus();
    });

    rows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-web-link-move]');
        const row = button?.closest('[data-web-link-row]');

        if (!row) {
            return;
        }

        if (button.dataset.webLinkMove === 'up' && row.previousElementSibling) {
            row.parentElement.insertBefore(row, row.previousElementSibling);
        } else if (button.dataset.webLinkMove === 'down' && row.nextElementSibling) {
            row.parentElement.insertBefore(row.nextElementSibling, row);
        }

        button.focus();
    });
});
