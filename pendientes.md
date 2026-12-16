# Pendientes

## Abiertos

- [ ] (2026-12-16) [DECISIÓN] ¿La vista Integraciones de IA vuelve a mostrar la nota "Eventos de la aplicación"?
      Contexto: `arquitectura/Eventos de la aplicación.png` se borró y no se reemplazó; la anterior mostraba el nombre viejo "Evento desde Laravel". La presentación quedó solo con `Integraciones de IA.png` (cambio en `CAPTURAS` de `generar_presentacion.py`).
      Opciones: A) dejarla así, porque "Recibir evento de la aplicación" ya figura en la nota de Integraciones / B) capturar de nuevo la nota "Vista: Eventos de la aplicación" y volver a ponerla al lado. Recomendación: B, porque esa nota muestra los 4 disparadores del flujo (Laravel, chat, revisión diaria y prueba manual).

- [ ] (2026-12-16) [TRABAJO] Push y PR de las ramas `docs/dcu-n8n-sincronizar` y `docs/diagramas-secuencia`.
      Contexto: los commits ya están hechos (`3ef34cf` y la rama de secuencias, que sale de la anterior). Falta autorización del usuario para el push y los PR hacia `main`.

- [ ] (2026-12-16) [TRABAJO] Dejar documentado cómo regenerar las imágenes del DCU y la presentación.
      Contexto: en el equipo no hay CLI de draw.io ni python-pptx. Esta sesión usó el visor de draw.io en Chromium headless y un venv temporal, ambos en el scratchpad, que se pierden. Si se quiere reproducir, conviene guardar el script en `docs/presentacion/`.

- [ ] (2026-12-16) [DECISIÓN] ¿Ignorar en git los archivos de bloqueo de LibreOffice (`.~lock.*#`)?
      Contexto: con la presentación abierta, LibreOffice crea `docs/presentacion/.~lock.Presentacion_Dinamite_Team.pptx#` y casi entró en el commit 3ef34cf (se quitó antes de subirlo).
      Opciones: A) agregar `.~lock.*#` a `.gitignore` / B) dejarlo así y revisar a mano. Recomendación: A.

- [ ] (2026-12-16) [TRABAJO] Revisar en proyector la legibilidad de las secuencias más anchas.
      Contexto: Requerimientos (6 participantes) y LinkedIn (7) se ven densos en la diapositiva. En pantalla completa se leen, pero el texto queda chico. Si no alcanza, se pueden dividir en dos diagramas. Archivo: `docs/secuencias/secuencias.drawio`.

## Resueltos

- [x] (2026-12-16) [DECISIÓN] Commit de los diagramas de secuencia.
      Decisión del usuario: commit en `docs/diagramas-secuencia` con las imágenes incluidas (opción A). Sin push.

- [x] (2026-12-16) [DECISIÓN] Aprobar `intent/diagramas-secuencia/spec.md`.
      Decisión del usuario: aprobado. Además, pidió no escribir `plan.md` en este cambio y pasar directo a construir.

- [x] (2026-12-16) [TRABAJO] Construir los diagramas de secuencia.
      Hecho: hay 12 páginas en `docs/secuencias/secuencias.drawio`. Las 9 vistas con agente tienen pasos (`paso="N"`); las otras 3 son una imagen completa. `docs/secuencias/exportar.py` genera las PNG y `pasos.json`. La presentación quedó con 119 diapositivas. "Ver secuencia" está en cada caso de uso, junto a "Ver arquitectura", y abre el diagrama completo. En las vistas con agente sigue "Paso a paso", con Anterior y Siguiente; el último paso lleva a la arquitectura.

- [x] (2026-12-16) [DECISIÓN] Intent de diagramas de secuencia.
      Decisión del usuario: aprobado con las 4 propuestas (flujo principal con variantes `alt`/`opt`; Laravel y MySQL como participantes; paso a paso solo en las 9 vistas con agente; botón "Ver secuencia" en cada vista).

- [x] (2026-12-16) [DECISIÓN] Copia del workflow en git.
      Decisión del usuario: opción A, versionarla. Quedan en `docs/n8n/` el respaldo previo (`arquitectura_agente_backup_2026-12-16.json`, 67 nodos) y el estado nuevo (`arquitectura_agente_2026-12-16.json`, 82 nodos); ambos tienen las credenciales solo como referencias.

- [x] (2026-12-16) [TRABAJO] Corregir nodos MySQL con ícono roto o alerta, retomar capturas y regenerar la presentación.
      Hecho: los 6 nodos MySQL usados como herramienta pasaron de typeVersion 2.6 (no existe en n8n 2.48.4) a 2.5, con su consulta SQL y la credencial `MySQL account`; el workflow valida sin errores. El usuario volvió a tomar las 9 capturas (sin íconos rotos, alertas ni tooltips); "Acta" e "Internos" se renombraron a minúscula. Presentación regenerada: 28 diapositivas.

- [x] (2026-12-16) [TRABAJO] Capturas de n8n y presentación regeneradas.
      Hecho: el usuario tomó 9 capturas nuevas (incluida Auditoría). Se devolvieron a sus nombres anteriores `DAshboard.png`, `Postulaciones Acta…` y `Postulaciones Internos.png` y se regeneró la presentación (28 diapositivas). Quedan abiertos la captura de Requerimientos y la decisión sobre "Eventos de la aplicación".

- [x] (2026-12-16) [TRABAJO] Regenerar las imágenes del DCU tras agregar "Guardar evaluación".
      Hecho: se exportaron `docs/D.C.U.png` y `docs/presentacion/casos_de_uso/dcu_postulaciones_internos.png` (este último ahora incluye al Agente Orquestador). El «include» hacia "Guardar evaluación" se desvió para no cruzar "Recomendar avanzar candidato". La presentación se regeneró (28 diapositivas) y la vista Internos ahora lista al Orquestador como actor.
