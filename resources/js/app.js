const root = document.documentElement;
const desktopQuery = window.matchMedia('(min-width: 64rem)');
const SIDEBAR_STORAGE_KEY = 'admin.sidebar';

function setMobileSidebar(isOpen) {
    if (isOpen) {
        root.dataset.mobileSidebar = 'open';
    } else {
        delete root.dataset.mobileSidebar;
    }

    document.body.classList.toggle('overflow-hidden', isOpen && !desktopQuery.matches);
}

function toggleSidebar() {
    if (!desktopQuery.matches) {
        setMobileSidebar(root.dataset.mobileSidebar !== 'open');

        return;
    }

    const isCollapsed = root.dataset.sidebar === 'collapsed';

    if (isCollapsed) {
        delete root.dataset.sidebar;
    } else {
        root.dataset.sidebar = 'collapsed';
    }

    localStorage.setItem(SIDEBAR_STORAGE_KEY, isCollapsed ? 'expanded' : 'collapsed');
}

function closeAllDropdowns(except = null) {
    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        if (dropdown === except) {
            return;
        }

        dropdown.querySelector('[data-dropdown-menu]')?.classList.add('hidden');
        dropdown.querySelector('[data-dropdown-trigger]')?.setAttribute('aria-expanded', 'false');
    });
}

document.addEventListener('click', (event) => {
    const target = event.target;

    if (target.closest('[data-sidebar-toggle]')) {
        toggleSidebar();

        return;
    }

    if (target.closest('[data-sidebar-close]')) {
        setMobileSidebar(false);

        return;
    }

    const submenuTrigger = target.closest('[data-submenu-trigger]');

    if (submenuTrigger) {
        // In collapsed mode the submenu opens on hover instead.
        if (desktopQuery.matches && root.dataset.sidebar === 'collapsed') {
            return;
        }

        const item = submenuTrigger.closest('.sidebar-item');
        const isOpen = item.toggleAttribute('data-open');
        submenuTrigger.setAttribute('aria-expanded', String(isOpen));

        return;
    }

    const dropdownTrigger = target.closest('[data-dropdown-trigger]');

    if (dropdownTrigger) {
        const dropdown = dropdownTrigger.closest('[data-dropdown]');
        const menu = dropdown.querySelector('[data-dropdown-menu]');
        const willOpen = menu.classList.contains('hidden');

        closeAllDropdowns(dropdown);
        menu.classList.toggle('hidden', !willOpen);
        dropdownTrigger.setAttribute('aria-expanded', String(willOpen));

        return;
    }

    const passwordToggle = target.closest('[data-password-toggle]');

    if (passwordToggle) {
        const input = document.getElementById(passwordToggle.dataset.passwordToggle);
        const isVisible = input.type === 'password';

        input.type = isVisible ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(isVisible));
        passwordToggle.querySelector('.sr-only').textContent = isVisible ? 'Hide password' : 'Show password';

        return;
    }

    if (target.closest('[data-mobile-search-toggle]')) {
        const panel = document.querySelector('[data-mobile-search]');
        panel.classList.toggle('hidden');
        panel.querySelector('input')?.focus();

        return;
    }

    if (!target.closest('[data-dropdown-menu]')) {
        closeAllDropdowns();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeAllDropdowns();
        setMobileSidebar(false);
    }

    const isTyping = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);

    if ((event.key === 'k' && (event.ctrlKey || event.metaKey)) || (event.key === '/' && !isTyping)) {
        const search = document.querySelector('[data-global-search]');

        if (search) {
            event.preventDefault();
            search.focus();
        }
    }
});

desktopQuery.addEventListener('change', () => setMobileSidebar(false));

// A checkbox with data-disables="<input id>" disables that input while ticked.
document.addEventListener('change', (event) => {
    const checkbox = event.target.closest('[data-disables]');

    if (!checkbox) {
        return;
    }

    const input = document.getElementById(checkbox.dataset.disables);
    input.disabled = checkbox.checked;
    input.required = !checkbox.checked;

    if (checkbox.checked) {
        input.value = '';
    }
});
