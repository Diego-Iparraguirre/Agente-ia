/**
 * Minimal, safe Markdown renderer for the AI agent replies shown in the chat.
 *
 * All HTML in the source text is escaped first, so a reply can never inject
 * markup or scripts; only the formatting below is turned into HTML:
 * headings (#), bullet and numbered lists, fenced code blocks, paragraphs and
 * line breaks, `code`, **bold**, *italic*, ~~strikethrough~~ and http(s) links.
 *
 * Usage (Alpine): <div class="chat-markdown" x-html="window.renderizarMarkdown(texto)"></div>
 */

const escaparHtml = (texto) => texto
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const formatearEnLinea = (texto) => {
    const fragmentosCodigo = [];

    // Inline code is set aside first so its content is not formatted.
    let resultado = texto.replace(/`([^`\n]+)`/g, (_, codigo) => {
        fragmentosCodigo.push(`<code>${codigo}</code>`);

        return `\u0000${fragmentosCodigo.length - 1}\u0000`;
    });

    resultado = resultado
        .replace(/\[([^\]\n]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>')
        .replace(/\*\*(?=\S)([\s\S]*?\S)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^\w])__(?=\S)([\s\S]*?\S)__(?=[^\w]|$)/g, '$1<strong>$2</strong>')
        .replace(/(^|[^*])\*(?=[^*\s])([^*\n]*?[^*\s])\*(?!\*)/g, '$1<em>$2</em>')
        .replace(/(^|[^\w])_(?=[^_\s])([^_\n]*?[^_\s])_(?=[^\w]|$)/g, '$1<em>$2</em>')
        .replace(/~~(?=\S)([\s\S]*?\S)~~/g, '<del>$1</del>');

    return resultado.replace(/\u0000(\d+)\u0000/g, (_, indice) => fragmentosCodigo[Number(indice)]);
};

export default function renderizarMarkdown(texto) {
    if (texto === null || texto === undefined) {
        return '';
    }

    const lineas = escaparHtml(String(texto)).replace(/\r\n?/g, '\n').split('\n');
    const bloques = [];
    let parrafo = [];
    let lista = null;
    let codigo = null;

    const cerrarParrafo = () => {
        if (parrafo.length > 0) {
            bloques.push(`<p>${parrafo.map(formatearEnLinea).join('<br>')}</p>`);
            parrafo = [];
        }
    };

    const cerrarLista = () => {
        if (lista !== null) {
            bloques.push(`<${lista.tipo}>${lista.elementos.map((elemento) => `<li>${formatearEnLinea(elemento)}</li>`).join('')}</${lista.tipo}>`);
            lista = null;
        }
    };

    for (const linea of lineas) {
        if (codigo !== null) {
            if (/^\s*```/.test(linea)) {
                bloques.push(`<pre><code>${codigo.join('\n')}</code></pre>`);
                codigo = null;
            } else {
                codigo.push(linea);
            }

            continue;
        }

        if (/^\s*```/.test(linea)) {
            cerrarParrafo();
            cerrarLista();
            codigo = [];

            continue;
        }

        const titulo = linea.match(/^\s*#{1,6}\s+(.+?)\s*#*\s*$/);
        const vineta = linea.match(/^\s*(?:[-*+]|•)\s+(.+)$/);
        const numerada = linea.match(/^\s*\d+[.)]\s+(.+)$/);

        if (linea.trim() === '') {
            cerrarParrafo();
            cerrarLista();
        } else if (titulo) {
            cerrarParrafo();
            cerrarLista();
            bloques.push(`<h4>${formatearEnLinea(titulo[1])}</h4>`);
        } else if (vineta || numerada) {
            const tipo = vineta ? 'ul' : 'ol';
            cerrarParrafo();

            if (lista?.tipo !== tipo) {
                cerrarLista();
                lista = { tipo, elementos: [] };
            }

            lista.elementos.push((vineta ?? numerada)[1]);
        } else if (lista !== null && /^\s{2,}\S/.test(linea)) {
            // Indented continuation of the previous list item.
            lista.elementos[lista.elementos.length - 1] += ` ${linea.trim()}`;
        } else {
            cerrarLista();
            parrafo.push(linea);
        }
    }

    if (codigo !== null) {
        bloques.push(`<pre><code>${codigo.join('\n')}</code></pre>`);
    }

    cerrarParrafo();
    cerrarLista();

    return bloques.join('');
}
