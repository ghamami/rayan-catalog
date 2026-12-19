import { initTheme, copyText } from './common';

initTheme();

const share = document.querySelector('[data-share]');
share?.addEventListener('click', async () => {
    const url = location.origin + location.pathname;
    if (navigator.share) {
        try { await navigator.share({ title: document.title, url }); } catch { /* کاربر منصرف شد */ }
        return;
    }
    const label = share.querySelector('[data-share-label]');
    label.textContent = (await copyText(url)) ? 'لینک کپی شد ✓' : url;
});
