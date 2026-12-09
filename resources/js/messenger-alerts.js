import '../css/messenger-alerts.css';

let stopAlerts = () => {};

const startAlerts = () => {
    stopAlerts();
    const root = document.getElementById('messenger-alerts');
    if (!root) return;

    const cursorKey = `niktrade-messenger-cursor-${root.dataset.user}`;
    const muteKey = `niktrade-messenger-mute-${root.dataset.user}`;
    const abort = new AbortController();
    const cards = new Map();
    let cursor = Number(root.dataset.cursor);
    let timer;
    let stopped = false;
    let polling = false;

    const readCursor = () => {
        try {
            const saved = JSON.parse(localStorage.getItem(cursorKey));
            if (saved && Number.isSafeInteger(saved.cursor) && saved.cursor >= 0 && Date.now() - saved.at < 30 * 60 * 1000) {
                cursor = Math.max(cursor, saved.cursor);
                return saved.cursor;
            }
        } catch { /* Storage may be unavailable in private browsing. */ }
        return cursor;
    };
    // Preserve arrivals between page navigations, without replaying old history.
    cursor = readCursor();
    const saveCursor = () => {
        try { localStorage.setItem(cursorKey, JSON.stringify({ cursor, at: Date.now() })); } catch { /* Per-tab fallback. */ }
    };
    const removeCard = (id) => {
        const card = cards.get(id);
        if (!card) return;
        clearTimeout(card.timer);
        card.element.remove();
        cards.delete(id);
    };
    const muteChanged = ({ conversationId, muted }) => {
        if (muted) removeCard(Number(conversationId));
    };
    const onMute = (event) => {
        muteChanged(event.detail);
        try { localStorage.setItem(muteKey, JSON.stringify({ ...event.detail, at: Date.now() })); } catch { /* Per-tab fallback. */ }
    };
    const onStorage = (event) => {
        if (event.key !== muteKey || !event.newValue) return;
        try { muteChanged(JSON.parse(event.newValue)); } catch { /* Ignore invalid cached values. */ }
    };
    const isActiveChat = (id) => document.visibilityState === 'visible' && document.hasFocus()
        && Number(document.querySelector('[data-active-conversation-id]')?.dataset.activeConversationId) === id;

    const showMessage = (message) => {
        if (isActiveChat(message.conversation_id)) return;
        removeCard(message.conversation_id);
        while (cards.size >= 3) removeCard(cards.keys().next().value);

        const element = document.createElement('article');
        element.className = 'nik-message-alert';
        element.dataset.conversationId = message.conversation_id;
        const title = document.createElement('strong');
        title.textContent = message.sender === message.title ? message.sender : `${message.title} · ${message.sender}`;
        const preview = document.createElement('p');
        preview.textContent = message.preview;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'nik-message-alert-close';
        close.setAttribute('aria-label', 'Закрыть уведомление');
        close.textContent = '×';
        close.addEventListener('click', () => removeCard(message.conversation_id));
        element.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.stopPropagation();
                removeCard(message.conversation_id);
            }
        });
        const actions = document.createElement('div');
        actions.className = 'nik-message-alert-actions';
        const open = document.createElement('a');
        open.href = message.url;
        open.textContent = 'Открыть чат';
        const mute = document.createElement('button');
        mute.type = 'button';
        mute.textContent = 'Без уведомлений';
        mute.addEventListener('click', async () => {
            mute.disabled = true;
            try {
                const response = await fetch(message.mute_url, {
                    method: 'POST', credentials: 'same-origin', signal: abort.signal,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
                    body: JSON.stringify({ muted: true }),
                });
                if (response.redirected || !response.ok) throw new Error('Mute request failed');
                const result = await response.json();
                if (!result.muted) throw new Error('Mute was not saved');
                window.dispatchEvent(new CustomEvent('messenger-mute-changed', { detail: { conversationId: message.conversation_id, muted: true } }));
            } catch (error) {
                if (error.name === 'AbortError') return;
                mute.disabled = false;
                let notice = element.querySelector('.nik-message-alert-error');
                if (!notice) {
                    notice = document.createElement('p');
                    notice.className = 'nik-message-alert-error';
                    element.append(notice);
                }
                notice.textContent = 'Не удалось отключить уведомления. Повторите попытку.';
            }
        });
        actions.append(open, mute);
        element.append(title, close, preview, actions);
        const card = { element, timer: null };
        const pause = () => clearTimeout(card.timer);
        const resume = () => {
            pause();
            if (!element.matches(':hover') && !element.contains(document.activeElement)) {
                card.timer = setTimeout(() => removeCard(message.conversation_id), 15000);
            }
        };
        element.addEventListener('mouseenter', pause);
        element.addEventListener('mouseleave', resume);
        element.addEventListener('focusin', pause);
        element.addEventListener('focusout', () => queueMicrotask(resume));
        cards.set(message.conversation_id, card);
        root.append(element);
        resume();
    };

    const poll = async () => {
        if (stopped || polling) return;
        if (document.visibilityState !== 'visible' || !document.hasFocus()) {
            timer = setTimeout(poll, 7000);
            return;
        }
        polling = true;
        let more = false;
        const receive = async () => {
            // Other tabs may already have consumed this batch.
            cursor = Math.max(cursor, readCursor());
            const url = new URL(root.dataset.endpoint, location.href);
            url.searchParams.set('after', cursor);
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: abort.signal });
            if (stopped) return;
            if (response.redirected || [401, 403].includes(response.status)) {
                stopAlerts();
                return;
            }
            if (!response.ok) throw new Error(`Message notifications: HTTP ${response.status}`);
            const batch = await response.json();
            if (stopped) return;
            cursor = Math.max(cursor, batch.cursor);
            saveCursor();
            batch.messages.forEach(showMessage);
            more = batch.has_more;
        };
        try {
            if (navigator.locks) {
                await navigator.locks.request(cursorKey, { ifAvailable: true }, async (lock) => { if (lock) await receive(); });
            } else {
                await receive();
            }
        } catch (error) {
            if (error.name !== 'AbortError') console.warn('Не удалось проверить новые сообщения.', error);
        }
        polling = false;
        if (!stopped) timer = setTimeout(poll, more ? 100 : 7000);
    };
    const onFocus = () => { clearTimeout(timer); poll(); };
    window.addEventListener('messenger-mute-changed', onMute);
    window.addEventListener('storage', onStorage);
    window.addEventListener('focus', onFocus);
    document.addEventListener('visibilitychange', onFocus);
    stopAlerts = () => {
        stopped = true;
        clearTimeout(timer);
        abort.abort();
        [...cards.keys()].forEach(removeCard);
        window.removeEventListener('messenger-mute-changed', onMute);
        window.removeEventListener('storage', onStorage);
        window.removeEventListener('focus', onFocus);
        document.removeEventListener('visibilitychange', onFocus);
    };
    poll();
};

startAlerts();
document.addEventListener('livewire:navigating', () => stopAlerts());
document.addEventListener('livewire:navigated', startAlerts);
