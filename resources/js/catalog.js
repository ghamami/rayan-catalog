import { initTheme, normalize, money, copyText } from './common';

initTheme();

const $ = (s, root = document) => root.querySelector(s);
const $$ = (s, root = document) => [...root.querySelectorAll(s)];

const grid = $('[data-grid]');
const cards = $$('[data-card]', grid);
const search = $('[data-search]');
const sort = $('[data-sort]');
const dialog = $('#product-dialog');
let category = '';
let visible = cards;
let current = 0;

function apply() {
    const words = normalize(search.value).split(' ').filter(Boolean);
    const by = {
        default: (a, b) => a.dataset.order - b.dataset.order,
        cheap: (a, b) => a.dataset.price - b.dataset.price,
        expensive: (a, b) => b.dataset.price - a.dataset.price,
        name: (a, b) => a.dataset.name.localeCompare(b.dataset.name, 'fa'),
    }[sort.value];
    const sorted = [...cards].sort(by);
    sorted.forEach((card) => {
        card.hidden = !((!category || card.dataset.category === category) && words.every((w) => card.dataset.search.includes(w)));
        grid.append(card);
    });
    visible = sorted.filter((c) => !c.hidden);
    $('[data-count]').textContent = `${visible.length.toLocaleString('fa-IR')} کالا`;
    $('[data-empty]').hidden = visible.length > 0;
}

search.addEventListener('input', apply);
sort.addEventListener('change', apply);
$$('[data-category-chip]').forEach((chip) => chip.addEventListener('click', () => {
    category = chip.dataset.categoryChip;
    $$('[data-category-chip]').forEach((c) => {
        c.classList.toggle('chip-on', c === chip);
        c.setAttribute('aria-pressed', c === chip);
    });
    apply();
}));

// ---- نمایش محصول ----
function show(index) {
    current = (index + visible.length) % visible.length;
    const card = visible[current];
    const image = $('[data-d-image]', dialog);
    image.hidden = !card.dataset.image;
    $('[data-d-noimage]', dialog).hidden = Boolean(card.dataset.image);
    if (card.dataset.image) image.src = card.dataset.image;
    image.alt = card.dataset.name;
    $('[data-d-name]', dialog).textContent = card.dataset.name;
    $('[data-d-meta]', dialog).textContent = card.dataset.meta;
    $('[data-d-price]', dialog).textContent = card.dataset.priceLabel;
    $('[data-d-desc]', dialog).textContent = card.dataset.description;
}
const open = (card) => {
    show(visible.indexOf(card));
    dialog.showModal();
    document.body.style.overflow = 'hidden';
};
grid.addEventListener('click', (e) => {
    const card = e.target.closest('[data-card]');
    if (!card) return;
    if (e.target.closest('[data-add]')) return add(card);
    open(card);
});
dialog.addEventListener('close', () => {
    document.body.style.overflow = '';
    visible[current]?.scrollIntoView({ block: 'nearest' });
});
dialog.addEventListener('click', (e) => e.target === dialog && dialog.close());
$('[data-d-close]').addEventListener('click', () => dialog.close());
$('[data-d-next]').addEventListener('click', () => show(current + 1));
$('[data-d-prev]').addEventListener('click', () => show(current - 1));
dialog.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') show(current + 1);
    if (e.key === 'ArrowRight') show(current - 1);
});
let startX = null;
dialog.addEventListener('touchstart', (e) => (startX = e.changedTouches[0].clientX), { passive: true });
dialog.addEventListener('touchend', (e) => {
    const delta = e.changedTouches[0].clientX - startX;
    if (Math.abs(delta) > 60) show(current + (delta > 0 ? 1 : -1));
}, { passive: true });

// ---- سبد سفارش واتساپ (فقط وقتی شماره تنظیم شده باشد) ----
const cartBox = $('[data-cart]');
let orderText = '';
let cart = {};
try { cart = JSON.parse(localStorage.getItem('order') || '{}'); } catch { /* نادیده */ }
const byId = Object.fromEntries(cards.map((c) => [c.dataset.id, c]));

function renderCart() {
    if (!cartBox) return;
    Object.keys(cart).forEach((id) => byId[id] || delete cart[id]);
    try { localStorage.setItem('order', JSON.stringify(cart)); } catch { /* نادیده */ }
    const ids = Object.keys(cart);
    cartBox.hidden = ids.length === 0;
    const showPrices = cartBox.dataset.prices === '1';
    const total = ids.reduce((sum, id) => sum + Number(byId[id].dataset.price) * cart[id], 0);
    $('[data-cart-count]').textContent = `${ids.length.toLocaleString('fa-IR')} کالا در سفارش`;
    $('[data-cart-total]').textContent = showPrices ? `${money(total)} تومان` : '';
    $('[data-cart-items]').replaceChildren(...ids.map((id) => {
        const row = $('#cart-row').content.firstElementChild.cloneNode(true);
        $('[data-name]', row).textContent = byId[id].dataset.name;
        $('[data-qty]', row).textContent = cart[id].toLocaleString('fa-IR');
        $('[data-plus]', row).addEventListener('click', () => { cart[id]++; renderCart(); });
        $('[data-minus]', row).addEventListener('click', () => { if (--cart[id] < 1) delete cart[id]; renderCart(); });
        return row;
    }));
    const lines = ids.map((id, i) => `${i + 1}. ${byId[id].dataset.name} — ${cart[id]} ${byId[id].dataset.unit}`);
    orderText = ['سلام، سفارش من:', ...lines].join('\n');
    $('[data-copy-help]').hidden = true;
    $$('[data-cart-send="prefill"]').forEach((a) => (a.href = `${a.dataset.url}?text=${encodeURIComponent(orderText)}`));
}
// بله و روبیکا متن آماده نمی‌گیرند: متن کپی می‌شود و گفتگو باز می‌شود
$$('[data-cart-send="copy"]').forEach((link) => link.addEventListener('click', () => {
    const area = $('[data-copy-text]');
    area.value = orderText;
    $('[data-copy-help]').hidden = false;
    copyText(orderText).then((ok) => {
        $('[data-copy-status]').textContent = ok
            ? 'متن سفارش کپی شد؛ در گفتگو آن را جای‌گذاری (Paste) و ارسال کنید.'
            : 'متن زیر را کپی کنید و در گفتگو بفرستید.';
    });
}));
function add(card) {
    cart[card.dataset.id] = (cart[card.dataset.id] || 0) + 1;
    renderCart();
    const button = $('[data-add]', card);
    if (!button) return;
    const flip = (added) => {
        $('[data-plus-icon]', button).classList.toggle('hidden', added);
        $('[data-check-icon]', button).classList.toggle('hidden', !added);
    };
    flip(true);
    setTimeout(() => flip(false), 900);
}
$('[data-d-add]')?.addEventListener('click', () => { add(visible[current]); dialog.close(); });

apply();
renderCart();
