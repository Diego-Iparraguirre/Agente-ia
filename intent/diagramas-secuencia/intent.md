# Intent: diagramas de secuencia por vista

Estado: **aprobado** (2026-12-16). El usuario aceptó las 4 propuestas: (1) un diagrama por vista con el flujo principal y las variantes en `alt`/`opt`; (2) Laravel y MySQL como participantes; (3) opción B, paso a paso solo en las 9 vistas con agente; (4) botón "Ver secuencia" en cada vista.

## Problema
Hay que presentar diagramas de secuencia del sistema. Hoy el proyecto explica **qué** hace cada vista (diagrama de casos de uso, `docs/D.C.U.drawio`) y **con qué agentes** (workflow de n8n "Arquitectura Agente Dinamite Team"), pero no **en qué orden** se comunican los participantes para cumplir cada caso de uso. El docente revisa la coherencia entre DCU, arquitectura del agente y vistas de la app, así que los diagramas de secuencia tienen que encajar con esos tres.

## Resultado esperado
- Un diagrama de secuencia UML **por cada vista** de la app, con o sin agente: 12 en total, las mismas cajas del DCU.
  - Con agente (9): Dashboard, Planes y pagos, Requerimientos, Postulaciones · Internos, Postulaciones · CV, Postulaciones · LinkedIn, Postulaciones · Acta de contratación, Auditoría, Integraciones de IA.
  - Sin agente (3): Iniciar sesión, Postulaciones, Contrataciones.
- Hechos en **draw.io**, con el mismo estilo del DCU (azul para agentes) y editables por el equipo.
- **Presentación interactiva:** la secuencia se arma paso a paso (un mensaje más por paso) dentro de `Presentacion_Dinamite_Team.pptx`, enlazada desde la diapositiva del caso de uso de cada vista.

## Usuarios y sistemas afectados
- **Docente y equipo:** quienes ven y exponen la presentación.
- **Archivos:** nuevo `.drawio` de secuencias, imágenes exportadas, `docs/presentacion/generar_presentacion.py` y la presentación.
- **No se toca** el código de la app ni el workflow de n8n; solo se leen para describir los pasos.

## Restricciones
- **Nombres sincronizados:** cada mensaje del agente debe llamarse igual que su caso de uso azul del DCU y su nodo de n8n; los participantes, igual que los actores del DCU y los nodos de n8n.
- **Agentes como arquitectura:** en las vistas con agente, la secuencia sigue la arquitectura del workflow de n8n "como si funcionara", porque la app hoy no opera con ese flujo (decisión ya tomada para el DCU).
- **Vistas sin agente:** se basan en lo que la app hace realmente (rutas y controladores de Laravel).
- **Notación:** UML estándar (actor, líneas de vida, activación, mensajes síncronos, asíncronos y de respuesta, fragmentos `alt`/`opt`/`loop`).
- **Sin dependencias nuevas en el proyecto.** La exportación a PNG usa el visor de draw.io en Chromium, como el DCU.

## Preguntas abiertas
1. **Alcance por vista:** ¿un diagrama por vista con todos sus casos de uso, o solo el caso de uso principal de cada una? Ejemplo: Requerimientos tiene registrar, conversar con el asistente, editar, firmar, descargar y verificar.
   Propuesta: uno por vista con el flujo principal completo, y las variantes como fragmentos `alt`/`opt`.
2. **Participantes técnicos:** ¿se muestran Laravel y la base de datos (MySQL) como participantes, o solo actores y agentes?
   Propuesta: mostrar Laravel y MySQL; para el docente es más claro ver dónde se guarda cada dato.
3. **Cantidad de diapositivas:** con un paso por diapositiva serían unas 100 o más (12 diagramas × ~8–12 mensajes).
   Opciones: A) paso a paso en las 12 / B) paso a paso solo en las 9 con agente y una imagen completa en las 3 sin agente / C) imagen completa en todas y el paso a paso en una sola, como demostración.
   Propuesta: B.
4. **Ubicación en la presentación:** ¿botón "Ver secuencia" en la diapositiva del caso de uso (junto a "Ver arquitectura") o una sección aparte con su propio índice?
   Propuesta: botón en cada vista, para mantener el recorrido actual.
