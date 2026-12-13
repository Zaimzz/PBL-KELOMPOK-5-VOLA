<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Support\NewsRotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InterestedNewsController extends Controller
{
    public function __invoke(Request $request, NewsRotation $rotation): View
    {
        $newsDate = $rotation->date();
        $userId = $request->user()->id;
        $windowFilter = trim((string) $request->query('window', ''));
        $searchQuery = trim((string) $request->query('search', ''));

        if (! in_array($windowFilter, ['soon', 'upcoming'], true)) {
            $windowFilter = '';
        }

        $baseQuery = NewsArticle::query()
            ->visibleOn($newsDate)
            ->whereHas('interestedUsers', fn ($query) => $query->where('users.id', $userId));

        $soonLimitDate = $newsDate->copy()->addDays(7)->toDateString();
        $totalCount = (clone $baseQuery)->count();
        $soonCount = (clone $baseQuery)->whereDate('open_volunteer_date', '<=', $soonLimitDate)->count();
        $upcomingCount = max(0, $totalCount - $soonCount);

        $filteredQuery = (clone $baseQuery)
            ->with(['author.organizerProfile'])
            ->withCount('interestedUsers');

        if ($windowFilter === 'soon') {
            $filteredQuery->whereDate('open_volunteer_date', '<=', $soonLimitDate);
        } elseif ($windowFilter === 'upcoming') {
            $filteredQuery->whereDate('open_volunteer_date', '>', $soonLimitDate);
        }

        if ($searchQuery !== '') {
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $pattern = '%'.$searchQuery.'%';
            $filteredQuery->where(function ($subQuery) use ($operator, $pattern): void {
                $subQuery->where('title', $operator, $pattern)
                    ->orWhere('summary', $operator, $pattern)
                    ->orWhereHas('author', fn ($authorQuery) => $authorQuery->where('name', $operator, $pattern))
                    ->orWhereHas('author.organizerProfile', fn ($orgQuery) => $orgQuery->where('organization_name', $operator, $pattern));
            });
        }

        $articles = $filteredQuery
            ->orderBy('open_volunteer_date')
            ->paginate(12);

        return view('crew.interested-news', [
            'articles' => $articles,
            'newsDate' => $newsDate,
            'windowFilter' => $windowFilter,
            'searchQuery' => $searchQuery,
            'windowCounts' => [
                'all' => $totalCount,
                'soon' => $soonCount,
                'upcoming' => $upcomingCount,
            ],
        ]);
    }
}
