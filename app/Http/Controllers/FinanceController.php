<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\MikrotikActionLog;
use App\Models\SubscriptionHistory;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceController extends Controller
{
    private const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function expenses(): View
    {
        $expenses = Expense::query()
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Expense $e) => $this->formatExpense($e))
            ->values()
            ->all();

        return view('billing.expenses', [
            'expenses' => $expenses,
            'defaultPic' => Auth::user()?->name ?? 'Admin',
        ]);
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:500'],
            'pic' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1000'],
        ]);

        $date = Carbon::parse($validated['date']);
        $code = 'EXP-' . $date->format('Y') . '-' . str_pad((string) (Expense::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

        $exp = Expense::query()->create([
            'code' => $code,
            'expense_date' => $date->format('Y-m-d'),
            'category' => $validated['category'],
            'description' => $validated['description'],
            'pic_user_id' => Auth::id(),
            'pic_name' => $validated['pic'],
            'amount' => $validated['amount'],
            'month_label' => self::MONTH_NAMES[$date->month] ?? $date->format('F'),
            'created_by' => Auth::id(),
        ]);

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'expenses',
            'action' => 'created',
            'auditable_type' => Expense::class,
            'auditable_id' => $exp->id,
            'new_values' => ['code' => $exp->code, 'amount' => $exp->amount],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Pengeluaran {$exp->code} berhasil dicatat.",
            'item' => $this->formatExpense($exp),
        ], 201);
    }

    public function updateExpense(Request $request, string $code): JsonResponse
    {
        $exp = Expense::query()->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:500'],
            'pic' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1000'],
        ]);

        $date = Carbon::parse($validated['date']);

        $exp->update([
            'expense_date' => $date->format('Y-m-d'),
            'category' => $validated['category'],
            'description' => $validated['description'],
            'pic_name' => $validated['pic'],
            'amount' => $validated['amount'],
            'month_label' => self::MONTH_NAMES[$date->month] ?? $date->format('F'),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Pengeluaran {$exp->code} berhasil diperbarui.",
            'item' => $this->formatExpense($exp->fresh()),
        ]);
    }

    public function destroyExpense(string $code): JsonResponse
    {
        $exp = Expense::query()->where('code', $code)->firstOrFail();
        $exp->delete();

        return response()->json([
            'ok' => true,
            'message' => "Pengeluaran {$code} berhasil dihapus.",
        ]);
    }

    public function arrears(): View
    {
        $arrears = Invoice::query()
            ->whereIn('status', ['Belum Dibayar', 'Terlambat'])
            ->with(['customer', 'subscription'])
            ->orderBy('due_date')
            ->get()
            ->map(fn (Invoice $inv) => [
                'invoice_number' => $inv->invoice_number,
                'customer_id' => $inv->customer?->code ?? '-',
                'customer_name' => $inv->customer?->name ?? '-',
                'customer_phone' => $inv->customer?->phone ?? '-',
                'subscription_id' => $inv->subscription?->code ?? '-',
                'period' => $inv->period_label,
                'due_date' => $inv->due_date->format('Y-m-d'),
                'total' => $inv->total,
                'status' => $inv->status,
            ])
            ->values()
            ->all();

        return view('billing.arrears', [
            'arrears' => $arrears,
        ]);
    }

    public function isolirArrear(Request $request, string $invoiceNumber): JsonResponse
    {
        $invoice = Invoice::query()->with(['customer', 'subscription'])->where('invoice_number', $invoiceNumber)->firstOrFail();
        $sub = $invoice->subscription;

        if (! $sub) {
            return response()->json(['message' => 'Invoice ini tidak terhubung ke layanan PPPoE langganan.'], 422);
        }

        DB::transaction(function () use ($sub, $invoice, $request) {
            $oldStatus = $sub->status;
            $sub->update([
                'status' => 'Suspend',
                'secret_disabled' => true,
                'suspended_at' => now(),
            ]);

            $invoice->customer?->update(['status' => 'Isolir']);

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'changed_by' => Auth::id(),
                'change_type' => 'suspended',
                'old_status' => $oldStatus,
                'new_status' => 'Suspend',
                'reason' => "Disable secret karena tunggakan {$invoice->invoice_number}",
                'effective_at' => now(),
            ]);

            MikrotikActionLog::query()->create([
                'mikrotik_router_id' => $sub->mikrotik_router_id,
                'subscription_id' => $sub->id,
                'actor_id' => Auth::id(),
                'action' => 'disable_secret',
                'target_username' => $sub->pppoe_username,
                'status' => 'pending_retry',
                'response_message' => "Disable secret dicatat untuk tunggakan {$invoice->invoice_number}.",
                'executed_at' => now(),
            ]);

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'arrears',
                'action' => 'disable_secret',
                'auditable_type' => Invoice::class,
                'auditable_id' => $invoice->id,
                'new_values' => ['subscription' => $sub->code, 'pppoe' => $sub->pppoe_username],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "PPPoE secret {$sub->pppoe_username} dinonaktifkan (disable secret).",
        ]);
    }

    private function formatExpense(Expense $e): array
    {
        return [
            'id' => $e->code,
            'date' => $e->expense_date->format('Y-m-d'),
            'category' => $e->category,
            'description' => $e->description,
            'pic' => $e->pic_name,
            'amount' => $e->amount,
            'month' => $e->month_label,
        ];
    }
}
