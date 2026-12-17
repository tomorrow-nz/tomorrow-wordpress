import assert from 'node:assert/strict';
import { test } from 'node:test';

const ACTION = '/wp-json/tomorrow/v1/forms/form_quote';

const listeners = {};
const requests = [];
let answer = () => ({ ok: true, status: 200, body: { valid: true } });

class FakeFormData {
    pairs = [];

    constructor(form) {
        this.pairs = form ? form.values() : [];
    }

    append(name, value) {
        this.pairs.push([name, value]);
    }

    entries() {
        return this.pairs;
    }

    get(name) {
        return this.pairs.find(([key]) => key === name)?.[1] ?? null;
    }
}

globalThis.window = globalThis;
globalThis.FormData = FakeFormData;
globalThis.CSS = { escape: (value) => value };
globalThis.fetch = async (url, request) => {
    requests.push({ url, body: request.body });

    const { ok, status, body } = answer(url);

    return { ok, status, json: async () => body };
};
globalThis.document = {
    readyState: 'complete',
    addEventListener: (type, listener) => {
        (listeners[type] ??= []).push(listener);
    },
    createElement: () => element(),
    querySelectorAll: () => [],
};

const { refreshCalculated, setupForm } = await import('../../assets/forms.js');

const dispatch = (type, event) => (listeners[type] ?? []).forEach((listener) => listener(event));

const settle = () => new Promise((resolve) => setTimeout(resolve, 20));

function element(found = {}, extra = {}) {
    const classes = new Set(extra.classes ?? []);
    const attributes = {};

    return {
        dataset: {},
        hidden: false,
        disabled: false,
        textContent: '',
        classList: {
            add: (...names) => names.forEach((name) => classes.add(name)),
            remove: (...names) => names.forEach((name) => classes.delete(name)),
            contains: (name) => classes.has(name),
            toggle: (name, on) => (on ? classes.add(name) : classes.delete(name)),
        },
        setAttribute: (name, value) => {
            attributes[name] = value;
        },
        getAttribute: (name) => attributes[name] ?? null,
        removeAttribute: (name) => delete attributes[name],
        querySelector: (selector) => (typeof found === 'function' ? found(selector) : found[selector])?.[0] ?? null,
        querySelectorAll: (selector) => (typeof found === 'function' ? found(selector) : found[selector]) ?? [],
        replaceChildren(...children) {
            this.children = children;
        },
        focus() {
            document.focused = this;
        },
        getBoundingClientRect: () => ({ top: extra.top ?? 0 }),
        scrollIntoView() {
            this.scrolled = true;
        },
        closest: () => null,
        dispatchEvent(event) {
            (this.events ??= []).push(event);

            return true;
        },
        ...extra,
    };
}

const field = (key, type, page, input = {}) => {
    const control = element({}, { type: 'text', value: '', checkValidity: () => true, ...input });
    const error = element();
    const content = element();
    const wrapper = element({
        'input, select, textarea': type === 'calculated' ? [] : [control],
        'input, select, textarea, button': type === 'calculated' ? [] : [control],
        '.af-field-error': [error],
        '.af-calculated-content': [content],
    });

    Object.assign(wrapper.dataset, { key, type, name: key.replace('field_', '') }, page === null ? {} : { page: String(page) });
    control.closest = () => wrapper;

    return Object.assign(wrapper, { control, error, content });
};

const quoteForm = () => {
    const fields = [
        field('field_intro', 'text', null),
        field('field_name', 'text', 0),
        field('field_plan', 'file', 0, { type: 'file', checkValidity: () => true, validationMessage: 'Please select a file.' }),
        field('field_email', 'email', 1),
        field('field_total', 'calculated', 1),
    ];
    const steps = [0, 1].map((index) => Object.assign(element(), { dataset: { index: String(index) } }));
    const nav = element({}, { hidden: true });
    const messages = element();
    const previous = element({}, { hidden: true });
    const next = element({}, { hidden: true });
    const submitButton = element();

    const form = element(
        (selector) => {
            if (selector.startsWith('.af-field[data-key="')) {
                return fields.filter((item) => selector.includes(`"${item.dataset.key}"`));
            }

            return {
                '.af-field': fields,
                '.af-field[data-page]': fields.filter((item) => 'page' in item.dataset),
                '.af-field[data-type="calculated"]': fields.filter((item) => item.dataset.type === 'calculated'),
                '.af-field.af-field-invalid': fields.filter((item) => item.classList.contains('af-field-invalid')),
                '.af-page-wrap': [nav],
                '.af-page-wrap .af-page-button': steps,
                '.af-messages': [messages],
                '.af-previous-button': [previous],
                '.af-next-button': [next],
                '.af-submit-button': [submitButton],
                '[type="submit"]': [submitButton],
            }[selector];
        },
        {
            values: () => [
                ['_args', 'token'],
                ['acf[field_name]', fields[1].control.value],
                ['acf[field_plan]', { name: 'plan.pdf' }],
            ],
            dispatchEvent: (event) => {
                (form.events ??= []).push(event);

                return true;
            },
        }
    );

    form.setAttribute('action', ACTION);
    form.closest = () => form;

    return Object.assign(form, { fields, steps, nav, messages, previous, next, submitButton });
};

const click = async (form, button, selector) => {
    dispatch('click', { target: { closest: (asked) => (asked === selector ? button : asked === 'form.af-form' ? form : null) } });

    await settle();
};

const shown = (form) => form.fields.filter((item) => !item.hidden).map((item) => item.dataset.key);

globalThis.CustomEvent = class {
    constructor(type, options) {
        Object.assign(this, { type }, options);
    }
};

test('the first page shows with its steps, and the other pages keep their values in the post', async () => {
    const form = quoteForm();

    setupForm(form);
    await settle();

    assert.deepEqual(shown(form), ['field_intro', 'field_name', 'field_plan']);
    assert.equal(form.nav.hidden, false);
    assert.equal(form.previous.hidden, false);
    assert.equal(form.previous.disabled, true);
    assert.equal(form.next.hidden, false);
    assert.equal(form.submitButton.hidden, true);
    assert.equal(form.steps[0].getAttribute('aria-current'), 'step');
    assert.equal(form.steps[1].disabled, true);
    assert.equal(form.fields[3].control.disabled, false);
});

test('Next asks the server about this page, without files, and turns the page when it passes', async () => {
    const form = quoteForm();

    setupForm(form);
    await settle();
    requests.length = 0;

    await click(form, form.next, '.af-next-button');

    assert.equal(requests[0].url, `${ACTION}/validate`);
    assert.equal(requests[0].body.get('_page'), '0');
    assert.equal(requests[0].body.get('_args'), 'token');
    assert.equal(requests[0].body.get('acf[field_plan]'), null);
    assert.deepEqual(shown(form), ['field_intro', 'field_email', 'field_total']);
    assert.equal(form.next.hidden, true);
    assert.equal(form.submitButton.hidden, false);
    assert.equal(form.steps[1].classList.contains('current'), true);
    assert.deepEqual(form.events.at(-1).detail, { page: 1, previous: 0 });
    assert.equal(document.focused, form.fields[3].control);
});

test('turning the page brings the top of the form back into view', async () => {
    const form = quoteForm();

    form.getBoundingClientRect = () => ({ top: -300 });

    setupForm(form);
    await settle();
    await click(form, form.next, '.af-next-button');

    assert.equal(form.scrolled, true);
});

test('a page that does not validate stays put and shows its errors', async () => {
    const form = quoteForm();

    setupForm(form);
    await settle();

    answer = () => ({ ok: false, status: 422, body: { errors: { fields: { field_name: 'Name is required' }, form: [] } } });

    await click(form, form.next, '.af-next-button');

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.deepEqual(shown(form), ['field_intro', 'field_name', 'field_plan']);
    assert.equal(form.fields[1].error.textContent, 'Name is required');
    assert.equal(form.fields[1].classList.contains('af-field-invalid'), true);
});

test('a required file field is checked in the browser', async () => {
    const form = quoteForm();

    form.fields[2].control.checkValidity = () => false;

    setupForm(form);
    await settle();
    await click(form, form.next, '.af-next-button');

    assert.deepEqual(shown(form), ['field_intro', 'field_name', 'field_plan']);
    assert.equal(form.fields[2].error.textContent, 'Please select a file.');
});

test('a missing file is worded by the server when it has wording for it', async () => {
    const form = quoteForm();

    form.fields[2].control.checkValidity = () => false;

    setupForm(form);
    await settle();

    answer = () => ({ ok: true, status: 200, body: { valid: true, files: { field_plan: 'Please choose a file.' } } });

    await click(form, form.next, '.af-next-button');

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.deepEqual(shown(form), ['field_intro', 'field_name', 'field_plan']);
    assert.equal(form.fields[2].error.textContent, 'Please choose a file.');
});

test('a required file the server waives does not hold the page', async () => {
    const form = quoteForm();

    form.fields[2].control.checkValidity = () => false;

    setupForm(form);
    await settle();

    answer = () => ({ ok: true, status: 200, body: { valid: true, files: {} } });

    await click(form, form.next, '.af-next-button');

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.deepEqual(shown(form), ['field_intro', 'field_email', 'field_total']);
    assert.equal(form.fields[2].error.textContent, '');
});

test('a missing file inside a group is reported on the file field itself', async () => {
    const form = quoteForm();
    const docs = field('field_docs', 'group', 0);
    const cv = field('field_cv', 'file', null, { type: 'file', checkValidity: () => false, validationMessage: 'Please select a file.' });

    docs.querySelectorAll = () => [docs.control, cv.control];
    form.fields.push(docs, cv);

    setupForm(form);
    await settle();

    answer = () => ({ ok: true, status: 200, body: { valid: true, files: { field_cv: 'Please choose a file.' } } });

    await click(form, form.next, '.af-next-button');

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.equal(cv.error.textContent, 'Please choose a file.');
    assert.equal(docs.classList.contains('af-field-invalid'), false);
});

test('a form-level error is not counted as a problem with a field', async () => {
    const form = quoteForm();

    form.dataset.problemsOne = 'There is 1 problem with this form.';
    form.dataset.problemsMany = 'There are {count} problems with this form.';
    form.dataset.validation = 'bar';

    setupForm(form);
    await settle();
    await click(form, form.next, '.af-next-button');

    answer = () => ({ ok: false, status: 422, body: { errors: { fields: {}, form: ['Some questions were left unanswered.'] } } });

    dispatch('submit', { target: form, defaultPrevented: false, preventDefault() {} });
    await settle();

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.deepEqual(form.messages.children.map((child) => child.textContent), ['Some questions were left unanswered.']);
});

test('a check announces itself before the answers are read, then how it went', async () => {
    const form = quoteForm();

    setupForm(form);
    await settle();

    form.events = [];
    form.values = () => {
        form.events.push({ type: 'answers read' });

        return [['_args', 'token']];
    };

    await click(form, form.next, '.af-next-button');

    assert.deepEqual(form.events.map((event) => event.type).slice(0, 2), ['af:validate', 'answers read']);
    assert.deepEqual(form.events.map((event) => event.type).slice(-2), ['af:valid', 'af:page-changed']);

    answer = () => ({ ok: false, status: 422, body: { errors: { fields: { field_email: 'Email is required' }, form: [] } } });
    form.events = [];
    form.dataset.validation = 'bar';

    dispatch('submit', { target: form, defaultPrevented: false, preventDefault() {} });
    await settle();

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    const types = form.events.map((event) => event.type);

    assert.deepEqual(types.slice(0, 2), ['af:validate', 'answers read']);
    assert.equal(types.includes('af:invalid'), true);
    assert.equal(types.includes('af:valid'), false);
    assert.deepEqual(form.fields[3].events.map((event) => [event.type, event.detail?.message]), [['af:field-invalid', 'Email is required']]);
});

test('a shown field error is marked up as ACF marked its own, and plain again once cleared', async () => {
    const form = quoteForm();
    const field = form.fields[1];
    const line = { textContent: '' };
    const target = { closest: (asked) => (asked === 'form.af-form' ? form : asked === '.af-field' ? field : null) };

    field.error.querySelector = (selector) => (selector === 'p' ? line : null);

    setupForm(form);
    await settle();

    dispatch('af:show-error', { type: 'af:show-error', target, detail: { message: 'That name is taken.' } });

    assert.equal(line.textContent, 'That name is taken.');
    assert.deepEqual(['acf-notice', '-error', 'acf-error-message'].map((name) => field.error.classList.contains(name)), [true, true, true]);

    dispatch('af:clear-error', { type: 'af:clear-error', target });

    assert.equal(line.textContent, '');
    assert.deepEqual(['acf-notice', '-error', 'acf-error-message'].map((name) => field.error.classList.contains(name)), [false, false, false]);
});

test('form errors sit in one notice marked up as ACF marked its own, cleared with the next check', async () => {
    const form = quoteForm();

    form.dataset.validation = 'bar';

    setupForm(form);
    await settle();
    await click(form, form.next, '.af-next-button');

    answer = () => ({ ok: false, status: 422, body: { errors: { fields: {}, form: ['Some questions were left unanswered.'] } } });

    dispatch('submit', { target: form, defaultPrevented: false, preventDefault() {} });
    await settle();

    assert.deepEqual(['acf-notice', '-error', 'acf-error-message'].map((name) => form.messages.classList.contains(name)), [true, true, true]);
    assert.equal(form.messages.children[0].classList.contains('acf-notice'), false);

    answer = () => ({ ok: true, status: 200, body: { type: 'none' } });

    dispatch('submit', { target: form, defaultPrevented: false, preventDefault() {} });
    await settle();

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.equal(form.messages.classList.contains('acf-notice'), false);
});

test('a theme script can show and clear a field error', async () => {
    const form = quoteForm();
    const field = form.fields[1];
    const target = { closest: (asked) => (asked === 'form.af-form' ? form : asked === '.af-field' ? field : null) };

    setupForm(form);
    await settle();

    dispatch('af:show-error', { type: 'af:show-error', target, detail: { message: 'That name is taken.' } });

    assert.equal(field.error.textContent, 'That name is taken.');
    assert.equal(field.classList.contains('acf-error'), true);

    dispatch('af:clear-error', { type: 'af:clear-error', target });
    dispatch('af:clear-error', { type: 'af:clear-error', target });

    assert.equal(field.error.textContent, '');
    assert.equal(field.classList.contains('acf-error'), false);
    assert.deepEqual(field.events.map((event) => event.type), ['af:field-invalid', 'af:field-valid']);
});

test('an error a theme script shows while handling a change survives that change', async () => {
    const form = quoteForm();
    const field = form.fields[1];
    const target = { closest: (asked) => (asked === 'form.af-form' ? form : asked === '.af-field' ? field : null), type: 'text' };

    setupForm(form);
    await settle();

    dispatch('af:show-error', { type: 'af:show-error', target, detail: { message: 'That file is too large.' } });
    dispatch('change', { type: 'change', target });

    assert.equal(field.error.textContent, 'That file is too large.');

    await settle();
    dispatch('change', { type: 'change', target });

    assert.equal(field.error.textContent, '');
});

test('adding a repeater row announces the new row, removing one announces none', async () => {
    const form = quoteForm();
    const row = element({ 'input, select, textarea': [] });
    const rows = [];
    const list = element({}, { append: (...added) => rows.push(...added) });
    const addButton = element();
    const repeater = element((selector) => ({ ':scope > .af-rows': [list], ':scope > .af-rows > .af-row': rows, ':scope > .af-row-add': [addButton] })[selector]);
    const press = (button, name) => ({
        target: { closest: (asked) => (asked === 'form.af-form' ? form : asked === '.af-row-add, .af-row-remove' ? button : null) },
        name,
    });

    Object.assign(repeater.dataset, { row: '<div class="af-row"></div>', placeholder: '__row__' });
    addButton.classList.add('af-row-add');
    addButton.closest = () => repeater;

    const removeButton = element({}, { closest: (asked) => (asked === '.af-repeater' ? repeater : row) });
    const holder = document.createElement;

    document.createElement = () => element({}, { children: [row] });
    row.remove = () => rows.pop();

    setupForm(form);
    await settle();

    form.events = [];
    dispatch('click', press(addButton));
    dispatch('click', press(removeButton));

    document.createElement = holder;

    const changes = form.events.filter((event) => event.type === 'af:rows-changed');

    assert.deepEqual(changes.map((event) => event.detail.added), [row, null]);
    assert.equal(changes[0].detail.repeater, repeater);
});

test('an error on another page turns back to it on submit', async () => {
    const form = quoteForm();

    setupForm(form);
    await settle();
    await click(form, form.next, '.af-next-button');

    answer = () => ({ ok: false, status: 422, body: { errors: { fields: { field_name: 'Name is required' }, form: [] } } });

    dispatch('submit', { target: form, defaultPrevented: false, preventDefault() {} });
    await settle();

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.equal(requests.at(-1).url, ACTION);
    assert.deepEqual(shown(form), ['field_intro', 'field_name', 'field_plan']);
});

test('submitting from an earlier page means Next', async () => {
    const form = quoteForm();

    setupForm(form);
    await settle();
    requests.length = 0;

    dispatch('submit', { target: form, defaultPrevented: false, preventDefault() {} });
    await settle();

    assert.deepEqual(requests.map((request) => request.url), [`${ACTION}/validate`]);
    assert.deepEqual(shown(form), ['field_intro', 'field_email', 'field_total']);
});

test('calculated fields show what the server works out', async () => {
    const form = quoteForm();

    answer = () => ({ ok: true, status: 200, body: { values: { field_total: '<strong>$8</strong>' } } });
    requests.length = 0;

    await refreshCalculated(form);

    answer = () => ({ ok: true, status: 200, body: { valid: true } });

    assert.equal(requests[0].url, `${ACTION}/calculate`);
    assert.equal(form.fields[4].content.innerHTML, '<strong>$8</strong>');
    assert.equal(form.fields[4].classList.contains('af-calculating'), false);
    assert.deepEqual(form.events.at(-1).detail.key, 'field_total');
});

test('a row added after one was removed does not reuse the key of a row still there', async () => {
    const form = quoteForm();
    const rows = [element({ 'input, select, textarea': [] }), element({ 'input, select, textarea': [] })];
    const list = element({}, { append: (...added) => rows.push(...added) });
    const addButton = element();
    const repeater = element((selector) => ({ ':scope > .af-rows': [list], ':scope > .af-rows > .af-row': rows, ':scope > .af-row-add': [addButton] })[selector]);
    const press = (button) => ({
        target: { closest: (asked) => (asked === 'form.af-form' ? form : asked === '.af-row-add, .af-row-remove' ? button : null) },
    });
    const [first] = rows;

    Object.assign(repeater.dataset, { row: '<input name="acf[field_items][__row__]">', placeholder: '__row__' });
    addButton.classList.add('af-row-add');
    addButton.closest = () => repeater;
    first.remove = () => rows.splice(rows.indexOf(first), 1);

    const removeButton = element({}, { closest: (asked) => (asked === '.af-repeater' ? repeater : first) });
    const holder = element({}, { children: [element({ 'input, select, textarea': [] })] });
    const createElement = document.createElement;

    document.createElement = () => holder;

    setupForm(form);
    await settle();

    dispatch('click', press(removeButton));
    dispatch('click', press(addButton));

    document.createElement = createElement;

    assert.equal(holder.innerHTML, '<input name="acf[field_items][row-2]">');
});
