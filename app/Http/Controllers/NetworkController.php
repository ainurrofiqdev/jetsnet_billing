<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\NetworkDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NetworkController extends Controller
{
    public function index(): View
    {
        $devices = NetworkDevice::query()
            ->orderBy('code')
            ->get()
            ->map(fn (NetworkDevice $d) => $this->formatDevice($d))
            ->values()
            ->all();

        return view('network.index', [
            'devices' => $devices,
            'actorName' => Auth::user()?->name ?? 'Admin',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:Router,Switch,Access Point,Server'],
            'ip_address' => ['required', 'ip'],
            'location' => ['required', 'string', 'max:160'],
        ]);

        $code = 'DEV-' . str_pad((string) (NetworkDevice::withTrashed()->count() + 1), 3, '0', STR_PAD_LEFT);

        $dev = NetworkDevice::query()->create([
            'code' => $code,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'ip_address' => $validated['ip_address'],
            'location' => $validated['location'],
            'status' => 'Online',
            'last_seen_at' => now(),
            'uptime_text' => 'Baru ditambahkan',
            'cpu_load' => 0,
            'memory_usage' => 0,
        ]);

        AuditLog::query()->create([
            'user_id' => Auth::id(),
            'module' => 'network',
            'action' => 'device_created',
            'auditable_type' => NetworkDevice::class,
            'auditable_id' => $dev->id,
            'new_values' => ['code' => $code, 'name' => $dev->name, 'ip' => $dev->ip_address],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Perangkat {$dev->name} ({$dev->code}) berhasil ditambahkan ke MySQL.",
            'item' => $this->formatDevice($dev),
        ], 201);
    }

    public function addNote(Request $request, string $code): JsonResponse
    {
        $dev = NetworkDevice::query()->where('code', $code)->firstOrFail();
        $validated = $request->validate(['note' => ['required', 'string', 'max:500']]);
        $author = Auth::user()?->name ?? 'Teknisi';
        $entry = now()->format('d M Y H:i') . " | {$author}: {$validated['note']}";
        $existing = $dev->notes ? $entry . "\n" . $dev->notes : $entry;
        $dev->update(['notes' => $existing]);

        return response()->json([
            'ok' => true,
            'message' => 'Catatan teknisi disimpan.',
            'note' => ['author' => $author, 'time' => now()->format('d M Y H:i'), 'text' => $validated['note']],
        ]);
    }

    private function formatDevice(NetworkDevice $d): array
    {
        $notes = [];
        if ($d->notes) {
            foreach (explode("\n", $d->notes) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                if (str_contains($line, ' | ') && str_contains($line, ': ')) {
                    [$time, $rest] = explode(' | ', $line, 2);
                    [$author, $text] = explode(': ', $rest, 2);
                    $notes[] = ['author' => $author, 'time' => $time, 'text' => $text];
                } else {
                    $notes[] = ['author' => 'Teknisi', 'time' => $d->updated_at?->format('d M Y') ?? '-', 'text' => $line];
                }
            }
        }

        return [
            'id' => $d->code,
            'name' => $d->name,
            'type' => $d->type,
            'ip_address' => $d->ip_address,
            'location' => $d->location ?? '-',
            'status' => $d->status,
            'last_seen' => $d->last_seen_at?->diffForHumans() ?? '-',
            'uptime' => $d->uptime_text ?? '-',
            'cpu_load' => $d->cpu_load . '%',
            'memory_usage' => $d->memory_usage . '%',
            'incidents' => [],
            'notes' => $notes,
        ];
    }
}
