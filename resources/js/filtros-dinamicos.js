/**
 * Dynamic filters: updates a listing while the user types or changes a filter,
 * without a "Search" button and without reloading the page.
 *
 * Usage:
 *   <form x-data="filtrosDinamicos" x-on:submit.prevent="actualizar()" x-on:change="actualizar()">
 *       <input name="q" x-on:input.debounce.350ms="actualizar()">
 *   </form>
 *   <div data-dinamico="resultados">...</div>
 *
 * Every element with `data-dinamico="key"` is replaced by the one with the same key
 * in the server response, and the URL is kept in sync with history.replaceState.
 */
export default () => ({
    cargando: false,
    controlador: null,

    async actualizar() {
        const formulario = this.$root;
        const parametros = new URLSearchParams();

        for (const [clave, valor] of new FormData(formulario)) {
            if (String(valor).trim() !== '') {
                parametros.append(clave, valor);
            }
        }

        const url = formulario.action + (parametros.toString() !== '' ? `?${parametros}` : '');

        this.controlador?.abort();
        const controlador = new AbortController();
        this.controlador = controlador;
        this.cargando = true;

        try {
            const respuesta = await fetch(url, {
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controlador.signal,
            });

            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }

            const documento = new DOMParser().parseFromString(await respuesta.text(), 'text/html');

            document.querySelectorAll('[data-dinamico]').forEach((actual) => {
                const nuevo = documento.querySelector(`[data-dinamico="${actual.dataset.dinamico}"]`);

                if (nuevo) {
                    actual.replaceWith(document.importNode(nuevo, true));
                }
            });

            window.history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                // Fallback: regular navigation keeps the filters working.
                window.location.assign(url);
            }
        } finally {
            // A newer request may still be running.
            if (this.controlador === controlador) {
                this.cargando = false;
            }
        }
    },
});
