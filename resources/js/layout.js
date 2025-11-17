import { startNet } from './net-bg';

function registerLayout(Alpine) {
  Alpine.data('layout', () => ({
    sidebarOpen: false,
    toggleSidebar(){ this.sidebarOpen = !this.sidebarOpen },
    init(){
      // refs opcionales: this.$refs.top / this.$refs.side
      // si quieres, puedes dejar el arranque del fondo aquí
      if (this.$refs?.top)  startNet(this.$refs.top);
      if (this.$refs?.side) startNet(this.$refs.side);
    }
  }));
}

// Si Alpine YA está presente (p.ej. en páginas con Livewire/Jetstream)
if (window.Alpine) {
  document.addEventListener('alpine:init', () => registerLayout(window.Alpine));
} else {
  // En páginas SIN Alpine (welcome/login/register):
  // -> no intentes usar Alpine. Si quieres el fondo animado igual, hazlo con DOMContentLoaded:
  document.addEventListener('DOMContentLoaded', () => {
    const top  = document.querySelector('[data-net-top]')  || document.querySelector('canvas[data-net]');
    const side = document.querySelector('[data-net-side]') || null;
    if (top)  startNet(top);
    if (side) startNet(side);
  });
}