import './bootstrap';

import Alpine from 'alpinejs';
import { Chart, registerables } from 'chart.js';
import orderForm from './order-form';

Chart.register(...registerables);

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('orderForm', orderForm);
Alpine.start();

// Render semua <canvas data-chart='{...config Chart.js...}'>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('canvas[data-chart]').forEach((el) => {
        try {
            new Chart(el, JSON.parse(el.dataset.chart));
        } catch (e) {
            console.error('Gagal membuat chart', e);
        }
    });
});