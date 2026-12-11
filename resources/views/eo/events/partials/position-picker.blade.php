@php
    $existingPositionNames = $event->positions->pluck('name')->values()->all();
    $positionCategoryOptions = collect($positionCatalog)
        ->pluck('name')
        ->push(\App\Models\PositionType::OTHER_CATEGORY)
        ->values()
        ->all();
    $positionFormErrors = collect($errors->messages())
        ->filter(fn ($messages, $key) => str_starts_with((string) $key, 'positions'))
        ->flatten()
        ->unique()
        ->values();
@endphp

<div x-data="positionPicker({{ Js::from([
         'categories' => $positionCatalog,
         'categoryOptions' => $positionCategoryOptions,
         'existingNames' => $existingPositionNames,
         'recommendationUrl' => route('eo.positions.recommendation'),
         'initial' => old('positions', []),
         'expandInitial' => $positionFormErrors->isNotEmpty(),
     ]) }})">
    <div class="crew-reveal bg-white border border-slate-200/85 rounded-3xl shadow-sm overflow-hidden">
        {{-- Header --}}
        <div class="px-5 py-4 border-b border-indigo-100/80 bg-gradient-to-r from-indigo-50/55 via-[#FAF9FF] to-white flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 bg-white border border-indigo-100 text-brand-700 rounded-xl flex items-center justify-center text-sm font-extrabold shrink-0 shadow-2xs">3</div>
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-slate-900 leading-tight">Posisi Crew yang Dibutuhkan</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Pilih dari katalog atau tambah manual.</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-1 rounded-full border transition-colors shrink-0"
                  :class="staged.length > 0 ? 'text-brand-700 bg-indigo-50 border-indigo-200/80' : 'text-slate-500 bg-white border-slate-200/80'">
                <span x-text="staged.length"></span>
                <span>dipilih</span>
                <template x-if="staged.length > 0">
                    <span class="text-indigo-300">&bull;</span>
                </template>
                <template x-if="staged.length > 0">
                    <span><span x-text="totalQuota"></span> Crew</span>
                </template>
            </span>
        </div>

        {{-- Tab Pilihan Metode Tambah Posisi --}}
        <div class="px-5 bg-white border-b border-slate-100">
            <nav class="flex items-center gap-5 overflow-x-auto -mb-px" aria-label="Metode Tambah Posisi">
                <button type="button"
                        x-on:click="method = 'catalog'"
                        :class="method === 'catalog'
                            ? 'border-brand-600 text-brand-600'
                            : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                        class="py-3 border-b-2 font-bold text-xs sm:text-sm whitespace-nowrap transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                    </svg>
                    <span>Pilih Katalog</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                          :class="method === 'catalog' ? 'bg-indigo-50 text-brand-700' : 'bg-slate-100 text-slate-600'">
                        {{ count($positionCatalog) }}
                    </span>
                </button>

                <button type="button"
                        x-on:click="method = 'manual'"
                        :class="method === 'manual'
                            ? 'border-brand-600 text-brand-600'
                            : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                        class="py-3 border-b-2 font-bold text-xs sm:text-sm whitespace-nowrap transition-colors inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Manual</span>
                </button>
            </nav>
        </div>

        {{-- Server-side errors --}}
        @if ($positionFormErrors->isNotEmpty())
            <div class="mx-5 mt-4 p-3.5 bg-rose-50 border border-rose-200 rounded-2xl">
                <ul class="list-disc list-inside text-xs text-rose-700 space-y-0.5">
                    @foreach ($positionFormErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Area Pemilihan Posisi --}}
        <div class="p-5">
            {{-- Catalog method --}}
            <div x-show="method === 'catalog'" style="display:block">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2.5">Kategori Posisi</p>
                <div class="flex flex-wrap gap-1.5 mb-4">
                    <template x-for="category in categories" :key="category.name">
                        <button type="button"
                                x-on:click="activeCategory = category.name"
                                :class="activeCategory === category.name ? 'bg-brand-600 text-white border-brand-600 shadow-sm shadow-indigo-500/20' : 'bg-white text-slate-600 border-slate-200 hover:border-indigo-200 hover:text-brand-600'"
                                class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold border rounded-full transition-all cursor-pointer">
                            <span x-text="category.name"></span>
                            <span x-show="stagedCountIn(category) > 0"
                                  :class="activeCategory === category.name ? 'bg-white/20 text-white' : 'bg-indigo-50 text-brand-700'"
                                  class="text-[10px] font-extrabold rounded-full px-1.5 py-0.5"
                                  x-text="stagedCountIn(category)"></span>
                        </button>
                    </template>
                </div>

                <template x-for="category in categories" :key="'list-' + category.name">
                    <div x-show="activeCategory === category.name" class="grid grid-cols-2 gap-2">
                        <template x-for="position in category.positions" :key="position.id">
                            <button type="button"
                                    x-on:click="toggleCatalog(position, category.name)"
                                    :disabled="isExisting(position.name)"
                                    :class="isStaged(position.id)
                                        ? 'border-brand-500 bg-indigo-50/75 text-brand-900 ring-1 ring-brand-500/20'
                                        : (isExisting(position.name) ? 'border-slate-200/80 bg-slate-50 text-slate-400 cursor-not-allowed' : 'border-slate-200 bg-white hover:border-indigo-200 hover:bg-indigo-50/25 text-slate-800 cursor-pointer')"
                                    class="flex items-center justify-between gap-2 px-3 py-2.5 border rounded-xl text-left transition-all">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span :class="isStaged(position.id)
                                        ? 'bg-brand-600 border-brand-600'
                                        : (isExisting(position.name) ? 'bg-slate-200 border-slate-300' : 'bg-white border-slate-300')"
                                          class="w-4 h-4 shrink-0 rounded border flex items-center justify-center transition-colors">
                                        <svg x-show="isStaged(position.id)" class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <svg x-show="!isStaged(position.id) && isExisting(position.name)" class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    <span class="text-xs font-semibold truncate" x-text="position.name"></span>
                                </span>

                                <span x-show="isExisting(position.name)" class="text-[10px] font-bold text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded-full shrink-0">Ada</span>
                            </button>
                        </template>
                    </div>
                </template>

                <p x-show="categories.length === 0" class="text-xs text-slate-500 italic">Katalog posisi belum tersedia. Gunakan tab Tambah Manual di atas.</p>
            </div>

            {{-- Manual method --}}
            <div x-show="method === 'manual'" style="display:none" class="space-y-3.5">
                <div class="grid grid-cols-12 gap-2.5 sm:gap-3">
                    <div class="col-span-8">
                        <label for="manual_position_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Posisi <span class="text-rose-500">*</span></label>
                        <input type="text" id="manual_position_name" maxlength="255"
                               x-model="manual.name"
                               x-on:input="onManualNameInput()"
                               x-on:keydown.enter.prevent="addManual()"
                               placeholder="Contoh: Video Editor, Stage Manager"
                               class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm">
                    </div>
                    <div class="col-span-4">
                        <label for="manual_position_quota" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kuota <span class="text-rose-500">*</span></label>
                        <input type="number" id="manual_position_quota" min="1" max="9999"
                               x-model="manual.quota"
                               class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm">
                    </div>
                </div>

                <div>
                    <label for="manual_position_category" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kategori <span class="text-[11px] text-slate-400 font-normal normal-case">(opsional)</span></label>
                    <select id="manual_position_category" x-model="manual.category"
                            class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm">
                        <option value="">&mdash; Pilih kategori &mdash;</option>
                        <template x-for="option in categoryOptions" :key="option">
                            <option :value="option" x-text="option"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="manual_position_description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggung Jawab / Deskripsi <span class="text-[11px] text-slate-400 font-normal normal-case">(opsional)</span></label>
                    <textarea id="manual_position_description" rows="2" maxlength="1000"
                              x-model="manual.description"
                              x-on:input="manual.descTouched = true"
                              placeholder="Deskripsikan tugas posisi ini..."
                              class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm"></textarea>
                </div>

                <div>
                    <label for="manual_position_requirements" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kualifikasi / Persyaratan <span class="text-[11px] text-slate-400 font-normal normal-case">(opsional)</span></label>
                    <textarea id="manual_position_requirements" rows="2" maxlength="1000"
                              x-model="manual.requirements"
                              x-on:input="manual.reqTouched = true"
                              placeholder="Syarat yang dibutuhkan untuk posisi ini..."
                              class="w-full rounded-xl border-slate-200 shadow-2xs focus:border-brand-500 focus:ring-2 focus:ring-indigo-500/15 text-sm"></textarea>
                </div>

                <p x-show="manual.recommended" class="text-xs text-brand-700 bg-indigo-50 border border-indigo-200 rounded-xl px-3 py-2">
                    Deskripsi &amp; kualifikasi diisi otomatis. Silakan sesuaikan jika perlu.
                </p>
                <p x-show="manual.noRecommendation" class="text-xs text-slate-500">
                    Belum ada rekomendasi untuk posisi ini. Anda dapat mengisinya sendiri atau membiarkannya kosong.
                </p>

                <p x-show="manualError" x-text="manualError" class="text-xs font-semibold text-rose-600"></p>

                <div class="flex justify-end pt-1">
                    <button type="button" x-on:click="addManual()"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2 bg-indigo-50 border border-indigo-200 text-brand-700 text-xs font-bold rounded-xl hover:bg-indigo-100 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambahkan ke Daftar</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Staged positions + submit (Full-bleed divide-y, muncul rapi saat ada posisi dipilih) --}}
        <form action="{{ route('eo.events.positions.store-many', $event) }}" method="POST">
            @csrf

            <div x-show="staged.length > 0" style="display:none" class="border-t border-slate-200/80">
                <div class="px-5 py-2.5 bg-slate-50/75 border-b border-slate-200/75 flex items-center justify-between gap-2">
                    <h3 class="text-[11px] font-bold text-slate-600 uppercase tracking-wider">Daftar Siap Disimpan</h3>
                    <button type="button"
                            x-on:click="clearStaged()"
                            class="text-xs font-semibold text-slate-500 hover:text-rose-600 transition-colors cursor-pointer">
                        Kosongkan
                    </button>
                </div>

                <div class="divide-y divide-slate-200/75">
                    <template x-for="(item, index) in staged" :key="item.uid">
                        <div class="px-5 py-3.5 hover:bg-slate-50/50 transition-colors">
                            <input type="hidden" :name="'positions[' + index + '][position_type_id]'" :value="item.type_id ?? ''">
                            <input type="hidden" :name="'positions[' + index + '][name]'" :value="item.name">
                            <input type="hidden" :name="'positions[' + index + '][category]'" :value="item.category ?? ''">

                            {{-- Baris Ringkas Utama --}}
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="text-sm font-bold text-slate-900" x-text="item.name"></p>
                                        <span x-show="item.source === 'catalog'" class="text-[10px] font-bold text-brand-700 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-full">Katalog</span>
                                        <span x-show="item.source === 'manual'" class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full">Manual</span>
                                    </div>
                                    <p x-show="item.category" class="text-[11px] text-slate-500 mt-0.5" x-text="item.category"></p>
                                </div>

                                <button type="button" x-on:click="removeStaged(index)"
                                        class="p-1 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg shrink-0 transition-colors cursor-pointer" aria-label="Hapus posisi dari daftar">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-600">
                                    <span>Kuota</span>
                                    <input type="number" min="1" max="9999"
                                           :name="'positions[' + index + '][quota]'"
                                           x-model="item.quota"
                                           class="w-20 rounded-xl border-slate-200 text-xs font-bold text-center py-1.5 focus:border-brand-500 focus:ring-indigo-500/15 bg-white">
                                </label>

                                <button type="button"
                                        x-on:click="item.expanded = !item.expanded"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                                    <span x-text="item.expanded ? 'Tutup Rincian' : 'Atur Rincian'"></span>
                                    <svg class="w-3.5 h-3.5 transition-transform" :class="item.expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                            </div>

                            {{-- Rincian Collapsible (tetap ter-submit meski terlipat karena pakai x-show) --}}
                            <div x-show="item.expanded" style="display:none" class="mt-3 pt-3 border-t border-slate-100 space-y-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggung Jawab / Deskripsi</label>
                                    <textarea rows="3" maxlength="1000"
                                              :name="'positions[' + index + '][description]'"
                                              x-model="item.description"
                                              class="w-full rounded-xl border-slate-200 text-xs sm:text-sm focus:border-brand-500 focus:ring-indigo-500/15 bg-white"></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kualifikasi / Persyaratan</label>
                                    <textarea rows="3" maxlength="1000"
                                              :name="'positions[' + index + '][requirements]'"
                                              x-model="item.requirements"
                                              class="w-full rounded-xl border-slate-200 text-xs sm:text-sm focus:border-brand-500 focus:ring-indigo-500/15 bg-white"></textarea>
                                </div>

                                <div x-show="item.source === 'catalog'" class="flex justify-end">
                                    <button type="button" x-on:click="resetToDefault(item)"
                                            class="text-xs font-bold text-brand-600 hover:text-brand-700 cursor-pointer">
                                        Kembalikan ke bawaan katalog
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Footer Simpan Posisi --}}
            <div class="px-5 py-4 bg-slate-50/60 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <p x-show="staged.length === 0" class="text-xs text-slate-500">
                    Pilih minimal satu posisi di atas untuk disimpan.
                </p>
                <p x-show="staged.length > 0" style="display:none" class="text-xs text-slate-600 font-medium">
                    <strong class="text-slate-900" x-text="staged.length"></strong> posisi &bull; <strong class="text-slate-900" x-text="totalQuota"></strong> Crew
                </p>

                <button type="submit"
                        :disabled="staged.length === 0"
                        :class="staged.length === 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-brand-700 cursor-pointer'"
                        class="lp-btn-shimmer ml-auto px-5 py-2.5 bg-brand-600 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm shadow-indigo-500/20 transition-all shrink-0">
                    Simpan <span x-text="staged.length"></span> Posisi
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function positionPicker(config) {
    return {
        method: 'catalog',
        categories: config.categories || [],
        categoryOptions: config.categoryOptions || [],
        existingNames: (config.existingNames || []).map((name) => String(name).trim().toLowerCase()),
        recommendationUrl: config.recommendationUrl,
        activeCategory: (config.categories && config.categories.length) ? config.categories[0].name : null,
        staged: [],
        manual: {
            name: '',
            category: '',
            quota: 1,
            description: '',
            requirements: '',
            descTouched: false,
            reqTouched: false,
            recommended: false,
            noRecommendation: false,
        },
        manualError: '',
        recommendationTimer: null,
        uidCounter: 0,

        init() {
            const expandInitial = Boolean(config.expandInitial);
            (config.initial || []).forEach((old) => {
                const typeId = old.position_type_id ? Number(old.position_type_id) : null;
                const type = typeId ? this.findType(typeId) : null;

                this.staged.push(this.makeItem({
                    type_id: type ? type.id : null,
                    name: type ? type.name : (old.name || ''),
                    category: type ? type.category : (old.category || ''),
                    quota: old.quota || 1,
                    description: old.description || '',
                    requirements: old.requirements || '',
                    source: type ? 'catalog' : 'manual',
                    autoFilled: false,
                    expanded: expandInitial,
                    defaultDescription: type ? type.description : '',
                    defaultRequirements: type ? type.requirements : '',
                }));
            });
        },

        makeItem(data) {
            this.uidCounter += 1;
            return Object.assign({ uid: this.uidCounter, expanded: false }, data);
        },

        findType(id) {
            for (const category of this.categories) {
                const found = category.positions.find((position) => position.id === id);
                if (found) {
                    return Object.assign({ category: category.name }, found);
                }
            }
            return null;
        },

        get totalQuota() {
            return this.staged.reduce((sum, item) => sum + (parseInt(item.quota, 10) || 0), 0);
        },

        stagedCountIn(category) {
            const ids = category.positions.map((position) => position.id);
            return this.staged.filter((item) => item.type_id && ids.includes(item.type_id)).length;
        },

        isStaged(typeId) {
            return this.staged.some((item) => item.type_id === typeId);
        },

        isExisting(name) {
            return this.existingNames.includes(String(name).trim().toLowerCase());
        },

        isNameStaged(name) {
            const key = String(name).trim().toLowerCase();
            return this.staged.some((item) => item.name.trim().toLowerCase() === key);
        },

        toggleCatalog(position, categoryName) {
            if (this.isExisting(position.name)) {
                return;
            }

            const index = this.staged.findIndex((item) => item.type_id === position.id);
            if (index >= 0) {
                this.staged.splice(index, 1);
                return;
            }

            this.staged.push(this.makeItem({
                type_id: position.id,
                name: position.name,
                category: categoryName,
                quota: 1,
                description: position.description,
                requirements: position.requirements,
                source: 'catalog',
                autoFilled: true,
                defaultDescription: position.description,
                defaultRequirements: position.requirements,
            }));
        },

        resetToDefault(item) {
            item.description = item.defaultDescription || '';
            item.requirements = item.defaultRequirements || '';
            item.autoFilled = true;
        },

        removeStaged(index) {
            this.staged.splice(index, 1);
        },

        clearStaged() {
            if (typeof window.openEoConfirmModal === 'function') {
                window.openEoConfirmModal({
                    tone: 'rose',
                    title: 'Kosongkan Daftar Posisi?',
                    message: 'Seluruh posisi dalam daftar siap disimpan akan dihapus.',
                    confirmLabel: 'Ya, Kosongkan',
                    onConfirm: () => {
                        this.staged = [];
                    },
                });
                return;
            }
            this.staged = [];
        },

        onManualNameInput() {
            this.manualError = '';
            clearTimeout(this.recommendationTimer);
            this.recommendationTimer = setTimeout(() => this.fetchRecommendation(), 400);
        },

        async fetchRecommendation() {
            const name = this.manual.name.trim();

            if (name.length < 3) {
                this.clearAutoFill();
                this.manual.noRecommendation = false;
                return;
            }

            try {
                const response = await fetch(this.recommendationUrl + '?name=' + encodeURIComponent(name), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!response.ok || name !== this.manual.name.trim()) {
                    return;
                }
                const data = await response.json();

                if (data.found) {
                    if (!this.manual.descTouched) {
                        this.manual.description = data.description;
                    }
                    if (!this.manual.reqTouched) {
                        this.manual.requirements = data.requirements;
                    }
                    this.manual.recommended = !this.manual.descTouched || !this.manual.reqTouched;
                    this.manual.noRecommendation = false;
                } else {
                    this.clearAutoFill();
                    this.manual.noRecommendation = true;
                }
            } catch (error) {
                console.error('Gagal memuat rekomendasi posisi:', error);
            }
        },

        clearAutoFill() {
            if (this.manual.recommended) {
                if (!this.manual.descTouched) {
                    this.manual.description = '';
                }
                if (!this.manual.reqTouched) {
                    this.manual.requirements = '';
                }
            }
            this.manual.recommended = false;
        },

        addManual() {
            const name = this.manual.name.trim().replace(/\s+/g, ' ');
            const quota = parseInt(this.manual.quota, 10);

            if (!name) {
                this.manualError = 'Nama posisi wajib diisi.';
                return;
            }
            if (!Number.isInteger(quota) || quota < 1) {
                this.manualError = 'Kuota minimal 1 orang.';
                return;
            }
            if (this.isExisting(name) || this.isNameStaged(name)) {
                this.manualError = 'Posisi "' + name + '" sudah ada atau sudah ada di daftar.';
                return;
            }

            this.staged.push(this.makeItem({
                type_id: null,
                name: name,
                category: this.manual.category || '',
                quota: quota,
                description: this.manual.description,
                requirements: this.manual.requirements,
                source: 'manual',
                autoFilled: this.manual.recommended,
                defaultDescription: '',
                defaultRequirements: '',
            }));

            this.manual = {
                name: '', category: '', quota: 1, description: '', requirements: '',
                descTouched: false, reqTouched: false, recommended: false, noRecommendation: false,
            };
            this.manualError = '';
        },
    };
}
</script>
@endpush
