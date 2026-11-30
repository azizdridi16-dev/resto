/**
 * Site-wide helpers: cart badge updates, AJAX add-to-cart on menu cards,
 * quantity forms, and smooth UX feedback (toasts).
 */
(function () {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content;

    /* --------- toast --------- */
    function toast(message, type = 'success') {
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.cssText = 'position:fixed;top:76px;right:16px;z-index:1090;display:flex;flex-direction:column;gap:8px;';
            document.body.appendChild(container);
        }

        const el = document.createElement('div');
        el.className = 'alert alert-' + type + ' shadow-sm mb-0 py-2 px-3';
        el.style.minWidth = '240px';
        el.setAttribute('role', 'status');
        el.textContent = message;
        container.appendChild(el);

        setTimeout(() => {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 400);
        }, 2600);
    }

    function updateBadge(count) {
        const badge = document.getElementById('cartCount');
        if (!badge) return;
        badge.textContent = count;
        badge.style.display = count > 0 ? '' : 'none';
    }

    /* --------- AJAX add-to-cart (menu cards, product lists) --------- */
    document.addEventListener('submit', function (e) {
        const form = e.target.closest('form.ajax-add');
        if (!form) return;

        e.preventDefault();

        const button = form.querySelector('[type="submit"]');
        const original = button ? button.innerHTML : '';

        if (button) {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
        }

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: new FormData(form),
        })
            .then((r) => r.json())
            .then((data) => {
                if (data.success) {
                    updateBadge(data.count);
                    toast(data.message || 'Ajouté au panier 🛒');
                    if (button) {
                        button.innerHTML = '✅ Ajouté';
                        setTimeout(() => {
                            button.innerHTML = original;
                            button.disabled = false;
                        }, 1400);
                    }
                } else {
                    toast(data.message || 'Impossible d\'ajouter cet article.', 'danger');
                    if (button) {
                        button.innerHTML = original;
                        button.disabled = false;
                    }
                }
            })
            .catch(() => {
                toast('Erreur réseau — réessayez.', 'danger');
                if (button) {
                    button.innerHTML = original;
                    button.disabled = false;
                }
            });
    });

    /* --------- cart quantity steppers --------- */
    document.addEventListener('click', function (e) {
        const stepper = e.target.closest('[data-step]');
        if (!stepper) return;

        const input = document.getElementById(stepper.dataset.target);
        if (!input) return;

        const step = parseInt(stepper.dataset.step, 10);
        const min = parseInt(input.min || '0', 10);
        const max = parseInt(input.max || '99', 10);

        input.value = Math.min(max, Math.max(min, parseInt(input.value || '1', 10) + step));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    /* --------- checkout: toggle delivery fields (progressive, no JS = server validates) --------- */
    const modeRadios = document.querySelectorAll('input[name="fulfillment_type"]');
    if (modeRadios.length) {
        const updateMode = () => {
            const mode = document.querySelector('input[name="fulfillment_type"]:checked')?.value;
            document.querySelectorAll('[data-delivery-only]').forEach((el) => {
                el.classList.toggle('d-none', mode !== 'delivery');
                el.querySelectorAll('input, select, textarea').forEach((f) => {
                    f.disabled = mode !== 'delivery';
                    if (mode !== 'delivery') f.value = '';
                });
            });
            document.querySelectorAll('[data-pickup-only]').forEach((el) => {
                el.classList.toggle('d-none', mode !== 'pickup');
            });
            updateTotal();
        };

        modeRadios.forEach((r) => r.addEventListener('change', updateMode));

        // Live total = subtotal + selected zone fee (server remains authoritative)
        function updateTotal() {
            const subtotal = parseFloat(document.getElementById('subtotal')?.dataset.value || '0');
            const zoneId = document.getElementById('delivery_zone_id')?.value;
            const feeEl = document.getElementById('delivery-fee');
            const totalEl = document.getElementById('total-amount');

            let fee = 0;
            if (zoneId) {
                const option = document.querySelector(`#delivery_zone_id option[value="${zoneId}"]`);
                fee = parseFloat(option?.dataset.fee || '0');
            }

            const mode = document.querySelector('input[name="fulfillment_type"]:checked')?.value;
            if (mode !== 'delivery') fee = 0;

            if (feeEl) feeEl.textContent = fee.toFixed(3).replace('.', ',') + ' DT';
            if (totalEl) totalEl.textContent = (subtotal + fee).toFixed(3).replace('.', ',') + ' DT';
        }

        document.getElementById('delivery_zone_id')?.addEventListener('change', updateTotal);
        updateMode();
    }

    /* --------- live customer order tracking --------- */
    const tracking = document.getElementById('order-tracking');
    if (tracking) {
        const badge = document.getElementById('order-status-badge');
        const timeline = document.getElementById('order-timeline');
        const dispatchStatus = document.getElementById('delivery-dispatch-status');
        const notifyButton = document.getElementById('order-notifications');
        const notifyStatus = document.getElementById('order-notification-status');
        let currentStatus = badge?.textContent.trim();

        notifyButton?.addEventListener('click', async () => {
            if (!('Notification' in window)) {
                notifyStatus.textContent = 'Les notifications ne sont pas prises en charge par ce navigateur.';
                return;
            }
            const permission = await Notification.requestPermission();
            notifyStatus.textContent = permission === 'granted'
                ? 'Vous serez averti des changements tant que cette page reste ouverte.'
                : 'Autorisation refusée. Gardez cette page ouverte pour voir les mises à jour.';
            if (permission === 'granted') notifyButton.textContent = '✅ Notifications activées';
        });

        const refreshOrder = () => fetch(tracking.dataset.statusUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        })
            .then((response) => response.ok ? response.json() : Promise.reject(new Error('Suivi de commande momentanément indisponible.')))
            .then((data) => {
                if (badge && data.label !== currentStatus) {
                    if ('Notification' in window && Notification.permission === 'granted') {
                        new Notification('Mise à jour de votre commande', { body: data.label });
                    }
                    currentStatus = data.label;
                    badge.textContent = data.label;
                    badge.className = 'badge badge-status fs-6 bg-' + ({
                        received: 'secondary', confirmed: 'info', preparing: 'primary',
                        ready: 'warning', delivering: 'success', done: 'dark', cancelled: 'danger',
                    }[data.status] || 'secondary');
                }
                if (dispatchStatus) {
                    dispatchStatus.textContent = data.status === 'delivering'
                        ? 'Votre livreur est en route.'
                        : (data.courier_assigned
                            ? 'Un livreur est affecté à votre commande.'
                            : 'Nous recherchons un livreur disponible à proximité.');
                }
                if (timeline) {
                    timeline.replaceChildren(...data.timeline.map((step) => {
                        const item = document.createElement('li');
                        item.className = (step.done ? 'done ' : '') + (step.current ? 'current' : '');
                        const title = document.createElement('div');
                        title.className = 'step-title';
                        title.textContent = step.label;
                        item.appendChild(title);
                        if (step.current) {
                            const caption = document.createElement('small');
                            caption.className = 'text-muted';
                            caption.textContent = 'Étape en cours';
                            item.appendChild(caption);
                        }
                        return item;
                    }));
                }
            })
            .catch((error) => {
                if (notifyStatus) notifyStatus.textContent = error.message;
            });

        window.setInterval(refreshOrder, 10000);
    }

    window.__restoToast = toast;
})();
