document.querySelectorAll('[data-transformation-form]').forEach((form) => {
    const branch = form.querySelector('[data-transformation-branch]');
    const trainer = form.querySelector('[data-transformation-trainer]');
    const file = form.querySelector('[data-transformation-image]');
    const preview = form.querySelector('[data-transformation-preview]');
    const originalSource = preview.getAttribute('src');
    let previewUrl;

    function filterTrainers() {
        [...trainer.options].forEach((option) => {
            if (!option.value) return;

            option.hidden = Boolean(branch.value) && option.dataset.branch !== branch.value;
            option.disabled = option.hidden;
            if (option.hidden && option.selected) trainer.value = '';
        });
    }

    branch.addEventListener('change', filterTrainers);
    filterTrainers();

    file.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;

        const image = file.files[0];
        if (image && ['image/jpeg', 'image/png'].includes(image.type)) {
            previewUrl = URL.createObjectURL(image);
            preview.src = previewUrl;
            preview.hidden = false;
        } else if (originalSource) {
            preview.src = originalSource;
            preview.hidden = false;
        } else {
            preview.removeAttribute('src');
            preview.hidden = true;
        }
    });
});
