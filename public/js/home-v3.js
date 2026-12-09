// Мини-корзина и «полёт» товара. Страница не перезагружается.
(() => {
    const categoryTiles = document.getElementById('category-tiles');
    const categoryToggle = document.querySelector('[data-category-toggle]');
    if (categoryTiles && categoryToggle && categoryTiles.children.length > 8) {
        categoryTiles.classList.add('is-collapsed');
        categoryToggle.hidden = false;
        categoryToggle.addEventListener('click', () => {
            const collapsed = categoryTiles.classList.toggle('is-collapsed');
            categoryToggle.setAttribute('aria-expanded', String(!collapsed));
            categoryToggle.textContent = collapsed ? 'Все категории' : 'Свернуть категории';
        });
    }

    if (document.body.dataset.salesEnabled === '0') return;

    const cfg = window.V3_CART || {};
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const dock = document.getElementById('v3Dock');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const cards = () => Array.from(document.querySelectorAll('[data-v3-card]'));

    let respSeq = 0;
    let lastSeq = 0;

    const request = async (url, method, body) => {
        const res = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        if (!res.ok) throw new Error('cart ' + res.status);
        const data = await res.json();
        data.__seq = ++respSeq;
        return data;
    };

    const plural = (n, f) => {
        const a = Math.abs(n) % 100, l = a % 10;
        if (a >= 11 && a <= 14) return f[2];
        return l === 1 ? f[0] : (l >= 2 && l <= 4 ? f[1] : f[2]);
    };

    const updateHeader = (data) => {
        const cart = document.querySelector('.v3-cart');
        if (!cart) return;
        const ico = cart.querySelector('.v3-cart-ico');
        const total = cart.querySelector('.total');
        let badge = ico.querySelector('.v3-cart-count');
        if (data.count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'v3-cart-count';
                ico.appendChild(badge);
            }
            badge.textContent = data.count;
            if (!reduce) badge.animate([{ transform: 'scale(1.5)' }, { transform: 'scale(1)' }], { duration: 300, easing: 'ease-out' });
        } else if (badge) {
            badge.remove();
        }
        if (total) {
            total.textContent = data.count > 0 ? data.total_formatted : 'Корзина';
            total.classList.toggle('is-empty', data.count === 0);
        }
    };

    const updateCards = (data) => {
        const byProduct = new Map(data.items.map((i) => [i.product_id, i]));
        cards().forEach((card) => {
            const item = byProduct.get(Number(card.dataset.productId));
            const qty = item ? item.quantity : 0;
            card.dataset.qty = qty;
            card.dataset.itemId = item ? item.id : '';
            const cartLink = card.querySelector('[data-v3-cart-link]');
            if (cartLink) cartLink.hidden = qty < 1;
            const stepper = card.querySelector('.v3-qty');
            const form = card.querySelector('[data-v3-add-form]');
            const num = card.querySelector('[data-v3-num]');
            if (!stepper || !form) return;
            const out = !!form.querySelector('.v3-add')?.disabled;
            stepper.hidden = qty < 1 || out;
            form.hidden = qty > 0 && !out;
            if (num) num.textContent = qty;
        });
    };

    // Стрелки прокрутки ряда значков (десктоп): показываем только когда есть что прокручивать.
    const stripList = dock?.querySelector('[data-v3-dock-items]');
    const stripPrev = dock?.querySelector('[data-v3-strip-prev]');
    const stripNext = dock?.querySelector('[data-v3-strip-next]');
    const updateStrip = () => {
        if (!stripList || !stripPrev || !stripNext) return;
        const max = stripList.scrollWidth - stripList.clientWidth;
        stripPrev.hidden = !(max > 4 && stripList.scrollLeft > 4);
        stripNext.hidden = !(max > 4 && stripList.scrollLeft < max - 4);
    };
    const stripBy = (dir) => stripList.scrollBy({ left: dir * Math.max(120, stripList.clientWidth * 0.7), behavior: reduce ? 'auto' : 'smooth' });
    stripPrev?.addEventListener('click', () => stripBy(-1));
    stripNext?.addEventListener('click', () => stripBy(1));
    stripList?.addEventListener('scroll', updateStrip, { passive: true });
    window.addEventListener('resize', updateStrip);
    if (stripList && 'ResizeObserver' in window) new ResizeObserver(updateStrip).observe(stripList);
    const revealItem = (el) => {
        if (!el || !stripList) return;
        const left = el.offsetLeft - stripList.offsetLeft;
        const right = left + el.offsetWidth;
        if (left < stripList.scrollLeft + 8) stripList.scrollTo({ left: Math.max(0, left - 24), behavior: reduce ? 'auto' : 'smooth' });
        else if (right > stripList.scrollLeft + stripList.clientWidth - 8) stripList.scrollTo({ left: right - stripList.clientWidth + 24, behavior: reduce ? 'auto' : 'smooth' });
    };

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // Развёрнутый список состава корзины: фото, название, объём, артикул, количество.
    const renderRows = (items) => {
        const box = dock.querySelector('[data-v3-dock-list]');
        if (!box) return;
        box.innerHTML = items.map((item) => (
            '<div class="v3-dock-row" data-item-id="' + item.id + '" data-qty="' + item.quantity + '" data-product-id="' + item.product_id + '">'
            + '<div class="v3-dock-row-img"><img alt="" src="' + esc(item.image || '') + '"></div>'
            + '<div class="v3-dock-row-info">'
            + '<div class="v3-dock-row-name">' + esc(item.display_name || item.name) + '</div>'
            + (item.meta ? '<div class="v3-dock-row-meta">' + esc(item.meta) + '</div>' : '')
            + '<div class="v3-dock-row-sum">' + esc(item.line_total || '') + '</div>'
            + '</div>'
            + '<div class="v3-dock-row-qty">'
            + '<button type="button" data-v3-row-dec aria-label="Уменьшить количество">−</button>'
            + '<span>' + item.quantity + '</span>'
            + '<button type="button" data-v3-row-inc aria-label="Увеличить количество">+</button>'
            + '</div>'
            + '<button type="button" class="v3-dock-row-x" data-v3-row-remove aria-label="Убрать из корзины"></button>'
            + '</div>'
        )).join('');
    };

    const miniApi = { reset: () => {} };

    const renderDock = (data, changedId) => {
        if (!dock) return null;
        const list = dock.querySelector('[data-v3-dock-items]');
        list.innerHTML = '';
        let changedEl = null;
        data.items.forEach((item) => {
            const el = document.createElement('div');
            el.className = 'v3-dock-item';
            el.dataset.name = item.display_name || item.name;
            el.dataset.meta = item.meta || '';
            el.dataset.productId = item.product_id;
            el.dataset.itemId = item.id;
            el.dataset.qty = item.quantity;
            el.innerHTML = '<img alt="">'
                + '<div class="v3-dock-ctl">'
                + '<button type="button" data-v3-dock-dec aria-label="Уменьшить количество">−</button>'
                + '<span class="v3-dock-n"></span>'
                + '<button type="button" data-v3-dock-inc aria-label="Увеличить количество">+</button>'
                + '</div>'
                + '<button type="button" class="v3-dock-q" data-v3-dock-remove aria-label="Убрать из корзины">'
                + '<span class="n"></span><span class="x">×</span></button>';
            el.querySelector('img').src = item.image || '';
            el.querySelector('.v3-dock-n').textContent = item.quantity;
            el.querySelector('.v3-dock-q .n').textContent = item.quantity;
            list.appendChild(el);
            if (item.product_id === changedId) changedEl = el;
        });
        renderRows(data.items);
        const countText = data.count + ' ' + plural(data.count, ['товар', 'товара', 'товаров']);
        dock.querySelector('[data-v3-dock-count]').textContent = countText;
        dock.querySelector('[data-v3-dock-total]').textContent = data.total_formatted;
        const miniCount = dock.querySelector('[data-v3-mini-count]');
        const miniTotal = dock.querySelector('[data-v3-mini-total]');
        if (miniCount && miniTotal) {
            const changedMini = miniCount.textContent !== countText || miniTotal.textContent !== data.total_formatted;
            miniCount.textContent = countText;
            miniTotal.textContent = data.total_formatted;
            // В свёрнутом виде корзина не раскрывается сама: полоса вспыхивает сиреневым контуром и подпрыгивает.
            if (changedMini && !reduce && dock.classList.contains('is-min')) {
                const miniBar = dock.querySelector('[data-v3-dock-mini]');
                [miniCount, miniBar].forEach((n) => n && n.classList.remove('is-bump', 'is-pulse'));
                void dock.offsetWidth;
                miniCount.classList.add('is-bump');
                miniBar?.classList.add('is-pulse');
            }
        }
        const show = data.count > 0;
        dock.hidden = !show;
        requestAnimationFrame(() => { updateStrip(); revealItem(changedEl); });
        document.body.classList.toggle('has-dock', show);
        if (show) requestAnimationFrame(() => dock.classList.add('is-open'));
        else { dock.classList.remove('is-open'); miniApi.reset(); }
        return changedEl;
    };

    // Анимация внутри карточки: снизу выезжает верх корзинки, товар падает в неё, корзинка уезжает вниз.
    const BASKET_FRONT = '<svg viewBox="0 0 160 92" width="100%" height="100%" aria-hidden="true">'
        + '<path d="M17 24 27 84Q28 90 35 90H125Q132 90 133 84L143 24Z" fill="#5348d8"/>'
        + '<path d="M44 24 48 90M72 24 73 90M100 24 99 90M128 24 124 90M20 48H140M24 70H136" stroke="#fff" stroke-opacity=".28" stroke-width="3" stroke-linecap="round" fill="none"/>'
        + '<rect x="4" y="8" width="152" height="18" rx="9" fill="#4339bb"/>'
        + '<rect x="8" y="11" width="144" height="5" rx="2.5" fill="#fff" fill-opacity=".25"/></svg>';
    const BASKET_BACK = '<svg viewBox="0 0 160 92" width="100%" height="100%" aria-hidden="true">'
        + '<ellipse cx="80" cy="18" rx="72" ry="12" fill="#2b2480"/></svg>';

    const basketDrop = (card, img, gate, onDescend) => new Promise((resolve, reject) => {
        const finish = (err) => { [back, front, clone].forEach((n) => n.remove()); img.style.visibility = ''; card.classList.remove('is-adding'); err ? reject(err) : resolve(); };
        const cr = card.getBoundingClientRect();
        const ir = img.getBoundingClientRect();
        const W = 150, H = 86;

        const mk = (cls, html) => { const n = document.createElement('div'); n.className = cls; n.innerHTML = html; card.appendChild(n); return n; };
        const back = mk('v3-bk v3-bk-back', BASKET_BACK);
        const front = mk('v3-bk v3-bk-front', BASKET_FRONT);
        [back, front].forEach((n) => { n.style.width = W + 'px'; n.style.height = H + 'px'; });

        const clone = img.cloneNode();
        clone.className = 'v3-bk-img';
        Object.assign(clone.style, { left: ir.left - cr.left + 'px', top: ir.top - cr.top + 'px', width: ir.width + 'px', height: ir.height + 'px' });
        card.appendChild(clone);
        card.classList.add('is-adding');
        img.style.visibility = 'hidden';

        const hidden = 'translateY(115%)', shown = 'translateY(16px)';
        const both = (kf, opt) => [back, front].map((n) => n.animate(kf, opt));
        const up = both([{ transform: hidden }, { transform: shown }], { duration: 288, easing: 'cubic-bezier(.2,1.3,.4,1)', fill: 'forwards' });

        // центр рамки корзинки относительно карточки
        const rimY = cr.height - 10 - H + 16 + 14;
        const cy0 = ir.top - cr.top + ir.height / 2;
        const toRim = rimY - cy0;

        up[0].onfinish = () => {
            const fall = clone.animate([
                { transform: 'translateY(0) scale(1)', opacity: 1, offset: 0 },
                { transform: `translateY(${toRim * 0.85}px) scale(.62)`, opacity: 1, offset: .7 },
                { transform: `translateY(${toRim + 46}px) scale(.42)`, opacity: 1, offset: 1 },
            ], { duration: 468, easing: 'cubic-bezier(.5,0,.9,.6)', fill: 'forwards' });

            fall.onfinish = () => {
                clone.style.visibility = 'hidden';
                // корзинка «принимает» товар
                const squash = both([
                    { transform: shown + ' scale(1,1)', transformOrigin: '50% 100%' },
                    { transform: shown + ' scale(1.06,.9)', transformOrigin: '50% 100%', offset: .35 },
                    { transform: shown + ' scale(.98,1.04)', transformOrigin: '50% 100%', offset: .7 },
                    { transform: shown + ' scale(1,1)', transformOrigin: '50% 100%' },
                ], { duration: 234, easing: 'ease-out', fill: 'forwards' });

                squash[0].onfinish = async () => {
                    let data;
                    try { data = await gate; } catch (e) { return finish(e); }
                    onDescend(data);
                    const down = both([{ transform: shown }, { transform: hidden }], { duration: 306, easing: 'ease-in', fill: 'forwards' });
                    down[0].onfinish = () => finish();
                };
            };
        };
    });

    // Показываем мини-корзину сразу, если после загрузки страницы в корзине уже есть товары.
    if (dock && Number(cfg.initialCount) > 0 && Array.isArray(cfg.initialItems)) {
        renderDock({ count: Number(cfg.initialCount), total_formatted: cfg.initialTotal, items: cfg.initialItems }, null);
    }

    let currentItems = Array.isArray(cfg.initialItems) ? cfg.initialItems : [];

    const apply = (data) => {
        // Ответ, который пришёл раньше уже применённого, устарел — пропускаем.
        if (data.__seq && data.__seq < lastSeq) return;
        if (data.__seq) lastSeq = data.__seq;
        currentItems = data.items || [];
        renderDock(data, data.changed_product_id);
        updateCards(data);
        updateHeader(data);
        document.dispatchEvent(new CustomEvent('v3:cart', { detail: data }));
    };

    const addToCart = async (card, animate) => {
        // В очереди только сам запрос; анимации разных карточек идут параллельно.
        const req = enqueue(card.dataset.productId, () => request(card.dataset.addUrl, 'POST'));
        const img = card.querySelector('.v3-card-img img');
        if (animate && !reduce && img && !card.classList.contains('is-adding')) {
            req.catch(() => {});
            await basketDrop(card, img, req, apply);
        } else {
            apply(await req);
        }
    };

    // Запросы к корзине идут по очередям: по одному товару — строго по порядку, разные товары — одновременно.
    // Пока корзины ещё нет (она создаётся первым запросом), всё идёт в одну общую очередь.
    const chains = new Map();
    let inflight = 0;
    let burst = false;

    const reconcile = async () => {
        if (!cfg.stateUrl) return;
        try { apply(await request(cfg.stateUrl, 'GET')); } catch (e) { /* следующая операция всё поправит */ }
    };

    const enqueue = (key, fn) => {
        const k = currentItems.length === 0 ? 'all' : String(key);
        const prev = chains.get(k) || Promise.resolve();
        inflight += 1;
        if (inflight > 1) burst = true;
        const next = prev.catch(() => {}).then(fn);
        chains.set(k, next);
        next.catch(() => {}).finally(() => {
            inflight -= 1;
            if (chains.get(k) === next) chains.delete(k);
            // После серии быстрых нажатий сверяем итог с сервером, чтобы порядок ответов не имел значения.
            if (inflight === 0 && burst) { burst = false; reconcile(); }
        });
        return next;
    };

    const run = (key, fn, fallback) => enqueue(key, fn).catch(() => fallback());

    const lineOf = (productId) => currentItems.find((i) => String(i.product_id) === String(productId));
    const setQty = async (productId, delta) => {
        const it = lineOf(productId);
        if (!it) return;
        const q = it.quantity + delta;
        apply(q > 0
            ? await request(cfg.updateUrl.replace('__ID__', it.id), 'PATCH', { quantity: q })
            : await request(cfg.destroyUrl.replace('__ID__', it.id), 'DELETE'));
    };
    const removeLine = async (productId) => {
        const it = lineOf(productId);
        if (it) apply(await request(cfg.destroyUrl.replace('__ID__', it.id), 'DELETE'));
    };

    // Небольшой интерфейс для других частей страницы (например, поиска).
    window.V3Cart = {
        items: () => currentItems,
        add: (addUrl, productId) => run(productId, async () => apply(await request(addUrl, 'POST')), () => location.reload()),
        change: (productId, delta) => run(productId, () => setQty(productId, delta), () => location.reload()),
    };

    document.addEventListener('submit', (e) => {
        const form = e.target.closest('[data-v3-add-form]');
        if (!form) return;
        e.preventDefault();
        const card = form.closest('[data-v3-card]');
        addToCart(card, true).catch(() => form.submit());
    });

    document.addEventListener('click', (e) => {
        const inc = e.target.closest('[data-v3-inc]');
        const dec = e.target.closest('[data-v3-dec]');
        if (!inc && !dec) return;
        const card = (inc || dec).closest('[data-v3-card]');
        const pid = card.dataset.productId;
        const reload = () => location.reload();
        if (inc) {
            // Анимация корзинки только при первом добавлении; дальше просто меняется число.
            addToCart(card, !lineOf(pid)).catch(reload);
        } else {
            run(pid, () => setQty(pid, -1), reload);
        }
    });

    // Управление количеством прямо в мини-корзине.
    const noHover = window.matchMedia('(hover: none)');
    const activeItems = () => dock ? Array.from(dock.querySelectorAll('.v3-dock-item.is-active')) : [];

    document.addEventListener('click', (e) => {
        if (!dock) return;
        const item = e.target.closest('.v3-dock-item');
        if (!item) { activeItems().forEach((n) => n.classList.remove('is-active')); return; }

        const productId = item.dataset.productId;
        const keepActive = async (fn) => {
            const wasActive = item.classList.contains('is-active');
            await fn();
            if (wasActive) dock.querySelector(`.v3-dock-item[data-product-id="${productId}"]`)?.classList.add('is-active');
        };
        const reload = () => location.reload();

        if (e.target.closest('[data-v3-dock-remove]')) {
            if (noHover.matches && !item.classList.contains('is-active')) {
                activeItems().forEach((n) => n.classList.remove('is-active'));
                item.classList.add('is-active');
                return;
            }
            run(productId, () => removeLine(productId), reload);
        } else if (e.target.closest('[data-v3-dock-inc]')) {
            run(productId, () => keepActive(() => setQty(productId, 1)), reload);
        } else if (e.target.closest('[data-v3-dock-dec]')) {
            run(productId, () => keepActive(() => setQty(productId, -1)), reload);
        } else {
            const open = !item.classList.contains('is-active');
            activeItems().forEach((n) => n.classList.remove('is-active'));
            if (open) item.classList.add('is-active');
        }
    });

    // Состав корзины: сворачивание/разворачивание и подсказка над значком.
    const expandBtn = dock?.querySelector('[data-v3-dock-expand]');
    const storeKey = 'v3.dock.expanded';
    const setExpanded = (on, save) => {
        if (!dock) return;
        dock.classList.toggle('is-expanded', on);
        expandBtn?.setAttribute('aria-expanded', on ? 'true' : 'false');
        expandBtn?.setAttribute('aria-label', on ? 'Свернуть состав корзины' : 'Показать состав корзины');
        document.body.classList.toggle('has-dock-expanded', on);
        hideTip();
        if (save) { try { localStorage.setItem(storeKey, on ? '1' : '0'); } catch (e) { /* без хранилища работаем так же */ } }
    };
    // Свёрнутая полоса: «Корзина», количество, сумма. Состояние запоминаем между страницами.
    const minKey = 'v3.dock.min';
    const miniEl = dock?.querySelector('[data-v3-dock-mini]');
    const setMin = (on, save) => {
        if (!dock) return;
        if (on) setExpanded(false, true);
        dock.classList.toggle('is-min', on);
        document.body.classList.toggle('has-dock-min', on);
        miniEl?.setAttribute('aria-expanded', on ? 'false' : 'true');
        hideTip();
        if (!on) requestAnimationFrame(updateStrip);
        if (save) { try { localStorage.setItem(minKey, on ? '1' : '0'); } catch (e) { /* без хранилища работаем так же */ } }
    };
    miniApi.reset = () => setMin(false, true);
    let swiped = false;
    expandBtn?.addEventListener('click', () => {
        if (swiped) return;
        setExpanded(!dock.classList.contains('is-expanded'), true);
    });

    // Свайп по ручке: вверх — развернуть, вниз — свернуть.
    if (expandBtn) {
        let startY = null;
        const finish = (y) => {
            if (startY === null) return;
            const dy = y - startY;
            startY = null;
            if (Math.abs(dy) < 28) return;
            swiped = true;
            setTimeout(() => { swiped = false; }, 350);
            if (dy > 0 && !dock.classList.contains('is-expanded')) setMin(true, true);
            else setExpanded(dy < 0, true);
        };
        expandBtn.addEventListener('pointerdown', (e) => { startY = e.clientY; });
        expandBtn.addEventListener('pointerup', (e) => finish(e.clientY));
        expandBtn.addEventListener('pointercancel', (e) => finish(e.clientY));
    }

    const tip = document.createElement('div');
    tip.className = 'v3-dock-tip';
    tip.hidden = true;
    document.body.appendChild(tip);
    function hideTip() { tip.hidden = true; }
    const canHover = window.matchMedia('(hover: hover)');
    dock?.addEventListener('mouseover', (e) => {
        const item = e.target.closest('.v3-dock-item');
        if (!item || !canHover.matches || dock.classList.contains('is-expanded')) return;
        tip.innerHTML = '<strong></strong><span></span>';
        tip.firstChild.textContent = item.dataset.name || '';
        tip.lastChild.textContent = item.dataset.meta || '';
        tip.lastChild.hidden = !item.dataset.meta;
        tip.hidden = false;
        const r = item.getBoundingClientRect();
        const w = tip.offsetWidth;
        const left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
        tip.style.left = left + 'px';
        tip.style.top = (r.top - tip.offsetHeight - 10) + 'px';
    });
    dock?.addEventListener('mouseout', (e) => { if (e.target.closest('.v3-dock-item')) hideTip(); });
    dock?.addEventListener('scroll', hideTip, true);

    try { if (localStorage.getItem(storeKey) === '1') setExpanded(true, false); } catch (e) { /* ignore */ }
    try { if (localStorage.getItem(minKey) === '1') setMin(true, false); } catch (e) { /* ignore */ }

    // Кнопки в строках списка.
    dock?.addEventListener('click', (e) => {
        const row = e.target.closest('.v3-dock-row');
        if (!row) return;
        const pid = row.dataset.productId;
        const reload = () => location.reload();
        if (e.target.closest('[data-v3-row-remove]')) run(pid, () => removeLine(pid), reload);
        else if (e.target.closest('[data-v3-row-inc]')) run(pid, () => setQty(pid, 1), reload);
        else if (e.target.closest('[data-v3-row-dec]')) run(pid, () => setQty(pid, -1), reload);
    });

    // Очистка корзины: два нажатия (второе подтверждает), без системных окон.
    const clearBtn = dock?.querySelector('[data-v3-dock-clear]');
    let clearTimer = null;
    const resetClear = () => {
        if (!clearBtn) return;
        clearTimeout(clearTimer);
        clearBtn.classList.remove('is-confirm');
        clearBtn.textContent = 'Очистить';
    };
    clearBtn?.addEventListener('click', () => {
        if (!clearBtn.classList.contains('is-confirm')) {
            clearBtn.classList.add('is-confirm');
            clearBtn.textContent = 'Точно очистить?';
            clearTimer = setTimeout(resetClear, 3500);
            return;
        }
        resetClear();
        const ids = Array.from(dock.querySelectorAll('.v3-dock-item')).map((n) => n.dataset.itemId);
        run('clear', async () => {
            let data = null;
            for (const id of ids) data = await request(cfg.destroyUrl.replace('__ID__', id), 'DELETE');
            if (data) apply(data);
        }, () => location.reload());
    });

    dock?.querySelector('[data-v3-dock-min]')?.addEventListener('click', () => setMin(true, true));

    if (miniEl) {
        let miniY = null;
        const miniFinish = (y) => {
            if (miniY === null) return;
            const dy = y - miniY;
            miniY = null;
            if (dy > -28) return;
            swiped = true;
            setTimeout(() => { swiped = false; }, 350);
            setMin(false, true);
        };
        miniEl.addEventListener('pointerdown', (e) => { miniY = e.clientY; });
        miniEl.addEventListener('pointerup', (e) => miniFinish(e.clientY));
        miniEl.addEventListener('pointercancel', () => { miniY = null; });
        miniEl.addEventListener('click', (e) => {
            if (swiped || e.target.closest('.v3-dock-mini-go')) return;
            setMin(false, true);
        });
        miniEl.addEventListener('keydown', (e) => {
            if (e.target !== miniEl) return; // Enter на ссылке «Оформить заказ» работает как обычно
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setMin(false, true); }
        });
    }

    // Переход на страницу «Назад» из кэша: актуализируем состояние.
    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });
})();

(() => {
    const btn = document.querySelector('[data-v3-mega-toggle]');
    const panel = document.getElementById('v3Mega');
    if (!btn || !panel) return;

    const setOpen = (open, returnFocus = false) => {
        panel.hidden = !open;
        btn.setAttribute('aria-expanded', String(open));
        if (!open && returnFocus) btn.focus();
    };

    btn.addEventListener('click', () => setOpen(panel.hidden));

    document.addEventListener('click', (e) => {
        if (!panel.hidden && !panel.contains(e.target) && !btn.contains(e.target)) setOpen(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !panel.hidden) setOpen(false, true);
    });
})();

// Живой поиск: подсказки с допуском опечаток.
(() => {
  const initSearch = (form) => {
    const input = form.querySelector('input[name="search"]');
    const box = form.querySelector('.v3-suggest');
    const url = form.dataset.suggestUrl;
    let timer = null;
    let ctrl = null;
    let active = -1;

    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const items = () => Array.from(box.querySelectorAll('.v3-sg-item'));
    const close = () => { box.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; };
    const open = () => { box.hidden = false; input.setAttribute('aria-expanded', 'true'); };
    const highlight = (i) => {
        const list = items();
        list.forEach((el, n) => el.classList.toggle('is-active', n === i));
        active = i;
        if (list[i]) list[i].scrollIntoView({ block: 'nearest' });
    };

    const render = (data, q) => {
        if (!data.items.length) {
            box.innerHTML = '<div class="v3-sg-empty">Ничего не нашли по запросу «' + esc(q) + '». Проверьте написание или попробуйте другое слово.</div>';
            open();
            return;
        }
        let html = data.fuzzy ? '<div class="v3-sg-note">Возможно, вы искали:</div>' : '';
        data.items.forEach((p) => {
            html += '<div class="v3-sg-item" role="option" data-product-id="' + p.id + '" data-add-url="' + esc(p.add_url) + '" data-in-stock="' + (p.in_stock ? '1' : '0') + '">'
                + '<a class="v3-sg-link" href="' + esc(p.url) + '">'
                + '<span class="v3-sg-pic">' + (p.image ? '<img src="' + esc(p.image) + '" alt="">' : '') + '</span>'
                + '<span class="v3-sg-txt"><span class="v3-sg-name">' + esc(p.name) + '</span>'
                + '<span class="v3-sg-meta">' + esc(p.brand) + (p.direction ? ' · ' + esc(p.direction) : '') + (p.in_stock ? '' : ' · скоро появится') + '</span></span>'
                + (p.price !== null ? '<span class="v3-sg-price">' + esc(p.price) + '</span>' : '') + '</a>'
                + '<span class="v3-sg-buy"></span></div>';
        });
        html += '<a class="v3-sg-all" href="' + esc(data.all_url) + '">Показать все результаты (' + data.total + ')</a>';
        box.innerHTML = html;
        syncBuy();
        open();
        active = -1;
    };

    const cartIcon = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3.5h2.7l2.3 11.2a1.6 1.6 0 0 0 1.6 1.3h8.1a1.6 1.6 0 0 0 1.6-1.2l1.3-6.8H6.1"/></svg>';

    // Кнопка «в корзину» или степпер в каждой строке подсказок — по текущему составу корзины.
    function syncBuy() {
        const cart = window.V3Cart ? window.V3Cart.items() : [];
        box.querySelectorAll('.v3-sg-item').forEach((row) => {
            const slot = row.querySelector('.v3-sg-buy');
            if (!slot) return;
            if (document.body.dataset.salesEnabled === '0') {
                slot.innerHTML = '<a class="v3-sg-details" href="' + esc(row.querySelector('.v3-sg-link').href) + '">Подробнее</a>';
                return;
            }
            const line = cart.find((c) => String(c.product_id) === row.dataset.productId);
            const inStock = row.dataset.inStock === '1';
            row.dataset.itemId = line ? line.id : '';
            row.dataset.qty = line ? line.quantity : 0;
            if (!inStock) {
                slot.innerHTML = '<button type="button" class="v3-sg-cartbtn" disabled aria-label="Скоро появится">' + cartIcon + '</button>';
            } else if (line && line.quantity > 0) {
                slot.innerHTML = '<span class="v3-sg-qty"><button type="button" data-sg-dec aria-label="Уменьшить количество">−</button>'
                    + '<span>' + line.quantity + '</span><button type="button" data-sg-inc aria-label="Увеличить количество">+</button></span>';
            } else {
                slot.innerHTML = '<button type="button" class="v3-sg-cartbtn" data-sg-add aria-label="Добавить в корзину">' + cartIcon + '</button>';
            }
        });
    }

    document.addEventListener('v3:cart', syncBuy);

    box.addEventListener('click', (e) => {
        const row = e.target.closest('.v3-sg-item');
        if (!row || !window.V3Cart) return;
        const pid = row.dataset.productId;
        if (e.target.closest('[data-sg-add]')) window.V3Cart.add(row.dataset.addUrl, pid);
        else if (e.target.closest('[data-sg-inc]')) window.V3Cart.change(pid, 1);
        else if (e.target.closest('[data-sg-dec]')) window.V3Cart.change(pid, -1);
    });

    const search = async () => {
        const q = input.value.trim();
        if (q.length < 2) { close(); return; }
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        try {
            const res = await fetch(url + '?q=' + encodeURIComponent(q), { signal: ctrl.signal, headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            render(await res.json(), q);
        } catch (e) { /* запрос отменён или сеть недоступна */ }
    };

    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 160); });
    input.addEventListener('focus', () => { if (input.value.trim().length >= 2 && box.innerHTML) open(); });

    input.addEventListener('keydown', (e) => {
        const list = items();
        if (e.key === 'ArrowDown' && !box.hidden && list.length) { e.preventDefault(); highlight((active + 1) % list.length); }
        else if (e.key === 'ArrowUp' && !box.hidden && list.length) { e.preventDefault(); highlight((active - 1 + list.length) % list.length); }
        else if (e.key === 'Enter' && active >= 0 && list[active]) { e.preventDefault(); location.href = list[active].querySelector('.v3-sg-link').href; }
        else if (e.key === 'Escape' && !box.hidden) { close(); }
    });

    document.addEventListener('click', (e) => { if (!form.contains(e.target)) close(); });
  };
  document.querySelectorAll('[data-v3-search]').forEach(initSearch);
})();

// Липкая полоса: поиск и кнопка «наверх». На десктопе видна, пока основной поиск ушёл за экран;
// на телефоне появляется при прокрутке вверх.
(() => {
    const bar = document.querySelector('[data-v3-sticky]');
    const anchor = document.querySelector('.v3-top .v3-search');
    if (!bar || !anchor) return;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const phone = window.matchMedia('(max-width: 760px)');
    let lastY = window.scrollY;
    let shown = false;

    const setShown = (on) => {
        if (on === shown) return;
        shown = on;
        bar.classList.toggle('is-on', on);
        bar.setAttribute('aria-hidden', on ? 'false' : 'true');
        bar.querySelectorAll('a, button, input').forEach((el) => { el.tabIndex = on ? 0 : -1; });
        if (!on) {
            const box = bar.querySelector('.v3-suggest');
            if (box) box.hidden = true;
            bar.querySelector('input')?.blur();
        }
    };

    const update = () => {
        const y = window.scrollY;
        const away = anchor.getBoundingClientRect().bottom < 0;
        if (!away) setShown(false);
        else if (!phone.matches) setShown(true);
        else if (y < lastY - 4) setShown(true);
        else if (y > lastY + 4) setShown(false);
        lastY = y;
    };

    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => { ticking = false; update(); });
    }, { passive: true });
    window.addEventListener('resize', update);
    update();

    bar.querySelector('[data-v3-up]')?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    });
})();
