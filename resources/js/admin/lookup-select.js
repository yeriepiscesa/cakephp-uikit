import 'tom-select/dist/css/tom-select.css';
import TomSelect from 'tom-select';
import Alpine from 'alpinejs';

function getNestedValue(object, path) {
    return path.split('.').reduce((current, key) => current?.[key], object);
}

function formatLabel(item, labelFields) {
    const label = labelFields
        .map((field) => getNestedValue(item, field))
        .filter(Boolean)
        .join(', ');

    if (label !== '') {
        return label;
    }

    return item.text ?? item.name ?? String(item.id ?? '');
}

function initLookupSelects() {
    document.querySelectorAll('select[data-lookup-url]').forEach((select) => {
        if (select.tomselect) {
            return;
        }

        const lookupUrl = select.dataset.lookupUrl;
        const parent = document.getElementById(select.dataset.lookupParent || '');
        const parentParam = select.dataset.lookupParentParam;
        const pending = new Set();
        const paginated = select.hasAttribute('data-lookup-paginated');
        const plugins = select.multiple ? ['remove_button'] : (select.hasAttribute('data-clearable') ? ['clear_button'] : []);
        if (paginated) {
            plugins.push('virtual_scroll');
        }
        let lastLookupQuery = '';
        const labelFields = (select.dataset.labelFields || 'name')
            .split(',')
            .map((field) => field.trim())
            .filter(Boolean);
        const control = new TomSelect(select, {
            plugins,
            ...(paginated && {
                preload: 'focus',
                maxOptions: null,
                shouldLoad: () => true,
                onDropdownOpen() {
                    if (this.lastValue === '' && lastLookupQuery !== '') {
                        this.load('');
                    }
                },
            }),
            valueField: 'id',
            labelField: labelFields[0],
            // The server searches all configured fields; do not hide matches using a second client-side search.
            searchField: [],
            create: false,
            firstUrl(query) {
                const url = new URL(lookupUrl, window.location.href);
                url.searchParams.set('search', query);
                if (parent) {
                    url.searchParams.set(parentParam, parent.value);
                }
                return url;
            },
            load(query, callback) {
                if (parent && !parent.value) {
                    callback([]);
                    return;
                }
                lastLookupQuery = query;
                const url = paginated ? this.getUrl(query) : this.settings.firstUrl(query);
                const request = parent ? new AbortController() : null;
                const cancel = () => {
                    request.abort();
                    callback([]);
                };
                if (request) {
                    pending.add(cancel);
                }
                fetch(url, { headers: { Accept: 'application/json' }, signal: request?.signal })
                    .then((response) => {
                        if (!response.ok) throw new Error(`Lookup failed: ${response.status}`);
                        return response.json();
                    })
                    .then((json) => {
                        if (request?.signal.aborted) {
                            return;
                        }
                        if (paginated && json.pagination?.more) {
                            const nextUrl = new URL(url);
                            const page = Number(url.searchParams.get('page') || 1);
                            nextUrl.searchParams.set('page', String(page + 1));
                            this.setNextUrl(query, nextUrl);
                        }
                        callback(Array.isArray(json.results) ? json.results : []);
                    })
                    .catch(() => {
                        if (!request?.signal.aborted) {
                            callback([]);
                        }
                    })
                    .finally(() => pending.delete(cancel));
            },
            render: {
                option(item, escape) {
                    const label = escape(formatLabel(item, labelFields));
                    const isSelected = String(item.id) === String(this.getValue());

                    return isSelected
                        ? `<div class="uk-text-bold">${label}</div>`
                        : `<div>${label}</div>`;
                },
                item(item, escape) {
                    return `<div>${escape(formatLabel(item, labelFields))}</div>`;
                },
            },
        });
        control.wrapper.classList.remove('uk-select');
        if (parent) {
            if (!parent.value) {
                control.disable();
            }
            parent.addEventListener('change', () => {
                control.blur();
                pending.forEach((cancel) => cancel());
                pending.clear();
                control.clear();
                control.clearOptions();
                control.clearPagination?.();
                control.setTextboxValue();
                control.wrapper.classList.remove('preloaded');
                lastLookupQuery = '';
                if (parent.value) {
                    control.enable();
                } else {
                    control.disable();
                }
            });
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLookupSelects);
} else {
    initLookupSelects();
}

Alpine.start();
