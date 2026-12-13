import Alpine from 'alpinejs';
import newsCarousel from './news-carousel';
import newsForm from './news-form';

window.Alpine = Alpine;

// Synchronize client storage state with per-guard session cookies
(function syncSessionState() {
    const secureAttr = window.location.protocol === 'https:' ? '; Secure' : '';
    const guardStorageKeys = [
        { guard: 'crew', remember: 'vola_remember', session: 'vola_session_active', match: (action) => action.includes('/logout') && !action.includes('/admin/logout') && !action.includes('/eo/logout') },
        { guard: 'eo', remember: 'vola_remember_eo', session: 'vola_session_active_eo', match: (action) => action.includes('/eo/logout') },
        { guard: 'admin', remember: 'vola_remember_admin', session: 'vola_session_active_admin', match: (action) => action.includes('/admin/logout') },
    ];

    // When user submits a role logout form, clear only that guard's cookies and storage
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) {
            return;
        }

        const form = e.target.closest('form');
        if (!form || !form.action || !form.action.includes('logout')) {
            return;
        }

        // Jangan hapus sesi/cookie saat form masih menunggu konfirmasi modal
        if (form.dataset.confirmTitle && form.dataset.confirmed !== '1') {
            return;
        }

        const matchedGuard = guardStorageKeys.find((g) => g.match(form.action)) || guardStorageKeys[0];

        localStorage.removeItem(matchedGuard.remember);
        localStorage.removeItem('vola_remember_email');
        sessionStorage.removeItem(matchedGuard.session);
        if (sessionStorage.getItem('vola_tab_guard') === matchedGuard.guard) {
            sessionStorage.removeItem('vola_tab_guard');
        }
        document.cookie = `${matchedGuard.remember}=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax${secureAttr}`;
        document.cookie = `${matchedGuard.session}=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax${secureAttr}`;
    });

    const cookies = document.cookie.split('; ').map((cookie) => cookie.trim());

    guardStorageKeys.forEach(({ remember, session }) => {
        const isRemembered = localStorage.getItem(remember) === 'true';
        const hasSessionCookie = cookies.includes(`${session}=1`);

        if (isRemembered) {
            document.cookie = `${remember}=1; path=/; max-age=157680000; SameSite=Lax${secureAttr}`;
        } else if (hasSessionCookie || sessionStorage.getItem(session) === 'true') {
            sessionStorage.setItem(session, 'true');
            document.cookie = `${session}=1; path=/; SameSite=Lax${secureAttr}`;
        }
    });
})();

Alpine.data('newsCarousel', newsCarousel);
Alpine.data('newsForm', newsForm);

Alpine.start();
