@php
$card      = 'bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4';
$label     = 'block text-xs font-semibold text-slate-500';
$control   = 'w-full h-10 rounded-xl border border-slate-300 bg-white px-3 py-2 shadow-sm
              focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
$textarea  = 'w-full min-h-[140px] rounded-xl border border-slate-300 bg-white px-3 py-2 shadow-sm
              focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
$btn       = 'inline-flex items-center gap-2 rounded-lg px-3 py-2 font-medium transition';
$btnPri    = $btn.' bg-emerald-600 text-white hover:bg-emerald-700';
$btnSec    = $btn.' border border-slate-300 hover:bg-slate-50';
$btnDanger = 'text-rose-600 hover:text-rose-700';
@endphp

<div class="space-y-6">
    <div class="mx-auto max-w-6xl px-4">
  <div class="flex items-center justify-between py-3">
    <h2 class="text-2xl font-semibold tracking-tight text-slate-800">Nueva acta</h2>

    <a href="{{ route('projects.actas.index') }}"
       class="inline-flex items-center gap-2 rounded-lg px-3 py-2 font-medium transition
          bg-rose-600 text-white hover:bg-rose-700" >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M12.707 15.707a1 1 0 01-1.414 0l-5-5a1 1 0 010-1.414l5-5a1 1 0 111.414 1.414L8.414 9H17a1 1 0 110 2H8.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd"/>
      </svg>
      Volver
    </a>
  </div>
</div>

    {{-- Datos principales --}}
    <div class="{{ $card }}">
        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <label for="project" class="{{ $label }}">Proyecto</label>
                <select id="project" wire:model="project_id" class="{{ $control }}">
                    <option value="">Seleccione...</option>
                    @foreach($projects as $p)
                        <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                    @endforeach
                </select>
                @error('project_id') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label for="title" class="{{ $label }}">Título</label>
                <input id="title" type="text" wire:model.defer="title" class="{{ $control }}">
                @error('title') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
            </div>

            <div>
                <label for="minute_date" class="{{ $label }}">Fecha</label>
                <input id="minute_date" type="date" wire:model="minute_date" class="{{ $control }}">
                @error('minute_date') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="grid md:grid-cols-4 gap-4">
            <div>
                <label for="location" class="{{ $label }}">Lugar</label>
                <input id="location" type="text" wire:model.defer="location" class="{{ $control }}">
            </div>

            <div>
                <label for="type" class="{{ $label }}">Tipo</label>
                <select id="type" wire:model="type" class="{{ $control }}">
                    @foreach($types as $t) <option value="{{ $t }}">{{ $t }}</option> @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="{{ $label }}">Estado</label>
                <select id="status" wire:model="status" class="{{ $control }}">
                    @foreach($statuses as $s) <option value="{{ $s }}">{{ $s }}</option> @endforeach
                </select>
            </div>

            <div>
                <label for="template_id" class="{{ $label }}">Plantilla</label>
                <div class="flex gap-2">
                    <select id="template_id" wire:model="template_id" class="{{ $control }} flex-1">
                        <option value="">(sin plantilla)</option>
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl['id'] }}">{{ $tpl['name'] }} ({{ $tpl['type'] }})</option>
                        @endforeach
                    </select>
                    <button wire:click="applyTemplate" type="button" class="{{ $btnSec }}">Aplicar</button>
                </div>
            </div>
        </div>

        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <label for="prepared_by" class="{{ $label }}">Redacta</label>
                <select id="prepared_by" wire:model="prepared_by" class="{{ $control }}">
                    <option value="">—</option>
                    @foreach($users as $u) <option value="{{ $u['id'] }}">{{ $u['name'] }}</option> @endforeach
                </select>
            </div>
            <div>
                <label for="reviewed_by" class="{{ $label }}">Revisa</label>
                <select id="reviewed_by" wire:model="reviewed_by" class="{{ $control }}">
                    <option value="">—</option>
                    @foreach($users as $u) <option value="{{ $u['id'] }}">{{ $u['name'] }}</option> @endforeach
                </select>
            </div>
            <div>
                <label for="approved_by" class="{{ $label }}">Aprueba</label>
                <select id="approved_by" wire:model="approved_by" class="{{ $control }}">
                    <option value="">—</option>
                    @foreach($users as $u) <option value="{{ $u['id'] }}">{{ $u['name'] }}</option> @endforeach
                </select>
            </div>
        </div>

        {{-- Contenido (WYSIWYG con TinyMCE, sin Alpine) --}}
        <div>
            <label class="{{ $label }}">Contenido</label>
            <div wire:ignore>
                {{-- Inicializa el contenido desde la propiedad Livewire --}}
                <textarea id="content-editor">{!! $content !!}</textarea>
            </div>
            @error('content') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
        </div>

        <div>
            <label for="conclusions" class="{{ $label }}">Conclusiones</label>
            <textarea id="conclusions" rows="3" wire:model.defer="conclusions" class="{{ $textarea }}"></textarea>
        </div>
    </div>

    {{-- Participantes --}}
    <div class="{{ $card }} space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Participantes</h3>
            <button wire:click="addParticipant" class="{{ $btnPri }}">+ Agregar</button>
        </div>

        <div class="space-y-3">
            @forelse($participants as $i => $p)
                <div class="grid md:grid-cols-5 gap-2 border border-slate-200 rounded-xl p-3">
                    <div>
                        <label class="{{ $label }}">Usuario (interno)</label>
                        <select wire:model="participants.{{ $i }}.user_id" class="{{ $control }}">
                            <option value="">—</option>
                            @foreach($users as $u) <option value="{{ $u['id'] }}">{{ $u['name'] }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Nombre (externo)</label>
                        <input type="text" wire:model="participants.{{ $i }}.name" class="{{ $control }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Email</label>
                        <input type="email" wire:model="participants.{{ $i }}.email" class="{{ $control }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Rol</label>
                        <input type="text" wire:model="participants.{{ $i }}.role" class="{{ $control }}">
                    </div>
                    <div class="flex items-end justify-between">
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="participants.{{ $i }}.attendance" class="rounded border-slate-300">
                            Asistió
                        </label>
                        <button type="button" wire:click="removeParticipant({{ $i }})" class="{{ $btnDanger }}">Eliminar</button>
                    </div>
                </div>
            @empty
                <div class="text-sm text-slate-400">Aún no hay participantes</div>
            @endforelse
        </div>
    </div>

    {{-- Acuerdos --}}
    <div class="{{ $card }} space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="font-semibold text-slate-800">Acuerdos / Compromisos</h3>
            <button wire:click="addAgreement" class="{{ $btnPri }}">+ Agregar</button>
        </div>

        <div class="space-y-3">
            @forelse($agreements as $i => $a)
                <div class="grid md:grid-cols-5 gap-2 border border-slate-200 rounded-xl p-3">
                    <div class="md:col-span-2">
                        <label class="{{ $label }}">Descripción</label>
                        <input type="text" wire:model="agreements.{{ $i }}.description" class="{{ $control }}">
                        @error("agreements.$i.description") <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}">Responsable</label>
                        <select wire:model="agreements.{{ $i }}.responsible_id" class="{{ $control }}">
                            <option value="">—</option>
                            @foreach($users as $u) <option value="{{ $u['id'] }}">{{ $u['name'] }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Fecha límite</label>
                        <input type="date" wire:model="agreements.{{ $i }}.due_date" class="{{ $control }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Estado</label>
                        <select wire:model="agreements.{{ $i }}.status" class="{{ $control }}">
                            <option>Pendiente</option>
                            <option>En curso</option>
                            <option>Completado</option>
                            <option>Cancelado</option>
                        </select>
                    </div>
                    <div class="md:col-span-5 flex justify-end">
                        <button type="button" wire:click="removeAgreement({{ $i }})" class="{{ $btnDanger }}">Eliminar</button>
                    </div>
                </div>
            @empty
                <div class="text-sm text-slate-400">Aún no hay acuerdos</div>
            @endforelse
        </div>
    </div>

    {{-- Guardar como plantilla --}}
    <div class="{{ $card }}">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" wire:model="save_as_template" class="rounded border-slate-300">
            <span class="text-sm">Guardar esta acta como plantilla</span>
        </label>
        @if($save_as_template)
            <div class="mt-3 max-w-md">
                <label for="template_name" class="{{ $label }}">Nombre de plantilla</label>
                <input id="template_name" type="text" wire:model="template_name" class="{{ $control }}">
                @error('template_name') <div class="text-xs text-rose-600 mt-1">{{ $message }}</div> @enderror
            </div>
        @endif
    </div>

    <div class="flex items-center justify-end gap-2">
        <a href="{{ route('projects.actas.index') }}" class="{{ $btnSec }}">Cancelar</a>
        <button wire:click="save" class="{{ $btnPri }}">Guardar</button>
    </div>
</div>

@once
    @push('scripts')
        {{-- Carga local de TinyMCE --}}
        <script src="{{ asset('vendor/tinymce/tinymce.min.js') }}"></script>

        <script>
            function initTiny() {
                if (!window.tinymce) return;

                const existing = tinymce.get('content-editor');
                if (existing) existing.remove();

                tinymce.init({
                    selector: '#content-editor',
                    base_url: '{{ asset('vendor/tinymce') }}',
                    suffix: '.min',

                    
                    license_key: 'gpl',

                    menubar: false,
                    plugins: 'lists link table code',
                    toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat | code',
                    branding: false,
                    height: 320,
                    setup(editor) {
                        editor.on('change keyup undo redo', () => {
                            @this.set('content', editor.getContent(), true);
                        });
                    }
                });
            }

            document.addEventListener('livewire:load', initTiny);
            document.addEventListener('livewire:init', initTiny);
            document.addEventListener('livewire:navigated', initTiny);
            document.addEventListener('DOMContentLoaded', initTiny);

            document.addEventListener('content:replace', (e) => {
                const ed = tinymce.get('content-editor');
                if (ed && typeof e.detail === 'string') ed.setContent(e.detail);
            });
        </script>
    @endpush
@endonce