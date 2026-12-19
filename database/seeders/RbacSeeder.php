<?php

namespace Database\Seeders;

use App\Models\CollectorProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissionDefinitions = [
            ['module' => 'dashboard', 'action' => 'view', 'description' => 'Melihat ringkasan dashboard sesuai role'],

            ['module' => 'customers', 'action' => 'view', 'description' => 'Melihat daftar dan detail pelanggan'],
            ['module' => 'customers', 'action' => 'create', 'description' => 'Menambahkan data pelanggan baru'],
            ['module' => 'customers', 'action' => 'edit', 'description' => 'Mengubah data pelanggan'],
            ['module' => 'customers', 'action' => 'delete', 'description' => 'Menghapus / menonaktifkan pelanggan'],
            ['module' => 'customers', 'action' => 'export', 'description' => 'Import dan export data pelanggan (Sebilling)'],

            ['module' => 'packages', 'action' => 'view', 'description' => 'Melihat daftar paket internet'],
            ['module' => 'packages', 'action' => 'manage', 'description' => 'CRUD paket internet'],

            ['module' => 'subscriptions', 'action' => 'view', 'description' => 'Melihat daftar langganan'],
            ['module' => 'subscriptions', 'action' => 'manage', 'description' => 'Tambah, ubah paket/router, perpanjang langganan'],

            ['module' => 'billing', 'action' => 'view', 'description' => 'Melihat invoice periode, manual, dan tunggakan'],
            ['module' => 'billing', 'action' => 'create', 'description' => 'Membuat invoice periode dan invoice manual'],
            ['module' => 'billing', 'action' => 'edit', 'description' => 'Mengubah data invoice'],
            ['module' => 'billing', 'action' => 'delete', 'description' => 'Menghapus / membatalkan invoice'],
            ['module' => 'billing', 'action' => 'print', 'description' => 'Mencetak dan mengekspor invoice'],

            ['module' => 'payments', 'action' => 'view', 'description' => 'Melihat catatan pembayaran'],
            ['module' => 'payments', 'action' => 'create', 'description' => 'Mencatat pembayaran / setoran pelanggan'],
            ['module' => 'payments', 'action' => 'verify', 'description' => 'Verifikasi final pelunasan pembayaran (khusus Admin)'],

            ['module' => 'expenses', 'action' => 'view', 'description' => 'Melihat catatan pengeluaran operasional'],
            ['module' => 'expenses', 'action' => 'manage', 'description' => 'Mencatat dan mengubah pengeluaran'],

            ['module' => 'collectors', 'action' => 'view', 'description' => 'Melihat daftar collector dan tugas penagihan'],
            ['module' => 'collectors', 'action' => 'assign', 'description' => 'Menugaskan tagihan ke collector'],
            ['module' => 'collectors', 'action' => 'update_task', 'description' => 'Memperbarui status kunjungan & catatan tagih'],

            ['module' => 'mikrotik', 'action' => 'view', 'description' => 'Melihat status router, PPP active, ARP, profiles'],
            ['module' => 'mikrotik', 'action' => 'manage', 'description' => 'Mengelola router, profile PPPoE, dan sinkronisasi'],
            ['module' => 'mikrotik', 'action' => 'isolir', 'description' => 'Menjalankan disable/enable secret MikroTik'],

            ['module' => 'network', 'action' => 'view', 'description' => 'Melihat monitoring perangkat jaringan'],
            ['module' => 'network', 'action' => 'manage', 'description' => 'Menambah/mengubah perangkat jaringan & catatan'],

            ['module' => 'tickets', 'action' => 'view', 'description' => 'Melihat daftar dan timeline tiket gangguan'],
            ['module' => 'tickets', 'action' => 'create', 'description' => 'Membuat tiket gangguan baru'],
            ['module' => 'tickets', 'action' => 'assign', 'description' => 'Menugaskan teknisi & prioritas tiket'],
            ['module' => 'tickets', 'action' => 'update', 'description' => 'Memperbarui progres dan dokumentasi lapangan'],
            ['module' => 'tickets', 'action' => 'close', 'description' => 'Menyelesaikan atau menutup tiket gangguan'],

            ['module' => 'reports', 'action' => 'view', 'description' => 'Melihat dan mengunduh laporan operasional'],
            ['module' => 'users', 'action' => 'manage', 'description' => 'Mengelola pengguna, role, dan hak akses'],
            ['module' => 'settings', 'action' => 'manage', 'description' => 'Mengatur profil perusahaan, invoice, dan sistem'],
            ['module' => 'audit_logs', 'action' => 'view', 'description' => 'Melihat riwayat audit aktivitas sistem'],

            ['module' => 'portal', 'action' => 'view', 'description' => 'Akses portal mandiri pelanggan (tagihan, layanan, tiket)'],
        ];

        $permissionMap = [];
        foreach ($permissionDefinitions as $item) {
            $slug = "{$item['module']}.{$item['action']}";
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'module' => $item['module'],
                    'action' => $item['action'],
                    'description' => $item['description'],
                ]
            );
            $permissionMap[$slug] = $permission->id;
        }

        $rolesConfig = [
            'admin' => [
                'name' => 'Admin',
                'description' => 'Kendali penuh sistem, verifikator pembayaran final, eksekutor isolir MikroTik, dan manajemen user.',
                'permissions' => array_keys($permissionMap),
            ],
            'customer-service' => [
                'name' => 'Customer Service',
                'description' => 'Pelayanan pelanggan, pendaftaran langganan, pembuatan invoice, dan manajemen tiket gangguan.',
                'permissions' => [
                    'dashboard.view',
                    'customers.view', 'customers.create', 'customers.edit', 'customers.export',
                    'packages.view',
                    'subscriptions.view', 'subscriptions.manage',
                    'billing.view', 'billing.create', 'billing.print',
                    'payments.view', 'payments.create',
                    'collectors.view', 'collectors.assign',
                    'mikrotik.view',
                    'tickets.view', 'tickets.create', 'tickets.assign', 'tickets.close',
                    'reports.view',
                ],
            ],
            'noc' => [
                'name' => 'NOC',
                'description' => 'Monitoring jaringan, router MikroTik, PPPoE aktif, ARP, dan penanganan teknis gangguan.',
                'permissions' => [
                    'dashboard.view',
                    'customers.view',
                    'subscriptions.view',
                    'mikrotik.view', 'mikrotik.manage', 'mikrotik.isolir',
                    'network.view', 'network.manage',
                    'tickets.view', 'tickets.assign', 'tickets.update', 'tickets.close',
                    'reports.view',
                ],
            ],
            'teknisi' => [
                'name' => 'Teknisi',
                'description' => 'Penanganan tiket lapangan, pengecekan lokasi pelanggan, dan dokumentasi perbaikan.',
                'permissions' => [
                    'dashboard.view',
                    'customers.view',
                    'subscriptions.view',
                    'network.view', 'network.manage',
                    'tickets.view', 'tickets.update', 'tickets.close',
                    'reports.view',
                ],
            ],
            'collector' => [
                'name' => 'Collector',
                'description' => 'Penagihan lapangan, pengelolaan tunggakan, pencatatan setoran & pengeluaran operasional.',
                'permissions' => [
                    'dashboard.view',
                    'customers.view',
                    'subscriptions.view',
                    'billing.view', 'billing.create', 'billing.print',
                    'payments.view', 'payments.create',
                    'expenses.view', 'expenses.manage',
                    'collectors.view', 'collectors.update_task',
                    'reports.view',
                ],
            ],
            'pelanggan' => [
                'name' => 'Pelanggan',
                'description' => 'Portal pelanggan untuk memantau status layanan, invoice, bukti bayar, dan laporan gangguan.',
                'permissions' => [
                    'portal.view',
                    'tickets.create',
                ],
            ],
        ];

        $roleModels = [];
        foreach ($rolesConfig as $slug => $cfg) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $cfg['name'], 'description' => $cfg['description']]
            );
            $syncIds = collect($cfg['permissions'])->map(fn ($p) => $permissionMap[$p] ?? null)->filter()->all();
            $role->permissions()->sync($syncIds);
            $roleModels[$slug] = $role;
        }

        // 6 Akun Uji Coba Sesuai Role (dipertahankan untuk tombol Pilih Akun Uji Coba)
        $starterAccounts = [
            ['code' => 'USR-001', 'name' => 'Administrator Utama', 'username' => 'admin', 'email' => 'admin@jetsnet.id', 'phone' => '0811-0000-0001', 'role' => 'admin'],
            ['code' => 'USR-002', 'name' => 'Customer Service', 'username' => 'cs.jetsnet', 'email' => 'cs@jetsnet.id', 'phone' => '0811-0000-0002', 'role' => 'customer-service'],
            ['code' => 'USR-003', 'name' => 'Petugas NOC', 'username' => 'noc.jetsnet', 'email' => 'noc@jetsnet.id', 'phone' => '0811-0000-0003', 'role' => 'noc'],
            ['code' => 'USR-004', 'name' => 'Teknisi Lapangan', 'username' => 'teknisi.jetsnet', 'email' => 'teknisi@jetsnet.id', 'phone' => '0811-0000-0004', 'role' => 'teknisi'],
            ['code' => 'USR-005', 'name' => 'Collector Penagihan', 'username' => 'collector.jetsnet', 'email' => 'collector@jetsnet.id', 'phone' => '0811-0000-0005', 'role' => 'collector'],
            ['code' => 'USR-006', 'name' => 'Akun Uji Pelanggan', 'username' => 'pelanggan.demo', 'email' => 'pelanggan@jetsnet.id', 'phone' => '0811-0000-0006', 'role' => 'pelanggan'],
        ];

        $defaultPassword = Hash::make('password');

        foreach ($starterAccounts as $acc) {
            $user = User::withTrashed()->updateOrCreate(
                ['email' => $acc['email']],
                [
                    'code' => $acc['code'],
                    'name' => $acc['name'],
                    'username' => $acc['username'],
                    'phone' => $acc['phone'],
                    'status' => 'Aktif',
                    'password' => $defaultPassword,
                    'email_verified_at' => now(),
                    'deleted_at' => null,
                ]
            );

            $user->roles()->sync([$roleModels[$acc['role']]->id]);

            if ($acc['role'] === 'collector') {
                CollectorProfile::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    ['code' => 'COL-01', 'area' => 'Area Jember Kota', 'is_active' => true]
                );
            }
        }
    }
}
