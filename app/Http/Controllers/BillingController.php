<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePeriod;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BillingController extends Controller
{
    private const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(): View
    {
        $periods = InvoicePeriod::query()
            ->with(['invoices'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get()
            ->map(function (InvoicePeriod $per) {
                $unpaid = $per->invoices->whereNotIn('status', ['Lunas', 'Dibatalkan']);
                $paid = $per->invoices->where('status', 'Lunas');

                return [
                    'id' => $per->code,
                    'name' => $per->name,
                    'month' => self::MONTH_NAMES[$per->month] ?? (string) $per->month,
                    'year' => (string) $per->year,
                    'date_label' => $per->period_date->translatedFormat('d F Y'),
                    'unpaid_count' => $unpaid->count(),
                    'paid_count' => $paid->count(),
                    'revenue_total' => (int) $paid->sum('total'),
                    'total_billed' => (int) $per->invoices->sum('total'),
                    'created_at' => $per->created_at?->format('d F Y, H:i:s') ?? '-',
                    'updated_at' => $per->updated_at?->format('d F Y, H:i:s') ?? '-',
                ];
            })
            ->values()
            ->all();

        $invoices = Invoice::query()
            ->where('invoice_type', 'recurring')
            ->with(['customer', 'subscription', 'items'])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Invoice $inv) => $this->formatInvoice($inv))
            ->values()
            ->all();

        $subscriptions = Subscription::query()
            ->with(['customer', 'package'])
            ->whereIn('status', ['Aktif', 'Suspend', 'Pending'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Subscription $s) => [
                'id' => $s->code,
                'customer_id' => $s->customer?->code ?? '-',
                'customer_name' => $s->customer?->name ?? '-',
                'package_name' => $s->package?->name ?? '-',
                'location_label' => $s->location_label ?? '-',
                'price' => $s->price,
                'billing_day' => $s->billing_day,
            ])
            ->values()
            ->all();

        return view('billing.index', [
            'periods' => $periods,
            'invoices' => $invoices,
            'subscriptions' => $subscriptions,
        ]);
    }

    public function manual(): View
    {
        $manualInvoices = Invoice::query()
            ->where('invoice_type', 'manual')
            ->with(['customer', 'subscription', 'items'])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Invoice $inv) => $this->formatInvoice($inv))
            ->values()
            ->all();

        $customers = Customer::query()
            ->orderBy('name')
            ->get(['code', 'name', 'phone', 'address'])
            ->map(fn (Customer $c) => [
                'id' => $c->code,
                'name' => $c->name,
                'phone' => $c->phone,
                'address' => $c->address,
            ])
            ->values()
            ->all();

        return view('billing.manual', [
            'manualInvoices' => $manualInvoices,
            'customers' => $customers,
        ]);
    }

    public function show(string $invoice): View
    {
        $user = Auth::user();
        $dbInvoice = Invoice::query()
            ->with(['customer', 'subscription', 'items'])
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        if ($user->hasRole('pelanggan') && $user->roles()->count() === 1) {
            $customer = Customer::query()->where('user_id', $user->id)->first();
            abort_unless($customer && $dbInvoice->customer_id === $customer->id, 403, 'Invoice ini bukan milik akun Anda.');
        }

        $settings = Setting::query()->pluck('value', 'key')->all();

        return view('billing.show', [
            'invoice' => $this->formatInvoice($dbInvoice),
            'settings' => $settings,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subscription_id' => ['required', 'string', 'exists:subscriptions,code'],
            'period' => ['required', 'string', 'max:64'],
            'due_date' => ['required', 'date'],
            'total' => ['required', 'integer', 'min:1000'],
        ]);

        $invoice = DB::transaction(function () use ($validated, $request) {
            $sub = Subscription::query()->with(['customer', 'package'])->where('code', $validated['subscription_id'])->firstOrFail();
            $dueDate = Carbon::parse($validated['due_date']);
            $monthNum = $dueDate->month;
            $yearNum = $dueDate->year;

            $period = InvoicePeriod::query()->firstOrCreate(
                ['month' => $monthNum, 'year' => $yearNum],
                [
                    'code' => sprintf('PER-%04d-%02d', $yearNum, $monthNum),
                    'name' => $validated['period'],
                    'period_date' => $dueDate->copy()->startOfMonth()->format('Y-m-d'),
                    'generated_by' => Auth::id(),
                ]
            );

            $prefix = Setting::getValue('invoice_prefix', 'INV-');
            $seq = str_pad((string) (Invoice::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
            $invNumber = $prefix . $dueDate->format('Ym') . '-' . $seq;

            $inv = Invoice::query()->create([
                'invoice_number' => $invNumber,
                'invoice_period_id' => $period->id,
                'customer_id' => $sub->customer_id,
                'subscription_id' => $sub->id,
                'invoice_type' => 'recurring',
                'package_name' => $sub->package?->name ?? 'Langganan Internet',
                'period_label' => $validated['period'],
                'month' => $monthNum,
                'year' => $yearNum,
                'issued_at' => now()->format('Y-m-d'),
                'due_date' => $dueDate->format('Y-m-d'),
                'subtotal' => $validated['total'],
                'discount' => 0,
                'total' => $validated['total'],
                'status' => 'Belum Dibayar',
                'created_by' => Auth::id(),
            ]);

            InvoiceItem::query()->create([
                'invoice_id' => $inv->id,
                'description' => 'Langganan ' . ($sub->package?->name ?? 'Internet') . " ({$validated['period']})",
                'qty' => 1,
                'unit_price' => $validated['total'],
                'line_total' => $validated['total'],
            ]);

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'billing',
                'action' => 'created',
                'auditable_type' => Invoice::class,
                'auditable_id' => $inv->id,
                'new_values' => ['invoice_number' => $invNumber, 'total' => $inv->total],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $inv->load(['customer', 'subscription', 'items']);
        });

        return response()->json([
            'ok' => true,
            'message' => "Invoice {$invoice->invoice_number} berhasil diterbitkan.",
            'item' => $this->formatInvoice($invoice),
        ], 201);
    }

    public function storeManual(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'string', 'exists:customers,code'],
            'description' => ['required', 'string', 'max:160'],
            'total' => ['required', 'integer', 'min:1000'],
            'due_date' => ['required', 'date'],
        ]);

        $invoice = DB::transaction(function () use ($validated, $request) {
            $customer = Customer::query()->where('code', $validated['customer_id'])->firstOrFail();
            $dueDate = Carbon::parse($validated['due_date']);
            $monthNum = $dueDate->month;
            $yearNum = $dueDate->year;
            $monthName = self::MONTH_NAMES[$monthNum] ?? $dueDate->format('F');

            $seq = str_pad((string) (Invoice::withTrashed()->where('invoice_type', 'manual')->count() + 1), 3, '0', STR_PAD_LEFT);
            $invNumber = 'INV-MAN-' . $dueDate->format('Ym') . '-' . $seq;

            $inv = Invoice::query()->create([
                'invoice_number' => $invNumber,
                'customer_id' => $customer->id,
                'invoice_type' => 'manual',
                'package_name' => $validated['description'],
                'period_label' => "{$monthName} {$yearNum}",
                'month' => $monthNum,
                'year' => $yearNum,
                'issued_at' => now()->format('Y-m-d'),
                'due_date' => $dueDate->format('Y-m-d'),
                'subtotal' => $validated['total'],
                'discount' => 0,
                'total' => $validated['total'],
                'status' => 'Belum Dibayar',
                'created_by' => Auth::id(),
            ]);

            InvoiceItem::query()->create([
                'invoice_id' => $inv->id,
                'description' => $validated['description'],
                'qty' => 1,
                'unit_price' => $validated['total'],
                'line_total' => $validated['total'],
            ]);

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'billing_manual',
                'action' => 'created',
                'auditable_type' => Invoice::class,
                'auditable_id' => $inv->id,
                'new_values' => ['invoice_number' => $invNumber, 'total' => $inv->total],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $inv->load(['customer', 'subscription', 'items']);
        });

        return response()->json([
            'ok' => true,
            'message' => "Invoice manual {$invoice->invoice_number} berhasil ditambahkan.",
            'item' => $this->formatInvoice($invoice),
        ], 201);
    }

    public function generatePeriod(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2024', 'max:2035'],
        ]);

        $month = (int) $validated['month'];
        $year = (int) $validated['year'];
        $monthName = self::MONTH_NAMES[$month];
        $periodName = "{$monthName} {$year}";

        $result = DB::transaction(function () use ($month, $year, $periodName, $request) {
            $period = InvoicePeriod::query()->firstOrCreate(
                ['month' => $month, 'year' => $year],
                [
                    'code' => sprintf('PER-%04d-%02d', $year, $month),
                    'name' => $periodName,
                    'period_date' => sprintf('%04d-%02d-01', $year, $month),
                    'generated_by' => Auth::id(),
                ]
            );

            $subs = Subscription::query()
                ->with(['customer', 'package'])
                ->whereIn('status', ['Aktif', 'Suspend'])
                ->get();

            $createdCount = 0;
            $prefix = Setting::getValue('invoice_prefix', 'INV-');
            $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

            foreach ($subs as $sub) {
                $exists = Invoice::query()
                    ->where('subscription_id', $sub->id)
                    ->where('month', $month)
                    ->where('year', $year)
                    ->where('invoice_type', 'recurring')
                    ->exists();

                if ($exists) {
                    continue;
                }

                // Jatuh tempo mengikuti tanggal pemasangan awal (prabayar)
                $dueDay = min(max(1, (int) $sub->billing_day), $daysInMonth);
                $dueDate = sprintf('%04d-%02d-%02d', $year, $month, $dueDay);
                $seq = str_pad((string) (Invoice::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
                $invNumber = $prefix . sprintf('%04d%02d', $year, $month) . '-' . $seq;

                $inv = Invoice::query()->create([
                    'invoice_number' => $invNumber,
                    'invoice_period_id' => $period->id,
                    'customer_id' => $sub->customer_id,
                    'subscription_id' => $sub->id,
                    'invoice_type' => 'recurring',
                    'package_name' => $sub->package?->name ?? 'Langganan Internet',
                    'period_label' => $periodName,
                    'month' => $month,
                    'year' => $year,
                    'issued_at' => now()->format('Y-m-d'),
                    'due_date' => $dueDate,
                    'subtotal' => $sub->price,
                    'discount' => 0,
                    'total' => $sub->price,
                    'status' => 'Belum Dibayar',
                    'created_by' => Auth::id(),
                ]);

                InvoiceItem::query()->create([
                    'invoice_id' => $inv->id,
                    'description' => 'Langganan ' . ($sub->package?->name ?? 'Internet') . " ({$periodName})",
                    'qty' => 1,
                    'unit_price' => $sub->price,
                    'line_total' => $sub->price,
                ]);

                $createdCount++;
            }

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'billing',
                'action' => 'period_generated',
                'auditable_type' => InvoicePeriod::class,
                'auditable_id' => $period->id,
                'new_values' => ['period' => $periodName, 'invoices_created' => $createdCount],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return ['period' => $period, 'created' => $createdCount];
        });

        return response()->json([
            'ok' => true,
            'message' => "Periode {$periodName} diproses ({$result['created']} tagihan prabayar baru diterbitkan).",
        ]);
    }

    public function markPaid(Request $request, string $invoiceNumber): JsonResponse
    {
        $invoice = Invoice::query()->where('invoice_number', $invoiceNumber)->firstOrFail();

        if ($invoice->status === 'Lunas') {
            return response()->json(['ok' => true, 'status' => 'Lunas', 'message' => "{$invoiceNumber} sudah Lunas."]);
        }

        $user = Auth::user();
        $isVerifier = $user->hasPermission('payments.verify');
        $targetInvoiceStatus = $isVerifier ? 'Lunas' : 'Menunggu Verifikasi';
        $targetPaymentStatus = $isVerifier ? 'Terverifikasi' : 'Menunggu Verifikasi';

        DB::transaction(function () use ($invoice, $user, $isVerifier, $targetInvoiceStatus, $targetPaymentStatus, $request) {
            $invoice->update(['status' => $targetInvoiceStatus]);

            Payment::query()->create([
                'code' => 'PAY-' . now()->format('Y') . '-' . strtoupper(Str::random(5)),
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'collected_by' => $user->id,
                'verified_by' => $isVerifier ? $user->id : null,
                'paid_at' => now(),
                'method' => $request->input('method', 'Tunai'),
                'amount' => $invoice->total,
                'reference' => $request->input('reference', 'BAYAR-' . now()->format('His')),
                'status' => $targetPaymentStatus,
                'verified_at' => $isVerifier ? now() : null,
                'notes' => $isVerifier
                    ? 'Pelunasan langsung diverifikasi oleh Admin.'
                    : 'Pembayaran dicatat dan menunggu verifikasi Admin.',
            ]);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'module' => 'billing',
                'action' => $isVerifier ? 'paid_verified' : 'payment_recorded',
                'auditable_type' => Invoice::class,
                'auditable_id' => $invoice->id,
                'new_values' => ['status' => $targetInvoiceStatus],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'status' => $targetInvoiceStatus,
            'message' => $isVerifier
                ? "{$invoiceNumber} ditandai Lunas dan terverifikasi."
                : "{$invoiceNumber} dicatat dan menunggu verifikasi Admin.",
        ]);
    }

    public function updatePeriod(Request $request, string $code): JsonResponse
    {
        $period = InvoicePeriod::query()->where('code', $code)->firstOrFail();
        $validated = $request->validate(['name' => ['required', 'string', 'max:64']]);
        $period->update(['name' => $validated['name']]);

        return response()->json([
            'ok' => true,
            'message' => 'Nama periode berhasil diperbarui.',
            'name' => $period->name,
        ]);
    }

    public function destroyPeriod(string $code): JsonResponse
    {
        $period = InvoicePeriod::query()->where('code', $code)->firstOrFail();
        if ($period->invoices()->exists()) {
            return response()->json([
                'message' => 'Periode tidak dapat dihapus karena masih memiliki data invoice.',
            ], 422);
        }

        $name = $period->name;
        $period->delete();

        return response()->json([
            'ok' => true,
            'message' => "Periode {$name} berhasil dihapus.",
        ]);
    }

    public function destroy(string $invoiceNumber): JsonResponse
    {
        $invoice = Invoice::query()->where('invoice_number', $invoiceNumber)->firstOrFail();
        if ($invoice->payments()->exists()) {
            return response()->json([
                'message' => 'Invoice yang sudah memiliki riwayat pembayaran tidak dapat dihapus.',
            ], 422);
        }

        $invoice->delete();

        return response()->json([
            'ok' => true,
            'message' => "Invoice {$invoiceNumber} berhasil dihapus.",
        ]);
    }

    private function formatInvoice(Invoice $inv): array
    {
        return [
            'invoice_number' => $inv->invoice_number,
            'customer_id' => $inv->customer?->code ?? '-',
            'customer_name' => $inv->customer?->name ?? '-',
            'customer_address' => $inv->customer?->address ?? '-',
            'customer_phone' => $inv->customer?->phone ?? '-',
            'subscription_id' => $inv->subscription?->code ?? '-',
            'package_name' => $inv->package_name,
            'period' => $inv->period_label,
            'month' => self::MONTH_NAMES[$inv->month] ?? (string) $inv->month,
            'year' => (string) $inv->year,
            'issued_at' => $inv->issued_at->format('Y-m-d'),
            'due_date' => $inv->due_date->format('Y-m-d'),
            'subtotal' => $inv->subtotal,
            'discount' => $inv->discount,
            'total' => $inv->total,
            'status' => $inv->status,
            'items' => $inv->items->map(fn (InvoiceItem $item) => [
                'description' => $item->description,
                'qty' => $item->qty,
                'unit_price' => $item->unit_price,
            ])->values()->all(),
        ];
    }
}
