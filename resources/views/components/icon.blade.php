@props(['name', 'class' => 'size-5 shrink-0 opacity-80', 'stroke' => '1.8'])

@php
$paths = [
  'home' => '<path d="M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-8.5Z" stroke-linecap="round" stroke-linejoin="round"/>',
  'list' => '<path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/>',
  'alert-triangle' => '<path d="M12 3 2 21h20L12 3Zm0 6v5m0 4h.01" stroke-linecap="round" stroke-linejoin="round"/>',
  'chart-bar' => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2" stroke-linecap="round" stroke-linejoin="round"/>',
  'question' => '<path d="M12 18h.01M9.09 9a3 3 0 1 1 5.82 1c0 2-3 2-3 4" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="9" />',
  'cube' => '<path d="M12 2 21 7l-9 5L3 7l9-5Zm0 5 9 5v7l-9 5-9-5V12l9-5Z" stroke-linecap="round" stroke-linejoin="round"/>',
  'chat' => '<path d="M8 17H6l-4 4V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v5" stroke-linecap="round" stroke-linejoin="round"/><path d="M18 10h2a2 2 0 0 1 2 2v8l-4-4h-6a2 2 0 0 1-2-2v-1" stroke-linecap="round" stroke-linejoin="round"/>',
  'id-badge' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h6M12 11a2.5 2.5 0 1 0 0 5M8 17h8" />',
  'grid' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
  'building' => '<path d="M4 20h16V6L12 3 4 6v14Z"/><path d="M8 10h2M8 13h2M8 16h2M14 10h2M14 13h2M14 16h2" stroke-linecap="round"/>',
  'warehouse' => '<path d="M3 10 12 5l9 5v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9Z"/><path d="M7 20v-6h10v6"/>',
  'shield-check' => '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4Z" /><path d="m9 12 2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>',
  'key' => '<circle cx="7.5" cy="12.5" r="3.5"/><path d="M11 12.5h10M17 12.5v3M20 12.5v2"/>',
  'users' => '<circle cx="8" cy="8" r="3"/><circle cx="16.5" cy="9.5" r="2.5"/><path d="M3 20a5 5 0 0 1 10 0M14 20a4.5 4.5 0 0 1 8 0"/>',
  'flag' => '<path d="M5 21V4h10l-2 3 4 3-2 3 4 3H5z" stroke-linejoin="round"/>',
  'beaker-check' => '<path d="M6 3h12M9 3v6l-4 8a3 3 0 0 0 3 4h8a3 3 0 0 0 3-4l-4-8V3"/><path d="m11 14 2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>',
  'signal' => '<path d="M4 20h3V8H4v12Zm6 0h3V4h-3v16Zm6 0h3v-6h-3v6Z"/>',
  'squares' => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
  'user-check' => '<circle cx="12" cy="7" r="3"/><path d="M4 20a8 8 0 0 1 16 0M16 11l2 2 4-4" stroke-linecap="round" stroke-linejoin="round"/>',
  'flow' => '<path d="M4 7h8l-2-2m2 2-2 2M20 17h-8l2 2m-2-2 2-2M7 7v10" stroke-linecap="round" stroke-linejoin="round"/>',
  'wrench' => '<path d="M21 3a5 5 0 0 1-7 6L7 16l-3 1 1-3 7-7A5 5 0 1 1 21 3Z"/><circle cx="5" cy="19" r="2"/>',
  'beaker' => '<path d="M6 3h12M9 3v6l-4 8a3 3 0 0 0 3 4h8a3 3 0 0 0 3-4l-4-8V3"/>',
  'book' => '<path d="M4 20V4h16v16a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1ZM8 5v14M16 5v14" stroke-linecap="round" stroke-linejoin="round"/>',
  'folder' => '<path d="M2 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6Z" stroke-linecap="round" stroke-linejoin="round"/>',
  'calendar' => '<rect x="3" y="4" width="18" height="16" rx="2" ry="2"/><path d="M16 2v4M8 2v4M3 10h18" stroke-linecap="round" stroke-linejoin="round"/>',
  'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14" stroke-linecap="round" stroke-linejoin="round"/>',
  'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8M12 9h-2" stroke-linecap="round" stroke-linejoin="round"/>',
  'files' => '<path d="M4 18h16M4 12h16M4 6h16"/><path d="M8 6h.01M12 6h.01M16 6h.01M8 12h.01M12 12h.01M16 12h.01M8 18h.01M12 18h.01M16 18h.01" stroke-linecap="round" stroke-linejoin="round"/>',
  'settings' => '<path d="M4 12a8 8 0 1 1 16 0a8 8 0 0 1-16 0Z"/><path d="M12 9a3 3 0 1 0 0 6M9.669 4.002A8.003 8.003 0 0 1 12 20a8.003 8.003 0 0 1 2.331-15.998Z" stroke-linecap="round" stroke-linejoin="round"/>',
  'mail' => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2Z"/><path d="M22 6l-10 7L2 6" stroke-linecap="round" stroke-linejoin="round"/>',
  'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke-linecap="round" stroke-linejoin="round"/>',
  'sliders' => '<path d="M4 21V3m16 0v18M2 3h20M6 9h12M6 15h12M6 21h12M2 9h4m10 0h4M2 15h4m10 0h4M2 21h4m10 0h4" stroke-linecap="round" stroke-linejoin="round"/>',
  'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4" stroke-linecap="round" stroke-linejoin="round"/>',
  'clipboard-list' => '<path d="M9 2h6a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h2Z"/><path d="M9 7h6M9 12h6M9 17h6M5 7h.01M5 12h.01M5 17h.01" stroke-linecap="round" stroke-linejoin="round"/>',
];
@endphp

<svg {{ $attributes->merge([
  'class' => $class,
  'viewBox' => '0 0 24 24',
  'fill' => 'none',
  'stroke' => 'currentColor',
  'stroke-width' => $stroke,
]) }}>{!! $paths[$name] ?? '' !!}</svg>
