@php
    $activeUser = auth('crew')->user() ?? auth('eo')->user() ?? auth('admin')->user();
    $dashboardUrl = $activeUser
        ? match ($activeUser->role) {
            \App\Enums\UserRole::Admin => route('admin.dashboard'),
            \App\Enums\UserRole::Eo => route('eo.dashboard'),
            default => route('dashboard'),
        }
        : route('login');
@endphp

<span id="lp-auth-links" class="inline-flex items-center gap-2 sm:gap-3">
    @if ($activeUser)
        <a id="lp-dashboard-link"
           href="{{ $dashboardUrl }}"
           class="lp-btn-shimmer inline-flex items-center justify-center px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold shadow-sm shadow-indigo-500/25 hover:-translate-y-0.5 transition-all">
            Dashboard
        </a>
    @else
        <a href="{{ route('login') }}"
           class="inline-flex items-center justify-center px-3 sm:px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-700 hover:border-brand-500 hover:text-brand-600 transition-all">
            Masuk
        </a>
        <a href="{{ route('register') }}"
           class="lp-btn-shimmer inline-flex items-center justify-center px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-semibold shadow-sm shadow-indigo-500/25 hover:-translate-y-0.5 transition-all">
            Daftar
        </a>
    @endif
</span>
<script>if (window.__volaSyncPublicHeader) window.__volaSyncPublicHeader();</script>
