# Pendientes

## Abiertos

- [ ] (2026-12-22) [DECISIÓN] Integrar las ramas subidas a GitHub con main.
      Contexto: el proyecto se subió a github.com/Diego-Iparraguirre/Agente-ia (repo público). main se fusionó con el historial previo del remoto (README + Agente.json). Las ramas feat/despliegue-demo, docs/diagramas-secuencia y docs/dcu-n8n-sincronizar están en GitHub sin PR.
      Opciones: A) abrir un PR por rama hacia main / B) dejarlas como ramas de consulta. Recomiendo A, empezando por docs/dcu-n8n-sincronizar y docs/diagramas-secuencia, luego feat/despliegue-demo.

- [ ] (2026-12-21) [DECISIÓN] Líneas de las personas en el D.C.U. con los óvalos de primer nivel.
      Contexto: se agregaron 14 óvalos de primer nivel (p. ej. "Gestionar requerimientos", "Aprobar requerimiento"). Reclutador y Administrador ahora se conectan solo a ellos, y de ellos salen los de segundo nivel con «include»; se quitaron sus líneas directas a los óvalos de segundo nivel. Las líneas de los agentes no cambiaron. Copia previa del diagrama: git (docs/D.C.U.drawio en HEAD).
      Opciones: A) dejarlo así (UML más limpio) / B) mantener también las líneas directas a los de segundo nivel. Recomiendo A. También revisar los nombres de los 14 óvalos nuevos.

- [ ] (2026-12-21) [DECISIÓN] Columna "En la demo" en las matrices por vista.
      Contexto: la matriz única (Diagramas/Matriz/matriz-dcu-vs-agente.png) la tenía solo para los casos de personas; las nuevas tienen los 74 óvalos y no la llevan. En su lugar muestran el tipo (Persona/Agente) y la relación «include»/«extend».
      Opciones: A) dejarlas así / B) agregar "En la demo" óvalo por óvalo (hay que definir el estado de cada óvalo del agente). Recomiendo A.

- [ ] (2026-12-21) [TRABAJO] docs/presentacion/Presentacion_Dinamite_Team_1.pptx es la copia anterior (sin matrices); la vigente es Presentacion_Dinamite_Team.pptx. Borrar la copia o renombrar, según prefieras.

- [ ] (2026-12-20) [TRABAJO] Vigilar las cuotas de IA durante la demo.
      Contexto: si la clave de Cohere es de prueba, permite 20 llamadas por minuto y 1000 al mes; n8n Cloud, 1000 ejecuciones. No subir versiones a Railway durante la revisión: los CV subidos se pierden en cada despliegue.

- [ ] (2026-12-20) [TRABAJO] Cubrir los últimos días: la prueba de n8n Cloud (14 días, 1000 ejecuciones) empezó el 2026-12-20 y vence cerca del 2027-01-03. Confirmar la fecha en el panel.

- [ ] (2026-12-20) [DECISIÓN] ¿Qué hacer con `docker/n8n/` y `DespertarN8n`, que n8n Cloud deja sin uso?
      Opciones: A) quitarlos al confirmar que n8n Cloud funciona (recomendada) / B) conservarlos como respaldo.

- [ ] (2026-12-20) [TRABAJO] Revisar en Railway el consumo del crédito y la memoria a las 24 horas (2026-12-21).
      Contexto: la app marcó 391 MB de 524 MB tras cargar los datos; el crédito es de 5 USD hasta el 2027-01-20.

- [ ] (2026-12-20) [TRABAJO] Anular la clave de Tavily expuesta y crear otra.
      Contexto: estaba en `respaldos-n8n/flujos.json` (flujo "Main", 2 nodos). El respaldo se movió fuera del repositorio, a `/home/diego/Documentos/Agente/respaldos-n8n/` (2026-12-20), pero la clave sigue en el historial de git desde 2aa4dfe. Lo hace el usuario en el panel de Tavily. No subir el repositorio antes de anularla.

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

- [x] (2026-12-21 → resuelto 2026-12-22) [DECISIÓN] Dónde commitear las matrices D.C.U. vs. Agente por vista.
      Decisión: opción B; se commitearon dentro de feat/despliegue-demo (commit 4d314fc) junto con el resto del trabajo sin commit, y la rama se subió a GitHub.

- [x] (2026-12-20) [DECISIÓN] ¿Borrar los candidatos de prueba de la demo?
      Decisión del usuario: sí. Se borraron con un comando único de despliegue, sin registrar ninguna clave SSH en Railway.

- [x] (2026-12-20) [TRABAJO] Conectar la app con n8n Cloud y probar la IA.
      Los 3 flujos se crearon y publicaron por MCP. En la demo publicada: asistente 2 a 3 s, CV ficticio 5 s con datos correctos, LinkedIn 8 s con 5 candidatos.

- [x] (2026-12-20) [DECISIÓN] Cambio: n8n pasa de Railway a n8n Cloud.
      Decisión del usuario, con una cuenta nueva de Dinamite. n8n 2.48.4 agotaba los 512 MB en la primera consulta; su servicio en Railway se eliminó.

- [x] (2026-12-20) [DECISIÓN] ¿Dónde corre n8n?
      Decisión del usuario: en Railway, como tercer servicio de `thorough-bravery`. Cambia la decisión anterior de usar n8n Cloud, cuya prueba ya estaba usada; tampoco vence el 2027-01-03.

- [x] (2026-12-20) [DECISIÓN] ¿Cuándo empieza la revisión y cuándo activar n8n Cloud?
      Decisión del usuario: la revisión empieza el 2026-12-21 y la IA debe funcionar desde hoy, así que n8n Cloud se activa el 2026-12-20.

- [x] (2026-12-20) [DECISIÓN] Aprobar `intent/despliegue-demo/plan.md`.
      Decisión del usuario: aprobado; construir y publicar en `thorough-bravery`.

- [x] (2026-12-20) [TRABAJO] Cambiar las contraseñas por defecto y comprobar Railway Free.
      Hecho: `password` y `1234` no entran en la demo publicada; la clave está en `/home/diego/Documentos/Agente/acceso-demo.txt`, fuera del repositorio. El ciclo va del 20 de diciembre al 20 de enero y la app llega a n8n Cloud.

- [x] (2026-12-20) [DECISIÓN] Aprobar `intent/despliegue-demo/spec.md`.
      Decisión del usuario: aprobado, con el código subido a Railway desde la laptop. Cambia lo aprobado en el intent: ya no se crea un repositorio en GitHub.

- [x] (2026-12-20) [DECISIÓN] Aprobar `intent/despliegue-demo/intent.md`.
      Decisión del usuario: aprobado, y se reutiliza el proyecto `thorough-bravery` de Railway.

- [x] (2026-12-20) [DECISIÓN] ¿Dónde desplegar el proyecto?
      Decisión del usuario: basta una demo de 2 semanas y no importa perder los PDF, así que se usa la opción gratuita: Render (app y colas) + 1Free.eu (n8n y MySQL). Descartados: Azure (cuenta bloqueada por MFA), Google Cloud (prepago de 100 soles), Vercel (sin procesos permanentes) y túnel de Cloudflare (laptop encendida).
      Cambio (2026-12-20): 1Free no tiene cupo en ninguna ubicación. Propuesta nueva, por aprobar en el intent: Railway (app, colas y MySQL) + n8n Cloud.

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
