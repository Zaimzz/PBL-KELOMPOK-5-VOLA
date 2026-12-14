<?php

namespace App\Console\Commands;

use App\Enums\NewsStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\NewsArticle;
use App\Notifications\OpenVolunteerReminder;
use App\Support\NewsRotation;
use Carbon\CarbonImmutable;
use ErrorException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

#[Signature('news:send-volunteer-reminders {--test-date= : Tanggal simulasi Y-m-d untuk uji email} {--email= : Email Crew penerima uji coba}')]
#[Description('Mengirim pengingat H-1 open volunteer kepada Crew yang tertarik pada berita')]
class SendNewsVolunteerReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(NewsRotation $rotation): int
    {
        $input = ['test_date' => $this->option('test-date'), 'email' => $this->option('email')];
        $validator = Validator::make($input, [
            'test_date' => ['nullable', 'required_with:email', 'date_format:Y-m-d'],
            'email' => ['nullable', 'required_with:test_date', 'email'],
        ]);

        if ($validator->fails()) {
            $this->error('Uji coba memerlukan tanggal Y-m-d dan email Crew yang valid.');

            return self::INVALID;
        }

        $testDate = filled($input['test_date'])
            ? CarbonImmutable::parse($input['test_date'], config('app.timezone'))->startOfDay()
            : null;

        try {
            $lock = Cache::lock('news:send-volunteer-reminders', 3600);
            $acquired = $lock->get();
        } catch (ErrorException $exception) {
            report($exception);
            $this->error('Pengiriman pengingat belum bisa dimulai. Periksa izin tulis cache server.');

            return self::FAILURE;
        }

        if (! $acquired) {
            $this->info('Pengiriman pengingat sedang berjalan.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = 0;

        try {
            $reminderDate = $testDate ?? $rotation->date();

            NewsArticle::query()
                ->where('status', NewsStatus::Approved)
                ->whereDate('open_volunteer_date', $reminderDate->addDay()->toDateString())
                ->where('published_at', '<=', min(now(), $reminderDate->endOfDay()))
                ->with(['interestedUsers' => fn (BelongsToMany $query): BelongsToMany => $query
                    ->where('users.role', UserRole::Volunteer)
                    ->where('users.status', UserStatus::Active)
                    ->whereNotNull('users.email_verified_at')
                    ->when(
                        $testDate !== null,
                        fn (Builder $query): Builder => $query->where('users.email', $input['email']),
                        fn (Builder $query): Builder => $query->whereNull('news_interests.reminder_sent_at'),
                    )])
                ->eachById(function (NewsArticle $article) use (&$sent, &$failed, $testDate): void {
                    foreach ($article->interestedUsers as $reader) {
                        try {
                            $reader->notify(new OpenVolunteerReminder($article, $testDate));

                            if ($testDate === null) {
                                DB::table('news_interests')->where('id', $reader->pivot->id)
                                    ->update(['reminder_sent_at' => now()]);
                            }
                            $sent++;
                        } catch (Throwable $exception) {
                            report($exception);
                            $failed++;
                        }
                    }
                }, 100);
        } finally {
            $lock->release();
        }

        $label = $testDate === null ? 'pengingat' : 'uji coba';
        $this->info("{$sent} email {$label} H-1 terkirim; {$failed} gagal.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
