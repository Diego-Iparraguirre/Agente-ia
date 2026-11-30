import Alpine from 'alpinejs';
import filtrosDinamicos from './filtros-dinamicos';
import renderizarMarkdown from './markdown';

window.Alpine = Alpine;
window.renderizarMarkdown = renderizarMarkdown;

Alpine.data('filtrosDinamicos', filtrosDinamicos);

Alpine.start();
