<?php

namespace App\Http\Controllers\Eo;

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Eo\StoreEventRequest;
use App\Http\Requests\Eo\UpdateEventRequest;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\PositionType;
use App\Support\EoNavigationCounts;
use App\Support\ImageUploadService;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    public function __construct(private ImageUploadService $images) {}

    /**
     * Display a listing of the EO's events.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $organizerProfile = $user->organizerProfile;
        $searchQuery = trim((string) $request->query('q', ''));

        if (! $organizerProfile) {
            return view('eo.events.index', [
                'events' => collect(),
                'organizerProfile' => null,
                'statusFilter' => null,
                'statusCounts' => [],
                'searchQuery' => $searchQuery,
            ]);
        }

        $statusCounts = Event::query()
            ->where('organizer_id', $organizerProfile->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $query = Event::where('organizer_id', $organizerProfile->id)
            ->with(['category', 'positions'])
            ->withCount([
                'applications',
                'applications as pending_applications_count' => fn ($q) => $q->where('status', ApplicationStatus::Pending),
                'applications as accepted_applications_count' => fn ($q) => $q->where('status', ApplicationStatus::Accepted),
            ]);

        // Filter by status if provided
        $statusFilter = $request->query('status');
        if ($statusFilter && EventStatus::tryFrom($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        if ($searchQuery !== '') {
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $pattern = '%'.$searchQuery.'%';

            $query->where(function ($searchBuilder) use ($operator, $pattern): void {
                $searchBuilder->where('title', $operator, $pattern)
                    ->orWhere('location', $operator, $pattern)
                    ->orWhere('city', $operator, $pattern)
                    ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', $operator, $pattern));
            });
        }

        $events = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        return view('eo.events.index', compact(
            'events',
            'organizerProfile',
            'statusFilter',
            'statusCounts',
            'searchQuery',
        ));
    }

    /**
     * Display a read-only detail page for the EO's event.
     */
    public function show(Request $request, Event $event): View
    {
        Gate::authorize('view', $event);

        $event->load([
            'category',
            'positions' => fn ($q) => $q->withCount([
                'applications',
                'applications as accepted_applications_count' => fn ($aq) => $aq->where('status', ApplicationStatus::Accepted),
            ]),
        ]);

        $backNavigation = $this->resolveBackNavigation($request, $event, 'show');

        return view('eo.events.show', compact('event', 'backNavigation'));
    }

    /**
     * Show the form for creating a new event.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Event::class);

        $categories = EventCategory::hydrate(Cache::remember('ref_event_categories', 3600, fn () => EventCategory::orderBy('name')->get()->map(fn (EventCategory $category): array => $category->getRawOriginal())->all()));
        $backNavigation = $this->resolveBackNavigation($request, null, 'create');

        $user = $request->user();
        $organizerProfile = $user?->organizerProfile;
        $defaultContactInfo = trim((string) ($organizerProfile?->pic_phone ?: ($user?->phone ?: ($user?->email ?? ''))));
        $defaultPicName = trim((string) ($organizerProfile?->pic_name ?: ($organizerProfile?->organization_name ?: ($user?->name ?? ''))));

        return view('eo.events.create', compact(
            'categories',
            'backNavigation',
            'defaultContactInfo',
            'defaultPicName',
        ));
    }

    /**
     * Store a newly created event in storage.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $user = $request->user();
        $organizerProfile = $user->organizerProfile;

        if (! $organizerProfile) {
            return redirect()->route('eo.organization')
                ->with('error', 'Anda harus membuat profil organisasi terlebih dahulu.');
        }

        $data = $request->validated();

        // Handle poster upload
        $posterPath = null;
        if ($request->hasFile('poster')) {
            $posterPath = $this->images->storePoster($request->file('poster'));
        }

        // Determine action: save as draft or keep as draft by default
        $status = EventStatus::Draft;

        // Generate unique slug
        $slug = Str::slug($data['title']);
        $slugBase = $slug;
        $counter = 1;
        while (Event::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $slugBase.'-'.$counter++;
        }

        $event = Event::create([
            'organizer_id' => $organizerProfile->id,
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'poster_path' => $posterPath,
            'location' => $data['location'] ?? null,
            'city' => $data['city'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'registration_deadline' => $data['registration_deadline'] ?? null,
            'contact_info' => $data['contact_info'] ?? null,
            'coordination_link' => $data['coordination_link'] ?? null,
            'pic_name' => $data['pic_name'] ?? null,
            'pic_phone' => $data['pic_phone'] ?? null,
            'benefits' => $data['benefits'] ?? null,
            'status' => $status,
        ]);

        Cache::forget('eo_dashboard_'.$organizerProfile->id);

        EoNavigationCounts::forget($organizerProfile->id);

        return redirect()->route('eo.events.edit', $event)
            ->with('success', 'Event berhasil disimpan sebagai draft. Tambahkan posisi untuk melengkapi event Anda.');
    }

    /**
     * Show the form for editing the specified event.
     */
    public function edit(Request $request, Event $event): View
    {
        Gate::authorize('update', $event);

        $categories = EventCategory::hydrate(Cache::remember('ref_event_categories', 3600, fn () => EventCategory::orderBy('name')->get()->map(fn (EventCategory $category): array => $category->getRawOriginal())->all()));
        $event->load('positions');

        $positionCatalog = Cache::remember('ref_position_type_catalog', 3600, function (): array {
            return PositionType::active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->groupBy('category')
                ->map(fn ($types, $category): array => [
                    'name' => $category,
                    'positions' => $types->map(fn (PositionType $type): array => [
                        'id' => $type->id,
                        'name' => $type->name,
                        'description' => (string) $type->default_description,
                        'requirements' => (string) $type->default_requirements,
                    ])->values()->all(),
                ])
                ->values()
                ->all();
        });

        $backNavigation = $this->resolveBackNavigation($request, $event, 'edit');

        return view('eo.events.edit', compact('event', 'categories', 'positionCatalog', 'backNavigation'));
    }

    /**
     * Update the specified event in storage.
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $data = $request->validated();

        // Handle poster upload
        if ($request->hasFile('poster')) {
            $data['poster_path'] = $this->images->storePoster($request->file('poster'));

            if ($event->poster_path) {
                MediaStorage::deletePoster($event->poster_path);
            }
        }

        // Remove poster key from data (not a DB column directly)
        unset($data['poster']);

        // Update slug if title changed
        if ($data['title'] !== $event->title) {
            $slug = Str::slug($data['title']);
            $slugBase = $slug;
            $counter = 1;
            while (Event::withTrashed()->where('slug', $slug)->where('id', '!=', $event->id)->exists()) {
                $slug = $slugBase.'-'.$counter++;
            }
            $data['slug'] = $slug;
        }

        $event->update($data);

        Cache::forget('eo_dashboard_'.$event->organizer_id);

        EoNavigationCounts::forget($event->organizer_id);

        return redirect()->route('eo.events.edit', $event)
            ->with('success', 'Event berhasil diperbarui.');
    }

    /**
     * Remove the specified event from storage (soft delete).
     */
    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        // Delete poster if exists secara aman
        if ($event->poster_path) {
            MediaStorage::deletePoster($event->poster_path);
        }

        $event->delete();

        Cache::forget('eo_dashboard_'.$event->organizer_id);

        EoNavigationCounts::forget($event->organizer_id);

        return redirect()->route('eo.events.index')
            ->with('success', 'Event berhasil dihapus.');
    }

    /**
     * Close event registration.
     * Transitions: active â†’ closed
     */
    public function close(Event $event): RedirectResponse
    {
        Gate::authorize('close', $event);

        $event->update(['status' => EventStatus::Closed]);

        Cache::forget('eo_dashboard_'.$event->organizer_id);

        EoNavigationCounts::forget($event->organizer_id);

        return back()->with('success', 'Pendaftaran event berhasil ditutup.');
    }

    /**
     * Mark the event as finished.
     * Transitions: active|closed â†’ finished
     */
    public function finish(Event $event): RedirectResponse
    {
        Gate::authorize('finish', $event);

        $event->update(['status' => EventStatus::Finished]);

        Cache::forget('eo_dashboard_'.$event->organizer_id);

        EoNavigationCounts::forget($event->organizer_id);

        return back()->with('success', 'Event berhasil ditandai selesai.');
    }

    /**
     * Submit event for admin review.
     * Transitions: draft â†’ pending_review
     */
    public function submit(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('submit', $event);

        // Validate event status
        if (! in_array($event->status, [EventStatus::Draft, EventStatus::Rejected], true)) {
            return back()->with('error', 'Hanya event berstatus Draft atau Ditolak yang dapat diajukan untuk review.');
        }

        // Validate required fields
        $missingFields = [];
        if (! $event->title) {
            $missingFields[] = 'Nama Event';
        }
        if (! $event->category_id) {
            $missingFields[] = 'Kategori';
        }
        if (! $event->description) {
            $missingFields[] = 'Deskripsi';
        }
        if (! $event->location) {
            $missingFields[] = 'Lokasi';
        }
        if (! $event->start_date) {
            $missingFields[] = 'Tanggal Mulai';
        }
        if (! $event->end_date) {
            $missingFields[] = 'Tanggal Selesai';
        }
        if (! $event->registration_deadline) {
            $missingFields[] = 'Batas Pendaftaran';
        }
        if (! $event->contact_info) {
            $missingFields[] = 'Info Kontak';
        }

        if (! empty($missingFields)) {
            return back()->with(
                'error',
                'Informasi event belum lengkap. Field yang harus diisi: '.implode(', ', $missingFields).'.'
            );
        }

        // Validate at least 1 position
        if (! $event->positions()->exists()) {
            return back()->with('error', 'Event harus memiliki minimal 1 posisi sebelum dapat diajukan untuk review.');
        }

        // Transition to pending_review
        $event->update(['status' => EventStatus::PendingReview]);

        Cache::forget('eo_dashboard_'.$event->organizer_id);

        EoNavigationCounts::forget($event->organizer_id);

        return redirect()->route('eo.events.index')
            ->with('success', 'Event berhasil diajukan untuk review admin. Kami akan menghubungi Anda setelah proses review selesai.');
    }

    /**
     * Resolve dynamic back link based on the referring EO page.
     *
     * @return array{source: string, menu: string, label: string, url: string}
     */
    private function resolveBackNavigation(Request $request, ?Event $event, string $context): array
    {
        $topMenus = ['dashboard', 'events', 'applicants', 'crew', 'billing', 'organization', 'profile'];
        $allowedSources = [...$topMenus, 'edit', 'show'];
        $source = strtolower(trim((string) $request->query('from', '')));
        $menuParam = strtolower(trim((string) $request->query('menu', '')));
        $editFromParam = strtolower(trim((string) $request->query('edit_from', '')));

        if (! in_array($source, $allowedSources, true)) {
            $previousPath = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');

            $source = match (true) {
                $previousPath === 'eo/dashboard' => 'dashboard',
                $previousPath === 'eo/pendaftar' => 'applicants',
                $previousPath === 'eo/crew' => 'crew',
                $previousPath === 'eo/organization' => 'organization',
                $previousPath === 'eo/account' || $previousPath === 'account/profile' => 'profile',
                str_starts_with($previousPath, 'eo/billing') => 'billing',
                $context === 'show' && $event !== null && preg_match('#^eo/events/'.$event->id.'/edit$#', $previousPath) === 1 => 'edit',
                $context === 'edit' && $event !== null && preg_match('#^eo/events/'.$event->id.'$#', $previousPath) === 1 => 'show',
                default => 'events',
            };
        }

        if ($source === 'edit' && ($context !== 'show' || ! $event || ! $request->user()?->can('update', $event))) {
            $source = 'events';
        }

        if ($source === 'show' && ($context !== 'edit' || ! $event)) {
            $source = 'events';
        }

        $originMenu = match (true) {
            in_array($menuParam, $topMenus, true) => $menuParam,
            in_array($source, $topMenus, true) => $source,
            default => 'events',
        };

        $editOrigin = in_array($editFromParam, [...$topMenus, 'show'], true)
            ? $editFromParam
            : $originMenu;

        $editBackParams = array_filter([
            'event' => $event,
            'from' => $editOrigin,
            'menu' => $originMenu !== 'events' ? $originMenu : null,
        ], fn (mixed $value): bool => $value !== null);
        $showBackParams = $originMenu !== 'events' ? ['event' => $event, 'menu' => $originMenu] : $event;

        return match ($source) {
            'dashboard' => [
                'source' => 'dashboard',
                'menu' => 'dashboard',
                'label' => 'Kembali ke Beranda',
                'url' => route('eo.dashboard'),
            ],
            'applicants' => [
                'source' => 'applicants',
                'menu' => 'applicants',
                'label' => 'Kembali ke Pendaftar',
                'url' => route('eo.applicants.index', $event ? ['event_id' => $event->id] : []),
            ],
            'crew' => [
                'source' => 'crew',
                'menu' => 'crew',
                'label' => 'Kembali ke Koordinasi Crew',
                'url' => route('eo.crew.index', $event ? ['event_id' => $event->id] : []),
            ],
            'billing' => [
                'source' => 'billing',
                'menu' => 'billing',
                'label' => 'Kembali ke Pembayaran & Tagihan',
                'url' => route('eo.billing.index', $event ? ['event_id' => $event->id] : []),
            ],
            'organization' => [
                'source' => 'organization',
                'menu' => 'organization',
                'label' => 'Kembali ke Profil Organisasi',
                'url' => route('eo.organization'),
            ],
            'profile' => [
                'source' => 'profile',
                'menu' => 'profile',
                'label' => 'Kembali ke Pengaturan Akun',
                'url' => route('eo.profile.edit'),
            ],
            'edit' => [
                'source' => 'edit',
                'menu' => $originMenu,
                'label' => 'Kembali ke Edit Rincian',
                'url' => route('eo.events.edit', $editBackParams),
            ],
            'show' => [
                'source' => 'show',
                'menu' => $originMenu,
                'label' => 'Kembali ke Detail Event',
                'url' => route('eo.events.show', $showBackParams),
            ],
            default => [
                'source' => 'events',
                'menu' => 'events',
                'label' => 'Kembali ke Event Saya',
                'url' => route('eo.events.index'),
            ],
        };
    }
}
