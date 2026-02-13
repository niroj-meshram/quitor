import './bootstrap';

// Chart.js integration: register all built-in chart components and expose globally
import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);
window.Chart = Chart;
