<?php

namespace App\Support;

use App\Models\NewsArticle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class NewsRotation
{
    public function date(): CarbonImmutable
    {
        $date = DB::table('news_rotation_settings')->where('id', 1)->value('simulated_date');

        return $date ? CarbonImmutable::parse($date, config('app.timezone')) : CarbonImmutable::today(config('app.timezone'));
    }

    /** @return Collection<int, NewsArticle> */
    public function daily(): Collection
    {
        return DB::transaction(function (): Collection {
            $settings = DB::table('news_rotation_settings')->where('id', 1)->lockForUpdate()->first();
            $date = $this->date();
            $edition = DB::table('news_editions')->where('display_date', $date->toDateString())->first();

            if (! $edition) {
                $editionId = DB::table('news_editions')->insertGetId(['display_date' => $date->toDateString()]);
                $this->selectEdition($editionId, (int) $settings->cycle, $date);
            } else {
                $editionId = $edition->id;
                if (DB::table('news_edition_items')->where('news_edition_id', $editionId)->count() < 15) {
                    $this->selectEdition($editionId, (int) $settings->cycle, $date);
                }
            }

            $ids = DB::table('news_edition_items')->where('news_edition_id', $editionId)->orderBy('position')->pluck('news_article_id');
            $articles = NewsArticle::query()->visibleOn($date)->with('author')->withCount('interestedUsers')->whereIn('id', $ids)->get()->keyBy('id');

            return new Collection($ids->map(fn (int $id) => $articles->get($id))->filter()->all());
        }, 3);
    }

    private function selectEdition(int $editionId, int $cycle, CarbonImmutable $date): void
    {
        $eligible = NewsArticle::query()->visibleOn($date)->pluck('id');
        $selected = DB::table('news_edition_items')->where('news_edition_id', $editionId)->pluck('news_article_id');
        $neverDisplayed = $eligible->diff(DB::table('news_edition_items')->distinct()->pluck('news_article_id'));

        while ($selected->count() < min(15, $eligible->merge($selected)->unique()->count())) {
            $used = DB::table('news_edition_items')->where('cycle', $cycle)->pluck('news_article_id');
            $available = $eligible->diff($used)->diff($selected);
            $available = $available->intersect($neverDisplayed)->shuffle()
                ->concat($available->diff($neverDisplayed)->shuffle());

            if ($available->isEmpty()) {
                $cycle++;

                continue;
            }

            foreach ($available->take(15 - $selected->count()) as $id) {
                DB::table('news_edition_items')->insert([
                    'news_edition_id' => $editionId,
                    'news_article_id' => $id,
                    'cycle' => $cycle,
                    'position' => $selected->count(),
                ]);
                $selected->push($id);
            }
        }

        DB::table('news_rotation_settings')->where('id', 1)->update(['cycle' => $cycle]);
    }
}
