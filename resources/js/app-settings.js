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
