<div>
  {{-- Título --}}
  <h2 class="text-xl font-bold mb-4">KPI de Incidentes</h2>

  {{-- Filtros (Livewire) --}}
  <div class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-6 gap-3">
      <div>
        <label class="block text-xs text-slate-600">Almacén</label>
        <select class="w-full rounded-xl border-slate-300" wire:model.live="warehouse_id">
          <option value="">— Todos —</option>
          @foreach($warehouses as $w)
            @if($w['name'] !== 'Proyectos')
            <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
            @endif            
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-xs text-slate-600">Estado</label>
        <select class="w-full rounded-xl border-slate-300" wire:model.live="incident_status_id">
          <option value="">— Todos —</option>
          @foreach($statuses as $s)
            <option value="{{ $s['id'] }}">{{ $s['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-xs text-slate-600">Prioridad</label>
        <select class="w-full rounded-xl border-slate-300" wire:model.live="incident_priority_id">
          <option value="">— Todas —</option>
          @foreach($priorities as $p)
            <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-xs text-slate-600">Tipo</label>
        <select class="w-full rounded-xl border-slate-300" wire:model.live="incident_type_id">
          <option value="">— Todos —</option>
          @foreach($types as $t)
            <option value="{{ $t['id'] }}">{{ $t['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-xs text-slate-600">Responsable</label>
        <select class="w-full rounded-xl border-slate-300" wire:model.live="responsible_id">
          <option value="">— Todos —</option>
          @foreach($responsibles as $r)
            <option value="{{ $r['id'] }}">{{ $r['name'] }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="block text-xs text-slate-600">Flujo</label>
        <select class="w-full rounded-xl border-slate-300" wire:model.live="incident_flow_id">
          <option value="">— Todos —</option>
          @foreach($flows as $f)
            <option value="{{ $f['id'] }}">{{ $f['name'] }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
      <div>
        <label class="block text-xs text-slate-600">Desde</label>
        <input type="date" class="w-full rounded-xl border-slate-300" wire:model.live="from">
      </div>
      <div>
        <label class="block text-xs text-slate-600">Hasta</label>
        <input type="date" class="w-full rounded-xl border-slate-300" wire:model.live="to">
      </div>
      <div class="flex items-end">
      
      </div>
    </div>
  </div>

  {{-- CHARTS: aislados para que Livewire no los reinicialice --}}
  <div wire:ignore
       x-data="incidentsKpi(@js($payload))"
       x-init="$nextTick(() => init())"
       @kpi-incidents-updated.window="update($event.detail.payload)"
       class="space-y-10 mt-6">

    {{-- Fila 1: Creadores, Cerradores, Cerrados/Abiertos --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
      <div class="rounded-2xl border bg-white p-4">
        <div class="text-sm font-semibold mb-2">Creadores de Casos</div>
        <div x-ref="topCreators" class="chart-host"></div>
      </div>
      <div class="rounded-2xl border bg-white p-4">
        <div class="text-sm font-semibold mb-2">Cierre de Casos</div>
        <div x-ref="topClosers" class="chart-host"></div>
      </div>
      <div class="rounded-2xl border bg-white p-4">
        <div class="text-sm font-semibold mb-2">Cerrados vs. Abiertos</div>
        <div x-ref="openClosed" class="chart-host"></div>
      </div>
    </div>

    {{-- Fila 2: Responsable (dona), Estado (dona) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
      <div class="rounded-2xl border bg-white p-4">
        <div class="text-sm font-semibold mb-2">Incidentes por Responsable</div>
        <div x-ref="byResponsible" class="chart-host"></div>
      </div>
      <div class="rounded-2xl border bg-white p-4">
        <div class="text-sm font-semibold mb-2">Incidentes por Estado</div>
        <div x-ref="byStatus" class="chart-host"></div>
      </div>
    </div>

    {{-- Fila 3: Prioridad (dona) + Tipo (barras) + Almacén (barras) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
      <div class="rounded-2xl border bg-white p-4">
        <div class="text-sm font-semibold mb-2">Incidentes por Prioridad</div>
        <div x-ref="byPriority" class="chart-host"></div>
      </div>
      <div class="rounded-2xl border bg-white p-4 lg:col-span-1">
        <div class="text-sm font-semibold mb-2">Incidentes por Tipo</div>
        <div x-ref="byType" class="chart-host"></div>
      </div>
      <div class="rounded-2xl border bg-white p-4 lg:col-span-1">
        <div class="text-sm font-semibold mb-2">Incidentes por Almacén</div>
        <div x-ref="byWarehouse" class="chart-host"></div>
      </div>
    </div>
  </div>

<style>
  .chart-host { width: 100%; overflow: hidden; }
</style>

<script>
// ========= Helpers de layout/format =========
function calcBarHeight(n) { const row = 32, pad = 70; return Math.max(220, (n||0)*row + pad); }
function safeMax(arr, fb=1) { return Array.isArray(arr) && arr.length ? Math.max(...arr) : fb; }
function labelWithCount(labels, series) {
  return labels.map((l, i) => `${l} (${Number(series[i] ?? 0)})`);
}

// ========= Paletas (verde + acentos como en las capturas) =========
const GREEN_DARK = '#065f46';
const GREEN      = '#16a34a';
const GREEN_SOFT = '#84cc16';
const YELLOW     = '#eab308';
const TEAL       = '#14b8a6';
const BLUE       = '#0ea5e9';
const RED        = '#ef4444';
const GRAY       = '#94a3b8';

function donutColors(kind){
  switch(kind){
    case 'openClosed': return [GREEN, YELLOW];
    case 'priority':   return [RED, '#d9f99d', '#c7d2fe']; // Alta, Baja, Media (ejemplo)
    case 'status':     return [BLUE, TEAL, GREEN_SOFT, YELLOW, GRAY];
    case 'responsible':return ['#14532d','#16a34a','#84cc16','#a3e635','#d9f99d','#bbf7d0'];
    default:           return undefined;
  }
}

// ========= Opciones base =========
function donutOptions(labels, series, kind='default') {
  return {
    chart: { type:'donut', height: 280, toolbar: { show:false }, parentHeightOffset:0, redrawOnParentResize:true },
    labels,
    series,
    colors: donutColors(kind),
    legend: {
      position: 'right',
      formatter: (seriesName, opts) => {
        const i = opts.seriesIndex, val = opts.w.globals.series[i] ?? 0;
        return `${seriesName} (${val})`;
      }
    },
    dataLabels: { enabled: false },
    stroke: { width: 1 },
    grid: { padding: { left: 4, right: 4 } },
  };
}

function barOptions(labels, series, color = GREEN) {
  const cats = labelWithCount(labels, series); // y-axis como "Etiqueta (n)"
  return {
    chart: {
      type:'bar',
      height: calcBarHeight(labels.length),
      animations: { enabled:false },
      toolbar: { show:false },
      parentHeightOffset: 0,
      redrawOnParentResize: true
    },
    plotOptions: {
      bar: { horizontal:true, barHeight:'58%', borderRadius:6 }
    },
    series: [{ name: 'Casos', data: series, color }],
    dataLabels: { enabled:false },
    xaxis: {
      categories: cats,
      labels: { formatter: v => Number(v).toFixed(0) },
      tickAmount: 6,
      max: safeMax(series) * 1.15,
      axisBorder: { show:false }, axisTicks: { show:false }
    },
    yaxis: { labels: { maxWidth: 280, style:{ fontSize:'12px' } } },
    grid: { xaxis: { lines: { show:true } }, yaxis:{ lines: { show:false } }, padding:{ left:6, right:6 } },
    tooltip: { y: { formatter: val => `${Number(val).toFixed(0)}` } },
    legend: { show:false }
  };
}

// ========= Componente Alpine =========
function incidentsKpi(initial) {
  return {
    charts:{}, data: initial, _booted:false,

    init(){
      if (this._booted) return; this._booted = true;

      const mount = (key, el, opts) => {
        if (this.charts[key]) { try { this.charts[key].destroy(); } catch(_) {} }
        el.innerHTML = '';
        this.charts[key] = new ApexCharts(el, opts);
        this.charts[key].render();
      };

      // Top barras
      const tc  = this.data.topCreators ?? {labels:[],series:[]};
      mount('topCreators', this.$refs.topCreators, barOptions(tc.labels, tc.series, GREEN));

      const tz  = this.data.topClosers ?? {labels:[],series:[]};
      mount('topClosers', this.$refs.topClosers, barOptions(tz.labels, tz.series, GREEN_DARK));

      // Donut cerrados/abiertos
      const oc  = this.data.openClosed ?? {labels:[],series:[]};
      mount('openClosed', this.$refs.openClosed, donutOptions(oc.labels, oc.series, 'openClosed'));

      // Donas responsable/estado/prioridad
      const br  = this.data.byResponsible ?? {labels:[],series:[]};
      mount('byResponsible', this.$refs.byResponsible, donutOptions(br.labels, br.series, 'responsible'));

      const bs  = this.data.byStatus ?? {labels:[],series:[]};
      mount('byStatus', this.$refs.byStatus, donutOptions(bs.labels, bs.series, 'status'));

      const bp  = this.data.byPriority ?? {labels:[],series:[]};
      mount('byPriority', this.$refs.byPriority, donutOptions(bp.labels, bp.series, 'priority'));

      // Barras tipo/almacén
      const bt  = this.data.byType ?? {labels:[],series:[]};
      mount('byType', this.$refs.byType, barOptions(bt.labels, bt.series, GREEN));

      const bw  = this.data.byWarehouse ?? {labels:[],series:[]};
      mount('byWarehouse', this.$refs.byWarehouse, barOptions(bw.labels, bw.series, GREEN_DARK));

      // Recalcular tamaños cuando el grid ya asentó
      requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
    },

    update(payload){
      this.data = payload;

      const upBar = (chart, labels, series) => {
        chart.updateOptions({
          chart: { height: calcBarHeight(labels.length) },
          xaxis: { categories: labelWithCount(labels, series), max: safeMax(series)*1.15 }
        }, false, true);
        chart.updateSeries([{ data: series }], true);
      };

      // Barras Top
      upBar(this.charts.topCreators, payload.topCreators.labels, payload.topCreators.series);
      upBar(this.charts.topClosers,  payload.topClosers.labels,  payload.topClosers.series);

      // Donut cerrados/abiertos
      this.charts.openClosed.updateOptions({ labels: payload.openClosed.labels }, false, true);
      this.charts.openClosed.updateSeries(payload.openClosed.series, true);

      // Donas
      this.charts.byResponsible.updateOptions({ labels: payload.byResponsible.labels }, false, true);
      this.charts.byResponsible.updateSeries(payload.byResponsible.series, true);

      this.charts.byStatus.updateOptions({ labels: payload.byStatus.labels }, false, true);
      this.charts.byStatus.updateSeries(payload.byStatus.series, true);

      this.charts.byPriority.updateOptions({ labels: payload.byPriority.labels }, false, true);
      this.charts.byPriority.updateSeries(payload.byPriority.series, true);

      // Barras tipo/almacén
      upBar(this.charts.byType,      payload.byType.labels,      payload.byType.series);
      upBar(this.charts.byWarehouse, payload.byWarehouse.labels, payload.byWarehouse.series);
    }
  }
}
</script>
</div>
