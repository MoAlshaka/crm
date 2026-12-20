import './bootstrap';

import './jquery-global';
import $ from 'jquery';
import select2 from 'select2/dist/js/select2.min.js';
import 'select2/dist/css/select2.min.css';

// Select2 ships as UMD: through a bundler it exports a factory that has to be
// called with (window, jQuery) before $.fn.select2 exists.
if (! $.fn.select2 && typeof select2 === 'function') {
    select2(window, $);
}

/*
|--------------------------------------------------------------------------
| Select2 on every select, kept alive across Livewire renders
|--------------------------------------------------------------------------
| The native selects stay in the markup (so Livewire's wire:model keeps
| working); Select2 only styles them and adds search. Any change is pushed
| back to Livewire as a native `change` event, because Select2 triggers a
| jQuery event that Livewire's addEventListener listeners never see.
*/
const SELECTOR = 'select.input, select[data-select2]';

// Option/value signature per element. A WeakMap survives the attribute
// stripping that Livewire's morph does, unlike a data-* attribute.
const signatures = new WeakMap();

function isRtl() {
    return document.documentElement.getAttribute('dir') === 'rtl';
}

function signature(el) {
    return [el.options.length, el.value, el.innerHTML.length, el.disabled ? 1 : 0].join('|');
}

function containerOf(el) {
    const next = el.nextElementSibling;

    return next && next.classList && next.classList.contains('select2-container') ? next : null;
}

function isEnhanced(el) {
    // Select2 marks the native select with this class while it is enhanced and
    // removes it on destroy. Its instance lives in Select2's own cache, which
    // can disagree with jQuery's data store after a Livewire morph, so the
    // class is the reliable check (calling a method on a stale instance logs
    // "The select2('destroy') method was called on an element that is not
    // using Select2").
    return $(el).hasClass('select2-hidden-accessible');
}

function initSelect(el) {
    const $el = $(el);

    if (isEnhanced(el) && containerOf(el)) {
        return;
    }

    const searchable = el.dataset.search !== 'off' && el.options.length > 5;

    const options = {
        // Width comes from CSS: Select2 writes width:100% on the container and
        // never a pixel value measured at init time.
        width: '100%',
        dir: isRtl() ? 'rtl' : 'ltr',
        allowClear: el.dataset.allowClear === '1',
        minimumResultsForSearch: searchable ? 0 : Infinity,
        selectionCssClass: 'crm-select2-selection',
        dropdownCssClass: 'crm-select2-dropdown',
    };

    if (el.dataset.placeholder) {
        options.placeholder = el.dataset.placeholder;
    }

    $el.select2(options);

    signatures.set(el, signature(el));

    $el.trigger('change.select2');

    $el.on('select2:select select2:unselect select2:clear', () => {
        el.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

function dropContainers(el) {
    let sibling = el.nextElementSibling;

    while (sibling && sibling.classList && sibling.classList.contains('select2-container')) {
        const next = sibling.nextElementSibling;
        sibling.remove();
        sibling = next;
    }
}

function rebuild(el) {
    const $el = $(el);
    const value = el.value;

    dropContainers(el);

    if (isEnhanced(el)) {
        try {
            $el.select2('destroy');
        } catch (error) {
            // Stale instance; just drop it.
        }
    }

    $el.removeClass('select2-hidden-accessible');
    $el.removeData('select2');

    initSelect(el);

    if (value !== '' && el.value !== value) {
        $el.val(value);
    }

    $el.trigger('change.select2');
    signatures.set(el, signature(el));
}

function refreshAll(root = document) {
    if (!window.jQuery || !window.jQuery.fn.select2) {
        return;
    }

    root.querySelectorAll(SELECTOR).forEach((el) => {
        const ready = isEnhanced(el) && containerOf(el);

        // Idempotent: a second pass over an unchanged select does nothing,
        // so it cannot produce a different size than the first pass.
        if (ready && signatures.get(el) === signature(el)) {
            return;
        }

        rebuild(el);
    });

    document.querySelectorAll('.select2-container').forEach((container) => {
        const previous = container.previousElementSibling;

        if (!previous || previous.tagName !== 'SELECT' || !previous.isConnected) {
            container.remove();
        }
    });
}

document.addEventListener('livewire:init', () => {
    refreshAll();

    window.Livewire.hook('morphed', () => refreshAll());
});

document.addEventListener('livewire:navigated', () => refreshAll());

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => refreshAll());
} else {
    refreshAll();
}

/*
|--------------------------------------------------------------------------
| Processing state for every action
|--------------------------------------------------------------------------
| A click on a Livewire action, or a plain form submit, disables the control,
| shows a spinner and swaps its label for "جارٍ..." / "Processing..." until the
| request comes back. Without it a slow request looks like a dead button and
| invites a double submit.
*/
const LOADING_CLASS = 'is-loading';
let lastTrigger = null;
let lastTriggerAt = 0;

function processingLabel(el) {
    return (el && el.dataset.loadingLabel)
        || document.documentElement.dataset.processingLabel
        || '…';
}

function markLoading(el) {
    if (!el || !el.isConnected || el.dataset.loadingOrigin === '1') {
        return;
    }

    el.dataset.loadingOrigin = '1';
    el.dataset.originalHtml = el.innerHTML;
    el.dataset.originalValue = el.value ?? '';
    el.dataset.originalDisabled = el.disabled ? '1' : '0';
    el.classList.add(LOADING_CLASS);
    el.setAttribute('aria-busy', 'true');

    if (el.tagName === 'INPUT') {
        el.value = processingLabel(el);
    } else {
        const spinner = document.createElement('span');
        spinner.className = 'btn-spinner';
        spinner.setAttribute('aria-hidden', 'true');

        const text = document.createElement('span');
        text.textContent = processingLabel(el);

        el.replaceChildren(spinner, text);
    }

    try {
        el.disabled = true;
    } catch (error) {
        // Links and spans have no disabled property; the class is enough.
    }
}

function clearLoading() {
    document.querySelectorAll('[data-loading-origin]').forEach((el) => {
        if (el.dataset.originalHtml !== undefined && el.tagName !== 'INPUT') {
            el.innerHTML = el.dataset.originalHtml;
        }

        if (el.tagName === 'INPUT' && el.dataset.originalValue !== undefined) {
            el.value = el.dataset.originalValue;
        }

        el.disabled = el.dataset.originalDisabled === '1';
        el.classList.remove(LOADING_CLASS);
        el.removeAttribute('aria-busy');
        delete el.dataset.loadingOrigin;
        delete el.dataset.originalHtml;
        delete el.dataset.originalValue;
        delete el.dataset.originalDisabled;
    });
}

document.addEventListener('pointerdown', (event) => {
    const el = event.target.closest('button, [wire\\:click], input[type=submit], a[role=button]');

    if (el) {
        lastTrigger = el;
        lastTriggerAt = Date.now();
    }
}, true);

// Plain form posts (login, logout) never reach Livewire, so mark them here.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    markLoading(form.querySelector('[type=submit], button:not([type=button])'));
}, true);

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed, fail }) => {
        const recent = Date.now() - lastTriggerAt < 5000;
        const target = recent && lastTrigger && lastTrigger.isConnected
            ? lastTrigger
            : document.querySelector('[wire\\:id] form [type=submit]');

        markLoading(target);

        const done = () => setTimeout(clearLoading, 30);

        succeed(done);
        fail(done);
    });
});

/*
|--------------------------------------------------------------------------
| Password visibility toggle
|--------------------------------------------------------------------------
*/
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-password-toggle]');

    if (!button) {
        return;
    }

    const input = document.querySelector(button.dataset.passwordToggle);

    if (!input) {
        return;
    }

    const revealed = input.type === 'password';

    input.type = revealed ? 'text' : 'password';
    button.dataset.visible = revealed ? '1' : '0';
    button.setAttribute('aria-pressed', revealed ? 'true' : 'false');

    const label = revealed ? button.dataset.labelHide : button.dataset.labelShow;

    if (label) {
        button.setAttribute('aria-label', label);
    }

    input.focus();
});
