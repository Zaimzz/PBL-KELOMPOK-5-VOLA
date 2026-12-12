<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Support\NewsRotation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InterestedNewsController extends Controller
{
    public function __invoke(Request $request, NewsRotation $rotation): View
    {
        $articles = NewsArticle::query()
            ->visibleOn($rotation->date())
            ->whereHas('interestedUsers', fn ($query) => $query->where('users.id', $request->user()->id))
            ->with('author')
            ->withCount('interestedUsers')
            ->orderBy('open_volunteer_date')
            ->paginate(12);

        return view('crew.interested-news', ['articles' => $articles, 'newsDate' => $rotation->date()]);
    }
}
