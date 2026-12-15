<?php

namespace Database\Seeders;

use App\Enums\NewsStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\NewsArticle;
use App\Models\User;
use App\Support\NewsRotation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class NewsDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            User::firstOrCreate(['email' => 'berita.admin@example.test'], [
                'name' => 'Admin Demo Berita',
                'password' => Hash::make('BeritaDemo!2026'),
                'email_verified_at' => now(),
                'role' => UserRole::Admin,
                'status' => UserStatus::Active,
            ]);
            $author = User::firstOrCreate(['email' => 'berita.eo@example.test'], [
                'name' => 'VOLA News Demo EO',
                'password' => Hash::make('BeritaDemo!2026'),
                'email_verified_at' => now(),
                'role' => UserRole::Eo,
                'status' => UserStatus::Active,
            ]);
            $readerIds = collect();
            for ($index = 1; $index <= 12; $index++) {
                $readerIds->push(User::firstOrCreate(['email' => "berita.reader{$index}@example.test"], [
                    'name' => "Pembaca Demo {$index}",
                    'password' => Hash::make('BeritaDemo!2026'),
                    'email_verified_at' => now(),
                    'role' => UserRole::Volunteer,
                    'status' => UserStatus::Active,
                ])->id);
            }

            $topics = ['Festival Musik Nusantara', 'Lokakarya Produksi Panggung', 'Pameran Kreatif Kota', 'Temu Komunitas Crew', 'Maraton Kota', 'Seminar Industri Event', 'Pasar Kuliner Akhir Pekan', 'Konser Amal', 'Festival Film Kampus', 'Pelatihan Keselamatan Event', 'Ekspo Teknologi', 'Pekan Seni dan Budaya', 'Pertunjukan Jazz'];
            $cities = ['Malang', 'Jakarta', 'Bandung', 'Surabaya', 'Yogyakarta'];
            $images = ['java-jazz.webp', 'tech-summit.webp', 'green-marathon.webp'];
            $editions = ['Edisi Musim Ini', 'Seri Kolaborasi', 'Sesi Terbuka', 'Chapter Regional', 'Edisi Spesial'];
            for ($index = 1; $index <= 65; $index++) {
                $city = $cities[($index - 1) % count($cities)];
                $topic = $topics[($index - 1) % count($topics)];
                $edition = $editions[(int) floor(($index - 1) / count($topics)) % count($editions)];
                $article = NewsArticle::withTrashed()->firstOrNew(['demo_key' => "news-demo-{$index}"]);
                if (! $article->exists) {
                    $article->user_id = $author->id;
                    $article->status = NewsStatus::Approved;
                    $article->fill([
                        'title' => "{$topic} {$city} — {$edition}",
                        'summary' => "Persiapan {$topic} di {$city} dimulai. Simak agenda kegiatan, informasi penyelenggara, dan kesempatan bertemu komunitas event.",
                        'body' => "Tim penyelenggara sedang menyiapkan {$topic} untuk mempertemukan pelaku kreatif dan komunitas di {$city}. Kegiatan ini menghadirkan sesi berbagi pengalaman, kolaborasi, dan pengenalan proses kerja di lapangan.\n\nPengunjung dapat mengikuti agenda yang diumumkan penyelenggara dan mengenal peran crew di balik sebuah acara. Informasi jadwal serta persiapan peserta akan diperbarui menjelang pelaksanaan.\n\nTekan Saya Tertarik untuk menyimpan dukunganmu terhadap kegiatan ini dan memantau jadwal pembukaan pendaftaran relawan.",
                        'published_at' => now()->subDay(),
                    ]);
                }

                $openDate = today()->addDays(5 + (($index * 7) % 90));
                $article->fill([
                    'open_volunteer_date' => $openDate,
                    'activity_date' => $openDate->copy()->addDays(14 + ($index % 14)),
                ]);

                if (! $article->cover_path) {
                    $article->cover_url = '/images/dashboard-crew/'.$images[($index - 1) % 3];
                }

                $article->save();
                foreach ($readerIds->take($index % 13) as $readerId) {
                    DB::table('news_interests')->insertOrIgnore(['news_article_id' => $article->id, 'user_id' => $readerId, 'created_at' => now()]);
                }
            }
        });
        app(NewsRotation::class)->daily();
    }
}
