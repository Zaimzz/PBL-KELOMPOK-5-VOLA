<?php

namespace App\Models;

use App\Enums\NewsStatus;
use App\Support\MediaStorage;
use Carbon\CarbonInterface;
use Database\Factories\NewsArticleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsArticle extends Model
{
    /** @use HasFactory<NewsArticleFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'summary', 'body', 'activity_date', 'open_volunteer_date', 'cover_url', 'published_at'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return [
            'status' => NewsStatus::class,
            'activity_date' => 'immutable_date',
            'open_volunteer_date' => 'immutable_date',
            'published_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
            'reviewed_at' => 'immutable_datetime',
            'taken_down_at' => 'immutable_datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function interestedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'news_interests')->withPivot('id', 'created_at', 'reminder_sent_at');
    }

    public function scopeVisibleOn(Builder $query, CarbonInterface $date): Builder
    {
        return $query->where('status', NewsStatus::Approved)
            ->where('published_at', '<=', $date->copy()->endOfDay())
            ->whereDate('open_volunteer_date', '>=', $date->toDateString());
    }

    public function isVisibleOn(CarbonInterface $date): bool
    {
        return $this->status === NewsStatus::Approved
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo($date->copy()->endOfDay())
            && $this->open_volunteer_date !== null
            && $this->open_volunteer_date->greaterThanOrEqualTo($date->copy()->startOfDay());
    }

    public function isEditableByEo(): bool
    {
        return in_array($this->status, [NewsStatus::Draft, NewsStatus::Rejected], true);
    }

    public function hasCover(): bool
    {
        return filled($this->cover_path) || filled($this->cover_url);
    }

    protected function coverImageUrl(): Attribute
    {
        return Attribute::make(get: function (): string {
            if ($this->cover_path) {
                return MediaStorage::posterUrl($this->cover_path);
            }

            if (str_starts_with($this->cover_url ?? '', '/images/')) {
                return asset(ltrim($this->cover_url, '/'));
            }

            return $this->cover_url ?: asset('images/event-placeholder.svg');
        });
    }

    public function daysUntilOpenVolunteer(CarbonInterface $date): ?int
    {
        return $this->open_volunteer_date
            ? (int) $date->copy()->startOfDay()->diffInDays($this->open_volunteer_date, false)
            : null;
    }

    public function openVolunteerLabel(CarbonInterface $date): string
    {
        $days = $this->daysUntilOpenVolunteer($date);

        return match (true) {
            $days === null => 'Jadwal open volunteer belum tersedia',
            $days < 0 => 'Open volunteer sudah dibuka',
            $days === 0 => 'Open volunteer hari ini',
            $days === 1 => 'Open volunteer besok',
            default => "Open volunteer {$days} hari lagi",
        };
    }

    public function isHighlighted(CarbonInterface $date): bool
    {
        $days = $this->daysUntilOpenVolunteer($date);

        return $days !== null && $days >= 0 && $days <= 30;
    }
}
