<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        $payments = Payment::query()
            ->with(['invoice', 'customer', 'collector'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Payment $p) => $this->formatPayment($p))
            ->values()
            ->all();

        $invoices = Invoice::query()
            ->whereNotIn('status', ['Lunas', 'Dibatalkan'])
            ->with('customer')
            ->orderBy('due_date')
            ->get()
            ->map(fn (Invoice $i) => [
                'invoice_number' => $i->invoice_number,
                'customer_id' => $i->customer?->code ?? '-',
                'customer_name' => $i->customer?->name ?? '-',
                'total' => $i->total,
            ])
            ->values()
            ->all();

        return view('payments.index', [
            'payments' => $payments,
            'invoices' => $invoices,
            'canVerify' => Auth::user()?->hasPermission('payments.verify') ?? false,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_number' => ['required', 'string', 'exists:invoices,invoice_number'],
            'method' => ['required', 'in:Tunai,Transfer Bank,E-Wallet,QRIS'],
            'amount' => ['required', 'integer', 'min:1000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = DB::transaction(function () use ($validated, $request) {
            $invoice = Invoice::query()->where('invoice_number', $validated['invoice_number'])->firstOrFail();
            $code = 'PAY-' . now()->format('Y') . '-' . strtoupper(Str::random(5));

            $payment = Payment::query()->create([
                'code' => $code,
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'collected_by' => Auth::id(),
                'paid_at' => now(),
                'method' => $validated['method'],
                'amount' => $validated['amount'],
                'reference' => 'TRX-' . strtoupper(Str::random(6)),
                'status' => 'Menunggu Verifikasi',
                'notes' => $validated['notes'] ?? 'Pembayaran dicatat oleh petugas.',
            ]);

            $invoice->update(['status' => 'Menunggu Verifikasi']);

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'payments',
                'action' => 'created',
                'auditable_type' => Payment::class,
                'auditable_id' => $payment->id,
                'new_values' => ['code' => $payment->code, 'invoice' => $invoice->invoice_number, 'amount' => $payment->amount],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $payment->load(['invoice', 'customer', 'collector']);
        });

        return response()->json([
            'ok' => true,
            'message' => "{$payment->code} dicatat dan menunggu verifikasi Admin.",
            'item' => $this->formatPayment($payment),
        ], 201);
    }

    public function verify(Request $request, string $code): JsonResponse
    {
        $payment = Payment::query()->with('invoice')->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'status' => ['required', 'in:Terverifikasi,Ditolak'],
        ]);

        DB::transaction(function () use ($payment, $validated, $request) {
            $isApproved = $validated['status'] === 'Terverifikasi';

            $payment->update([
                'status' => $validated['status'],
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            if ($payment->invoice) {
                $payment->invoice->update([
                    'status' => $isApproved ? 'Lunas' : 'Belum Dibayar',
                ]);
            }

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'payments',
                'action' => $isApproved ? 'verified' : 'rejected',
                'auditable_type' => Payment::class,
                'auditable_id' => $payment->id,
                'new_values' => ['status' => $validated['status']],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "{$payment->code} diubah menjadi {$validated['status']}.",
            'status' => $validated['status'],
        ]);
    }

    private function formatPayment(Payment $p): array
    {
        return [
            'id' => $p->code,
            'invoice_number' => $p->invoice?->invoice_number ?? '-',
            'customer_id' => $p->customer?->code ?? '-',
            'customer_name' => $p->customer?->name ?? '-',
            'paid_at' => $p->paid_at->format('Y-m-d H:i'),
            'method' => $p->method,
            'amount' => $p->amount,
            'reference' => $p->reference ?? '-',
            'collected_by' => $p->collector?->name ?? 'Sistem',
            'status' => $p->status,
            'notes' => $p->notes ?? '-',
        ];
    }
}
