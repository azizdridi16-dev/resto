/**
 * Chatbot widget — renders messages, product recommendation cards,
 * quick replies and handles "add to cart" from inside the conversation.
 *
 * Works with the /api/chat endpoint (session-based context on the server).
 */
(function () {
    'use strict';

    const root = document.getElementById('chatbot-root');
    if (!root) return;

    const panel = document.getElementById('chatbot-panel');
    const toggle = document.getElementById('chatbot-toggle');
    const closeBtn = document.getElementById('chatbot-close');
    const resetBtn = document.getElementById('chatbot-reset');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-text');
    const sendBtn = document.getElementById('chatbot-send');
    const messagesEl = document.getElementById('chatbot-messages');
    const quickEl = document.getElementById('chatbot-quick');

    const URLS = {
        chat: root.dataset.chatUrl,
        reset: root.dataset.resetUrl,
        cart: root.dataset.cartUrl,
    };
    const CSRF = root.dataset.csrf;

    let opened = false;
    let busy = false;
    let greeted = false;

    /* ---------------- panel open/close ---------------- */

    function openPanel() {
        opened = true;
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        input.focus();
        if (!greeted) {
            greeted = true;
            pushMessage(
                'bot',
                "Bonjour 👋 Je suis l'assistant du " + (document.title.split('—')[0].trim() || 'restaurant') +
                    " !\nDites-moi votre envie (« un végétarien moins de 15 DT », « une pizza », « quelque chose de piquant »…) et je vous trouve les meilleures offres."
            );
            setQuickReplies(['🌟 Mes coups de cœur', '🥗 Un plat végétarien', '🍕 Une pizza', '💰 Moins de 10 DT', '🕐 Vos horaires']);
        }
    }

    function closePanel() {
        opened = false;
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    }

    toggle.addEventListener('click', () => (opened ? closePanel() : openPanel()));
    closeBtn.addEventListener('click', closePanel);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && opened) closePanel();
    });

    /* ---------------- rendering ---------------- */

    function scrollDown() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function pushMessage(role, text, opts = {}) {
        const div = document.createElement('div');
        div.className = 'chat-msg ' + role;

        if (opts.html) {
            div.innerHTML = text;
        } else {
            div.textContent = text;
        }

        messagesEl.appendChild(div);
        scrollDown();
        return div;
    }

    function showTyping() {
        const div = document.createElement('div');
        div.className = 'chat-msg bot';
        div.id = 'chat-typing';
        div.innerHTML = '<span class="chat-typing"><span></span><span></span><span></span></span>';
        messagesEl.appendChild(div);
        scrollDown();
    }

    function hideTyping() {
        const el = document.getElementById('chat-typing');
        if (el) el.remove();
    }

    function setQuickReplies(replies) {
        quickEl.innerHTML = '';
        (replies || []).forEach((label) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'chat-quick-btn';
            btn.textContent = label;
            btn.addEventListener('click', () => send(label));
            quickEl.appendChild(btn);
        });
    }

    function renderProductCard(product) {
        const card = document.createElement('div');
        card.className = 'chat-card';

        const tags = (product.tags || []).map((t) => `<span class="chat-chip">${escapeHtml(t)}</span>`).join('');
        const reasons = (product.reasons || []).map((r) => `<span class="chat-chip">✓ ${escapeHtml(r)}</span>`).join('');

        card.innerHTML = `
            <div class="chat-card-top">
                <img src="${escapeAttr(product.image)}" alt="${escapeAttr(product.name)}" loading="lazy">
                <div class="chat-card-body">
                    <div class="chat-card-name">${escapeHtml(product.name)}</div>
                    <div class="chat-card-price">${escapeHtml(product.price_formatted)}</div>
                    ${product.restaurant ? `<div class="chat-card-shop">🏪 ${escapeHtml(product.restaurant)}</div>` : ''}
                    <div class="chat-card-desc">${escapeHtml(product.description || '')}</div>
                    <div class="chat-card-reasons">${tags}${reasons}</div>
                </div>
            </div>
            <div class="chat-card-actions">
                <button type="button" class="btn btn-warning btn-sm fw-semibold" data-add="${product.id}">
                    🛒 Ajouter
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-detail="${product.id}">
                    Voir
                </button>
            </div>`;

        card.querySelector('[data-add]').addEventListener('click', (e) => addToCart(product, e.currentTarget));
        card.querySelector('[data-detail]').addEventListener('click', () => {
            send('disponible ' + product.name);
        });

        messagesEl.appendChild(card);
        scrollDown();
    }

    /* ---------------- cart integration ---------------- */

    function addToCart(product, button) {
        if (button.disabled) return;
        button.disabled = true;
        button.textContent = '⏳…';

        fetch(URLS.cart, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ product_id: product.id, quantity: 1 }),
        })
            .then((r) => r.json())
            .then((data) => {
                if (data.success) {
                    button.textContent = '✅ Ajouté';
                    button.classList.remove('btn-warning');
                    button.classList.add('btn-success');
                    updateCartBadge(data.count);
                    pushMessage('bot', `Excellent choix ! « ${product.name} » est dans votre panier 🛒\nTotal panier : ${fmt(data.subtotal)} DT — validez votre commande quand vous êtes prêt.`);
                    setQuickReplies(['🛒 Voir mon panier', '➕ Ajouter autre chose', '✉️ Nous contacter']);
                } else {
                    button.disabled = false;
                    button.textContent = '🛒 Ajouter';
                    pushMessage('bot', data.message || 'Désolé, ce produit n\'est plus disponible.');
                }
            })
            .catch(() => {
                button.disabled = false;
                button.textContent = '🛒 Ajouter';
                pushMessage('bot', '⚠️ Une erreur est survenue. Réessayez dans un instant.');
            });
    }

    function updateCartBadge(count) {
        const badge = document.getElementById('cartCount');
        if (!badge) return;
        badge.textContent = count;
        badge.style.display = count > 0 ? '' : 'none';
    }

    /* ---------------- send / receive ---------------- */

    function send(text) {
        text = (text || '').trim();
        if (!text || busy) return;

        // Quick-reply shortcuts → real navigation when they are pure links
        const nav = matchNavigation(text);
        if (nav) {
            window.location.href = nav;
            return;
        }

        pushMessage('user', text);
        setQuickReplies([]);
        input.value = '';
        busy = true;
        sendBtn.disabled = true;
        showTyping();

        // "voir le panier" style shortcuts handled client-side for speed
        if (/^🛒?\s*voir mon panier$/i.test(text)) {
            window.location.href = '/panier';
            return;
        }

        fetch(URLS.chat, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ message: text }),
        })
            .then((r) => {
                if (!r.ok) throw new Error('http');
                return r.json();
            })
            .then((data) => {
                hideTyping();

                // Render markdown-ish emphasis safely
                const html = escapeHtml(data.reply || '')
                    .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                    .replace(/↳ /g, '↳ ');
                pushMessage('bot', html, { html: true });

                (data.products || []).forEach(renderProductCard);
                setQuickReplies(data.quick_replies || []);

                if (data.action && data.action.type === 'link' && data.action.url) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'chat-quick-btn';
                    btn.textContent = '➡️ Ouvrir';
                    btn.addEventListener('click', () => (window.location.href = data.action.url));
                    quickEl.prepend(btn);
                }
            })
            .catch(() => {
                hideTyping();
                pushMessage('bot', '⚠️ Je ne peux pas répondre pour le moment. Réessayez dans un instant, ou consultez la carte directement.');
                setQuickReplies(['📖 Voir la carte']);
            })
            .finally(() => {
                busy = false;
                sendBtn.disabled = false;
                input.focus();
            });
    }

    function matchNavigation(text) {
        const t = text.toLowerCase();
        if (t.includes('contacter')) return '/contact';
        if (t.includes('réserver') || t.includes('reserver') || t.includes('réservation')) {
            if (t.includes('maintenant') || t.includes('ouvrir') || t.includes('page')) return '/contact';
        }
        if (t.includes('toute la carte') || t === '📖 voir la carte') return '/carte';
        if (t.includes('commander maintenant') || t.includes('passer commande')) return '/panier';
        return null;
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        send(input.value);
    });

    resetBtn.addEventListener('click', () => {
        fetch(URLS.reset, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        }).catch(() => {});
        messagesEl.innerHTML = '';
        greeted = false;
        openPanel();
    });

    /* ---------------- helpers ---------------- */

    function escapeHtml(s) {
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function escapeAttr(s) {
        return escapeHtml(s).replace(/'/g, '&#39;');
    }

    function fmt(n) {
        return Number(n).toFixed(3).replace('.', ',');
    }
})();
