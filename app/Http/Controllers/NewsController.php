<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\NewsArticle;
use App\Support\NewsRotation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NewsController extends Controller
{
    public function interest(Request $request, NewsArticle $news, NewsRotation $rotation): RedirectResponse
    {
        $newsDate = $rotation->date();
        abort_unless($news->isVisibleOn($newsDate), 404);
        abort_unless($request->user()->role === UserRole::Volunteer, 403, 'Hanya Crew yang dapat menyatakan tertarik. Akun EO tidak dapat tertarik pada berita sendiri maupun EO lain.');
        DB::table('news_interests')->insertOrIgnore([
            'news_article_id' => $news->id,
            'user_id' => $request->user()->id,
            'created_at' => now(),
        ]);

        $message = $news->open_volunteer_date?->isAfter($newsDate)
            ? 'Berhasil! Ketertarikanmu sudah tercatat. Email pengingat akan dikirim H-1 open volunteer.'
            : 'Berhasil! Ketertarikanmu sudah tercatat. H-1 open volunteer sudah terlewati, jadi tidak ada email pengingat.';

        return redirect()->to(route('home', ['berita' => $news->id]).'#berita')->with('success', $message);
    }
}
