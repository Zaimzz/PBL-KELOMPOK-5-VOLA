@php
    $guardDashboards = array_filter([
        'crew' => auth('crew')->check() ? route('dashboard') : null,
        'eo' => auth('eo')->check() ? route('eo.dashboard') : null,
        'admin' => auth('admin')->check() ? route('admin.dashboard') : null,
    ]);
@endphp

@if (session()->has('vola_tab_guard'))
    <script>
        try { sessionStorage.setItem('vola_tab_guard', @js(session('vola_tab_guard'))); } catch (_) {}
    </script>
@endif

<script>
    window.__volaAuthIsolated = @json(!empty($guardDashboards));
    window.__volaGuardDashboards = @json($guardDashboards);
    window.__volaResolvedTabGuard = null;
    (function () {
        if (!window.__volaAuthIsolated) {
            return;
        }
        try {
            var tabGuard = sessionStorage.getItem('vola_tab_guard');
            if (tabGuard && window.__volaGuardDashboards[tabGuard]) {
                window.__volaResolvedTabGuard = tabGuard;
            } else {
                if (tabGuard) {
                    sessionStorage.removeItem('vola_tab_guard');
                }
                document.documentElement.classList.add('vola-tab-guest-pending');
            }
        } catch (_) {}
    })();

    window.__volaSyncPublicHeader = function () {
        if (!window.__volaAuthIsolated) {
            document.documentElement.classList.remove('vola-tab-guest-pending');
            return;
        }

        var wrap = document.getElementById('lp-auth-links');
        if (!wrap) {
            document.documentElement.classList.remove('vola-tab-guest-pending');
            return;
        }

        var tabGuard = window.__volaResolvedTabGuard;
        var dashboards = window.__volaGuardDashboards || {};

        if (tabGuard && dashboards[tabGuard]) {
            var dashboardLink = document.getElementById('lp-dashboard-link');
            if (dashboardLink) {
                dashboardLink.setAttribute('href', dashboards[tabGuard]);
            }
        } else {
            wrap.innerHTML = '';

            var loginLink = document.createElement('a');
            loginLink.href = @js(route('login'));
            loginLink.className = 'inline-flex items-center justify-center px-3 sm:px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-700 hover:border-brand-500 hover:text-brand-600 transition-all';
            loginLink.textContent = 'Masuk';

            var registerLink = document.createElement('a');
            registerLink.href = @js(route('register'));
            registerLink.className = 'lp-btn-shimmer inline-flex items-center justify-center px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold shadow-sm shadow-indigo-500/25 hover:-translate-y-0.5 transition-all';
            registerLink.textContent = 'Daftar';

            wrap.appendChild(loginLink);
            wrap.appendChild(registerLink);
        }

        document.documentElement.classList.remove('vola-tab-guest-pending');
    };
</script>
<style>
    html.vola-tab-guest-pending #lp-auth-links { visibility: hidden; }
</style>
