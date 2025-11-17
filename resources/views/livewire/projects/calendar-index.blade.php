

@push('styles')

<style>
  /* Overlay de carga para cuando Livewire está actualizando filtros */
  .k360-loading {
    position: absolute; inset: 0; display: none; align-items: center; justify-content: center;
    background: rgba(255,255,255,0.6); backdrop-filter: blur(1px); z-index: 20;
  }
  .k360-loading[data-show="1"] { display: flex; }
</style>
@endpush

<div class="space-y-4">

  {{-- Título --}}
  <div class="flex items-center justify-between">
    <h1 class="text-lg font-semibold text-slate-800">Calendario</h1>
  </div>

  {{-- FILTROS --}}
  <div class="flex flex-wrap items-end gap-2">
    <div>
      <label class="block text-xs text-slate-500 mb-1">Proyecto</label>
      <select wire:model.live="project_id" class="h-10 rounded-lg border px-5">
        <option value="">Todos</option>
        @foreach($projects as $p)
          <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="block text-xs text-slate-500 mb-1">Responsable</label>
      <select wire:model.live="assignee_id" class="h-10 rounded-lg border px-3">
        <option value="">Todos</option>
        @foreach($assignees as $u)
          <option value="{{ $u['id'] }}">{{ $u['name'] }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="block text-xs text-slate-500 mb-1">Estado</label>
      <select wire:model.live="status" class="h-10 rounded-lg border px-3">
        <option value="">Todos</option>
        @foreach($statuses as $st)
          <option value="{{ $st }}">{{ $st }}</option>
        @endforeach
      </select>
    </div>

    <div>
      <label class="block text-xs text-slate-500 mb-1">Tipo</label>
      <select wire:model.live="type" class="h-10 rounded-lg border px-5">
        <option value="">Todos</option>
        @foreach($types as $key => $label)
          <option value="{{ $key }}">{{ $label }}</option>
        @endforeach
      </select>
    </div>
  </div>

  {{-- Chips de filtros activos (opcional visual) --}}
  <div class="flex flex-wrap gap-2 text-xs">
    @if($project_id)
      <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Proyecto #{{ $project_id }}</span>
    @endif
    @if($assignee_id)
      <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">Responsable #{{ $assignee_id }}</span>
    @endif
    @if($status)
      <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">{{ $status }}</span>
    @endif
    @if($type)
      <span class="px-2 py-0.5 rounded-full bg-slate-50 text-slate-700 border border-slate-200">{{ $types[$type] ?? $type }}</span>
    @endif
  </div>

  {{-- Proxy de filtros (Livewire actualiza data-* y el JS los lee) --}}
  <div id="k360-cal-filters" class="hidden"
       data-project-id="{{ $project_id ?? '' }}"
       data-assignee-id="{{ $assignee_id ?? '' }}"
       data-status="{{ $status ?? '' }}"
       data-type="{{ $type ?? '' }}"></div>

  {{-- Calendario + overlay de carga --}}
  <div class="relative">
    <div id="k360-calendar" wire:ignore class="bg-white rounded-xl border p-2"></div>
    <div id="k360-loading" class="k360-loading">
      <div class="animate-pulse text-slate-600 text-sm">Actualizando…</div>
    </div>
  </div>

</div>

@push('scripts')
  {{-- FullCalendar (bundle global) + locales --}}
  <script src="{{ asset('vendor/fullcalendar/index.global.min.js') }}"></script>
  <script src="{{ asset('vendor/fullcalendar/locales-all.global.min.js') }}"></script>

  <script>
  (function(){
    let calendar = null;

    function getFilters() {
      const el = document.getElementById('k360-cal-filters');
      return {
        project_id:  el?.dataset.projectId  || '',
        assignee_id: el?.dataset.assigneeId || '',
        status:      el?.dataset.status     || '',
        type:        el?.dataset.type       || '',
      };
    }

    function setLoading(show){
      const overlay = document.getElementById('k360-loading');
      if (overlay) overlay.dataset.show = show ? '1' : '0';
    }

    function initCalendar(){
      const el = document.getElementById('k360-calendar');
      if (!el || el.dataset.ready) return;
      el.dataset.ready = '1';

      calendar = new FullCalendar.Calendar(el, {
        initialView: 'timeGridWeek',
        headerToolbar: {
          left: 'prev,next today',
          center: 'title',
          right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        height: 'auto',
        firstDay: 1,
        slotMinTime: '07:00:00',
        slotMaxTime: '21:00:00',
        nowIndicator: true,
        selectable: true,
        editable: true,
        eventOverlap: false,

        // Idioma (requiere locales-all.global.min.js)
        locale: 'es',

        events: (info, success, failure) => {
          setLoading(true);
          const f = getFilters();
          const params = new URLSearchParams({
            start: info.startStr,
            end: info.endStr,
            project_id: f.project_id,
            assignee_id: f.assignee_id,
            status: f.status,
            type: f.type
          });

          fetch(`{{ route('projects.calendar.events') }}?` + params.toString())
            .then(async (r) => {
              if (!r.ok) {
                // Evita el "Unexpected token <" mostrando el texto de error del backend
                const txt = await r.text();
                console.error('Calendar feed error', txt);
                throw new Error('Calendar feed HTTP ' + r.status);
              }
              return r.json();
            })
            .then(data => { success(data); setLoading(false); })
            .catch(err => { console.error(err); setLoading(false); failure(err); });
        },

        select: (sel) => {
          // Livewire.dispatch('calendar:create', { start: sel.startStr, end: sel.endStr, allDay: sel.allDay })
        },

        eventClick: ({event}) => {
          // Livewire.dispatch('calendar:open', { id: event.id })
        },

        eventDrop: ({event}) => patchDates(event),
        eventResize: ({event}) => patchDates(event),
      });

      function patchDates(event){
        const updateBase = `{{ url('/projects/calendar/events') }}`;
        fetch(`${updateBase}/${event.id}`, {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
          },
          body: JSON.stringify({ start_at: event.startStr, end_at: event.endStr })
        })
        .then(async (r) => {
          if (!r.ok) {
            const txt = await r.text();
            console.error('Update event error', txt);
            throw new Error('Update HTTP ' + r.status);
          }
          calendar.refetchEvents();
        })
        .catch(err => console.error(err));
      }

      calendar.render();

      // Cuando Livewire cambie un filtro, recargamos los eventos.
      window.addEventListener('calendar-refetch', () => {
  // esperamos a que Livewire termine de parchear el DOM
  requestAnimationFrame(() => calendar?.refetchEvents());
});
    }

    document.addEventListener('DOMContentLoaded', initCalendar);
    document.addEventListener('livewire:navigated', initCalendar);
  })();
  </script>
@endpush