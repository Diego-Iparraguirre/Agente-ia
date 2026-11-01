import Alpine from 'alpinejs';
import filtrosDinamicos from './filtros-dinamicos';

window.Alpine = Alpine;

Alpine.data('filtrosDinamicos', filtrosDinamicos);

Alpine.start();
