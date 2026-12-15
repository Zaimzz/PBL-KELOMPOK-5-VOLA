@props([
    'name' => 'city',
    'id' => 'city',
    'value' => '',
    'placeholder' => 'Pilih atau ketik nama kota...',
    'disabled' => false,
    'required' => false,
    'hasError' => false,
    'cities' => null,
])

@php
    $cityOptions = $cities ?? [
        'Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta', 'Semarang',
        'Medan', 'Makassar', 'Denpasar', 'Tangerang', 'Depok',
        'Bekasi', 'Bogor', 'Malang', 'Palembang', 'Batam',
        'Pekanbaru', 'Padang', 'Bandar Lampung', 'Surakarta', 'Cirebon',
        'Samarinda', 'Balikpapan', 'Banjarmasin', 'Pontianak', 'Manado',
        'Mataram', 'Kupang', 'Jambi', 'Bengkulu', 'Serang',
        'Sukabumi', 'Tasikmalaya', 'Purwokerto', 'Magelang', 'Kediri',
        'Palu', 'Kendari', 'Ambon', 'Jayapura', 'Sorong',
        'Ternate', 'Banda Aceh',
    ];
@endphp

<div
    x-data="{
        city: @js((string) $value),
        open: false,
        cities: @js(array_values($cityOptions)),
        get filteredCities() {
            const q = (this.city || '').trim().toLowerCase();
            if (q === '') {
                return this.cities;
            }
            return this.cities.filter((item) => item.toLowerCase().includes(q));
        },
        get hasExactMatch() {
            const q = (this.city || '').trim().toLowerCase();
            if (q === '') {
                return true;
            }
            return this.cities.some((item) => item.toLowerCase() === q);
        },
        select(item) {
            this.city = item;
            this.open = false;
        },
    }"
    x-on:click.outside="open = false"
    class="relative"
>
    <div class="relative">
        <input
            type="text"
            name="{{ $name }}"
            id="{{ $id }}"
            value="{{ $value }}"
            x-model="city"
            autocomplete="off"
            @if ($required) required @endif
            @if ($disabled)
                disabled
            @else
                x-on:focus="open = true"
                x-on:input="open = true"
                x-on:keydown.escape="open = false"
            @endif
            placeholder="{{ $placeholder }}"
            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm pr-16 {{ $disabled ? 'bg-gray-50 text-gray-500 cursor-not-allowed' : '' }} {{ $hasError ? 'border-red-300' : '' }}"
        >

        @if (! $disabled)
            <div class="absolute inset-y-0 right-0 flex items-center gap-1 pr-2.5">
                <button
                    type="button"
                    x-show="(city || '').length > 0"
                    x-on:click="city = ''; open = true; $nextTick(() => document.getElementById('{{ $id }}')?.focus())"
                    class="p-1 text-gray-400 hover:text-gray-600 rounded-md"
                    aria-label="Hapus kota"
                    x-cloak
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
                <button
                    type="button"
                    x-on:click="open = !open"
                    class="p-1 text-gray-400 hover:text-gray-600 rounded-md"
                    aria-label="Tampilkan daftar kota"
                >
                    <svg class="w-4 h-4 transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>
        @endif
    </div>

    @if (! $disabled)
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg shadow-slate-900/10 z-40 overflow-hidden"
            x-cloak
        >
            <div class="max-h-56 overflow-y-auto overscroll-contain py-1.5">
                <template x-for="item in filteredCities" :key="item">
                    <button
                        type="button"
                        x-on:click="select(item)"
                        class="w-full flex items-center justify-between px-3.5 py-2 text-sm text-left transition-colors"
                        :class="(city || '').trim().toLowerCase() === item.toLowerCase() ? 'bg-indigo-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-slate-50'"
                    >
                        <span class="truncate" x-text="item"></span>
                        <svg x-show="(city || '').trim().toLowerCase() === item.toLowerCase()" class="w-4 h-4 text-brand-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    </button>
                </template>

                <template x-if="!hasExactMatch && (city || '').trim().length > 0">
                    <button
                        type="button"
                        x-on:click="select(city.trim())"
                        class="w-full flex items-center gap-2 px-3.5 py-2 text-sm text-left text-brand-700 bg-indigo-50/50 hover:bg-indigo-50 border-t border-slate-100 transition-colors"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Gunakan "<strong x-text="city.trim()"></strong>"</span>
                    </button>
                </template>
            </div>
        </div>
    @endif
</div>
