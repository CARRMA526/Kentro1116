@props(['href', 'active' => false])

<a href="{{ $href }}"
   {{ $attributes->merge([
     'class' =>
      'group flex items-center gap-3 rounded-xl px-3 py-2.5 transition border '.
      'border-white/5 hover:border-white/15 '.($active ? 'bg-white/15' : 'bg-white/5')
   ]) }}>
  {{ $slot }}
</a>