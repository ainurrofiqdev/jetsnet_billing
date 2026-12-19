<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $customer = Customer::query()
            ->where('user_id', $user->id)
            ->with([
                'subscriptions.package',
                'subscriptions.router',
                'invoices' => fn ($q) => $q->orderByDesc('issued_at')->with('items'),
                'payments' => fn ($q) => $q->orderByDesc('paid_at')->with('invoice'),
                'tickets' => fn ($q) => $q->orderByDesc('reported_at')->with('logs'),
            ])
            ->first();

        $settings = Setting::query()->pluck('value', 'key')->all();

        $unpaidTotal = $customer
            ? $customer->invoices->whereIn('status', ['Belum Dibayar', 'Terlambat'])->sum('total')
            : 0;

        $pendingCount = $customer
            ? $customer->invoices->where('status', 'Menunggu Verifikasi')->count()
            : 0;

        return view('portal.index', [
            'user' => $user,
            'customer' => $customer,
            'settings' => $settings,
            'unpaidTotal' => $unpaidTotal,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function submitPayment(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $customer = Customer::query()->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'invoice_id' => ['required', 'integer'],
            'method' => ['required', 'in:Transfer Bank,QRIS,E-Wallet'],
            'amount' => ['required', 'integer', 'min:1000'],
            'reference' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'invoice_id.required' => 'Pilih invoice yang akan dibayar.',
            'reference.required' => 'Nomor referensi / berita transfer wajib diisi.',
        ]);

        $invoice = Invoice::query()
            ->where('id', $validated['invoice_id'])
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        if ($invoice->status === 'Lunas') {
            return back()->with('error', 'Invoice ini sudah berstatus Lunas.');
        }

        DB::transaction(function () use ($validated, $invoice, $customer, $user, $request) {
            $code = 'PAY-' . now()->format('Y') . '-' . strtoupper(Str::random(5));

            $payment = Payment::query()->create([
                'code' => $code,
                'invoice_id' => $invoice->id,
                'customer_id' => $customer->id,
                'collected_by' => $user->id,
                'paid_at' => now(),
                'method' => $validated['method'],
                'amount' => $validated['amount'],
                'reference' => $validated['reference'],
                'status' => 'Menunggu Verifikasi',
                'notes' => $validated['notes'] ?? 'Konfirmasi pembayaran dikirim melalui Portal Pelanggan.',
            ]);

            $invoice->update(['status' => 'Menunggu Verifikasi']);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'module' => 'portal_payments',
                'action' => 'submitted',
                'auditable_type' => Payment::class,
                'auditable_id' => $payment->id,
                'new_values' => [
                    'invoice_number' => $invoice->invoice_number,
                    'amount' => $payment->amount,
                    'method' => $payment->method,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', "Konfirmasi pembayaran untuk {$invoice->invoice_number} terkirim dan menunggu verifikasi Admin.");
    }

    public function submitTicket(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $customer = Customer::query()->where('user_id', $user->id)->firstOrFail();

        $validated = $request->validate([
            'subscription_id' => ['nullable', 'integer'],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'category.required' => 'Kategori gangguan wajib dipilih.',
            'description.required' => 'Jelaskan keluhan koneksi Anda.',
            'description.min' => 'Deskripsi keluhan minimal 10 karakter.',
        ]);

        $subscriptionId = null;
        if (! empty($validated['subscription_id'])) {
            $sub = $customer->subscriptions()->where('id', $validated['subscription_id'])->first();
            $subscriptionId = $sub?->id;
        }

        $ticket = DB::transaction(function () use ($validated, $customer, $subscriptionId, $user, $request) {
            $code = 'TKT-' . now()->format('Y') . '-' . str_pad((string) (Ticket::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

            $ticket = Ticket::query()->create([
                'code' => $code,
                'customer_id' => $customer->id,
                'subscription_id' => $subscriptionId,
                'created_by' => $user->id,
                'category' => $validated['category'],
                'description' => $validated['description'],
                'priority' => 'Sedang',
                'status' => 'Baru',
                'reported_at' => now(),
            ]);

            TicketLog::query()->create([
                'ticket_id' => $ticket->id,
                'actor_id' => $user->id,
                'action' => 'create',
                'note' => 'Laporan gangguan dikirim oleh pelanggan melalui Portal Pelanggan.',
                'logged_at' => now(),
            ]);

            AuditLog::query()->create([
                'user_id' => $user->id,
                'module' => 'portal_tickets',
                'action' => 'created',
                'auditable_type' => Ticket::class,
                'auditable_id' => $ticket->id,
                'new_values' => ['code' => $ticket->code, 'category' => $ticket->category],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $ticket;
        });

        return back()->with('success', "Tiket gangguan {$ticket->code} berhasil dibuat. Tim kami akan segera menindaklanjuti.");
    }
}
