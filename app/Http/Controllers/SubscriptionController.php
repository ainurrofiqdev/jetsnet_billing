<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\MikrotikActionLog;
use App\Models\MikrotikRouter;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(): View
    {
        $subscriptions = Subscription::query()
            ->with(['customer', 'package', 'router'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Subscription $s) => $this->formatSubscription($s))
            ->values()
            ->all();

        $customers = Customer::query()
            ->orderBy('name')
            ->get(['code', 'name'])
            ->map(fn (Customer $c) => ['id' => $c->code, 'name' => $c->name])
            ->values()
            ->all();

        $packages = Package::query()
            ->where('status', 'Aktif')
            ->orderBy('price')
            ->get(['code', 'name', 'price'])
            ->map(fn (Package $p) => ['id' => $p->code, 'name' => $p->name, 'price' => $p->price])
            ->values()
            ->all();

        $routers = MikrotikRouter::query()
            ->orderBy('name')
            ->get(['code', 'name'])
            ->map(fn (MikrotikRouter $r) => ['id' => $r->code, 'name' => $r->name])
            ->values()
            ->all();

        return view('subscriptions.index', [
            'subscriptions' => $subscriptions,
            'customers' => $customers,
            'packages' => $packages,
            'routers' => $routers,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'string', 'exists:customers,code'],
            'package_id' => ['required', 'string', 'exists:packages,code'],
            'router_id' => ['nullable', 'string'],
            'location_label' => ['required', 'string', 'max:180'],
            'pppoe_username' => ['nullable', 'string', 'max:120', 'unique:subscriptions,pppoe_username'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date'],
            'price' => ['nullable', 'integer', 'min:1000'],
        ]);

        $sub = DB::transaction(function () use ($validated, $request) {
            $customer = Customer::query()->where('code', $validated['customer_id'])->firstOrFail();
            $package = Package::query()->where('code', $validated['package_id'])->firstOrFail();
            $router = ! empty($validated['router_id'])
                ? MikrotikRouter::query()->where('code', $validated['router_id'])->orWhere('name', $validated['router_id'])->first()
                : null;

            $startDate = Carbon::parse($validated['start_date']);
            $endDate = ! empty($validated['end_date']) ? Carbon::parse($validated['end_date']) : $startDate->copy()->addMonth();
            $code = 'SUB-' . now()->format('Y') . '-' . str_pad((string) (Subscription::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);
            $pppoe = ! empty($validated['pppoe_username'])
                ? $validated['pppoe_username']
                : strtolower(str_replace(' ', '.', $customer->name)) . '.' . strtolower($code) . '@jetsnet';

            $sub = Subscription::query()->create([
                'code' => $code,
                'customer_id' => $customer->id,
                'package_id' => $package->id,
                'mikrotik_router_id' => $router?->id,
                'location_label' => $validated['location_label'],
                'pppoe_username' => $pppoe,
                'pppoe_password_encrypted' => 'jetsnet1234',
                'price' => $validated['price'] ?: $package->price,
                'billing_day' => $startDate->day,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'status' => 'Aktif',
                'secret_disabled' => false,
            ]);

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'changed_by' => Auth::id(),
                'change_type' => 'created',
                'new_package_id' => $package->id,
                'new_router_id' => $router?->id,
                'new_price' => $sub->price,
                'new_status' => 'Aktif',
                'reason' => 'Penambahan layanan baru',
                'effective_at' => now(),
            ]);

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'subscriptions',
                'action' => 'created',
                'auditable_type' => Subscription::class,
                'auditable_id' => $sub->id,
                'new_values' => ['code' => $sub->code, 'customer' => $customer->name, 'package' => $package->name],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $sub->load(['customer', 'package', 'router']);
        });

        return response()->json([
            'ok' => true,
            'message' => "Langganan {$sub->code} untuk {$sub->customer->name} berhasil dibuat.",
            'item' => $this->formatSubscription($sub),
        ], 201);
    }

    public function changePackage(Request $request, string $code): JsonResponse
    {
        $sub = Subscription::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        $validated = $request->validate([
            'package_id' => ['required', 'string', 'exists:packages,code'],
        ]);

        $newPkg = Package::query()->where('code', $validated['package_id'])->firstOrFail();

        DB::transaction(function () use ($sub, $newPkg) {
            $oldPkgId = $sub->package_id;
            $oldPrice = $sub->price;

            $sub->update([
                'package_id' => $newPkg->id,
                'price' => $newPkg->price,
            ]);

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'changed_by' => Auth::id(),
                'change_type' => 'package_changed',
                'old_package_id' => $oldPkgId,
                'new_package_id' => $newPkg->id,
                'old_price' => $oldPrice,
                'new_price' => $newPkg->price,
                'reason' => 'Perubahan paket internet oleh pengguna internal',
                'effective_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "Paket {$sub->code} diubah menjadi {$newPkg->name}.",
            'item' => $this->formatSubscription($sub->fresh(['customer', 'package', 'router'])),
        ]);
    }

    public function renew(Request $request, string $code): JsonResponse
    {
        $sub = Subscription::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();
        $validated = $request->validate([
            'end_date' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($sub, $validated) {
            $oldStatus = $sub->status;
            $sub->update([
                'end_date' => $validated['end_date'],
                'status' => 'Aktif',
                'secret_disabled' => false,
                'suspended_at' => null,
            ]);

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'changed_by' => Auth::id(),
                'change_type' => 'reactivated',
                'old_status' => $oldStatus,
                'new_status' => 'Aktif',
                'reason' => "Perpanjangan masa aktif s.d. {$validated['end_date']}",
                'effective_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "Masa aktif {$sub->code} diperpanjang s.d. {$validated['end_date']}.",
            'item' => $this->formatSubscription($sub->fresh(['customer', 'package', 'router'])),
        ]);
    }

    public function suspend(string $code): JsonResponse
    {
        $sub = Subscription::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        DB::transaction(function () use ($sub) {
            $oldStatus = $sub->status;
            $sub->update([
                'status' => 'Suspend',
                'secret_disabled' => true,
                'suspended_at' => now(),
            ]);

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'changed_by' => Auth::id(),
                'change_type' => 'suspended',
                'old_status' => $oldStatus,
                'new_status' => 'Suspend',
                'reason' => 'Suspend layanan (disable_secret)',
                'effective_at' => now(),
            ]);

            MikrotikActionLog::query()->create([
                'mikrotik_router_id' => $sub->mikrotik_router_id,
                'subscription_id' => $sub->id,
                'actor_id' => Auth::id(),
                'action' => 'disable_secret',
                'target_username' => $sub->pppoe_username,
                'status' => 'pending_retry',
                'response_message' => 'Status Suspend tersimpan di DB.',
                'executed_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "{$sub->code} diubah menjadi status Suspend.",
            'item' => $this->formatSubscription($sub->fresh(['customer', 'package', 'router'])),
        ]);
    }

    public function reactivate(string $code): JsonResponse
    {
        $sub = Subscription::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        DB::transaction(function () use ($sub) {
            $oldStatus = $sub->status;
            $sub->update([
                'status' => 'Aktif',
                'secret_disabled' => false,
                'suspended_at' => null,
            ]);

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'changed_by' => Auth::id(),
                'change_type' => 'reactivated',
                'old_status' => $oldStatus,
                'new_status' => 'Aktif',
                'reason' => 'Aktivasi kembali layanan (enable_secret)',
                'effective_at' => now(),
            ]);

            MikrotikActionLog::query()->create([
                'mikrotik_router_id' => $sub->mikrotik_router_id,
                'subscription_id' => $sub->id,
                'actor_id' => Auth::id(),
                'action' => 'enable_secret',
                'target_username' => $sub->pppoe_username,
                'status' => 'pending_retry',
                'response_message' => 'Status Aktif tersimpan di DB.',
                'executed_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "{$sub->code} diaktifkan kembali.",
            'item' => $this->formatSubscription($sub->fresh(['customer', 'package', 'router'])),
        ]);
    }

    private function formatSubscription(Subscription $s): array
    {
        return [
            'id' => $s->code,
            'customer_id' => $s->customer?->code ?? '-',
            'customer_name' => $s->customer?->name ?? '-',
            'location_label' => $s->location_label ?? ($s->customer?->install_address ?? '-'),
            'package_id' => $s->package?->code ?? '',
            'package_name' => $s->package?->name ?? '-',
            'pppoe_username' => $s->pppoe_username,
            'router_name' => $s->router?->name ?? '-',
            'start_date' => $s->start_date?->format('Y-m-d') ?? '-',
            'end_date' => $s->end_date?->format('Y-m-d') ?? '-',
            'price' => $s->price,
            'status' => $s->status,
        ];
    }
}
