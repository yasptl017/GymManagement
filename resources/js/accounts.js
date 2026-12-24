const updateExpense = (form) => {
    const principal = Number(form.elements.principal?.value || 0);
    const tax = Number(form.elements.tax?.value || 0);
    const total = form.querySelector('[data-expense-total]');
    if (total) total.value = ((Math.round(principal * 100) + Math.round(tax * 100)) / 100).toFixed(2);
    const branch = form.querySelector('[data-expense-branch]')?.value;
    const vendors = form.querySelector('[data-expense-vendor]');
    if (vendors) {
        for (const option of vendors.options) {
            option.hidden = Boolean(option.value && option.dataset.branch !== branch);
            option.disabled = option.hidden;
        }
        if (vendors.selectedOptions[0]?.disabled) vendors.value = '';
    }
};
document.querySelectorAll('[data-expense-form]').forEach(updateExpense);
document.addEventListener('input', (event) => {
    const form = event.target.closest('[data-expense-form]');
    if (form) updateExpense(form);
});
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-accounts-print]')) window.print();
});

// Typing a date range on a register switches its period to Custom, so the preset does not override it.
document.addEventListener('change', (event) => {
    if (!event.target.matches('input[name="from"], input[name="to"]')) {
        return;
    }
    const period = event.target.form?.querySelector('select[name="period"]');
    if (period) {
        period.value = 'Custom';
    }
});
