/**
 * For theme scripts written against Advanced Forms: ACF's hooks and field objects on window.acf, fed by this plugin's
 * own form events. A classic script, so window.acf is there before any deferred theme script runs.
 */
(() => {
    const FORM = 'form.af-form';
    const FIELD = '.af-field';
    const SHOWN_ERROR = '.af-field-error:not([hidden])';
    const CONTROLS = 'input:not([type="hidden"]), select, textarea';
    const DEFAULT_PRIORITY = 10;

    const wrap = (element) => (window.jQuery ? window.jQuery(element) : [element]);

    const unwrap = (target) => {
        if (typeof target === 'string') {
            return document.querySelector(`${FIELD}[data-key="${target}"]`);
        }

        return target?.nodeType ? target : target?.[0] ?? null;
    };

    /**
     * ACF's actions and filters, under both the camelCase names and the older underscore ones
     */

    const hooks = { actions: {}, filters: {} };

    const elementsFor = (callback) =>
        function (...args) {
            return callback.apply(this, args.map((arg) => (arg?.$el && arg.data ? arg.$el : arg)));
        };

    const add = (kind, convert = (callback) => callback) =>
        function (names, callback, priority = DEFAULT_PRIORITY, context = null) {
            String(names).split(' ').forEach((name) => {
                const listed = (hooks[kind][name] ??= []);

                listed.push({ run: convert(callback), callback, priority, context });
                listed.sort((first, second) => first.priority - second.priority);
            });

            return this;
        };

    const remove = (kind) =>
        function (name, callback) {
            hooks[kind][name] = (hooks[kind][name] ?? []).filter((hook) => hook.callback !== callback);

            return this;
        };

    const doAction = function (name, ...args) {
        [...(hooks.actions[name] ?? [])].forEach((hook) => hook.run.apply(hook.context, args));

        return this;
    };

    const applyFilters = (name, value, ...args) =>
        [...(hooks.filters[name] ?? [])].reduce((current, hook) => hook.run.apply(hook.context, [current, ...args]), value);

    /**
     * The field object acf.getField() returned, as far as theme scripts use it: its element, data, value and error
     */

    const send = (element, type, detail) => element.dispatchEvent(new CustomEvent(type, { bubbles: true, detail }));

    const valueOf = (element) => {
        const controls = [...element.querySelectorAll(CONTROLS)];
        const ticked = controls.filter((control) => control.checked).map((control) => control.value);

        if (controls.some((control) => control.type === 'checkbox')) {
            return ticked;
        }

        return controls.some((control) => control.type === 'radio') ? ticked[0] ?? '' : controls[0]?.value ?? '';
    };

    const fieldOf = (element) => ({
        $el: wrap(element),
        data: { ...element.dataset },
        get: (name) => element.dataset[name],
        val: () => valueOf(element),
        showError: (message) => send(element, 'af:show-error', { message }),
        removeError: () => send(element, 'af:clear-error'),
        showNotice: ({ text }) => send(element, 'af:show-error', { message: text }),
        removeNotice: () => send(element, 'af:clear-error'),
        get notice() {
            return element.querySelector(SHOWN_ERROR);
        },
    });

    const getField = (target) => {
        const element = unwrap(target);

        return element ? fieldOf(element) : undefined;
    };

    window.acf ??= {
        addAction: add('actions'),
        removeAction: remove('actions'),
        doAction,
        addFilter: add('filters'),
        removeFilter: remove('filters'),
        applyFilters,
        add_action: add('actions', elementsFor),
        remove_action: remove('actions'),
        do_action: doAction,
        add_filter: add('filters', elementsFor),
        remove_filter: remove('filters'),
        apply_filters: applyFilters,
        getField,
    };

    /**
     * The form's events, passed on as the actions ACF and Advanced Forms fired for them
     */

    const formOf = (form) => ({ $el: wrap(form), key: form.dataset.key });

    const pass = (type, act) => {
        document.addEventListener(type, (event) => {
            const form = event.target?.closest?.(FORM);

            if (form) {
                act(form, event);
            }
        });
    };

    pass('af:validate', (form) => window.acf.doAction('validation_begin', wrap(form)));
    pass('af:invalid', (form) => window.acf.doAction('validation_failure', wrap(form)));
    pass('af:valid', (form) => window.acf.doAction('validation_success', wrap(form)));
    pass('af:field-invalid', (form, event) => window.acf.doAction('invalid_field', fieldOf(event.target)));
    pass('af:field-valid', (form, event) => window.acf.doAction('valid_field', fieldOf(event.target)));
    pass('af:success', (form, event) => window.acf.doAction('af/form/ajax/submission', event.detail, formOf(form)));

    pass('af:page-changed', (form, event) => {
        window.acf.doAction('af/form/page_changed', event.detail.page, event.detail.previous, formOf(form));
    });

    pass('af:rows-changed', (form, event) => {
        if (event.detail.added) {
            window.acf.doAction('append', wrap(event.detail.added));
        }
    });
})();
