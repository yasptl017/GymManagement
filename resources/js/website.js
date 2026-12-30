// Public website: mobile menu.
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-website-menu-toggle]');
    if (toggle) {
        const menu = document.querySelector('[data-website-menu]');
        const open = menu.hasAttribute('hidden');
        menu.toggleAttribute('hidden', !open);
        toggle.setAttribute('aria-expanded', String(open));

        return;
    }
    if (event.target.closest('[data-website-menu] a')) {
        document.querySelector('[data-website-menu]')?.setAttribute('hidden', '');
        document.querySelector('[data-website-menu-toggle]')?.setAttribute('aria-expanded', 'false');
    }
});

// Admin website editor: add and remove repeated items (features, FAQs, testimonials...).
document.addEventListener('click', (event) => {
    const add = event.target.closest('[data-repeater-add]');
    if (add) {
        const repeater = add.closest('[data-repeater]');
        const list = repeater.querySelector('[data-repeater-list]');
        const max = Number(repeater.dataset.max || 0);
        if (max && list.children.length >= max) {
            return;
        }
        const index = Number(repeater.dataset.next || list.children.length);
        repeater.dataset.next = String(index + 1);
        const html = repeater.querySelector('template').innerHTML.replaceAll('__INDEX__', String(index));
        list.insertAdjacentHTML('beforeend', html);
        list.lastElementChild?.querySelector('input, textarea, select')?.focus();

        return;
    }
    const remove = event.target.closest('[data-repeater-remove]');
    if (remove) {
        remove.closest('[data-repeater-item]')?.remove();

        return;
    }
    const move = event.target.closest('[data-repeater-move]');
    if (move) {
        const item = move.closest('[data-repeater-item]');
        if (move.dataset.repeaterMove === 'up' && item.previousElementSibling) {
            item.parentElement.insertBefore(item, item.previousElementSibling);
        }
        if (move.dataset.repeaterMove === 'down' && item.nextElementSibling) {
            item.parentElement.insertBefore(item.nextElementSibling, item);
        }
    }
});
