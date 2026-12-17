import './bootstrap';
import flatpickr from 'flatpickr';
import { Czech } from 'flatpickr/dist/l10n/cs.js';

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

// The term is the days of the event: one day, or the first and the last (both
// included). It is written into the hidden first_day / last_day inputs of the
// form, and one `term:change` event fires on the field (it bubbles to the form).
// One day needs no second click: "Jen tento den" in the calendar, or closing it
// after one pick. See App\Support\Term for how the server stores and bills it.
const DAY_NAMES = ['ne', 'po', 'út', 'st', 'čt', 'pá', 'so'];
const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const toDate = (s) => {
    const p = String(s || '').split('-').map(Number);
    return p.length === 3 && p.every(Boolean) ? new Date(p[0], p[1] - 1, p[2]) : null;
};
const daysBetween = (first, last) => Math.round((last - first) / 864e5) + 1;
const daysLabel = (n) => `${n} ${n === 1 ? 'den' : (n >= 2 && n <= 4 ? 'dny' : 'dní')}`;
const dayLabel = (d, withYear) => `${DAY_NAMES[d.getDay()]} ${d.getDate()}. ${d.getMonth() + 1}.${withYear ? ` ${d.getFullYear()}` : ''}`;
// "so 12. 7. 2027 · 1 den", "pá 9. 7. – ne 11. 7. 2027 · 3 dny" (as Term::label()).
function termLabel(first, last) {
    const n = daysBetween(first, last);
    const range = n === 1 ? dayLabel(first, true) : `${dayLabel(first, first.getFullYear() !== last.getFullYear())} – ${dayLabel(last, true)}`;
    return `${range} · ${daysLabel(n)}`;
}

function termFields(el) {
    const scope = el.closest('[data-term-scope]') || el.closest('form') || document;
    return { first: scope.querySelector('input[name="first_day"]'), last: scope.querySelector('input[name="last_day"]') };
}

// Apply a term to a picker field: fill the inputs, show it, tell the page.
function applyTerm(el, first, last) {
    if (last < first) [first, last] = [last, first];
    const fp = el._flatpickr;
    const { first: f, last: l } = termFields(el);
    const key = `${ymd(first)}/${ymd(last)}`;
    if (fp) fp.setDate([first, last], false);
    el.value = termLabel(first, last);
    if (el.dataset.applied === key) return;
    el.dataset.applied = key;
    if (f) f.value = ymd(first);
    if (l) l.value = ymd(last);
    const form = el.closest('form');
    el.dispatchEvent(new CustomEvent('term:change', { bubbles: true, detail: { first: ymd(first), last: ymd(last) } }));
    // A data-term-live form saves the term itself (cart, product detail);
    // any other term form reloads its page with it.
    if (form && !form.hasAttribute('data-term-live')) form.submit();
}
window.applyTerm = applyTerm;

function addOneDayFooter(fp, el) {
    if (fp.calendarContainer.querySelector('.fp-term-foot')) return;
    const foot = document.createElement('div');
    foot.className = 'fp-term-foot';
    foot.setAttribute('aria-live', 'polite');
    const text = document.createElement('span');
    const one = document.createElement('button');
    one.type = 'button';
    one.className = 'fp-term-one';
    one.textContent = 'Jen tento den';
    one.addEventListener('click', () => {
        const d = fp.selectedDates[0];
        if (!d) return;
        applyTerm(el, d, d);
        fp.close();
    });
    foot.append(text, one);
    fp.calendarContainer.append(foot);
    fp._termFoot = { foot, text };
    syncFooter(fp);
}
function syncFooter(fp) {
    if (!fp._termFoot) return;
    const { foot, text } = fp._termFoot;
    const picking = fp.selectedDates.length === 1;
    foot.hidden = !picking;
    if (picking) text.textContent = `${dayLabel(fp.selectedDates[0], false)} · 1 den. Víc dní? Klikněte na poslední den akce.`;
}

function initRangePickers() {
    document.querySelectorAll('[data-rangepicker]').forEach((el) => {
        if (el._flatpickr) return;
        const fields = termFields(el);
        const saved = () => [toDate(fields.first?.value), toDate(fields.last?.value)];
        const [first, last] = saved();
        // A Date, not a string: flatpickr would parse a string with dateFormat (d.m.Y).
        const now = new Date();
        const tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);

        flatpickr(el, {
            mode: 'range',
            locale: Czech,
            dateFormat: 'd.m.Y',
            // Today is arranged by phone (the form says so); online from tomorrow.
            minDate: tomorrow,
            showMonths: window.matchMedia('(min-width: 700px)').matches ? 2 : 1,
            defaultDate: first && last ? [first, last] : null,
            onReady(_d, _s, fp) {
                addMonthJump(fp);
                addOneDayFooter(fp, el);
                if (first && last) { el.value = termLabel(first, last); el.dataset.applied = `${ymd(first)}/${ymd(last)}`; }
            },
            onValueUpdate(dates) {
                // Flatpickr writes "d.m.Y až d.m.Y"; show the event days instead
                // (one picked day reads as the one-day term it becomes on close).
                if (dates.length === 2) el.value = termLabel(dates[0], dates[1]);
                if (dates.length === 1) el.value = termLabel(dates[0], dates[0]);
            },
            onChange(dates, _str, fp) {
                syncFooter(fp);
                if (dates.length === 2) { applyTerm(el, dates[0], dates[1]); fp.close(); }
            },
            onOpen(_d, _s, fp) { syncFooter(fp); },
            onClose(dates, _s, fp) {
                // One day picked and the calendar closed: a one-day event.
                if (dates.length === 1) { applyTerm(el, dates[0], dates[0]); return; }
                const [f, l] = saved();
                if (dates.length === 0 && f && l) fp.setDate([f, l], false);
                if (f && l) el.value = termLabel(f, l);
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
