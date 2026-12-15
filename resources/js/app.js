import './bootstrap';
import flatpickr from 'flatpickr';
import { Czech } from 'flatpickr/dist/l10n/cs.js';

// Range calendar: one click opens it, pick start + end with the range highlighted.
// Writes the two dates into sibling hidden inputs [name=start_date] / [name=end_date]
// and fires one `term:change` event on the field (it bubbles to the form).
// "Jump to month" select above the calendar, so a wedding a year ahead is one
// pick away instead of a dozen arrow clicks. Covers the next 24 months.
function addMonthJump(fp) {
    if (fp.calendarContainer.querySelector('.fp-jump')) return;
    const select = document.createElement('select');
    select.className = 'fp-jump';
    select.setAttribute('aria-label', 'Přejít na měsíc');
    const now = new Date();
    for (let i = 0; i < 24; i++) {
        const d = new Date(now.getFullYear(), now.getMonth() + i, 1);
        const opt = document.createElement('option');
        opt.value = `${d.getFullYear()}-${d.getMonth()}`;
        opt.textContent = `${fp.l10n.months.longhand[d.getMonth()]} ${d.getFullYear()}`;
        select.appendChild(opt);
    }
    select.addEventListener('change', () => {
        const [y, m] = select.value.split('-').map(Number);
        fp.changeYear(y);
        fp.changeMonth(m, false);
    });
    const sync = () => { select.value = `${fp.currentYear}-${fp.currentMonth}`; };
    fp.config.onMonthChange.push(sync);
    fp.config.onYearChange.push(sync);
    fp.config.onOpen.push(sync);
    const wrap = document.createElement('div');
    wrap.className = 'fp-jump-wrap';
    const label = document.createElement('span');
    label.textContent = 'Přejít na';
    wrap.append(label, select);
    fp.calendarContainer.prepend(wrap);
    sync();
}

function initRangePickers() {
    document.querySelectorAll('[data-rangepicker]').forEach((el) => {
        if (el._flatpickr) return;
        const scope = el.closest('[data-term-scope]') || el.closest('form') || document;
        const startHidden = scope.querySelector('input[name="start_date"]');
        const endHidden = scope.querySelector('input[name="end_date"]');

        // Hidden inputs store Y-m-d; build real Date objects so Flatpickr (which
        // displays d.m.Y) reflects an already-selected term instead of the placeholder.
        const toDate = (s) => {
            const p = String(s).split('-').map(Number);
            return p.length === 3 ? new Date(p[0], p[1] - 1, p[2]) : null;
        };
        const initial = [];
        if (startHidden && startHidden.value) { const d = toDate(startHidden.value); if (d) initial.push(d); }
        if (endHidden && endHidden.value) { const d = toDate(endHidden.value); if (d) initial.push(d); }

        const saved = () => [startHidden?.value, endHidden?.value].map(toDate).filter(Boolean);

        flatpickr(el, {
            mode: 'range',
            locale: Czech,
            dateFormat: 'd.m.Y',
            minDate: 'today',
            showMonths: window.matchMedia('(min-width: 700px)').matches ? 2 : 1,
            defaultDate: initial.length === 2 ? initial : null,
            onReady(_d, _s, fp) { addMonthJump(fp); },
            onChange(dates, _str, fp) {
                if (dates.length !== 2) return;
                const start = dates[0];
                let end = dates[1];
                // The same day picked twice is a one-day rental: back the next day,
                // like the "Zítra, 1 den" preset (the server wants end after start).
                if (end <= start) {
                    end = new Date(start);
                    end.setDate(end.getDate() + 1);
                    fp.setDate([start, end], false);
                }
                const s = fp.formatDate(start, 'Y-m-d');
                const e = fp.formatDate(end, 'Y-m-d');
                if (startHidden) startHidden.value = s;
                if (endHidden) endHidden.value = e;
                // A picked term applies at once, no extra click. A data-term-live
                // form saves it itself on this event (cart, product detail); any
                // other term form reloads its page with the term.
                const form = el.closest('form');
                el.dispatchEvent(new CustomEvent('term:change', { bubbles: true, detail: { start: s, end: e } }));
                if (form && !form.hasAttribute('data-term-live')) form.submit();
            },
            onClose(dates, _s, fp) {
                // Only the start picked, then closed: no new term, so show the
                // saved one again instead of a half range.
                if (dates.length === 1) fp.setDate(saved().length === 2 ? saved() : [], false);
            },
        });
    });
}

// Each term form has one button, "Vybrat termín", and it always opens the
// calendar; picking a range is what applies the term. Enter in the field does
// the same instead of submitting.
function openTermPicker(form) {
    const picker = form && form.querySelector('[data-rangepicker]');
    if (picker && picker._flatpickr) picker._flatpickr.open();
    return !!(picker && picker._flatpickr);
}
document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-term-open]');
    if (btn && openTermPicker(btn.closest('form'))) ev.preventDefault();
});
document.addEventListener('submit', (ev) => {
    const form = ev.target;
    if (!form.querySelector || !form.querySelector('[data-rangepicker]')) return;
    ev.preventDefault();
    ev.stopPropagation();
    openTermPicker(form);
}, true);

// Quantity steppers: the −/+ buttons change the number and fire `input`, so a
// form that saves on input (cart) saves once the clicks settle.
function syncStepper(stepper) {
    const input = stepper.querySelector('input[type="number"]');
    if (!input) return;
    const v = parseInt(input.value, 10) || 0;
    const down = stepper.querySelector('[data-step="-1"]');
    const up = stepper.querySelector('[data-step="1"]');
    if (down) down.disabled = input.min !== '' && v <= Number(input.min);
    if (up) up.disabled = input.max !== '' && v >= Number(input.max);
}
document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-stepper] [data-step]');
    if (!btn) return;
    const stepper = btn.closest('[data-stepper]');
    const input = stepper.querySelector('input[type="number"]');
    if (!input) return;
    const min = input.min !== '' ? Number(input.min) : -Infinity;
    const max = input.max !== '' ? Number(input.max) : Infinity;
    const cur = parseInt(input.value, 10) || 0;
    const next = Math.min(max, Math.max(min, cur + Number(btn.dataset.step)));
    if (next !== cur) {
        input.value = String(next);
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }
    syncStepper(stepper);
});
document.addEventListener('input', (ev) => {
    const stepper = ev.target.closest && ev.target.closest('[data-stepper]');
    if (stepper) syncStepper(stepper);
});

function boot() { initRangePickers(); }
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
window.initRangePickers = initRangePickers;
