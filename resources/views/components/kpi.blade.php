@props(['label' => '', 'value' => '-', 'danger' => false])

<div class="rounded-xl border p-4 bg-white">
  <div class="text-xs text-slate-500">{{ $label }}</div>
  <div class="text-2xl font-bold mt-1 {{ $danger ? 'text-red-600' : 'text-slate-900' }}">
    {{ $value }}
  </div>
</div>