<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\NewsStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\OrganizerProfile;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $admin = auth()->user();

        // Statistik dashboard jarang berubah per menit; cache menghilangkan
        // belasan round-trip query ke database remote di setiap navigasi.
        $stats = Cache::remember('admin_dashboard_stats_v3_'.$admin->id.'_'.now()->format('Y-m'), 60, function (): array {
            $pendingEoCount = OrganizerProfile::where('verification_status', VerificationStatus::Pending)->count();
            $pendingReviewEventCount = Event::where('status', EventStatus::PendingReview)->count();
            $activeEventCount = Event::where('status', EventStatus::Active)->count();

            // 1. Overview Metrics (At a Glance) — nominal & jumlah transaksi sama-sama periode bulan berjalan (Paid)
            $monthlyPaidPayments = Payment::where('status', PaymentStatus::Paid)
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month);

            $transactionCount = (clone $monthlyPaidPayments)->count();
            $monthlyRevenue = (clone $monthlyPaidPayments)->sum('amount');

            $pendingReportsCount = class_exists(Report::class)
                ? Report::whereIn('status', [ReportStatus::Pending, ReportStatus::InReview])->count()
                : 0;

            $totalVolunteersCount = User::where('role', UserRole::Volunteer)->count();

            // 3. Action Required (Pending Tasks Widget)
            $actionRequired = collect();

            $pendingEvents = Event::with('organizer')
                ->where('status', EventStatus::PendingReview)
                ->latest()
                ->take(3)
                ->get();

            foreach ($pendingEvents as $event) {
                $actionRequired->push([
                    'type' => 'event',
                    'title' => $event->title,
                    'subtitle' => 'Penyelenggara: '.($event->organizer->organization_name ?? '-'),
                    'raw_time' => ($event->created_at ?? $event->updated_at)?->toIso8601String(),
                    'time' => $event->updated_at->diffForHumans(),
                    'action_text' => 'Review Event',
                    'action_link' => route('admin.review-events.index', ['selected' => $event->id]),
                    'icon_color' => 'bg-indigo-50 text-brand-600',
                ]);
            }

            $pendingEos = OrganizerProfile::where('verification_status', VerificationStatus::Pending)
                ->latest()
                ->take(3)
                ->get();

            foreach ($pendingEos as $eo) {
                $actionRequired->push([
                    'type' => 'eo',
                    'title' => $eo->organization_name,
                    'subtitle' => 'PIC: '.($eo->pic_name ?? '-').' (Dokumen Legalitas)',
                    'raw_time' => ($eo->created_at ?? $eo->updated_at)?->toIso8601String(),
                    'time' => $eo->updated_at->diffForHumans(),
                    'action_text' => 'Periksa Dokumen',
                    'action_link' => route('admin.eo-verifications', ['search' => $eo->organization_name, 'selected' => $eo->id]),
                    'icon_color' => 'bg-amber-50 text-amber-600',
                ]);
            }

            $actionRequired = $actionRequired->sortByDesc('raw_time')->values()->take(5)->all();

            // 4. Recent Activity Feed (5 Aktivitas Terkini)
            $activities = collect();

            // Pendaftaran EO
            $recentEos = OrganizerProfile::latest('created_at')->take(3)->get();
            foreach ($recentEos as $reo) {
                $activities->push([
                    'type' => 'eo',
                    'title' => 'Pendaftaran Penyelenggara Baru',
                    'description' => "EO {$reo->organization_name} mendaftarkan profil organisasi.",
                    'time' => $reo->created_at ? $reo->created_at->diffForHumans() : 'Baru saja',
                    'raw_time' => $reo->created_at?->toIso8601String(),
                    'badge' => 'Penyelenggara',
                    'badge_color' => 'bg-indigo-50 text-brand-700',
                    'action_link' => route('admin.eo-verifications', [
                        'search' => $reo->organization_name,
                        'selected' => $reo->id,
                    ]),
                ]);
            }

            // Transaksi Terakhir
            $recentPayments = Payment::with('event')->latest('created_at')->take(3)->get();
            foreach ($recentPayments as $rpay) {
                $isPaid = $rpay->status === PaymentStatus::Paid;
                $activities->push([
                    'type' => 'transaction',
                    'title' => 'Transaksi Layanan #'.$rpay->invoice_number,
                    'description' => 'Pembayaran Rp '.number_format($rpay->amount, 0, ',', '.').' ('.($isPaid ? 'LUNAS' : 'Menunggu').') untuk event '.($rpay->event?->title ?? '-'),
                    'time' => $rpay->created_at ? $rpay->created_at->diffForHumans() : 'Baru saja',
                    'raw_time' => $rpay->created_at?->toIso8601String(),
                    'badge' => 'Transaksi',
                    'badge_color' => $isPaid ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700',
                    'action_link' => route('admin.transactions.index', [
                        'search' => $rpay->invoice_number,
                        'selected' => $rpay->id,
                    ]),
                ]);
            }

            // Event Masuk
            $recentSubmittedEvents = Event::latest('created_at')->take(3)->get();
            foreach ($recentSubmittedEvents as $rse) {
                $activities->push([
                    'type' => 'event',
                    'title' => 'Pengajuan Event: '.$rse->title,
                    'description' => 'Event baru diajukan ke platform dengan status: '.ucfirst($rse->status->value),
                    'time' => $rse->created_at ? $rse->created_at->diffForHumans() : 'Baru saja',
                    'raw_time' => $rse->created_at?->toIso8601String(),
                    'badge' => 'Event',
                    'badge_color' => 'bg-blue-50 text-blue-700',
                    'action_link' => route('admin.review-events.index', [
                        'selected' => $rse->id,
                    ]),
                ]);
            }

            $recentActivities = $activities->sortByDesc('raw_time')->values()->take(5)->all();

            return [
                'pendingEoCount' => $pendingEoCount,
                'pendingReviewEventCount' => $pendingReviewEventCount,
                'activeEventCount' => $activeEventCount,
                'transactionCount' => $transactionCount,
                'monthlyRevenue' => $monthlyRevenue,
                'pendingReportsCount' => $pendingReportsCount,
                'totalVolunteersCount' => $totalVolunteersCount,
                'actionRequired' => $actionRequired,
                'recentActivities' => $recentActivities,
            ];
        });

        $stats['actionRequired'] = collect($stats['actionRequired']);
        $stats['recentActivities'] = collect($stats['recentActivities']);
        $stats['pendingNewsCount'] = NewsArticle::query()->where('status', NewsStatus::PendingReview)->count();
        $stats['publishedNewsCount'] = NewsArticle::query()->where('status', NewsStatus::Approved)->count();

        $pendingNews = NewsArticle::query()->where('status', NewsStatus::PendingReview)
            ->with('author.organizerProfile')->latest('submitted_at')->orderByDesc('id')->take(5)->get();

        foreach ($pendingNews as $article) {
            $submittedAt = $article->submitted_at ?? $article->created_at;
            $stats['actionRequired']->push([
                'type' => 'news',
                'title' => $article->title,
                'subtitle' => 'Penyelenggara: '.($article->author->organizerProfile?->organization_name ?: $article->author->name),
                'raw_time' => $submittedAt->toIso8601String(),
                'time' => $submittedAt->diffForHumans(),
                'action_text' => 'Tinjau Berita',
                'action_link' => route('admin.news.index', ['selected' => $article->id]),
                'icon_color' => 'bg-emerald-50 text-emerald-700',
                'image_url' => $article->cover_image_url,
            ]);
        }

        $stats['actionRequired'] = $stats['actionRequired']->sortByDesc('raw_time')->values()->take(5);

        // 2. Dynamic Greeting
        $hour = (int) now()->format('H');
        if ($hour >= 5 && $hour < 12) {
            $greetingTime = 'Pagi';
        } elseif ($hour >= 12 && $hour < 15) {
            $greetingTime = 'Siang';
        } elseif ($hour >= 15 && $hour < 18) {
            $greetingTime = 'Sore';
        } else {
            $greetingTime = 'Malam';
        }

        return view('admin.dashboard', array_merge($stats, [
            'greetingTime' => $greetingTime,
        ]));
    }
}
