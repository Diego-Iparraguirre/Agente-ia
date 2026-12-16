"""Exporta los diagramas de secuencia de `secuencias.drawio` a PNG para la presentación.

Uso:
    python3 docs/secuencias/exportar.py

Requisitos (fuera del proyecto): Python 3 y Chromium en el PATH. El visor oficial de
draw.io se descarga en una carpeta temporal en cada ejecución; el diagrama se dibuja
localmente y no se envía a ningún servicio.

Cómo funciona:
- Cada página del .drawio es una vista y se exporta como `sec_<vista>.png`.
- En las vistas con pasos, cada elemento lleva la propiedad `paso="N"` (draw.io:
  clic derecho → Editar datos). Para el paso k se ocultan los elementos con paso > k
  y se guarda `sec_<vista>_paso_NN.png`.
- `pasos.json` resume, por vista, el texto de los mensajes de cada paso.
"""

import base64
import functools
import http.server
import json
import re
import shutil
import subprocess
import tempfile
import threading
import unicodedata
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
import zlib
from pathlib import Path

RAIZ = Path(__file__).resolve().parent
ORIGEN = RAIZ / 'secuencias.drawio'
DESTINO = RAIZ.parent / 'presentacion' / 'secuencias'
VISOR = 'https://viewer.diagrams.net/js/viewer-static.min.js'

# Vistas sin agente: se presentan con una sola imagen completa (spec, decisión B).
SIN_PASOS = {'Iniciar sesión', 'Postulaciones', 'Contrataciones'}

PAGINA = """<!doctype html><html><head><meta charset="utf-8">
<style>body{margin:0;background:#fff}</style></head><body><div id="d"></div>
<script src="viewer-static.min.js"></script><script>
setTimeout(() => {
  try {
    const doc = mxUtils.parseXml(%s);
    new GraphViewer(document.getElementById('d'), doc.documentElement, {zoom: 2, border: 24});
    const r = document.querySelector('#d svg').getBoundingClientRect();
    document.title = Math.ceil(r.width) + 'x' + Math.ceil(r.height);
  } catch (e) { document.title = 'ERROR ' + e.message; }
}, 800);
</script></body></html>"""


def slug(texto: str) -> str:
    plano = unicodedata.normalize('NFKD', texto).encode('ascii', 'ignore').decode()
    return re.sub(r'[^a-z0-9]+', '_', plano.lower()).strip('_')


def modelo_de(diagrama: ET.Element) -> ET.Element:
    """Devuelve el mxGraphModel de una página, esté o no comprimida por draw.io."""
    modelo = diagrama.find('mxGraphModel')
    if modelo is not None:
        return modelo
    crudo = zlib.decompress(base64.b64decode(diagrama.text.strip()), -15).decode()
    return ET.fromstring(urllib.parse.unquote(crudo))


def hasta_paso(modelo: ET.Element, paso: int | None) -> str:
    """XML del modelo sin los elementos cuyo paso es mayor que `paso`."""
    copia = ET.fromstring(ET.tostring(modelo))
    raiz = copia.find('root')
    if paso is not None:
        for elemento in list(raiz):
            valor = elemento.get('paso')
            if valor is not None and int(valor) > paso:
                raiz.remove(elemento)
    return ET.tostring(copia, encoding='unicode')


def textos_por_paso(modelo: ET.Element) -> dict[int, list[str]]:
    pasos: dict[int, list[str]] = {}
    for elemento in modelo.find('root'):
        if elemento.get('paso') and elemento.get('tipo') in ('mensaje', 'ref'):
            texto = elemento.get('label', '')
            texto = 'ref ' + texto if elemento.get('tipo') == 'ref' else texto
            pasos.setdefault(int(elemento.get('paso')), []).append(texto)
    return dict(sorted(pasos.items()))


class ManejadorSilencioso(http.server.SimpleHTTPRequestHandler):
    """Sirve el visor y las páginas temporales sin imprimir cada pedido."""

    def log_message(self, *args) -> None:
        pass


class Exportador:
    def __init__(self, carpeta: Path):
        self.carpeta = carpeta
        pedido = urllib.request.Request(VISOR, headers={'User-Agent': 'Mozilla/5.0'})
        with urllib.request.urlopen(pedido, timeout=60) as respuesta:
            (carpeta / 'viewer-static.min.js').write_bytes(respuesta.read())
        manejador = functools.partial(ManejadorSilencioso, directory=str(carpeta))
        self.servidor = http.server.ThreadingHTTPServer(('127.0.0.1', 0), manejador)
        threading.Thread(target=self.servidor.serve_forever, daemon=True).start()
        self.chromium = shutil.which('chromium') or shutil.which('chromium-browser') or shutil.which('google-chrome')
        if not self.chromium:
            raise SystemExit('No se encontró Chromium en el PATH.')

    def _url(self, xml: str, nombre: str) -> str:
        (self.carpeta / nombre).write_text(PAGINA % json.dumps(xml), encoding='utf-8')
        return f'http://127.0.0.1:{self.servidor.server_address[1]}/{nombre}'

    def _chromium(self, *argumentos: str) -> str:
        return subprocess.run([self.chromium, '--headless=new', '--disable-gpu', '--hide-scrollbars',
                               '--virtual-time-budget=10000', *argumentos],
                              capture_output=True, text=True, timeout=120).stdout

    def medir(self, xml: str) -> tuple[int, int]:
        dom = self._chromium('--window-size=6000,8000', '--dump-dom', self._url(xml, 'medir.html'))
        titulo = re.search(r'<title>([^<]*)</title>', dom)
        if not titulo or 'x' not in titulo.group(1) or titulo.group(1).startswith('ERROR'):
            raise SystemExit(f'No se pudo dibujar el diagrama: {titulo.group(1) if titulo else "sin respuesta"}')
        ancho, alto = titulo.group(1).split('x')
        return int(ancho), int(alto)

    def capturar(self, xml: str, tamaño: tuple[int, int], salida: Path) -> None:
        self._chromium(f'--window-size={tamaño[0]},{tamaño[1]}', f'--screenshot={salida}',
                       self._url(xml, 'captura.html'))
        if not salida.exists():
            raise SystemExit(f'No se generó {salida.name}')

    def cerrar(self) -> None:
        self.servidor.shutdown()


def main() -> None:
    DESTINO.mkdir(parents=True, exist_ok=True)
    for viejo in DESTINO.glob('sec_*.png'):
        viejo.unlink()
    resumen = {}
    with tempfile.TemporaryDirectory() as temporal:
        exportador = Exportador(Path(temporal))
        try:
            for diagrama in ET.parse(ORIGEN).getroot().findall('diagram'):
                vista = diagrama.get('name')
                modelo = modelo_de(diagrama)
                base = 'sec_' + slug(vista)
                completo = hasta_paso(modelo, None)
                tamaño = exportador.medir(completo)
                exportador.capturar(completo, tamaño, DESTINO / f'{base}.png')
                pasos = textos_por_paso(modelo) if vista not in SIN_PASOS else {}
                for paso in pasos:
                    exportador.capturar(hasta_paso(modelo, paso), tamaño, DESTINO / f'{base}_paso_{paso:02d}.png')
                resumen[vista] = {'imagen': f'{base}.png', 'pasos': {str(k): v for k, v in pasos.items()}}
                print(f'{vista}: {tamaño[0]}x{tamaño[1]}, {len(pasos)} pasos')
        finally:
            exportador.cerrar()
    (DESTINO / 'pasos.json').write_text(json.dumps(resumen, ensure_ascii=False, indent=2), encoding='utf-8')
    print('Listo:', DESTINO)


if __name__ == '__main__':
    main()
