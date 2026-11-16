/**
 * German date display for admin filter fields.
 *
 * Enhances every `<input type="date" data-de-date>`: the native input stays in
 * the form (submits ISO YYYY-MM-DD, unchanged backend contract) but is hidden
 * behind a read-only text field that shows DD.MM.YYYY. Clicking the field opens
 * the browser's native date picker via `showPicker()`.
 *
 * Without JS, or in browsers lacking `showPicker()`, the plain native input is
 * left untouched as a fallback.
 */

export function isoToGerman(iso: string): string {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);
    return m ? `${m[3]}.${m[2]}.${m[1]}` : '';
}

function enhance(native: HTMLInputElement): void {
    if (typeof native.showPicker !== 'function' || !native.parentNode) return;

    const wrapper = document.createElement('span');
    wrapper.className = 'admin-date';

    const display = document.createElement('input');
    display.type = 'text';
    display.readOnly = true;
    display.autocomplete = 'off';
    display.className = 'admin-date__display';
    display.placeholder = 'TT.MM.JJJJ';
    display.title = 'Datum wählen';
    display.setAttribute('aria-haspopup', 'dialog');

    native.parentNode.insertBefore(wrapper, native);
    // Display first, so a wrapping <label> targets it (click on label text opens the picker).
    wrapper.append(display, native);
    native.classList.add('admin-date__native');
    native.tabIndex = -1;
    native.setAttribute('aria-hidden', 'true');

    const sync = (): void => {
        display.value = isoToGerman(native.value);
    };
    const open = (): void => {
        try {
            native.showPicker();
        } catch {
            // e.g. no user activation – nothing sensible to do.
        }
    };

    sync();
    native.addEventListener('input', sync);
    native.addEventListener('change', sync);
    window.addEventListener('pageshow', sync); // values restored on back/forward

    display.addEventListener('click', open);
    display.addEventListener('keydown', (e) => {
        if (e.key === ' ' || e.key === 'ArrowDown') {
            e.preventDefault();
            open();
        } else if (e.key === 'Delete' || e.key === 'Backspace') {
            e.preventDefault();
            native.value = '';
            sync();
        }
        // Enter keeps its default: submit the filter form.
    });
}

document.querySelectorAll<HTMLInputElement>('input[type="date"][data-de-date]').forEach(enhance);
