import './bootstrap';
import '../css/app.css';
import './welcome.js';
import './layout';

import Alpine from 'alpinejs'
import focus from '@alpinejs/focus'
import ApexCharts from 'apexcharts';
import TomSelect from 'tom-select'
import 'tom-select/dist/css/tom-select.css'



// Evita doble arranque si algo más ya lo hizo
if (!window.Alpine || !window.Alpine.version) {
  window.Alpine = Alpine
  Alpine.plugin(focus)
  Alpine.start()
  
} else {
  // Si ya existe Alpine (por ejemplo por CDN o otra entrada Vite),
  // no lo arranques de nuevo; solo asegúrate de registrar el plugin si hace falta.
  try { window.Alpine.plugin && window.Alpine.plugin(focus) } catch {}
}
import.meta.glob('./images/**')
window.ApexCharts = ApexCharts;
window.TomSelect = TomSelect