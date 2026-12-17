import assert from 'node:assert/strict';
import { test } from 'node:test';

const listeners = {};
const keyed = {};

globalThis.window = globalThis;
globalThis.document = {
    addEventListener: (type, listener) => {
        (listeners[type] ??= []).push(listener);
    },
    querySelector: (selector) => keyed[selector] ?? null,
};

await import('../../assets/compat.js');

const { acf } = globalThis;

const element = (dataset = {}, extra = {}) => {
    const classes = new Set(extra.classes ?? []);
    const sent = [];

    return {
        nodeType: 1,
        dataset,
        sent,
        classList: { contains: (name) => classes.has(name) },
        dispatchEvent: (event) => sent.push(event),
        querySelector: () => extra.error ?? null,
        querySelectorAll: () => extra.controls ?? [],
        closest: () => extra.form ?? null,
    };
};

const fire = (type, target, detail) => (listeners[type] ?? []).forEach((listener) => listener({ type, target, detail }));

test('actions run in priority order with the arguments given', () => {
    const calls = [];

    acf.addAction('order_test', (...args) => calls.push(['late', ...args]), 20);
    acf.addAction('order_test', (...args) => calls.push(['early', ...args]), 5);
    acf.addAction('order_test', (...args) => calls.push(['default', ...args]));
    acf.doAction('order_test', 1, 2);

    assert.deepEqual(calls, [['early', 1, 2], ['default', 1, 2], ['late', 1, 2]]);
});

test('filters pass their value along and can be removed', () => {
    const double = (value) => value * 2;

    acf.addFilter('sum_test', double);
    acf.addFilter('sum_test', (value, extra) => value + extra);

    assert.equal(acf.applyFilters('sum_test', 2, 3), 7);

    acf.removeFilter('sum_test', double);

    assert.equal(acf.applyFilters('sum_test', 2, 3), 5);
    assert.equal(acf.applyFilters('nobody_listens', 'same'), 'same');
});

test('the older underscore names are the same hooks', () => {
    const seen = [];

    acf.add_action('old_test', (value) => seen.push(value));
    acf.add_filter('old_filter', (value) => `${value}!`);
    acf.do_action('old_test', 'hi');

    assert.deepEqual(seen, ['hi']);
    assert.equal(acf.apply_filters('old_filter', 'hi'), 'hi!');
});

test('a field is found by its element, a wrapped element or its key', () => {
    const wrapper = element({ key: 'field_cv', name: 'cv', type: 'file' });

    keyed['.af-field[data-key="field_cv"]'] = wrapper;

    assert.equal(acf.getField(wrapper).$el[0], wrapper);
    assert.equal(acf.getField([wrapper]).$el[0], wrapper);
    assert.equal(acf.getField('field_cv').$el[0], wrapper);
    assert.equal(acf.getField('field_cv').get('name'), 'cv');
    assert.equal(acf.getField('field_cv').data.type, 'file');
    assert.equal(acf.getField('field_missing'), undefined);
});

test('a field shows and removes its error through the form script', () => {
    const wrapper = element({ key: 'field_cv' });
    const field = acf.getField(wrapper);

    field.showError('That file is too large.');
    field.removeError();
    field.showNotice({ text: 'Pick one.', type: 'error' });
    field.removeNotice();

    assert.deepEqual(
        wrapper.sent.map((event) => [event.type, event.detail?.message, event.bubbles]),
        [
            ['af:show-error', 'That file is too large.', true],
            ['af:clear-error', undefined, true],
            ['af:show-error', 'Pick one.', true],
            ['af:clear-error', undefined, true],
        ]
    );
});

test('a field reads its value and whether it is showing a notice', () => {
    const text = element({}, { controls: [{ type: 'text', value: 'Ada' }] });
    const ticks = element({}, { controls: [{ type: 'checkbox', value: 'a', checked: true }, { type: 'checkbox', value: 'b', checked: false }] });
    const radio = element({}, { controls: [{ type: 'radio', value: 'a', checked: false }, { type: 'radio', value: 'b', checked: true }] });
    const failing = element({}, { error: { textContent: 'Required' } });

    assert.equal(acf.getField(text).val(), 'Ada');
    assert.deepEqual(acf.getField(ticks).val(), ['a']);
    assert.equal(acf.getField(radio).val(), 'b');
    assert.equal(acf.getField(text).notice, null);
    assert.equal(acf.getField(failing).notice.textContent, 'Required');
});

test('a page turn reaches the action Advanced Forms fired', () => {
    const form = element({ key: 'form_apply' });
    const calls = [];

    acf.addAction('af/form/page_changed', (...args) => calls.push(args));
    fire('af:page-changed', element({}, { form }), { page: 2, previous: 1 });

    assert.equal(calls.length, 1);
    assert.deepEqual(calls[0].slice(0, 2), [2, 1]);
    assert.equal(calls[0][2].key, 'form_apply');
    assert.equal(calls[0][2].$el[0], form);
});

test('an accepted submission reaches the action Advanced Forms fired', () => {
    const form = element({ key: 'form_signup' });
    const calls = [];

    acf.addAction('af/form/ajax/submission', (data, submitted) => calls.push([data, submitted.key, submitted.$el[0]]));
    fire('af:success', element({}, { form }), { type: 'success_message' });

    assert.deepEqual(calls, [[{ type: 'success_message' }, 'form_signup', form]]);
});

test('a new repeater row reaches the append action, a removed one does not', () => {
    const form = element();
    const row = element();
    const rows = [];

    acf.addAction('append', ($row) => rows.push($row[0]));
    fire('af:rows-changed', element({}, { form }), { repeater: element(), added: row });
    fire('af:rows-changed', element({}, { form }), { repeater: element(), added: null });

    assert.deepEqual(rows, [row]);
});

test('validation reaches the actions ACF fired, with the form wrapped', () => {
    const form = element();
    const target = element({}, { form });
    const seen = [];

    ['validation_begin', 'validation_failure', 'validation_success'].forEach((name) => acf.addAction(name, ($form) => seen.push([name, $form[0]])));
    fire('af:validate', target);
    fire('af:invalid', target);
    fire('af:valid', target);

    assert.deepEqual(seen, [['validation_begin', form], ['validation_failure', form], ['validation_success', form]]);
});

test('a field error reaches invalid_field as a field, or as its element for the underscore name', () => {
    const form = element();
    const wrapper = element({ name: 'email' }, { form });
    const seen = [];

    acf.addAction('invalid_field', (field) => seen.push(['new', field.data.name, field.$el[0]]));
    acf.add_action('invalid_field', ($field) => seen.push(['old', $field[0]]));
    acf.addAction('valid_field', (field) => seen.push(['valid', field.$el[0]]));
    fire('af:field-invalid', wrapper, { message: 'Required' });
    fire('af:field-valid', wrapper);

    assert.deepEqual(seen, [['new', 'email', wrapper], ['old', wrapper], ['valid', wrapper]]);
});

test('events from outside a form are ignored', () => {
    const seen = [];

    acf.addAction('validation_begin', () => seen.push('begin'));
    fire('af:validate', element());

    assert.deepEqual(seen, []);
});
