<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NewsStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectNewsRequest;
use App\Models\NewsArticle;
use App\Notifications\NewsTakenDown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NewsModerationController extends Controller
{
    public function approve(Request $request, NewsArticle $news): RedirectResponse
    {
        DB::transaction(function () use ($request, $news): void {
            $article = NewsArticle::query()->lockForUpdate()->findOrFail($news->id);
            abort_unless($article->status === NewsStatus::PendingReview, 409, 'Berita ini sudah ditinjau atau belum diajukan.');
            abort_unless($article->hasCover(), 409, 'Berita harus memiliki gambar sampul.');
            $article->status = NewsStatus::Approved;
            $article->published_at = now();
            $article->reviewed_at = now();
            $article->reviewed_by = $request->user()->id;
            $article->rejection_reason = null;
            $article->save();
        });

        return to_route('admin.news.index')->with('success', 'Berita disetujui dan masuk rotasi penayangan.');
    }

    public function reject(RejectNewsRequest $request, NewsArticle $news): RedirectResponse
    {
        DB::transaction(function () use ($request, $news): void {
            $article = NewsArticle::query()->lockForUpdate()->findOrFail($news->id);
            abort_unless($article->status === NewsStatus::PendingReview, 409, 'Berita ini sudah ditinjau atau belum diajukan.');
            $article->status = NewsStatus::Rejected;
            $article->published_at = null;
            $article->reviewed_at = now();
            $article->reviewed_by = $request->user()->id;
            $article->rejection_reason = $request->validated('rejection_reason');
            $article->save();
        });

        return to_route('admin.news.index')->with('success', 'Berita ditolak. EO dapat melihat alasan dan memperbaiki draft yang sama.');
    }

    public function takedown(Request $request, NewsArticle $news): RedirectResponse
    {
        DB::transaction(function () use ($request, $news): void {
            $article = NewsArticle::query()->lockForUpdate()->findOrFail($news->id);
            abort_unless($article->status === NewsStatus::Approved, 409, 'Berita ini tidak lagi berstatus disetujui.');
            $article->status = NewsStatus::TakenDown;
            $article->taken_down_at = now();
            $article->taken_down_by = $request->user()->id;
            $article->save();
            $article->author->notify(new NewsTakenDown($article));
        });

        return to_route('admin.news.index')->with('success', 'Berita ditakedown dan dikeluarkan dari rotasi. Email pemberitahuan dijadwalkan ke EO.');
    }
}
