<div class="space-y-4">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
      <label class="text-sm text-slate-600">Código</label>
      <input type="text" wire:model.defer="form.code" class="w-full rounded-lg border-slate-300">
      @error('form.code') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="text-sm text-slate-600">Nombre</label>
      <input type="text" wire:model.defer="form.name" class="w-full rounded-lg border-slate-300">
      @error('form.name') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
  </div>

  <div>
    <label class="text-sm text-slate-600">Descripción</label>
    <textarea wire:model.defer="form.description" rows="3" class="w-full rounded-lg border-slate-300"></textarea>
    @error('form.description') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
      <label class="text-sm text-slate-600">Estado</label>
      <select wire:model.defer="form.status" class="w-full rounded-lg border-slate-300">
        @foreach($statusOptions as $value => $label)
          <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
      </select>
      @error('form.status') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="text-sm text-slate-600">Versión</label>
      <input type="number" min="1" wire:model.defer="form.version" class="w-full rounded-lg border-slate-300">
      @error('form.version') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="text-sm text-slate-600">Almacén</label>
      <select wire:model.defer="form.warehouse_id" class="w-full rounded-lg border-slate-300">
        @foreach($warehouses as $w)
          <option value="{{ $w['id'] }}">{{ $w['name'] }}</option>
        @endforeach
      </select>
      @error('form.warehouse_id') <p class="text-rose-600 text-sm mt-1">{{ $message }}</p> @enderror
    </div>
  </div>
</div>
