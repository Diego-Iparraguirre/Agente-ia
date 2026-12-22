"""Genera la presentación de Dinamite Team con hipervínculos entre diapositivas.

Flujo: portada → qué es → problema → solución → actores → índice de vistas
→ (vista: caso de uso) → (vista: matriz D.C.U. vs. Agente) → (vista: diagrama de secuencia, paso a paso si actúa un agente)
→ (vista: arquitectura en n8n, si actúa un agente).

Las imágenes de secuencia salen de docs/secuencias/exportar.py y las matrices de
generar_matrices.py (las dos leen los .drawio de docs/).
"""

import json
import re
import unicodedata
from pathlib import Path

from PIL import Image
from pptx import Presentation
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import MSO_ANCHOR, PP_ALIGN
from pptx.util import Inches, Pt

BASE = Path("/home/diego/Documentos/Agente/app/docs/presentacion")
DIR_DCU = BASE / "casos_de_uso"
DIR_ARQ = BASE / "arquitectura"
DIR_SEC = BASE / "secuencias"
DIR_MAT = BASE / "matrices"
SALIDA = BASE / "Presentacion_Dinamite_Team.pptx"

OSCURO = RGBColor(0x1C, 0x19, 0x17)
TEXTO = RGBColor(0x29, 0x25, 0x24)
TENUE = RGBColor(0x57, 0x53, 0x4E)
CLARO = RGBColor(0xFF, 0xFF, 0xFF)
FONDO_SUAVE = RGBColor(0xF5, 0xF5, 0xF4)
BORDE = RGBColor(0xD6, 0xD3, 0xD1)
MARCA = RGBColor(0x92, 0x40, 0x0E)
MARCA_CLARA = RGBColor(0xFE, 0xF3, 0xC7)
AGENTE = RGBColor(0x2F, 0x6F, 0xD0)
AGENTE_CLARO = RGBColor(0xDC, 0xEB, 0xFF)
AGENTE_OSCURO = RGBColor(0x1D, 0x4F, 0x99)

FUENTE_TITULO = "Cambria"
FUENTE_TEXTO = "Calibri"

ANCHO, ALTO = Inches(13.333), Inches(7.5)

# (vista, imagen del caso de uso, actores, vista en la app, descripción, ¿actúa un agente?)
VISTAS = [
    ("Iniciar sesión", "dcu_iniciar_sesion.png", "Reclutador · Administrador",
     "auth/login", "Acceso a la plataforma y recuperación de contraseña.", False),
    ("Dashboard", "dcu_dashboard.png", "Reclutador · Agente Orquestador Dinamite",
     "dashboard/index", "Indicadores del periodo y alertas diarias que prepara el agente.", True),
    ("Planes y pagos", "dcu_planes_y_pagos.png", "Administrador · Agente Orquestador Dinamite",
     "planes/index", "Contratación del plan y verificación del plan antes de usar IA.", True),
    ("Requerimientos", "dcu_requerimientos.png",
     "Reclutador · Administrador · Agente de Requerimientos · Agente Orquestador Dinamite",
     "requerimientos (index · create · edit · show)",
     "Registro con el asistente; firma SHA-256, descarga y verificación del PDF.", True),
    ("Postulaciones", "dcu_postulaciones.png", "Reclutador",
     "postulaciones/index", "Selección del requerimiento que se va a cubrir.", False),
    ("Postulaciones · Internos", "dcu_postulaciones_internos.png",
     "Reclutador · Agente Evaluador · Agente Orquestador Dinamite",
     "postulaciones/show (pestaña Internos)",
     "El agente evalúa a los empleados según las habilidades pedidas y guarda la evaluación.", True),
    ("Postulaciones · CV", "dcu_postulaciones_cv.png",
     "Reclutador · Agente Lector de CV · Agente Evaluador · Agente Orquestador Dinamite",
     "postulaciones/show (pestaña CV)", "El agente lee el CV en PDF, extrae los datos y descarta duplicados.", True),
    ("Postulaciones · LinkedIn", "dcu_postulaciones_linkedin.png",
     "Reclutador · Agente LinkedIn · Agente Resumidor de perfiles · Agente Evaluador · Agente Orquestador Dinamite",
     "postulaciones/show (pestaña LinkedIn)", "El agente busca y resume hasta 5 perfiles públicos de LinkedIn.", True),
    ("Postulaciones · Acta de contratación", "dcu_postulaciones_acta_de_contratacion.png",
     "Reclutador · Administrador · Agente de Documentos · Agente Orquestador Dinamite",
     "postulaciones/show (Generar acta)",
     "El agente genera el acta en PDF y la firma con SHA-256; el reclutador la descarga y verifica.", True),
    ("Contrataciones", "dcu_contrataciones.png", "Reclutador",
     "contrataciones/index", "Contratados activos y liberación al terminar el contrato.", False),
    ("Auditoría", "dcu_auditoria.png", "Administrador · Agente Orquestador Dinamite",
     "configuracion/auditoria", "Registro de cada acción del agente y del uso de IA.", True),
    ("Integraciones de IA", "dcu_integraciones_de_ia.png", "Administrador · Agente Orquestador Dinamite",
     "configuracion/integraciones", "Conexión con n8n y funcionamiento central del orquestador.", True),
]


# Capturas de n8n por vista (nombre de la nota en el workflow → archivo)
CAPTURAS = {
    "Dashboard": ["Dashboard.png"],
    "Planes y pagos": ["Planes y pagos.png"],
    "Integraciones de IA": ["Integraciones de IA.png"],
    "Requerimientos": ["Requerimientos.png"],
    "Postulaciones · Internos": ["Postulaciones internos.png"],
    "Postulaciones · CV": ["Postulaciones CV.png"],
    "Postulaciones · LinkedIn": ["Postulaciones Linkedin.png"],
    "Postulaciones · Acta de contratación": ["Postulaciones acta de contratacion.png"],
    "Auditoría": ["Auditoria.png"],
}


prs = Presentation()
prs.slide_width, prs.slide_height = ANCHO, ALTO
DISEÑO_VACIO = prs.slide_layouts[6]


def fondo(slide, color: RGBColor) -> None:
    relleno = slide.background.fill
    relleno.solid()
    relleno.fore_color.rgb = color


def texto(slide, x, y, w, h, contenido, tamaño=16, color=TEXTO, negrita=False,
          fuente=FUENTE_TEXTO, alinear=PP_ALIGN.LEFT, ancla=MSO_ANCHOR.TOP, nombre=None):
    caja = slide.shapes.add_textbox(x, y, w, h)
    if nombre:
        caja.name = nombre
    marco = caja.text_frame
    marco.word_wrap = True
    marco.vertical_anchor = ancla
    marco.margin_left = marco.margin_right = 0
    marco.margin_top = marco.margin_bottom = 0
    lineas = contenido if isinstance(contenido, list) else [contenido]
    for i, linea in enumerate(lineas):
        parrafo = marco.paragraphs[0] if i == 0 else marco.add_paragraph()
        parrafo.alignment = alinear
        if i > 0:
            parrafo.space_before = Pt(6)
        run = parrafo.add_run()
        run.text = linea
        run.font.size = Pt(tamaño)
        run.font.bold = negrita
        run.font.color.rgb = color
        run.font.name = fuente
    return caja


def rectangulo(slide, x, y, w, h, relleno, borde=None, redondeado=True, nombre=None):
    forma = slide.shapes.add_shape(
        MSO_SHAPE.ROUNDED_RECTANGLE if redondeado else MSO_SHAPE.RECTANGLE, x, y, w, h)
    if redondeado:
        forma.adjustments[0] = 0.12
    forma.fill.solid()
    forma.fill.fore_color.rgb = relleno
    if borde is None:
        forma.line.fill.background()
    else:
        forma.line.color.rgb = borde
        forma.line.width = Pt(1)
    forma.shadow.inherit = False
    if nombre:
        forma.name = nombre
    return forma


def boton(slide, x, y, w, h, etiqueta, destino, relleno=MARCA, color=CLARO, tamaño=14, nombre=None):
    """Forma con texto que salta a otra diapositiva al hacer clic."""
    forma = rectangulo(slide, x, y, w, h, relleno, nombre=nombre or f"Botón: {etiqueta}")
    forma.adjustments[0] = 0.3
    marco = forma.text_frame
    marco.margin_left = marco.margin_right = Inches(0.15)
    marco.vertical_anchor = MSO_ANCHOR.MIDDLE
    parrafo = marco.paragraphs[0]
    parrafo.alignment = PP_ALIGN.CENTER
    run = parrafo.add_run()
    run.text = etiqueta
    run.font.size = Pt(tamaño)
    run.font.bold = True
    run.font.color.rgb = color
    run.font.name = FUENTE_TEXTO
    forma.click_action.target_slide = destino
    return forma


def imagen_ajustada(slide, ruta: Path, x, y, w, h, alt: str):
    ancho_img, alto_img = Image.open(ruta).size
    escala = min(w / ancho_img, h / alto_img)
    ancho_final, alto_final = int(ancho_img * escala), int(alto_img * escala)
    pic = slide.shapes.add_picture(str(ruta), x + (w - ancho_final) // 2, y + (h - alto_final) // 2,
                                   ancho_final, alto_final)
    pic.name = alt
    pic._element.nvPicPr.cNvPr.set("descr", alt)
    return pic


def titulo_contenido(slide, titulo, etiqueta=None, color_etiqueta=MARCA):
    if etiqueta:
        texto(slide, Inches(0.6), Inches(0.45), Inches(10), Inches(0.35), etiqueta.upper(), 12,
              color_etiqueta, True)
    texto(slide, Inches(0.6), Inches(0.75), Inches(12.1), Inches(0.8), titulo, 34, OSCURO, True,
          FUENTE_TITULO, nombre="Título")


def slug(texto_vista: str) -> str:
    """Igual que en docs/secuencias/exportar.py: nombre de archivo de la secuencia de una vista."""
    plano = unicodedata.normalize("NFKD", texto_vista).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "_", plano.lower()).strip("_")


def diapositiva_secuencia(vista, con_agente, ruta, subtitulo, detalle):
    """Diapositiva con el diagrama de secuencia (completo o hasta un paso)."""
    slide = nueva()
    fondo(slide, CLARO)
    color = AGENTE if con_agente else MARCA
    texto(slide, Inches(0.6), Inches(0.3), Inches(10), Inches(0.35), "DIAGRAMA DE SECUENCIA", 12, color, True)
    texto(slide, Inches(0.6), Inches(0.55), Inches(12.1), Inches(0.65), vista, 28, OSCURO, True,
          FUENTE_TITULO, nombre="Título")
    texto(slide, Inches(0.6), Inches(1.15), Inches(12.1), Inches(0.45), subtitulo, 14,
          AGENTE_OSCURO if con_agente else TENUE, con_agente)
    if not ruta.exists():
        raise SystemExit(f"Falta la secuencia {ruta.name}: ejecuta docs/secuencias/exportar.py")
    imagen_ajustada(slide, ruta, Inches(0.6), Inches(1.65), Inches(12.1), Inches(4.85),
                    f"Diagrama de secuencia de la vista {vista}. {detalle}")
    return slide


def nueva():
    return prs.slides.add_slide(DISEÑO_VACIO)


# 1. Portada
portada = nueva()
fondo(portada, OSCURO)
NARANJA = RGBColor(0xFD, 0xBA, 0x74)
GRIS_CLARO = RGBColor(0xE7, 0xE5, 0xE4)
texto(portada, Inches(0.9), Inches(0.9), Inches(11), Inches(0.4), "PROYECTO · RECLUTAMIENTO CON IA", 14,
      NARANJA, True)
texto(portada, Inches(0.9), Inches(1.35), Inches(11), Inches(1.2), "Dinamite Team", 60, CLARO, True,
      FUENTE_TITULO, nombre="Título")
texto(portada, Inches(0.9), Inches(2.55), Inches(10.5), Inches(1.0),
      "Plataforma de reclutamiento con agentes de IA: casos de uso por vista y arquitectura del agente en n8n",
      22, GRIS_CLARO)
INTEGRANTES = sorted([
    "Iparraguirre Ramos Diego Miguel",
    "Delgado Vega Maria Angela",
    "Jamanca Vega Luis Fernando",
    "Chauca Mejia Robin Ronald",
    "Zarzosa Caqui Valeriano Juan",
])
texto(portada, Inches(0.9), Inches(4.2), Inches(5.4), Inches(0.35), "CURSO", 12, NARANJA, True)
texto(portada, Inches(0.9), Inches(4.55), Inches(5.4), Inches(0.5), "Planeamiento y Negocios Digitales", 18,
      CLARO, True)
texto(portada, Inches(0.9), Inches(5.35), Inches(5.4), Inches(0.35), "DOCENTE", 12, NARANJA, True)
texto(portada, Inches(0.9), Inches(5.7), Inches(5.4), Inches(0.5), "Flores Chacón Erick Giovanny", 18,
      CLARO, True)
texto(portada, Inches(7.0), Inches(4.2), Inches(5.6), Inches(0.35), "INTEGRANTES", 12, NARANJA, True)
texto(portada, Inches(7.0), Inches(4.55), Inches(5.6), Inches(2.4), INTEGRANTES, 16, GRIS_CLARO)

# 2. Qué es
que_es = nueva()
fondo(que_es, CLARO)
titulo_contenido(que_es, "Una plataforma web que recluta con agentes de IA", "¿Qué es?")
texto(que_es, Inches(0.6), Inches(1.9), Inches(5.6), Inches(4.5), [
    "Dinamite Team es una aplicación web SaaS para empresas peruanas que cubre todo el ciclo de "
    "reclutamiento: desde pedir personal hasta firmar el acta de contratación.",
    "Las tareas repetitivas las hacen agentes de IA construidos en n8n, y las personas solo deciden "
    "y firman.",
], 18, TEXTO)
tarjetas = [
    ("Aplicación web", "Laravel 13 · MySQL · Tailwind. Se instala una vez por empresa cliente."),
    ("Agentes de IA en n8n", "Un orquestador que delega en 6 sub-agentes especializados."),
    ("Dos roles", "Administrador (control total) y Reclutador (requerimientos y postulaciones)."),
]
for i, (cabecera, cuerpo) in enumerate(tarjetas):
    y = Inches(1.9 + i * 1.6)
    rectangulo(que_es, Inches(6.9), y, Inches(5.8), Inches(1.35),
               AGENTE_CLARO if i == 1 else FONDO_SUAVE, nombre=f"Tarjeta {cabecera}")
    texto(que_es, Inches(7.2), y + Inches(0.2), Inches(5.2), Inches(0.4), cabecera, 18,
          AGENTE_OSCURO if i == 1 else OSCURO, True)
    texto(que_es, Inches(7.2), y + Inches(0.62), Inches(5.2), Inches(0.6), cuerpo, 15, TENUE)

# 3. Problema
problema = nueva()
fondo(problema, FONDO_SUAVE)
titulo_contenido(problema, "Hoy el reclutamiento es manual y no deja rastro", "El problema")
problemas = [
    ("Requerimientos sueltos", "Se piden por correo o en papel, sin formato ni aprobación formal."),
    ("CV leídos uno por uno", "Alguien transcribe a mano los datos de cada currículum."),
    ("LinkedIn sin registro", "Se buscan candidatos sin dejar constancia de quién se revisó."),
    ("Sin trazabilidad", "Nadie sigue el avance de la vacante ni quién aprobó cada paso."),
]
for i, (cabecera, cuerpo) in enumerate(problemas):
    columna, fila = i % 2, i // 2
    x, y = Inches(0.6 + columna * 6.15), Inches(2.0 + fila * 2.3)
    rectangulo(problema, x, y, Inches(5.95), Inches(2.0), CLARO, BORDE, nombre=f"Problema {cabecera}")
    texto(problema, x + Inches(0.35), y + Inches(0.3), Inches(0.8), Inches(0.6), f"0{i + 1}", 28, MARCA,
          True, FUENTE_TITULO)
    texto(problema, x + Inches(1.2), y + Inches(0.35), Inches(4.4), Inches(0.5), cabecera, 20, OSCURO, True)
    texto(problema, x + Inches(1.2), y + Inches(0.9), Inches(4.4), Inches(0.9), cuerpo, 15, TENUE)

# 4. Cómo lo resuelve: cada paso muestra su agente (actor del DCU y nodo de n8n)
# y su vista (caja del DCU y nota de n8n); la vista enlaza a su diapositiva.
GRIS_CAJA = RGBColor(0xF4, 0xF6, 0xF9)
BORDE_CAJA = RGBColor(0x5A, 0x62, 0x6E)
enlaces_vistas = []  # (forma, vista) se enlazan cuando existan las diapositivas


def pastilla_agente(slide, x, y, w, nombre):
    forma = rectangulo(slide, x, y, w, Inches(0.42), AGENTE_CLARO, AGENTE, nombre=f"Agente {nombre}")
    forma.adjustments[0] = 0.5
    marco = forma.text_frame
    marco.margin_left = marco.margin_right = Inches(0.05)
    marco.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = marco.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    r = p.add_run()
    r.text = nombre
    r.font.size, r.font.bold, r.font.color.rgb, r.font.name = Pt(10.5), True, AGENTE_OSCURO, FUENTE_TEXTO
    return forma


def caja_vista(slide, x, y, w, vista):
    forma = rectangulo(slide, x, y, w, Inches(0.5), GRIS_CAJA, BORDE_CAJA, nombre=f"Vista {vista}")
    forma.adjustments[0] = 0.08
    marco = forma.text_frame
    marco.margin_left = marco.margin_right = Inches(0.05)
    marco.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = marco.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    r = p.add_run()
    r.text = vista
    r.font.size, r.font.bold, r.font.color.rgb, r.font.name = Pt(11), True, OSCURO, FUENTE_TEXTO
    enlaces_vistas.append((forma, vista))
    return forma


solucion = nueva()
fondo(solucion, FONDO_SUAVE)
titulo_contenido(solucion, "Un flujo completo con un agente en cada paso", "Cómo lo resuelve")
texto(solucion, Inches(0.6), Inches(1.5), Inches(12.1), Inches(0.4),
      "En azul, el agente: el mismo actor del diagrama de casos de uso y el mismo nodo en n8n. En gris, la vista: "
      "la misma caja del diagrama y la misma nota en n8n. Haz clic en una vista para abrirla.", 14, TENUE)
pasos = [
    ("Solicitud", "Propone el perfil del puesto; el administrador lo firma.",
     ["Agente de Requerimientos"], ["Requerimientos"]),
    ("Captación", "Lee CV en PDF y busca perfiles en LinkedIn.",
     ["Agente Lector de CV", "Agente LinkedIn"], ["Postulaciones · CV", "Postulaciones · LinkedIn"]),
    ("Evaluación", "Calcula el % de coincidencia de habilidades.",
     ["Agente Evaluador"], ["Postulaciones · Internos"]),
    ("Cierre", "Genera el acta en PDF con firma SHA-256.",
     ["Agente de Documentos"], ["Postulaciones · Acta de contratación"]),
    ("Seguimiento", "Alertas diarias y registro de cada acción.",
     ["Agente Orquestador Dinamite"], ["Dashboard", "Auditoría"]),
]
ancho_paso, alto_paso, y_paso = Inches(2.3), Inches(4.4), Inches(2.15)
for i, (cabecera, cuerpo, agentes, vistas) in enumerate(pasos):
    x = Inches(0.6) + i * (ancho_paso + Inches(0.15))
    rectangulo(solucion, x, y_paso, ancho_paso, alto_paso, CLARO, BORDE, nombre=f"Paso {cabecera}")
    circulo = solucion.shapes.add_shape(MSO_SHAPE.OVAL, x + Inches(0.2), y_paso + Inches(0.2), Inches(0.45),
                                        Inches(0.45))
    circulo.fill.solid()
    circulo.fill.fore_color.rgb = AGENTE
    circulo.line.fill.background()
    circulo.name = f"Número {i + 1}"
    marco = circulo.text_frame
    marco.margin_left = marco.margin_right = marco.margin_top = marco.margin_bottom = 0
    marco.vertical_anchor = MSO_ANCHOR.MIDDLE
    p = marco.paragraphs[0]
    p.alignment = PP_ALIGN.CENTER
    r = p.add_run()
    r.text = str(i + 1)
    r.font.size, r.font.bold, r.font.color.rgb = Pt(15), True, CLARO
    texto(solucion, x + Inches(0.75), y_paso + Inches(0.22), ancho_paso - Inches(0.9), Inches(0.45), cabecera, 18,
          OSCURO, True, ancla=MSO_ANCHOR.MIDDLE)
    interior = ancho_paso - Inches(0.4)
    texto(solucion, x + Inches(0.2), y_paso + Inches(0.8), interior, Inches(0.8), cuerpo, 14, TEXTO)
    texto(solucion, x + Inches(0.2), y_paso + Inches(1.62), interior, Inches(0.25), "AGENTE", 10, AGENTE, True)
    for j, agente in enumerate(agentes):
        pastilla_agente(solucion, x + Inches(0.2), y_paso + Inches(1.88) + j * Inches(0.5), interior, agente)
    texto(solucion, x + Inches(0.2), y_paso + Inches(2.92), interior, Inches(0.25), "VISTA", 10, TENUE, True)
    for j, vista in enumerate(vistas):
        caja_vista(solucion, x + Inches(0.2), y_paso + Inches(3.18) + j * Inches(0.58), interior, vista)

y_franja = Inches(6.78)
texto(solucion, Inches(0.6), y_franja, Inches(1.8), Inches(0.42), "En todos los pasos", 14, OSCURO, True,
      ancla=MSO_ANCHOR.MIDDLE)
pastilla_agente(solucion, Inches(2.4), y_franja, Inches(2.6), "Agente Orquestador Dinamite")
texto(solucion, Inches(5.15), y_franja, Inches(3.25), Inches(0.42), "recibe el evento y verifica el plan en", 14,
      TENUE, ancla=MSO_ANCHOR.MIDDLE)
for j, vista in enumerate(["Integraciones de IA", "Planes y pagos"]):
    forma = caja_vista(solucion, Inches(8.5) + j * Inches(2.1), y_franja - Inches(0.02), Inches(1.95), vista)
    forma.height = Inches(0.46)

# 5. Actores
actores = nueva()
fondo(actores, CLARO)
titulo_contenido(actores, "Dos personas y siete agentes", "Actores del sistema")
imagen_ajustada(actores, DIR_DCU / "dcu_actores.png", Inches(0.6), Inches(1.8), Inches(8.2), Inches(5.0),
                "Actores: Reclutador, Administrador, Agente Orquestador Dinamite y sus sub-agentes")
texto(actores, Inches(9.2), Inches(2.0), Inches(3.6), Inches(4.8), [
    "Personas: solo hacen lo manual (iniciar sesión, subir, firmar, avanzar, contratar).",
    "Agente Orquestador Dinamite: recibe cada evento y decide qué sub-agente lo atiende.",
    "Sub-agentes: Requerimientos, Lector de CV, LinkedIn (con el Resumidor de perfiles), "
    "Evaluador y Documentos.",
    "Los nombres son los mismos en el diagrama de casos de uso y en n8n.",
], 15, TEXTO)

# 6. Índice de vistas (los botones se crean cuando existan las diapositivas destino)
indice = nueva()
fondo(indice, FONDO_SUAVE)
titulo_contenido(indice, "Elige una vista para ver sus casos de uso", "Vistas de la aplicación")
texto(indice, Inches(0.6), Inches(1.55), Inches(12), Inches(0.4),
      "Cada caja del diagrama de casos de uso es una vista de la app. En azul: vistas donde actúa un agente.",
      15, TENUE)

# 7+. Una diapositiva de caso de uso por vista, y su arquitectura si actúa un agente
PASOS = json.loads((DIR_SEC / "pasos.json").read_text(encoding="utf-8"))
diapositivas = []
for vista, imagen, lista_actores, ruta_app, descripcion, con_agente in VISTAS:
    caso = nueva()
    fondo(caso, CLARO)
    titulo_contenido(caso, vista, "Caso de uso · agente" if con_agente else "Caso de uso",
                     AGENTE if con_agente else MARCA)
    texto(caso, Inches(0.6), Inches(1.5), Inches(12.1), Inches(0.35),
          f"{descripcion}  Vista en la app: {ruta_app}", 14, TENUE)
    texto(caso, Inches(0.6), Inches(1.85), Inches(12.1), Inches(0.3), f"Actores: {lista_actores}", 12, TENUE)
    imagen_ajustada(caso, DIR_DCU / imagen, Inches(0.6), Inches(2.25), Inches(12.1), Inches(4.35),
                    f"Diagrama de casos de uso de la vista {vista}. Actores: {lista_actores}")

    # Matriz D.C.U. vs. Agente: todos los óvalos de la vista cruzados con los agentes
    ruta_matriz = DIR_MAT / f"matriz_{slug(vista)}.png"
    if not ruta_matriz.exists():
        raise SystemExit(f"Falta la matriz {ruta_matriz.name}: ejecuta generar_matrices.py")
    matriz = nueva()
    fondo(matriz, CLARO)
    texto(matriz, Inches(0.6), Inches(0.3), Inches(10), Inches(0.35), "MATRIZ D.C.U. VS. AGENTE", 12,
          AGENTE if con_agente else MARCA, True)
    texto(matriz, Inches(0.6), Inches(0.55), Inches(12.1), Inches(0.65), vista, 28, OSCURO, True,
          FUENTE_TITULO, nombre="Título")
    imagen_ajustada(matriz, ruta_matriz, Inches(0.4), Inches(1.25), Inches(12.5), Inches(5.3),
                    f"Matriz D.C.U. vs. Agente de la vista {vista}: cada caso de uso del diagrama y qué "
                    "agente lo ejecuta (P) o participa (A)")

    # Diagrama de secuencia: siempre el completo; en vistas con agente, además el paso a paso
    base_sec = "sec_" + slug(vista)
    pasos = PASOS[vista]["pasos"]
    secuencias = [diapositiva_secuencia(
        vista, con_agente, DIR_SEC / f"{base_sec}.png",
        "Diagrama completo. En azul: participantes y mensajes del agente." if con_agente
        else "Flujo completo de la vista: mensajes entre actores, Laravel y MySQL.", "Flujo completo.")]
    if con_agente and pasos:
        for numero, mensajes in pasos.items():
            secuencias.append(diapositiva_secuencia(
                vista, True, DIR_SEC / f"{base_sec}_paso_{int(numero):02d}.png",
                f"Paso {numero} de {len(pasos)}: " + " · ".join(re.sub(r"^\d+: ", "", m) for m in mensajes),
                f"Hasta el paso {numero}."))

    arquitectura = None
    if con_agente:
        arquitectura = nueva()
        fondo(arquitectura, OSCURO)
        texto(arquitectura, Inches(0.6), Inches(0.45), Inches(10), Inches(0.35),
              "ARQUITECTURA DEL AGENTE · N8N", 12, RGBColor(0x93, 0xC5, 0xFD), True)
        texto(arquitectura, Inches(0.6), Inches(0.75), Inches(12.1), Inches(0.8), vista, 34, CLARO, True,
              FUENTE_TITULO, nombre="Título")
        texto(arquitectura, Inches(0.6), Inches(1.55), Inches(12.1), Inches(0.4),
              "Nota de la vista en el workflow «Arquitectura Agente Dinamite Team (orquestador multi-agente)»",
              14, RGBColor(0xD6, 0xD3, 0xD1))
        capturas = [DIR_ARQ / nombre for nombre in CAPTURAS[vista]]
        faltan = [c.name for c in capturas if not c.exists()]
        if faltan:
            raise SystemExit(f"Faltan capturas: {faltan}")
        if len(capturas) == 1:
            imagen_ajustada(arquitectura, capturas[0], Inches(0.6), Inches(2.05), Inches(12.1), Inches(4.45),
                            f"Arquitectura en n8n de la vista {vista}")
        else:
            # Varias notas de n8n para una misma vista: lado a lado, cada una con su etiqueta
            anchos = [Image.open(c).size[0] / Image.open(c).size[1] for c in capturas]
            hueco = Inches(0.3)
            disponible = Inches(12.1) - hueco * (len(capturas) - 1)
            x = Inches(0.6)
            for captura, proporcion in zip(capturas, anchos):
                ancho = int(disponible * proporcion / sum(anchos))
                texto(arquitectura, x, Inches(2.05), ancho, Inches(0.35), "Nota: " + captura.stem, 13,
                      RGBColor(0x93, 0xC5, 0xFD), True)
                imagen_ajustada(arquitectura, captura, x, Inches(2.45), ancho, Inches(4.05),
                                f"Arquitectura en n8n: nota {captura.stem}")
                x += ancho + hueco
    diapositivas.append((vista, con_agente, caso, arquitectura, secuencias, matriz))

# Cierre
cierre = nueva()
fondo(cierre, OSCURO)
texto(cierre, Inches(0.5), Inches(1.5), Inches(12.33), Inches(4.5), "Gracias", 140, CLARO, True, FUENTE_TITULO,
      alinear=PP_ALIGN.CENTER, ancla=MSO_ANCHOR.MIDDLE, nombre="Título")

# Enlaces de las vistas de la diapositiva "Cómo lo resuelve"
destinos = {vista: caso for vista, _, caso, _, _, _ in diapositivas}
for forma, vista in enlaces_vistas:
    forma.click_action.target_slide = destinos[vista]

# Botones del índice: 13 vistas en 3 columnas
columnas = 3
ancho_b, alto_b = Inches(3.95), Inches(0.62)
for i, (vista, con_agente, caso, _, _, _) in enumerate(diapositivas):
    col, fila = i % columnas, i // columnas
    x = Inches(0.6) + col * (ancho_b + Inches(0.12))
    y = Inches(2.15) + fila * (alto_b + Inches(0.18))
    boton(indice, x, y, ancho_b, alto_b, vista + ("  · IA" if con_agente else ""), caso,
          AGENTE if con_agente else CLARO, CLARO if con_agente else OSCURO, 15, f"Ir a {vista}")
    if not con_agente:
        forma = indice.shapes[-1]
        forma.line.color.rgb = BORDE
        forma.line.width = Pt(1)

boton(indice, Inches(10.6), Inches(6.6), Inches(2.1), Inches(0.5), "Terminar →", cierre, OSCURO, CLARO, 13)

# Barra de navegación igual en todas las diapositivas de una vista:
# ← Índice · Caso de uso · Matriz · Secuencia · Arquitectura (la actual resaltada), y en el paso a paso
# además ← Anterior / Siguiente →.
def barra(slide, actual, destinos_vista, oscuro=False):
    alto, y, x = Inches(0.48), Inches(6.72), Inches(0.6)
    boton(slide, x, y, Inches(1.35), alto, "← Índice", indice, OSCURO, CLARO, 12, "Botón: Índice de vistas")
    if oscuro:
        slide.shapes[-1].line.color.rgb = BORDE
        slide.shapes[-1].line.width = Pt(1)
    x += Inches(1.45)
    for etiqueta, ancho, destino in destinos_vista:
        if etiqueta == actual:
            forma = rectangulo(slide, x, y, ancho, alto, AGENTE, nombre=f"Actual: {etiqueta}")
            forma.adjustments[0] = 0.3
            color = CLARO
        else:
            forma = boton(slide, x, y, ancho, alto, etiqueta, destino, CLARO, OSCURO, 12, f"Botón: {etiqueta}")
            forma.line.color.rgb = BORDE
            forma.line.width = Pt(1)
            x += ancho + Inches(0.1)
            continue
        marco = forma.text_frame
        marco.vertical_anchor = MSO_ANCHOR.MIDDLE
        parrafo = marco.paragraphs[0]
        parrafo.alignment = PP_ALIGN.CENTER
        run = parrafo.add_run()
        run.text = etiqueta
        run.font.size, run.font.bold, run.font.color.rgb, run.font.name = Pt(12), True, color, FUENTE_TEXTO
        x += ancho + Inches(0.1)


for vista, con_agente, caso, arquitectura, secuencias, matriz in diapositivas:
    destinos_vista = [("Caso de uso", Inches(1.45), caso), ("Matriz", Inches(1.1), matriz),
                      ("Secuencia", Inches(1.3), secuencias[0])]
    if arquitectura is not None:
        destinos_vista.append(("Arquitectura", Inches(1.45), arquitectura))
    barra(caso, "Caso de uso", destinos_vista)
    barra(matriz, "Matriz", destinos_vista)
    if arquitectura is not None:
        barra(arquitectura, "Arquitectura", destinos_vista, oscuro=True)
    for k, slide in enumerate(secuencias):
        barra(slide, "Secuencia", destinos_vista)
        if len(secuencias) == 1:
            continue
        # Paso a paso: la diapositiva 0 es el diagrama completo; luego un paso por diapositiva
        if k > 0:
            boton(slide, Inches(9.0), Inches(6.72), Inches(1.75), Inches(0.48), "← Anterior",
                  secuencias[k - 1], CLARO, OSCURO, 12)
            slide.shapes[-1].line.color.rgb = BORDE
            slide.shapes[-1].line.width = Pt(1)
        if k + 1 < len(secuencias):
            boton(slide, Inches(10.85), Inches(6.72), Inches(1.85), Inches(0.48),
                  "Paso a paso →" if k == 0 else "Siguiente →", secuencias[k + 1], MARCA, CLARO, 12)

boton(actores, Inches(10.2), Inches(6.6), Inches(2.5), Inches(0.5), "Ver las vistas →", indice, MARCA,
      CLARO, 13)

prs.save(SALIDA)
print("Guardado:", SALIDA, "·", len(prs.slides), "diapositivas")
