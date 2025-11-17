<div class="space-y-4">

  {{-- Título --}}
  <div class="flex items-center gap-3">
    <h2 class="text-xl font-bold">Diagrama de Gantt</h2>
  </div>

  {{-- Filtros superiores (Livewire) --}}
  <div class="bg-white rounded-2xl border p-4 grid grid-cols-1 md:grid-cols-3 gap-3">
    <div>
      <label class="block text-xs text-slate-600">Proyecto</label>
      <select class="w-full h-10 rounded-xl border border-slate-300"
              wire:model.live="project_id">
        <option value="">— Todos los Proyectos —</option>
        @foreach($projects as $p)
          <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="block text-xs text-slate-600">Estado</label>
      <select class="w-full h-10 rounded-xl border border-slate-300"
              wire:model.live="status">
        <option value="">— Todos los Estados —</option>
        @foreach($statuses as $s)
          <option value="{{ $s }}">{{ $s }}</option>
        @endforeach
      </select>
    </div>
   
    <div>
      <label class="block text-xs text-slate-600">Asignado a</label>
      <select class="w-full h-10 rounded-xl border border-slate-300"
              wire:model.live="assignee_id">
        <option value="">— Todos los Asignados —</option>
        @foreach($assignees as $a)
          <option value="{{ $a['id'] }}">{{ $a['name'] }}</option>
        @endforeach
      </select>
    </div>
  </div>

  {{-- Contenedor Gantt + Loader --}}
  <div class="relative">

    {{-- Overlay de carga --}}
    <div wire:loading.flex
         class="absolute inset-0 z-10 bg-white/70 backdrop-blur-sm rounded-2xl border flex items-center justify-center">
      <div class="flex items-center gap-3">
        <svg class="animate-spin h-6 w-6 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
        </svg>
        <span class="text-sm font-semibold text-emerald-700">Cargando Gantt…</span>
      </div>
    </div>

    <div class="rounded-2xl border bg-white p-3">

      {{-- Todo lo interactivo del Gantt dentro del x-data --}}
      <div wire:ignore
           x-data="ganttBoard(@js($payload))"
           x-init="$nextTick(() => init())"
           @gantt-projects-updated.window="update($event.detail.payload)">

        <div class="flex items-center justify-between mb-2">
          <div class="text-sm font-semibold">Cronograma</div>
          <div class="flex items-center gap-2">
            {{-- Selector de zoom --}}
            <select class="h-8 rounded-lg border text-sm text-slate-700"
                    x-on:change="setScale($event.target.value)">
              <option value="year">Año</option>
              <option value="half">Medio año</option>
              <option value="quarter">Trimestre</option>
              <option value="month" selected>Mes</option>
              <option value="week">Semana</option>
            </select>

            {{-- Ajustar a tareas --}}
            <button type="button"
                    class="px-3 h-8 rounded-lg border text-sm text-slate-700 hover:bg-slate-50"
                    x-on:click="fit()">
              Ajustar a tareas
            </button>

            {{-- Pantalla completa (toggle) --}}
            <button type="button"
                    class="px-3 h-8 rounded-lg border text-sm text-slate-700 hover:bg-slate-50"
                    x-on:click="fullscreen()">
              Pantalla completa
            </button>
          </div>
        </div>

        {{-- Solo el canvas entra a fullscreen --}}
        <div x-ref="wrap" id="gantt_wrap">
          <div id="gantt_here" style="width:100%; height:560px;"></div>
        </div>

      </div>
    </div>
  </div>

  {{-- DHTMLX Gantt --}}
  <link rel="stylesheet" href="{{ asset('vendor/gantt/dhtmlxgantt.css') }}">
<script src="{{ asset('vendor/gantt/dhtmlxgantt.js') }}"></script>
<script src="{{ asset('vendor/gantt/locale/locale_es.js') }}"></script>

  <style>
    /* Colores por estado (paleta corporativa) */
    .gantt_task_line.st-pendiente   { background:#94a3b8; border-color:#94a3b8; }
    .gantt_task_line.st-progreso    { background:#16a34a; border-color:#16a34a; }
    .gantt_task_line.st-pruebas     { background:#0ea5e9; border-color:#0ea5e9; }
    .gantt_task_line.st-retraso     { background:#f97316; border-color:#f97316; }
    .gantt_task_line.st-completado  { background:#065f46; border-color:#065f46; }
    .gantt_task_line.st-cancelado   { background:#64748b; border-color:#64748b; }
    .gantt_task_progress { opacity: .9; }
    .gantt_grid, .gantt_task { font-size: 12px; }

    /* Altura al entrar en fullscreen */
    #gantt_wrap:fullscreen #gantt_here { height: calc(100vh - 24px); }
    #gantt_wrap:-webkit-full-screen #gantt_here { height: calc(100vh - 24px); }
  </style>

<script>
function ganttBoard(initial){
  return {
    data: initial,
    _prevHeight: '560px',
    _onResize: null,
    _onFsChange: null,
    _drag: { active:false, startX:0, startY:0, baseX:0, baseY:0 },

    init(){
      if (typeof gantt === 'undefined') { console.error('DHTMLX Gantt no cargó'); return; }

      gantt.i18n.setLocale("es");
      gantt.config.readonly = true;
      gantt.config.drag_move = gantt.config.drag_resize = gantt.config.drag_progress = false;
      gantt.config.date_format = "%Y-%m-%d";

      gantt.config.columns = [
        { name:"text",       label:"Tarea", width:260, tree:true },
        { name:"start_date", label:"Inicio", align:"center", width:90 },
        { name:"duration",   label:"Duración (d)", align:"center", width:100 },
        { name:"progress",   label:"Avance", align:"center", width:80,
          template:t=>((t.progress??0)*100).toFixed(0)+"%" }
      ];

      gantt.templates.task_text = (start, end, task) => {
         const w = gantt.posFromDate(end) - gantt.posFromDate(start);
         return w > 80 ? (task.text || "") : ""; // si es angosta, no pintes texto
    };

    gantt.templates.rightside_text = (start, end, task) => {
    const p = Math.round((task.progress || 0) * 100);
    return p ? `<span class="gantt-progress-badge">${p}%</span>` : "";
        };

      gantt.templates.progress_text = ()=>"";
      gantt.templates.task_class    = (s,e,t)=> t.css || "";

      this.setScale('month');
      gantt.init("gantt_here");
      this.render(this.data);

      // --- Paneo por arrastre (drag anywhere) ---
      const host = document.getElementById('gantt_here');
      host.style.cursor = 'grab';

      host.addEventListener('mousedown', (e) => {
        // Solo botón izquierdo o rueda (1/2), y no sobre un input/select
        const tag = (e.target?.tagName || '').toLowerCase();
        if (['input','select','textarea','button'].includes(tag)) return;

        this._drag.active = true;
        this._drag.startX = e.clientX;
        this._drag.startY = e.clientY;
        const st = gantt.getScrollState();
        this._drag.baseX = st.x;
        this._drag.baseY = st.y;
        host.style.cursor = 'grabbing';
        e.preventDefault();
      });

      window.addEventListener('mousemove', (e) => {
        if (!this._drag.active) return;
        const dx = e.clientX - this._drag.startX;
        const dy = e.clientY - this._drag.startY;
        gantt.scrollTo(this._drag.baseX - dx, this._drag.baseY - dy);
      });

      window.addEventListener('mouseup', () => {
        if (!this._drag.active) return;
        this._drag.active = false;
        host.style.cursor = 'grab';
      });

      // --- Rueda del mouse: vertical normal, horizontal con Shift ---
      host.addEventListener('wheel', (e) => {
        if (e.shiftKey) {
          const st = gantt.getScrollState();
          gantt.scrollTo(st.x + (e.deltaY || e.deltaX), st.y);
          e.preventDefault();
        }
      }, { passive: false });

      // Re-render tras cambios de fullscreen
      ['fullscreenchange','webkitfullscreenchange','mozfullscreenchange'].forEach(ev=>{
        document.addEventListener(ev, ()=> gantt.setSizes());
      });
    },

    render(payload){ gantt.clearAll(); gantt.parse(payload); gantt.render(); },
    update(payload){ this.data = payload; this.render(payload); },

    // Desplazar por botones
    scrollBy(stepX=0, stepY=0){
      const st = gantt.getScrollState();
      gantt.scrollTo(st.x + (stepX||0), st.y + (stepY||0));
    },

    // Ajuste personalizado del rango visible
    fit(){
      let min = null, max = null;
      gantt.eachTask((t) => {
        const id = String(t.id || "");
        if (id.startsWith("m") || id.startsWith("p")) return; // ignora contenedores
        const sd = t.start_date instanceof Date
          ? t.start_date
          : gantt.date.parseDate(t.start_date, gantt.config.date_format);
        const ed = t.end_date || gantt.calculateEndDate(sd, t.duration || 1);
        if (!min || sd < min) min = sd;
        if (!max || ed > max) max = ed;
      });

      if (min && max) {
        gantt.config.start_date = gantt.date.add(min, -1, "day");
        gantt.config.end_date   = gantt.date.add(max,  1, "day");
      } else {
        const s = gantt.date.month_start(new Date());
        gantt.config.start_date = s;
        gantt.config.end_date   = gantt.date.add(s, 1, "month");
      }
      gantt.render();
      if (min) gantt.showDate(min);
    },

    // Pantalla completa con ajuste de alto del canvas
    fullscreen(){
      const wrap = this.$refs.wrap;
      const here = document.getElementById('gantt_here');
      const doc  = document;

      const isFS = doc.fullscreenElement || doc.webkitFullscreenElement || doc.mozFullScreenElement || doc.msFullscreenElement;

      const applySize = () => {
        here.style.height = Math.max(320, window.innerHeight - 24) + 'px';
        gantt.setSizes();
      };

      if (!isFS) {
        this._prevHeight = here.style.height || '560px';
        const req = wrap.requestFullscreen || wrap.webkitRequestFullscreen || wrap.mozRequestFullScreen || wrap.msRequestFullscreen;
        req && req.call(wrap);
        setTimeout(applySize, 80);
        this._onResize = applySize;
        window.addEventListener('resize', this._onResize);
        this._onFsChange = () => {
          const nowFS = doc.fullscreenElement || doc.webkitFullscreenElement || doc.mozFullScreenElement || doc.msFullscreenElement;
          if (nowFS) {
            applySize();
          } else {
            window.removeEventListener('resize', this._onResize);
            here.style.height = this._prevHeight || '560px';
            gantt.setSizes();
            document.removeEventListener('fullscreenchange', this._onFsChange);
            document.removeEventListener('webkitfullscreenchange', this._onFsChange);
            document.removeEventListener('mozfullscreenchange', this._onFsChange);
          }
        };
        document.addEventListener('fullscreenchange', this._onFsChange);
        document.addEventListener('webkitfullscreenchange', this._onFsChange);
        document.addEventListener('mozfullscreenchange', this._onFsChange);
      } else {
        const exit = doc.exitFullscreen || doc.webkitExitFullscreen || doc.mozCancelFullScreen || doc.msExitFullscreen;
        exit && exit.call(doc);
      }
    },

    setScale(mode){
      switch(mode){
        case 'year':
          gantt.config.scales = [
            { unit:"year",  step:1, format:"%Y" },
            { unit:"month", step:1, format:"%M" }
          ];
          gantt.config.min_column_width = 60; break;

        case 'half':
          gantt.config.scales = [
            { unit:"year",  step:1, format:"%Y" },
            { unit:"month", step:6, format:(d)=> (d.getMonth()<6?'H1 ':'H2 ')+d.getFullYear() },
            { unit:"month", step:1, format:"%M" }
          ];
          gantt.config.min_column_width = 50; break;

        case 'quarter':
          gantt.config.scales = [
            { unit:"year",  step:1, format:"%Y" },
            { unit:"month", step:3, format:(d)=> 'Q'+(Math.floor(d.getMonth()/3)+1)+' '+d.getFullYear() },
            { unit:"month", step:1, format:"%M" }
          ];
          gantt.config.min_column_width = 48; break;

        case 'week':
          gantt.config.scales = [
            { unit:"week", step:1, format:"Semana %W, %Y" },
            { unit:"day",  step:1, format:"%D %d" }
          ];
          gantt.config.min_column_width = 30; break;

        default: // month
          gantt.config.scales = [
            { unit:"month", step:1, format:"%F %Y" },
            { unit:"day",   step:1, format:"%j %D" }
          ];
          gantt.config.min_column_width = 28;
      }
      gantt.render();
      this.fit(); // auto-encuadre tras cambiar escala
    }
  }
}
</script>

</div>
