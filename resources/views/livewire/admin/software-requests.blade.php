<div class="space-y-6">
    {{-- Formulario de solicitud (cualquier usuario) --}}
    <div class="rounded-2xl bg-white shadow-soft border px-5 py-4">
        <h2 class="text-lg font-semibold text-emerald-800 mb-2">
            Solicita nuevos módulos o mejoras
        </h2>
        <p class="text-slate-600 text-sm mb-3">
            Describe claramente el objetivo, proceso impactado y prioridad. Tu solicitud será revisada por el equipo TI.
        </p>

        <div class="space-y-2">
            <textarea wire:model.defer="body" rows="4"
                      class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500"
                      placeholder="Ej: Módulo para gestionar X, debe permitir Y, prioridad Z"></textarea>
            @error('body') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            <div class="flex items-center gap-2">
                <button class="btn-primary rounded-xl px-4 py-2" wire:click="submit" wire:loading.attr="disabled">
                    Enviar solicitud
                </button>
                <div wire:loading wire:target="submit" class="text-sm text-slate-500">Enviando…</div>
            </div>
        </div>
    </div>

    

    {{-- Tabla (solo TI) --}}
    @if(auth()->user()->hasAnyRole(['root','proyectos.interno']))
    {{-- Gráficas --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white shadow-soft border p-4">
            <h3 class="font-semibold text-slate-800 mb-2">Solicitudes por estatus</h3>
            <div id="req-status-chart" wire:ignore class="h-72"></div>
        </div>
        <div class="rounded-2xl bg-white shadow-soft border p-4">
            <h3 class="font-semibold text-slate-800 mb-2">Solicitudes por mes</h3>
            <div id="req-monthly-chart" wire:ignore class="h-72"></div>
        </div>
    </div>
        <div class="rounded-2xl bg-white shadow-soft border p-4 space-y-3">
            <div class="flex flex-col md:flex-row md:items-center gap-3">
                <div class="flex-1">
                    <input type="text" placeholder="Buscar por texto o autor…"
                           wire:model.live.debounce.300ms="search"
                           class="w-full rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500" />
                </div>

                <select wire:model.live="status"
                        class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                    <option value="">Todos los estatus</option>
                    <option value="nuevo">Nuevo</option>
                    <option value="en_progreso">En progreso</option>
                    <option value="resuelto">Resuelto</option>
                    <option value="rechazado">Rechazado</option>
                </select>

                <select wire:model="perPage"
                        class="rounded-xl border-slate-300 focus:border-primary-500 focus:ring-primary-500">
                    <option value="10">10 por página</option>
                    <option value="25">25 por página</option>
                    <option value="50">50 por página</option>
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-slate-500">
                            <th class="px-3 py-2">Fecha</th>
                            <th class="px-3 py-2">Usuario</th>
                            <th class="px-3 py-2">Solicitud</th>
                            <th class="px-3 py-2">Estatus</th>
                            <th class="px-3 py-2 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($rows as $r)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2">{{ optional($r->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2">{{ $r->author?->name ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    <div class="max-w-xl truncate" title="{{ $r->body }}">{{ $r->body }}</div>
                                </td>
                                <td class="px-3 py-2">
                                    @php
                                        $badge = [
                                            'nuevo'        => 'bg-sky-100 text-sky-700',
                                            'en_progreso'  => 'bg-amber-100 text-amber-700',
                                            'resuelto'     => 'bg-emerald-100 text-emerald-700',
                                            'rechazado'    => 'bg-rose-100 text-rose-700',
                                        ][$r->status] ?? 'bg-slate-100 text-slate-700';
                                        $label = [
                                            'nuevo'        => 'Nuevo',
                                            'en_progreso'  => 'En progreso',
                                            'resuelto'     => 'Resuelto',
                                            'rechazado'    => 'Rechazado',
                                        ][$r->status] ?? ucfirst($r->status);
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-xs {{ $badge }}">{{ $label }}</span>
                                </td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center justify-end gap-2">
                                        <select class="rounded-lg border-slate-300 text-sm"
                                                wire:change="updateStatus({{ $r->id }}, $event.target.value)">
                                            <option value="">Cambiar…</option>
                                            @foreach($statuses as $st)
                                                <option value="{{ $st }}">{{ $st }}</option>
                                            @endforeach
                                        </select>

                                        @role('root')
                                            <button
                                                onclick="confirm('¿Eliminar solicitud?') || event.stopImmediatePropagation()"
                                                wire:click="delete({{ $r->id }})"
                                                class="rounded-xl px-3 py-1.5 text-white"
                                                style="background:linear-gradient(135deg,#f97316,#fb923c)">
                                                Eliminar
                                            </button>
                                        @endrole
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-8 text-center text-slate-500">
                                    Sin resultados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $rows->onEachSide(1)->links() }}
        </div>
    @endif
</div>

{{-- ApexCharts (CDN) --}}
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
document.addEventListener('livewire:navigated', renderCharts);
document.addEventListener('livewire:update', renderCharts);
document.addEventListener('DOMContentLoaded', renderCharts);

function renderCharts() {
    const statusEl  = document.querySelector('#req-status-chart');
    const monthlyEl = document.querySelector('#req-monthly-chart');
    if (!statusEl || !monthlyEl) return;

    // data from backend
    const statusLabels  = @json($chartStatusLabels);
    const statusData    = @json($chartStatusData);
    const monthlyLabels = @json($chartMonthlyLabels);
    const monthlyData   = @json($chartMonthlyData);

    // Destroy existing charts if any
    if (statusEl.__apexChart) { statusEl.__apexChart.destroy(); }
    if (monthlyEl.__apexChart) { monthlyEl.__apexChart.destroy(); }

    // Donut
    const sChart = new ApexCharts(statusEl, {
        chart: { type: 'donut', height: 300 },
        series: statusData,
        labels: statusLabels,
        legend: { position: 'bottom' },
        dataLabels: { enabled: true },
        colors: ['#38bdf8','#f59e0b','#10b981','#ef4444'],
    });
    sChart.render().then(() => { statusEl.__apexChart = sChart; });

    // Area mensual
    const mChart = new ApexCharts(monthlyEl, {
        chart: { type: 'area', height: 300, toolbar: { show: false } },
        series: [{ name: 'Solicitudes', data: monthlyData }],
        xaxis: { categories: monthlyLabels },
        stroke: { curve: 'smooth' },
        dataLabels: { enabled: false }
    });
    mChart.render().then(() => { monthlyEl.__apexChart = mChart; });
}
</script>
@endpush