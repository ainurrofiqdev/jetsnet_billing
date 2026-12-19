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
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function index(Request $request, string $tab = 'semua'): View
    {
        $tabMeta = match ($tab) {
            'aktif' => ['title' => 'Pelanggan Aktif', 'status' => 'Aktif'],
            'isolir' => ['title' => 'Pelanggan Isolir', 'status' => 'Isolir'],
            'nonaktif' => ['title' => 'Pelanggan Nonaktif', 'status' => 'Nonaktif'],
            default => ['title' => 'Semua Pelanggan', 'status' => ''],
        };

        $customers = Customer::query()
            ->with(['subscriptions' => fn ($q) => $q->with('router')->orderBy('id')])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Customer $c) => $this->formatCustomer($c))
            ->values()
            ->all();

        $routers = MikrotikRouter::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'location'])
            ->map(fn (MikrotikRouter $r) => [
                'id' => $r->code,
                'name' => $r->name,
                'location' => $r->location ?? '-',
            ])
            ->values()
            ->all();

        $packages = Package::query()
            ->where('status', 'Aktif')
            ->orderBy('price')
            ->get(['code', 'name', 'price'])
            ->map(fn (Package $p) => ['id' => $p->code, 'name' => $p->name, 'price' => $p->price])
            ->values()
            ->all();

        return view('customers.index', [
            'customers' => $customers,
            'routers' => $routers,
            'packages' => $packages,
            'initialSearch' => (string) $request->query('q', ''),
            'activeTab' => $tab,
            'pageTitle' => $tabMeta['title'],
            'initialStatus' => $tabMeta['status'],
        ]);
    }

    public function show(string $id): View
    {
        $customerModel = Customer::query()
            ->where('code', $id)
            ->orWhere('id', $id)
            ->with([
                'subscriptions.package',
                'subscriptions.router',
                'invoices' => fn ($q) => $q->with('subscription')->orderByDesc('issued_at'),
                'payments' => fn ($q) => $q->with('invoice')->orderByDesc('paid_at'),
            ])
            ->firstOrFail();

        $customer = $this->formatCustomer($customerModel);

        $subscriptions = $customerModel->subscriptions->map(fn (Subscription $s) => [
            'id' => $s->code,
            'location_label' => $s->location_label ?? '-',
            'package_name' => $s->package?->name ?? '-',
            'pppoe_username' => $s->pppoe_username,
            'router_name' => $s->router?->name ?? '-',
            'start_date' => $s->start_date?->format('Y-m-d') ?? '-',
            'end_date' => $s->end_date?->format('Y-m-d') ?? '-',
            'price' => $s->price,
            'status' => $s->status,
        ])->values()->all();

        $invoices = $customerModel->invoices->map(fn ($inv) => [
            'invoice_number' => $inv->invoice_number,
            'subscription_id' => $inv->subscription?->code ?? '-',
            'period' => $inv->period_label,
            'issued_at' => $inv->issued_at->format('Y-m-d'),
            'due_date' => $inv->due_date->format('Y-m-d'),
            'total' => $inv->total,
            'status' => $inv->status,
        ])->values()->all();

        $payments = $customerModel->payments->map(fn ($pay) => [
            'id' => $pay->code,
            'invoice_number' => $pay->invoice?->invoice_number ?? '-',
            'paid_at' => $pay->paid_at->format('d M Y H:i'),
            'method' => $pay->method,
            'amount' => $pay->amount,
            'status' => $pay->status,
        ])->values()->all();

        $activities = AuditLog::query()
            ->where('auditable_type', Customer::class)
            ->where('auditable_id', $customerModel->id)
            ->with('user')
            ->latest('created_at')
            ->limit(15)
            ->get()
            ->map(fn (AuditLog $log) => [
                'time' => $log->created_at?->format('d M Y H:i') ?? '-',
                'actor' => $log->user?->name ?? 'Sistem',
                'title' => strtoupper($log->module . ' • ' . $log->action),
                'detail' => json_encode($log->new_values ?: $log->old_values ?: [], JSON_UNESCAPED_UNICODE),
            ])
            ->values()
            ->all();

        return view('customers.show', [
            'customer' => $customer,
            'subscriptions' => $subscriptions,
            'invoices' => $invoices,
            'payments' => $payments,
            'activities' => $activities,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:150'],
            'nik' => ['nullable', 'string', 'max:32'],
            'type' => ['required', 'in:Individu,Bisnis'],
            'router_name' => ['nullable', 'string', 'max:120'],
            'pppoe_username' => ['nullable', 'string', 'max:120', 'unique:subscriptions,pppoe_username'],
            'package_id' => ['nullable', 'string'],
            'address' => ['required', 'string'],
            'install_address' => ['nullable', 'string'],
            'coordinates' => ['nullable', 'string', 'max:80'],
            'fat_code' => ['nullable', 'string', 'max:64'],
            'joined_at' => ['nullable', 'date'],
            'status' => ['required', 'in:Aktif,Isolir,Nonaktif'],
        ]);

        $customer = DB::transaction(function () use ($validated, $request) {
            $nextNumber = Customer::withTrashed()->count() + 1;
            $code = 'CUST-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $joined = $validated['joined_at'] ?? now()->format('Y-m-d');

            $customer = Customer::query()->create([
                'code' => $code,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'nik' => $validated['nik'] ?? null,
                'type' => $validated['type'],
                'address' => $validated['address'],
                'install_address' => $validated['install_address'] ?? $validated['address'],
                'coordinates' => $validated['coordinates'] ?? null,
                'fat_code' => $validated['fat_code'] ?? null,
                'status' => $validated['status'],
                'joined_at' => $joined,
            ]);

            if (! empty($validated['pppoe_username'])) {
                $pkg = ! empty($validated['package_id'])
                    ? Package::query()->where('code', $validated['package_id'])->first()
                    : Package::query()->where('status', 'Aktif')->orderBy('price')->first();

                if ($pkg) {
                    $router = ! empty($validated['router_name'])
                        ? MikrotikRouter::query()->where('name', $validated['router_name'])->first()
                        : null;
                    $start = Carbon::parse($joined);
                    $subCode = 'SUB-' . now()->format('Y') . '-' . str_pad((string) (Subscription::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

                    $sub = Subscription::query()->create([
                        'code' => $subCode,
                        'customer_id' => $customer->id,
                        'package_id' => $pkg->id,
                        'mikrotik_router_id' => $router?->id,
                        'location_label' => $customer->install_address,
                        'pppoe_username' => $validated['pppoe_username'],
                        'pppoe_password_encrypted' => 'jetsnet1234',
                        'price' => $pkg->price,
                        'billing_day' => $start->day,
                        'start_date' => $start->format('Y-m-d'),
                        'end_date' => $start->copy()->addMonth()->format('Y-m-d'),
                        'status' => $validated['status'] === 'Isolir' ? 'Suspend' : ($validated['status'] === 'Nonaktif' ? 'Berhenti' : 'Aktif'),
                        'secret_disabled' => $validated['status'] !== 'Aktif',
                    ]);

                    SubscriptionHistory::query()->create([
                        'subscription_id' => $sub->id,
                        'changed_by' => Auth::id(),
                        'change_type' => 'created',
                        'new_package_id' => $pkg->id,
                        'new_router_id' => $router?->id,
                        'new_price' => $pkg->price,
                        'new_status' => $sub->status,
                        'reason' => 'Registrasi pelanggan baru',
                        'effective_at' => now(),
                    ]);
                }
            }

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'customers',
                'action' => 'created',
                'auditable_type' => Customer::class,
                'auditable_id' => $customer->id,
                'new_values' => ['code' => $customer->code, 'name' => $customer->name],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $customer->load('subscriptions.router');
        });

        return response()->json([
            'ok' => true,
            'message' => "Pelanggan {$customer->name} ({$customer->code}) berhasil ditambahkan.",
            'item' => $this->formatCustomer($customer),
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $customer = Customer::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:150'],
            'nik' => ['nullable', 'string', 'max:32'],
            'type' => ['nullable', 'in:Individu,Bisnis'],
            'address' => ['nullable', 'string'],
            'install_address' => ['nullable', 'string'],
            'coordinates' => ['nullable', 'string', 'max:80'],
            'fat_code' => ['nullable', 'string', 'max:64'],
            'joined_at' => ['nullable', 'date'],
            'status' => ['nullable', 'in:Aktif,Isolir,Nonaktif'],
        ]);

        $customer->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? $customer->email,
            'nik' => $validated['nik'] ?? $customer->nik,
            'type' => $validated['type'] ?? $customer->type,
            'address' => $validated['address'] ?? $customer->address,
            'install_address' => $validated['install_address'] ?? $customer->install_address,
            'coordinates' => $validated['coordinates'] ?? $customer->coordinates,
            'fat_code' => $validated['fat_code'] ?? $customer->fat_code,
            'joined_at' => $validated['joined_at'] ?? $customer->joined_at,
            'status' => $validated['status'] ?? $customer->status,
        ]);

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'customers',
            'action' => 'updated',
            'auditable_type' => Customer::class,
            'auditable_id' => $customer->id,
            'new_values' => ['name' => $customer->name, 'status' => $customer->status],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Data pelanggan {$customer->name} berhasil diperbarui.",
            'item' => $this->formatCustomer($customer->fresh('subscriptions.router')),
        ]);
    }

    public function toggleIsolir(Request $request, string $code): JsonResponse
    {
        $customer = Customer::query()->where('code', $code)->orWhere('id', $code)->with('subscriptions')->firstOrFail();

        $newCustomerStatus = $customer->status === 'Isolir' ? 'Aktif' : 'Isolir';
        $disableSecret = $newCustomerStatus === 'Isolir';

        DB::transaction(function () use ($customer, $newCustomerStatus, $disableSecret, $request) {
            $customer->update(['status' => $newCustomerStatus]);

            foreach ($customer->subscriptions as $sub) {
                $oldStatus = $sub->status;
                $newSubStatus = $disableSecret ? 'Suspend' : 'Aktif';
                $sub->update([
                    'status' => $newSubStatus,
                    'secret_disabled' => $disableSecret,
                    'suspended_at' => $disableSecret ? now() : null,
                ]);

                SubscriptionHistory::query()->create([
                    'subscription_id' => $sub->id,
                    'changed_by' => Auth::id(),
                    'change_type' => $disableSecret ? 'suspended' : 'reactivated',
                    'old_status' => $oldStatus,
                    'new_status' => $newSubStatus,
                    'reason' => $disableSecret ? 'Isolir layanan (disable_secret)' : 'Buka isolir (enable_secret)',
                    'effective_at' => now(),
                ]);

                MikrotikActionLog::query()->create([
                    'mikrotik_router_id' => $sub->mikrotik_router_id,
                    'subscription_id' => $sub->id,
                    'actor_id' => Auth::id(),
                    'action' => $disableSecret ? 'disable_secret' : 'enable_secret',
                    'target_username' => $sub->pppoe_username,
                    'status' => 'pending_retry',
                    'response_message' => 'Tercatat di database (menunggu sinkronisasi RouterOS API).',
                    'executed_at' => now(),
                ]);
            }

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'customers',
                'action' => $disableSecret ? 'isolir' : 'unisolir',
                'auditable_type' => Customer::class,
                'auditable_id' => $customer->id,
                'new_values' => ['status' => $newCustomerStatus],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => $disableSecret
                ? "{$customer->name} berhasil diisolir (disable secret)."
                : "Isolir {$customer->name} berhasil dibuka.",
            'status' => $newCustomerStatus,
        ]);
    }

    public function massRouter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'router_name' => ['required', 'string', 'exists:mikrotik_routers,name'],
        ]);

        $router = MikrotikRouter::query()->where('name', $validated['router_name'])->firstOrFail();
        $customers = Customer::query()->whereIn('code', $validated['customer_ids'])->with('subscriptions')->get();

        DB::transaction(function () use ($customers, $router) {
            foreach ($customers as $c) {
                foreach ($c->subscriptions as $sub) {
                    $oldRouter = $sub->mikrotik_router_id;
                    $sub->update(['mikrotik_router_id' => $router->id]);

                    SubscriptionHistory::query()->create([
                        'subscription_id' => $sub->id,
                        'changed_by' => Auth::id(),
                        'change_type' => 'router_changed',
                        'old_router_id' => $oldRouter,
                        'new_router_id' => $router->id,
                        'reason' => 'Pindah router massal',
                        'effective_at' => now(),
                    ]);
                }
            }
        });

        return response()->json([
            'ok' => true,
            'message' => "{$customers->count()} pelanggan dipindahkan ke router {$router->name}.",
        ]);
    }

    public function massStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'status' => ['required', 'in:Aktif,Isolir,Nonaktif'],
        ]);

        $customers = Customer::query()->whereIn('code', $validated['customer_ids'])->with('subscriptions')->get();
        $disable = $validated['status'] !== 'Aktif';

        DB::transaction(function () use ($customers, $validated, $disable) {
            foreach ($customers as $c) {
                $c->update(['status' => $validated['status']]);
                foreach ($c->subscriptions as $sub) {
                    $sub->update([
                        'status' => $validated['status'] === 'Isolir' ? 'Suspend' : ($validated['status'] === 'Nonaktif' ? 'Berhenti' : 'Aktif'),
                        'secret_disabled' => $disable,
                    ]);
                }
            }
        });

        return response()->json([
            'ok' => true,
            'message' => "Status {$customers->count()} pelanggan diubah menjadi {$validated['status']}.",
        ]);
    }

    public function exportCsv(): StreamedResponse
    {
        $customers = Customer::query()->with(['subscriptions.package', 'subscriptions.router'])->orderBy('code')->get();
        $filename = 'pelanggan-jetsnet-sebilling-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($customers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['kode_pelanggan', 'nama', 'telepon', 'email', 'nik', 'tipe', 'alamat', 'alamat_pasang', 'koordinat', 'fat_code', 'router', 'pppoe_username', 'paket', 'harga', 'tgl_bergabung', 'status']);

            foreach ($customers as $c) {
                $sub = $c->subscriptions->first();
                fputcsv($handle, [
                    $c->code,
                    $c->name,
                    $c->phone,
                    $c->email ?? '',
                    $c->nik ?? '',
                    $c->type,
                    $c->address,
                    $c->install_address ?? '',
                    $c->coordinates ?? '',
                    $c->fat_code ?? '',
                    $sub?->router?->name ?? '',
                    $sub?->pppoe_username ?? '',
                    $sub?->package?->name ?? '',
                    $sub?->price ?? 0,
                    $c->joined_at?->format('Y-m-d') ?? '',
                    $c->status,
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCsv(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('file')->getRealPath();
        $rows = array_map('str_getcsv', file($path));
        if (count($rows) < 2) {
            return response()->json(['message' => 'File CSV kosong atau tidak memiliki baris data.'], 422);
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows));
        $imported = 0;

        DB::transaction(function () use ($rows, $header, &$imported) {
            foreach ($rows as $row) {
                if (count($row) < 2 || empty(trim((string) $row[0]))) {
                    continue;
                }
                $assoc = [];
                foreach ($header as $idx => $col) {
                    $assoc[$col] = trim((string) ($row[$idx] ?? ''));
                }

                $name = $assoc['nama'] ?? $assoc['name'] ?? '';
                if ($name === '') {
                    continue;
                }

                $nextNumber = Customer::withTrashed()->count() + 1;
                $code = ! empty($assoc['kode_pelanggan']) ? $assoc['kode_pelanggan'] : ('CUST-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT));

                Customer::withTrashed()->updateOrCreate(
                    ['code' => $code],
                    [
                        'name' => $name,
                        'phone' => $assoc['telepon'] ?? $assoc['phone'] ?? '-',
                        'email' => ($assoc['email'] ?? '') !== '' ? $assoc['email'] : null,
                        'nik' => $assoc['nik'] ?? null,
                        'type' => in_array($assoc['tipe'] ?? '', ['Individu', 'Bisnis'], true) ? $assoc['tipe'] : 'Individu',
                        'address' => $assoc['alamat'] ?? $assoc['address'] ?? '-',
                        'install_address' => $assoc['alamat_pasang'] ?? ($assoc['alamat'] ?? '-'),
                        'coordinates' => $assoc['koordinat'] ?? null,
                        'fat_code' => $assoc['fat_code'] ?? null,
                        'status' => in_array($assoc['status'] ?? '', ['Aktif', 'Isolir', 'Nonaktif'], true) ? $assoc['status'] : 'Aktif',
                        'joined_at' => ($assoc['tgl_bergabung'] ?? '') !== '' ? $assoc['tgl_bergabung'] : now()->format('Y-m-d'),
                        'legacy_ref' => $assoc['kode_pelanggan'] ?? null,
                        'deleted_at' => null,
                    ]
                );
                $imported++;
            }
        });

        return response()->json([
            'ok' => true,
            'message' => "{$imported} data pelanggan berhasil diimpor ke MySQL.",
        ]);
    }

    public function destroy(Request $request, string $code): JsonResponse
    {
        $customer = Customer::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        if ($customer->invoices()->whereIn('status', ['Belum Dibayar', 'Terlambat', 'Menunggu Verifikasi'])->exists()) {
            return response()->json([
                'message' => 'Pelanggan masih memiliki tagihan berjalan. Selesaikan atau batalkan tagihan terlebih dahulu.',
            ], 422);
        }

        $name = $customer->name;
        $customer->delete();

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'customers',
            'action' => 'deleted',
            'auditable_type' => Customer::class,
            'auditable_id' => $customer->id,
            'old_values' => ['name' => $name],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Pelanggan {$name} berhasil dihapus.",
        ]);
    }

    private function formatCustomer(Customer $c): array
    {
        $primarySub = $c->subscriptions->first();

        return [
            'id' => $c->code,
            'name' => $c->name,
            'phone' => $c->phone,
            'email' => $c->email ?? '-',
            'nik' => $c->nik ?? '-',
            'type' => $c->type,
            'address' => $c->address,
            'install_address' => $c->install_address ?? $c->address,
            'coordinates' => $c->coordinates ?? '-',
            'fat_code' => $c->fat_code ?? '-',
            'router_name' => $primarySub?->router?->name ?? '-',
            'pppoe_username' => $primarySub?->pppoe_username ?? '-',
            'has_secret' => $primarySub !== null,
            'joined_at' => $c->joined_at?->format('Y-m-d') ?? '-',
            'status' => $c->status,
            'subscription_count' => $c->subscriptions->count(),
        ];
    }
}
