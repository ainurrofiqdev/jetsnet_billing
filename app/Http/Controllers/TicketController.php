<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(): View
    {
        $tickets = Ticket::query()
            ->with(['customer', 'subscription', 'technician', 'logs.actor'])
            ->orderByDesc('reported_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Ticket $t) => $this->formatTicket($t))
            ->values()
            ->all();

        $subscriptions = Subscription::query()
            ->with(['customer', 'package'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Subscription $s) => [
                'id' => $s->code,
                'customer_name' => $s->customer?->name ?? '-',
                'package_name' => $s->package?->name ?? '-',
            ])
            ->values()
            ->all();

        $technicians = User::query()
            ->where('status', 'Aktif')
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', ['teknisi', 'noc']))
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        return view('tickets.index', [
            'tickets' => $tickets,
            'subscriptions' => $subscriptions,
            'technicians' => $technicians,
        ]);
    }

    public function show(string $id): View
    {
        $ticket = Ticket::query()
            ->where('code', $id)
            ->with(['customer', 'subscription', 'technician', 'logs' => fn ($q) => $q->with('actor')->orderByDesc('logged_at')])
            ->firstOrFail();

        $technicians = User::query()
            ->where('status', 'Aktif')
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', ['teknisi', 'noc']))
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        return view('tickets.show', [
            'ticket' => $this->formatTicket($ticket),
            'technicians' => $technicians,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subscription_id' => ['required', 'string', 'exists:subscriptions,code'],
            'category' => ['required', 'string', 'max:64'],
            'priority' => ['required', 'in:Rendah,Sedang,Tinggi,Darurat'],
            'technician' => ['nullable', 'string'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $ticket = DB::transaction(function () use ($validated, $request) {
            $sub = Subscription::query()->with('customer')->where('code', $validated['subscription_id'])->firstOrFail();
            $tech = (! empty($validated['technician']) && $validated['technician'] !== 'Belum Ditugaskan')
                ? User::query()->where('name', $validated['technician'])->first()
                : null;

            $code = 'TKT-' . now()->format('Y') . '-' . str_pad((string) (Ticket::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

            $ticket = Ticket::query()->create([
                'code' => $code,
                'customer_id' => $sub->customer_id,
                'subscription_id' => $sub->id,
                'created_by' => Auth::id(),
                'assigned_technician_id' => $tech?->id,
                'category' => $validated['category'],
                'description' => $validated['description'],
                'priority' => $validated['priority'],
                'status' => $tech ? 'Diproses' : 'Baru',
                'reported_at' => now(),
            ]);

            TicketLog::query()->create([
                'ticket_id' => $ticket->id,
                'actor_id' => Auth::id(),
                'action' => 'create',
                'note' => 'Tiket gangguan dibuat oleh ' . (Auth::user()?->name ?? 'Sistem') . '.',
                'logged_at' => now(),
            ]);

            AuditLog::query()->create([
                'user_id' => Auth::id(),
                'module' => 'tickets',
                'action' => 'created',
                'auditable_type' => Ticket::class,
                'auditable_id' => $ticket->id,
                'new_values' => ['code' => $code, 'category' => $ticket->category],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);

            return $ticket->load(['customer', 'subscription', 'technician', 'logs.actor']);
        });

        return response()->json([
            'ok' => true,
            'message' => "Tiket {$ticket->code} berhasil dibuat.",
            'item' => $this->formatTicket($ticket),
        ], 201);
    }

    public function update(Request $request, string $code): JsonResponse
    {
        $ticket = Ticket::query()->where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'technician' => ['nullable', 'string'],
            'priority' => ['nullable', 'in:Rendah,Sedang,Tinggi,Darurat'],
            'status' => ['nullable', 'in:Baru,Diproses,Menunggu,Selesai,Ditutup'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($ticket, $validated) {
            $logMessages = [];
            $actionType = 'note';

            if (array_key_exists('technician', $validated)) {
                $tech = ($validated['technician'] && $validated['technician'] !== 'Belum Ditugaskan')
                    ? User::query()->where('name', $validated['technician'])->first()
                    : null;
                $ticket->assigned_technician_id = $tech?->id;
                $logMessages[] = 'Teknisi ditugaskan ke ' . ($tech?->name ?? 'Belum Ditugaskan') . '.';
                $actionType = 'assign';
            }

            if (! empty($validated['priority'])) {
                $ticket->priority = $validated['priority'];
                $logMessages[] = "Prioritas diubah menjadi {$validated['priority']}.";
            }

            if (! empty($validated['status'])) {
                $ticket->status = $validated['status'];
                if (in_array($validated['status'], ['Selesai', 'Ditutup'], true)) {
                    $ticket->resolved_at = now();
                }
                $logMessages[] = "Status tiket diperbarui menjadi {$validated['status']}.";
                $actionType = 'status';
            }

            if (! empty($validated['note'])) {
                $logMessages[] = $validated['note'];
            }

            $ticket->save();

            if (count($logMessages) > 0) {
                TicketLog::query()->create([
                    'ticket_id' => $ticket->id,
                    'actor_id' => Auth::id(),
                    'action' => $actionType,
                    'note' => implode(' ', $logMessages),
                    'logged_at' => now(),
                ]);
            }
        });

        $fresh = $ticket->fresh(['customer', 'subscription', 'technician', 'logs' => fn ($q) => $q->with('actor')->orderByDesc('logged_at')]);

        return response()->json([
            'ok' => true,
            'message' => "Tiket {$ticket->code} berhasil diperbarui.",
            'item' => $this->formatTicket($fresh),
        ]);
    }

    private function formatTicket(Ticket $t): array
    {
        return [
            'id' => $t->code,
            'customer_name' => $t->customer?->name ?? '-',
            'subscription_id' => $t->subscription?->code ?? '-',
            'category' => $t->category,
            'description' => $t->description,
            'reported_at' => $t->reported_at?->format('Y-m-d H:i') ?? '-',
            'technician' => $t->technician?->name ?? 'Belum Ditugaskan',
            'priority' => $t->priority,
            'status' => $t->status,
            'timeline' => $t->logs->map(fn (TicketLog $log) => [
                'time' => $log->logged_at?->format('d M Y H:i') ?? '-',
                'actor' => $log->actor?->name ?? 'Sistem',
                'action' => $log->note ?? '',
                'type' => $log->action,
            ])->values()->all(),
        ];
    }
}
