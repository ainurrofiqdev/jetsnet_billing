<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $all = Setting::query()->pluck('value', 'key')->all();
        $user = Auth::user();

        $settings = [
            'company_name' => $all['company_name'] ?? 'PT Jember Teknologi Solusi',
            'brand_name' => $all['brand_name'] ?? 'JetsNet ISP',
            'tagline' => $all['tagline'] ?? '',
            'npwp' => $all['npwp'] ?? '',
            'address' => $all['address'] ?? '',
            'timezone' => $all['timezone'] ?? 'Asia/Jakarta',
            'phone' => $all['phone'] ?? '',
            'whatsapp_noc' => $all['whatsapp_noc'] ?? '',
            'billing_email' => $all['billing_email'] ?? '',
            'website' => $all['website'] ?? '',
            'invoice_prefix' => $all['invoice_prefix'] ?? 'INV-',
            'default_due_day' => $all['default_due_day'] ?? '10',
            'tax_percent' => $all['tax_percent'] ?? '0',
            'bank_info' => $all['bank_info'] ?? '',
            'invoice_footer' => $all['invoice_footer'] ?? '',
        ];

        $notifPrefs = [
            'dueReminder' => ['label' => 'Pengingat Tagihan H-3 Jatuh Tempo', 'desc' => 'Tampilkan pengingat tagihan sebelum tanggal jatuh tempo.', 'enabled' => ($all['notif_due_reminder'] ?? '1') === '1'],
            'paymentAlert' => ['label' => 'Notifikasi Setoran Collector', 'desc' => 'Beri tahu Admin setiap ada bukti pembayaran baru.', 'enabled' => ($all['notif_payment_alert'] ?? '1') === '1'],
            'deviceOffline' => ['label' => 'Peringatan Perangkat Offline', 'desc' => 'Kirim alert NOC jika Router MikroTik atau Server tidak merespons.', 'enabled' => ($all['notif_device_offline'] ?? '1') === '1'],
            'ticketHigh' => ['label' => 'Prioritas Tiket Darurat', 'desc' => 'Sorot tiket gangguan prioritas tinggi atau darurat.', 'enabled' => ($all['notif_ticket_high'] ?? '1') === '1'],
        ];

        return view('settings.index', [
            'settings' => $settings,
            'notifPrefs' => $notifPrefs,
            'userProfile' => [
                'name' => $user?->name ?? '',
                'email' => $user?->email ?? '',
                'password' => '',
                'password_confirm' => '',
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $allowedKeys = [
            'company_name', 'brand_name', 'tagline', 'npwp', 'address', 'timezone',
            'phone', 'whatsapp_noc', 'billing_email', 'website',
            'invoice_prefix', 'default_due_day', 'tax_percent', 'bank_info', 'invoice_footer',
            'notif_due_reminder', 'notif_payment_alert', 'notif_device_offline', 'notif_ticket_high',
        ];

        $data = $request->only($allowedKeys);

        foreach ($data as $key => $val) {
            $group = match (true) {
                str_starts_with($key, 'notif_') => 'notifications',
                str_starts_with($key, 'invoice_') || in_array($key, ['default_due_day', 'tax_percent', 'bank_info'], true) => 'billing',
                default => 'company',
            };
            Setting::setValue($key, is_bool($val) ? ($val ? '1' : '0') : $val, $group);
        }

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'settings',
            'action' => 'updated',
            'new_values' => array_keys($data),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Pengaturan berhasil disimpan ke database.',
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return response()->json([
            'ok' => true,
            'message' => 'Profil akun Anda berhasil diperbarui.',
        ]);
    }
}
