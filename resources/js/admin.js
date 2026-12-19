import '@majidh1/jalalidatepicker/dist/jalalidatepicker.min.js';
import { initTheme, latin, normalize, toNumber, money } from './common';

initTheme();
window.jalaliDatepicker?.startWatch({ selector: 'input[data-jdp]', persianDigits: false, zIndex: 100 });

const $ = (s, root = document) => root.querySelector(s);
const $$ = (s, root = document) => [...root.querySelectorAll(s)];

// تأیید قبل از کارهای برگشت‌ناپذیر
document.addEventListener('submit', (e) => {
    const message = e.target.dataset.confirm;
    if (message && !window.confirm(message)) e.preventDefault();
});

// جداکننده‌ی هزارگان هنگام تایپ مبلغ
const groupDigits = (input) => {
    const raw = latin(input.value);
    const negative = raw.trim().startsWith('-');
    const digits = raw.split(/[.٫]/)[0].replace(/\D/g, '');
    input.value = (negative ? '-' : '') + digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
};
document.addEventListener('input', (e) => e.target.matches('[data-money]') && groupDigits(e.target));
$$('[data-money]').forEach((i) => i.value && groupDigits(i));

$$('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

// فیلتر لحظه‌ای لیست‌ها
const list = $('[data-filter-list]');
if (list) {
    const search = $('[data-filter-search]');
    const category = $('[data-filter-category]');
    let sortable = null;
    const apply = () => {
        const q = normalize(search.value);
        const cat = category?.value ?? '';
        let shown = 0;
        $$('[data-item]', list).forEach((row) => {
            const ok = (!q || row.dataset.search.includes(q)) && (!cat || row.dataset.category === cat);
            row.hidden = !ok;
            shown += ok;
        });
        $('[data-empty]')?.toggleAttribute('hidden', shown > 0);
        // مرتب‌سازی فقط روی لیست کامل معنی دارد
        sortable?.option('disabled', Boolean(q || cat));
        $$('[data-handle]', list).forEach((h) => h.classList.toggle('invisible', Boolean(q || cat)));
    };
    search.addEventListener('input', apply);
    category?.addEventListener('change', apply);

    if (list.dataset.reorder) {
        import('sortablejs').then(({ default: Sortable }) => {
            sortable = Sortable.create(list, {
                handle: '[data-handle]',
                draggable: '[data-item]',
                animation: 150,
                forceFallback: true,
                onEnd: async () => {
                    const status = $('[data-reorder-status]');
                    status.textContent = 'در حال ذخیره‌ی ترتیب…';
                    try {
                        const response = await fetch(list.dataset.reorder, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('meta[name=csrf-token]').content },
                            body: JSON.stringify({ order: $$('[data-item]', list).map((r) => Number(r.dataset.id)) }),
                        });
                        if (!response.ok) throw new Error(response.status);
                        status.textContent = 'ترتیب ذخیره شد ✓';
                    } catch {
                        status.textContent = 'ذخیره‌ی ترتیب ناموفق بود؛ صفحه را دوباره باز کنید.';
                    }
                },
            });
            apply();
        });
    }
}

// تبدیل عکس به WebP در مرورگر (سرور هم دوباره تبدیل می‌کند)
async function decode(file) {
    try {
        return await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch (error) {
        if (!/hei[cf]/i.test(file.type + file.name)) throw error;
        const { heicTo } = await import('heic-to');
        return await createImageBitmap(await heicTo({ blob: file, type: 'image/jpeg', quality: 0.92 }));
    }
}

async function toWebp(file) {
    const bitmap = await decode(file);
    const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    const encode = (type) => new Promise((resolve) => canvas.toBlob(resolve, type, 0.85));
    let blob = await encode('image/webp');
    if (blob?.type !== 'image/webp') blob = await encode('image/png'); // سافاری قدیمی: سرور تبدیل می‌کند
    const extension = blob.type.split('/')[1];
    return new File([blob], file.name.replace(/\.[^.]*$/, '') + '.' + extension, { type: blob.type });
}

$$('[data-image-input]').forEach((input) => {
    const box = input.closest('[data-image-box]');
    const preview = $('[data-image-preview]', box);
    const note = $('[data-image-note]', box);
    const remove = $('[data-image-remove]', box);
    const buttons = () => $$('button[type=submit], button:not([type])', input.form);

    input.addEventListener('change', async () => {
        const file = input.files[0];
        if (!file) return;
        buttons().forEach((b) => (b.disabled = true));
        note.textContent = 'در حال آماده‌سازی عکس…';
        try {
            const converted = await toWebp(file);
            const transfer = new DataTransfer();
            transfer.items.add(converted);
            input.files = transfer.files;
            note.textContent = `آماده شد (${money(converted.size / 1024)} کیلوبایت)`;
        } catch {
            note.textContent = 'پیش‌تبدیل در مرورگر ممکن نشد؛ فایل اصلی برای سرور فرستاده می‌شود.';
        }
        preview.src = URL.createObjectURL(input.files[0]);
        preview.hidden = false;
        if (remove) remove.checked = false;
        buttons().forEach((b) => (b.disabled = false));
    });
    remove?.addEventListener('change', () => {
        preview.hidden = remove.checked;
        if (remove.checked) input.value = '';
    });
});

// ستون‌های دلخواه در تنظیمات
$('[data-add-column]')?.addEventListener('click', () => {
    const box = $('[data-columns]');
    const index = Date.now();
    box.insertAdjacentHTML('beforeend', $('#column-template').innerHTML.replaceAll('__i__', index));
});
document.addEventListener('click', (e) => e.target.closest('[data-remove-column]')?.closest('[data-column]').remove());

// ---------------- فرم فاکتور ----------------
const invoiceForm = $('#invoice-form');
if (invoiceForm) {
    const data = JSON.parse($('#invoice-data').textContent);
    const rows = $('[data-rows]', invoiceForm);
    const template = $('#row-template').innerHTML;
    let counter = 0;

    const totals = () => {
        let subtotal = 0;
        $$('[data-row]', rows).forEach((row, i) => {
            const line = toNumber($('[data-qty]', row).value) * toNumber($('[data-price]', row).value);
            subtotal += line;
            $('[data-line]', row).textContent = money(line);
            $('[data-number]', row).textContent = (i + 1).toLocaleString('fa-IR');
        });
        const discount = toNumber(invoiceForm.elements.discount.value);
        const vat = Math.max(0, subtotal - discount) * toNumber(invoiceForm.elements.vat_percent.value) / 100;
        $('[data-subtotal]').textContent = money(subtotal);
        $('[data-vat]').textContent = money(vat);
        $('[data-total]').textContent = money(Math.max(0, subtotal - discount) + vat);
    };

    const pick = (row, product) => {
        $('[data-desc]', row).value = product.name;
        $('[data-product-id]', row).value = product.id;
        $('[data-price]', row).value = product.price;
        groupDigits($('[data-price]', row));
        $('[data-unit]', row).textContent = product.unit;
        $('[data-suggest]', row).hidden = true;
        totals();
        $('[data-qty]', row).select();
    };

    const suggest = (row) => {
        const box = $('[data-suggest]', row);
        const words = normalize($('[data-desc]', row).value).split(' ').filter(Boolean);
        const found = data.products.filter((p) => words.every((w) => p.search.includes(w))).slice(0, 30);
        box.replaceChildren(...found.map((product) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'flex w-full items-center gap-2 px-3 py-2 text-right text-sm hover:bg-brand-50 focus:bg-brand-50 dark:hover:bg-slate-800 dark:focus:bg-slate-800';
            if (product.thumb) {
                const img = Object.assign(document.createElement('img'), { src: product.thumb, alt: '', loading: 'lazy', className: 'size-9 shrink-0 rounded-lg object-cover' });
                button.append(img);
            }
            const name = Object.assign(document.createElement('span'), { textContent: product.name, className: 'min-w-0 flex-1 break-words' });
            const price = Object.assign(document.createElement('span'), { textContent: money(product.price), className: 'shrink-0 font-bold text-brand-600' });
            button.append(name, price);
            button.addEventListener('click', () => pick(row, product));
            return button;
        }));
        box.hidden = found.length === 0;
    };

    const addRow = (item = {}) => {
        rows.insertAdjacentHTML('beforeend', template.replaceAll('__i__', counter++));
        const row = rows.lastElementChild;
        $('[data-desc]', row).value = item.description ?? '';
        $('[data-product-id]', row).value = item.product_id ?? '';
        $('[data-qty]', row).value = item.quantity ?? 1;
        $('[data-price]', row).value = item.unit_price != null ? Math.round(toNumber(item.unit_price)) : '';
        groupDigits($('[data-price]', row));
        const product = data.products.find((p) => p.id === Number(item.product_id));
        $('[data-unit]', row).textContent = product?.unit ?? '';
        // مقدار ستون‌های حذف‌شده از تنظیمات هم حفظ می‌شود
        Object.entries(item.custom_fields ?? {}).forEach(([key, value]) => {
            let field = $$('[data-custom]', row).find((f) => f.dataset.custom === key);
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = `items[${counter - 1}][custom_fields][${key}]`;
                row.append(field);
            }
            field.value = value ?? '';
        });
        return row;
    };

    rows.addEventListener('input', (e) => {
        const row = e.target.closest('[data-row]');
        if (e.target.matches('[data-desc]')) {
            $('[data-product-id]', row).value = '';
            suggest(row);
        }
        totals();
    });
    rows.addEventListener('focusin', (e) => e.target.matches('[data-desc]') && suggest(e.target.closest('[data-row]')));
    document.addEventListener('click', (e) => $$('[data-row]', rows).forEach((row) => {
        if (!row.contains(e.target)) $('[data-suggest]', row).hidden = true;
    }));
    rows.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') $('[data-suggest]', e.target.closest('[data-row]')).hidden = true;
        if (e.key === 'Enter' && e.target.matches('input')) {
            e.preventDefault(); // Enter فاکتور نیمه‌کاره را ثبت نکند
            if (e.target.matches('[data-desc]')) $('[data-suggest] button', e.target.closest('[data-row]'))?.click();
        }
    });
    rows.addEventListener('click', (e) => {
        if (!e.target.closest('[data-remove-row]')) return;
        e.target.closest('[data-row]').remove();
        if (!rows.children.length) addRow();
        totals();
    });
    $('[data-add-row]').addEventListener('click', () => {
        $('[data-desc]', addRow()).focus();
        totals();
    });
    ['discount', 'vat_percent'].forEach((n) => invoiceForm.elements[n].addEventListener('input', totals));

    // انتخاب مشتری
    const customerName = invoiceForm.elements.customer_name;
    const customerId = invoiceForm.elements.customer_id;
    const label = (c) => (c.phone ? `${c.name} — ${c.phone}` : c.name);
    customerName.addEventListener('input', () => {
        const match = data.customers.find((c) => label(c) === customerName.value || c.name === customerName.value);
        customerId.value = match?.id ?? '';
        if (match) customerName.value = match.name;
        $('[data-new-customer]').hidden = Boolean(match) || !customerName.value.trim();
    });

    (data.items.length ? data.items : [{}]).forEach(addRow);
    totals();
}
