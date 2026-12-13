<?php

namespace App\Http\Controllers\Eo;

use App\Enums\NewsStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Eo\SaveNewsRequest;
use App\Models\NewsArticle;
use App\Support\ImageUploadService;
use App\Support\MediaStorage;
use App\Support\NewsRotation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class NewsController extends Controller
{
    public function __construct(private ImageUploadService $images) {}

    public function index(Request $request, NewsRotation $rotation): View
    {
        $userId = $request->user()->id;
        $statusFilter = trim((string) $request->query('status', ''));
        $searchQuery = trim((string) $request->query('search', ''));
        $allowedStatuses = array_map(fn (NewsStatus $case): string => $case->value, NewsStatus::cases());

        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = '';
        }

        $statusCounts = NewsArticle::query()
            ->where('user_id', $userId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $query = NewsArticle::query()
            ->where('user_id', $userId)
            ->withCount('interestedUsers');

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($searchQuery !== '') {
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $pattern = '%'.$searchQuery.'%';
            $query->where(function ($subQuery) use ($operator, $pattern): void {
                $subQuery->where('title', $operator, $pattern)
                    ->orWhere('summary', $operator, $pattern);
            });
        }

        $articles = $query->latest()->paginate(12);

        return view('eo.news.index', [
            'articles' => $articles,
            'newsDate' => $rotation->date(),
            'statusCounts' => $statusCounts,
            'statusFilter' => $statusFilter,
            'searchQuery' => $searchQuery,
        ]);
    }

    public function create(): View
    {
        return view('eo.news.form', ['article' => new NewsArticle]);
    }

    public function store(SaveNewsRequest $request): RedirectResponse
    {
        $article = new NewsArticle($request->safe()->except(['cover_image', 'cover_url']));
        $article->user_id = $request->user()->id;
        $article->status = NewsStatus::Draft;
        $article->published_at = null;
        $article->cover_path = $this->storeCover($request);

        try {
            $article->save();
        } catch (Throwable $exception) {
            MediaStorage::deleteSafe($article->cover_path);
            throw $exception;
        }

        return to_route('eo.news.index')->with('success', 'Draft berita berhasil disimpan. Ajukan berita untuk ditinjau admin.');
    }

    public function edit(Request $request, NewsArticle $news): View
    {
        abort_unless($news->user_id === $request->user()->id, 403);
        abort_unless($news->isEditableByEo(), 403);

        return view('eo.news.form', ['article' => $news]);
    }

    public function update(SaveNewsRequest $request, NewsArticle $news): RedirectResponse
    {
        abort_unless($news->user_id === $request->user()->id, 403);
        $newCover = $this->storeCover($request);

        try {
            $oldCover = DB::transaction(function () use ($request, $news, $newCover): ?string {
                $article = NewsArticle::query()->lockForUpdate()->findOrFail($news->id);
                abort_unless($article->isEditableByEo(), 403);
                $oldCover = $article->cover_path;
                $article->fill($request->safe()->except(['cover_image', 'cover_url']));
                $article->status = NewsStatus::Draft;
                $article->published_at = null;
                $article->rejection_reason = null;
                $article->submitted_at = null;
                $article->reviewed_at = null;
                $article->reviewed_by = null;

                if ($newCover !== null) {
                    $article->cover_path = $newCover;
                    $article->cover_url = null;
                }

                $article->save();

                return $oldCover;
            });
        } catch (Throwable $exception) {
            MediaStorage::deleteSafe($newCover);
            throw $exception;
        }

        if ($newCover !== null) {
            MediaStorage::deleteSafe($oldCover);
        }

        return to_route('eo.news.index')->with('success', 'Draft berita berhasil diperbarui. Ajukan kembali saat sudah siap.');
    }

    public function submit(Request $request, NewsArticle $news): RedirectResponse
    {
        abort_unless($news->user_id === $request->user()->id, 403);

        DB::transaction(function () use ($news): void {
            $article = NewsArticle::query()->lockForUpdate()->findOrFail($news->id);
            abort_unless($article->status === NewsStatus::Draft, 409, 'Berita hanya dapat diajukan dari draft.');

            if (! $article->hasCover()) {
                throw ValidationException::withMessages(['cover_image' => 'Gambar sampul wajib diunggah sebelum berita diajukan.']);
            }

            $article->status = NewsStatus::PendingReview;
            $article->submitted_at = now();
            $article->save();
        });

        return to_route('eo.news.index')->with('success', 'Berita diajukan dan menunggu tinjauan admin.');
    }

    public function destroy(Request $request, NewsArticle $news): RedirectResponse
    {
        abort_unless($news->user_id === $request->user()->id, 403);
        $cover = DB::transaction(function () use ($news): ?string {
            $article = NewsArticle::query()->lockForUpdate()->findOrFail($news->id);
            abort_unless($article->isEditableByEo(), 403);
            $article->delete();

            return $article->cover_path;
        });
        MediaStorage::deleteSafe($cover);

        return to_route('eo.news.index')->with('success', 'Berita berhasil dihapus.');
    }

    private function storeCover(SaveNewsRequest $request): ?string
    {
        if (! $request->hasFile('cover_image')) {
            return null;
        }

        try {
            return $this->images->storeImage($request->file('cover_image'), 'news', 1600);
        } catch (RuntimeException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'cover_image' => 'Gambar gagal diproses menjadi WebP. Coba unggah gambar lain.',
            ]);
        }
    }
}
