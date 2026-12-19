<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\NetworkDevice;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalCustomers = Customer::query()->count();
        $activeCustomers = Customer::query()->where('status', 'Aktif')->count();
        $suspendedCustomers = Customer::query()->where('status', 'Isolir')->count();
        $totalSubscriptions = Subscription::query()->count();

        $now = now();
        $monthlyRevenue = (int) Payment::query()
            ->where('status', 'Terverifikasi')
            ->whereYear('paid_at', $now->year)
            ->whereMonth('paid_at', $now->month)
            ->sum('amount');

        $unpaidAmount = (int) Invoice::query()
            ->whereIn('status', ['Belum Dibayar', 'Terlambat', 'Menunggu Verifikasi'])
            ->sum('total');

        $baseStats = [
            'total_customers' => number_format($totalCustomers, 0, ',', '.'),
            'active_customers' => number_format($activeCustomers, 0, ',', '.'),
            'suspended_customers' => number_format($suspendedCustomers, 0, ',', '.'),
            'total_subscriptions' => number_format($totalSubscriptions, 0, ',', '.'),
            'monthly_revenue' => $this->formatShortCurrency($monthlyRevenue),
            'unpaid_invoices' => $this->formatShortCurrency($unpaidAmount),
        ];

        $periods = [
            'bulan_ini' => $this->buildPeriodSeries($now->copy()->translatedFormat('F Y') . ' (Bulan Ini)', 1, $baseStats, $totalCustomers),
            '6_bulan' => $this->buildPeriodSeries('6 Bulan Terakhir', 6, $baseStats, $totalCustomers),
            '12_bulan' => $this->buildPeriodSeries('12 Bulan Terakhir', 12, $baseStats, $totalCustomers),
        ];

        $networkSummary = [
            'total' => NetworkDevice::query()->count(),
            'online' => NetworkDevice::query()->where('status', 'Online')->count(),
            'offline' => NetworkDevice::query()->where('status', 'Offline')->count(),
            'trouble' => NetworkDevice::query()->where('status', 'Bermasalah')->count(),
        ];

        $ticketSummary = [
            'total' => Ticket::query()->count(),
            'open' => Ticket::query()->whereIn('status', ['Baru', 'Diproses', 'Menunggu'])->count(),
        ];

        $recentPayments = Payment::query()
            ->with('customer')
            ->latest('paid_at')
            ->limit(4)
            ->get()
            ->map(fn (Payment $p) => [
                'customer_name' => $p->customer?->name ?? '-',
                'method' => $p->method,
                'amount' => $p->amount,
                'status' => $p->status,
            ])
            ->values()
            ->all();

        $latestCustomers = Customer::query()
            ->withCount('subscriptions')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Customer $c) => [
                'id' => $c->code,
                'name' => $c->name,
                'phone' => $c->phone,
                'subscription_count' => $c->subscriptions_count,
                'status' => $c->status,
            ])
            ->values()
            ->all();

        $latestInvoices = Invoice::query()
            ->with('customer')
            ->latest('issued_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Invoice $inv) => [
                'invoice_number' => $inv->invoice_number,
                'customer_name' => $inv->customer?->name ?? '-',
                'total' => $inv->total,
                'status' => $inv->status,
            ])
            ->values()
            ->all();

        $recentActivities = AuditLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log) => [
                'time' => $log->created_at?->format('d M Y H:i') ?? '-',
                'actor' => $log->user?->name ?? 'Sistem',
                'module' => strtoupper($log->module),
                'description' => ucfirst($log->action) . ($log->new_values ? ' — ' . json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : ''),
                'status' => str_contains($log->action, 'delete') || str_contains($log->action, 'reject') ? 'Peringatan' : 'Sukses',
            ])
            ->values()
            ->all();

        return view('dashboard.index', [
            'periods' => $periods,
            'networkSummary' => $networkSummary,
            'ticketSummary' => $ticketSummary,
            'recentPayments' => $recentPayments,
            'latestCustomers' => $latestCustomers,
            'latestInvoices' => $latestInvoices,
            'recentActivities' => $recentActivities,
        ]);
    }

    private function buildPeriodSeries(string $label, int $monthsCount, array $baseStats, int $totalCustomers): array
    {
        $categories = [];
        $revenue = [];
        $billed = [];
        $paid = [];
        $growth = [];

        if ($monthsCount === 1) {
            $categories = ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'];
            $start = now()->startOfMonth();
            for ($w = 0; $w < 4; $w++) {
                $from = $start->copy()->addDays($w * 7);
                $to = $w === 3 ? now()->endOfMonth() : $from->copy()->addDays(6)->endOfDay();

                $wPaid = (int) Payment::query()->where('status', 'Terverifikasi')->whereBetween('paid_at', [$from, $to])->sum('amount');
                $wBilled = (int) Invoice::query()->whereBetween('issued_at', [$from->format('Y-m-d'), $to->format('Y-m-d')])->sum('total');

                $revenue[] = $wPaid;
                $paid[] = $wPaid;
                $billed[] = $wBilled;
                $growth[] = Customer::query()->where('status', 'Aktif')->where('joined_at', '<=', $to->format('Y-m-d'))->count();
            }
        } else {
            for ($i = $monthsCount - 1; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $categories[] = $dt->translatedFormat('M');
                $mPaid = (int) Payment::query()->where('status', 'Terverifikasi')->whereYear('paid_at', $dt->year)->whereMonth('paid_at', $dt->month)->sum('amount');
                $mBilled = (int) Invoice::query()->where('year', $dt->year)->where('month', $dt->month)->sum('total');

                $revenue[] = $mPaid;
                $paid[] = $mPaid;
                $billed[] = $mBilled;
                $growth[] = Customer::query()->where('status', 'Aktif')->where('joined_at', '<=', $dt->endOfMonth()->format('Y-m-d'))->count() ?: $totalCustomers;
            }
        }

        $periodRevenueTotal = array_sum($revenue);
        $stats = $baseStats;
        $stats['monthly_revenue'] = $this->formatShortCurrency($periodRevenueTotal);

        return [
            'label' => $label,
            'stats' => $stats,
            'categories' => $categories,
            'revenue' => $revenue,
            'customer_growth' => $growth,
            'billed' => $billed,
            'paid' => $paid,
        ];
    }

    private function formatShortCurrency(int $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return 'Rp ' . number_format($amount / 1_000_000_000, 2, ',', '.') . ' M';
        }
        if ($amount >= 1_000_000) {
            return 'Rp ' . number_format($amount / 1_000_000, 1, ',', '.') . ' Jt';
        }

        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
