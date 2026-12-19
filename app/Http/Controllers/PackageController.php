<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Package;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::query()
            ->withCount(['subscriptions as active_subscribers' => fn ($q) => $q->where('status', 'Aktif')])
            ->orderBy('price')
            ->get()
            ->map(fn (Package $pkg) => $this->formatPackage($pkg))
            ->values()
            ->all();

        return view('packages.index', [
            'packages' => $packages,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'download_mbps' => ['required', 'integer', 'min:1'],
            'upload_mbps' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'integer', 'min:1000'],
            'mikrotik_profile' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $code = 'PKG-' . str_pad((string) (Package::withTrashed()->count() + 1), 2, '0', STR_PAD_LEFT);

        $pkg = Package::query()->create([
            'code' => $code,
            'name' => $validated['name'],
            'download_mbps' => $validated['download_mbps'],
            'upload_mbps' => $validated['upload_mbps'],
            'price' => $validated['price'],
            'mikrotik_profile_name' => $validated['mikrotik_profile'] ?? null,
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ]);

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'packages',
            'action' => 'created',
            'auditable_type' => Package::class,
            'auditable_id' => $pkg->id,
            'new_values' => ['code' => $pkg->code, 'name' => $pkg->name, 'price' => $pkg->price],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Paket {$pkg->name} berhasil ditambahkan.",
            'item' => $this->formatPackage($pkg->loadCount(['subscriptions as active_subscribers' => fn ($q) => $q->where('status', 'Aktif')])),
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $pkg = Package::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'download_mbps' => ['required', 'integer', 'min:1'],
            'upload_mbps' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'integer', 'min:1000'],
            'mikrotik_profile' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
        ]);

        $pkg->update([
            'name' => $validated['name'],
            'download_mbps' => $validated['download_mbps'],
            'upload_mbps' => $validated['upload_mbps'],
            'price' => $validated['price'],
            'mikrotik_profile_name' => $validated['mikrotik_profile'] ?? null,
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ]);

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'packages',
            'action' => 'updated',
            'auditable_type' => Package::class,
            'auditable_id' => $pkg->id,
            'new_values' => ['name' => $pkg->name, 'price' => $pkg->price, 'status' => $pkg->status],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Paket {$pkg->name} berhasil diperbarui.",
            'item' => $this->formatPackage($pkg->loadCount(['subscriptions as active_subscribers' => fn ($q) => $q->where('status', 'Aktif')])),
        ]);
    }

    public function toggleStatus(string $code): JsonResponse
    {
        $pkg = Package::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();
        $pkg->update(['status' => $pkg->status === 'Aktif' ? 'Nonaktif' : 'Aktif']);

        return response()->json([
            'ok' => true,
            'message' => "Status paket {$pkg->name} diubah menjadi {$pkg->status}.",
            'status' => $pkg->status,
        ]);
    }

    public function destroy(Request $request, string $code): JsonResponse
    {
        $pkg = Package::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        if ($pkg->subscriptions()->where('status', '!=', 'Berhenti')->exists()) {
            return response()->json([
                'message' => 'Paket tidak dapat dihapus karena masih digunakan oleh langganan aktif/terdaftar.',
            ], 422);
        }

        $name = $pkg->name;
        $pkg->delete();

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'packages',
            'action' => 'deleted',
            'auditable_type' => Package::class,
            'auditable_id' => $pkg->id,
            'old_values' => ['name' => $name],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Paket {$name} berhasil dihapus.",
        ]);
    }

    private function formatPackage(Package $pkg): array
    {
        return [
            'id' => $pkg->code,
            'name' => $pkg->name,
            'download_mbps' => $pkg->download_mbps,
            'upload_mbps' => $pkg->upload_mbps,
            'price' => $pkg->price,
            'mikrotik_profile' => $pkg->mikrotik_profile_name ?? '',
            'description' => $pkg->description ?? '',
            'active_subscribers' => $pkg->active_subscribers ?? 0,
            'status' => $pkg->status,
        ];
    }
}
