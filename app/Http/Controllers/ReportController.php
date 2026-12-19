<?php

namespace App\Http\Controllers;

use App\Models\CollectionTask;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\NetworkDevice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $customers = Customer::query()->orderByDesc('id')->get();
        $subscriptions = Subscription::query()->with(['customer', 'package'])->orderByDesc('id')->get();
        $invoices = Invoice::query()->with('customer')->orderByDesc('issued_at')->get();
        $payments = Payment::query()->with(['customer', 'invoice'])->orderByDesc('paid_at')->get();
        $tasks = CollectionTask::query()->with(['customer', 'invoice', 'collector'])->orderByDesc('id')->get();
        $tickets = Ticket::query()->with(['customer', 'technician'])->orderByDesc('reported_at')->get();
        $devices = NetworkDevice::query()->orderBy('code')->get();
        $packages = Package::query()->withCount('subscriptions')->get();

        $monthCats = [];
        $monthRevenue = [];
        $monthCustGrowth = [];
        $revRows = [];

        for ($i = 5; $i >= 0; $i--) {
            $dt = Carbon::now()->subMonths($i);
            $monthCats[] = $dt->translatedFormat('M');
            $billed = (int) Invoice::query()->where('year', $dt->year)->where('month', $dt->month)->sum('total');
            $paid = (int) Payment::query()->where('status', 'Terverifikasi')->whereYear('paid_at', $dt->year)->whereMonth('paid_at', $dt->month)->sum('amount');
            $expense = (int) Expense::query()->whereYear('expense_date', $dt->year)->whereMonth('expense_date', $dt->month)->sum('amount');

            $monthRevenue[] = round($paid / 1_000_000, 2);
            $monthCustGrowth[] = Customer::query()->where('joined_at', '<=', $dt->endOfMonth()->format('Y-m-d'))->count();

            $ratio = $billed > 0 ? round(($paid / $billed) * 100, 1) . '%' : '0%';
            $revRows[] = [
                $dt->translatedFormat('F Y'),
                'Rp ' . number_format($billed, 0, ',', '.'),
                'Rp ' . number_format($paid, 0, ',', '.'),
                'Rp ' . number_format($expense, 0, ',', '.'),
                $ratio,
            ];
        }

        $totalPaidAll = (int) $payments->where('status', 'Terverifikasi')->sum('amount');
        $arrearsInvoices = $invoices->whereIn('status', ['Belum Dibayar', 'Terlambat']);

        $reports = [
            'pelanggan' => [
                'title' => 'Laporan Pelanggan',
                'subtitle' => 'Rekap pertumbuhan dan status seluruh pelanggan terdaftar di MySQL.',
                'stats' => [
                    ['label' => 'Total Pelanggan', 'value' => (string) $customers->count()],
                    ['label' => 'Aktif', 'value' => (string) $customers->where('status', 'Aktif')->count()],
                    ['label' => 'Isolir', 'value' => (string) $customers->where('status', 'Isolir')->count()],
                    ['label' => 'Bisnis / Korporat', 'value' => (string) $customers->where('type', 'Bisnis')->count()],
                ],
                'chart' => ['type' => 'bar', 'label' => 'Akumulasi Pelanggan', 'categories' => $monthCats, 'data' => $monthCustGrowth],
                'columns' => ['Kode', 'Nama Pelanggan', 'Tipe', 'Tgl Bergabung', 'Status'],
                'rows' => $customers->map(fn (Customer $c) => [$c->code, $c->name, $c->type, $c->joined_at?->format('Y-m-d') ?? '-', $c->status])->values()->all(),
            ],
            'subscription' => [
                'title' => 'Laporan Langganan',
                'subtitle' => 'Distribusi layanan per titik instalasi dan paket bandwidth.',
                'stats' => [
                    ['label' => 'Total Langganan', 'value' => (string) $subscriptions->count()],
                    ['label' => 'Aktif', 'value' => (string) $subscriptions->where('status', 'Aktif')->count()],
                    ['label' => 'Suspend / Expired', 'value' => (string) $subscriptions->whereIn('status', ['Suspend', 'Expired'])->count()],
                    ['label' => 'MRR Aktif', 'value' => 'Rp ' . number_format($subscriptions->where('status', 'Aktif')->sum('price'), 0, ',', '.')],
                ],
                'chart' => [
                    'type' => 'bar',
                    'label' => 'Jumlah Layanan',
                    'categories' => $packages->pluck('name')->all() ?: ['Belum ada paket'],
                    'data' => $packages->pluck('subscriptions_count')->all() ?: [0],
                ],
                'columns' => ['Kode Langganan', 'Pelanggan', 'Paket', 'Mulai', 'Status'],
                'rows' => $subscriptions->map(fn (Subscription $s) => [$s->code, $s->customer?->name ?? '-', $s->package?->name ?? '-', $s->start_date?->format('Y-m-d') ?? '-', $s->status])->values()->all(),
            ],
            'pendapatan' => [
                'title' => 'Laporan Pendapatan',
                'subtitle' => 'Akumulasi pemasukan terverifikasi vs pengeluaran operasional 6 bulan terakhir.',
                'stats' => [
                    ['label' => 'Total Terverifikasi', 'value' => 'Rp ' . number_format($totalPaidAll, 0, ',', '.')],
                    ['label' => 'Rata-rata / Pelanggan', 'value' => 'Rp ' . number_format($customers->count() > 0 ? intval($totalPaidAll / $customers->count()) : 0, 0, ',', '.')],
                    ['label' => 'Pengeluaran Tercatat', 'value' => 'Rp ' . number_format(Expense::query()->sum('amount'), 0, ',', '.')],
                    ['label' => 'Invoice Lunas', 'value' => (string) $invoices->where('status', 'Lunas')->count()],
                ],
                'chart' => ['type' => 'area', 'label' => 'Pendapatan (Rp Juta)', 'categories' => $monthCats, 'data' => $monthRevenue],
                'columns' => ['Periode', 'Total Tagihan', 'Tertagih', 'Pengeluaran', 'Rasio'],
                'rows' => array_reverse($revRows),
            ],
            'tagihan' => [
                'title' => 'Laporan Tagihan',
                'subtitle' => 'Status seluruh invoice periode & manual.',
                'stats' => [
                    ['label' => 'Total Invoice', 'value' => (string) $invoices->count()],
                    ['label' => 'Lunas', 'value' => (string) $invoices->where('status', 'Lunas')->count()],
                    ['label' => 'Belum Dibayar', 'value' => (string) $invoices->where('status', 'Belum Dibayar')->count()],
                    ['label' => 'Terlambat', 'value' => (string) $invoices->where('status', 'Terlambat')->count()],
                ],
                'chart' => [
                    'type' => 'bar',
                    'label' => 'Jumlah Invoice',
                    'categories' => ['Lunas', 'Belum Bayar', 'Verifikasi', 'Terlambat', 'Batal'],
                    'data' => [
                        $invoices->where('status', 'Lunas')->count(),
                        $invoices->where('status', 'Belum Dibayar')->count(),
                        $invoices->where('status', 'Menunggu Verifikasi')->count(),
                        $invoices->where('status', 'Terlambat')->count(),
                        $invoices->where('status', 'Dibatalkan')->count(),
                    ],
                ],
                'columns' => ['No. Invoice', 'Pelanggan', 'Periode', 'Total', 'Status'],
                'rows' => $invoices->map(fn (Invoice $i) => [$i->invoice_number, $i->customer?->name ?? '-', $i->period_label, 'Rp ' . number_format($i->total, 0, ',', '.'), $i->status])->values()->all(),
            ],
            'pembayaran' => [
                'title' => 'Laporan Pembayaran',
                'subtitle' => 'Rekap transaksi masuk menurut kanal pembayaran.',
                'stats' => [
                    ['label' => 'Total Transaksi', 'value' => (string) $payments->count()],
                    ['label' => 'Terverifikasi', 'value' => (string) $payments->where('status', 'Terverifikasi')->count()],
                    ['label' => 'Menunggu Verifikasi', 'value' => (string) $payments->where('status', 'Menunggu Verifikasi')->count()],
                    ['label' => 'Nominal Terverifikasi', 'value' => 'Rp ' . number_format($totalPaidAll, 0, ',', '.')],
                ],
                'chart' => [
                    'type' => 'bar',
                    'label' => 'Transaksi',
                    'categories' => ['Transfer Bank', 'QRIS', 'Tunai', 'E-Wallet'],
                    'data' => [
                        $payments->where('method', 'Transfer Bank')->count(),
                        $payments->where('method', 'QRIS')->count(),
                        $payments->where('method', 'Tunai')->count(),
                        $payments->where('method', 'E-Wallet')->count(),
                    ],
                ],
                'columns' => ['Kode Bayar', 'Invoice', 'Pelanggan', 'Metode', 'Jumlah'],
                'rows' => $payments->map(fn (Payment $p) => [$p->code, $p->invoice?->invoice_number ?? '-', $p->customer?->name ?? '-', $p->method, 'Rp ' . number_format($p->amount, 0, ',', '.')])->values()->all(),
            ],
            'tunggakan' => [
                'title' => 'Laporan Tunggakan',
                'subtitle' => 'Daftar tagihan jatuh tempo yang belum diselesaikan pelanggan.',
                'stats' => [
                    ['label' => 'Invoice Menunggak', 'value' => (string) $arrearsInvoices->count()],
                    ['label' => 'Terlambat', 'value' => (string) $invoices->where('status', 'Terlambat')->count()],
                    ['label' => 'Nominal Tunggakan', 'value' => 'Rp ' . number_format($arrearsInvoices->sum('total'), 0, ',', '.')],
                    ['label' => 'Layanan Suspend', 'value' => (string) $subscriptions->where('status', 'Suspend')->count()],
                ],
                'chart' => [
                    'type' => 'bar',
                    'label' => 'Jumlah Invoice',
                    'categories' => ['Belum Dibayar', 'Terlambat'],
                    'data' => [$invoices->where('status', 'Belum Dibayar')->count(), $invoices->where('status', 'Terlambat')->count()],
                ],
                'columns' => ['No. Invoice', 'Pelanggan', 'Jatuh Tempo', 'Nominal', 'Status'],
                'rows' => $arrearsInvoices->map(fn (Invoice $i) => [$i->invoice_number, $i->customer?->name ?? '-', $i->due_date->format('Y-m-d'), 'Rp ' . number_format($i->total, 0, ',', '.'), $i->status])->values()->all(),
            ],
            'collector' => [
                'title' => 'Laporan Penagihan Collector',
                'subtitle' => 'Evaluasi efektivitas kunjungan collector lapangan.',
                'stats' => [
                    ['label' => 'Total Tugas', 'value' => (string) $tasks->count()],
                    ['label' => 'Berhasil Ditagih', 'value' => (string) $tasks->where('status', 'Berhasil Ditagih')->count()],
                    ['label' => 'Janji Pembayaran', 'value' => (string) $tasks->where('status', 'Janji Pembayaran')->count()],
                    ['label' => 'Gagal Ditagih', 'value' => (string) $tasks->where('status', 'Gagal Ditagih')->count()],
                ],
                'chart' => [
                    'type' => 'bar',
                    'label' => 'Jumlah Tugas',
                    'categories' => ['Berhasil', 'Janji Bayar', 'Dikunjungi', 'Belum', 'Gagal'],
                    'data' => [
                        $tasks->where('status', 'Berhasil Ditagih')->count(),
                        $tasks->where('status', 'Janji Pembayaran')->count(),
                        $tasks->where('status', 'Sudah Dikunjungi')->count(),
                        $tasks->where('status', 'Belum Dikunjungi')->count(),
                        $tasks->where('status', 'Gagal Ditagih')->count(),
                    ],
                ],
                'columns' => ['ID Tugas', 'Pelanggan', 'Collector', 'Nominal', 'Status'],
                'rows' => $tasks->map(fn (CollectionTask $t) => [$t->code, $t->customer?->name ?? '-', $t->collector?->name ?? '-', 'Rp ' . number_format($t->invoice?->total ?? 0, 0, ',', '.'), $t->status])->values()->all(),
            ],
            'gangguan' => [
                'title' => 'Laporan Gangguan',
                'subtitle' => 'Analisis kategori keluhan pelanggan dan penanganan teknisi.',
                'stats' => [
                    ['label' => 'Total Tiket', 'value' => (string) $tickets->count()],
                    ['label' => 'Tiket Terbuka', 'value' => (string) $tickets->whereIn('status', ['Baru', 'Diproses', 'Menunggu'])->count()],
                    ['label' => 'Selesai / Ditutup', 'value' => (string) $tickets->whereIn('status', ['Selesai', 'Ditutup'])->count()],
                    ['label' => 'Prioritas Darurat', 'value' => (string) $tickets->where('priority', 'Darurat')->count()],
                ],
                'chart' => [
                    'type' => 'bar',
                    'label' => 'Jumlah Tiket',
                    'categories' => ['Internet Lambat', 'Tidak Ada Koneksi', 'Perangkat', 'Kabel', 'Lainnya'],
                    'data' => [
                        $tickets->where('category', 'Internet Lambat')->count(),
                        $tickets->where('category', 'Tidak Ada Koneksi')->count(),
                        $tickets->where('category', 'Gangguan Perangkat')->count(),
                        $tickets->where('category', 'Gangguan Kabel')->count(),
                        $tickets->where('category', 'Permintaan Bantuan Lainnya')->count(),
                    ],
                ],
                'columns' => ['No. Tiket', 'Pelanggan', 'Kategori', 'Teknisi', 'Status'],
                'rows' => $tickets->map(fn (Ticket $t) => [$t->code, $t->customer?->name ?? '-', $t->category, $t->technician?->name ?? 'Belum Ditugaskan', $t->status])->values()->all(),
            ],
            'jaringan' => [
                'title' => 'Laporan Perangkat Jaringan',
                'subtitle' => 'Inventaris status router, switch, access point, dan server.',
                'stats' => [
                    ['label' => 'Total Perangkat', 'value' => (string) $devices->count()],
                    ['label' => 'Online', 'value' => (string) $devices->where('status', 'Online')->count()],
                    ['label' => 'Bermasalah', 'value' => (string) $devices->where('status', 'Bermasalah')->count()],
                    ['label' => 'Offline', 'value' => (string) $devices->where('status', 'Offline')->count()],
                ],
                'chart' => [
                    'type' => 'bar',
                    'label' => 'Perangkat',
                    'categories' => ['Router', 'Switch', 'AP', 'Server'],
                    'data' => [
                        $devices->where('type', 'Router')->count(),
                        $devices->where('type', 'Switch')->count(),
                        $devices->where('type', 'Access Point')->count(),
                        $devices->where('type', 'Server')->count(),
                    ],
                ],
                'columns' => ['Nama Perangkat', 'Jenis', 'IP Address', 'Lokasi', 'Status'],
                'rows' => $devices->map(fn (NetworkDevice $d) => [$d->name, $d->type, $d->ip_address, $d->location ?? '-', $d->status])->values()->all(),
            ],
        ];

        return view('reports.index', [
            'reports' => $reports,
        ]);
    }
}
