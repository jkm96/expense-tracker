import './bootstrap';
import '@fortawesome/fontawesome-free/css/all.min.css';

import theme from './theme';
import toastStack from './components/toast-stack';
import dashboardCharts from './charts/dashboard';

window.theme = theme;

// Livewire 3 bundles and starts Alpine; register our components before it boots.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('toastStack', toastStack);
    window.Alpine.data('dashboardCharts', dashboardCharts);
});
