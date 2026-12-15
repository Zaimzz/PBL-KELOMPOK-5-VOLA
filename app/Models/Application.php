<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Facades\Cache;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'volunteer_profile_id',
        'position_id',
        'status',
        'cover_letter',
        'experience',
        'motivation',
        'applied_at',
        'decided_at',
        'decision_note',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $application) {
            if ($application->volunteer_profile_id) {
                Cache::forget("crew_nav_counts_{$application->volunteer_profile_id}");
            }
        });

        static::deleted(function (self $application) {
            if ($application->volunteer_profile_id) {
                Cache::forget("crew_nav_counts_{$application->volunteer_profile_id}");
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'applied_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function volunteerProfile(): BelongsTo
    {
        return $this->belongsTo(VolunteerProfile::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(EventPosition::class, 'position_id');
    }

    /**
     * Relasi ke Event melalui EventPosition
     */
    public function event(): HasOneThrough
    {
        return $this->hasOneThrough(
            Event::class,
            EventPosition::class,
            'id',          // Foreign key di event_positions (primary key)
            'id',          // Foreign key di events (primary key)
            'position_id', // Local key di applications
            'event_id'     // Local key di event_positions
        );
    }

    /**
     * Alias accessor & mutator untuk motivation -> cover_letter.
     * Memastikan kompatibilitas antara input form 'motivation' dan kolom database 'cover_letter'.
     */
    protected function motivation(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->cover_letter,
            set: fn ($value) => ['cover_letter' => $value],
        );
    }

    /**
     * Cari lamaran aktif (pending/accepted) milik volunteer pada event lain
     * yang tanggal pelaksanaannya bertabrakan dengan event tujuan.
     */
    public static function findDateConflictForEvent(int $volunteerProfileId, Event $event): ?self
    {
        if (! $event->start_date) {
            return null;
        }

        $targetStart = $event->start_date->toDateString();
        $targetEnd = ($event->end_date ?? $event->start_date)->toDateString();

        return self::query()
            ->where('volunteer_profile_id', $volunteerProfileId)
            ->whereIn('status', [
                ApplicationStatus::Pending->value,
                ApplicationStatus::Accepted->value,
            ])
            ->whereHas('position.event', function ($query) use ($event, $targetStart, $targetEnd): void {
                $query->where('events.id', '!=', $event->id)
                    ->whereNotNull('events.start_date')
                    ->whereDate('events.start_date', '<=', $targetEnd)
                    ->where(function ($endQuery) use ($targetStart): void {
                        $endQuery->whereDate('events.end_date', '>=', $targetStart)
                            ->orWhere(function ($fallbackQuery) use ($targetStart): void {
                                $fallbackQuery->whereNull('events.end_date')
                                    ->whereDate('events.start_date', '>=', $targetStart);
                            });
                    });
            })
            ->with(['position.event:id,title,start_date,end_date'])
            ->first();
    }

    /**
     * Pesan peringatan bentrok jadwal saat Crew melamar event di tanggal yang sama.
     */
    public static function formatDateConflictMessage(self $conflict): string
    {
        $conflictEvent = $conflict->position?->event;
        $title = $conflictEvent?->title ?? 'event lain';
        $start = $conflictEvent?->start_date?->translatedFormat('d M Y');
        $end = $conflictEvent?->end_date?->translatedFormat('d M Y');
        $dateText = ($start && $end && $end !== $start) ? "{$start} – {$end}" : ($start ?? '-');

        return "Kamu sudah melamar pada event \"{$title}\" ({$dateText}) di tanggal yang sama. Pilih event di tanggal lain agar jadwal tidak bentrok.";
    }
}
