// ============================================================
// Taurus – assets/js/chatbot.js
// LIA – Livestock Intelligence Assistant (Frontend Widget)
// Floating chat bubble + slide-up chat window
// ============================================================

const LIA = (() => {
    let isOpen = false;
    let chatHistory = [];

    // Auto-detect base path from script src (handles /pashuai/ subdirectory)
    const scriptEl = document.querySelector('script[src*="chatbot.js"]');
    const basePath = scriptEl ? scriptEl.src.replace(/\/assets\/js\/chatbot\.js.*/, '') : '';
    const API_URL = basePath + '/api/chatbot.php';

    // ---- Quick suggestion chips ----
    const defaultChips = [
        'What is Gir breed?',
        'Vaccination schedule',
        'How to register?',
        'Why duplicate flagged?',
        'Help',
    ];
    const adminChips = [
        'How many animals today?',
        'Show statistics',
    ];

    // ---- Build the chat widget HTML ----
    function buildWidget() {
        // Floating button
        const fab = document.createElement('div');
        fab.id = 'lia-fab';
        fab.innerHTML = `<div class="lia-fab-btn"><span class="lia-fab-icon">🤖</span><span class="lia-fab-pulse"></span></div>`;
        fab.addEventListener('click', toggle);
        document.body.appendChild(fab);

        // Chat window
        const win = document.createElement('div');
        win.id = 'lia-window';
        win.className = 'lia-window';
        win.innerHTML = `
            <div class="lia-header">
                <div class="lia-header-left">
                    <div class="lia-avatar">🤖</div>
                    <div>
                        <div class="lia-title">LIA</div>
                        <div class="lia-subtitle">Livestock Intelligence Assistant</div>
                    </div>
                </div>
                <div class="lia-header-right">
                    <button class="lia-clear-btn" title="Clear chat" onclick="LIA.clearChat()">🗑️</button>
                    <button class="lia-close-btn" onclick="LIA.toggle()">✕</button>
                </div>
            </div>
            <div class="lia-body" id="lia-body">
                <div class="lia-welcome">
                    <div style="font-size:2.5rem;margin-bottom:8px">🐄</div>
                    <div style="font-weight:700;font-size:1.05rem;margin-bottom:4px">Namaste! I'm LIA</div>
                    <div style="font-size:.82rem;color:var(--text-muted)">Your Livestock Intelligence Assistant. Ask me anything about breeds, vaccines, or registrations!</div>
                </div>
                <div class="lia-chips" id="lia-chips"></div>
            </div>
            <div class="lia-input-bar">
                <input type="text" id="lia-input" placeholder="Type your question…" autocomplete="off"/>
                <button id="lia-send" class="lia-send-btn">➤</button>
            </div>
        `;
        document.body.appendChild(win);

        // Events
        document.getElementById('lia-send').addEventListener('click', sendMessage);
        document.getElementById('lia-input').addEventListener('keydown', e => { if (e.key === 'Enter') sendMessage(); });

        renderChips();
    }

    function renderChips() {
        const container = document.getElementById('lia-chips');
        if (!container) return;
        let chips = [...defaultChips];
        try {
            const user = JSON.parse(localStorage.getItem('taurus_user') || '{}');
            if (user.role === 'super_admin' || user.role === 'district_officer') chips.push(...adminChips);
        } catch (e) { }
        container.innerHTML = chips.map(c => `<button class="lia-chip" onclick="LIA.sendChip('${c.replace(/'/g, "\\'")}')">${c}</button>`).join('');
    }

    // ---- Toggle open/close ----
    function toggle() {
        isOpen = !isOpen;
        const win = document.getElementById('lia-window');
        const fab = document.getElementById('lia-fab');
        if (isOpen) {
            win.classList.add('lia-open');
            fab.classList.add('lia-hidden');
            document.getElementById('lia-input').focus();
        } else {
            win.classList.remove('lia-open');
            fab.classList.remove('lia-hidden');
        }
    }

    // ---- Append message to chat ----
    function appendMsg(sender, html, extraClass = '') {
        const body = document.getElementById('lia-body');
        // Hide welcome on first message
        const welcome = body.querySelector('.lia-welcome');
        if (welcome) welcome.style.display = 'none';
        const chips = document.getElementById('lia-chips');
        if (chips) chips.style.display = 'none';

        const div = document.createElement('div');
        div.className = `lia-msg lia-msg-${sender} ${extraClass}`;
        div.innerHTML = html;
        body.appendChild(div);
        body.scrollTop = body.scrollHeight;
    }

    // ---- Format markdown-like text ----
    function formatText(text) {
        if (!text) return '';
        return text
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/`(.*?)`/g, '<code>$1</code>')
            .replace(/\n/g, '<br/>');
    }

    // ---- Render structured response ----
    function renderResponse(data) {
        const d = data.data || data;
        const type = d.type || 'text';

        switch (type) {
            case 'text':
                appendMsg('bot', formatText(d.message));
                break;

            case 'breed_card': {
                const b = d.breed;
                const html = `
                    <div class="lia-card">
                        <div class="lia-card-title">🐄 ${b.name}</div>
                        <div class="lia-card-row"><span class="lia-label">Origin</span> ${b.origin}</div>
                        <div class="lia-card-row"><span class="lia-label">Type</span> ${b.type}</div>
                        <div class="lia-card-row"><span class="lia-label">Characteristics</span> ${b.characteristics}</div>
                        <div class="lia-card-row"><span class="lia-label">Milk Yield</span> ${b.milk_yield}</div>
                        <div class="lia-card-row"><span class="lia-label">Weight</span> ${b.weight}</div>
                        <div class="lia-card-row"><span class="lia-label">Gestation</span> ${b.gestation}</div>
                        <div class="lia-card-row"><span class="lia-label">Special</span> ${b.special_traits}</div>
                    </div>
                `;
                appendMsg('bot', html);
                break;
            }

            case 'card_list': {
                let html = formatText(d.message) + '<br/>';
                d.cards.forEach(c => {
                    html += `<div class="lia-mini-card"><strong>${c.title}</strong><br/><span style="font-size:.78rem;color:var(--text-muted)">${c.subtitle}</span></div>`;
                });
                appendMsg('bot', html);
                break;
            }

            case 'comparison_table': {
                const [b1, b2] = d.breeds;
                const html = `
                    ${formatText(d.message)}
                    <table class="lia-table">
                        <tr><th></th><th>${b1.name}</th><th>${b2.name}</th></tr>
                        <tr><td>Type</td><td>${b1.type}</td><td>${b2.type}</td></tr>
                        <tr><td>Origin</td><td>${b1.origin}</td><td>${b2.origin}</td></tr>
                        <tr><td>Milk</td><td>${b1.milk_yield}</td><td>${b2.milk_yield}</td></tr>
                        <tr><td>Weight</td><td>${b1.weight}</td><td>${b2.weight}</td></tr>
                        <tr><td>Special</td><td>${b1.special_traits}</td><td>${b2.special_traits}</td></tr>
                    </table>
                `;
                appendMsg('bot', html);
                break;
            }

            case 'vaccine_schedule': {
                let html = formatText(d.message) + '<br/>';
                Object.values(d.vaccines).forEach(v => {
                    const interval = v.interval_months > 0 ? `Every ${v.interval_months} months` : 'One-time';
                    html += `
                        <div class="lia-vaccine-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <strong>💉 ${v.name}</strong>
                                <span class="lia-badge">${interval}</span>
                            </div>
                            <div style="font-size:.8rem;color:var(--text-muted);margin-top:4px">${v.description}</div>
                        </div>
                    `;
                });
                appendMsg('bot', html);
                break;
            }

            case 'steps': {
                let html = `<div class="lia-card-title">${d.title || ''}</div>` + formatText(d.message) + '<br/><ol class="lia-steps">';
                d.items.forEach(item => { html += `<li>${item}</li>`; });
                html += '</ol>';
                appendMsg('bot', html);
                break;
            }

            case 'analytics': {
                appendMsg('bot', formatText(d.message));
                break;
            }

            default:
                appendMsg('bot', formatText(d.message || 'No response'));
        }
    }

    // ---- Send message ----
    async function sendMessage() {
        const input = document.getElementById('lia-input');
        const msg = input.value.trim();
        if (!msg) return;

        input.value = '';
        appendMsg('user', `<span>${msg}</span>`);

        // Typing indicator
        const typingId = 'lia-typing-' + Date.now();
        appendMsg('bot', `<div class="lia-typing" id="${typingId}"><span></span><span></span><span></span></div>`, 'lia-typing-wrap');

        try {
            let token = null;
            try { token = JSON.parse(localStorage.getItem('taurus_token')); } catch (e) { token = localStorage.getItem('taurus_token'); }
            const res = await fetch(API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': token ? 'Bearer ' + token : '',
                },
                body: JSON.stringify({ message: msg }),
            });
            // Remove typing indicator
            const typingEl = document.getElementById(typingId);
            if (typingEl) typingEl.closest('.lia-msg').remove();

            const data = await res.json();
            if (data.success === false) {
                appendMsg('bot', `<span style="color:var(--danger)">❌ ${data.error || 'Something went wrong'}</span>`);
            } else {
                renderResponse(data);
            }
        } catch (err) {
            const typingEl = document.getElementById(typingId);
            if (typingEl) typingEl.closest('.lia-msg').remove();
            appendMsg('bot', `<span style="color:var(--danger)">⚠️ Connection error. Please try again.</span>`);
        }
    }

    function sendChip(text) {
        document.getElementById('lia-input').value = text;
        sendMessage();
    }

    function clearChat() {
        const body = document.getElementById('lia-body');
        body.innerHTML = `
            <div class="lia-welcome">
                <div style="font-size:2.5rem;margin-bottom:8px">🐄</div>
                <div style="font-weight:700;font-size:1.05rem;margin-bottom:4px">Namaste! I'm LIA</div>
                <div style="font-size:.82rem;color:var(--text-muted)">Your Livestock Intelligence Assistant. Ask me anything!</div>
            </div>
            <div class="lia-chips" id="lia-chips"></div>
        `;
        renderChips();
    }

    // ---- Init ----
    function init() {
        if (document.getElementById('lia-fab')) return; // already injected
        buildWidget();
    }

    // Auto-init on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    return { toggle, sendChip, clearChat, init };
})();
