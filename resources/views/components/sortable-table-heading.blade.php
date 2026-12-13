@props(['label', 'column', 'table' => null, 'currentSort' => null, 'currentDirection' => 'asc', 'anchor' => null])

@php
    $sortKey = $table ? $table.'_sort' : 'sort';
    $dirKey = $table ? $table.'_direction' : 'direction';
    $pageKey = $table ? $table.'_page' : 'page';

    $active = $currentSort === $column;
    $nextDirection = $active && $currentDirection === 'asc' ? 'desc' : 'asc';
    $sortUrl = route(request()->route()->getName(), array_merge(
        request()->except($pageKey),
        [$sortKey => $column, $dirKey => $nextDirection],
    )).($anchor ? '#'.$anchor : '');
    $description = 'Urutkan '.$label.($nextDirection === 'asc' ? ' menaik' : ' menurun');
@endphp

<th scope="col" aria-sort="{{ $active ? ($currentDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}" {{ $attributes->class(['border-r border-slate-200/70 p-4 font-semibold last:border-r-0']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="whitespace-nowrap">{{ $label }}</span>
        <a href="{{ $sortUrl }}" aria-label="{{ $description }}" title="{{ $description }}" class="filter-link inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-indigo-100/70 hover:text-brand-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 {{ $active ? 'bg-indigo-50 text-brand-600 opacity-100' : 'opacity-45 hover:opacity-100' }}">
            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                @if ($active && $currentDirection === 'asc')
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 19V5m-4 4 4-4 4 4m3 3h5m-5 4h3m-3 4h1" />
                @elseif ($active)
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 5v14m-4-4 4 4 4-4m3-11h5m-5 4h3m-3 4h1" />
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M7 12h10m-7 5h4" />
                @endif
            </svg>
        </a>
    </div>
</th>
