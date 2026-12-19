<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CollectionTask;
use App\Models\CollectionTaskLog;
use App\Models\CollectorProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CollectorController extends Controller
{
    public function index(): View
    {
        $collectors = CollectorProfile::query()
            ->with('user')
            ->orderBy('code')
            ->get()
            ->map(function (CollectorProfile $cp) {
                $collected = Payment::query()
                    ->where('collected_by', $cp->user_id)
                    ->where('status', 'Terverifikasi')
                    ->whereMonth('paid_at', now()->month)
                    ->sum('amount');

                $custCount = CollectionTask::query()
                    ->where('collector_user_id', $cp->user_id)
                    ->distinct('customer_id')
                    ->count('customer_id');

                return [
                    'id' => $cp->code,
                    'name' => $cp->user?->name ?? '-',
                    'phone' => $cp->user?->phone ?? '-',
                    'area' => $cp->area,
                    'customer_count' => $custCount,
                    'collected_month' => (int) $collected,
                    'status' => $cp->is_active ? 'Aktif' : 'Nonaktif',
                ];
            })
            ->values()
            ->all();

        $tasks = CollectionTask::query()
            ->with(['invoice', 'customer', 'collector', 'logs' => fn ($q) => $q->orderByDesc('logged_at')])
            ->orderByDesc('id')
            ->get()
            ->map(fn (CollectionTask $t) => $this->formatTask($t))
            ->values()
            ->all();

        $invoices = Invoice::query()
            ->whereIn('status', ['Belum Dibayar', 'Terlambat'])
            ->with('customer')
            ->orderBy('due_date')
            ->get()
            ->map(fn (Invoice $i) => [
                'invoice_number' => $i->invoice_number,
                'customer_name' => $i->customer?->name ?? '-',
                'customer_address' => $i->customer?->address ?? '-',
                'due_date' => $i->due_date->format('Y-m-d'),
                'total' => $i->total,
            ])
            ->values()
            ->all();

        $customers = Customer::query()
            ->orderBy('name')
            ->get(['code', 'name'])
            ->map(fn (Customer $c) => ['id' => $c->code, 'name' => $c->name])
            ->values()
            ->all();

        return view('collectors.index', [
            'collectors' => $collectors,
            'tasks' => $tasks,
            'invoices' => $invoices,
            'customers' => $customers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'area' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $profile = DB::transaction(function () use ($validated) {
            $slug = Str::slug($validated['name'], '.');
            $email = $slug . '.' . rand(10, 99) . '@jetsnet.id';

            $user = User::query()->create([
                'code' => 'USR-' . str_pad((string) (User::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT),
                'name' => $validated['name'],
                'username' => $slug . rand(10, 99),
                'email' => $email,
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
                'password' => 'password',
                'email_verified_at' => now(),
            ]);

            if ($role = Role::query()->where('slug', 'collector')->first()) {
                $user->roles()->sync([$role->id]);
            }

            $colCode = 'COL-' . str_pad((string) (CollectorProfile::query()->count() + 1), 2, '0', STR_PAD_LEFT);

            return CollectorProfile::query()->create([
                'user_id' => $user->id,
                'code' => $colCode,
                'area' => $validated['area'],
                'is_active' => $validated['status'] === 'Aktif',
            ])->load('user');
        });

        return response()->json([
            'ok' => true,
            'message' => "Collector {$profile->user->name} ({$profile->code}) berhasil ditambahkan.",
            'item' => [
                'id' => $profile->code,
                'name' => $profile->user->name,
                'phone' => $profile->user->phone ?? '-',
                'area' => $profile->area,
                'customer_count' => 0,
                'collected_month' => 0,
                'status' => $profile->is_active ? 'Aktif' : 'Nonaktif',
            ],
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $profile = CollectorProfile::query()->with('user')->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'area' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        DB::transaction(function () use ($profile, $validated) {
            $profile->user?->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
            ]);
            $profile->update([
                'area' => $validated['area'],
                'is_active' => $validated['status'] === 'Aktif',
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "Data collector {$validated['name']} berhasil diperbarui.",
            'item' => [
                'id' => $profile->code,
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? '-',
                'area' => $validated['area'],
                'status' => $validated['status'],
            ],
        ]);
    }

    public function storeTask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_number' => ['required', 'string', 'exists:invoices,invoice_number'],
            'collector_id' => ['required', 'string', 'exists:collector_profiles,code'],
        ]);

        $task = DB::transaction(function () use ($validated, $request) {
            $invoice = Invoice::query()->with('customer')->where('invoice_number', $validated['invoice_number'])->firstOrFail();
            $collector = CollectorProfile::query()->with('user')->where('code', $validated['collector_id'])->firstOrFail();
            $code = 'TASK-' . str_pad((string) (CollectionTask::query()->count() + 1), 3, '0', STR_PAD_LEFT);

            $task = CollectionTask::query()->create([
                'code' => $code,
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'collector_user_id' => $collector->user_id,
                'area' => $collector->area,
                'status' => 'Belum Dikunjungi',
                'visit_note' => 'Tugas penagihan baru dibuat.',
            ]);

            CollectionTaskLog::query()->create([
                'collection_task_id' => $task->id,
                'actor_id' => Auth::id(),
                'status' => 'Belum Dikunjungi',
                'note' => "Ditugaskan ke {$collector->user?->name}.",
                'logged_at' => now(),
            ]);

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'collectors',
                'action' => 'task_assigned',
                'auditable_type' => CollectionTask::class,
                'auditable_id' => $task->id,
                'new_values' => ['invoice' => $invoice->invoice_number, 'collector' => $collector->user?->name],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $task->load(['invoice', 'customer', 'collector', 'logs']);
        });

        return response()->json([
            'ok' => true,
            'message' => "Tugas penagihan {$task->invoice->invoice_number} ditugaskan ke {$task->collector?->name}.",
            'item' => $this->formatTask($task),
        ], 201);
    }

    public function updateTask(Request $request, string $code): JsonResponse
    {
        $task = CollectionTask::query()->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'status' => ['required', 'in:Belum Dikunjungi,Sudah Dikunjungi,Berhasil Ditagih,Gagal Ditagih,Janji Pembayaran'],
            'visit_note' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($task, $validated) {
            $task->update([
                'status' => $validated['status'],
                'visit_note' => $validated['visit_note'],
                'visited_at' => now(),
            ]);

            CollectionTaskLog::query()->create([
                'collection_task_id' => $task->id,
                'actor_id' => Auth::id(),
                'status' => $validated['status'],
                'note' => "[{$validated['status']}] {$validated['visit_note']}",
                'logged_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "Status tugas {$task->invoice?->invoice_number} diperbarui menjadi {$validated['status']}.",
            'item' => $this->formatTask($task->fresh(['invoice', 'customer', 'collector', 'logs'])),
        ]);
    }

    private function formatTask(CollectionTask $t): array
    {
        $colCode = CollectorProfile::query()->where('user_id', $t->collector_user_id)->value('code') ?? '';

        return [
            'id' => $t->code,
            'customer_name' => $t->customer?->name ?? '-',
            'invoice_number' => $t->invoice?->invoice_number ?? '-',
            'amount' => $t->invoice?->total ?? 0,
            'address' => $t->customer?->address ?? '-',
            'area' => $t->area,
            'due_date' => $t->invoice?->due_date?->format('Y-m-d') ?? '-',
            'status' => $t->status,
            'collector_id' => $colCode,
            'collector_name' => $t->collector?->name ?? '-',
            'visit_note' => $t->visit_note ?? '-',
            'history' => $t->logs->map(fn (CollectionTaskLog $log) => [
                'time' => $log->logged_at?->format('d M Y H:i') ?? '-',
                'note' => $log->note ?? '',
            ])->values()->all(),
        ];
    }
}
