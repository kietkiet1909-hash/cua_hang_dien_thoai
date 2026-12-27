// Tương tác của cửa hàng: gợi ý tìm kiếm, bộ lọc, chọn phiên bản, giỏ hàng, so sánh.
'use strict';

function setCount(selector, count) {
    document.querySelectorAll(selector).forEach((badge) => {
        badge.textContent = count;
        badge.hidden = count === 0;
    });
}

/** Tải trang khác và chỉ thay một vùng. Server vẫn là nơi duy nhất dựng HTML, giá và tồn kho. */
let swapRequest = null;
async function swapRegion(id, url) {
    const region = document.getElementById(id);
    swapRequest?.abort();
    swapRequest = new AbortController();
    region.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, { signal: swapRequest.signal });
        const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById(id);
        if (!response.ok || !fresh) {
            throw new Error('swap');
        }
        region.replaceWith(document.adoptNode(fresh));
        history.replaceState(null, '', url);
        return true;
    } catch (error) {
        if (error.name !== 'AbortError') {
            window.location.assign(url);
        }
        return false;
    }
}

// --- Gợi ý tìm kiếm ---
document.querySelectorAll('[data-suggest]').forEach((form) => {
    const input = form.querySelector('input');
    const list = form.querySelector('.suggest');
    let timer;
    let latest = 0;

    const close = () => {
        list.hidden = true;
        list.replaceChildren();
    };
    const load = async () => {
        const query = input.value.trim();
        const ticket = ++latest;
        if (query.length < 2) {
            close();
            return;
        }
        let items = [];
        try {
            const response = await fetch(`${AppConfig.suggest}?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } });
            items = response.ok ? (await response.json()).data.items : [];
        } catch {
            items = [];
        }
        if (ticket !== latest) {
            return;
        }
        list.replaceChildren(...items.map((item) => {
            const link = document.createElement('a');
            const image = document.createElement('img');
            const name = document.createElement('span');
            const price = document.createElement('small');
            link.href = item.url;
            image.src = item.image;
            image.alt = '';
            image.width = image.height = 44;
            name.textContent = item.name;
            price.textContent = item.price;
            link.append(image, name, price);
            const row = document.createElement('li');
            row.append(link);
            return row;
        }));
        list.hidden = items.length === 0;
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(load, 220);
    });
    form.addEventListener('keydown', (event) => {
        const links = [...list.querySelectorAll('a')];
        const index = links.indexOf(document.activeElement);
        if (event.key === 'Escape') {
            close();
            input.focus();
        } else if (event.key === 'ArrowDown' && links.length) {
            event.preventDefault();
            (links[index + 1] || links[0]).focus();
        } else if (event.key === 'ArrowUp' && index >= 0) {
            event.preventDefault();
            (links[index - 1] || input).focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!form.contains(event.target)) {
            close();
        }
    });
});

// --- Bộ lọc ---
const filters = document.querySelector('[data-filters]');
if (filters) {
    const wide = window.matchMedia('(min-width: 900px)');
    const sync = () => { filters.open = wide.matches; };
    sync();
    wide.addEventListener('change', sync);
    filters.querySelector('summary').addEventListener('click', (event) => {
        if (wide.matches) {
            event.preventDefault();
        }
    });

    const form = filters.querySelector('[data-filter-form]');
    const apply = async () => {
        const query = new URLSearchParams();
        for (const [key, value] of new FormData(form)) {
            if (value !== '') {
                query.append(key, value);
            }
        }
        if (await swapRegion('results', `${form.action}?${query}`)) {
            filters.querySelectorAll('[data-price]').forEach((link) => {
                const active = link.dataset.price === `${form.price_min.value || 0}-${form.price_max.value || 0}`;
                link.toggleAttribute('aria-current', active);
            });
        }
    };
    form.addEventListener('change', apply);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        apply();
        if (!wide.matches) {
            filters.open = false;
        }
    });
    form.addEventListener('click', (event) => {
        const link = event.target.closest('[data-price]');
        if (link) {
            event.preventDefault();
            const [min, max] = link.dataset.price.split('-');
            form.price_min.value = min === '0' ? '' : min;
            form.price_max.value = max === '0' ? '' : max;
            apply();
        }
    });
}

document.addEventListener('click', async (event) => {
    // --- Chọn màu / dung lượng ---
    const option = event.target.closest('[data-variant]');
    if (option && !event.ctrlKey && !event.metaKey) {
        event.preventDefault();
        if (await swapRegion('buy-box', option.href)) {
            document.querySelector(`[data-variant="${option.dataset.variant}"]`)?.focus();
        }
        return;
    }
    // --- Ảnh nhỏ ---
    const thumb = event.target.closest('[data-thumb]');
    if (thumb && !event.ctrlKey && !event.metaKey) {
        event.preventDefault();
        document.getElementById('main-image').src = thumb.href;
        document.querySelectorAll('[data-thumb]').forEach((other) => other.toggleAttribute('aria-current', other === thumb));
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target;

    // --- Thêm vào giỏ (nút "Mua ngay" vẫn gửi form bình thường để sang trang đặt hàng) ---
    if (form.matches('[data-cart-add]') && event.submitter?.name !== 'buy') {
        event.preventDefault();
        event.submitter?.setAttribute('aria-busy', 'true');
        try {
            const result = await postForm(form.action, new FormData(form));
            setCount('[data-cart-count]', result.data.count);
            toast(result.message);
        } catch (error) {
            toast(error.message, true);
        }
        event.submitter?.removeAttribute('aria-busy');
        return;
    }

    // --- Thêm / bỏ so sánh ngay trên thẻ sản phẩm ---
    if (form.matches('[data-compare]')) {
        event.preventDefault();
        const on = form.dataset.compare === 'on';
        try {
            const result = await postForm(on ? form.dataset.remove : form.dataset.add, new FormData(form));
            setCount('[data-compare-count]', result.data.count);
            form.dataset.compare = on ? 'off' : 'on';
            const text = on ? AppConfig.t.compare_add : AppConfig.t.compare_remove;
            const button = form.querySelector('button');
            button.querySelector('span').textContent = text;
            button.setAttribute('aria-label', `${text}: ${form.closest('.card').querySelector('h3').textContent}`);
            toast(result.message);
        } catch (error) {
            toast(error.message, true);
        }
    }
}, true);

// --- Đổi số lượng trong giỏ ---
document.querySelectorAll('[data-cart-qty]').forEach((form) => {
    const input = form.elements.quantity;
    let saved = input.value;
    const save = async () => {
        if (!input.reportValidity() || input.value === saved) {
            return;
        }
        try {
            const { data } = await postForm(form.action, new FormData(form));
            saved = input.value;
            setCount('[data-cart-count]', data.count);
            document.querySelector('[data-cart-total]').textContent = data.total;
            document.querySelector('[data-checkout]').hidden = !data.ok;
            document.querySelector('[data-cart-blocked]').hidden = data.ok;
            document.querySelectorAll('[data-line]').forEach((row) => {
                const line = data.lines[row.dataset.line];
                if (line) {
                    row.querySelector('[data-line-total]').textContent = line.total;
                    row.querySelector('[data-problem]').hidden = line.problem === null;
                }
            });
        } catch (error) {
            input.value = saved;
            toast(error.message, true);
        }
    };
    input.addEventListener('change', save);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        save();
    });
});
