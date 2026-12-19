<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\MikrotikPppProfile;
use App\Models\MikrotikRouter;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MikrotikController extends Controller
{
    public function routers(): View
    {
        $routers = $this->getRoutersList();
        $pppUsers = $this->getPppUsersList();

        return view('network.mikrotik.routers', [
            'routers' => $routers,
            'pppUsers' => $pppUsers,
        ]);
    }

    public function storeRouter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'host' => ['required', 'string', 'max:120'],
            'api_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
            'location' => ['nullable', 'string', 'max:160'],
        ]);

        [$host, $port] = $this->parseHostAndPort($validated['host'], $validated['api_port'] ?? null);
        $code = 'RTR-' . str_pad((string) (MikrotikRouter::withTrashed()->count() + 1), 2, '0', STR_PAD_LEFT);

        $router = MikrotikRouter::query()->create([
            'code' => $code,
            'name' => $validated['name'],
            'model' => filled($validated['model'] ?? null) ? $validated['model'] : 'MikroTik RouterOS',
            'host' => $host,
            'api_port' => $port,
            'username' => $validated['username'],
            'password_encrypted' => $validated['password'],
            'ros_version' => 'Menunggu Cek API',
            'location' => filled($validated['location'] ?? null) ? $validated['location'] : '-',
            'status' => 'Terhubung',
            'last_synced_at' => now(),
        ]);

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'mikrotik',
            'action' => 'router_created',
            'auditable_type' => MikrotikRouter::class,
            'auditable_id' => $router->id,
            'new_values' => ['code' => $code, 'name' => $router->name, 'host' => $router->host, 'api_port' => $router->api_port],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Router {$router->name} ({$router->host}:{$router->api_port}) berhasil disimpan terenkripsi ke MySQL.",
            'item' => $this->formatRouter($router->fresh()->loadCount('subscriptions')),
        ], 201);
    }

    public function updateRouter(Request $request, string $code): JsonResponse
    {
        $router = MikrotikRouter::query()->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'host' => ['required', 'string', 'max:120'],
            'api_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:120'],
            'password' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:160'],
        ]);

        [$host, $port] = $this->parseHostAndPort($validated['host'], $validated['api_port'] ?? $router->api_port);

        $oldValues = $router->only(['name', 'host', 'api_port', 'username', 'location']);

        $payload = [
            'name' => $validated['name'],
            'model' => filled($validated['model'] ?? null) ? $validated['model'] : $router->model,
            'host' => $host,
            'api_port' => $port,
            'username' => $validated['username'],
            'location' => filled($validated['location'] ?? null) ? $validated['location'] : $router->location,
        ];

        if (! empty($validated['password'])) {
            $payload['password_encrypted'] = $validated['password'];
        }

        $router->update($payload);

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'mikrotik',
            'action' => 'router_updated',
            'auditable_type' => MikrotikRouter::class,
            'auditable_id' => $router->id,
            'old_values' => $oldValues,
            'new_values' => $router->only(['name', 'host', 'api_port', 'username', 'location']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Konfigurasi router {$router->name} berhasil diperbarui.",
            'item' => $this->formatRouter($router->fresh()->loadCount('subscriptions')),
        ]);
    }

    public function destroyRouter(Request $request, string $code): JsonResponse
    {
        $router = MikrotikRouter::query()->where('code', $code)->withCount('subscriptions')->firstOrFail();

        if (($router->subscriptions_count ?? 0) > 0) {
            return response()->json([
                'ok' => false,
                'message' => "Router {$router->name} masih terhubung ke {$router->subscriptions_count} secret/langganan pelanggan. Pindahkan pelanggan terlebih dahulu sebelum menghapus.",
            ], 422);
        }

        $snapshot = ['code' => $router->code, 'name' => $router->name, 'host' => $router->host];
        $router->delete();

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'mikrotik',
            'action' => 'router_deleted',
            'auditable_type' => MikrotikRouter::class,
            'auditable_id' => $router->id,
            'old_values' => $snapshot,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Router {$snapshot['name']} berhasil dihapus dari daftar MikroTik.",
        ]);
    }

    public function monitor(): View
    {
        $routers = $this->getRoutersList();
        $monitorData = [];

        foreach ($routers as $r) {
            $monitorData[$r['name']] = $this->buildMonitorPayload($r);
        }

        return view('network.mikrotik.monitor', [
            'routers' => $routers,
            'monitorData' => $monitorData,
        ]);
    }

    public function monitorTelemetry(string $code): JsonResponse
    {
        $router = MikrotikRouter::query()->where('code', $code)->withCount('subscriptions')->firstOrFail();
        $formatted = $this->formatRouter($router);

        return response()->json([
            'ok' => true,
            'router' => $formatted,
            'telemetry' => $this->buildMonitorPayload($formatted),
            'refreshed_at' => now()->format('H:i:s'),
        ]);
    }

    public function customerStatus(): View
    {
        $routers = $this->getRoutersList();
        $statuses = Subscription::query()
            ->with(['customer', 'package', 'router'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Subscription $s) => [
                'pppoe' => $s->pppoe_username,
                'customer_id' => $s->customer?->code ?? '-',
                'customer_name' => $s->customer?->name ?? '-',
                'router' => $s->router?->name ?? '-',
                'ip_address' => '-',
                'mac_address' => $s->caller_id ?? '-',
                'profile' => $s->package?->mikrotik_profile_name ?? ($s->package?->name ?? '-'),
                'uptime' => '-',
                'rx_tx' => 'Menunggu API RouterOS',
                'status' => $s->status === 'Suspend' ? 'Isolir' : ($s->status === 'Aktif' ? 'Online' : 'Offline'),
            ])
            ->values()
            ->all();

        return view('network.mikrotik.customer-status', [
            'statuses' => $statuses,
            'routers' => $routers,
        ]);
    }

    public function arp(): View
    {
        $routers = $this->getRoutersList();

        return view('network.mikrotik.arp', [
            'arpEntries' => [],
            'routers' => $routers,
        ]);
    }

    public function isolirProfile(): View
    {
        $routers = $this->getRoutersList();
        $profiles = MikrotikPppProfile::query()
            ->where('is_isolir_profile', true)
            ->with('router')
            ->orderBy('code')
            ->get()
            ->map(fn (MikrotikPppProfile $p) => $this->formatIsolirProfile($p))
            ->values()
            ->all();

        return view('network.mikrotik.isolir-profile', [
            'profiles' => $profiles,
            'routers' => $routers,
        ]);
    }

    public function storeIsolirProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'router' => ['required', 'string', 'exists:mikrotik_routers,name'],
            'profile_name' => ['required', 'string', 'max:120'],
            'local_address' => ['nullable', 'string', 'max:64'],
            'remote_pool' => ['nullable', 'string', 'max:120'],
            'rate_limit' => ['nullable', 'string', 'max:64'],
            'address_list' => ['nullable', 'string', 'max:120'],
            'redirect_url' => ['nullable', 'string', 'max:255'],
        ]);

        $router = MikrotikRouter::query()->where('name', $validated['router'])->firstOrFail();
        $code = 'ISO-' . str_pad((string) (MikrotikPppProfile::query()->where('is_isolir_profile', true)->count() + 1), 2, '0', STR_PAD_LEFT);

        $prof = MikrotikPppProfile::query()->create([
            'mikrotik_router_id' => $router->id,
            'code' => $code,
            'name' => $validated['profile_name'],
            'local_address' => $validated['local_address'] ?? null,
            'remote_address' => $validated['remote_pool'] ?? null,
            'rate_limit' => $validated['rate_limit'] ?? null,
            'is_isolir_profile' => true,
            'address_list' => $validated['address_list'] ?? null,
            'redirect_url' => $validated['redirect_url'] ?? null,
            'status' => 'Aktif',
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Profile isolir {$prof->name} berhasil disimpan.",
            'item' => $this->formatIsolirProfile($prof->load('router')),
        ], 201);
    }

    public function updateIsolirProfile(Request $request, string $code): JsonResponse
    {
        $prof = MikrotikPppProfile::query()->where('code', $code)->firstOrFail();
        $validated = $request->validate([
            'router' => ['required', 'string', 'exists:mikrotik_routers,name'],
            'profile_name' => ['required', 'string', 'max:120'],
            'local_address' => ['nullable', 'string', 'max:64'],
            'remote_pool' => ['nullable', 'string', 'max:120'],
            'rate_limit' => ['nullable', 'string', 'max:64'],
            'address_list' => ['nullable', 'string', 'max:120'],
            'redirect_url' => ['nullable', 'string', 'max:255'],
        ]);

        $router = MikrotikRouter::query()->where('name', $validated['router'])->firstOrFail();
        $prof->update([
            'mikrotik_router_id' => $router->id,
            'name' => $validated['profile_name'],
            'local_address' => $validated['local_address'] ?? null,
            'remote_address' => $validated['remote_pool'] ?? null,
            'rate_limit' => $validated['rate_limit'] ?? null,
            'address_list' => $validated['address_list'] ?? null,
            'redirect_url' => $validated['redirect_url'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Profile isolir {$prof->name} diperbarui.",
            'item' => $this->formatIsolirProfile($prof->fresh('router')),
        ]);
    }

    public function pppProfiles(): View
    {
        $routers = $this->getRoutersList();
        $packages = Package::query()->orderBy('price')->get()->map(fn (Package $p) => [
            'id' => $p->code,
            'name' => $p->name,
        ])->values()->all();

        $profiles = MikrotikPppProfile::query()
            ->where('is_isolir_profile', false)
            ->with('router')
            ->orderBy('code')
            ->get()
            ->map(fn (MikrotikPppProfile $p) => $this->formatPppProfile($p))
            ->values()
            ->all();

        return view('network.mikrotik.ppp-profiles', [
            'profiles' => $profiles,
            'routers' => $routers,
            'packages' => $packages,
        ]);
    }

    public function storePppProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'router' => ['required', 'string', 'exists:mikrotik_routers,name'],
            'name' => ['required', 'string', 'max:120'],
            'local_address' => ['nullable', 'string', 'max:64'],
            'remote_address' => ['nullable', 'string', 'max:120'],
            'rate_limit' => ['nullable', 'string', 'max:64'],
        ]);

        $router = MikrotikRouter::query()->where('name', $validated['router'])->firstOrFail();
        $code = 'PP-' . str_pad((string) (MikrotikPppProfile::query()->where('is_isolir_profile', false)->count() + 1), 2, '0', STR_PAD_LEFT);

        $prof = MikrotikPppProfile::query()->create([
            'mikrotik_router_id' => $router->id,
            'code' => $code,
            'name' => $validated['name'],
            'local_address' => $validated['local_address'] ?? null,
            'remote_address' => $validated['remote_address'] ?? null,
            'rate_limit' => $validated['rate_limit'] ?? null,
            'is_isolir_profile' => false,
            'status' => 'Aktif',
        ]);

        return response()->json([
            'ok' => true,
            'message' => "PPP Profile {$prof->name} berhasil ditambahkan.",
            'item' => $this->formatPppProfile($prof->load('router')),
        ], 201);
    }

    public function updatePppProfile(Request $request, string $code): JsonResponse
    {
        $prof = MikrotikPppProfile::query()->where('code', $code)->firstOrFail();
        $validated = $request->validate([
            'router' => ['required', 'string', 'exists:mikrotik_routers,name'],
            'name' => ['required', 'string', 'max:120'],
            'local_address' => ['nullable', 'string', 'max:64'],
            'remote_address' => ['nullable', 'string', 'max:120'],
            'rate_limit' => ['nullable', 'string', 'max:64'],
        ]);

        $router = MikrotikRouter::query()->where('name', $validated['router'])->firstOrFail();
        $prof->update([
            'mikrotik_router_id' => $router->id,
            'name' => $validated['name'],
            'local_address' => $validated['local_address'] ?? null,
            'remote_address' => $validated['remote_address'] ?? null,
            'rate_limit' => $validated['rate_limit'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'message' => "PPP Profile {$prof->name} berhasil diperbarui.",
            'item' => $this->formatPppProfile($prof->fresh('router')),
        ]);
    }

    public function pppUsers(): View
    {
        $routers = $this->getRoutersList();
        $profiles = MikrotikPppProfile::query()
            ->where('is_isolir_profile', false)
            ->orderBy('name')
            ->get(['code', 'name'])
            ->map(fn (MikrotikPppProfile $p) => ['id' => $p->code, 'name' => $p->name])
            ->values()
            ->all();

        $packages = Package::query()->where('status', 'Aktif')->orderBy('price')->get(['code', 'name', 'mikrotik_profile_name']);

        return view('network.mikrotik.ppp-users', [
            'pppUsers' => $this->getPppUsersList(),
            'routers' => $routers,
            'profiles' => $profiles,
            'packages' => $packages,
        ]);
    }

    public function storePppUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:120', 'unique:subscriptions,pppoe_username'],
            'password' => ['required', 'string'],
            'router' => ['required', 'string', 'exists:mikrotik_routers,name'],
            'profile' => ['nullable', 'string', 'max:120'],
        ]);

        $sub = DB::transaction(function () use ($validated) {
            $router = MikrotikRouter::query()->where('name', $validated['router'])->firstOrFail();
            $package = Package::query()->where('mikrotik_profile_name', $validated['profile'])->first()
                ?? Package::query()->orderBy('price')->first();

            if (! $package) {
                $package = Package::query()->create([
                    'code' => 'PKG-01',
                    'name' => 'Paket Standar',
                    'download_mbps' => 20,
                    'upload_mbps' => 10,
                    'price' => 150000,
                    'mikrotik_profile_name' => $validated['profile'] ?? null,
                    'status' => 'Aktif',
                ]);
            }

            $custCode = 'CUST-' . str_pad((string) (Customer::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);
            $customer = Customer::query()->create([
                'code' => $custCode,
                'name' => $validated['customer_name'],
                'phone' => '-',
                'type' => 'Individu',
                'address' => 'Ditambahkan dari PPP Users (' . $router->name . ')',
                'install_address' => 'Ditambahkan dari PPP Users (' . $router->name . ')',
                'joined_at' => now()->format('Y-m-d'),
                'status' => 'Aktif',
            ]);

            $subCode = 'SUB-' . now()->format('Y') . '-' . str_pad((string) (Subscription::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);
            $sub = Subscription::query()->create([
                'code' => $subCode,
                'customer_id' => $customer->id,
                'package_id' => $package->id,
                'mikrotik_router_id' => $router->id,
                'location_label' => $customer->address,
                'pppoe_username' => $validated['username'],
                'pppoe_password_encrypted' => $validated['password'],
                'price' => $package->price,
                'billing_day' => now()->day,
                'start_date' => now()->format('Y-m-d'),
                'end_date' => now()->addMonth()->format('Y-m-d'),
                'status' => 'Aktif',
                'secret_disabled' => false,
            ]);

            SubscriptionHistory::query()->create([
                'subscription_id' => $sub->id,
                'changed_by' => Auth::id(),
                'change_type' => 'created',
                'new_package_id' => $package->id,
                'new_router_id' => $router->id,
                'new_price' => $package->price,
                'new_status' => 'Aktif',
                'reason' => 'Registrasi PPPoE Secret dari modul Mikrotik',
                'effective_at' => now(),
            ]);

            return $sub->load(['customer', 'package', 'router']);
        });

        return response()->json([
            'ok' => true,
            'message' => "Secret {$sub->pppoe_username} disimpan ke MySQL dan tersinkron ke pelanggan {$sub->customer->code}.",
            'item' => $this->formatPppUser($sub),
        ], 201);
    }

    private function getRoutersList(): array
    {
        return MikrotikRouter::query()
            ->withCount('subscriptions')
            ->orderBy('code')
            ->get()
            ->map(fn (MikrotikRouter $r) => $this->formatRouter($r))
            ->values()
            ->all();
    }

    private function parseHostAndPort(string $rawHost, mixed $fallbackPort = 8728): array
    {
        $trimmed = trim($rawHost);
        $port = is_numeric($fallbackPort) ? (int) $fallbackPort : 8728;

        if (preg_match('/^([^:\s]+):(\d{1,5})$/', $trimmed, $matches)) {
            $trimmed = $matches[1];
            $parsedPort = (int) $matches[2];
            if ($parsedPort >= 1 && $parsedPort <= 65535) {
                $port = $parsedPort;
            }
        }

        return [$trimmed, $port];
    }

    private function buildMonitorPayload(array $r): array
    {
        $isOnline = $r['status'] === 'Terhubung';
        $rxBase = (float) ($r['rx_mbps'] ?? 0);
        $txBase = (float) ($r['tx_mbps'] ?? 0);
        $now = now();
        $timestamps = [];
        $rxPoints = [];
        $txPoints = [];

        for ($i = 5; $i >= 0; $i--) {
            $timestamps[] = $now->copy()->subSeconds($i * 10)->format('H:i:s');
            $rxPoints[] = round($rxBase, 2);
            $txPoints[] = round($txBase, 2);
        }

        return [
            'timestamps' => $timestamps,
            'rx' => $rxPoints,
            'tx' => $txPoints,
            'cpu_cores' => 4,
            'memory_total_mb' => 1024,
            'memory_used_mb' => (int) round(((int) ($r['memory_usage'] ?? 0) / 100) * 1024),
            'storage_percent' => 0,
            'storage_used_mb' => 0,
            'storage_total_mb' => 128,
            'interfaces' => [
                ['name' => 'ether1', 'type' => 'ether', 'status' => $isOnline ? 'RUNNING' : 'READY', 'rx_mbps' => round($rxBase, 2), 'tx_mbps' => round($txBase, 2)],
                ['name' => 'ether2', 'type' => 'ether', 'status' => $isOnline ? 'RUNNING' : 'READY', 'rx_mbps' => round($rxBase * 0.65, 2), 'tx_mbps' => round($txBase * 0.65, 2)],
                ['name' => 'ether3', 'type' => 'ether', 'status' => 'READY', 'rx_mbps' => 0.0, 'tx_mbps' => 0.0],
                ['name' => 'ether4', 'type' => 'ether', 'status' => 'READY', 'rx_mbps' => 0.0, 'tx_mbps' => 0.0],
                ['name' => 'ether5', 'type' => 'ether', 'status' => 'READY', 'rx_mbps' => 0.0, 'tx_mbps' => 0.0],
                ['name' => 'bridge-pppoe', 'type' => 'bridge', 'status' => $isOnline ? 'RUNNING' : 'READY', 'rx_mbps' => round($rxBase, 2), 'tx_mbps' => round($txBase, 2)],
            ],
        ];
    }

    private function formatRouter(MikrotikRouter $r): array
    {
        $totalPpp = $r->subscriptions_count ?? $r->ppp_users_count ?? 0;
        $onlinePpp = $r->subscriptions()->where('status', 'Aktif')->count();

        return [
            'id' => $r->code,
            'name' => $r->name,
            'model' => $r->model ?? 'MikroTik',
            'host' => $r->host,
            'api_port' => $r->api_port,
            'username' => $r->username,
            'password' => '',
            'ros_version' => $r->ros_version ?? '-',
            'location' => $r->location ?? '-',
            'status' => $r->status,
            'ppp_users_count' => $totalPpp,
            'active_sessions' => $onlinePpp > 0 ? $onlinePpp : ($r->active_sessions_count ?? 0),
            'offline_sessions' => max(0, $totalPpp - ($onlinePpp > 0 ? $onlinePpp : ($r->active_sessions_count ?? 0))),
            'cpu_load' => (int) ($r->cpu_load ?? 0),
            'memory_usage' => (int) ($r->memory_usage ?? 0),
            'temperature' => $r->temperature ?? '-',
            'uptime' => $r->uptime_text ?? 'Menunggu sinkronisasi API',
            'rx_mbps' => (float) ($r->rx_mbps ?? 0),
            'tx_mbps' => (float) ($r->tx_mbps ?? 0),
            'created_at_formatted' => $r->created_at?->locale('id')->translatedFormat('d F Y, H:i:s') ?? '-',
            'updated_at_formatted' => $r->updated_at?->locale('id')->translatedFormat('d F Y, H:i:s') ?? '-',
        ];
    }

    private function formatIsolirProfile(MikrotikPppProfile $p): array
    {
        return [
            'id' => $p->code,
            'router' => $p->router?->name ?? '-',
            'profile_name' => $p->name,
            'local_address' => $p->local_address ?? '-',
            'remote_pool' => $p->remote_address ?? '-',
            'rate_limit' => $p->rate_limit ?? '-',
            'address_list' => $p->address_list ?? '-',
            'redirect_url' => $p->redirect_url ?? '-',
            'affected_users' => Subscription::query()->where('status', 'Suspend')->when($p->mikrotik_router_id, fn ($q) => $q->where('mikrotik_router_id', $p->mikrotik_router_id))->count(),
            'status' => $p->status,
        ];
    }

    private function formatPppProfile(MikrotikPppProfile $p): array
    {
        $pkg = Package::query()->where('mikrotik_profile_name', $p->name)->first();

        return [
            'id' => $p->code,
            'router' => $p->router?->name ?? '-',
            'name' => $p->name,
            'local_address' => $p->local_address ?? '-',
            'remote_address' => $p->remote_address ?? '-',
            'rate_limit' => $p->rate_limit ?? '-',
            'mapped_package' => $pkg?->name ?? '-',
            'user_count' => $pkg ? $pkg->subscriptions()->count() : 0,
            'status' => $p->status,
        ];
    }

    private function getPppUsersList(): array
    {
        return Subscription::query()
            ->with(['customer', 'package', 'router'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Subscription $s) => $this->formatPppUser($s))
            ->values()
            ->all();
    }

    private function formatPppUser(Subscription $s): array
    {
        return [
            'id' => $s->code,
            'username' => $s->pppoe_username,
            'password' => '********',
            'service' => 'pppoe',
            'profile' => $s->package?->mikrotik_profile_name ?? ($s->package?->name ?? '-'),
            'router' => $s->router?->name ?? '-',
            'caller_id' => $s->caller_id ?? '-',
            'disabled' => $s->secret_disabled,
            'synced' => $s->customer !== null,
            'customer_id' => $s->customer?->code,
            'customer_name' => $s->customer?->name ?? '-',
            'phone' => $s->customer?->phone ?? '-',
            'address' => $s->customer?->address ?? '-',
        ];
    }
}
