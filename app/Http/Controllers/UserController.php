<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CollectorProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->with('roles')
            ->orderBy('code')
            ->get()
            ->map(fn (User $u) => $this->formatUser($u))
            ->values()
            ->all();

        $roles = Role::query()->with('permissions')->orderBy('id')->get();
        $rolesMatrix = [];

        foreach ($roles as $role) {
            $slugs = $role->permissions->pluck('slug');
            $rolesMatrix[$role->name] = [
                'pelanggan' => $this->extractActions($slugs, 'customers', ['view', 'create', 'edit', 'delete']),
                'billing' => $this->extractActions($slugs, 'billing', ['view', 'create', 'edit', 'delete'], $slugs->contains('payments.verify')),
                'jaringan' => $this->extractActions($slugs, 'mikrotik', ['view', 'manage', 'isolir'], false, $slugs->contains('network.view')),
                'tiket' => $this->extractActions($slugs, 'tickets', ['view', 'create', 'assign', 'close']),
                'pengguna' => $this->extractActions($slugs, 'users', ['manage']),
            ];
        }

        return view('users.index', [
            'users' => $users,
            'rolesMatrix' => $rolesMatrix,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:64', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $user = DB::transaction(function () use ($validated, $request) {
            $nextNumber = User::withTrashed()->count() + 1;
            $code = 'USR-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $role = Role::query()->where('name', $validated['role'])->firstOrFail();

            $user = User::query()->create([
                'code' => $code,
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
                'password' => $validated['password'] ?: 'password',
                'email_verified_at' => now(),
            ]);

            $user->roles()->sync([$role->id]);

            if ($role->slug === 'collector') {
                $colNum = CollectorProfile::query()->count() + 1;
                CollectorProfile::query()->firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'code' => 'COL-' . str_pad((string) $colNum, 2, '0', STR_PAD_LEFT),
                        'area' => 'Umum',
                        'is_active' => $validated['status'] === 'Aktif',
                    ]
                );
            }

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'users',
                'action' => 'created',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'new_values' => ['name' => $user->name, 'role' => $role->name],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $user->load('roles');
        });

        return response()->json([
            'ok' => true,
            'message' => "Akun {$user->name} berhasil ditambahkan.",
            'item' => $this->formatUser($user),
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $user = User::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:64', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'status' => ['required', 'in:Aktif,Nonaktif'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($user, $validated, $request) {
            $role = Role::query()->where('name', $validated['role'])->firstOrFail();

            $payload = [
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            $user->update($payload);
            $user->roles()->sync([$role->id]);

            if ($role->slug === 'collector') {
                $colNum = CollectorProfile::query()->count() + 1;
                CollectorProfile::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'code' => CollectorProfile::query()->where('user_id', $user->id)->value('code')
                            ?? ('COL-' . str_pad((string) $colNum, 2, '0', STR_PAD_LEFT)),
                        'area' => CollectorProfile::query()->where('user_id', $user->id)->value('area') ?? 'Umum',
                        'is_active' => $validated['status'] === 'Aktif',
                    ]
                );
            }

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'users',
                'action' => 'updated',
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'new_values' => ['name' => $user->name, 'role' => $role->name, 'status' => $user->status],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => "Akun {$user->name} berhasil diperbarui.",
            'item' => $this->formatUser($user->fresh('roles')),
        ]);
    }

    public function destroy(Request $request, string $code): JsonResponse
    {
        $user = User::query()->where('code', $code)->orWhere('id', $code)->firstOrFail();

        if ($user->id === Auth::id()) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.',
            ], 422);
        }

        $name = $user->name;
        $user->delete();

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'users',
            'action' => 'deleted',
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'old_values' => ['name' => $name],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Akun {$name} berhasil dihapus.",
        ]);
    }

    public function updateRoleMatrix(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
            'matrix' => ['required', 'array'],
        ]);

        $role = Role::query()->where('name', $validated['role'])->firstOrFail();
        $matrix = $validated['matrix'];
        $targetSlugs = ['dashboard.view', 'reports.view'];

        $pel = $matrix['pelanggan'] ?? [];
        if (in_array('view', $pel, true)) {
            $targetSlugs[] = 'customers.view';
            $targetSlugs[] = 'subscriptions.view';
            $targetSlugs[] = 'packages.view';
        }
        if (in_array('create', $pel, true)) {
            $targetSlugs[] = 'customers.create';
        }
        if (in_array('edit', $pel, true)) {
            $targetSlugs[] = 'customers.edit';
            $targetSlugs[] = 'customers.export';
            $targetSlugs[] = 'subscriptions.manage';
        }
        if (in_array('delete', $pel, true)) {
            $targetSlugs[] = 'customers.delete';
        }

        $bil = $matrix['billing'] ?? [];
        if (in_array('view', $bil, true)) {
            $targetSlugs[] = 'billing.view';
            $targetSlugs[] = 'payments.view';
            $targetSlugs[] = 'collectors.view';
            if ($role->slug === 'collector') {
                $targetSlugs[] = 'expenses.view';
            }
        }
        if (in_array('create', $bil, true)) {
            $targetSlugs[] = 'billing.create';
            $targetSlugs[] = 'billing.print';
            $targetSlugs[] = 'payments.create';
            if ($role->slug === 'collector') {
                $targetSlugs[] = 'expenses.manage';
                $targetSlugs[] = 'collectors.update_task';
            }
        }
        if (in_array('edit', $bil, true) || in_array('verify', $bil, true)) {
            $targetSlugs[] = 'billing.edit';
            $targetSlugs[] = 'payments.verify';
        }
        if (in_array('delete', $bil, true)) {
            $targetSlugs[] = 'billing.delete';
        }

        $net = $matrix['jaringan'] ?? [];
        if (in_array('view', $net, true)) {
            $targetSlugs[] = 'mikrotik.view';
            $targetSlugs[] = 'network.view';
        }
        if (in_array('edit', $net, true) || in_array('manage', $net, true)) {
            $targetSlugs[] = 'mikrotik.manage';
            $targetSlugs[] = 'mikrotik.isolir';
            $targetSlugs[] = 'network.manage';
        }

        $tkt = $matrix['tiket'] ?? [];
        foreach (['view', 'create', 'assign', 'close'] as $act) {
            if (in_array($act, $tkt, true)) {
                $targetSlugs[] = "tickets.{$act}";
            }
        }
        if (in_array('edit', $tkt, true)) {
            $targetSlugs[] = 'tickets.assign';
            $targetSlugs[] = 'tickets.update';
        }
        if (in_array('delete', $tkt, true)) {
            $targetSlugs[] = 'tickets.close';
        }

        $usr = $matrix['pengguna'] ?? [];
        if (count($usr) > 0) {
            $targetSlugs[] = 'users.manage';
            $targetSlugs[] = 'settings.manage';
            $targetSlugs[] = 'packages.manage';
            $targetSlugs[] = 'audit_logs.view';
        }

        if ($role->slug === 'pelanggan') {
            $targetSlugs[] = 'portal.view';
        }

        $permIds = Permission::query()->whereIn('slug', array_unique($targetSlugs))->pluck('id')->all();
        $role->permissions()->sync($permIds);

        return response()->json([
            'ok' => true,
            'message' => "Permission role {$role->name} berhasil disimpan ke MySQL.",
        ]);
    }

    private function formatUser(User $u): array
    {
        return [
            'id' => $u->code ?: ('USR-' . $u->id),
            'name' => $u->name,
            'username' => $u->username ?: '-',
            'email' => $u->email,
            'phone' => $u->phone ?: '-',
            'role' => $u->roles->pluck('name')->first() ?: 'Customer Service',
            'status' => $u->status,
            'last_login' => $u->last_login_at?->format('d M Y H:i') ?? 'Belum pernah',
        ];
    }

    private function extractActions($slugs, string $module, array $candidates, bool $forceEdit = false, bool $extraView = false): array
    {
        $result = [];
        foreach ($candidates as $act) {
            if ($slugs->contains("{$module}.{$act}")) {
                $result[] = $act;
            }
        }
        if ($extraView && ! in_array('view', $result, true)) {
            $result[] = 'view';
        }
        if ($forceEdit && ! in_array('edit', $result, true)) {
            $result[] = 'edit';
        }
        if ($module === 'users' && $slugs->contains('users.manage')) {
            return ['view', 'create', 'edit', 'delete'];
        }

        return array_values(array_unique($result));
    }
}
