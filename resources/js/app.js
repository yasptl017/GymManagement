import './transformations';
import './fitness-center';
import './accounts';
import './app-settings';
import './site';
import './website';

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-attendance-report-type]')) {
        const entity = event.target.form.querySelector('[name="entity"]');
        if (entity) {
            entity.value = '';
        }
        event.target.form.requestSubmit();
    }
    if (event.target.matches('[data-attendance-period]') && event.target.value !== 'custom') {
        event.target.form.requestSubmit();
    }
    if (event.target.matches('[data-attendance-date]')) {
        const period = event.target.form.querySelector('[data-attendance-period]');
        if (period) {
            period.value = 'custom';
        }
    }
});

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

// Menus inside scrolling tables are positioned against the viewport so they are never clipped.
function positionFixedMenu(trigger, menu) {
    const rect = trigger.getBoundingClientRect();
    const menuHeight = menu.offsetHeight;
    const fitsBelow = rect.bottom + 8 + menuHeight <= window.innerHeight;

    menu.style.position = 'fixed';
    menu.style.left = `${Math.max(8, rect.right - menu.offsetWidth)}px`;
    menu.style.top = fitsBelow ? `${rect.bottom + 6}px` : `${Math.max(8, rect.top - menuHeight - 6)}px`;
}

window.addEventListener('scroll', () => closeAllDropdowns(), { passive: true });
window.addEventListener('resize', () => closeAllDropdowns());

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
        const item = submenuTrigger.closest('.sidebar-subgroup, .sidebar-item');

        // In collapsed mode top-level menus open on hover instead; nested groups still toggle.
        if (desktopQuery.matches && root.dataset.sidebar === 'collapsed' && item.matches('.sidebar-item')) {
            return;
        }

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

        if (willOpen && menu.hasAttribute('data-dropdown-fixed')) {
            positionFixedMenu(dropdownTrigger, menu);
        }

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

// Form helpers -------------------------------------------------------------

// data-show-if="checkboxName" or "fieldName=value": show the element only while the condition holds.
// Works for radio and checkbox groups ("categories[]=personal_training"); a leading "!" inverts it,
// and "fieldName=a|b" matches any of the listed values.
function syncConditionalFields() {
    document.querySelectorAll('[data-show-if]').forEach((element) => {
        const condition = element.dataset.showIf;
        const isNegated = condition.startsWith('!');
        const [name, expectedList] = condition.replace(/^!/, '').split('=');
        const expected = expectedList?.split('|');
        const fields = [...document.querySelectorAll(`[name="${name}"]`)];

        if (fields.length === 0) {
            return;
        }

        let isMatch;

        if (['checkbox', 'radio'].includes(fields[0].type)) {
            const checkedValues = fields.filter((field) => field.checked).map((field) => field.value);
            isMatch = expected === undefined ? checkedValues.length > 0 : checkedValues.some((value) => expected.includes(value));
        } else {
            isMatch = expected?.includes(fields[0].value) ?? false;
        }

        element.classList.toggle('hidden', isMatch === isNegated);
    });
}

// data-total-of="priceId,discountId": show what the customer pays, the discounted price when given.
function syncTotals() {
    document.querySelectorAll('[data-total-of]').forEach((output) => {
        const [price, discount] = output.dataset.totalOf.split(',').map((id) => document.getElementById(id)?.value ?? '');
        const total = discount !== '' ? discount : price;

        output.value = total === '' ? '' : Number(total).toFixed(2);
    });
}

document.addEventListener('input', syncTotals);
syncTotals();

// data-check-all="fieldName": a checkbox that ticks or clears every visible checkbox with that name.
document.addEventListener('change', (event) => {
    const checkAll = event.target.closest('[data-check-all]');

    if (checkAll) {
        document.querySelectorAll(`input[type="checkbox"][name="${checkAll.dataset.checkAll}"]`).forEach((checkbox) => {
            if (checkbox.closest('.hidden') === null) {
                checkbox.checked = checkAll.checked;
            }
        });
    }
});

// data-char-count="<field id>": shows how many characters the field holds out of its maxlength.
// With data-char-limit="160" it shows how many messages (credits) the text takes instead.
function syncCharCounts() {
    document.querySelectorAll('[data-char-count]').forEach((counter) => {
        const field = document.getElementById(counter.dataset.charCount);

        if (!field) {
            return;
        }

        const limit = Number(counter.dataset.charLimit);

        if (!limit) {
            counter.textContent = `${field.value.length} / ${field.maxLength}`;

            return;
        }

        const parts = Math.max(1, Math.ceil(field.value.length / limit));

        counter.textContent = `Characters: ${field.value.length} · ${parts} credit${parts === 1 ? '' : 's'} per recipient`
            + (parts > 1 ? ` (over ${limit} characters costs ${parts}x credits)` : '');
        counter.classList.toggle('text-amber-600', parts > 1);
    });
}

document.addEventListener('input', syncCharCounts);
syncCharCounts();

// data-fill-fields: a select whose chosen option's data-fill JSON ({fieldName: value}) is copied
// into the same form's fields.
document.addEventListener('change', (event) => {
    const select = event.target.closest('[data-fill-fields]');
    const fill = select?.selectedOptions[0]?.dataset.fill;

    if (!fill) {
        return;
    }

    Object.entries(JSON.parse(fill)).forEach(([name, value]) => {
        const field = select.form?.elements.namedItem(name);

        if (field) {
            field.value = value;
            field.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
});

// data-filter-rows="<container id>": a select that shows only the rows whose space-separated
// data-categories include the chosen value; an empty choice shows every row.
document.addEventListener('change', (event) => {
    const filter = event.target.closest('[data-filter-rows]');

    if (!filter) {
        return;
    }

    document.getElementById(filter.dataset.filterRows)?.querySelectorAll('[data-categories]').forEach((row) => {
        const categories = row.dataset.categories.split(' ');

        row.classList.toggle('hidden', filter.value !== '' && !categories.includes(filter.value));
    });
});

document.addEventListener('change', (event) => {
    syncConditionalFields();

    // data-fills="<textarea id>": a select that copies its chosen value into a text field.
    const filler = event.target.closest('[data-fills]');

    if (filler && filler.value !== '') {
        const target = document.getElementById(filler.dataset.fills);
        target.value = filler.value;
        target.focus();
        filler.value = '';
    }
});

syncConditionalFields();

document.addEventListener('input', (event) => {
    const field = event.target;

    if (field.matches('[data-digits-only]')) {
        field.value = field.value.replace(/\D/g, '');
    }

    if (field.matches('[data-letters-only]')) {
        field.value = field.value.replace(/[^\p{L}\s.'-]/gu, '');
    }

    if (field.matches('[data-mobile-check]')) {
        checkMobileNumber(field);
    }
});

// data-toggles="<element id>": show or hide a block, keeping the button label in sync.
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-toggles]');

    if (!toggle) {
        return;
    }

    const target = document.getElementById(toggle.dataset.toggles);
    const isHidden = target.classList.toggle('hidden');

    toggle.setAttribute('aria-expanded', String(!isHidden));
    toggle.querySelector('[data-toggle-label]').textContent = isHidden
        ? toggle.dataset.labelHidden
        : toggle.dataset.labelShown;
});

// Warn when a mobile number is already on file for this gym.
let mobileCheckController = null;

async function checkMobileNumber(field) {
    const alert = document.querySelector('[data-mobile-alert]');

    if (!alert) {
        return;
    }

    alert.classList.add('hidden');
    mobileCheckController?.abort();

    if (!/^\d{10}$/.test(field.value)) {
        return;
    }

    mobileCheckController = new AbortController();

    try {
        const url = new URL(field.dataset.mobileCheck, window.location.origin);
        url.searchParams.set('mobile', field.value);

        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            signal: mobileCheckController.signal,
        });

        if (!response.ok) {
            return;
        }

        const result = await response.json();

        if (result.exists) {
            alert.querySelector('[data-mobile-alert-name]').textContent = `${result.name} (${result.branch})`;
            alert.querySelector('[data-mobile-alert-link]').href = result.url;
            alert.classList.remove('hidden');
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            console.error(error);
        }
    }
}

// Dialogs -----------------------------------------------------------------

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');

    if (opener) {
        document.getElementById(opener.dataset.dialogOpen)?.showModal();

        return;
    }

    if (event.target.closest('[data-dialog-close]')) {
        event.target.closest('dialog')?.close();

        return;
    }

    // A click on the backdrop lands on the dialog element itself.
    if (event.target instanceof HTMLDialogElement) {
        event.target.close();
    }
});

document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => dialog.showModal());

// data-implies="<radio group name>": choosing this radio also picks "Yes" (value 1) in that group.
document.addEventListener('change', (event) => {
    const radio = event.target.closest('input[data-implies]');

    if (!radio?.checked) {
        return;
    }

    const implied = radio.form?.querySelector(`input[name="${CSS.escape(radio.dataset.implies)}"][value="1"]`);

    if (implied) {
        implied.checked = true;
    }
});

// Quick follow-up: point the shared dialog's form at the chosen enquiry.
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-follow-up-for]');

    if (!trigger) {
        return;
    }

    const dialog = document.getElementById('follow-up-dialog');

    if (!dialog) {
        return;
    }

    closeAllDropdowns();

    const form = dialog.querySelector('form');
    form.action = trigger.dataset.followUpFor;
    form.elements.followup_enquiry_id.value = trigger.dataset.followUpId;
    form.elements.followup_enquiry_name.value = trigger.dataset.followUpName;
    dialog.querySelector('[data-follow-up-title]').textContent = trigger.dataset.followUpName;

    dialog.showModal();
});

// List selection & bulk actions -------------------------------------------

function syncSelection() {
    const checked = document.querySelectorAll('[data-select-row]:checked').length;

    document.querySelectorAll('[data-selected-count]').forEach((element) => {
        element.textContent = checked;
    });

    document.querySelectorAll('[data-requires-selection]').forEach((button) => {
        button.disabled = checked === 0;
    });
}

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-select-all]')) {
        const table = event.target.closest('table');

        table.querySelectorAll('[data-select-row]').forEach((checkbox) => {
            checkbox.checked = event.target.checked;
        });
    }

    if (event.target.matches('[data-select-all], [data-select-row]')) {
        syncSelection();
    }

    // data-submit-unless="value": submit the form on change, unless that value was picked.
    const autoSubmit = event.target.closest('[data-submit-unless]');

    if (autoSubmit && autoSubmit.value !== autoSubmit.dataset.submitUnless) {
        autoSubmit.form.requestSubmit();
    }
});

document.addEventListener('click', async (event) => {
    const confirmable = event.target.closest('[data-confirm]');

    if (confirmable && !window.confirm(confirmable.dataset.confirm)) {
        event.preventDefault();

        return;
    }

    const copyButton = event.target.closest('[data-copy]');

    if (copyButton) {
        try {
            await navigator.clipboard.writeText(copyButton.dataset.copy);
            const label = copyButton.querySelector('[data-copy-label]') ?? copyButton;
            const original = label.textContent;
            label.textContent = 'Copied!';
            setTimeout(() => {
                label.textContent = original;
            }, 1500);
        } catch {
            window.prompt('Copy this code:', copyButton.dataset.copy);
        }
    }
});

// Chart tooltips ------------------------------------------------------------
// data-tip-value / data-tip-label on a chart mark: shown on hover and keyboard focus.

let chartTip = null;

function showChartTip(mark) {
    if (!chartTip) {
        chartTip = document.createElement('div');
        chartTip.setAttribute('role', 'tooltip');
        chartTip.className = 'pointer-events-none fixed z-50 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg';
        chartTip.append(document.createElement('strong'), document.createElement('span'));
        chartTip.firstChild.className = 'block text-sm font-semibold text-slate-900';
        chartTip.lastChild.className = 'block text-slate-500';
        document.body.append(chartTip);
    }

    chartTip.firstChild.textContent = mark.dataset.tipValue;
    chartTip.lastChild.textContent = mark.dataset.tipLabel ?? '';
    chartTip.hidden = false;

    const box = mark.getBoundingClientRect();
    const tip = chartTip.getBoundingClientRect();
    const left = Math.min(Math.max(8, box.left + box.width / 2 - tip.width / 2), window.innerWidth - tip.width - 8);

    chartTip.style.left = `${left}px`;
    chartTip.style.top = `${Math.max(8, box.top + 8)}px`;
}

function hideChartTip() {
    if (chartTip) {
        chartTip.hidden = true;
    }
}

['pointerover', 'focusin'].forEach((type) => {
    document.addEventListener(type, (event) => {
        const mark = event.target.closest?.('[data-tip-value]');

        if (mark) {
            showChartTip(mark);
        }
    });
});

['pointerout', 'focusout'].forEach((type) => {
    document.addEventListener(type, (event) => {
        if (event.target.closest?.('[data-tip-value]') && !event.relatedTarget?.closest?.('[data-tip-value]')) {
            hideChartTip();
        }
    });
});

window.addEventListener('scroll', hideChartTip, { passive: true });

// WhatsApp composer -----------------------------------------------------------
// One client, or the selected rows. Without a linked number only one client can be messaged (in WhatsApp itself).

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-whatsapp-open]');
    const dialog = document.getElementById('whatsapp-dialog');

    if (opener && dialog) {
        const form = dialog.querySelector('form');
        const selected = document.querySelectorAll('[data-select-row]:checked').length;
        const [singular, plural] = (opener.dataset.whatsappNoun ?? 'enquiry,enquiries').split(',');
        const single = Boolean(opener.dataset.whatsappId);
        const linked = form.dataset.whatsappLinked === '1';
        const notice = dialog.querySelector('[data-whatsapp-notice]');

        form.elements.enquiry_id.value = opener.dataset.whatsappId ?? '';
        dialog.querySelector('[data-whatsapp-recipients]').textContent = opener.dataset.whatsappName
            ?? `${selected} selected ${selected === 1 ? singular : plural}`;
        form.target = !linked && (single || selected === 1) ? '_blank' : '';
        dialog.querySelector('[data-whatsapp-send]').disabled = !linked && !single && selected !== 1;

        if (notice) {
            notice.hidden = linked || single || selected === 1;
        }

        closeAllDropdowns();
        dialog.showModal();
    }
});

// Composer forms for the selected rows -----------------------------------------
// [data-selection-form] sends the checked [data-select-row] values as ids[] unless it names one enquiry_id.
// Rows send their data-client-id when they have one; [data-selection-form="rows"] sends the row values instead.

document.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-selection-form]');

    if (!form) {
        return;
    }

    form.querySelectorAll('input[data-selection-id]').forEach((input) => input.remove());

    if (form.elements.enquiry_id?.value) {
        return;
    }

    const ids = new Set([...document.querySelectorAll('[data-select-row]:checked')].map((box) => (form.dataset.selectionForm === 'rows' ? box.value : box.dataset.clientId ?? box.value)));

    ids.forEach((id) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ids[]';
        input.value = id;
        input.dataset.selectionId = '';
        form.append(input);
    });
});

// Code lookup popup -----------------------------------------------------------
// [data-lookup="<url>"] opens #lookup-dialog and loads the url's HTML results, searching as you type.

let lookupRequest = null;
let lookupTimer = null;

async function loadLookup(dialog) {
    lookupRequest?.abort();
    lookupRequest = new AbortController();

    const url = new URL(dialog.dataset.url, window.location.origin);
    const search = dialog.querySelector('[data-lookup-search]').value.trim();
    const results = dialog.querySelector('[data-lookup-results]');

    if (search !== '') {
        url.searchParams.set('search', search);
    }

    results.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(url, {
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            signal: lookupRequest.signal,
        });

        if (!response.ok) {
            throw new Error(`Lookup failed with ${response.status}`);
        }

        // Server-rendered Blade fragment from this app, with all values escaped.
        results.innerHTML = await response.text();
    } catch (error) {
        if (error.name === 'AbortError') {
            return;
        }

        results.textContent = 'Could not load the list. Please try again.';
    } finally {
        results.removeAttribute('aria-busy');
    }
}

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-lookup]');
    const dialog = document.getElementById('lookup-dialog');

    if (!opener || !dialog) {
        return;
    }

    const search = dialog.querySelector('[data-lookup-search]');

    dialog.dataset.url = opener.dataset.lookup;
    dialog.querySelector('[data-lookup-title]').textContent = opener.dataset.lookupTitle;
    dialog.querySelector('[data-lookup-page]').href = opener.dataset.lookupPage;
    dialog.querySelector('[data-lookup-results]').textContent = 'Loading...';
    search.value = '';

    dialog.showModal();
    search.focus();
    loadLookup(dialog);
});

document.addEventListener('input', (event) => {
    if (!event.target.matches('[data-lookup-search]')) {
        return;
    }

    clearTimeout(lookupTimer);
    lookupTimer = setTimeout(() => loadLookup(event.target.closest('dialog')), 250);
});

// "Same as ..." checkboxes: data-copy-fields maps a target field name to a source element id,
// data-copy-values maps a target field name to a fixed value. Ticking the box copies them once.
document.addEventListener('change', (event) => {
    const checkbox = event.target.closest('input[data-copy-fields], input[data-copy-values]');

    if (!checkbox?.checked) {
        return;
    }

    const setValue = (name, value) => {
        const target = checkbox.form?.querySelector(`[name="${CSS.escape(name)}"]`);

        if (target) {
            target.value = value ?? '';
        }
    };

    Object.entries(JSON.parse(checkbox.dataset.copyFields ?? '{}')).forEach(([name, sourceId]) => {
        setValue(name, document.getElementById(sourceId)?.value);
    });
    Object.entries(JSON.parse(checkbox.dataset.copyValues ?? '{}')).forEach(([name, value]) => setValue(name, value));
});

// A link ending in #dialog-id (e.g. from the member profile's Membership Actions) opens that dialog.
if (window.location.hash.length > 1) {
    const target = document.getElementById(decodeURIComponent(window.location.hash.slice(1)));

    if (target instanceof HTMLDialogElement) {
        target.showModal();
    }
}

// Webcam photo ---------------------------------------------------------------

// [data-webcam]: open the camera, capture a frame and put it in the form's file input as a JPEG.
document.querySelectorAll('[data-webcam]').forEach((form) => {
    const video = form.querySelector('[data-webcam-video]');
    const canvas = form.querySelector('[data-webcam-canvas]');
    const input = form.querySelector('[data-webcam-input]');
    const openButton = form.querySelector('[data-webcam-open]');
    const captureButton = form.querySelector('[data-webcam-capture]');
    const error = form.querySelector('[data-webcam-error]');
    let stream = null;

    const stop = () => {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.classList.add('hidden');
        captureButton.classList.add('hidden');
    };

    openButton.addEventListener('click', async () => {
        error.classList.add('hidden');

        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = stream;
            video.classList.remove('hidden');
            canvas.classList.add('hidden');
            captureButton.classList.remove('hidden');
        } catch {
            error.classList.remove('hidden');
        }
    });

    captureButton.addEventListener('click', () => {
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        canvas.toBlob((blob) => {
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'webcam.jpg', { type: 'image/jpeg' }));
            input.files = transfer.files;
            canvas.classList.remove('hidden');
            stop();
        }, 'image/jpeg', 0.9);
    });

    form.closest('dialog')?.addEventListener('close', stop);
});

// data-refresh-image="<seconds>": reload an image (a WhatsApp QR code that renews itself) every few seconds.
document.querySelectorAll('img[data-refresh-image]').forEach((image) => {
    const source = image.src;

    setInterval(() => {
        const url = new URL(source, window.location.origin);
        url.searchParams.set('t', Date.now());
        image.src = url.toString();
    }, Number(image.dataset.refreshImage) * 1000);
});

// data-auto-reload="<seconds>": reload the page every few seconds (e.g. while a WhatsApp pairing code is on its way),
// but never while someone is typing in a form on it.
document.querySelectorAll('[data-auto-reload]').forEach((element) => {
    const seconds = Number(element.dataset.autoReload) * 1000;
    const reloadWhenIdle = () => {
        const isTyping = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);

        if (isTyping) {
            setTimeout(reloadWhenIdle, seconds);

            return;
        }

        window.location.reload();
    };

    setTimeout(reloadWhenIdle, seconds);
});
