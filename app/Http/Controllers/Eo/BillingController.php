<?php

namespace App\Http\Controllers\Eo;

use App\Enums\EventStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Payment;
use App\Support\EoNavigationCounts;
use App\Support\PublicationPackage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Midtrans\Transaction;

class BillingController extends Controller
{
    public function __construct()
    {
        // Configure Midtrans credentials from config/services.php (which reads .env).
        // Server key NEVER reaches the browser â€” it is only used in backend calls.
        MidtransConfig::$serverKey = config('services.midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('services.midtrans.is_production', false);
        MidtransConfig::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
        MidtransConfig::$is3ds = (bool) config('services.midtrans.is_3ds', true);

        // Disable SSL verification only on local dev (Windows curl often lacks a CA bundle).
        // The SDK checks CURLOPT_HTTPHEADER in curlOptions without isset(), so we must
        // include it (even empty) to avoid "Undefined array key" errors.
        // On production (Render/Linux) APP_ENV=production so this block is skipped.
        if (app()->isLocal()) {
            MidtransConfig::$curlOptions = [
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_HTTPHEADER => [],
            ];
        }
    }

    /**
     * Display the billing & invoice page for the authenticated EO.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $organizerProfile = $user->organizerProfile;

        $packages = PublicationPackage::all();
        $events = collect();
        $payments = collect();
        $selectedEvent = null;
        $totalPaid = 0;
        $paidCount = 0;
        $pendingAmount = 0;
        $pendingCount = 0;
        $statusFilter = $request->query('status', 'all');
        $search = $request->query('search', '');

        if ($organizerProfile) {
            // Only id/title are rendered (dropdown + counter)
            $events = Event::where('organizer_id', $organizerProfile->id)
                ->select(['id', 'title'])
                ->orderByDesc('created_at')
                ->get();

            $selectedEventId = $request->query('event_id');
            $selectedEvent = $selectedEventId
                ? $events->firstWhere('id', $selectedEventId)
                : $events->first();

            // Validate status filter â€” no "cancelled" option exposed to EO
            $validStatuses = ['all', 'pending', 'paid', 'expired', 'failed'];
            if (! in_array($statusFilter, $validStatuses, true)) {
                $statusFilter = 'all';
            }

            // Build query scoped to this EO's events only
            $eoEventIds = $events->pluck('id');
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

            $query = Payment::with(['event'])
                ->whereIn('event_id', $eoEventIds)
                ->latest('created_at');

            if ($statusFilter !== 'all') {
                $statusEnum = PaymentStatus::tryFrom($statusFilter);
                if ($statusEnum !== null) {
                    $query->where('status', $statusEnum);
                }
            }

            if ($search !== '') {
                $cleanSearch = ltrim($search, '#');
                $query->where(function ($q) use ($cleanSearch, $operator) {
                    $q->where('invoice_number', $operator, '%'.$cleanSearch.'%')
                        ->orWhereHas('event', function ($eq) use ($cleanSearch, $operator) {
                            $eq->where('title', $operator, '%'.$cleanSearch.'%');
                        });
                });
            }

            $payments = $query->paginate(10)->withQueryString();

            // Financial summary scoped to this EO (single grouped query)
            $summaryRows = DB::table('payments')
                ->whereIn('event_id', $eoEventIds)
                ->whereIn('status', [PaymentStatus::Paid->value, PaymentStatus::Pending->value])
                ->selectRaw('status, COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            $totalPaid = (int) ($summaryRows->get(PaymentStatus::Paid->value)?->total ?? 0);
            $paidCount = (int) ($summaryRows->get(PaymentStatus::Paid->value)?->cnt ?? 0);
            $pendingAmount = (int) ($summaryRows->get(PaymentStatus::Pending->value)?->total ?? 0);
            $pendingCount = (int) ($summaryRows->get(PaymentStatus::Pending->value)?->cnt ?? 0);
        }

        return view('eo.billing.index', compact(
            'organizerProfile',
            'packages',
            'events',
            'selectedEvent',
            'payments',
            'totalPaid',
            'paidCount',
            'pendingAmount',
            'pendingCount',
            'statusFilter',
            'search',
        ));
    }

    /**
     * Create an invoice and obtain a Midtrans Snap token.
     * Returns JSON so the frontend can open the Snap popup immediately.
     * Prevents duplicate invoices for the same event + package combination
     * when a pending invoice already exists.
     */
    public function createInvoice(Request $request): JsonResponse
    {
        $user = $request->user();
        $organizerProfile = $user->organizerProfile;

        if (! $organizerProfile) {
            return response()->json(['error' => 'Profil organisasi tidak ditemukan.'], 403);
        }

        $validated = $request->validate([
            'event_id' => ['required', 'integer'],
            'package_slug' => ['required', 'string', 'in:'.implode(',', PublicationPackage::slugs())],
        ]);

        // Confirm EO owns this event
        $event = Event::where('id', $validated['event_id'])
            ->where('organizer_id', $organizerProfile->id)
            ->first();

        if (! $event) {
            return response()->json(['error' => 'Event tidak ditemukan atau bukan milik Anda.'], 403);
        }

        $package = PublicationPackage::find($validated['package_slug']);

        // 1. Guard: If event is already PAID, do not allow creating a new invoice.
        $paidPayment = Payment::where('event_id', $event->id)
            ->where('status', PaymentStatus::Paid)
            ->first();

        if ($paidPayment) {
            return response()->json([
                'error' => 'Event ini sudah memiliki invoice lunas.',
                'invoice_number' => $paidPayment->invoice_number,
                'payment_id' => $paidPayment->id,
            ], 422);
        }

        // 2. 1 Event = 1 Active Invoice Rule:
        // Check if an existing PENDING invoice already exists for this event.
        $existingPending = Payment::where('event_id', $event->id)
            ->where('status', PaymentStatus::Pending)
            ->latest()
            ->first();

        // Auto-expire if pending invoice has passed 24h
        if ($existingPending && ($existingPending->expired_at?->isPast() || $existingPending->created_at->lt(now()->subHours(24)))) {
            $existingPending->update(['status' => PaymentStatus::Expired]);
            $existingPending = null;
        }

        $amount = PublicationPackage::price($validated['package_slug']);

        if ($existingPending) {
            // REUSE existing invoice! Keep the same invoice_number.
            $payment = $existingPending;

            // If same package and has existing valid snap_token, return it directly
            if ($payment->package_name === $validated['package_slug'] && $payment->snap_token && $payment->amount == $amount) {
                return response()->json([
                    'snap_token' => $payment->snap_token,
                    'payment_id' => $payment->id,
                    'invoice_number' => $payment->invoice_number,
                    'client_key' => config('services.midtrans.client_key'),
                ]);
            }

            // If package changed or snap token is missing, renew order ID & package details on the SAME invoice
            $orderId = 'VOLA-'.now()->format('YmdHis').'-'.Str::random(6);
            $payment->update([
                'package_name' => $validated['package_slug'],
                'package_duration_days' => $package['duration_days'],
                'amount' => $amount,
                'midtrans_order_id' => $orderId,
                'snap_token' => null,
                'expired_at' => now()->addHours(24),
            ]);
        } else {
            // Only create a NEW invoice if no pending or paid invoice exists (all previous are expired/cancelled)
            $invoiceNumber = 'INV-'.now()->format('Y').'-'.strtoupper(Str::random(8));
            $orderId = 'VOLA-'.now()->format('YmdHis').'-'.Str::random(6);

            $payment = Payment::create([
                'event_id' => $event->id,
                'package_name' => $validated['package_slug'],
                'package_duration_days' => $package['duration_days'],
                'invoice_number' => $invoiceNumber,
                'midtrans_order_id' => $orderId,
                'snap_token' => null,
                'amount' => $amount,
                'status' => PaymentStatus::Pending,
                'expired_at' => now()->addHours(24),
            ]);
        }

        $snapParams = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'item_details' => [
                [
                    'id' => $validated['package_slug'],
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => 'Paket Publikasi '.($package['name']).' â€” '.$event->title,
                ],
            ],
            'customer_details' => [
                'first_name' => $organizerProfile->organization_name ?? $user->name,
                'email' => $user->email,
                'phone' => $organizerProfile->pic_phone ?? '',
            ],
            'callbacks' => [
                // Server-side verify-and-redirect: Midtrans calls this URL when the user
                // clicks "Return to merchant's page" after payment. The route verifies
                // the transaction status directly with Midtrans API before redirecting.
                'finish' => route('eo.billing.finish', $payment),
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($snapParams);
        } catch (\Exception $e) {
            // Roll back the orphaned payment record ONLY if it was newly created
            if ($payment->wasRecentlyCreated) {
                $payment->delete();
            }
            report($e);

            return response()->json(['error' => 'Gagal menghubungi Midtrans. Silakan coba lagi.'], 500);
        }

        $payment->update(['snap_token' => $snapToken]);

        return response()->json([
            'snap_token' => $snapToken,
            'payment_id' => $payment->id,
            'invoice_number' => $payment->invoice_number,
            'client_key' => config('services.midtrans.client_key'),
        ]);
    }

    /**
     * Display a single invoice detail page.
     * Restricted to the EO who owns the event.
     */
    public function show(Request $request, Payment $payment): View
    {
        $this->authorizePayment($request, $payment);
        $payment->load('event.organizer');

        $package = PublicationPackage::find($payment->package_name ?? '');

        $fromQuery = strtolower(trim((string) $request->query('from', '')));
        $menuQuery = strtolower(trim((string) $request->query('menu', '')));
        $previousPath = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');
        $fromDashboard = $fromQuery === 'dashboard'
            || $menuQuery === 'dashboard'
            || ($fromQuery === '' && $previousPath === 'eo/dashboard');

        $backNavigation = $fromDashboard
            ? ['source' => 'dashboard', 'menu' => 'dashboard', 'label' => 'Kembali ke Beranda', 'url' => route('eo.dashboard')]
            : ['source' => 'billing', 'menu' => 'billing', 'label' => 'Kembali ke Pembayaran & Tagihan', 'url' => route('eo.billing.index')];

        return view('eo.billing.show', compact('payment', 'package', 'backNavigation'));
    }

    /**
     * Display a printable invoice page.
     */
    public function previewInvoice(Request $request, Payment $payment): Response
    {
        $this->authorizePayment($request, $payment);
        $payment->load(['event.organizer', 'event.category']);

        $package = PublicationPackage::find($payment->package_name ?? '');

        $fromQuery = strtolower(trim((string) $request->query('from', '')));
        $menuQuery = strtolower(trim((string) $request->query('menu', '')));
        $showParams = $menuQuery === 'dashboard'
            ? ['payment' => $payment, 'from' => 'dashboard', 'menu' => 'dashboard']
            : $payment;
        $backNavigation = $fromQuery === 'show'
            ? ['label' => 'Kembali ke Detail Invoice', 'url' => route('eo.billing.show', $showParams)]
            : ['label' => 'Kembali ke Pembayaran & Tagihan', 'url' => route('eo.billing.index')];

        return response()
            ->view('eo.billing.invoice-print', compact('payment', 'package', 'backNavigation'))
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'inline; filename="Invoice-'.$payment->invoice_number.'.html"');
    }

    /**
     * Download the invoice as a real PDF file for a single payment.
     */
    public function downloadInvoice(Request $request, Payment $payment): Response
    {
        $this->authorizePayment($request, $payment);
        $payment->load('event.organizer');

        $package = PublicationPackage::find($payment->package_name ?? '');

        return Pdf::loadView('eo.billing.invoice-pdf', compact('payment', 'package'))
            ->download('Invoice-'.$payment->invoice_number.'.pdf');
    }

    /**
     * Re-fetch and return the current status of a payment from the database.
     * The browser polls this after the Snap popup closes to show the updated status
     * without waiting for the webhook.
     */
    public function status(Request $request, Payment $payment): JsonResponse
    {
        $this->authorizePayment($request, $payment);

        $statusValue = $payment->status instanceof PaymentStatus
            ? $payment->status->value
            : (string) $payment->status;

        $statusLabel = match ($statusValue) {
            'paid' => 'Lunas',
            'pending' => 'Menunggu Pembayaran',
            'failed' => 'Gagal',
            'expired' => 'Kedaluwarsa',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($statusValue),
        };

        return response()->json([
            'status' => $statusValue,
            'status_label' => $statusLabel,
            'paid_at' => $payment->paid_at?->translatedFormat('d M Y, H:i'),
        ]);
    }

    /**
     * Server-side payment finish handler.
     * Midtrans redirects the browser here after the user clicks "Return to merchant's page"
     * in the Snap popup. We verify the transaction status directly with Midtrans API
     * before redirecting to the billing index â€” this is the reliable path because the
     * browser navigation cancels any in-flight JS fetch calls from onSuccess.
     */
    public function finishPayment(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorizePayment($request, $payment);

        if ($payment->status === PaymentStatus::Pending) {
            // Midtrans appends these params to the finish redirect URL.
            // Use them as a first-pass signal before hitting the API.
            $redirectStatus = $request->query('transaction_status');
            $redirectStatusCode = $request->query('status_code');

            try {
                $result = Transaction::status($payment->midtrans_order_id);

                $this->applyMidtransResult($payment, $result, $redirectStatus, $redirectStatusCode);
            } catch (\Exception $e) {
                report($e);

                // Fallback: if the Midtrans API call failed entirely but redirect params
                // indicate success, still mark as paid so the user isn't left stuck.
                if (in_array($redirectStatus, ['capture', 'settlement'], true) || $redirectStatusCode === '200') {
                    if (! $payment->paid_at) {
                        $payment->update([
                            'status' => PaymentStatus::Paid,
                            'paid_at' => now(),
                        ]);
                        $this->activateEventPublication($payment->fresh());
                    }
                }
            }
        }

        return redirect()->route('eo.billing.index');
    }

    /**
     * Verify payment status directly from Midtrans API and update DB.
     * Called from frontend after Snap onSuccess to handle cases where
     * the webhook hasn't fired yet (e.g., local development).
     */
    public function verify(Request $request, Payment $payment): JsonResponse
    {
        $this->authorizePayment($request, $payment);

        // Already in a terminal state â€” no need to query Midtrans
        if ($payment->status !== PaymentStatus::Pending) {
            return response()->json(['status' => $payment->status->value]);
        }

        try {
            $result = Transaction::status($payment->midtrans_order_id);

            $newStatus = $this->applyMidtransResult($payment, $result);

            return response()->json(['status' => $newStatus->value]);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['status' => $payment->status->value]);
        }
    }

    /**
     * Map a Midtrans API result (plus optional finish-redirect params) to a PaymentStatus,
     * persist it on the payment, and activate publication when the payment is settled.
     */
    private function applyMidtransResult(Payment $payment, object $result, ?string $redirectStatus = null, ?string $redirectStatusCode = null): PaymentStatus
    {
        $transactionStatus = $result->transaction_status ?? $redirectStatus;
        $fraudStatus = $result->fraud_status ?? null;

        $newStatus = match (true) {
            $transactionStatus === 'capture' && $fraudStatus === 'accept' => PaymentStatus::Paid,
            $transactionStatus === 'settlement' => PaymentStatus::Paid,
            // If the API still says "pending" but Midtrans redirect params say success,
            // trust the redirect params (Sandbox race condition / GoPay settlement lag).
            $transactionStatus === 'pending' && in_array($redirectStatus, ['capture', 'settlement'], true) => PaymentStatus::Paid,
            $transactionStatus === 'pending' && $redirectStatusCode === '200' => PaymentStatus::Paid,
            $transactionStatus === 'deny' => PaymentStatus::Failed,
            $transactionStatus === 'expire' => PaymentStatus::Expired,
            $transactionStatus === 'cancel' => PaymentStatus::Cancelled,
            default => PaymentStatus::Pending,
        };

        $updateData = ['status' => $newStatus];

        if ($newStatus === PaymentStatus::Paid && ! $payment->paid_at) {
            $updateData['paid_at'] = now();
            $updateData['payment_type'] = $result->payment_type ?? null;
            $updateData['transaction_id'] = $result->transaction_id ?? null;
        }

        $payment->update($updateData);

        if ($newStatus === PaymentStatus::Paid) {
            $this->activateEventPublication($payment);
        }

        return $newStatus;
    }

    /**
     * Activate event publication after confirmed payment.
     */
    private function activateEventPublication(Payment $payment): void
    {
        $event = $payment->event;

        if (! $event) {
            return;
        }

        // Cancel any lingering pending payments for this same event to maintain 1 Event = 1 Invoice
        Payment::where('event_id', $payment->event_id)
            ->where('id', '!=', $payment->id)
            ->where('status', PaymentStatus::Pending)
            ->update(['status' => PaymentStatus::Cancelled]);

        $activatableStatuses = [
            EventStatus::AwaitingPayment->value,
            EventStatus::Active->value,
        ];

        $currentStatus = $event->status instanceof EventStatus
            ? $event->status->value
            : (string) $event->status;

        if (! in_array($currentStatus, $activatableStatuses, true)) {
            return;
        }

        $event->update([
            'status' => EventStatus::Active,
            'published_at' => $event->published_at ?? now(),
        ]);

        Cache::forget('eo_dashboard_'.$event->organizer_id);

        EoNavigationCounts::forget($event->organizer_id);
        Cache::forget('crew_recommended_events');
    }

    /**
     * Abort with 403 if the authenticated EO does not own the event linked to this payment.
     */
    private function authorizePayment(Request $request, Payment $payment): void
    {
        $organizerProfile = $request->user()->organizerProfile;

        if (! $organizerProfile) {
            abort(403, 'Profil organisasi tidak ditemukan.');
        }

        $paymentOrgId = $payment->event?->organizer_id;

        if ($paymentOrgId !== $organizerProfile->id) {
            abort(403, 'Anda tidak memiliki akses ke invoice ini.');
        }
    }
}
