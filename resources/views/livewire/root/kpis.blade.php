<div class="space-y-6">
  <h1 class="text-2xl font-bold">KPIs de Plataforma</h1>

  {{-- Cards rápidas --}}
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <x-kpi label="Pruebas abiertas" :value="$extras['open_tests'] ?? 0" />
    <x-kpi label="Cerradas (7 días)" :value="$extras['closed_last_7'] ?? 0" />
    <x-kpi label="Tiempo medio cierre (h)" :value="$extras['avg_close_hours'] ?? 0" />
    <x-kpi label="Jobs fallidos" :value="$extras['failed_jobs'] ?? 0" danger="{{ ($extras['failed_jobs'] ?? 0) > 0 }}" />
  </div>

  {{-- 1) Top tablas --}}
  <div class="bg-white rounded-xl border p-4">
    <h2 class="font-semibold mb-2">Top 15 tablas por filas</h2>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="text-slate-500">
          <tr><th class="text-left py-2">Tabla</th><th class="text-right">Filas</th></tr>
        </thead>
        <tbody class="divide-y">
          @foreach($topTables as $t)
            <tr>
              <td class="py-1">{{ $t['table'] }}</td>
              <td class="py-1 text-right font-mono">{{ number_format($t['rows']) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  {{-- 2) Uso de storage --}}
  <div class="bg-white rounded-xl border p-4">
    <h2 class="font-semibold mb-2">Uso de almacenamiento</h2>
    <ul class="list-disc pl-5">
      @foreach($storageUsage as $d)
        <li><span class="font-medium">{{ $d['disk'] }}:{{ $d['path'] }}</span> — {{ $d['human'] }} ({{ number_format($d['bytes']) }} bytes)</li>
      @endforeach
    </ul>
  </div>

  {{-- 3) Usuarios por día --}}
  <div class="bg-white rounded-xl border p-4">
    <h2 class="font-semibold mb-2">Usuarios creados por día (60 días)</h2>
    <canvas id="usersChart" height="80"></canvas>
  </div>

  {{-- 4) Principales errores --}}
  <div class="bg-white rounded-xl border p-4">
    <h2 class="font-semibold mb-2">Principales errores en logs</h2>
    @if(empty($topLogErrors))
      <p class="text-slate-500 text-sm">Sin errores detectados en los últimos logs.</p>
    @else
      <ol class="space-y-1">
        @foreach($topLogErrors as $e)
          <li class="flex items-start gap-2">
            <span class="inline-flex w-8 justify-end font-mono">{{ $e['count'] }}</span>
            <span class="text-slate-700">{{ $e['message'] }}</span>
          </li>
        @endforeach
      </ol>
    @endif
  </div>
</div>

{{-- Componente de card KPI muy simple --}}
@once
  @push('components')
    @php /* Si usas Blade components reales, muévelos a resources/views/components */ @endphp
  @endpush
@endonce

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    (function(){
      const ctx = document.getElementById('usersChart');
      if (!ctx) return;
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: @json($usersPerDay['labels'] ?? []),
          datasets: [{ label: 'Usuarios', data: @json($usersPerDay['data'] ?? []), tension: .25 }]
        },
        options: {
          responsive: true,
          scales:{ y:{ beginAtZero:true, ticks:{ precision:0 } } }
        }
      });
    })();
  </script>
@endpush