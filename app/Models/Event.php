<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organizer_id', 'category_id', 'title', 'slug', 'description', 'poster_path',
        'location', 'city', 'start_date', 'end_date', 'start_time', 'end_time',
        'registration_deadline', 'contact_info', 'coordination_link', 'pic_name',
        'pic_phone', 'benefits', 'status', 'rejection_reason', 'reviewed_by',
        'reviewed_at', 'published_at',
    ];

    protected $appends = [
        'poster_url',
        'banner_url',
    ];

    /**
     * URL publik poster event (Supabase Storage atau fallback SVG).
     */
    protected function posterUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): string => MediaStorage::posterUrl($this->poster_path),
        );
    }

    /**
     * URL thumbnail poster 400px untuk kartu event.
     */
    protected function posterThumbUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): string => MediaStorage::posterVariantUrl($this->poster_path, 400),
        );
    }

    /**
     * URL varian poster 800px untuk layar lebih besar.
     */
    protected function posterMediumUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): string => MediaStorage::posterVariantUrl($this->poster_path, 800),
        );
    }

    /**
     * Srcset poster WebP; null untuk media lama yang belum memiliki varian.
     */
    protected function posterSrcset(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (MediaStorage::posterVariantPath($this->poster_path, 400) === null) {
                    return null;
                }

                return implode(', ', [
                    MediaStorage::posterVariantUrl($this->poster_path, 400).' 400w',
                    MediaStorage::posterVariantUrl($this->poster_path, 800).' 800w',
                    $this->poster_url.' 1200w',
                ]);
            },
        );
    }

    /**
     * Alias untuk poster_url.
     */
    protected function bannerUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->poster_url,
        );
    }

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'benefits' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'registration_deadline' => 'date',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function scopeOpenForRegistration(Builder $query): Builder
    {
        $today = now()->toDateString();

        return $query
            ->where('status', EventStatus::Active)
            ->whereNotNull('published_at')
            ->whereDate('registration_deadline', '>=', $today)
            ->where(function (Builder $dateQuery) use ($today): void {
                $dateQuery->whereDate('end_date', '>=', $today)
                    ->orWhere(function (Builder $fallbackQuery) use ($today): void {
                        $fallbackQuery->whereNull('end_date')
                            ->whereDate('start_date', '>=', $today);
                    });
            });
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(OrganizerProfile::class, 'organizer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'category_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(EventPosition::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function applications(): HasManyThrough
    {
        return $this->hasManyThrough(Application::class, EventPosition::class, 'event_id', 'position_id');
    }
}
