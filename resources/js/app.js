import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Global Guard Button Save & Auto Idempotency Key (PRD BAB 3.4 & BAB 5)
document.addEventListener('DOMContentLoaded', () => {
    const generateUuid = () => {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'idem-' + Date.now() + '-' + Math.random().toString(36).substring(2, 10);
    };

    document.querySelectorAll('form').forEach((form) => {
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return;

        // Inject hidden idempotency key if not already present
        if (!form.querySelector('input[name="_idempotency_key"]')) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_idempotency_key';
            input.value = generateUuid();
            form.appendChild(input);
        }

        let isSubmitting = false;

        form.addEventListener('submit', (e) => {
            if (isSubmitting) {
                e.preventDefault();
                return false;
            }

            // Skip guard if form explicitly opts out
            if (form.dataset.noGuard === 'true') return;

            isSubmitting = true;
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
    });
});

Alpine.start();
