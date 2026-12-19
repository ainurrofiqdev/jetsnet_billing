<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class OperationsAndSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['key' => 'company_name', 'value' => 'PT Jember Teknologi Solusi', 'group' => 'company'],
            ['key' => 'brand_name', 'value' => 'JetsNet ISP', 'group' => 'company'],
            ['key' => 'tagline', 'value' => 'Better Connection — Layanan Internet Fiber Optik', 'group' => 'company'],
            ['key' => 'npwp', 'value' => '', 'group' => 'company'],
            ['key' => 'address', 'value' => 'Jember, Jawa Timur', 'group' => 'company'],
            ['key' => 'timezone', 'value' => 'Asia/Jakarta', 'group' => 'company'],
            ['key' => 'phone', 'value' => '', 'group' => 'company'],
            ['key' => 'whatsapp_noc', 'value' => '', 'group' => 'company'],
            ['key' => 'billing_email', 'value' => 'billing@jetsnet.id', 'group' => 'company'],
            ['key' => 'website', 'value' => 'https://jetsnet.id', 'group' => 'company'],
            ['key' => 'invoice_prefix', 'value' => 'INV-', 'group' => 'billing'],
            ['key' => 'default_due_day', 'value' => 'tanggal_pasang', 'group' => 'billing'],
            ['key' => 'tax_percent', 'value' => '0', 'group' => 'billing'],
            ['key' => 'bank_info', 'value' => 'Silakan isi nomor rekening resmi perusahaan di menu Pengaturan.', 'group' => 'billing'],
            ['key' => 'invoice_footer', 'value' => 'Terima kasih telah menggunakan layanan internet PT Jember Teknologi Solusi (JetsNet).', 'group' => 'billing'],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value'], 'group' => $item['group']]
            );
        }
    }
}
