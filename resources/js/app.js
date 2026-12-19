import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import $ from 'jquery';
import DataTable from 'datatables.net';
import select2 from 'select2';
import AutoNumeric from 'autonumeric';

window.Alpine = Alpine;
window.Chart = Chart;
window.$ = window.jQuery = $;
window.DataTable = DataTable;
window.AutoNumeric = AutoNumeric;

// Registrasi plugin Select2 pada instance jQuery yang di-bundle Vite
select2(window, $);

// =========================================================================
// AutoNumeric Global Setup (Format Indonesia: 1.500.000,50)
// =========================================================================
const anInstances = new WeakMap();
const anHiddenInputs = new WeakMap();

const anPresets = {
    currency: {
        digitGroupSeparator: '.',
        decimalCharacter: ',',
        decimalPlaces: 0,
        minimumValue: '0',
        emptyInputBehavior: 'zero',
        modifyValueOnWheel: false,
        watchExternalChanges: false,
    },
    'currency-signed': {
        digitGroupSeparator: '.',
        decimalCharacter: ',',
        decimalPlaces: 0,
        minimumValue: '-999999999999',
        maximumValue: '999999999999',
        emptyInputBehavior: 'zero',
        modifyValueOnWheel: false,
        watchExternalChanges: false,
    },
    integer: {
        digitGroupSeparator: '.',
        decimalCharacter: ',',
        decimalPlaces: 0,
        minimumValue: '0',
        emptyInputBehavior: 'null',
        modifyValueOnWheel: false,
        watchExternalChanges: false,
    },
    decimal: {
        digitGroupSeparator: '.',
        decimalCharacter: ',',
        decimalPlaces: 2,
        decimalPlacesShownOnFocus: 2,
        decimalPlacesShownOnBlur: 2,
        minimumValue: '0',
        emptyInputBehavior: 'null',
        modifyValueOnWheel: false,
        watchExternalChanges: false,
    },
};

const syncAnHidden = (el) => {
    const an = anInstances.get(el);
    const hidden = anHiddenInputs.get(el);
    if (!an || !hidden) return;
    hidden.value = an.getNumericString();
};

window.initAutoNumeric = (el, presetOverride = null, optionsOverride = {}) => {
    if (!el) return null;
    if (anInstances.has(el)) return anInstances.get(el);

    const presetName = presetOverride || el.dataset.autonumeric || 'integer';
    const baseOptions = anPresets[presetName] || anPresets.integer;
    const opts = { ...baseOptions, ...optionsOverride };

    if (el.dataset.min !== undefined && el.dataset.min !== '') {
        opts.minimumValue = String(el.dataset.min);
    }
    if (el.dataset.max !== undefined && el.dataset.max !== '') {
        opts.maximumValue = String(el.dataset.max);
    }
    if (el.dataset.decimalPlaces !== undefined && el.dataset.decimalPlaces !== '') {
        const dp = parseInt(el.dataset.decimalPlaces, 10);
        if (!Number.isNaN(dp)) {
            opts.decimalPlaces = dp;
            opts.decimalPlacesShownOnFocus = dp;
            opts.decimalPlacesShownOnBlur = dp;
        }
    }

    // AutoNumeric melempar error jika emptyInputBehavior === 'zero' tetapi 0 berada di luar [minimumValue, maximumValue]
    if (
        opts.emptyInputBehavior === 'zero' &&
        (Number(opts.minimumValue) > 0 || Number(opts.maximumValue) < 0)
    ) {
        opts.emptyInputBehavior = 'null';
    }

    // Normalize nilai awal dari blade (contoh "1500000.00" atau "10.50")
    const rawInitial = el.value;
    const an = new AutoNumeric(el, opts);
    anInstances.set(el, an);

    // Jika input memiliki attribute name, pindahkan ke companion hidden input
    // agar server selalu menerima angka mentah (contoh: "1500000" / "12.5").
    // Dilakukan setelah AutoNumeric berhasil diinisialisasi agar name tidak hilang jika gagal.
    const fieldName = el.getAttribute('name');
    if (fieldName) {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = fieldName;
        hidden.dataset.anHiddenFor = fieldName;
        el.removeAttribute('name');
        el.insertAdjacentElement('afterend', hidden);
        anHiddenInputs.set(el, hidden);
    }

    if (rawInitial !== '' && rawInitial !== null && rawInitial !== undefined) {
        an.set(rawInitial);
    }
    syncAnHidden(el);

    const emitChange = () => {
        syncAnHidden(el);
        el.dispatchEvent(new CustomEvent('an-change', {
            bubbles: true,
            detail: {
                value: an.getNumber() ?? 0,
                raw: an.getNumericString(),
            },
        }));
    };

    el.addEventListener('autoNumeric:rawValueModified', emitChange);
    el.addEventListener('input', () => syncAnHidden(el));
    el.addEventListener('change', emitChange);
    el.addEventListener('blur', () => syncAnHidden(el));

    return an;
};

window.setAutoNumericValue = (el, value, opts = {}) => {
    if (!el) return;
    const an = window.initAutoNumeric(el);
    if (!an) return;

    const updateOpts = {};
    if (opts.min !== undefined && opts.min !== null && opts.min !== '') {
        updateOpts.minimumValue = String(opts.min);
    }
    if (opts.max !== undefined && opts.max !== null && opts.max !== '') {
        updateOpts.maximumValue = String(opts.max);
    }
    if (Object.keys(updateOpts).length > 0) {
        const settings = an.getSettings();
        const nextMin = updateOpts.minimumValue !== undefined ? Number(updateOpts.minimumValue) : Number(settings.minimumValue);
        const nextMax = updateOpts.maximumValue !== undefined ? Number(updateOpts.maximumValue) : Number(settings.maximumValue);
        if (settings.emptyInputBehavior === 'zero' && (nextMin > 0 || nextMax < 0)) {
            updateOpts.emptyInputBehavior = 'null';
        }
        an.update(updateOpts);
    }

    if (value === null || value === undefined || value === '') {
        an.clear();
    } else {
        an.set(value);
    }
    syncAnHidden(el);
};

window.getAutoNumericValue = (el) => {
    if (!el) return 0;
    const an = anInstances.get(el);
    if (!an) return Number(el.value) || 0;
    const val = an.getNumber();
    return Number.isNaN(val) || val === null ? 0 : val;
};

window.initAllAutoNumeric = (root = document) => {
    root.querySelectorAll('[data-autonumeric]').forEach((el) => {
        window.initAutoNumeric(el);
    });
};

// =========================================================================
// Select2 Global Setup (Bahasa Indonesia + Bridge Alpine.js & DataTables)
// =========================================================================
const s2IndonesianLanguage = {
    noResults: () => 'Data tidak ditemukan',
    searching: () => 'Mencari...',
    inputTooShort: (args) => `Ketik minimal ${args.minimum - args.input.length} karakter lagi`,
    loadingMore: () => 'Memuat lebih banyak...',
    removeAllItems: () => 'Hapus semua pilihan',
};

window.initSelect2 = (el, optionsOverride = {}) => {
    if (!el || el.tagName !== 'SELECT') return null;
    if (el.dataset.noSelect2 !== undefined) return null;
    if (el.closest('.dt-length')) return null;

    const $el = $(el);
    if ($el.hasClass('select2-hidden-accessible')) return $el;

    const isFilter = el.classList.contains('dt-filter') || el.closest('form[method="GET"]') !== null;
    const isTextSm = el.classList.contains('text-sm');
    const modalContainer = el.closest('.fixed.inset-0');

    const opts = {
        width: el.classList.contains('w-full') ? '100%' : 'style',
        language: s2IndonesianLanguage,
        minimumResultsForSearch: 0,
        selectionCssClass: isTextSm ? 's2-sm' : (isFilter ? 's2-filter' : ''),
        ...optionsOverride,
    };

    if (modalContainer) {
        opts.dropdownParent = $(modalContainer);
    }

    if (el.dataset.placeholder) {
        opts.placeholder = el.dataset.placeholder;
    }

    $el.select2(opts);

    // Tambah class sizing pada wrapper .select2-container agar seragam dengan input Tailwind
    const $container = $el.next('.select2-container');
    if (isTextSm) $container.addClass('s2-sm');
    if (isFilter) $container.addClass('s2-filter');
    if (el.classList.contains('w-full')) $container.css('width', '100%');

    // Bridge event jQuery Select2 -> native DOM change event agar Alpine x-model & filter DataTables aktif
    let syncing = false;
    $el.on('select2:select select2:unselect select2:clear', () => {
        if (syncing) return;
        syncing = true;
        el.dispatchEvent(new Event('change', { bubbles: true }));
        syncing = false;
    });

    return $el;
};

window.setSelect2Value = (el, value) => {
    if (!el) return;
    el.value = value ?? '';
    const $el = $(el);
    if ($el.hasClass('select2-hidden-accessible')) {
        $el.trigger('change.select2');
    }
};

window.initAllSelect2 = (root = document) => {
    root.querySelectorAll('select').forEach((el) => {
        window.initSelect2(el);
    });
};

// =========================================================================
// DataTables Server-Side Global Setup
// =========================================================================
DataTable.ext.errMode = 'none';

const dtIndonesianLanguage = {
    processing: 'Memuat data...',
    search: 'Cari:',
    searchPlaceholder: 'Ketik kata kunci...',
    lengthMenu: 'Tampilkan _MENU_ data',
    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data yang tersedia',
    infoFiltered: '(difilter dari _MAX_ total data)',
    loadingRecords: 'Memuat...',
    zeroRecords: 'Tidak ada data yang cocok dengan pencarian atau filter.',
    emptyTable: 'Belum ada data tersedia.',
    paginate: {
        first: 'Awal',
        previous: 'Sebelumnya',
        next: 'Berikutnya',
        last: 'Akhir',
    },
};

/**
 * Helper global untuk inisialisasi DataTables mode server-side.
 *
 * @param {string|HTMLElement} selector
 * @param {Object} options
 */
window.initServerDataTable = (selector, options = {}) => {
    const el = typeof selector === 'string' ? document.querySelector(selector) : selector;
    if (!el) return null;

    const {
        ajaxUrl,
        extraData,
        columns = [],
        order = [],
        pageLength = 10,
        language = {},
        ...rest
    } = options;

    const config = {
        processing: true,
        serverSide: true,
        autoWidth: false,
        searchDelay: 350,
        pageLength,
        lengthMenu: [10, 25, 50, 100],
        order,
        columns,
        layout: {
            topStart: 'pageLength',
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging',
        },
        language: {
            ...dtIndonesianLanguage,
            ...language,
        },
        ajax: {
            url: ajaxUrl || window.location.pathname,
            type: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
            },
            data: (d) => {
                if (typeof extraData === 'function') {
                    extraData(d);
                }
            },
            error: (xhr) => {
                console.error('DataTables AJAX error:', xhr.status, xhr.responseText);
            },
        },
        ...rest,
    };

    const table = new DataTable(el, config);

    el.addEventListener('error.dt', (e, settings, techNote, message) => {
        console.error('DataTables error:', message);
    });

    return table;
};

/**
 * Helper binding filter input/select/checkbox ke reload DataTable.
 */
window.bindDataTableFilters = (table, filterSelector, resetSelector = null) => {
    if (!table) return;

    const reload = () => table.ajax.reload();

    document.querySelectorAll(filterSelector).forEach((el) => {
        const eventType = el.tagName === 'INPUT' && el.type === 'text' ? 'input' : 'change';
        el.addEventListener(eventType, reload);
    });

    if (resetSelector) {
        const resetBtn = document.querySelector(resetSelector);
        if (resetBtn) {
            resetBtn.addEventListener('click', (e) => {
                e.preventDefault();
                document.querySelectorAll(filterSelector).forEach((el) => {
                    if (el.type === 'checkbox' || el.type === 'radio') {
                        el.checked = false;
                    } else {
                        el.value = '';
                        if (el.tagName === 'SELECT') {
                            $(el).trigger('change.select2');
                        }
                    }
                });
                reload();
            });
        }
    }
};

// Global Guard Button Save & Auto Idempotency Key (PRD BAB 3.4 & BAB 5)
const generateUuid = () => {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }
    return 'idem-' + Date.now() + '-' + Math.random().toString(36).substring(2, 10);
};

const ensureIdempotencyKey = (form) => {
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET') return;

    if (!form.querySelector('input[name="_idempotency_key"]')) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = '_idempotency_key';
        input.value = generateUuid();
        form.appendChild(input);
    }
};

window.resetModalFormState = (form) => {
    if (!(form instanceof HTMLFormElement)) return;
    delete form.dataset.isSubmitting;
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.disabled = false;
        btn.classList.remove('opacity-70', 'cursor-not-allowed');
        if (btn.tagName === 'BUTTON' && btn.dataset.originalHtml) {
            btn.innerHTML = btn.dataset.originalHtml;
        }
    });
    const idemInput = form.querySelector('input[name="_idempotency_key"]');
    if (idemInput) {
        idemInput.value = generateUuid();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    window.initAllAutoNumeric(document);
    window.initAllSelect2(document);
    document.querySelectorAll('form').forEach(ensureIdempotencyKey);
});

// Event delegation agar form di dalam baris dinamis DataTables & modal reusable tetap aman
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

    // Pastikan seluruh hidden input AutoNumeric tersinkron sebelum submit
    form.querySelectorAll('[data-autonumeric]').forEach(syncAnHidden);

    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET') return;

    ensureIdempotencyKey(form);

    if (form.dataset.noGuard === 'true') return;

    if (form.dataset.isSubmitting === 'true') {
        e.preventDefault();
        return false;
    }

    form.dataset.isSubmitting = 'true';
    const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitButtons.forEach((btn) => {
        btn.disabled = true;
        btn.classList.add('opacity-70', 'cursor-not-allowed');
        const label = btn.dataset.loadingText || 'Memproses...';
        if (btn.tagName === 'BUTTON') {
            btn.dataset.originalHtml = btn.innerHTML;
            btn.innerHTML = `<svg class="animate-spin -ml-0.5 mr-2 h-4 w-4 inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>${label}`;
        }
    });
});

Alpine.start();


