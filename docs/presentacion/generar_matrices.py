"""Genera una matriz D.C.U. vs. Agente por cada vista (caja) del diagrama de casos de uso.

Uso:
    python3 docs/presentacion/generar_matrices.py   (con Pillow instalado, igual que generar_presentacion.py)

Lee docs/D.C.U.drawio y, por cada caja, dibuja una tabla con TODOS sus óvalos (de personas
y de agentes) cruzados con los agentes de la arquitectura. Requiere Chromium en el PATH:
la tabla se arma en HTML y Chromium la guarda como PNG en docs/presentacion/matrices/.

Reglas (todo sale de las relaciones del D.C.U.):
- P (ejecuta): el agente está asociado al óvalo. Si el óvalo no tiene actor propio, lo
  ejecuta quien ejecuta el óvalo que lo incluye («include») o al que extiende («extend»).
- A (participa): el agente ejecuta un óvalo que este incluye (en cadena, porque «include» es
  obligatorio) o un óvalo que lo extiende directamente («extend» es opcional y no se encadena).
- –: el agente no participa; lo resuelve la persona o la aplicación.
"""

import html
import re
import subprocess
import tempfile
import unicodedata
import xml.etree.ElementTree as ET
from pathlib import Path

from PIL import Image, ImageChops

RAIZ = Path(__file__).resolve().parent
ORIGEN = RAIZ.parent / "D.C.U.drawio"
DESTINO = RAIZ / "matrices"

# Columnas de agentes: (nombre del actor en el D.C.U., encabezado corto)
AGENTES = [
    ("Agente Orquestador Dinamite", "Orquestador<br>Dinamite"),
    ("Agente de Requerimientos", "Requerimientos"),
    ("Agente Lector de CV", "Lector de<br>CV"),
    ("Agente Evaluador", "Evaluador"),
    ("Agente LinkedIn", "LinkedIn"),
    ("Agente Resumidor de perfiles", "Resumidor<br>de perfiles"),
    ("Agente de Documentos", "Documentos"),
]
NOMBRES_AGENTES = {nombre for nombre, _ in AGENTES}
ESTILOS: dict[str, str] = {}  # estilo de cada óvalo: color del agente y nivel=1


def es_primer_nivel(oid: str) -> bool:
    return "nivel=1" in ESTILOS.get(oid, "")


def es_de_agente(oid: str) -> bool:
    return "DCEBFF" in ESTILOS.get(oid, "")


def limpiar(valor: str) -> str:
    texto = re.sub(r"<[^>]+>", " ", html.unescape(valor or ""))
    return re.sub(r"\s+", " ", texto).strip()


def slug(texto_vista: str) -> str:
    """Igual que en generar_presentacion.py."""
    plano = unicodedata.normalize("NFKD", texto_vista).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "_", plano.lower()).strip("_")


def leer_dcu():
    raiz = ET.parse(ORIGEN).getroot()
    celdas = {c.get("id"): c for c in raiz.iter("mxCell")}
    cajas, ovalos, actores = {}, {}, {}
    for cid, c in celdas.items():
        estilo = c.get("style") or ""
        if c.get("edge"):
            continue
        if "umlActor" in estilo:
            actores[cid] = limpiar(c.get("value"))
        elif "ellipse" in estilo:
            ovalos[cid] = (limpiar(c.get("value")), c.get("parent"))
            ESTILOS[cid] = estilo
        elif c.get("parent") == "1" and cid not in ("v1",) and limpiar(c.get("value")):
            cajas[cid] = limpiar(c.get("value"))

    asociados = {o: [] for o in ovalos}   # óvalo → actores asociados (en orden del diagrama)
    incluye = {o: [] for o in ovalos}     # óvalo → óvalos que incluye
    extendido_por = {o: [] for o in ovalos}  # óvalo → óvalos que lo extienden
    for c in celdas.values():
        if not c.get("edge"):
            continue
        origen, destino, etiqueta = c.get("source"), c.get("target"), limpiar(c.get("value"))
        if origen in actores and destino in ovalos:
            asociados[destino].append(actores[origen])
        elif etiqueta == "«include»":
            incluye[origen].append(destino)
        elif etiqueta == "«extend»":
            extendido_por[destino].append(origen)
    return cajas, ovalos, asociados, incluye, extendido_por


def calcular(ovalos, asociados, incluye, extendido_por):
    """Devuelve, por óvalo, los agentes que lo ejecutan (P) y los que participan (A)."""
    padres = {o: [] for o in ovalos}  # quien lo incluye, o el óvalo al que extiende
    for base, hijos in incluye.items():
        for hijo in hijos:
            padres[hijo].append(base)
    for base, extensiones in extendido_por.items():
        for extension in extensiones:
            padres[extension].append(base)

    def ejecutores(o, visitados=()):
        propios = [a for a in asociados[o] if a in NOMBRES_AGENTES]
        if asociados[o]:
            return set(propios)
        resultado = set()
        for p in padres[o]:
            if p not in visitados:
                resultado |= ejecutores(p, visitados + (o,))
        return resultado

    def participantes(o, visitados=()):
        resultado = set()
        for hijo in incluye[o]:
            if hijo not in visitados:
                resultado |= ejecutores(hijo) | participantes(hijo, visitados + (o,))
        for extension in extendido_por[o]:
            resultado |= ejecutores(extension)
        return resultado

    ejecuta = {o: ejecutores(o) for o in ovalos}
    participa = {o: participantes(o) - ejecuta[o] for o in ovalos}
    return ejecuta, participa, padres


def orden(ids):
    """Óvalos de primer nivel primero; luego en el orden del diagrama, con los agregados junto a su caso base."""
    despues_de = {"v150": "v33", "v151": "v113", "v160": "v61"}
    base = sorted((i for i in ids if i not in despues_de), key=lambda i: int(i[1:]))
    for nuevo, ancla in despues_de.items():
        if nuevo in ids:
            base.insert(base.index(ancla) + 1 if ancla in base else len(base), nuevo)
    return sorted(base, key=lambda i: not es_primer_nivel(i))


CSS = """
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Inter', 'Helvetica Neue', Arial, sans-serif; background: #fff; color: #1f2937;
       padding: 28px 32px; width: 1900px; }
html { background: #fff; }
h1 { font-size: 30px; color: #111827; }
p.sub { font-size: 17px; color: #4b5563; margin: 6px 0 18px; }
table { border-collapse: collapse; width: 100%; font-size: 16px; }
th { background: #111827; color: #fff; text-align: left; padding: 10px 10px; font-weight: 700;
     border: 1px solid #d1d5db; }
th.ag { background: #1e3a8a; text-align: center; width: 120px; font-size: 15px; }
td { border: 1px solid #d1d5db; padding: 8px 10px; height: 40px; }
td.c { text-align: center; color: #9ca3af; font-weight: 700; }
td.P { background: #2563eb; color: #fff; }
td.A { background: #bfdbfe; color: #1e3a8a; }
td.rel { color: #4b5563; font-size: 14px; }
tr.agente td.caso { color: #1e3a8a; font-weight: 600; }
tr.tot td { background: #f8fafc; font-weight: 700; color: #111827; }
td.tipo { text-align: center; font-size: 13px; font-weight: 700; width: 175px; white-space: nowrap; }
td.tipo.persona { color: #92400e; background: #fef3c7; }
td.tipo.agente { color: #1e3a8a; background: #dbeafe; }
td.tipo.principal { color: #fff; background: #92400e; }
tr.principal td.caso { font-weight: 800; }
ul { margin: 16px 0 0 20px; font-size: 15px; color: #374151; line-height: 1.6; }
"""


def html_vista(vista, ids, ovalos, asociados, ejecuta, participa, padres, incluye, extendido_por):
    filas = []
    totales_p = {n: 0 for n, _ in AGENTES}
    totales_a = {n: 0 for n, _ in AGENTES}
    for o in ids:
        nombre = ovalos[o][0]
        es_agente = es_de_agente(o)
        if asociados[o]:
            actor = " / ".join(a.replace("Agente ", "") if a in NOMBRES_AGENTES else a for a in asociados[o])
            if es_agente:
                actor = "Agente " + actor
        else:
            actor = ""
        relaciones = []
        for p in padres[o]:
            tipo = "incluido en" if o in incluye[p] else "extiende"
            relaciones.append(f"{tipo} «{ovalos[p][0]}»")
        detalle = actor + ("" if not relaciones else (" · " if actor else "") + "; ".join(relaciones))
        celdas = []
        for agente, _ in AGENTES:
            if agente in ejecuta[o]:
                celdas.append('<td class="c P">P</td>')
                totales_p[agente] += 1
            elif agente in participa[o]:
                celdas.append('<td class="c A">A</td>')
                totales_a[agente] += 1
            else:
                celdas.append('<td class="c">–</td>')
        if es_primer_nivel(o):
            tipo = '<td class="tipo principal">Persona · 1.er nivel</td>'
        elif es_agente:
            tipo = '<td class="tipo agente">Agente</td>'
        else:
            tipo = '<td class="tipo persona">Persona · 2.º nivel</td>'
        filas.append(f'<tr class="{"principal" if es_primer_nivel(o) else "agente" if es_agente else "persona"}"><td class="caso">{html.escape(nombre)}</td>'
                     f'{tipo}<td class="rel">{html.escape(detalle)}</td>{"".join(celdas)}</tr>')
    filas.append('<tr class="tot"><td colspan="3">Total que ejecuta (P)</td>'
                 + "".join(f'<td class="c">{totales_p[n]}</td>' for n, _ in AGENTES) + "</tr>")
    filas.append('<tr class="tot"><td colspan="3">Total en que participa (A)</td>'
                 + "".join(f'<td class="c">{totales_a[n]}</td>' for n, _ in AGENTES) + "</tr>")
    encabezados = "".join(f'<th class="ag">{e}</th>' for _, e in AGENTES)
    return f"""<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><style>{CSS}</style></head><body>
<h1>Matriz D.C.U. vs. Agente · {html.escape(vista)}</h1>
<p class="sub">Todos los casos de uso (óvalos) de la vista «{html.escape(vista)}» en el diagrama de casos de uso,
cruzados con los agentes de la arquitectura en n8n.</p>
<table><thead><tr><th style="width:380px">Caso de uso</th><th style="width:175px">Tipo</th>
<th>Actor y relación en el D.C.U.</th>{encabezados}</tr></thead><tbody>{''.join(filas)}</tbody></table>
<ul><li>P = el agente ejecuta el caso de uso (está asociado a él, o lo hereda del caso que lo incluye o al que extiende).</li>
<li>A = el agente participa: ejecuta un caso de uso que este incluye («include») o que lo extiende («extend»).</li>
<li>– = el agente no participa; lo resuelve la persona o la aplicación.</li>
<li>1.er nivel = caso de uso principal de la persona en la vista; de él salen los de 2.º nivel («include»/«extend»).</li></ul>
</body></html>"""


def capturar(documento: str, destino: Path, filas: int) -> None:
    alto = 400 + 70 * (filas + 2)
    with tempfile.TemporaryDirectory() as tmp:
        archivo = Path(tmp) / "matriz.html"
        archivo.write_text(documento, encoding="utf-8")
        subprocess.run(["chromium", "--headless=new", "--disable-gpu", "--hide-scrollbars",
                        "--force-device-scale-factor=2", f"--window-size=1900,{alto}",
                        f"--user-data-dir={tmp}/perfil", f"--screenshot={destino}", archivo.as_uri()],
                       check=True, capture_output=True)
    # Recorta el blanco sobrante de abajo (el alto de la ventana es aproximado)
    imagen = Image.open(destino).convert("RGB")
    caja = ImageChops.difference(imagen, Image.new("RGB", imagen.size, "white")).getbbox()
    imagen.crop((0, 0, imagen.width, min(imagen.height, caja[3] + 50))).save(destino)


def main() -> None:
    cajas, ovalos, asociados, incluye, extendido_por = leer_dcu()
    ejecuta, participa, padres = calcular(ovalos, asociados, incluye, extendido_por)
    DESTINO.mkdir(exist_ok=True)
    for caja, vista in cajas.items():
        ids = orden([o for o, (_, padre) in ovalos.items() if padre == caja])
        if not ids:
            continue
        destino = DESTINO / f"matriz_{slug(vista)}.png"
        capturar(html_vista(vista, ids, ovalos, asociados, ejecuta, participa, padres, incluye, extendido_por),
                 destino, len(ids))
        print(f"{destino.name}: {len(ids)} casos de uso")


if __name__ == "__main__":
    main()
