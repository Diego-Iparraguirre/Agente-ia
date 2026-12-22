"""Exporta el diagrama de casos de uso: completo (docs/D.C.U.png) y una imagen por vista.

Uso:
    python3 docs/presentacion/generar_casos_de_uso.py

Usa el mismo exportador que docs/secuencias/exportar.py (visor de draw.io en Chromium local).
Por cada caja del D.C.U. arma un diagrama con la caja, sus óvalos, sus «include»/«extend» y
solo los actores asociados a esos óvalos: personas a la izquierda y agentes a la derecha, cada
uno a la altura de sus óvalos. Las imágenes van a docs/presentacion/casos_de_uso/dcu_<vista>.png.
"""

import copy
import sys
import tempfile
import xml.etree.ElementTree as ET
from pathlib import Path

RAIZ = Path(__file__).resolve().parent
sys.path.insert(0, str(RAIZ.parent / "secuencias"))
sys.dont_write_bytecode = True
from exportar import Exportador, slug  # noqa: E402

ORIGEN = RAIZ.parent / "D.C.U.drawio"
DESTINO = RAIZ / "casos_de_uso"
COMPLETO = RAIZ.parent / "D.C.U.png"

X_CAJA, Y_CAJA = 300.0, 40.0
SEPARACION_ACTORES = 120.0


def geometria(celda: ET.Element) -> ET.Element:
    return celda.find("mxGeometry")


def submodelo(modelo: ET.Element, caja_id: str) -> str:
    """XML de una página con solo la caja, sus óvalos y los actores que la tocan."""
    raiz = modelo.find("root")
    celdas = {c.get("id"): c for c in raiz}
    ovalos = {c.get("id") for c in raiz if c.get("parent") == caja_id and not c.get("edge")}
    caja_g = geometria(celdas[caja_id])
    alto_caja = float(caja_g.get("height"))
    ancho_caja = float(caja_g.get("width"))

    nuevo = ET.Element("mxGraphModel", {k: v for k, v in modelo.attrib.items()})
    nueva_raiz = ET.SubElement(nuevo, "root")
    ET.SubElement(nueva_raiz, "mxCell", id="0")
    ET.SubElement(nueva_raiz, "mxCell", id="1", parent="0")
    caja = copy.deepcopy(celdas[caja_id])
    geometria(caja).set("x", str(X_CAJA))
    geometria(caja).set("y", str(Y_CAJA))
    nueva_raiz.append(caja)
    for o in ovalos:
        nueva_raiz.append(copy.deepcopy(celdas[o]))

    # Actores asociados y la altura media de sus óvalos (coordenadas de la nueva página)
    alturas: dict[str, list[float]] = {}
    for c in raiz:
        if c.get("edge") and c.get("target") in ovalos and celdas[c.get("source")].get("parent") == "1" \
                and c.get("source") not in ovalos and "umlActor" in (celdas[c.get("source")].get("style") or ""):
            g = geometria(celdas[c.get("target")])
            alturas.setdefault(c.get("source"), []).append(
                Y_CAJA + float(g.get("y")) + float(g.get("height")) / 2)

    def es_agente(actor_id: str) -> bool:
        return "DCEBFF" in (celdas[actor_id].get("style") or "")

    for lado in (False, True):
        actores = sorted((a for a in alturas if es_agente(a) == lado),
                         key=lambda a: sum(alturas[a]) / len(alturas[a]))
        y_minimo = Y_CAJA + 20
        for actor_id in actores:
            y = max(sum(alturas[actor_id]) / len(alturas[actor_id]) - 30, y_minimo)
            y = min(y, Y_CAJA + alto_caja + 40)
            y_minimo = y + SEPARACION_ACTORES
            actor = copy.deepcopy(celdas[actor_id])
            x = X_CAJA + ancho_caja + 140 if lado else X_CAJA - 200
            geometria(actor).set("x", str(x))
            geometria(actor).set("y", str(y))
            nueva_raiz.append(actor)

    # Relaciones: «include»/«extend» tal cual; asociaciones en línea recta, sin quiebres
    for c in raiz:
        if not c.get("edge"):
            continue
        origen, destino = c.get("source"), c.get("target")
        if origen in ovalos and destino in ovalos:
            arista = copy.deepcopy(c)
            for punto in arista.iter("mxPoint"):
                punto.set("x", str(float(punto.get("x")) - float(caja_g.get("x")) + X_CAJA))
                punto.set("y", str(float(punto.get("y")) - float(caja_g.get("y")) + Y_CAJA))
            nueva_raiz.append(arista)
        elif destino in ovalos and origen in alturas:
            arista = copy.deepcopy(c)
            estilo = ";".join(p for p in (c.get("style") or "").split(";")
                              if p and not p.startswith(("exitX", "exitY", "entryX", "entryY")))
            arista.set("style", estilo + ";")
            g = geometria(arista)
            for puntos in g.findall("Array"):
                g.remove(puntos)
            nueva_raiz.append(arista)
    return ET.tostring(nuevo, encoding="unicode")


def main() -> None:
    modelo = ET.parse(ORIGEN).getroot().find(".//mxGraphModel")
    cajas = [(c.get("id"), c.get("value")) for c in modelo.find("root")
             if c.get("parent") == "1" and "swimlane" in (c.get("style") or "")]
    with tempfile.TemporaryDirectory() as temporal:
        exportador = Exportador(Path(temporal))
        try:
            completo = ET.tostring(modelo, encoding="unicode")
            exportador.capturar(completo, exportador.medir(completo), COMPLETO)
            print(f"{COMPLETO.name}: diagrama completo")
            for caja_id, vista in cajas:
                xml = submodelo(modelo, caja_id)
                salida = DESTINO / f"dcu_{slug(vista)}.png"
                exportador.capturar(xml, exportador.medir(xml), salida)
                print(f"{salida.name}: {vista}")
        finally:
            exportador.cerrar()


if __name__ == "__main__":
    main()
