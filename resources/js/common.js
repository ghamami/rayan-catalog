const FA = '۰۱۲۳۴۵۶۷۸۹';
export const latin = (s) => String(s ?? '').replace(/[۰-۹]/g, (d) => FA.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
export const normalize = (s) => latin(s).replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/[أإآ]/g, 'ا').replace(/‌/g, ' ').replace(/\s+/g, ' ').trim().toLowerCase();
export const toNumber = (s) => Number(latin(s).replace(/[,٬،\s]/g, '').replace('٫', '.')) || 0;
export const money = (n) => Math.round(n).toLocaleString('fa-IR');

export function initTheme() {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => button.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        try { localStorage.theme = dark ? 'dark' : 'light'; } catch { /* حالت خصوصی */ }
    }));
}

// چاپ همیشه با ظاهر روشن، حتی وقتی حالت شب روشن است
let wasDark = false;
window.addEventListener('beforeprint', () => {
    wasDark = document.documentElement.classList.contains('dark');
    document.documentElement.classList.remove('dark');
});
window.addEventListener('afterprint', () => wasDark && document.documentElement.classList.add('dark'));

// روی http هم کار می‌کند (navigator.clipboard فقط روی https هست)
export async function copyText(text) {
    const area = Object.assign(document.createElement('textarea'), { value: text, readOnly: true });
    area.style.cssText = 'position:fixed;opacity:0';
    document.body.append(area);
    area.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch { /* مرورگر اجازه نداد */ }
    area.remove();
    if (!ok && navigator.clipboard) ok = await navigator.clipboard.writeText(text).then(() => true, () => false);
    return ok;
}
