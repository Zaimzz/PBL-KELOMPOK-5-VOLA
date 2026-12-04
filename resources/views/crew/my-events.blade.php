<x-layouts.crew title="Event Saya - VOLA">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6"
     x-data="{
         activeTab: 'all',
         total: {{ $counts['all'] }},
         upcoming: {{ $counts['upcoming'] }},
         ongoing: {{ $counts['ongoing'] }},
         completed: {{ $counts['completed'] }},
         get visibleCount() {
             return this.activeTab === 'all' ? this.total : this[this.activeTab];
         }
     }">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Event Saya</h1>
        <p class="text-sm text-gray-500 mt-1">Daftar event yang lamarannya telah Anda terima.</p>
    </div>

    <div class="mb-6 border-b border-gray-200">
        <nav class="flex gap-6 overflow-x-auto pb-1" aria-label="Filter status event">
            <button type="button" x-on:click="activeTab = 'all'"
                    :class="activeTab === 'all' ? 'border-[#4F46E5] text-[#4F46E5]' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="py-3 px-1 border-b-2 font-bold text-sm whitespace-nowrap transition flex items-center gap-1.5">
                Semua
                <span :class="activeTab === 'all' ? 'text-[#4F46E5]' : 'text-gray-400'" x-text="total"></span>
            </button>
            <button type="button" x-on:click="activeTab = 'upcoming'"
                    :class="activeTab === 'upcoming' ? 'border-[#4F46E5] text-[#4F46E5]' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="py-3 px-1 border-b-2 font-bold text-sm whitespace-nowrap transition flex items-center gap-1.5">
                Akan Datang
                <span :class="activeTab === 'upcoming' ? 'text-[#4F46E5]' : 'text-gray-400'" x-text="upcoming"></span>
            </button>
            <button type="button" x-on:click="activeTab = 'ongoing'"
                    :class="activeTab === 'ongoing' ? 'border-[#4F46E5] text-[#4F46E5]' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="py-3 px-1 border-b-2 font-bold text-sm whitespace-nowrap transition flex items-center gap-1.5">
                Sedang Berlangsung
                <span :class="activeTab === 'ongoing' ? 'text-[#4F46E5]' : 'text-gray-400'" x-text="ongoing"></span>
            </button>
            <button type="button" x-on:click="activeTab = 'completed'"
                    :class="activeTab === 'completed' ? 'border-[#4F46E5] text-[#4F46E5]' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="py-3 px-1 border-b-2 font-bold text-sm whitespace-nowrap transition flex items-center gap-1.5">
                Selesai
                <span :class="activeTab === 'completed' ? 'text-[#4F46E5]' : 'text-gray-400'" x-text="completed"></span>
            </button>
        </nav>
    </div>

    @if ($events->isEmpty())
        <div class="text-center py-20 bg-white rounded-3xl border border-dashed border-gray-200 shadow-sm">
            <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-indigo-50 flex items-center justify-center">
                <svg class="w-12 h-12 text-[#4F46E5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Belum Ada Event</h2>
            <p class="text-sm text-gray-500">Event yang lamarannya diterima akan muncul di sini.</p>
        </div>
    @else
        <div class="min-h-[400px]">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($events as $event)
                    <div x-show="activeTab === 'all' || activeTab === '{{ $event['status'] }}'"
                         class="bg-white border border-gray-100 rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition group">
                        <div class="relative h-48 overflow-hidden">
                            <img src="{{ $event['image'] }}"
                                 @if ($event['srcset'])
                                     srcset="{{ $event['srcset'] }}"
                                     sizes="(min-width: 1024px) 33vw, (min-width: 768px) 50vw, 100vw"
                                 @endif
                                 alt="Poster {{ $event['title'] }}"
                                 width="400"
                                 height="267"
                                 decoding="async"
                                 @if ($loop->first)
                                     loading="eager"
                                     fetchpriority="high"
                                 @else
                                     loading="lazy"
                                 @endif
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            <div class="absolute top-3 right-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $event['status_class'] }}">
                                    {{ $event['status_label'] }}
                                </span>
                            </div>
                            <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-4 pt-12">
                                <p class="text-xs text-indigo-100 font-medium mb-1">{{ $event['organizer'] }}</p>
                                <h2 class="text-lg font-bold text-white leading-tight line-clamp-2">{{ $event['title'] }}</h2>
                            </div>
                        </div>

                        <div class="p-5">
                            <div class="flex items-center gap-2 mb-3">
                                <svg aria-hidden="true" class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <p class="text-sm text-gray-600 truncate">Posisi: {{ $event['position'] }}</p>
                            </div>

                            <div class="flex items-center gap-2 mb-4">
                                <svg aria-hidden="true" class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <p class="text-sm text-gray-600">{{ $event['date'] }}</p>
                            </div>

                            <div class="flex items-center gap-2 mb-5">
                                <svg aria-hidden="true" class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <p class="text-sm text-gray-600 truncate">{{ $event['location'] }}</p>
                            </div>

                            <a href="{{ $event['url'] }}"
                               class="block w-full py-2.5 text-center border-2 border-[#4F46E5] text-[#4F46E5] text-sm font-bold rounded-xl hover:bg-[#4F46E5] hover:text-white transition">
                                Lihat Detail Event
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div x-show="visibleCount === 0" x-cloak class="text-center py-20 bg-white rounded-3xl border border-dashed border-gray-200 shadow-sm">
                <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-indigo-50 flex items-center justify-center">
                    <svg class="w-12 h-12 text-[#4F46E5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-gray-900 mb-2">Tidak Ada Event</h2>
                <p class="text-sm text-gray-500">Belum ada event dengan status ini.</p>
            </div>
        </div>
    @endif

</div>
</x-layouts.crew>
