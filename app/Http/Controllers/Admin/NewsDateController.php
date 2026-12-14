<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NewsStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListNewsRequest;
use App\Http\Requests\Admin\UpdateNewsDateRequest;
use App\Models\NewsArticle;
use App\Support\NewsRotation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NewsDateController extends Controller
{
    public function index(ListNewsRequest $request, NewsRotation $rotation): View
    {
        $newsDate = $rotation->date();
        $dailyArticles = $rotation->daily();
        $dailyPage = $request->integer('daily_page', 1);
        $articles = (new LengthAwarePaginator(
            $dailyArticles->forPage($dailyPage, 5)->values(),
            $dailyArticles->count(),
            5,
            $dailyPage,
            ['path' => $request->url(), 'pageName' => 'daily_page'],
        ))->withQueryString()->fragment('news-daily');

        $reviewSort = $request->validated('review_sort', 'submitted_at');
        $reviewDirection = $request->validated('review_direction', 'asc');
        $pendingQuery = NewsArticle::query()->select('news_articles.*')->where('news_articles.status', NewsStatus::PendingReview)
            ->with(['author.organizerProfile'])->withCount('interestedUsers');

        if (in_array($reviewSort, ['eo', 'email'], true)) {
            $pendingQuery->join('users', 'users.id', '=', 'news_articles.user_id');

            if ($reviewSort === 'eo') {
                $pendingQuery->leftJoin('organizer_profiles', 'organizer_profiles.user_id', '=', 'users.id')
                    ->orderByRaw("LOWER(COALESCE(NULLIF(organizer_profiles.organization_name, ''), users.name)) {$reviewDirection}");
            } else {
                $pendingQuery->orderByRaw("LOWER(users.email) {$reviewDirection}");
            }
        } else {
            $this->orderArticles($pendingQuery, $reviewSort, $reviewDirection);
        }

        $pendingArticles = $pendingQuery->orderBy('news_articles.id')
            ->paginate(5, ['news_articles.*'], 'review_page')->withQueryString()->fragment('news-review-title');
        $selectedNewsId = $request->integer('selected');
        $reviewArticles = $pendingArticles->getCollection();

        if ($selectedNewsId > 0 && ! $reviewArticles->contains('id', $selectedNewsId)) {
            $selectedArticle = NewsArticle::query()->where('status', NewsStatus::PendingReview)
                ->with('author.organizerProfile')->withCount('interestedUsers')->find($selectedNewsId);

            if ($selectedArticle !== null) {
                $reviewArticles = $reviewArticles->concat([$selectedArticle]);
            }
        }

        $publishedSort = $request->validated('published_sort', 'published_at');
        $publishedDirection = $request->validated('published_direction', 'desc');
        $publishedQuery = NewsArticle::query()->select('news_articles.*')->whereIn('status', [NewsStatus::Approved, NewsStatus::TakenDown])
            ->with(['author.organizerProfile'])->withCount('interestedUsers');

        if ($publishedSort === 'status') {
            $publishedQuery->orderByRaw("CASE WHEN status = ? THEN 'Ditakedown' WHEN published_at <= ? AND open_volunteer_date >= ? THEN 'Tayang' ELSE 'Selesai' END {$publishedDirection}", [
                NewsStatus::TakenDown->value, $newsDate->copy()->endOfDay(), $newsDate->toDateString(),
            ]);
        } else {
            $this->orderArticles($publishedQuery, $publishedSort, $publishedDirection);
        }

        $publishedArticles = $publishedQuery->orderBy('news_articles.id')
            ->paginate(5, ['news_articles.*'], 'published_page')->withQueryString()->fragment('news-published-title');

        return view('admin.news-date', [
            'articles' => $articles,
            'pendingArticles' => $pendingArticles,
            'reviewArticles' => $reviewArticles,
            'selectedNewsId' => $selectedNewsId,
            'publishedArticles' => $publishedArticles,
            'newsDate' => $newsDate,
            'reviewSort' => $reviewSort,
            'reviewDirection' => $reviewDirection,
            'publishedSort' => $publishedSort,
            'publishedDirection' => $publishedDirection,
            'simulatedDate' => DB::table('news_rotation_settings')->where('id', 1)->value('simulated_date'),
        ]);
    }

    private function orderArticles(Builder $query, string $column, string $direction): void
    {
        if ($column === 'title') {
            $query->orderByRaw("LOWER(news_articles.title) {$direction}");
        } else {
            $query->orderBy('news_articles.'.$column, $direction);
        }
    }

    public function update(UpdateNewsDateRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            DB::table('news_rotation_settings')->where('id', 1)->lockForUpdate()->first();
            DB::table('news_rotation_settings')->where('id', 1)->update(['simulated_date' => $request->validated('simulated_date')]);
        });

        $exitCode = Artisan::call('news:send-volunteer-reminders', ['--no-interaction' => true]);
        $message = 'Tanggal berita diperbarui. '.trim(Artisan::output());

        if ($exitCode !== 0) {
            return to_route('admin.news.index')->withErrors(['reminder' => $message]);
        }

        return to_route('admin.news.index')->with('success', $message);
    }
}
