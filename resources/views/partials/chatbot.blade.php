{{-- Customer chatbot: floating widget present on every public page. --}}
<div id="chatbot-root"
     data-chat-url="{{ route('chatbot.chat') }}"
     data-reset-url="{{ route('chatbot.reset') }}"
     data-cart-url="{{ route('cart.add') }}"
     data-csrf="{{ csrf_token() }}">

    <button id="chatbot-toggle" class="chatbot-fab" aria-label="Ouvrir l'assistant de recommandation"
            aria-expanded="false" aria-controls="chatbot-panel">
        <span class="chatbot-fab-icon" id="chatbot-fab-icon">💬</span>
        <span class="chatbot-fab-label">Assistant</span>
    </button>

    <div id="chatbot-panel" class="chatbot-panel" role="dialog" aria-label="Assistant de recommandation" hidden>
        <header class="chatbot-header">
            <div class="d-flex align-items-center gap-2">
                <span class="chatbot-avatar">🤖</span>
                <div>
                    <strong>Assistant {{ $siteName ?? '' }}</strong>
                    <div class="chatbot-status">
                        <span class="chatbot-dot"></span> En ligne — suggestions en temps réel
                        @if(config('services.gemini.api_key'))
                            <br>Les réponses conversationnelles peuvent être traitées par Google Gemini.
                        @endif
                    </div>
                </div>
            </div>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-sm btn-link text-white p-1" id="chatbot-reset"
                        title="Recommencer la conversation" aria-label="Recommencer">↻</button>
                <button type="button" class="btn btn-sm btn-link text-white p-1" id="chatbot-close"
                        aria-label="Fermer">✕</button>
            </div>
        </header>

        <div class="chatbot-messages" id="chatbot-messages" aria-live="polite"></div>

        <div class="chatbot-quick" id="chatbot-quick"></div>

        <form class="chatbot-input" id="chatbot-form" autocomplete="off">
            <label for="chatbot-text" class="visually-hidden">Votre message</label>
            <input type="text" id="chatbot-text" name="message" maxlength="500" required
                   placeholder="Ex : un végétarien moins de 15 DT…" class="form-control">
            <button type="submit" class="btn btn-warning fw-semibold" id="chatbot-send" aria-label="Envoyer">➤</button>
        </form>
    </div>
</div>

<style>
.chatbot-fab {
    position: fixed; bottom: 22px; right: 22px; z-index: 1080;
    display: flex; align-items: center; gap: .5rem;
    border: none; border-radius: 999px; padding: .7rem 1.1rem;
    background: linear-gradient(135deg, #ff8a3d, #ff4e50);
    color: #fff; font-weight: 600; font-size: .95rem;
    box-shadow: 0 10px 25px rgba(255, 78, 80, .4);
    cursor: pointer; transition: transform .18s ease, box-shadow .18s ease;
}
.chatbot-fab:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(255, 78, 80, .5); }
.chatbot-fab-icon { font-size: 1.35rem; }

.chatbot-panel {
    position: fixed; bottom: 92px; right: 22px; z-index: 1081;
    width: min(390px, calc(100vw - 32px));
    height: min(600px, calc(100vh - 140px));
    background: #fff; border-radius: 18px; overflow: hidden;
    box-shadow: 0 25px 60px rgba(0,0,0,.35);
    display: flex; flex-direction: column;
    animation: chatIn .22s ease;
}
@keyframes chatIn { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

.chatbot-header {
    background: linear-gradient(135deg, #2b1d16, #7a4a2b);
    color: #fff; padding: .85rem 1rem; display: flex;
    align-items: center; justify-content: space-between;
}
.chatbot-avatar {
    background: rgba(255,255,255,.18); border-radius: 50%;
    width: 40px; height: 40px; display: grid; place-items: center; font-size: 1.2rem;
}
.chatbot-status { font-size: .72rem; opacity: .85; }
.chatbot-dot {
    display: inline-block; width: 7px; height: 7px; border-radius: 50%;
    background: #4ade80; margin-right: 4px;
}

.chatbot-messages {
    flex: 1; overflow-y: auto; padding: 1rem;
    background: #faf7f2; display: flex; flex-direction: column; gap: .6rem;
}
.chat-msg { max-width: 86%; padding: .6rem .8rem; border-radius: 14px; font-size: .88rem; line-height: 1.45; white-space: pre-line; }
.chat-msg.bot { background: #fff; border: 1px solid #efe6db; border-bottom-left-radius: 4px; align-self: flex-start; }
.chat-msg.user { background: linear-gradient(135deg, #ff8a3d, #ff4e50); color: #fff; border-bottom-right-radius: 4px; align-self: flex-end; }
.chat-msg strong { color: #b3541e; }
.chat-msg.user strong { color: #fff; }

.chat-typing { display: inline-flex; gap: 4px; align-items: center; }
.chat-typing span {
    width: 7px; height: 7px; background: #c9b8a8; border-radius: 50%;
    animation: blink 1.2s infinite both;
}
.chat-typing span:nth-child(2) { animation-delay: .2s; }
.chat-typing span:nth-child(3) { animation-delay: .4s; }
@keyframes blink { 0%, 80%, 100% { opacity: .3; transform: scale(.8);} 40% { opacity: 1; transform: scale(1);} }

.chat-card {
    background: #fff; border: 1px solid #efe6db; border-radius: 14px;
    overflow: hidden; align-self: stretch; animation: chatIn .2s ease;
}
.chat-card-top { display: flex; gap: .7rem; padding: .65rem; }
.chat-card img { width: 74px; height: 56px; object-fit: cover; border-radius: 9px; flex-shrink: 0; }
.chat-card-body { flex: 1; min-width: 0; }
.chat-card-name { font-weight: 700; font-size: .87rem; color: #2b1d16; }
.chat-card-price { color: #c2410c; font-weight: 700; font-size: .92rem; }
.chat-card-shop { color: #8a7a6d; font-size: .74rem; font-weight: 600; margin-top: 2px; }
.chat-card-desc { font-size: .76rem; color: #7c6a5c; margin: 2px 0; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.chat-card-reasons { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
.chat-chip { font-size: .68rem; background: #fdf0e3; color: #b3541e; border-radius: 999px; padding: 2px 7px; font-weight: 600; }
.chat-card-actions { display: flex; gap: .5rem; padding: 0 .65rem .65rem; }
.chat-card-actions .btn { flex: 1; font-size: .8rem; padding: .3rem .6rem; }

.chatbot-quick { display: flex; flex-wrap: wrap; gap: .4rem; padding: .55rem .8rem; background: #fff; border-top: 1px solid #f1e9e0; }
.chat-quick-btn {
    border: 1px solid #f0c9a6; background: #fff7f0; color: #b3541e;
    border-radius: 999px; padding: .28rem .7rem; font-size: .78rem; font-weight: 600;
    cursor: pointer; transition: all .15s ease;
}
.chat-quick-btn:hover { background: #ff8a3d; color: #fff; border-color: #ff8a3d; }

.chatbot-input { display: flex; gap: .5rem; padding: .6rem .7rem; background: #fff; border-top: 1px solid #f1e9e0; }
.chatbot-input .form-control { border-radius: 999px; background: #f7f2ec; border-color: transparent; font-size: .88rem; }
.chatbot-input .form-control:focus { background: #fff; border-color: #ff8a3d; box-shadow: 0 0 0 .2rem rgba(255,138,61,.25); }
.chatbot-input .btn { border-radius: 50%; width: 42px; height: 42px; padding: 0; flex-shrink: 0; }

@media (max-width: 576px) {
    .chatbot-panel { right: 8px; left: 8px; width: auto; bottom: 84px; height: calc(100vh - 170px); }
    .chatbot-fab { bottom: 16px; right: 16px; }
    .chatbot-fab-label { display: none; }
}
</style>

<script src="{{ asset('js/chatbot.js') }}" defer></script>
