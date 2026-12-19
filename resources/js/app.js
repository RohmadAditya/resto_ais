import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import $ from 'jquery';
import DataTable from 'datatables.net';

window.Alpine = Alpine;
window.Chart = Chart;
window.$ = window.jQuery = $;
window.DataTable = DataTable;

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

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach(ensureIdempotencyKey);
});

// Event delegation agar form di dalam baris dinamis DataTables & modal reusable tetap aman
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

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

