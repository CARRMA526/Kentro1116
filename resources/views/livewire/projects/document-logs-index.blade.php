<div class="p-6 space-y-4">
    <h1 class="text-xl font-semibold text-slate-800">Bitácora de documentos</h1>

    <div class="grid gap-3 md:grid-cols-4">
        <div>
            <label class="block text-xs text-slate-500 mb-1">Proyecto</label>
            <select wire:model.live="project_id" class="w-full border rounded px-2 py-1 text-sm">
                <option value="">Todos</option>
                @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Acción</label>
            <select wire:model.live="action" class="w-full border rounded px-2 py-1 text-sm">
                <option value="">Todas</option>
                @foreach($actions as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Usuario</label>
            <select wire:model.live="user_id" class="w-full border rounded px-2 py-1 text-sm">
                <option value="">Todos</option>
                @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">Buscar en ruta</label>
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="carpeta/archivo..."
                   class="w-full border rounded px-2 py-1 text-sm">
        </div>
    </div>

    <div class="rounded-lg border bg-white overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2 text-left">Fecha</th>
                    <th class="px-3 py-2 text-left">Proyecto</th>
                    <th class="px-3 py-2 text-left">Usuario</th>
                    <th class="px-3 py-2 text-left">Acción</th>
                    <th class="px-3 py-2 text-left">Ruta</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-3 py-2">{{ $log->project?->name }}</td>
                        <td class="px-3 py-2">{{ $log->user?->name ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $log->action }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $log->path }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Sin registros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $logs->links() }}</div>
</div>
