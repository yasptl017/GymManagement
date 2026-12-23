document.addEventListener('submit', (event) => {
    if (event.target.matches('[data-center-delete]') && !window.confirm('Delete this record? This action cannot be undone.')) {
        event.preventDefault();
    }
});
