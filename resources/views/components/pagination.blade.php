@props([
    'paginator' => null,
    'mode' => null,
    'total' => 0,
    'page' => 1,
    'perPage' => 6,
    'pageExpr' => 'currentPage',
    'totalExpr' => 'totalFiltered',
    'perPageExpr' => 'perPage',
    'onGoToPage' => 'goToPage',
    'wrapperClass' => 'mt-6 bg-white border border-slate-200/80 rounded-2xl px-5 py-3.5 shadow-sm',
])

@if ($mode === 'static')
    @if ($total > 0)
        @php
            $perPage = max(1, (int) $perPage);
            $last = max(1, (int) ceil($total / $perPage));
            $current = min(max(1, (int) $page), $last);
            $firstItem = (($current - 1) * $perPage) + 1;
            $lastItem = min($current * $perPage, $total);
            $blockSize = 5;

            $currentBlock = (int) ceil($current / $blockSize);
            $start = (($currentBlock - 1) * $blockSize) + 1;
            $end = min($last, $currentBlock * $blockSize);

            $hasPrevBlock = $currentBlock > 1;
            $hasNextBlock = $end < $last;
        @endphp

        <div class="{{ $wrapperClass }}">
            <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-xs sm:text-[13px] text-gray-500 font-medium whitespace-nowrap">
                    @if ($firstItem === $lastItem)
                        Menampilkan <span class="font-bold text-gray-800">{{ $firstItem }}</span> dari <span class="font-bold text-gray-800">{{ $total }}</span> hasil
                    @else
                        Menampilkan <span class="font-bold text-gray-800">{{ $firstItem }}</span>–<span class="font-bold text-gray-800">{{ $lastItem }}</span> dari <span class="font-bold text-gray-800">{{ $total }}</span> hasil
                    @endif
                </p>

                @if ($last > 1)
                    <div class="inline-flex items-center gap-1.5 overflow-hidden p-0.5">
                        @if ($hasPrevBlock)
                            <button type="button"
                                    @click="{{ $onGoToPage }}({{ $start - 1 }})"
                                    aria-label="Kelompok Halaman Sebelumnya"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-600 transition-colors shadow-2xs shrink-0 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                        @else
                            <button type="button" disabled aria-label="Kelompok Halaman Sebelumnya"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed shrink-0">
                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                        @endif

                        <div class="inline-flex items-center gap-1.5">
                            @for ($p = $start; $p <= $end; $p++)
                                @if ($p === $current)
                                    <span aria-current="page"
                                          class="min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center rounded-xl bg-brand-600 text-white text-xs font-bold shadow-xs">
                                        {{ $p }}
                                    </span>
                                @else
                                    <button type="button"
                                            @click="{{ $onGoToPage }}({{ $p }})"
                                            class="min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-700 text-xs font-semibold transition-colors cursor-pointer">
                                        {{ $p }}
                                    </button>
                                @endif
                            @endfor
                        </div>

                        @if ($hasNextBlock)
                            <button type="button"
                                    @click="{{ $onGoToPage }}({{ $end + 1 }})"
                                    aria-label="Kelompok Halaman Selanjutnya"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-600 transition-colors shadow-2xs shrink-0 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        @else
                            <button type="button" disabled aria-label="Kelompok Halaman Selanjutnya"
                                    class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed shrink-0">
                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        @endif
                    </div>
                @endif
            </nav>
        </div>
    @endif
@elseif ($mode === 'alpine')
    <div x-show="{{ $totalExpr }} > 0"
         x-data="{
            sliding: false,
            dir: 'none',
            get pgTotal() { return Number({{ $totalExpr }}) || 0; },
            get pgPerPage() { return Math.max(1, Number({{ $perPageExpr }}) || 6); },
            get pgLast() { return Math.max(1, Math.ceil(this.pgTotal / this.pgPerPage)); },
            get pgCurrent() { return Math.min(Math.max(1, Number({{ $pageExpr }}) || 1), this.pgLast); },
            get pgFirstItem() { return this.pgTotal === 0 ? 0 : ((this.pgCurrent - 1) * this.pgPerPage) + 1; },
            get pgLastItem() { return Math.min(this.pgCurrent * this.pgPerPage, this.pgTotal); },
            get pgCurrentBlock() { return Math.ceil(this.pgCurrent / 5); },
            get pgStart() { return ((this.pgCurrentBlock - 1) * 5) + 1; },
            get pgEnd() { return Math.min(this.pgLast, this.pgCurrentBlock * 5); },
            get pgHasPrevBlock() { return this.pgCurrentBlock > 1; },
            get pgHasNextBlock() { return this.pgEnd < this.pgLast; },
            get pgPages() {
                return Array.from({ length: Math.max(0, this.pgEnd - this.pgStart + 1) }, (_, idx) => this.pgStart + idx);
            },
            jumpPage(target, direction) {
                if (direction) {
                    this.dir = direction;
                    this.sliding = true;
                    setTimeout(() => { this.sliding = false; }, 160);
                }
                {{ $onGoToPage }}(target);
            }
         }"
         class="{{ $wrapperClass }}">
        <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-xs sm:text-[13px] text-gray-500 font-medium whitespace-nowrap">
                <template x-if="pgFirstItem === pgLastItem">
                    <span>Menampilkan <span class="font-bold text-gray-800" x-text="pgFirstItem"></span> dari <span class="font-bold text-gray-800" x-text="pgTotal"></span> hasil</span>
                </template>
                <template x-if="pgFirstItem !== pgLastItem">
                    <span>Menampilkan <span class="font-bold text-gray-800" x-text="pgFirstItem"></span>–<span class="font-bold text-gray-800" x-text="pgLastItem"></span> dari <span class="font-bold text-gray-800" x-text="pgTotal"></span> hasil</span>
                </template>
            </p>

            <div x-show="pgLast > 1" class="inline-flex items-center gap-1.5 overflow-hidden p-0.5">
                <button type="button"
                        x-show="pgHasPrevBlock"
                        @click="jumpPage(pgStart - 1, 'prev')"
                        aria-label="Kelompok Halaman Sebelumnya"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-600 transition-colors shadow-2xs shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button"
                        x-show="!pgHasPrevBlock"
                        disabled
                        aria-label="Kelompok Halaman Sebelumnya"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed shrink-0">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>

                <div class="inline-flex items-center gap-1.5 transition-all duration-200 ease-out transform"
                     :class="{
                         'translate-x-3 opacity-0': sliding && dir === 'prev',
                         '-translate-x-3 opacity-0': sliding && dir === 'next',
                         'translate-x-0 opacity-100': !sliding
                     }">
                    <template x-for="pageNum in pgPages" :key="pageNum">
                        <button type="button"
                                @click="if (pageNum !== pgCurrent) jumpPage(pageNum, null)"
                                :aria-current="pageNum === pgCurrent ? 'page' : false"
                                :class="pageNum === pgCurrent
                                    ? 'bg-brand-600 text-white font-bold shadow-xs border-transparent cursor-default'
                                    : 'border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-700 font-semibold cursor-pointer'"
                                class="min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center rounded-xl text-xs transition-colors"
                                x-text="pageNum"></button>
                    </template>
                </div>

                <button type="button"
                        x-show="pgHasNextBlock"
                        @click="jumpPage(pgEnd + 1, 'next')"
                        aria-label="Kelompok Halaman Selanjutnya"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-600 transition-colors shadow-2xs shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
                <button type="button"
                        x-show="!pgHasNextBlock"
                        disabled
                        aria-label="Kelompok Halaman Selanjutnya"
                        class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed shrink-0">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </nav>
    </div>
@elseif ($paginator && $paginator->total() > 0)
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $blockSize = 5;

        // Tentukan blok saat ini (1-indexed: 1 untuk halaman 1–5, 2 untuk halaman 6–10, dst)
        $currentBlock = (int) ceil($current / $blockSize);
        $totalBlocks = (int) ceil($last / $blockSize);

        // Halaman awal dan akhir untuk blok 5 halaman yang sedang aktif
        $start = (($currentBlock - 1) * $blockSize) + 1;
        $end = min($last, $currentBlock * $blockSize);

        // Navigasi perpindahan blok (Chunk / Windowed Navigation):
        // Panah < melompat ke halaman akhir blok sebelumnya (contoh: dari blok 6-10 kembali ke halaman 5)
        $hasPrevBlock = $currentBlock > 1;
        $prevBlockUrl = $hasPrevBlock ? $paginator->url($start - 1) : null;

        // Panah > melompat ke halaman awal blok berikutnya (contoh: dari blok 1-5 melompat ke halaman 6)
        $hasNextBlock = $end < $last;
        $nextBlockUrl = $hasNextBlock ? $paginator->url($end + 1) : null;
    @endphp

    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col sm:flex-row items-center justify-between gap-3">
        <!-- Info Hasil -->
        <p class="text-xs sm:text-[13px] text-gray-500 font-medium whitespace-nowrap">
            @if ($paginator->firstItem() === $paginator->lastItem())
                Menampilkan <span class="font-bold text-gray-800">{{ $paginator->firstItem() }}</span> dari <span class="font-bold text-gray-800">{{ $paginator->total() }}</span> hasil
            @else
                Menampilkan <span class="font-bold text-gray-800">{{ $paginator->firstItem() }}</span>–<span class="font-bold text-gray-800">{{ $paginator->lastItem() }}</span> dari <span class="font-bold text-gray-800">{{ $paginator->total() }}</span> hasil
            @endif
        </p>

        <!-- Tombol Navigasi Ikon < > + Blok 5 Angka (Windowed Pagination) -->
        @if ($paginator->hasPages())
            <div x-data="{ sliding: false, dir: 'none' }" class="inline-flex items-center gap-1.5 overflow-hidden p-0.5">
                {{-- Panah Kiri (<): Melompat ke blok 5 halaman sebelumnya --}}
                @if ($hasPrevBlock)
                    <a href="{{ $prevBlockUrl }}" rel="prev" aria-label="Kelompok Halaman Sebelumnya"
                       @click="dir = 'prev'; sliding = true"
                       class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-600 transition-colors shadow-2xs shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </a>
                @else
                    <button type="button" disabled aria-label="Kelompok Halaman Sebelumnya"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed shrink-0">
                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                @endif

                {{-- Nomor Halaman per Blok (Maksimal 5 Nomor Berurutan) dengan Animasi Geser Halus --}}
                <div class="inline-flex items-center gap-1.5 transition-all duration-200 ease-out transform"
                     :class="{
                         'translate-x-3 opacity-0': sliding && dir === 'prev',
                         '-translate-x-3 opacity-0': sliding && dir === 'next',
                         'translate-x-0 opacity-100': !sliding
                     }">
                    @for ($page = $start; $page <= $end; $page++)
                        @if ($page == $current)
                            <span aria-current="page"
                                  class="min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center rounded-xl bg-brand-600 text-white text-xs font-bold shadow-xs">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $paginator->url($page) }}"
                               class="min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-700 text-xs font-semibold transition-colors">
                                {{ $page }}
                            </a>
                        @endif
                    @endfor
                </div>

                {{-- Panah Kanan (>): Melompat ke blok 5 halaman berikutnya --}}
                @if ($hasNextBlock)
                    <a href="{{ $nextBlockUrl }}" rel="next" aria-label="Kelompok Halaman Selanjutnya"
                       @click="dir = 'next'; sliding = true"
                       class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-indigo-50 hover:border-indigo-200 hover:text-brand-700 text-gray-600 transition-colors shadow-2xs shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                @else
                    <button type="button" disabled aria-label="Kelompok Halaman Selanjutnya"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-xl border border-gray-200 bg-gray-50 text-gray-300 cursor-not-allowed shrink-0">
                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                @endif
            </div>
        @endif
    </nav>
@endif
