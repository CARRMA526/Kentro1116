<div class="space-y-4">

  {{-- Título --}}
  <div class="flex items-center gap-3">
    <h2 class="text-xl font-bold">KPI Proyectos</h2>
  </div>

  {{-- Filtros superiores --}}
  <div class="bg-white rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
    <div>
      <label class="block text-xs text-slate-600">Proyecto</label>
      <select class="w-full h-10 rounded-xl border border-slate-300"
              wire:model.live="project_id">
        <option value="">— Todos —</option>
        @foreach($projects as $p)
          <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="block text-xs text-slate-600">Desde</label>
      <input type="date" class="w-full h-10 rounded-xl border border-slate-300"
             wire:model.live="from">
    </div>
    <div>
      <label class="block text-xs text-slate-600">Hasta</label>
      <input type="date" class="w-full h-10 rounded-xl border border-slate-300"
             wire:model.live="to">
    </div>
    <div class="flex items-end">
      <div class="text-xs text-slate-500"></div>
    </div>
  </div>

  {{-- Contenedor charts + Loader --}}
  <div class="relative">

    {{-- Overlay de carga --}}
    <div wire:loading.flex
         class="absolute inset-0 z-10 bg-white/70 backdrop-blur-sm rounded-2xl border flex items-center justify-center">
      <div class="flex items-center gap-3">
        <svg class="animate-spin h-6 w-6 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
        </svg>
        <span class="text-sm font-semibold text-emerald-700">Analizando datos...</span>
      </div>
    </div>

    {{-- Charts (controlados por Alpine/Apex) --}}
    <div wire:ignore
         x-data="projectsKpi(@js($payload))"
         x-init="$nextTick(() => init())"
         @kpi-projects-updated.window="update($event.detail.payload)"
         class="space-y-8">

      {{-- KPIs numéricos rápidos --}}
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-xs text-slate-500 font-semibold">WIP actual</div>
          <div class="text-3xl font-bold text-emerald-700" x-text="data.cards?.wip ?? 0"></div>
          <p class="mt-1 text-[11px] text-slate-500">
            Tareas en curso: <i>En Progreso, En pruebas</i> o <i>Retrasada</i>.
          </p>
        </div>
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-xs text-slate-500 font-semibold">Backlog</div>
          <div class="text-3xl font-bold text-emerald-700" x-text="data.cards?.backlog ?? 0"></div>
          <p class="mt-1 text-[11px] text-slate-500">
            Tareas aún no iniciadas (estado <i>Pendiente</i>) dentro del rango.
          </p>
        </div>
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-xs text-slate-500 font-semibold">Tareas (rango)</div>
          <div class="text-3xl font-bold text-emerald-700" x-text="data.cards?.total ?? 0"></div>
          <p class="mt-1 text-[11px] text-slate-500">
            Total de tareas creadas entre <i>Desde</i> y <i>Hasta</i>.
          </p>
        </div>
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-xs text-slate-500 font-semibold">Retraso promedio</div>
          <div class="text-3xl font-bold text-emerald-700">
            <span x-text="(data.cards?.avgDelayDays ?? 0) + ' d'"></span>
          </div>
          <p class="mt-1 text-[11px] text-slate-500">
            Días de atraso promedio considerando tareas vencidas y las que se cerraron después de su fecha compromiso.
          </p>
        </div>
      </div>

      {{-- Manómetros (radialBar) --}}
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">Avance ponderado (tareas)</div>
          <div x-ref="g_tasks" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Promedio de avance de tareas considerando su <i>peso</i> (weight). Mide progreso real del trabajo.
          </p>
        </div>
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">Avance ponderado (hitos)</div>
          <div x-ref="g_milestones" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Avance por hito ponderado por su peso. Si los hitos no tienen peso, usa el avance por tareas.
          </p>
        </div>
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">% tareas a tiempo</div>
          <div x-ref="g_ontime" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Porcentaje de tareas <i>Completado</i> cuya fecha de cierre no superó su <i>due_date</i>.
          </p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">% tareas vencidas</div>
          <div x-ref="g_overdue" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Porcentaje de tareas abiertas cuyo <i>due_date</i> ya pasó. Señal de riesgo de plazo.
          </p>
        </div>
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">% sin due_date</div>
          <div x-ref="g_nodue" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Proporción de tareas sin fecha compromiso. Menor es mejor (planificación más clara).
          </p>
        </div>
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">% en pruebas</div>
          <div x-ref="g_inqa" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Porcentaje de tareas en estado <i>En pruebas</i>. Ayuda a ver carga/colapso en QA.
          </p>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">% sin responsable</div>
          <div x-ref="g_noassignee" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Proporción de tareas sin persona asignada. Ideal mantenerlo cercano a 0%.
          </p>
        </div>

        {{-- Área apilada: evolución diaria simple --}}
        <div class="rounded-2xl border bg-white p-4">
          <div class="text-sm font-semibold mb-1">Evolución (creadas/día)</div>
          <div x-ref="area_daily" class="chart-host"></div>
          <p class="mt-2 text-[11px] text-slate-500">
            Tareas creadas por día, separando <i>Pendiente</i> y <i>En trabajo</i>, para ver tendencia de carga.
          </p>
        </div>
      </div>

    </div>
  </div>

  <style>
    .chart-host { width:100%; min-height: 240px; }
  </style>

  <script>
  // Paleta corporativa (verde)
  const C1 = '#16a34a', C2 = '#22c55e', C3 = '#84cc16', C4 = '#0ea5e9', C5 = '#ef4444', C6 = '#14b8a6';

  function radial(value, label='%') {
    return {
      chart: { type:'radialBar', height: 260, toolbar:{show:false}, parentHeightOffset:0 },
      series: [Math.max(0, Math.min(100, Number(value||0)))],
      plotOptions: {
        radialBar: {
          startAngle: -130, endAngle: 130,
          hollow: { size: '58%' },
          track: { background: '#f1f5f9' },
          dataLabels: {
            name: { show:false },
            value: { fontSize: '26px', formatter: (v) => `${Number(v).toFixed(0)}${label}` }
          }
        }
      },
      fill: { type:'gradient', gradient:{ shade:'light', shadeIntensity:0.35, gradientToColors:[C2], inverseColors:false, stops:[0, 90, 100] } },
      colors: [C1]
    };
  }

  function areaOptions(labels, sBacklog, sWip) {
    return {
      chart: { type:'area', height: 260, stacked:true, toolbar:{show:false}, parentHeightOffset:0, animations:{enabled:false} },
      series: [
        { name: 'Pendiente (creadas/día)', data: sBacklog, color: C3 },
        { name: 'En trabajo (creadas/día)', data: sWip,     color: C4 },
      ],
      dataLabels: { enabled:false },
      stroke: { curve: 'smooth' },
      xaxis: { categories: labels, labels:{ rotate: -35 } },
      yaxis: { labels: { formatter: v => Number(v).toFixed(0) } },
      grid: { padding:{ left:6, right:6 } },
      legend: { position: 'top' }
    };
  }

  function projectsKpi(initial){
    return {
      charts:{}, data: initial, _booted:false,
      init(){
        if (this._booted) return; this._booted = true;
        const mnt = (key, el, cfg) => { if(this.charts[key]){ try{ this.charts[key].destroy(); }catch(_){} } el.innerHTML=''; this.charts[key]=new ApexCharts(el, cfg); this.charts[key].render(); };

        mnt('g_tasks',      this.$refs.g_tasks,      radial(initial.gauges?.progressTasks, '%'));
        mnt('g_milestones', this.$refs.g_milestones, radial(initial.gauges?.progressMilestones, '%'));
        mnt('g_ontime',     this.$refs.g_ontime,     radial(initial.gauges?.pctOnTime, '%'));
        mnt('g_overdue',    this.$refs.g_overdue,    radial(initial.gauges?.pctOverdue, '%'));
        mnt('g_nodue',      this.$refs.g_nodue,      radial(initial.gauges?.pctNoDue, '%'));
        mnt('g_inqa',       this.$refs.g_inqa,       radial(initial.gauges?.pctInQa, '%'));
        mnt('g_noassignee', this.$refs.g_noassignee, radial(initial.gauges?.pctNoAssignee, '%'));
        mnt('area_daily',   this.$refs.area_daily,   areaOptions(initial.areaDaily?.labels||[], (initial.areaDaily?.series?.[0]?.data)||[], (initial.areaDaily?.series?.[1]?.data)||[]));
      },
      update(payload){
        this.data = payload;

        this.charts.g_tasks.updateSeries([payload.gauges.progressTasks], true);
        this.charts.g_milestones.updateSeries([payload.gauges.progressMilestones], true);
        this.charts.g_ontime.updateSeries([payload.gauges.pctOnTime], true);
        this.charts.g_overdue.updateSeries([payload.gauges.pctOverdue], true);
        this.charts.g_nodue.updateSeries([payload.gauges.pctNoDue], true);
        this.charts.g_inqa.updateSeries([payload.gauges.pctInQa], true);
        this.charts.g_noassignee.updateSeries([payload.gauges.pctNoAssignee], true);
        this.charts.area_daily.updateOptions({ xaxis: { categories: payload.areaDaily.labels } }, false, true);
        this.charts.area_daily.updateSeries(payload.areaDaily.series, true);
      }
    }
  }
  </script>
</div>